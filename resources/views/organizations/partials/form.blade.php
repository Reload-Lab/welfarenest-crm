@php
    $organization = $organization ?? null;

    // Id della natura "azienda": serve allo script in fondo per mostrare o
    // nascondere la dimensione. Si prende dalla collezione già caricata,
    // senza una query in più.
    $companyNatureId = $organizationNatures->firstWhere('code', \App\Models\OrganizationNature::COMPANY)?->id;
@endphp

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <div class="row g-4">
            <div class="col-12 col-lg-6">
                <label for="name" class="form-label fw-semibold">Nome</label>
                <input
                    type="text"
                    name="name"
                    id="name"
                    class="form-control @error('name') is-invalid @enderror"
                    value="{{ old('name', $organization->name ?? '') }}"
                    placeholder="Es. Beta SRL"
                >
                @error('name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-lg-6">
                <label for="legal_name" class="form-label fw-semibold">Ragione sociale</label>
                <input
                    type="text"
                    name="legal_name"
                    id="legal_name"
                    class="form-control @error('legal_name') is-invalid @enderror"
                    value="{{ old('legal_name', $organization->legal_name ?? '') }}"
                    placeholder="Es. Beta Produzione Laminati S.r.l."
                >
                @error('legal_name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6 col-lg-4">
                <label for="vat_number" class="form-label fw-semibold">Partita IVA</label>
                <input
                    type="text"
                    name="vat_number"
                    id="vat_number"
                    class="form-control @error('vat_number') is-invalid @enderror"
                    value="{{ old('vat_number', $organization->vat_number ?? '') }}"
                    placeholder="11 cifre"
                >
                @error('vat_number')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6 col-lg-4">
                <label for="tax_code" class="form-label fw-semibold">Codice fiscale</label>
                <input
                    type="text"
                    name="tax_code"
                    id="tax_code"
                    class="form-control @error('tax_code') is-invalid @enderror"
                    value="{{ old('tax_code', $organization->tax_code ?? '') }}"
                >
                @error('tax_code')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6 col-lg-4">
                <label for="sdi_code" class="form-label fw-semibold">Codice SDI</label>
                <input
                    type="text"
                    name="sdi_code"
                    id="sdi_code"
                    class="form-control @error('sdi_code') is-invalid @enderror"
                    value="{{ old('sdi_code', $organization->sdi_code ?? '') }}"
                >
                @error('sdi_code')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="organization_nature_id" class="form-label fw-semibold">Categoria</label>
                <select
                    name="organization_nature_id"
                    id="organization_nature_id"
                    class="form-select @error('organization_nature_id') is-invalid @enderror"
                >
                    <option value="">Seleziona...</option>
                    @foreach($organizationNatures as $nature)
                        <option
                            value="{{ $nature->id }}"
                            {{ (string) old('organization_nature_id', $organization->organization_nature_id ?? '') === (string) $nature->id ? 'selected' : '' }}
                        >
                            {{ $nature->name }}
                        </option>
                    @endforeach
                </select>
                @error('organization_nature_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            {{-- La dimensione vale solo per la categoria Azienda. Resta al suo posto
                 disattivata invece di sparire: nascondendola, Settore merceologico
                 risalirebbe accanto a Categoria e la griglia a due colonne chiesta dal
                 cliente si scomporrebbe proprio nei casi in cui la categoria non è
                 Azienda, che sono i due terzi dell'anagrafica. --}}
            <div class="col-12 col-md-6" id="organization_size_field">
                <label for="organization_size_id" class="form-label fw-semibold">Dimensione</label>
                <select
                    name="organization_size_id"
                    id="organization_size_id"
                    class="form-select @error('organization_size_id') is-invalid @enderror"
                >
                    <option value="">Seleziona...</option>
                    @foreach($organizationSizes as $size)
                        <option
                            value="{{ $size->id }}"
                            {{ (string) old('organization_size_id', $organization->organization_size_id ?? '') === (string) $size->id ? 'selected' : '' }}
                        >
                            {{ $size->name }}
                        </option>
                    @endforeach
                </select>
                <div class="form-text">Numero di dipendenti. Si compila solo per le aziende.</div>
                @error('organization_size_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="organization_sector_id" class="form-label fw-semibold">Settore merceologico</label>
                <select
                    name="organization_sector_id"
                    id="organization_sector_id"
                    class="form-select @error('organization_sector_id') is-invalid @enderror"
                >
                    <option value="">Seleziona...</option>
                    @foreach($organizationSectors as $sector)
                        <option
                            value="{{ $sector->id }}"
                            {{ (string) old('organization_sector_id', $organization->organization_sector_id ?? '') === (string) $sector->id ? 'selected' : '' }}
                        >
                            {{ $sector->name }}
                        </option>
                    @endforeach
                </select>
                @error('organization_sector_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="organization_type_id" class="form-label fw-semibold">Tipo di attività</label>
                <select
                    name="organization_type_id"
                    id="organization_type_id"
                    class="form-select @error('organization_type_id') is-invalid @enderror"
                >
                    <option value="">Seleziona...</option>
                    @foreach($organizationTypes as $type)
                        <option
                            value="{{ $type->id }}"
                            {{ (string) old('organization_type_id', $organization->organization_type_id ?? '') === (string) $type->id ? 'selected' : '' }}
                        >
                            {{ $type->name }}{{ $type->is_active ? '' : ' (da rivedere)' }}
                        </option>
                    @endforeach
                </select>
                @error('organization_type_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-3">
                <label for="is_active" class="form-label fw-semibold">Stato</label>
                <select
                    name="is_active"
                    id="is_active"
                    class="form-select @error('is_active') is-invalid @enderror"
                >
                    <option value="1" {{ old('is_active', isset($organization) ? (int) $organization->is_active : 1) == 1 ? 'selected' : '' }}>
                        Attivo
                    </option>
                    <option value="0" {{ old('is_active', isset($organization) ? (int) $organization->is_active : 1) == 0 ? 'selected' : '' }}>
                        Non attivo
                    </option>
                </select>
                @error('is_active')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-3 d-flex align-items-end">
                <div class="form-check form-switch mb-2">
                    <input
                        class="form-check-input"
                        type="checkbox"
                        role="switch"
                        name="is_split_payment"
                        id="is_split_payment"
                        value="1"
                        {{ old('is_split_payment', $organization->is_split_payment ?? false) ? 'checked' : '' }}
                    >
                    <label class="form-check-label fw-semibold" for="is_split_payment">
                        Split payment
                    </label>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm mt-4">
            <div class="card-body p-4">
                <h2 class="h6 mb-3">Ruolo organizzazione</h2>

                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <div class="form-check form-switch">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                role="switch"
                                name="roles[]"
                                id="role_client"
                                value="client"
                                {{ in_array('client', old('roles', isset($organization) ? $organization->organizationRoles->pluck('code')->all() : []), true) ? 'checked' : '' }}
                            >
                            <label class="form-check-label fw-semibold" for="role_client">
                                Cliente
                            </label>
                        </div>
                    </div>

                    <div class="col-12 col-md-4">
                        <div class="form-check form-switch">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                role="switch"
                                name="roles[]"
                                id="role_supplier"
                                value="supplier"
                                {{ in_array('supplier', old('roles', isset($organization) ? $organization->organizationRoles->pluck('code')->all() : []), true) ? 'checked' : '' }}
                            >
                            <label class="form-check-label fw-semibold" for="role_supplier">
                                Fornitore
                            </label>
                        </div>
                    </div>

                    <div class="col-12 col-md-4">
                        <div class="form-check form-switch">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                role="switch"
                                name="roles[]"
                                id="role_institution"
                                value="institution"
                                {{ in_array('institution', old('roles', isset($organization) ? $organization->organizationRoles->pluck('code')->all() : []), true) ? 'checked' : '' }}
                            >
                            <label class="form-check-label fw-semibold" for="role_institution">
                                Istituzionale
                            </label>
                        </div>
                    </div>
                </div>

                @error('roles')
                    <div class="text-danger small mt-2">
                        Seleziona almeno un ruolo tra Cliente, Fornitore e Istituzionale.
                    </div>
                @enderror
            </div>
        </div>

        
    </div>

    <div class="card-footer bg-white border-0 px-4 py-3">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
            <a href="{{ route('organizations.index') }}" class="btn btn-outline-secondary">
                Torna all'elenco
            </a>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    {{ $submitLabel }}
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        const natureSelect = document.getElementById('organization_nature_id');
        const sizeField = document.getElementById('organization_size_field');
        const sizeSelect = document.getElementById('organization_size_id');
        const companyNatureId = @json((string) ($companyNatureId ?? ''));

        if (!natureSelect || !sizeField || !sizeSelect || companyNatureId === '') {
            return;
        }

        function syncSizeField() {
            const isCompany = natureSelect.value === companyNatureId;

            sizeSelect.disabled = !isCompany;
            sizeField.classList.toggle('opacity-50', !isCompany);

            // Azzerare il valore quando il campo si disattiva evita di inviare
            // una dimensione rimasta appesa a una categoria che non la prevede.
            // Un select disabilitato non viene nemmeno inviato, quindi su una
            // scheda già compilata il campo resterebbe valorizzato a database:
            // a ripulirlo è l'hook saving su Organization.
            if (!isCompany) {
                sizeSelect.value = '';
            }
        }

        natureSelect.addEventListener('change', syncSizeField);
        syncSizeField();
    })();
</script>