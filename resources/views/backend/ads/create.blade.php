@extends('backend.layouts.app')

@section('content')

<div class="row">
    <div class="col-lg-10 mx-auto">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0 h6">{{ translate('Create Ad (no payment)') }}</h5>
            </div>
            <div class="card-body">

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('admin.seller_ads.store') }}" method="POST">
                    @csrf

                    <div class="form-group row">
                        <label class="col-md-3 col-form-label" for="slot">{{ translate('Ad Slot') }} <span class="text-danger">*</span></label>
                        <div class="col-md-9">
                            <select name="slot" id="slot" class="form-control" required>
                                <option value="">{{ translate('-- Choose a slot --') }}</option>
                                @foreach ($pricings as $pricing)
                                    <option value="{{ $pricing->id }}" data-placement="{{ $pricing->placement }}"
                                        @if(old('slot') == $pricing->id) selected @endif>
                                        {{ ucfirst($pricing->placement) }} — {{ $pricing->label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="category-fields d-none">
                        <div class="form-group row">
                            <label class="col-md-3 col-form-label" for="category_id">{{ translate('Category') }} <span class="text-danger">*</span></label>
                            <div class="col-md-9">
                                <select name="category_id" id="category_id" class="form-control">
                                    <option value="">{{ translate('-- Choose a category --') }}</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @if(old('category_id') == $category->id) selected @endif>{{ $category->getTranslation('name') }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="form-group row">
                            <label class="col-md-3 col-form-label" for="subcategory_id">{{ translate('Subcategory') }}</label>
                            <div class="col-md-9">
                                <select name="subcategory_id" id="subcategory_id" class="form-control">
                                    <option value="">{{ translate('-- Whole category --') }}</option>
                                    @foreach ($categories as $category)
                                        @foreach ($category->categories as $sub)
                                            <option value="{{ $sub->id }}" data-parent="{{ $category->id }}" @if(old('subcategory_id') == $sub->id) selected @endif>{{ $sub->getTranslation('name') }}</option>
                                        @endforeach
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-md-3 col-form-label">{{ translate('Ad Image') }} <span class="text-danger">*</span></label>
                        <div class="col-md-9">
                            <div class="input-group" data-toggle="aizuploader" data-type="image">
                                <div class="input-group-prepend">
                                    <div class="input-group-text bg-soft-secondary font-weight-medium">{{ translate('Browse') }}</div>
                                </div>
                                <div class="form-control file-amount">{{ translate('Choose File') }}</div>
                                <input type="hidden" name="media" class="selected-files" value="{{ old('media') }}">
                            </div>
                            <div class="file-preview box sm"></div>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-md-3 col-form-label" for="product_id">{{ translate('Link to Product') }}</label>
                        <div class="col-md-9">
                            <select name="product_id" id="product_id" class="form-control aiz-selectpicker" data-live-search="true">
                                <option value="">{{ translate('-- No product --') }}</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}" @if(old('product_id') == $product->id) selected @endif>{{ $product->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-md-3 col-form-label" for="start_date">{{ translate('Start Date') }} <span class="text-danger">*</span></label>
                        <div class="col-md-9">
                            <input type="date" name="start_date" id="start_date" class="form-control" required
                                min="{{ date('Y-m-d') }}" value="{{ old('start_date', date('Y-m-d')) }}">
                        </div>
                    </div>

                    <div class="form-group row">
                        <label class="col-md-3 col-form-label" for="end_date">{{ translate('End Date') }} <span class="text-danger">*</span></label>
                        <div class="col-md-9">
                            <input type="date" name="end_date" id="end_date" class="form-control" required
                                min="{{ date('Y-m-d') }}" value="{{ old('end_date') }}">
                        </div>
                    </div>

                    <div class="form-group mb-0 text-right">
                        <a href="{{ route('admin.seller_ads.index') }}" class="btn btn-secondary mr-2">{{ translate('Cancel') }}</a>
                        <button type="submit" class="btn btn-primary">{{ translate('Publish Ad') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection

@section('script')
<script type="text/javascript">
    $(document).ready(function () {
        function toggleCategoryFields() {
            var isCategory = $('#slot option:selected').data('placement') === 'category';
            $('.category-fields').toggleClass('d-none', !isCategory);
        }

        function filterSubcategories() {
            var parent = $('#category_id').val();
            $('#subcategory_id option[data-parent]').each(function () {
                var match = String($(this).data('parent')) === parent;
                $(this).prop('hidden', !match).prop('disabled', !match);
            });
            if ($('#subcategory_id option:selected').prop('disabled')) {
                $('#subcategory_id').val('');
            }
        }

        $('#slot').on('change', toggleCategoryFields);
        $('#category_id').on('change', filterSubcategories);
        toggleCategoryFields();
        filterSubcategories();
    });
</script>
@endsection
