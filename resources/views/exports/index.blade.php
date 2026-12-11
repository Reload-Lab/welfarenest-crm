@extends('layouts.app')

@php
    $filterDefinitions = $profile->filterDefinitions();
    $hasFilters = collect($filters)->filter(fn ($value) => filled($value))->isNotEmpty();
    $columnsAreDefault = $selectedColumns === $profile->defaultColumnKeys();
@endphp

@section('content')
<div class="container-fluid">

    @include('exports.partials.tabs')

    <p class="crm-text-muted mb-4">
        Estrazioni dell'archivio in Excel o CSV. Il file non viene conservato sul server:
        si rigenera ogni volta, anche dallo storico qui sotto.
    </p>

    {{-- Scelta, filtri e colonne. GET, cosi i parametri restano nell'indirizzo
         e l'estrazione e ripetibile con un collegamento. --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('exports.index') }}">

                <div class="row g-3 align-items-end">

                    <div class="col-12 col-md-6 col-lg-4">
                        <label for="profile" class="form-label fw-semibold">Tipo di esportazione</label>
                        <select name="profile" id="profile" class="form-select" onchange="this.form.submit()">
                            @foreach($profiles as $key => $available)
                                <option value="{{ $key }}" {{ $profile->key === $key ? 'selected' : '' }}>
                                    {{ $available->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @foreach($filterDefinitions as $key => $definition)
                        @php $value = $filters[$key] ?? ''; @endphp

                        <div class="col-12 col-md-6 col-lg-4">
                            <label for="filter_{{ $key }}" class="form-label fw-semibold">
                                {{ $definition['label'] ?? $key }}
                            </label>

                            @if(($definition['type'] ?? 'text') === 'select')
                                <select name="filters[{{ $key }}]" id="filter_{{ $key }}" class="form-select">
                                    <option value="">{{ $definition['empty'] ?? 'Tutti' }}</option>
                                    @foreach($profile->filterOptions($key) as $optionValue => $optionLabel)
                                        <option
                                            value="{{ $optionValue }}"
                                            {{ (string) $value === (string) $optionValue ? 'selected' : '' }}
                                        >{{ $optionLabel }}</option>
                                    @endforeach
                                </select>
                            @else
                                <input
                                    type="text"
                                    name="filters[{{ $key }}]"
                                    id="filter_{{ $key }}"
                                    value="{{ $value }}"
                                    class="form-control"
                                    placeholder="{{ $definition['placeholder'] ?? '' }}"
                                >
                            @endif
                        </div>
                    @endforeach

                    <div class="col-12 col-md-6 col-lg-4">
                        <label for="format" class="form-label fw-semibold">Formato</label>
                        <select name="format" id="format" class="form-select">
                            @foreach($profile->formats() as $available)
                                <option value="{{ $available }}" {{ $format === $available ? 'selected' : '' }}>
                                    {{ strtoupper($available) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                </div>

                <div class="d-flex flex-wrap gap-2 mt-3">
                    <button
                        type="button"
                        class="btn btn-outline-secondary btn-inline"
                        id="toggleExportColumns"
                        aria-expanded="{{ $columnsAreDefault ? 'false' : 'true' }}"
                        aria-controls="exportColumns"
                    >
                        <x-icon group="actions" name="sliders" />
                        <span>Colonne</span>
                    </button>

                    <x-crm.button type="submit" icon="search" variant="primary">
                        Aggiorna conteggio
                    </x-crm.button>

                    <x-crm.button href="{{ route('exports.index', ['profile' => $profile->key]) }}" icon="reset" variant="outline-secondary">
                        Reset
                    </x-crm.button>
                </div>

                <div id="exportColumns" class="mt-3 {{ $columnsAreDefault ? 'd-none' : '' }}">
                    <div class="crm-filters-panel">
                        <p class="crm-text-muted small mb-3">
                            Le colonne spuntate di partenza sono quelle predefinite del profilo.
                            L'ordine nel file non dipende da quello in cui le spunti.
                        </p>

                        <div class="row g-2">
                            @foreach($profile->columnDefinitions() as $key => $definition)
                                <div class="col-12 col-md-4 col-lg-3">
                                    <div class="form-check">
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            name="columns[]"
                                            value="{{ $key }}"
                                            id="column_{{ $key }}"
                                            {{ in_array($key, $selectedColumns, true) ? 'checked' : '' }}
                                        >
                                        <label class="form-check-label" for="column_{{ $key }}">
                                            {{ $definition['label'] ?? $key }}
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

            </form>
        </div>
    </div>

    {{-- Conteggio e generazione. Il numero si vede prima di scaricare: e il
         momento in cui ci si accorge di aver dimenticato un filtro. --}}
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            <div>
                <div class="fs-5 fw-semibold">
                    {{ $rowCount }} {{ $rowCount === 1 ? 'riga' : 'righe' }}
                </div>
                <div class="crm-text-muted small">
                    {{ count($selectedColumns) }} colonne ·
                    {{ strtoupper($format) }}{{ $hasFilters ? ' · filtri applicati' : ' · nessun filtro' }}
                </div>

                @if($profile->description())
                    <div class="crm-text-muted small mt-1">{{ $profile->description() }}</div>
                @endif
            </div>

            <div class="ms-auto">
                @if($rowCount === 0)
                    <span class="crm-text-muted">Nessuna riga da esportare con questi filtri.</span>
                @else
                <form method="POST" action="{{ route('exports.store') }}">
                    @csrf
                    <input type="hidden" name="profile" value="{{ $profile->key }}">
                    <input type="hidden" name="format" value="{{ $format }}">

                    @foreach($filters as $key => $value)
                        <input type="hidden" name="filters[{{ $key }}]" value="{{ $value }}">
                    @endforeach

                    @foreach($selectedColumns as $key)
                        <input type="hidden" name="columns[]" value="{{ $key }}">
                    @endforeach

                    <x-crm.button type="submit" icon="save" variant="primary">
                        Esporta
                    </x-crm.button>
                </form>
                @endif
            </div>
        </div>
    </div>

</div>

<script>
    document.getElementById('toggleExportColumns')?.addEventListener('click', function () {
        const panel = document.getElementById('exportColumns');
        const expanded = this.getAttribute('aria-expanded') === 'true';

        panel.classList.toggle('d-none', expanded);
        this.setAttribute('aria-expanded', expanded ? 'false' : 'true');
    });
</script>
@endsection
