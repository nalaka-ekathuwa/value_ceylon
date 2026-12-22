@extends('backend.layouts.app')

@section('content')
<div class="aiz-titlebar text-left mt-2 mb-3">
    <div class="row align-items-center">
        <div class="col">
            <h1 class="h3">{{ translate('Wholesale Listings') }}</h1>
        </div>
        <div class="col-auto">
            <a href="{{ route('wholesale.index') }}" target="_blank" class="btn btn-soft-secondary">{{ translate('View page') }}</a>
            <a href="{{ route('admin.wholesale.create') }}" class="btn btn-primary">{{ translate('Add Product') }}</a>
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

<div class="card">
    <div class="card-header">
        <h5 class="mb-0 h6">{{ translate('Payments') }}</h5>
        <span class="text-muted">{{ translate('Approved total') }}: {{ single_price($revenue) }}</span>
    </div>
    <div class="card-body table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ translate('Seller') }}</th>
                    <th>{{ translate('Amount') }}</th>
                    <th>{{ translate('Method / Reference') }}</th>
                    <th>{{ translate('Products used') }}</th>
                    <th>{{ translate('Status') }}</th>
                    <th>{{ translate('Expires') }}</th>
                    <th class="text-right">{{ translate('Options') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payments as $payment)
                    <tr>
                        <td>{{ $payment->id }}</td>
                        <td>{{ optional($payment->seller)->name }}<div class="small text-muted">{{ optional(optional($payment->seller)->shop)->name }}</div></td>
                        <td>{{ single_price($payment->amount) }}</td>
                        <td>{{ $payment->payment_method }}<div class="small text-muted">{{ $payment->transaction_id }}</div></td>
                        <td>{{ $payment->listings_count }} / {{ $payment->products_allowed }}</td>
                        <td>{!! $payment->status_badge !!}</td>
                        <td>{{ optional($payment->expires_at)->format('d M Y H:i') }}</td>
                        <td class="text-right">
                            @if ($payment->status === 'pending_approval')
                                <form method="POST" action="{{ route('admin.wholesale.approve', $payment->id) }}" class="d-inline">
                                    @csrf
                                    <button class="btn btn-soft-success btn-sm">{{ translate('Approve') }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.wholesale.reject', $payment->id) }}" class="mt-1 d-flex justify-content-end">
                                    @csrf
                                    <input type="text" name="reason" class="form-control form-control-sm mr-1 w-150px" maxlength="500" placeholder="{{ translate('Reason') }}">
                                    <button class="btn btn-soft-danger btn-sm">{{ translate('Reject') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted">{{ translate('No payments yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $payments->links() }}
    </div>
</div>

<div class="card">
    <div class="card-header"><h5 class="mb-0 h6">{{ translate('Products') }}</h5></div>
    <div class="card-body table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>{{ translate('Product') }}</th>
                    <th>{{ translate('Seller') }}</th>
                    <th>{{ translate('Status') }}</th>
                    <th class="text-right">{{ translate('Options') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($listings as $listing)
                    @php $running = $listing->payment && $listing->payment->isRunning(); @endphp
                    <tr>
                        <td>
                            <img src="{{ uploaded_asset($listing->thumbnail_img) }}" class="size-40px img-fit mr-2" alt="">
                            {{ $listing->name }}
                        </td>
                        <td>{{ optional($listing->seller)->name }}</td>
                        <td>{{ !$listing->published ? translate('Hidden') : ($running ? translate('Live') : translate('Expired')) }}</td>
                        <td class="text-right text-nowrap">
                            @if ($running && $listing->published)
                                <a href="{{ route('wholesale.show', $listing->slug) }}" target="_blank" class="btn btn-soft-info btn-sm">{{ translate('View') }}</a>
                            @endif
                            <form method="POST" action="{{ route('admin.wholesale.toggle', $listing->id) }}" class="d-inline">
                                @csrf
                                <button class="btn btn-soft-warning btn-sm">{{ $listing->published ? translate('Unpublish') : translate('Publish') }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.wholesale.destroy', $listing->id) }}" class="d-inline"
                                onsubmit="return confirm('{{ translate('Delete this product?') }}')">
                                @csrf
                                <button class="btn btn-soft-danger btn-sm">{{ translate('Delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted">{{ translate('No wholesale products yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        {{ $listings->links() }}
    </div>
</div>
@endsection
