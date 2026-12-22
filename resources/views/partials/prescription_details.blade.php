<div class="card">
    <div class="card-header"><h5 class="mb-0 h6">{{ translate('Prescription') }} #{{ $prescription->id }} {!! $prescription->status_badge !!}</h5></div>
    <div class="card-body">
        <table class="table table-borderless mb-0">
            @foreach ([
                'Submitted' => optional($prescription->created_at)->format('d M Y H:i'),
                'Pharmacy' => optional(optional($prescription->seller)->shop)->name,
                'Customer account' => optional($prescription->user)->name,
                'Patient name' => $prescription->patient_name,
                'Patient age' => $prescription->patient_age,
                'Gender' => ucfirst((string) $prescription->gender),
                'Contact number' => $prescription->contact_number,
                'Delivery address' => $prescription->address,
                'Duration' => $prescription->duration_label,
                'Delivery method' => $prescription->delivery_label,
                'Allow substitutes' => ucfirst((string) $prescription->substitutes),
                'Allergies and notes' => $prescription->allergies,
            ] as $label => $value)
                <tr>
                    <th class="w-25 pl-0">{{ translate($label) }}</th>
                    <td style="white-space: pre-line">{{ $value !== null && $value !== '' ? $value : '—' }}</td>
                </tr>
            @endforeach
        </table>
    </div>
</div>

<div class="card">
    <div class="card-header"><h5 class="mb-0 h6">{{ translate('Documents') }}</h5></div>
    <div class="card-body d-flex flex-wrap">
        @forelse ($prescription->files ?? [] as $index => $path)
            <div class="border rounded p-2 mr-3 mb-3 text-center" style="width: 160px">
                <a href="{{ route('prescription.file', [$prescription->id, $index]) }}" target="_blank" rel="noopener">
                    @if (\Illuminate\Support\Str::endsWith($path, '.pdf'))
                        <div class="d-flex align-items-center justify-content-center" style="height: 120px"><i class="las la-file-pdf la-4x"></i></div>
                    @else
                        <img src="{{ route('prescription.file', [$prescription->id, $index]) }}" alt="{{ translate('Prescription') }} {{ $index + 1 }}" style="height: 120px; max-width: 100%; object-fit: contain">
                    @endif
                </a>
                <a href="{{ route('prescription.file', [$prescription->id, $index]) }}?download=1" class="btn btn-soft-primary btn-sm mt-2">{{ translate('Download') }}</a>
            </div>
        @empty
            <span class="text-muted">{{ translate('No document is attached.') }}</span>
        @endforelse
    </div>
</div>
