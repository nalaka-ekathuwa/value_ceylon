{{-- Shared by the seller and admin forms. Expects $listing and $categories. --}}
@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="form-group row">
    <label class="col-md-3 col-form-label" for="name">{{ translate('Product Name') }} <span class="text-danger">*</span></label>
    <div class="col-md-9">
        <input type="text" name="name" id="name" class="form-control" maxlength="200" required value="{{ old('name', $listing->name) }}">
    </div>
</div>

<div class="form-group row">
    <label class="col-md-3 col-form-label" for="category_id">{{ translate('Category') }}</label>
    <div class="col-md-9">
        <select name="category_id" id="category_id" class="form-control aiz-selectpicker" data-live-search="true">
            <option value="">{{ translate('-- No category --') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @if (old('category_id', $listing->category_id) == $category->id) selected @endif>{{ $category->getTranslation('name') }}</option>
                @foreach ($category->childrenCategories as $child)
                    <option value="{{ $child->id }}" @if (old('category_id', $listing->category_id) == $child->id) selected @endif>-- {{ $child->getTranslation('name') }}</option>
                @endforeach
            @endforeach
        </select>
    </div>
</div>

<div class="form-group row">
    <label class="col-md-3 col-form-label" for="min_order_qty">{{ translate('Minimum Order Quantity') }} <span class="text-danger">*</span></label>
    <div class="col-md-5 mb-2 mb-md-0">
        <input type="number" name="min_order_qty" id="min_order_qty" class="form-control" min="1" step="1" required value="{{ old('min_order_qty', $listing->min_order_qty) }}">
    </div>
    <div class="col-md-4">
        <input type="text" name="unit" class="form-control" maxlength="30" required placeholder="{{ translate('Unit, e.g. kg, pieces') }}" value="{{ old('unit', $listing->unit) }}">
    </div>
</div>

<div class="form-group row">
    <label class="col-md-3 col-form-label" for="unit_price">{{ translate('Price per unit') }} ({{ get_system_default_currency()->symbol }})</label>
    <div class="col-md-9">
        <input type="number" name="unit_price" id="unit_price" class="form-control" min="0.01" step="0.01" value="{{ old('unit_price', $listing->unit_price) }}">
        <small class="text-muted">{{ translate('Leave empty to show "Contact for price".') }}</small>
    </div>
</div>

<div class="form-group row">
    <label class="col-md-3 col-form-label">{{ translate('Main Image') }} <span class="text-danger">*</span></label>
    <div class="col-md-9">
        <div class="input-group" data-toggle="aizuploader" data-type="image">
            <div class="input-group-prepend">
                <div class="input-group-text bg-soft-secondary font-weight-medium">{{ translate('Browse') }}</div>
            </div>
            <div class="form-control file-amount">{{ translate('Choose File') }}</div>
            <input type="hidden" name="thumbnail_img" class="selected-files" value="{{ old('thumbnail_img', $listing->thumbnail_img) }}">
        </div>
        <div class="file-preview box sm"></div>
    </div>
</div>

<div class="form-group row">
    <label class="col-md-3 col-form-label">{{ translate('More Images') }}</label>
    <div class="col-md-9">
        <div class="input-group" data-toggle="aizuploader" data-type="image" data-multiple="true">
            <div class="input-group-prepend">
                <div class="input-group-text bg-soft-secondary font-weight-medium">{{ translate('Browse') }}</div>
            </div>
            <div class="form-control file-amount">{{ translate('Choose File') }}</div>
            <input type="hidden" name="photos" class="selected-files" value="{{ old('photos', $listing->photos) }}">
        </div>
        <div class="file-preview box sm"></div>
    </div>
</div>

<div class="form-group row">
    <label class="col-md-3 col-form-label" for="description">{{ translate('Description') }} <span class="text-danger">*</span></label>
    <div class="col-md-9">
        <textarea name="description" id="description" class="form-control" rows="8" maxlength="5000" required>{{ old('description', $listing->description) }}</textarea>
    </div>
</div>
