@extends('seller.layouts.app')

@section('panel_content')
<div class="aiz-titlebar text-left mt-2 mb-3">
    <div class="row align-items-center">
        <div class="col">
            <h1 class="h3">{{ translate('Wholesale Products') }}</h1>
        </div>
        @if ($openPayment)
            <div class="col-auto">
                <a href="{{ route('seller.wholesale.create') }}" class="btn btn-primary">{{ translate('Add Wholesale Product') }}</a>
            </div>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between">
        @if ($fee === null || $fee === '')
            <span class="text-muted">{{ translate('Wholesale listings are not open yet.') }}</span>
        @else
            <div class="mb-2 mb-md-0">
                <div class="h5 mb-1">{{ single_price($fee) }}</div>
                <div class="text-muted">
                    {{ translate('Products per payment') }}: {{ $allowed }} &middot; {{ translate('Listing period (days)') }}: {{ $days }}<br>
                    {{ translate('Buyers cannot order online. They send you a message.') }}
                    {{ translate('The period starts when your payment is approved.') }}
                </div>
            </div>
            <form method="POST" action="{{ route('seller.wholesale.buy') }}">
                @csrf
                <button type="submit" class="btn btn-soft-primary">
                    {{ (float) $fee > 0 ? translate('Pay by card') : translate('Request listing') }}
                </button>
            </form>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-header"><h5 class="mb-0 h6">{{ translate('My Products') }}</h5></div>
    <div class="card-body table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>{{ translate('Product') }}</th>
                    <th>{{ translate('Status') }}</th>
                    <th>{{ translate('Expires') }}</th>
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
                        <td>
                            @if (!$listing->published)
                                <span class="badge badge-inline badge-danger">{{ translate('Hidden by admin') }}</span>
                            @elseif ($running)
                                <span class="badge badge-inline badge-success">{{ translate('Live') }}</span>
                            @else
                                <span class="badge badge-inline badge-dark">{{ translate('Expired') }}</span>
                            @endif
                        </td>
                        <td>{{ optional(optional($listing->payment)->expires_at)->format('d M Y H:i') }}</td>
                        <td class="text-right text-nowrap">
                            @if ($running && $listing->published)
                                <a href="{{ route('wholesale.show', $listing->slug) }}" target="_blank" class="btn btn-soft-info btn-sm">{{ translate('View') }}</a>
                            @endif
                            @if (!$running && $openPayment)
                                <form method="POST" action="{{ route('seller.wholesale.renew', $listing->id) }}" class="d-inline">
                                    @csrf
                                    <button class="btn btn-soft-success btn-sm">{{ translate('Renew') }}</button>
                                </form>
                            @endif
                            <a href="{{ route('seller.wholesale.edit', $listing->id) }}" class="btn btn-soft-primary btn-sm">{{ translate('Edit') }}</a>
                            <form method="POST" action="{{ route('seller.wholesale.destroy', $listing->id) }}" class="d-inline"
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
    </div>
</div>

<div class="card">
    <div class="card-header"><h5 class="mb-0 h6">{{ translate('Payments') }}</h5></div>
    <div class="card-body table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ translate('Amount') }}</th>
                    <th>{{ translate('Products used') }}</th>
                    <th>{{ translate('Status') }}</th>
                    <th>{{ translate('Expires') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payments as $payment)
                    <tr>
                        <td>{{ $payment->id }}</td>
                        <td>{{ single_price($payment->amount) }}</td>
                        <td>{{ $payment->listings_count }} / {{ $payment->products_allowed }}</td>
                        <td>
                            {!! $payment->status_badge !!}
                            @if ($payment->reject_reason)
                                <div class="small text-danger">{{ $payment->reject_reason }}</div>
                            @endif
                        </td>
                        <td>{{ optional($payment->expires_at)->format('d M Y H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted">{{ translate('No payments yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
