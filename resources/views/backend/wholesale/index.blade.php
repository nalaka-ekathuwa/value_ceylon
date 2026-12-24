@extends('backend.layouts.app')

@section('content')
<div class="aiz-titlebar text-left mt-2 mb-3">
    <div class="row align-items-center">
        <div class="col">
            <h1 class="h3">{{ translate('Wholesale Products') }}</h1>
        </div>
        <div class="col-auto">
            <a href="{{ route('wholesale.index') }}" target="_blank" class="btn btn-soft-secondary">{{ translate('View page') }}</a>
            <a href="{{ route('admin.wholesale.create') }}" class="btn btn-primary">{{ translate('Add Product') }}</a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header"><h5 class="mb-0 h6">{{ translate('Products') }}</h5></div>
    <div class="card-body table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>{{ translate('Product') }}</th>
                    <th>{{ translate('Seller') }}</th>
                    <th>{{ translate('Status') }}</th>
                    <th class="text-right">{{ translate('Options') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($listings as $listing)
                    @php $running = $listing->state() === 'live'; @endphp
                    <tr>
                        <td>
                            <img src="{{ uploaded_asset($listing->thumbnail_img) }}" class="size-40px img-fit mr-2" alt="">
                            {{ $listing->name }}
                        </td>
                        <td>{{ optional($listing->seller)->name }}</td>
                        <td>{{ !$listing->published ? translate('Hidden') : translate(['live' => 'Live', 'pending' => 'Waiting for approval', 'rejected' => 'Payment rejected', 'expired' => 'Expired', 'not_paid' => 'Not paid'][$listing->state()]) }}</td>
                        <td class="text-right text-nowrap">
                            @if ($running && $listing->published)
                                <a href="{{ route('wholesale.show', $listing->slug) }}" target="_blank" class="btn btn-soft-info btn-sm">{{ translate('View') }}</a>
                            @endif
                            <form method="POST" action="{{ route('admin.wholesale.toggle', $listing->id) }}" class="d-inline">
                                @csrf
                                <button class="btn btn-soft-warning btn-sm">{{ $listing->published ? translate('Hide') : translate('Unhide') }}</button>
                            </form>
                            <form method="POST" action="{{ route('admin.wholesale.destroy', $listing->id) }}" class="d-inline"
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
        {{ $listings->links() }}
    </div>
</div>
@endsection
