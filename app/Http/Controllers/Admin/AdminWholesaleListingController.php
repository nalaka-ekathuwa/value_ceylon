<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessSetting;
use App\Models\Category;
use App\Models\WholesaleListing;
use App\Models\WholesalePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class AdminWholesaleListingController extends Controller
{
    public function __construct()
    {
        // Super admin only, the same test the ads screens use.
        $this->middleware(function ($request, $next) {
            abort_unless(Auth::user()->user_type === 'admin' || Auth::user()->hasRole('Super Admin'), 403);
            return $next($request);
        });
    }

    public function index()
    {
        $listings = WholesaleListing::with('seller', 'payment')->latest()->paginate(15);

        return view('backend.wholesale.index', compact('listings'));
    }

    public function payments()
    {
        $payments = WholesalePayment::with('seller.shop')->withCount('listings')
            ->where('status', '!=', 'unpaid')
            // Waiting ones first.
            ->orderByRaw("status = 'pending_approval' desc")->latest()->paginate(15);
        $revenue = WholesalePayment::whereIn('status', ['active', 'expired'])->sum('amount');

        return view('backend.wholesale.payments', compact('payments', 'revenue'));
    }

    public function editSettings()
    {
        return view('backend.wholesale.settings');
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'wholesale_listing_fee'      => 'required|numeric|min:0|max:9999999999',
            'wholesale_listing_days'     => 'required|integer|min:1|max:3650',
            'wholesale_listing_products' => 'required|integer|min:1|max:1000',
        ]);

        foreach ($data as $type => $value) {
            $setting = BusinessSetting::where('type', $type)->first() ?: new BusinessSetting;
            $setting->type = $type;
            $setting->value = $value;
            $setting->save();
        }
        Cache::forget('business_settings');

        flash(translate('Wholesale settings updated.'))->success();
        return back();
    }

    public function approve($id)
    {
        $payment = WholesalePayment::where('status', 'pending_approval')->findOrFail($id);
        $payment->activate();

        flash(translate('Payment approved. The listing period has started.'))->success();
        return back();
    }

    public function reject(Request $request, $id)
    {
        $data = $request->validate(['reason' => 'nullable|string|max:500']);

        WholesalePayment::where('status', 'pending_approval')->findOrFail($id)
            ->update(['status' => 'rejected', 'reject_reason' => $data['reason'] ?? null]);

        flash(translate('Payment rejected. Refund the seller through PayHere if money was taken.'))->warning();
        return back();
    }

    public function create()
    {
        return view('backend.wholesale.create', [
            'listing'    => new WholesaleListing,
            'categories' => Category::where('parent_id', 0)->with('childrenCategories')->orderBy('name')->get(),
        ]);
    }

    /** Free posting by the super admin: a zero-value period is created and started at once. */
    public function store(Request $request)
    {
        $data = $request->validate(WholesaleListing::rules());

        DB::transaction(function () use ($data) {
            $payment = WholesalePayment::create([
                'seller_id'        => Auth::id(),
                'amount'           => 0,
                'products_allowed' => 1,
                'period_days'      => (int) get_setting('wholesale_listing_days', 30),
                'payment_method'   => 'free',
                'status'           => 'pending_approval',
            ]);
            $payment->activate();

            WholesaleListing::create($data + [
                'user_id'    => Auth::id(),
                'payment_id' => $payment->id,
                'slug'       => WholesaleListing::makeSlug($data['name']),
            ]);
        });

        flash(translate('Wholesale product published.'))->success();
        return redirect()->route('admin.wholesale.index');
    }

    public function toggle($id)
    {
        $listing = WholesaleListing::findOrFail($id);
        $listing->update(['published' => !$listing->published]);

        flash(translate($listing->published ? 'Product published.' : 'Product hidden from buyers.'))->success();
        return back();
    }

    public function destroy($id)
    {
        WholesaleListing::findOrFail($id)->delete();

        flash(translate('Wholesale product deleted.'))->success();
        return back();
    }
}
