@extends('layouts.app')

@section('title', $lead->display_name)

@section('topbar_title', 'Lead')
@section('topbar_subtitle', 'Scheda lead')

@php
    $statusVariant = $lead->status?->is_won
        ? 'success'
        : ($lead->status?->is_lost ? 'danger' : 'warning');
@endphp

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-column gap-4">

        @if(session('error'))
            <div class="alert alert-danger mb-0">{{ session('error') }}</div>
        @endif

        <div class="card border-0 shadow-sm crm-card--header-actions">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-lg-row justify-content-between gap-4">
                    <div class="min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                            <x-icon group="entities" name="lead" />
                            <h2 class="h4 mb-0">{{ $lead->company_name ?: '—' }}</h2>

                            <span class="crm-status-badge crm-status-badge--{{ $statusVariant }}">
                                {{ $lead->status?->name ?? 'Senza stato' }}
                            </span>

                            @unless($lead->is_active)
                                <span class="crm-status-badge crm-status-badge--muted">Non attivo</span>
                            @endunless
                        </div>

                        @if($lead->full_name)
                            <div class="crm-text-muted">{{ $lead->full_name }}</div>
                        @endif

                        @if($lead->isConverted())
                            <div class="mt-2 crm-text-muted small">
                                Convertito il {{ $lead->converted_at->format('d/m/Y') }}
                                @if($lead->convertedByUser)
                                    da {{ $lead->convertedByUser->name }}
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        @if(! $lead->isConverted() && ! $lead->status?->is_lost)
                            <a href="{{ route('leads.convert.create', $lead) }}"
                               class="btn btn-primary d-inline-flex align-items-center gap-2">
                                <x-icon group="actions" name="convert" />
                                <span>Converti in anagrafica</span>
                            </a>
                        @endif

                        @include('components.crm.row-actions', [
                            'edit' => route('leads.edit', $lead),
                            'delete' => route('leads.destroy', $lead),
                            'deleteConfirm' => 'Confermi l\'eliminazione di questo lead?',
                        ])
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">

            <div class="col-12 col-xl-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h3 class="h6 fw-semibold mb-3">Referente</h3>

                        <dl class="row mb-0">
                            <dt class="col-5 col-lg-4 fw-semibold">Nome</dt>
                            <dd class="col-7 col-lg-8">{{ $lead->full_name ?: '—' }}</dd>

                            <dt class="col-5 col-lg-4 fw-semibold">Email</dt>
                            <dd class="col-7 col-lg-8">
                                @if($lead->email)
                                    <a href="mailto:{{ $lead->email }}"
                                       class="crm-entity-link d-inline-flex align-items-center gap-1">
                                        <x-icon group="contact" name="email" />
                                        <span>{{ $lead->email }}</span>
                                    </a>
                                @else
                                    <span class="crm-text-muted">—</span>
                                @endif
                            </dd>

                            <dt class="col-5 col-lg-4 fw-semibold">Telefono</dt>
                            <dd class="col-7 col-lg-8 mb-0">
                                @if($lead->phone)
                                    <a href="tel:{{ $lead->phone }}"
                                       class="crm-entity-link d-inline-flex align-items-center gap-1">
                                        <x-icon group="contact" name="phone" />
                                        <span>{{ $lead->phone }}</span>
                                    </a>
                                @else
                                    <span class="crm-text-muted">—</span>
                                @endif
                            </dd>
                        </dl>
                    </div>
                </div>
            </div>

            <div class="col-12 col-xl-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body p-4">
                        <h3 class="h6 fw-semibold mb-3">Gestione</h3>

                        <dl class="row mb-0">
                            <dt class="col-5 col-lg-4 fw-semibold">Origine</dt>
                            <dd class="col-7 col-lg-8">{{ $lead->source?->name ?? '—' }}</dd>

                            <dt class="col-5 col-lg-4 fw-semibold">Chiuso il</dt>
                            <dd class="col-7 col-lg-8">{{ $lead->closed_at?->format('d/m/Y') ?? '—' }}</dd>

                            <dt class="col-5 col-lg-4 fw-semibold">Motivo perdita</dt>
                            <dd class="col-7 col-lg-8">{{ $lead->lost_reason ?: '—' }}</dd>

                            <dt class="col-5 col-lg-4 fw-semibold">Persona in anagrafica</dt>
                            <dd class="col-7 col-lg-8">
                                @if($lead->person)
                                    <a href="{{ route('people.show', $lead->person) }}" class="crm-entity-link">
                                        {{ $lead->person->full_name }}
                                    </a>
                                @else
                                    <span class="crm-text-muted">Non collegata</span>
                                @endif
                            </dd>

                            <dt class="col-5 col-lg-4 fw-semibold">Organizzazione</dt>
                            <dd class="col-7 col-lg-8 mb-0">
                                @if($lead->organization)
                                    <a href="{{ route('organizations.show', $lead->organization) }}" class="crm-entity-link">
                                        {{ $lead->organization->display_name }}
                                    </a>
                                @else
                                    <span class="crm-text-muted">Non collegata</span>
                                @endif
                            </dd>
                        </dl>
                    </div>
                </div>
            </div>

        </div>

    </div>
</div>
@endsection
