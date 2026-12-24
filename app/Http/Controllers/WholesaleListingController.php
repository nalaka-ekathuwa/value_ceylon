<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\WholesaleListing;
use App\Models\WholesalePayment;
use App\Utility\CategoryUtility;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class WholesaleListingController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $category = $request->query('category') ? Category::where('slug', $request->query('category'))->first() : null;

        $sort = (string) $request->query('sort_by');
        $min_price = is_numeric($request->query('min_price')) ? (float) $request->query('min_price') : null;
        $max_price = is_numeric($request->query('max_price')) ? (float) $request->query('max_price') : null;

        $query = WholesaleListing::visible()->with('seller.shop');

        if ($q !== '') {
            $query->where('name', 'like', '%' . addcslashes($q, '%_\\') . '%');
        }

        if ($category) {
            $ids = CategoryUtility::children_ids($category->id);
            $ids[] = $category->id;
            $query->whereIn('category_id', $ids);
        }

        // "Contact for price" products have no price, so a price filter leaves them out.
        if ($min_price !== null) {
            $query->where('unit_price', '>=', $min_price);
        }
        if ($max_price !== null) {
            $query->where('unit_price', '<=', $max_price);
        }

        if ($sort === 'oldest') {
            $query->oldest();
        } elseif ($sort === 'price-asc' || $sort === 'price-desc') {
            $query->orderByRaw('unit_price is null')->orderBy('unit_price', $sort === 'price-asc' ? 'asc' : 'desc');
        } else {
            $query->latest();
        }

        $listings = $query->paginate(12)->withQueryString();
        $categories = Category::whereIn('id', WholesaleListing::visible()->whereNotNull('category_id')->pluck('category_id'))
            ->orderBy('name')->get();

        // Slider limits come from every visible product, not just the filtered ones.
        $price_floor = (float) WholesaleListing::visible()->min('unit_price');
        $price_ceiling = (float) WholesaleListing::visible()->max('unit_price');

        return view('frontend.wholesale.index', compact(
            'listings', 'categories', 'category', 'q', 'sort', 'min_price', 'max_price', 'price_floor', 'price_ceiling'
        ));
    }

    public function show($slug)
    {
        $listing = WholesaleListing::visible()->with('seller.shop', 'category')->where('slug', $slug)->firstOrFail();

        return view('frontend.wholesale.show', compact('listing'));
    }

    /** Behind the login middleware, so a guest returns to the product after signing in. */
    public function enquire($slug)
    {
        return redirect()->to(route('wholesale.show', $slug) . '#contact-seller');
    }

    public function contact(Request $request, $slug)
    {
        $listing = WholesaleListing::visible()->with('seller')->where('slug', $slug)->firstOrFail();
        $data = $request->validate(['message' => 'required|string|max:2000']);

        if (get_setting('conversation_system') != 1) {
            flash(translate('Conversation is disabled at this moment'))->warning();
            return back();
        }

        if ($listing->user_id == Auth::id()) {
            flash(translate('This is your own product.'))->warning();
            return back();
        }

        $title = 'Wholesale enquiry: ' . $listing->name;

        // Keep one thread per buyer and product.
        $conversation = Conversation::firstWhere([
            'sender_id'   => Auth::id(),
            'receiver_id' => $listing->user_id,
            'title'       => $title,
        ]);

        if (!$conversation) {
            $conversation = new Conversation;
            $conversation->sender_id = Auth::id();
            $conversation->receiver_id = $listing->user_id;
            $conversation->title = $title;
        }
        $conversation->sender_viewed = 1;
        $conversation->receiver_viewed = 0;
        $conversation->save();

        $message = new Message;
        $message->conversation_id = $conversation->id;
        $message->user_id = Auth::id();
        $message->message = $data['message'] . "\n\n" . route('wholesale.show', $listing->slug);
        $message->save();

        $receiverType = in_array($listing->seller->user_type, ['admin', 'staff']) ? 'admin' : $listing->seller->user_type;
        app(ConversationController::class)->send_message_to_seller($conversation, $message, $receiverType);

        flash(translate('Message has been sent to seller'))->success();
        return redirect()->route('wholesale.show', $listing->slug);
    }

    /** Server-to-server confirmation from PayHere. This alone marks a payment as paid. */
    public function payhereNotify(Request $request)
    {
        $fields = $request->only('merchant_id', 'order_id', 'payhere_amount', 'payhere_currency', 'status_code', 'md5sig');

        if (count(array_filter($fields, 'is_string')) !== 6) {
            return response('Missing parameters', 400);
        }

        $secret = (string) config('services.payhere.secret');
        $expected = strtoupper(md5(
            $fields['merchant_id'] . $fields['order_id'] . $fields['payhere_amount'] . $fields['payhere_currency']
            . $fields['status_code'] . strtoupper(md5($secret))
        ));

        if ($secret === '' || !hash_equals($expected, $fields['md5sig'])) {
            return response('Invalid checksum', 400);
        }

        // order_id is part of the signature (custom_1 is not), so the payment id comes from it.
        if (!preg_match('/^WS-(\d+)-\d+$/', $fields['order_id'], $match) || !($payment = WholesalePayment::find($match[1]))) {
            return response('Unknown order', 404);
        }

        if ($fields['status_code'] !== '2') {
            return response('Ignored', 200);
        }

        if ($fields['merchant_id'] !== (string) config('services.payhere.merchant_id')
            || $fields['payhere_currency'] !== (string) config('services.payhere.currency')
            || $fields['payhere_amount'] !== number_format((float) $payment->amount, 2, '.', '')) {
            Log::warning('Wholesale PayHere notification does not match the payment', $fields);
            return response('Mismatch', 400);
        }

        // Only an unpaid row moves on, so a repeated notification changes nothing.
        WholesalePayment::where('id', $payment->id)->where('status', 'unpaid')->update([
            'status'         => 'pending_approval',
            'payment_method' => 'payhere',
            'transaction_id' => substr((string) $request->input('payment_id'), 0, 190),
        ]);

        return response('Success', 200);
    }

    public function payhereReturn()
    {
        flash(translate('Thank you. Your payment will appear for approval once PayHere confirms it.'))->success();
        return redirect()->route('seller.wholesale.index');
    }

    public function payhereCancel()
    {
        flash(translate('Card payment was cancelled.'))->error();
        return redirect()->route('seller.wholesale.index');
    }
}
