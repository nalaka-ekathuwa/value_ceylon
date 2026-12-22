@extends('backend.layouts.app')

@section('content')
<div class="row">
    <div class="col-lg-10 mx-auto">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0 h6">{{ translate('Add Wholesale Product (no payment)') }}</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.wholesale.store') }}">
                    @csrf
                    @include('partials.wholesale_fields')
                    <div class="text-right">
                        <a href="{{ route('admin.wholesale.index') }}" class="btn btn-secondary mr-2">{{ translate('Cancel') }}</a>
                        <button type="submit" class="btn btn-primary">{{ translate('Publish') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
