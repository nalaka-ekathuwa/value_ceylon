@extends('frontend.layouts.app')

@section('meta_title'){{ translate('Wholesale') . ' | ' . get_setting('website_name') }}@stop
@section('meta_description'){{ translate('Wholesale products from sellers on Value Ceylon. Contact the seller directly.') }}@stop

@section('content')
    <section class="mb-4 pt-4">
        <div class="container sm-px-0 pt-2">
            <form id="search-form" action="{{ route('wholesale.index') }}" method="GET">
                <div class="row">

                    <!-- Sidebar Filters -->
                    <div class="col-xl-3">
                        <div class="aiz-filter-sidebar collapse-sidebar-wrap sidebar-xl sidebar-right z-1035">
                            <div class="overlay overlay-fixed dark c-pointer" data-toggle="class-toggle" data-target=".aiz-filter-sidebar" data-same=".filter-sidebar-thumb"></div>
                            <div class="collapse-sidebar c-scrollbar-light text-left">
                                <div class="d-flex d-xl-none justify-content-between align-items-center pl-3 border-bottom">
                                    <h3 class="h6 mb-0 fw-600">{{ translate('Filters') }}</h3>
                                    <button type="button" class="btn btn-sm p-2 filter-sidebar-thumb" data-toggle="class-toggle" data-target=".aiz-filter-sidebar">
                                        <i class="las la-times la-2x"></i>
                                    </button>
                                </div>

                                <!-- Categories -->
                                <div class="bg-white border mb-3">
                                    <div class="fs-16 fw-700 p-3">
                                        <a href="#collapse_1" class="dropdown-toggle filter-section text-dark d-flex align-items-center justify-content-between" data-toggle="collapse">
                                            {{ translate('Categories') }}
                                        </a>
                                    </div>
                                    <div class="collapse show" id="collapse_1">
                                        <ul class="p-3 mb-0 list-unstyled">
                                            @if ($category)
                                                <li class="mb-3">
                                                    <a class="text-reset fs-14 fw-600 hov-text-primary" href="{{ route('wholesale.index') }}">
                                                        <i class="las la-angle-left"></i> {{ translate('All Categories') }}
                                                    </a>
                                                </li>
                                                <input type="hidden" name="category" value="{{ $category->slug }}">
                                            @endif
                                            @forelse ($categories as $item)
                                                <li class="mb-3 text-dark">
                                                    <a class="text-reset fs-14 hov-text-primary @if ($category && $category->id == $item->id) fw-700 @endif"
                                                        href="{{ route('wholesale.index', ['category' => $item->slug]) }}">
                                                        {{ $item->getTranslation('name') }}
                                                    </a>
                                                </li>
                                            @empty
                                                <li class="fs-14 text-secondary">{{ translate('No categories yet.') }}</li>
                                            @endforelse
                                        </ul>
                                    </div>
                                </div>

                                <!-- Price range: a slider needs two different prices -->
                                @if ($price_ceiling > $price_floor)
                                    <div class="bg-white border mb-3">
                                        <div class="fs-16 fw-700 p-3">{{ translate('Price range') }}</div>
                                        <div class="p-3 mr-3">
                                            <div class="aiz-range-slider">
                                                <div id="input-slider-range" data-range-value-min="{{ $price_floor }}" data-range-value-max="{{ $price_ceiling }}"></div>
                                                <div class="row mt-2">
                                                    <div class="col-6">
                                                        <span class="range-slider-value value-low fs-14 fw-600 opacity-70"
                                                            data-range-value-low="{{ $min_price ?? $price_floor }}" id="input-slider-range-value-low"></span>
                                                    </div>
                                                    <div class="col-6 text-right">
                                                        <span class="range-slider-value value-high fs-14 fw-600 opacity-70"
                                                            data-range-value-high="{{ $max_price ?? $price_ceiling }}" id="input-slider-range-value-high"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                                <input type="hidden" name="min_price" value="{{ $min_price }}">
                                <input type="hidden" name="max_price" value="{{ $max_price }}">
                            </div>
                        </div>
                    </div>

                    <!-- Contents -->
                    <div class="col-xl-9">
                        <!-- Breadcrumb -->
                        <ul class="breadcrumb bg-transparent py-0 px-1">
                            <li class="breadcrumb-item has-transition opacity-50 hov-opacity-100">
                                <a class="text-reset" href="{{ route('home') }}">{{ translate('Home') }}</a>
                            </li>
                            @if ($category)
                                <li class="breadcrumb-item opacity-50 hov-opacity-100">
                                    <a class="text-reset" href="{{ route('wholesale.index') }}">{{ translate('Wholesale') }}</a>
                                </li>
                                <li class="text-dark fw-600 breadcrumb-item">"{{ $category->getTranslation('name') }}"</li>
                            @else
                                <li class="text-dark fw-700 breadcrumb-item">"{{ translate('Wholesale') }}"</li>
                            @endif
                        </ul>

                        <!-- Top Filters -->
                        <div class="row gutters-5 flex-wrap align-items-center">
                            <div class="col-lg col-10">
                                <h1 class="fs-20 fs-md-24 fw-700 text-dark">
                                    @if ($category)
                                        {{ $category->getTranslation('name') }}
                                    @elseif ($q !== '')
                                        {{ translate('Search result for ') }}"{{ $q }}"
                                    @else
                                        {{ translate('Wholesale Products') }}
                                    @endif
                                </h1>
                            </div>
                            <div class="col-2 col-lg-auto d-xl-none mb-lg-3 text-right">
                                <button type="button" class="btn btn-icon p-0" data-toggle="class-toggle" data-target=".aiz-filter-sidebar">
                                    <i class="la la-filter la-2x"></i>
                                </button>
                            </div>
                            <!-- Search -->
                            <div class="col-12 col-md-6 col-lg-auto mb-3 w-lg-250px">
                                <div class="input-group input-group-sm">
                                    <input type="search" name="q" class="form-control form-control-sm rounded-0" style="height: 39px;" placeholder="{{ translate('Search wholesale products') }}" value="{{ $q }}">
                                    <div class="input-group-append">
                                        <button class="btn btn-primary btn-sm rounded-0 px-3 py-0" style="height: 39px;" type="submit" aria-label="{{ translate('Search') }}">
                                            <i class="la la-search"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-lg-auto mb-3 w-lg-200px">
                                <select class="form-control form-control-sm aiz-selectpicker rounded-0" name="sort_by" onchange="filter()">
                                    <option value="">{{ translate('Sort by') }}</option>
                                    @foreach (['newest' => 'Newest', 'oldest' => 'Oldest', 'price-asc' => 'Price low to high', 'price-desc' => 'Price high to low'] as $value => $label)
                                        <option value="{{ $value }}" @if ($sort === $value) selected @endif>{{ translate($label) }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <p class="text-secondary">{{ translate('These products are not sold online. Open a product and message the seller.') }}</p>

                        <!-- Products -->
                        @if ($listings->isEmpty())
                            <div class="bg-white border p-5 text-center text-secondary">{{ translate('No wholesale products found.') }}</div>
                        @else
                            <div class="row gutters-10 row-cols-xxl-4 row-cols-xl-3 row-cols-lg-4 row-cols-md-3 row-cols-2">
                                @foreach ($listings as $listing)
                                    <div class="col" style="margin-bottom: 20px;">
                                        <div class="aiz-card-box h-100 bg-white p-2 hov-scale-img text-center">
                                            <a href="{{ route('wholesale.show', $listing->slug) }}" class="d-block overflow-hidden" style="aspect-ratio: 1 / 1;">
                                                <img class="img-fit lazyload has-transition h-100" alt="{{ $listing->name }}"
                                                    src="{{ static_asset('assets/img/placeholder.jpg') }}" data-src="{{ uploaded_asset($listing->thumbnail_img) }}"
                                                    onerror="this.onerror=null;this.src='{{ static_asset('assets/img/placeholder.jpg') }}';">
                                            </a>
                                            <div class="p-2 p-md-3">
                                                <h3 class="fw-400 fs-13 text-truncate-2 lh-1-4 mb-0 h-35px">
                                                    <a href="{{ route('wholesale.show', $listing->slug) }}" class="d-block text-reset hov-text-primary">{{ $listing->name }}</a>
                                                </h3>
                                                <div class="fs-14 mt-3">
                                                    @if ($listing->unit_price)
                                                        <span class="fw-700 text-primary">{{ single_price($listing->unit_price) }}</span>
                                                        <span class="text-secondary">/ {{ $listing->unit }}</span>
                                                    @else
                                                        <span class="fw-700 text-primary">{{ translate('Contact for price') }}</span>
                                                    @endif
                                                </div>
                                                <div class="fs-12 text-secondary mt-1">{{ translate('Minimum order') }}: {{ $listing->min_order_qty }} {{ $listing->unit }}</div>
                                                <div class="fs-12 text-secondary text-truncate">{{ optional($listing->seller->shop)->name ?: $listing->seller->name }}</div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="aiz-pagination mt-4">{{ $listings->links() }}</div>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </section>
@endsection

@section('script')
    <script type="text/javascript">
        function filter(){
            $('#search-form').submit();
        }
        function rangefilter(arg){
            $('input[name=min_price]').val(arg[0]);
            $('input[name=max_price]').val(arg[1]);
            filter();
        }
    </script>
@endsection
