@extends('backend.layouts.app')

@section('content')
<a href="{{ route('admin.prescriptions.index') }}" class="btn btn-soft-secondary btn-sm mb-3">{{ translate('Back to list') }}</a>

@include('partials.prescription_details')

@if ($prescription->seller_note)
    <div class="card">
        <div class="card-header"><h5 class="mb-0 h6">{{ translate('Pharmacy note') }}</h5></div>
        <div class="card-body" style="white-space: pre-line">{{ $prescription->seller_note }}</div>
    </div>
@endif
@endsection
