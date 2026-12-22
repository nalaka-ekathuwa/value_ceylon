@extends('seller.layouts.app')

@section('panel_content')
<a href="{{ route('seller.prescriptions.index') }}" class="btn btn-soft-secondary btn-sm mb-3">{{ translate('Back to list') }}</a>

@include('partials.prescription_details')

<div class="card">
    <div class="card-header"><h5 class="mb-0 h6">{{ translate('Your response') }}</h5></div>
    <div class="card-body">
        <form method="POST" action="{{ route('seller.prescriptions.update', $prescription->id) }}">
            @csrf
            <div class="form-group">
                <label for="status">{{ translate('Status') }}</label>
                <select name="status" id="status" class="form-control text-capitalize">
                    @foreach (\App\Models\Prescription::STATUSES as $value => $label)
                        <option value="{{ $value }}" @if (old('status', $prescription->status) === $value) selected @endif>{{ translate($label) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="seller_note">{{ translate('Note to the customer') }}</label>
                <textarea name="seller_note" id="seller_note" class="form-control" rows="4" maxlength="2000">{{ old('seller_note', $prescription->seller_note) }}</textarea>
            </div>
            <button type="submit" class="btn btn-primary">{{ translate('Save') }}</button>
        </form>
    </div>
</div>
@endsection
