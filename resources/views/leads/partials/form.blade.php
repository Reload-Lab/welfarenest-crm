@php
    $lead = $lead ?? null;
    $selectedStatusId = old('lead_status_id', $lead->lead_status_id ?? ($defaultStatusId ?? null));
    $selectedSourceId = old('lead_source_id', $lead->lead_source_id ?? null);
@endphp

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">

        <div class="row g-4">
            <div class="col-12">
                <label for="company_name" class="form-label fw-semibold">Azienda / Ente *</label>
                <input
                    type="text"
                    name="company_name"
                    id="company_name"
                    class="form-control @error('company_name') is-invalid @enderror"
                    value="{{ old('company_name', $lead->company_name ?? '') }}"
                    placeholder="Cerca un'azienda esistente o inseriscine una nuova"
                    list="organizationNames"
                    autocomplete="off"
                    required
                >
                <datalist id="organizationNames">
                    @foreach($organizationNames as $organizationName)
                        <option value="{{ $organizationName }}"></option>
                    @endforeach
                </datalist>
                <div class="form-text">
                    Testo libero. Il collegamento all'organizzazione in anagrafica avviene alla conversione.
                </div>
                @error('company_name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <hr class="my-4">

        <h3 class="h6 fw-semibold mb-3">Referente</h3>

        <div class="row g-4">
            <div class="col-12 col-lg-6">
                <label for="first_name" class="form-label fw-semibold">Nome</label>
                <input
                    type="text"
                    name="first_name"
                    id="first_name"
                    class="form-control @error('first_name') is-invalid @enderror"
                    value="{{ old('first_name', $lead->first_name ?? '') }}"
                    placeholder="Es. Mario"
                >
                @error('first_name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-lg-6">
                <label for="last_name" class="form-label fw-semibold">Cognome</label>
                <input
                    type="text"
                    name="last_name"
                    id="last_name"
                    class="form-control @error('last_name') is-invalid @enderror"
                    value="{{ old('last_name', $lead->last_name ?? '') }}"
                    placeholder="Es. Rossi"
                >
                @error('last_name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-lg-6">
                <label for="email" class="form-label fw-semibold">Email</label>
                <input
                    type="email"
                    name="email"
                    id="email"
                    class="form-control @error('email') is-invalid @enderror"
                    value="{{ old('email', $lead?->email) }}"
                    placeholder="nome@azienda.it"
                >
                @error('email')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-lg-6">
                <label for="phone" class="form-label fw-semibold">Telefono</label>
                <input
                    type="text"
                    name="phone"
                    id="phone"
                    class="form-control @error('phone') is-invalid @enderror"
                    value="{{ old('phone', $lead?->phone) }}"
                    placeholder="+39 06 1234567"
                >
                @error('phone')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <hr class="my-4">

        <h3 class="h6 fw-semibold mb-3">Gestione</h3>

        <div class="row g-4">
            <div class="col-12 col-lg-6">
                <label for="lead_source_id" class="form-label fw-semibold">Origine</label>
                <select
                    name="lead_source_id"
                    id="lead_source_id"
                    class="form-select @error('lead_source_id') is-invalid @enderror"
                >
                    <option value="">Non specificata</option>
                    @foreach($sources as $source)
                        <option
                            value="{{ $source->id }}"
                            {{ (string) $selectedSourceId === (string) $source->id ? 'selected' : '' }}
                        >
                            {{ $source->name }}
                        </option>
                    @endforeach
                </select>
                @error('lead_source_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-lg-6">
                <label for="lead_status_id" class="form-label fw-semibold">Stato *</label>
                <select
                    name="lead_status_id"
                    id="lead_status_id"
                    class="form-select @error('lead_status_id') is-invalid @enderror"
                    required
                >
                    @foreach($statuses as $status)
                        <option
                            value="{{ $status->id }}"
                            data-is-lost="{{ $status->is_lost ? '1' : '0' }}"
                            {{ (string) $selectedStatusId === (string) $status->id ? 'selected' : '' }}
                        >
                            {{ $status->name }}
                        </option>
                    @endforeach
                </select>
                @error('lead_status_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- Compare solo sugli stati di perdita: vedi lo script in fondo. --}}
            <div class="col-12 col-lg-6 d-none" id="lostReasonBlock">
                <label for="lost_reason" class="form-label fw-semibold">Motivo della perdita</label>
                <input
                    type="text"
                    name="lost_reason"
                    id="lost_reason"
                    class="form-control @error('lost_reason') is-invalid @enderror"
                    value="{{ old('lost_reason', $lead->lost_reason ?? '') }}"
                    placeholder="Es. già servito da un concorrente"
                >
                @error('lost_reason')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>

    <div class="card-footer bg-white border-0 px-4 py-3">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <a href="{{ route('leads.index') }}" class="btn btn-outline-secondary">
                Torna all'elenco
            </a>

            <div class="d-flex gap-2">
                <x-crm.button
                    type="submit"
                    icon="save"
                >
                    {{ $submitLabel }}
                </x-crm.button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var status = document.getElementById('lead_status_id');
        var block = document.getElementById('lostReasonBlock');

        if (!status || !block) return;

        function refresh() {
            var option = status.options[status.selectedIndex];
            var isLost = option && option.dataset.isLost === '1';

            block.classList.toggle('d-none', !isLost);

            // Uno stato non di perdita non deve lasciarsi dietro un motivo:
            // il controller lo azzera comunque, qui si evita di mostrarlo.
            if (!isLost) {
                document.getElementById('lost_reason').value = '';
            }
        }

        status.addEventListener('change', refresh);
        refresh();
    });
</script>
@endpush
