@extends('layouts.app')

@php
    $hasAdvancedFilters = filled($statusId) || filled($sourceId) || $showClosed;
@endphp

@section('topbar_title', 'Lead')
@section('topbar_subtitle', 'Pipeline dei contatti non ancora in anagrafica')

@section('pageHeader')

    <div class="d-flex align-items-center gap-3 mb-4">
        <div>
            {{-- titolo / breadcrumb / altro --}}
        </div>

        <div class="ms-auto d-flex align-items-center gap-2">
            <x-crm.icon-button
                icon="add"
                icon-group="actions"
                title="Inserisci lead"
                href="{{ route('leads.create') }}"
            />
        </div>
    </div>

@endsection

@section('content')

@if(session('error'))
    <div class="alert alert-danger border-0 shadow-sm">{{ session('error') }}</div>
@endif

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('leads.index') }}">
            <div class="row g-3 align-items-end">
                <div class="col-12 col-lg">
                    <label for="search" class="form-label fw-semibold">Ricerca</label>
                    <div class="position-relative">
                        <span class="crm-filter-search-icon">
                            <x-icon group="actions" name="search" />
                        </span>

                        <input
                            type="text"
                            name="search"
                            id="search"
                            value="{{ $search }}"
                            class="form-control crm-filter-search-input"
                            placeholder="Azienda, referente, email o telefono"
                        >
                    </div>
                </div>

                <div class="col-12 col-lg-auto">
                    <div class="d-flex flex-wrap gap-2">
                        <button
                            type="button"
                            class="btn btn-outline-secondary btn-inline"
                            id="toggleLeadsFilters"
                            aria-expanded="{{ $hasAdvancedFilters ? 'true' : 'false' }}"
                            aria-controls="leadsAdvancedFilters"
                        >
                            <x-icon group="actions" name="sliders" />
                            <span>Filtri</span>
                        </button>

                        <x-crm.button
                            type="submit"
                            icon="search"
                            variant="primary"
                        >
                            Cerca
                        </x-crm.button>
                    </div>
                </div>
            </div>

            <div
                id="leadsAdvancedFilters"
                class="mt-3 {{ $hasAdvancedFilters ? '' : 'd-none' }}"
            >
                <div class="crm-filters-panel">
                    <div class="row g-3 align-items-end">

                        <div class="col-12 col-md-4 col-lg-3">
                            <label for="lead_status_id" class="form-label fw-semibold">Stato</label>
                            <select name="lead_status_id" id="lead_status_id" class="form-select">
                                <option value="">Tutti</option>
                                @foreach($statuses as $status)
                                    <option
                                        value="{{ $status->id }}"
                                        {{ (string) $statusId === (string) $status->id ? 'selected' : '' }}
                                    >
                                        {{ $status->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-md-4 col-lg-3">
                            <label for="lead_source_id" class="form-label fw-semibold">Origine</label>
                            <select name="lead_source_id" id="lead_source_id" class="form-select">
                                <option value="">Tutte</option>
                                @foreach($sources as $source)
                                    <option
                                        value="{{ $source->id }}"
                                        {{ (string) $sourceId === (string) $source->id ? 'selected' : '' }}
                                    >
                                        {{ $source->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-md-4 col-lg-3">
                            <div class="form-check form-switch mb-2">
                                <input
                                    class="form-check-input"
                                    type="checkbox"
                                    role="switch"
                                    name="show_closed"
                                    id="show_closed"
                                    value="1"
                                    {{ $showClosed ? 'checked' : '' }}
                                >
                                <label class="form-check-label fw-semibold" for="show_closed">
                                    Mostra anche convertiti e persi
                                </label>
                            </div>
                        </div>

                        <div class="col-12 col-lg">
                            <div class="d-flex flex-wrap gap-2 justify-content-lg-end">
                                <x-crm.button
                                    href="{{ route('leads.index') }}"
                                    icon="reset"
                                    variant="outline-secondary"
                                >
                                    Reset
                                </x-crm.button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="direction" value="{{ $direction }}">
        </form>
    </div>
</div>

<div class="crm-table-card">
    <div class="crm-table-responsive">
        <table class="table crm-table align-middle mb-0">

            <thead>
                <tr>
                    <th class="crm-cell-start">
                        @include('components.crm.sortable-th', [
                            'label' => 'Referente',
                            'field' => 'last_name',
                            'defaultSort' => 'company_name',
                        ])
                    </th>

                    <th>Recapiti</th>

                    <th>
                        @include('components.crm.sortable-th', [
                            'label' => 'Azienda / Ente',
                            'field' => 'company_name',
                            'defaultSort' => 'company_name',
                        ])
                    </th>

                    <th>Origine</th>
                    <th>Stato</th>

                    <th class="text-end crm-cell-end">Azioni</th>
                </tr>
            </thead>

            <tbody>
                @forelse($leads as $lead)
                    @php
                        $statusVariant = $lead->status?->is_won
                            ? 'success'
                            : ($lead->status?->is_lost ? 'danger' : 'warning');

                        // Dopo la conversione l'azienda dichiarata e
                        // l'organizzazione collegata sono quasi sempre la
                        // stessa cosa: mostrarle entrambe raddoppia la riga.
                        $linkedName = $lead->organization?->display_name;
                        $showDeclaredName = $linkedName === null
                            || mb_strtolower(trim($linkedName)) !== mb_strtolower(trim((string) $lead->company_name));
                    @endphp
                    <tr class="crm-table__row">
                        <td class="crm-cell-start">
                            <a href="{{ route('leads.show', $lead) }}"
                               class="crm-entity-link d-inline-block text-truncate fw-semibold">
                                {{ $lead->full_name ?: $lead->company_name ?: '—' }}
                            </a>

                        </td>

                        <td>
                            <div class="small d-flex flex-column gap-1">
                                @if($lead->email)
                                    <a href="mailto:{{ $lead->email }}"
                                       class="crm-entity-link d-inline-flex align-items-center gap-1">
                                        <x-icon group="contact" name="email" />
                                        <span>{{ $lead->email }}</span>
                                    </a>
                                @endif

                                @if($lead->phone)
                                    <a href="tel:{{ $lead->phone }}"
                                       class="crm-entity-link d-inline-flex align-items-center gap-1">
                                        <x-icon group="contact" name="phone" />
                                        <span>{{ $lead->phone }}</span>
                                    </a>
                                @endif

                                @unless($lead->email || $lead->phone)
                                    <span class="crm-text-muted">—</span>
                                @endunless
                            </div>
                        </td>

                        <td>
                            @if($lead->organization)
                                <a href="{{ route('organizations.show', $lead->organization) }}" class="crm-entity-link">
                                    {{ $linkedName }}
                                </a>

                                @if($showDeclaredName)
                                    <div class="crm-text-muted small">
                                        Dichiarata: {{ $lead->company_name }}
                                    </div>
                                @endif
                            @else
                                <span>{{ $lead->company_name ?: '—' }}</span>
                            @endif
                        </td>

                        <td>
                            @if($lead->source)
                                <x-crm.tag
                                    :label="$lead->source->name"
                                    icon-group="entities"
                                    icon-name="lead"
                                    variant="primary"
                                    size="sm"
                                />
                            @else
                                <span class="crm-text-muted">—</span>
                            @endif
                        </td>

                        <td>
                            <span class="crm-status-badge crm-status-badge--{{ $statusVariant }}">
                                {{ $lead->status?->name ?? '—' }}
                            </span>
                        </td>

                        <td class="text-end crm-cell-end">
                            <div class="d-inline-flex align-items-center gap-1">
                                @if(! $lead->isConverted() && ! $lead->status?->is_lost)
                                    {{-- La classe crm-row-actions va sul
                                         contenitore, non sul pulsante: porta
                                         justify-content:flex-end e scentrerebbe
                                         l'icona dentro il quadrato. Sul wrapper
                                         serve solo a far spegnere anche questo
                                         pulsante quando si apre un menu. --}}
                                    <span class="crm-row-actions">
                                        <a href="{{ route('leads.convert.create', $lead) }}"
                                           class="btn btn-icon text-success"
                                           title="Converti in anagrafica"
                                           aria-label="Converti in anagrafica">
                                            <x-icon group="actions" name="convert" />
                                        </a>
                                    </span>
                                @endif

                                @include('components.crm.row-actions', [
                                    'edit' => route('leads.edit', $lead),
                                    'delete' => route('leads.destroy', $lead),
                                    'deleteConfirm' => 'Confermi l\'eliminazione di questo lead?',
                                ])
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="p-0">
                            <div class="crm-empty-state">
                                <div class="crm-empty-state__icon">
                                    <x-icon group="actions" name="search" />
                                </div>
                                <h3 class="crm-empty-state__title">Nessun lead trovato</h3>
                                <p class="crm-empty-state__text">
                                    Non ci sono lead da mostrare con i filtri correnti.
                                </p>

                                <div class="mt-3">
                                    <a href="{{ route('leads.create') }}" class="btn btn-primary btn-sm">
                                        Inserisci il primo lead
                                    </a>
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="card-footer crm-table-footer">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <form method="GET" action="{{ route('leads.index') }}" class="crm-table-footer__left">
                <input type="hidden" name="search" value="{{ $search }}">
                <input type="hidden" name="sort" value="{{ $sort }}">
                <input type="hidden" name="direction" value="{{ $direction }}">
                <input type="hidden" name="lead_status_id" value="{{ $statusId }}">
                <input type="hidden" name="lead_source_id" value="{{ $sourceId }}">
                <input type="hidden" name="show_closed" value="{{ $showClosed ? 1 : '' }}">

                <select
                    name="per_page"
                    id="per_page_footer"
                    class="form-select form-select-sm"
                    onchange="this.form.submit()"
                >
                    <option value="10" {{ (int) $perPage === 10 ? 'selected' : '' }}>10 righe</option>
                    <option value="20" {{ (int) $perPage === 20 ? 'selected' : '' }}>20 righe</option>
                    <option value="50" {{ (int) $perPage === 50 ? 'selected' : '' }}>50 righe</option>
                </select>
            </form>

            <div class="crm-table-footer__right">
                @if($leads->hasPages())
                    <div class="crm-pagination">
                        {{ $leads->links() }}
                    </div>
                @else
                    <span class="crm-text-muted small">
                        {{ $leads->total() }} risultati trovati
                    </span>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Stesso comportamento di setupFilterToggle() in app.js, ma locale:
    // evita di toccare il bundle e di doverlo ricompilare per il deploy.
    document.addEventListener('DOMContentLoaded', function () {
        var toggleBtn = document.getElementById('toggleLeadsFilters');
        var panel = document.getElementById('leadsAdvancedFilters');

        if (!toggleBtn || !panel) return;

        toggleBtn.addEventListener('click', function () {
            panel.classList.toggle('d-none');
            toggleBtn.setAttribute('aria-expanded', panel.classList.contains('d-none') ? 'false' : 'true');
        });
    });
</script>
@endpush
