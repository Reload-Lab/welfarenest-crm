@extends('layouts.app')

@section('content')
<div class="container-fluid">

    @include('exports.partials.tabs')

    <p class="crm-text-muted mb-4">
        Che cosa è stato estratto, da chi e con quali filtri. Il file non è conservato:
        «Rigenera» ripete l'estrazione con gli stessi parametri, aggiornata a oggi.
    </p>

    <div class="crm-table-card">
        <div class="crm-table-responsive">
            <table class="table crm-table align-middle mb-0">
                <thead>
                    <tr>
                        <th class="crm-cell-start">Data e ora</th>
                        <th>Esportazione</th>
                        <th>Filtri</th>
                        <th>Righe</th>
                        <th>Formato</th>
                        <th>Autore</th>
                        <th class="crm-cell-end"></th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($runs as $run)
                        <tr class="crm-table__row">
                            <td class="crm-cell-start">
                                <span class="text-nowrap">{{ $run->created_at?->format('d/m/Y H:i') }}</span>
                            </td>

                            <td>{{ $run->profile_label }}</td>

                            <td>
                                @php $summary = $run->filter_summary; @endphp

                                @if($summary === [])
                                    <span class="crm-text-muted">Nessuno</span>
                                @else
                                    <div class="small crm-text-muted">
                                        @foreach($summary as $label => $value)
                                            <div class="text-truncate" style="max-width: 24rem;">
                                                {{ $label }}: {{ $value }}
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </td>

                            <td>{{ $run->row_count }}</td>

                            <td>{{ strtoupper($run->format) }}</td>

                            <td>{{ $run->actor_label }}</td>

                            <td class="crm-cell-end text-end">
                                <form method="POST" action="{{ route('exports.store') }}">
                                    @csrf
                                    <input type="hidden" name="profile" value="{{ $run->profile }}">
                                    <input type="hidden" name="format" value="{{ $run->format }}">

                                    @foreach(($run->filters_json ?? []) as $key => $value)
                                        <input type="hidden" name="filters[{{ $key }}]" value="{{ $value }}">
                                    @endforeach

                                    @foreach(($run->columns_json ?? []) as $key)
                                        <input type="hidden" name="columns[]" value="{{ $key }}">
                                    @endforeach

                                    <x-crm.button type="submit" icon="reset" variant="outline-secondary">
                                        Rigenera
                                    </x-crm.button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-0">
                                <div class="crm-empty-state">
                                    <div class="crm-empty-state__icon">
                                        <x-icon group="navigation" name="reports" />
                                    </div>
                                    <h3 class="crm-empty-state__title">Nessuna esportazione eseguita</h3>
                                    <p class="crm-empty-state__text">
                                        Le estrazioni fatte dalla sezione compariranno qui, con i filtri usati.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="card-footer crm-table-footer">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">

                <form method="GET" action="{{ route('exports.history') }}" class="d-flex align-items-center gap-2">
                    <select name="per_page" class="form-select form-select-sm" onchange="this.form.submit()">
                        @foreach([10, 20, 50, 100] as $option)
                            <option value="{{ $option }}" {{ $perPage === $option ? 'selected' : '' }}>
                                {{ $option }} righe
                            </option>
                        @endforeach
                    </select>
                </form>

                @if($runs->hasPages())
                    <div class="crm-pagination">{{ $runs->links() }}</div>
                @else
                    <span class="crm-text-muted small">{{ $runs->total() }} risultati trovati</span>
                @endif

            </div>
        </div>
    </div>

</div>
@endsection
