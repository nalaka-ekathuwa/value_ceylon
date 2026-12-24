@extends('seller.layouts.app')

@section('panel_content')
<div class="aiz-titlebar text-left mt-2 mb-3">
    <div class="row align-items-center">
        <div class="col">
            <h1 class="h3">{{ translate('Wholesale Products') }}</h1>
        </div>
        <div class="col-auto">
            <a href="{{ route('seller.wholesale.create') }}" class="btn btn-primary">{{ translate('Add Wholesale Product') }}</a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body">
        @if ($fee === null || $fee === '')
            <span class="text-muted">{{ translate('Payments are not open yet. You can add products now and pay for them later.') }}</span>
        @else
            <div class="h5 mb-1">{{ single_price($fee) }} <span class="fs-13 fw-400 text-muted">/ {{ translate('product') }}</span></div>
            <div class="text-muted">
                {{ translate('Listing period (days)') }}: {{ $days }}<br>
                {{ translate('Add products any time, then pay for each one you want buyers to see.') }}
                {{ translate('A product goes live when its payment is approved.') }}
                {{ translate('Buyers cannot order online. They send you a message.') }}
            </div>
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
                    @php
                        $state = $listing->state();
                        $running = $state === 'live';
                    @endphp
                    <tr>
                        <td>
                            <img src="{{ uploaded_asset($listing->thumbnail_img) }}" class="size-40px img-fit mr-2" alt="">
                            {{ $listing->name }}
                        </td>
                        <td>
                            @if (!$listing->published)
                                <span class="badge badge-inline badge-danger">{{ translate('Hidden by admin') }}</span>
                                <div class="small text-muted">{{ translate('Contact support about this product.') }}</div>
                            @else
                                @php
                                    [$label, $color] = [
                                        'live'     => ['Live', 'success'],
                                        'pending'  => ['Waiting for approval', 'warning'],
                                        'rejected' => ['Payment rejected', 'danger'],
                                        'expired'  => ['Expired', 'dark'],
                                        'not_paid' => ['Not paid', 'secondary'],
                                    ][$state];
                                @endphp
                                <span class="badge badge-inline badge-{{ $color }}">{{ translate($label) }}</span>
                                @if ($state === 'rejected' && $listing->payment->reject_reason)
                                    <div class="small text-danger">{{ $listing->payment->reject_reason }}</div>
                                @endif
                            @endif
                        </td>
                        <td>{{ optional(optional($listing->payment)->expires_at)->format('d M Y H:i') }}</td>
                        <td class="text-right text-nowrap">
                            @if ($running && $listing->published)
                                <a href="{{ route('wholesale.show', $listing->slug) }}" target="_blank" class="btn btn-soft-info btn-sm">{{ translate('View') }}</a>
                            @endif
                            @if ($listing->published && !$running && $state !== 'pending')
                                @if ($openPayment)
                                    <form method="POST" action="{{ route('seller.wholesale.renew', $listing->id) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-success btn-sm">{{ translate('Publish') }}</button>
                                    </form>
                                @elseif ($fee !== null && $fee !== '')
                                    <form method="POST" action="{{ route('seller.wholesale.buy', $listing->id) }}" class="d-inline">
                                        @csrf
                                        <button class="btn btn-success btn-sm">{{ (float) $fee > 0 ? translate('Pay') : translate('Request listing') }}</button>
                                    </form>
                                @endif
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
                    <th>{{ translate('Product') }}</th>
                    <th>{{ translate('Status') }}</th>
                    <th>{{ translate('Expires') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payments as $payment)
                    <tr>
                        <td>{{ $payment->id }}</td>
                        <td>{{ single_price($payment->amount) }}</td>
                        <td>{{ $payment->listings->pluck('name')->implode(', ') ?: '—' }}</td>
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
