@extends('backend.layouts.app')

@section('content')
<div class="aiz-titlebar text-left mt-2 mb-3">
    <h1 class="h3">{{ translate('Prescriptions') }}</h1>
</div>

<div class="card">
    <div class="card-header">
        <form method="GET" class="form-row w-100">
            <div class="col-md-5 mb-2 mb-md-0">
                <input type="text" name="search" value="{{ $search }}" class="form-control" placeholder="{{ translate('Number, patient, phone or pharmacy') }}">
            </div>
            <div class="col-md-3 mb-2 mb-md-0">
                <select name="status" class="form-control">
                    <option value="">{{ translate('All statuses') }}</option>
                    @foreach (\App\Models\Prescription::STATUSES as $value => $label)
                        <option value="{{ $value }}" @if ($status === $value) selected @endif>{{ translate($label) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto"><button type="submit" class="btn btn-primary">{{ translate('Filter') }}</button></div>
        </form>
    </div>
    <div class="card-body table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>{{ translate('Patient name') }}</th>
                    <th>{{ translate('Customer') }}</th>
                    <th>{{ translate('Pharmacy') }}</th>
                    <th>{{ translate('Submitted') }}</th>
                    <th>{{ translate('Status') }}</th>
                    <th class="text-right">{{ translate('Options') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($prescriptions as $prescription)
                    <tr>
                        <td>{{ $prescription->id }}</td>
                        <td>{{ $prescription->patient_name }}</td>
                        <td>{{ optional($prescription->user)->name ?? '—' }}</td>
                        <td>{{ optional(optional($prescription->seller)->shop)->name ?? '—' }}</td>
                        <td>{{ optional($prescription->created_at)->format('d M Y H:i') }}</td>
                        <td>{!! $prescription->status_badge !!}</td>
                        <td class="text-right text-nowrap">
                            <a href="{{ route('admin.prescriptions.show', $prescription->id) }}" class="btn btn-soft-primary btn-sm">{{ translate('View') }}</a>
                            <form method="POST" action="{{ route('admin.prescriptions.destroy', $prescription->id) }}" class="d-inline"
                                onsubmit="return confirm(@js(translate('Delete this prescription and its files? This cannot be undone.')))">
                                @csrf
                                <button class="btn btn-soft-danger btn-sm">{{ translate('Delete') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted">{{ translate('No prescriptions found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <div class="aiz-pagination mt-2">{{ $prescriptions->links() }}</div>
    </div>
</div>
@endsection
