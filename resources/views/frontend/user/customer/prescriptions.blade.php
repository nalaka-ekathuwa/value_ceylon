@extends('frontend.layouts.user_panel')

@section('panel_content')
<div class="aiz-titlebar text-left mt-2 mb-3">
    <div class="row align-items-center">
        <div class="col"><h1 class="fs-20 fw-700 text-dark">{{ translate('My Prescriptions') }}</h1></div>
        <div class="col-auto">
            <a href="{{ route('customer.upload-presctiption') }}" class="btn btn-primary btn-sm">{{ translate('Upload Prescription') }}</a>
        </div>
    </div>
</div>

@forelse ($prescriptions as $prescription)
    <div class="card rounded-0 shadow-none border">
        <div class="card-body">
            <div class="d-flex justify-content-between flex-wrap">
                <div class="fw-700">#{{ $prescription->id }} &middot; {{ optional(optional($prescription->seller)->shop)->name ?? '—' }}</div>
                <div>{!! $prescription->status_badge !!}</div>
            </div>
            <div class="text-muted fs-13">
                {{ $prescription->patient_name }} &middot; {{ optional($prescription->created_at)->format('d M Y H:i') }}
            </div>
            @if ($prescription->seller_note)
                <div class="alert alert-info mt-2 mb-0" style="white-space: pre-line">{{ $prescription->seller_note }}</div>
            @endif
            <div class="mt-2">
                @foreach ($prescription->files ?? [] as $index => $path)
                    <a href="{{ route('prescription.file', [$prescription->id, $index]) }}" target="_blank" rel="noopener" class="btn btn-soft-secondary btn-sm mr-1 mb-1">
                        <i class="las {{ \Illuminate\Support\Str::endsWith($path, '.pdf') ? 'la-file-pdf' : 'la-file-image' }}"></i>
                        {{ translate('File') }} {{ $index + 1 }}
                    </a>
                @endforeach
            </div>
        </div>
    </div>
@empty
    <div class="card rounded-0 shadow-none border">
        <div class="card-body text-center text-muted">{{ translate('You have not uploaded a prescription yet.') }}</div>
    </div>
@endforelse

<div class="aiz-pagination mt-2">{{ $prescriptions->links() }}</div>
@endsection
