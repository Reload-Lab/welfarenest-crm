@extends('layouts.app')

@section('title', 'Conversione lead')

@section('topbar_title', 'Lead')
@section('topbar_subtitle', 'Conversione in anagrafica')

@php
    $levelLabels = [
        'certain' => ['variant' => 'danger'],
        'probable' => ['variant' => 'warning'],
        'suspect' => ['variant' => 'muted'],
    ];

    $hasOrganizationCandidates = $organizationCandidates->isNotEmpty();
    $hasPersonCandidates = $personCandidates->isNotEmpty();

    $organizationMode = old('organization_mode', $hasOrganizationCandidates ? 'existing' : 'new');
    $suggestedOrganization = $hasOrganizationCandidates
        ? $organizationCandidates->first()['organization']
        : null;
    $personMode = old('person_mode', $hasPersonCandidates ? 'existing' : 'new');

    $newOrganizationHasErrors = $errors->has('new_organization.name')
        || $errors->has('new_organization.organization_type_id')
        || $errors->has('new_organization.vat_number')
        || $errors->has('new_organization.email')
        || $errors->has('new_organization.phone');
@endphp

@section('pageHeader')
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
        <div>
            <h1 class="crm-page-title">Converti {{ $lead->display_name }}</h1>
        </div>
    </div>
@endsection

@section('content')
<div class="container-fluid py-2">

    @error('conversion')
        <div class="alert alert-danger border-0 shadow-sm">{{ $message }}</div>
    @enderror

    <form method="POST" action="{{ route('leads.convert.store', $lead) }}" id="leadConvertForm">
        @csrf

        <div class="row g-4">

            {{-- PERSONA --}}
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h3 class="h6 fw-semibold mb-1">Persona</h3>
                        <p class="crm-text-muted small mb-3">
                            Referente dichiarato: <strong>{{ $lead->full_name ?: '—' }}</strong>
                            @if($lead->email) · {{ $lead->email }} @endif
                        </p>

                        @if($hasPersonCandidates)
                            <div class="alert alert-warning border-0 d-flex gap-2 align-items-start">
                                <x-icon group="status" name="warning" />
                                <div>
                                    <strong>In anagrafica c'è già
                                        {{ $personCandidates->count() === 1 ? 'una persona' : $personCandidates->count() . ' persone' }}
                                        che potrebbe essere la stessa.</strong>
                                    Collegala invece di crearne una nuova, altrimenti nasce un doppione.
                                </div>
                            </div>

                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="person_mode" id="person_existing"
                                       value="existing" {{ $personMode === 'existing' ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="person_existing">
                                    Collega a una persona esistente
                                </label>
                            </div>

                            <div class="ps-4 mb-3">
                                @foreach($personCandidates as $candidate)
                                    <div class="form-check d-flex align-items-center gap-2 mb-2">
                                        <input class="form-check-input" type="radio" name="person_id"
                                               id="person_{{ $candidate['person']->id }}"
                                               value="{{ $candidate['person']->id }}"
                                               {{ (string) old('person_id') === (string) $candidate['person']->id ? 'checked' : '' }}>
                                        <label class="form-check-label" for="person_{{ $candidate['person']->id }}">
                                            {{ $candidate['person']->full_name }}
                                        </label>
                                        <span class="crm-status-badge crm-status-badge--{{ $levelLabels[$candidate['level']]['variant'] }}">
                                            {{ $candidate['reason'] }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="form-check mb-2">
                                <input class="form-check-input" type="radio" name="person_mode" id="person_new"
                                       value="new" {{ $personMode === 'new' ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="person_new">
                                    Crea comunque una nuova persona
                                </label>
                            </div>
                        @else
                            <input type="hidden" name="person_mode" value="new">
                        @endif

                        <div class="{{ $hasPersonCandidates ? 'ps-4' : '' }}">
                            <div class="row g-3">
                                <div class="col-12 col-lg-6">
                                    <label for="new_person_first_name" class="form-label fw-semibold">Nome</label>
                                    <input type="text" name="new_person[first_name]" id="new_person_first_name"
                                           class="form-control" value="{{ old('new_person.first_name', $lead->first_name) }}">
                                </div>

                                <div class="col-12 col-lg-6">
                                    <label for="new_person_last_name" class="form-label fw-semibold">Cognome</label>
                                    <input type="text" name="new_person[last_name]" id="new_person_last_name"
                                           class="form-control @error('new_person.last_name') is-invalid @enderror"
                                           value="{{ old('new_person.last_name', $lead->last_name) }}">
                                    @error('new_person.last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>

                            @if($lead->contactPoints->isNotEmpty())
                                <div class="form-text mt-2">
                                    Spostati sulla persona: {{ $lead->contactPoints->pluck('value')->implode(', ') }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            {{-- ORGANIZZAZIONE --}}
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h3 class="h6 fw-semibold mb-1">Organizzazione</h3>
                        <p class="crm-text-muted small mb-3">
                            Azienda dichiarata nel lead: <strong>{{ $lead->company_name ?: '—' }}</strong>
                        </p>

                        @if($hasOrganizationCandidates)
                            <div class="alert alert-warning border-0 d-flex gap-2 align-items-start">
                                <x-icon group="status" name="warning" />
                                <div>
                                    <strong>In anagrafica c'è già
                                        {{ $organizationCandidates->count() === 1 ? "un'organizzazione" : $organizationCandidates->count() . ' organizzazioni' }}
                                        che potrebbe essere la stessa.</strong>
                                    Collegala invece di crearne una nuova.
                                </div>
                            </div>
                        @endif

                        <div class="form-check mb-2">
                            <input class="form-check-input js-org-mode" type="radio" name="organization_mode" id="org_existing"
                                   value="existing" {{ $organizationMode === 'existing' ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="org_existing">
                                Collega a un'organizzazione esistente
                            </label>
                        </div>

                        <div class="ps-4 mb-3">
                            <label for="organization_id" class="form-label small fw-semibold">Organizzazione</label>

                            {{-- Ricerca remota: stesso componente usato nelle
                                 relazioni, via initOrganizationSearchSelect in app.js. --}}
                            <select name="organization_id" id="organization_id"
                                    class="js-organization-search form-select @error('organization_id') is-invalid @enderror"
                                    data-search-url="{{ route('organizations.search') }}"
                                    data-placeholder="Digita almeno 2 caratteri..."
                                    @if($suggestedOrganization)
                                        data-selected-id="{{ $suggestedOrganization->id }}"
                                        data-selected-label="{{ $suggestedOrganization->display_name }}"
                                    @endif
                            >
                                @if($suggestedOrganization)
                                    <option value="{{ $suggestedOrganization->id }}" selected>
                                        {{ $suggestedOrganization->display_name }}
                                    </option>
                                @endif
                            </select>
                            @error('organization_id')<div class="invalid-feedback">{{ $message }}</div>@enderror

                            @if($hasOrganizationCandidates)
                                <div class="mt-2 d-flex flex-wrap align-items-center gap-2">
                                    <span class="crm-text-muted small">Corrispondenze:</span>

                                    @foreach($organizationCandidates as $candidate)
                                        <button type="button"
                                                class="btn btn-sm btn-outline-secondary js-org-pick"
                                                data-id="{{ $candidate['organization']->id }}"
                                                data-label="{{ $candidate['organization']->display_name }}"
                                                title="{{ $candidate['reason'] }}">
                                            {{ $candidate['organization']->display_name }}
                                            <span class="crm-text-muted small">· {{ $candidate['reason'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="form-check mb-2">
                            <input class="form-check-input js-org-mode" type="radio" name="organization_mode" id="org_new"
                                   value="new" {{ $organizationMode === 'new' ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="org_new">
                                Crea una nuova organizzazione
                            </label>
                        </div>

                        <div class="ps-4 mb-3 d-flex flex-wrap align-items-center gap-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm"
                                    data-bs-toggle="modal" data-bs-target="#newOrganizationModal">
                                Compila i dati
                            </button>
                            <span class="crm-text-muted small" id="newOrganizationSummary"></span>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input js-org-mode" type="radio" name="organization_mode" id="org_none"
                                   value="none" {{ $organizationMode === 'none' ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="org_none">
                                Nessuna organizzazione
                            </label>
                        </div>

                        {{-- RELAZIONE: ha senso solo se la conversione produce
                             anche un'organizzazione, quindi vive qui dentro. --}}
                        <div id="relationBlock" class="border-top pt-3 mt-3">
                            <h4 class="h6 fw-semibold mb-1">Relazione con l'organizzazione</h4>
                            <p class="crm-text-muted small mb-3">
                                Creata solo se non ne esiste già una attiva fra questa persona e questa organizzazione.
                            </p>

                            <div class="row g-3">
                                <div class="col-12 col-lg-4">
                                    <label for="qualification_id" class="form-label fw-semibold">Qualifica</label>
                                    <select name="qualification_id" id="qualification_id" class="form-select">
                                        <option value="">Non specificata</option>
                                        @foreach($qualifications as $qualification)
                                            <option value="{{ $qualification->id }}"
                                                {{ (string) old('qualification_id') === (string) $qualification->id ? 'selected' : '' }}>
                                                {{ $qualification->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-12 col-lg-4">
                                    <label for="department_id" class="form-label fw-semibold">Dipartimento</label>
                                    <select name="department_id" id="department_id" class="form-select">
                                        <option value="">Non specificato</option>
                                        @foreach($departments as $department)
                                            <option value="{{ $department->id }}"
                                                {{ (string) old('department_id') === (string) $department->id ? 'selected' : '' }}>
                                                {{ $department->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-12 col-lg-4">
                                    <label for="job_title" class="form-label fw-semibold">Ruolo</label>
                                    <input type="text" name="job_title" id="job_title" class="form-control"
                                           value="{{ old('job_title') }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                    <a href="{{ route('leads.show', $lead) }}" class="btn btn-outline-secondary">Annulla</a>

                    <x-crm.button type="submit" icon="save">
                        Converti il lead
                    </x-crm.button>
                </div>
            </div>

        </div>

        {{-- Modale dentro il form: i campi vengono inviati normalmente. --}}
        <div class="modal fade" id="newOrganizationModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Nuova organizzazione</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Chiudi"></button>
                    </div>

                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12 col-lg-6">
                                <label for="new_organization_name" class="form-label fw-semibold">Nome</label>
                                <input type="text" name="new_organization[name]" id="new_organization_name"
                                       class="form-control @error('new_organization.name') is-invalid @enderror"
                                       value="{{ old('new_organization.name', $lead->company_name) }}">
                                @error('new_organization.name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12 col-lg-6">
                                <label for="new_organization_type" class="form-label fw-semibold">Tipologia</label>
                                <select name="new_organization[organization_type_id]" id="new_organization_type"
                                        class="form-select @error('new_organization.organization_type_id') is-invalid @enderror">
                                    <option value="">Seleziona...</option>
                                    @foreach($organizationTypes as $type)
                                        <option value="{{ $type->id }}"
                                            {{ (string) old('new_organization.organization_type_id') === (string) $type->id ? 'selected' : '' }}>
                                            {{ $type->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('new_organization.organization_type_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12 col-lg-4">
                                <label for="new_organization_vat" class="form-label fw-semibold">Partita IVA</label>
                                <input type="text" name="new_organization[vat_number]" id="new_organization_vat"
                                       class="form-control" value="{{ old('new_organization.vat_number') }}">
                            </div>

                            <div class="col-12 col-lg-4">
                                <label for="new_organization_email" class="form-label fw-semibold">Email</label>
                                <input type="email" name="new_organization[email]" id="new_organization_email"
                                       class="form-control" value="{{ old('new_organization.email') }}">
                            </div>

                            <div class="col-12 col-lg-4">
                                <label for="new_organization_phone" class="form-label fw-semibold">Telefono</label>
                                <input type="text" name="new_organization[phone]" id="new_organization_phone"
                                       class="form-control" value="{{ old('new_organization.phone') }}">
                            </div>
                        </div>

                        <div class="form-text mt-3">
                            Nasce incompleta: indirizzo, codice fiscale e ruoli si aggiungono dalla scheda
                            Organizzazioni. Una nota automatica ricorderà da quale lead viene.
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Fatto</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modes = document.querySelectorAll('.js-org-mode');
        var relationBlock = document.getElementById('relationBlock');
        var summary = document.getElementById('newOrganizationSummary');
        var newName = document.getElementById('new_organization_name');
        var newType = document.getElementById('new_organization_type');

        function selectedMode() {
            for (var i = 0; i < modes.length; i++) {
                if (modes[i].checked) return modes[i].value;
            }
            return 'none';
        }

        function refresh() {
            var mode = selectedMode();

            // La relazione esiste solo se c'è un'organizzazione.
            relationBlock.classList.toggle('d-none', mode === 'none');

            if (mode === 'new' && newName && newName.value.trim() !== '') {
                var typeLabel = newType && newType.selectedIndex > 0
                    ? ' · ' + newType.options[newType.selectedIndex].text
                    : ' · tipologia da scegliere';
                summary.textContent = newName.value.trim() + typeLabel;
            } else {
                summary.textContent = '';
            }
        }

        for (var i = 0; i < modes.length; i++) {
            modes[i].addEventListener('change', refresh);
        }

        if (newName) newName.addEventListener('input', refresh);
        if (newType) newType.addEventListener('change', refresh);

        // Aprire la modale seleziona anche l'opzione corrispondente.
        var openBtn = document.querySelector('[data-bs-target="#newOrganizationModal"]');
        if (openBtn) {
            openBtn.addEventListener('click', function () {
                var radio = document.getElementById('org_new');
                if (radio) { radio.checked = true; }
                refresh();
            });
        }

        // Le corrispondenze trovate riempiono il campo di ricerca invece di
        // essere un controllo separato: un solo input, nessuna ambiguita.
        var orgSelect = document.getElementById('organization_id');

        document.querySelectorAll('.js-org-pick').forEach(function (button) {
            button.addEventListener('click', function () {
                var existing = document.getElementById('org_existing');
                if (existing) { existing.checked = true; }

                if (orgSelect && orgSelect.tomselect) {
                    orgSelect.tomselect.addOption({ id: button.dataset.id, text: button.dataset.label });
                    orgSelect.tomselect.setValue(button.dataset.id, true);
                } else if (orgSelect) {
                    orgSelect.value = button.dataset.id;
                }

                refresh();
            });
        });

        refresh();

        @if($newOrganizationHasErrors)
            new bootstrap.Modal(document.getElementById('newOrganizationModal')).show();
        @endif
    });
</script>
@endpush
