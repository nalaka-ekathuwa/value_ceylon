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
            ->withCount('listings')->latest()->get();
        $openPayment = $this->paymentWithFreeSlot();
        $fee = get_setting('wholesale_listing_fee');
        $days = (int) get_setting('wholesale_listing_days', 30);
        $allowed = (int) get_setting('wholesale_listing_products', 1);

        return view('seller.wholesale.index', compact('listings', 'payments', 'openPayment', 'fee', 'days', 'allowed'));
    }

    /** Start a new listing period: card payment through PayHere. */
    public function buy()
    {
        $fee = get_setting('wholesale_listing_fee');

        if ($fee === null || $fee === '') {
            flash(translate('Wholesale listings are not open yet.'))->warning();
            return back();
        }

        $payment = WholesalePayment::create([
            'seller_id'        => Auth::id(),
            'amount'           => $fee,
            'products_allowed' => (int) get_setting('wholesale_listing_products', 1),
            'period_days'      => (int) get_setting('wholesale_listing_days', 30),
            'status'           => 'unpaid',
        ]);

        if ((float) $fee <= 0) {
            $payment->update(['status' => 'pending_approval', 'payment_method' => 'free']);
            flash(translate('Request sent. You can add products once it is approved.'))->success();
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
        if (!$this->paymentWithFreeSlot()) {
            flash(translate('Pay the listing fee first. Products can be added after the payment is approved.'))->warning();
            return redirect()->route('seller.wholesale.index');
        }

        return view('seller.wholesale.form', ['listing' => new WholesaleListing, 'categories' => $this->categories()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $created = DB::transaction(function () use ($data) {
            // Lock so a double submit cannot exceed the products the fee covers.
            $payment = $this->paymentWithFreeSlot(true);

            if (!$payment) {
                return false;
            }

            WholesaleListing::create($data + [
                'user_id'    => Auth::id(),
                'payment_id' => $payment->id,
                'slug'       => WholesaleListing::makeSlug($data['name']),
            ]);

            return true;
        });

        if (!$created) {
            flash(translate('You have no unused listing. Pay the listing fee to add another product.'))->error();
            return redirect()->route('seller.wholesale.index');
        }

        flash(translate('Wholesale product published.'))->success();
        return redirect()->route('seller.wholesale.index');
    }

    public function edit($id)
    {
        return view('seller.wholesale.form', ['listing' => $this->own($id), 'categories' => $this->categories()]);
    }

    public function update(Request $request, $id)
    {
        $listing = $this->own($id);
        $listing->update($this->validated($request, $listing));

        flash(translate('Wholesale product updated.'))->success();
        return redirect()->route('seller.wholesale.index');
    }

    /** Move an expired product onto a newly paid period. */
    public function renew($id)
    {
        $listing = $this->own($id);

        $renewed = DB::transaction(function () use ($listing) {
            if ($listing->payment && $listing->payment->isRunning()) {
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
            ? flash(translate('Wholesale product renewed.'))->success()
            : flash(translate('Pay the listing fee and wait for approval before renewing.'))->warning();

        return redirect()->route('seller.wholesale.index');
    }

    public function destroy($id)
    {
        $this->own($id)->delete();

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
