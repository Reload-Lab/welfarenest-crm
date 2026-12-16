@extends('layouts.app')

@section('topbar_title', 'Lead')
@section('topbar_subtitle', 'Nuovo contatto commerciale')

@section('pageHeader')
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
        <div>
            <h1 class="crm-page-title">Nuovo lead</h1>
        </div>
    </div>
@endsection

@section('content')
    <form method="POST" action="{{ route('leads.store') }}">
        @csrf

        @include('leads.partials.form', [
            'lead' => null,
            'submitLabel' => 'Salva lead',
        ])
    </form>
@endsection
