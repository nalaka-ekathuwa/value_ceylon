@extends('seller.layouts.app')

@section('panel_content')
<div class="row">
    <div class="col-lg-10 mx-auto">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0 h6">{{ $listing->exists ? translate('Edit Wholesale Product') : translate('Add Wholesale Product') }}</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ $listing->exists ? route('seller.wholesale.update', $listing->id) : route('seller.wholesale.store') }}">
                    @csrf
                    @include('partials.wholesale_fields')
                    @if (!$listing->exists && !$canPublish)
                        <div class="alert alert-info">{{ translate('This product will be saved first. Buyers see it after you pay for it and the payment is approved.') }}</div>
                    @endif
                    <div class="text-right">
                        <a href="{{ route('seller.wholesale.index') }}" class="btn btn-secondary mr-2">{{ translate('Cancel') }}</a>
                        <button type="submit" class="btn btn-primary">{{ !$listing->exists && $canPublish ? translate('Publish') : translate('Save') }}</button>
                        {{-- Save stays first, so pressing Enter never starts a payment. --}}
                        @if ($listing->exists && $listing->published && in_array($listing->state(), ['not_paid', 'rejected', 'expired']))
                            @php $fee = get_setting('wholesale_listing_fee'); @endphp
                            @if ($canPublish)
                                <button type="submit" name="action" value="publish" class="btn btn-success ml-2">{{ translate('Save & Publish') }}</button>
                            @elseif ($fee !== null && $fee !== '')
                                <button type="submit" name="action" value="pay" class="btn btn-success ml-2">
                                    {{ (float) $fee > 0 ? translate('Save & Pay') . ' ' . single_price($fee) : translate('Save & Request listing') }}
                                </button>
                            @endif
                        @endif
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
