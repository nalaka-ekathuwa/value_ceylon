@extends('backend.layouts.app')

@section('content')
<div class="aiz-titlebar text-left mt-2 mb-3">
    <div class="row align-items-center">
        <div class="col">
            <h1 class="h3">{{ translate('Wholesale Settings') }}</h1>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h5 class="mb-0 h6">{{ translate('Settings') }}</h5></div>
    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ route('admin.wholesale.settings') }}" class="row align-items-end">
            @csrf
            <div class="col-md-3 form-group">
                <label>{{ translate('Listing fee') }}</label>
                <input type="number" name="wholesale_listing_fee" class="form-control" min="0" step="0.01" required value="{{ get_setting('wholesale_listing_fee') }}">
            </div>
            <div class="col-md-3 form-group">
                <label>{{ translate('Listing period (days)') }}</label>
                <input type="number" name="wholesale_listing_days" class="form-control" min="1" required value="{{ get_setting('wholesale_listing_days', 30) }}">
            </div>
            <div class="col-md-3 form-group">
                <label>{{ translate('Products per payment') }}</label>
                <input type="number" name="wholesale_listing_products" class="form-control" min="1" required value="{{ get_setting('wholesale_listing_products', 1) }}">
            </div>
            <div class="col-md-3 form-group">
                <button class="btn btn-primary">{{ translate('Save') }}</button>
            </div>
        </form>
        @if (get_setting('wholesale_listing_fee') === null)
            <div class="text-warning">{{ translate('Sellers cannot pay until you set the fee.') }}</div>
        @endif
        <div class="text-muted">{{ translate('Changes apply to new payments only.') }}</div>
    </div>
</div>
@endsection
