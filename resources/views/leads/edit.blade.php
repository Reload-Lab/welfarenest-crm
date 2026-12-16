@extends('layouts.app')

@section('topbar_title', 'Lead')
@section('topbar_subtitle', 'Modifica lead')

@section('pageHeader')
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
        <div>
            <h1 class="crm-page-title">{{ $lead->display_name }}</h1>
        </div>
    </div>
@endsection

@section('content')
    <form method="POST" action="{{ route('leads.update', $lead) }}">
        @csrf
        @method('PUT')

        @include('leads.partials.form', [
            'lead' => $lead,
            'submitLabel' => 'Salva modifiche',
        ])
    </form>
@endsection
