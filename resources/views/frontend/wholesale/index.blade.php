@extends('frontend.layouts.app')

@section('meta_title'){{ translate('Wholesale') . ' | ' . get_setting('website_name') }}@stop
@section('meta_description'){{ translate('Wholesale products from sellers on Value Ceylon. Contact the seller directly.') }}@stop

@section('content')
<section class="mb-4 pt-4">
    <div class="container">
        <h1 class="fs-24 fw-700 text-dark mb-1">{{ translate('Wholesale Products') }}</h1>
        <p class="text-secondary">{{ translate('These products are not sold online. Open a product and message the seller.') }}</p>

        <form method="GET" action="{{ route('wholesale.index') }}" class="row gutters-10 mb-4">
            <div class="col-md-6 mb-2">
                <input type="search" name="q" class="form-control" placeholder="{{ translate('Search wholesale products') }}" value="{{ $q }}">
            </div>
            <div class="col-md-4 mb-2">
                <select name="category" class="form-control">
                    <option value="">{{ translate('All categories') }}</option>
                    @foreach ($categories as $item)
                        <option value="{{ $item->slug }}" @if ($category && $category->id == $item->id) selected @endif>{{ $item->getTranslation('name') }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 mb-2">
                <button class="btn btn-primary btn-block">{{ translate('Search') }}</button>
            </div>
        </form>

        @if ($listings->isEmpty())
            <div class="bg-white border p-5 text-center text-secondary">{{ translate('No wholesale products found.') }}</div>
        @else
            <div class="row gutters-10">
                @foreach ($listings as $listing)
                    <div class="col-6 col-md-4 col-lg-3 mb-3">
                        <a href="{{ route('wholesale.show', $listing->slug) }}" class="d-block bg-white border h-100 text-reset hov-shadow-md has-transition">
                            <img class="img-fit lazyload w-100 h-160px h-md-220px" alt="{{ $listing->name }}"
                                src="{{ static_asset('assets/img/placeholder.jpg') }}" data-src="{{ uploaded_asset($listing->thumbnail_img) }}">
                            <div class="p-3">
                                <h2 class="fs-14 fw-700 text-truncate-2 mb-2">{{ $listing->name }}</h2>
                                <div class="text-primary fw-700">
                                    @if ($listing->unit_price)
                                        {{ single_price($listing->unit_price) }} <span class="opacity-70 fw-400">/ {{ $listing->unit }}</span>
                                    @else
                                        {{ translate('Contact for price') }}
                                    @endif
                                </div>
                                <div class="fs-12 text-secondary">{{ translate('Minimum order') }}: {{ $listing->min_order_qty }} {{ $listing->unit }}</div>
                                <div class="fs-12 text-secondary text-truncate">{{ optional($listing->seller->shop)->name ?: $listing->seller->name }}</div>
                            </div>
                        </a>
                    </div>
                @endforeach
            </div>
            <div class="aiz-pagination">{{ $listings->links() }}</div>
        @endif
    </div>
</section>
@endsection
