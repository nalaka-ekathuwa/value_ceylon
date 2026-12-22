@extends('seller.layouts.app')

@section('panel_content')
<div class="aiz-titlebar text-left mt-2 mb-3">
    <h1 class="h3">{{ translate('Prescriptions') }}</h1>
</div>

<div class="card">
    <div class="card-body table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ translate('Patient name') }}</th>
                    <th>{{ translate('Contact number') }}</th>
                    <th>{{ translate('Submitted') }}</th>
                    <th>{{ translate('Status') }}</th>
                    <th class="text-right">{{ translate('Options') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($prescriptions as $prescription)
                    <tr class="{{ $prescription->seller_viewed_at ? '' : 'fw-700' }}">
                        <td>{{ $prescription->id }}</td>
                        <td>{{ $prescription->patient_name }}</td>
                        <td>{{ $prescription->contact_number }}</td>
                        <td>{{ optional($prescription->created_at)->format('d M Y H:i') }}</td>
                        <td>{!! $prescription->status_badge !!}</td>
                        <td class="text-right">
                            <a href="{{ route('seller.prescriptions.show', $prescription->id) }}" class="btn btn-soft-primary btn-sm">{{ translate('View') }}</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted">{{ translate('No prescriptions yet.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="aiz-pagination mt-2">{{ $prescriptions->links() }}</div>
    </div>
</div>
@endsection
