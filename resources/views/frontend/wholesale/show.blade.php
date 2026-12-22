@extends('frontend.layouts.app')

@php $excerpt = \Illuminate\Support\Str::limit(preg_replace('/\s+/', ' ', $listing->description), 160); @endphp

@section('meta_title'){{ $listing->name . ' | ' . translate('Wholesale') }}@stop
@section('meta_description'){{ $excerpt }}@stop

@section('meta')
    <meta property="og:title" content="{{ $listing->name }}" />
    <meta property="og:url" content="{{ route('wholesale.show', $listing->slug) }}" />
    <meta property="og:image" content="{{ uploaded_asset($listing->thumbnail_img) }}" />
    <meta property="og:description" content="{{ $excerpt }}" />
@endsection

@section('content')
@php $shop = $listing->seller->shop; @endphp
<section class="mb-4 pt-3">
    <div class="container">
        <div class="mb-2 fs-13">
            <a href="{{ route('wholesale.index') }}" class="text-reset"><i class="las la-arrow-left"></i> {{ translate('All wholesale products') }}</a>
        </div>
        <div class="bg-white border p-3 p-md-4">
            <div class="row">
                <div class="col-lg-5 mb-4">
                    <img id="wholesale-main-image" class="img-fluid w-100" src="{{ uploaded_asset($listing->thumbnail_img) }}" alt="{{ $listing->name }}">
                    @if (count($listing->imageIds()) > 1)
                        <div class="d-flex flex-wrap mt-2">
                            @foreach ($listing->imageIds() as $image)
                                <button type="button" class="btn p-0 border mr-2 mb-2"
                                    onclick="document.getElementById('wholesale-main-image').src = this.firstElementChild.src">
                                    <img class="size-60px img-fit" src="{{ uploaded_asset($image) }}" alt="">
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="col-lg-7">
                    <span class="badge badge-inline badge-soft-primary mb-2">{{ translate('Wholesale') }}</span>
                    <h1 class="fs-20 fw-700 text-dark">{{ $listing->name }}</h1>

                    <table class="table table-borderless table-sm w-auto">
                        <tr>
                            <td class="text-secondary pl-0">{{ translate('Price') }}</td>
                            <td class="fw-700 text-primary fs-16">
                                @if ($listing->unit_price)
                                    {{ single_price($listing->unit_price) }} / {{ $listing->unit }}
                                @else
                                    {{ translate('Contact for price') }}
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="text-secondary pl-0">{{ translate('Minimum order') }}</td>
                            <td>{{ $listing->min_order_qty }} {{ $listing->unit }}</td>
                        </tr>
                        @if ($listing->category)
                            <tr>
                                <td class="text-secondary pl-0">{{ translate('Category') }}</td>
                                <td>{{ $listing->category->getTranslation('name') }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="text-secondary pl-0">{{ translate('Seller') }}</td>
                            <td>
                                @if ($shop)
                                    <a href="{{ route('shop.visit', $shop->slug) }}">{{ $shop->name }}</a>
                                @else
                                    {{ $listing->seller->name }}
                                @endif
                            </td>
                        </tr>
                    </table>

                    <div id="contact-seller" class="border-top pt-3">
                        <h2 class="fs-16 fw-700">{{ translate('Contact Seller') }}</h2>
                        @if (get_setting('conversation_system') != 1)
                            <p class="text-secondary">{{ translate('Messaging is not available at the moment.') }}</p>
                        @elseif (!Auth::check())
                            <a href="{{ route('wholesale.enquire', $listing->slug) }}" class="btn btn-primary">{{ translate('Sign in to message the seller') }}</a>
                        @elseif (Auth::id() == $listing->user_id)
                            <p class="text-secondary">{{ translate('This is your own product.') }}</p>
                        @else
                            <form method="POST" action="{{ route('wholesale.contact', $listing->slug) }}">
                                @csrf
                                <textarea name="message" class="form-control mb-2 @error('message') is-invalid @enderror" rows="4" maxlength="2000" required
                                    placeholder="{{ translate('Tell the seller the quantity you need and your delivery location.') }}">{{ old('message') }}</textarea>
                                @error('message')
                                    <div class="text-danger mb-2">{{ $message }}</div>
                                @enderror
                                <button type="submit" class="btn btn-primary">{{ translate('Send Message') }}</button>
                            </form>
                            <p class="fs-12 text-secondary mt-2">{{ translate('Value Ceylon only passes on your message. Price, payment and delivery are agreed between you and the seller.') }}</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white border p-3 p-md-4 mt-3">
            <h2 class="fs-16 fw-700">{{ translate('Description') }}</h2>
            <div class="text-break">{!! nl2br(e($listing->description)) !!}</div>
        </div>
    </div>
</section>
@endsection
