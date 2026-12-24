<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Upload;
use App\Models\WholesaleListing;
use App\Models\WholesalePayment;
use App\Utility\PayhereUtility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WholesaleListingController extends Controller
{
    public function index()
    {
        $listings = WholesaleListing::where('user_id', Auth::id())->with('payment')->latest()->get();
        // Unpaid rows are abandoned card attempts, so they are not shown.
        $payments = WholesalePayment::where('seller_id', Auth::id())->where('status', '!=', 'unpaid')
            ->with('listings')->latest()->get();
        // A paid period left unused (its product was deleted) can publish another product for free.
        $openPayment = $this->paymentWithFreeSlot();
        $fee = get_setting('wholesale_listing_fee');
        $days = (int) get_setting('wholesale_listing_days', 30);

        return view('seller.wholesale.index', compact('listings', 'payments', 'openPayment', 'fee', 'days'));
    }

    /** Pay the fee for one product. It goes live by itself when the payment is approved. */
    public function buy($id)
    {
        $fee = get_setting('wholesale_listing_fee');

        if ($fee === null || $fee === '') {
            flash(translate('Wholesale listings are not open yet.'))->warning();
            return back();
        }

        $payment = DB::transaction(function () use ($id, $fee) {
            // Lock so a double click cannot start two payments for one product.
            $listing = WholesaleListing::where('user_id', Auth::id())->lockForUpdate()->findOrFail($id);
            $state = $listing->state();

            if (!$listing->published || $state === 'live' || $state === 'pending') {
                return null;
            }

            // Reuse an abandoned card attempt, so a late PayHere confirmation still finds this product.
            $current = $listing->payment;
            $payment = $current && $current->status === 'unpaid' ? $current : new WholesalePayment;
            $payment->fill([
                'seller_id'        => Auth::id(),
                'amount'           => $fee,
                'products_allowed' => 1,
                'period_days'      => (int) get_setting('wholesale_listing_days', 30),
                'status'           => (float) $fee > 0 ? 'unpaid' : 'pending_approval',
                'payment_method'   => (float) $fee > 0 ? null : 'free',
            ])->save();

            $listing->update(['payment_id' => $payment->id]);

            return $payment;
        });

        if (!$payment) {
            flash(translate('This product cannot be paid for right now.'))->warning();
            return redirect()->route('seller.wholesale.index');
        }

        if ((float) $payment->amount <= 0) {
            flash(translate('Request sent. The product goes live once it is approved.'))->success();
            return redirect()->route('seller.wholesale.index');
        }

        $user = Auth::user();

        return PayhereUtility::create_wholesale_form(
            $payment,
            'WS-' . $payment->id . '-' . rand(100000, 999999),
            $user->name,
            $user->phone ?: '0000000000',
            $user->email,
            $user->address ?: 'Value Ceylon Seller',
            $user->city ?: 'Colombo'
        );
    }

    public function create()
    {
        return view('seller.wholesale.form', [
            'listing'    => new WholesaleListing,
            'categories' => $this->categories(),
            'canPublish' => (bool) $this->paymentWithFreeSlot(),
        ]);
    }

    /** Anyone selling can save a product. It only goes live when a paid period has room for it. */
    public function store(Request $request)
    {
        $data = $this->validated($request);

        $published = DB::transaction(function () use ($data) {
            // Lock so a double submit cannot exceed the products the fee covers.
            $payment = $this->paymentWithFreeSlot(true);

            WholesaleListing::create($data + [
                'user_id'    => Auth::id(),
                'payment_id' => $payment?->id,
                'slug'       => WholesaleListing::makeSlug($data['name']),
            ]);

            return (bool) $payment;
        });

        flash(translate($published
            ? 'Wholesale product published.'
            : 'Product saved. Use its Pay button to publish it.'))->success();

        return redirect()->route('seller.wholesale.index');
    }

    public function edit($id)
    {
        return view('seller.wholesale.form', [
            'listing'    => $this->own($id),
            'categories' => $this->categories(),
            'canPublish' => (bool) $this->paymentWithFreeSlot(),
        ]);
    }

    public function update(Request $request, $id)
    {
        $listing = $this->own($id);
        $listing->update($this->validated($request, $listing));

        // "Save & Pay" and "Save & Publish" keep the edits, then carry on.
        if ($request->input('action') === 'pay') {
            return $this->buy($id);
        }
        if ($request->input('action') === 'publish') {
            return $this->renew($id);
        }

        flash(translate('Wholesale product updated.'))->success();
        return redirect()->route('seller.wholesale.index');
    }

    /** Publish a saved or expired product on a paid period that has room. */
    public function renew($id)
    {
        $listing = $this->own($id);

        if (!$listing->published) {
            flash(translate('This product is hidden by the admin, so it cannot be published.'))->warning();
            return redirect()->route('seller.wholesale.index');
        }

        $renewed = DB::transaction(function () use ($listing) {
            if (in_array($listing->state(), ['live', 'pending'])) {
                return false;
            }

            $payment = $this->paymentWithFreeSlot(true);

            if (!$payment) {
                return false;
            }

            $listing->update(['payment_id' => $payment->id]);
            return true;
        });

        $renewed
            ? flash(translate('Wholesale product published.'))->success()
            : flash(translate('Pay the listing fee and wait for approval before publishing.'))->warning();

        return redirect()->route('seller.wholesale.index');
    }

    public function destroy($id)
    {
        $listing = $this->own($id);

        if ($listing->state() === 'pending') {
            flash(translate('This product has a payment waiting for approval, so it cannot be deleted yet.'))->warning();
            return redirect()->route('seller.wholesale.index');
        }

        $listing->delete();

        flash(translate('Wholesale product deleted.'))->success();
        return redirect()->route('seller.wholesale.index');
    }

    private function own($id): WholesaleListing
    {
        return WholesaleListing::where('user_id', Auth::id())->findOrFail($id);
    }

    private function paymentWithFreeSlot(bool $lock = false): ?WholesalePayment
    {
        return WholesalePayment::where('seller_id', Auth::id())
            ->running()
            ->when($lock, fn ($q) => $q->lockForUpdate())
            ->orderBy('expires_at')
            ->get()
            ->first(fn ($payment) => $payment->freeSlots() > 0);
    }

    private function categories()
    {
        return Category::where('parent_id', 0)->with('childrenCategories')->orderBy('name')->get();
    }

    private function validated(Request $request, ?WholesaleListing $listing = null): array
    {
        $data = $request->validate(WholesaleListing::rules());

        // Sellers may only attach their own uploads (images already on the product are kept).
        $ids = (new WholesaleListing($data))->imageIds();
        $new = array_diff($ids, $listing ? $listing->imageIds() : []);

        if (Upload::whereIn('id', $new)->where('user_id', Auth::id())->count() !== count($new)) {
            throw ValidationException::withMessages(['thumbnail_img' => translate('Choose images from your own uploads.')]);
        }

        return $data;
    }
}
