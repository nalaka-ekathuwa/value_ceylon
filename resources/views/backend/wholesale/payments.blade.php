@extends('backend.layouts.app')

@section('content')
<div class="aiz-titlebar text-left mt-2 mb-3">
    <div class="row align-items-center">
        <div class="col">
            <h1 class="h3">{{ translate('Wholesale Payments') }}</h1>
        </div>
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
@endsection
