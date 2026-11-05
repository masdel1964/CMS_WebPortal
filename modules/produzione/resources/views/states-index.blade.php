@extends('layouts.app')
@section('title', 'Stati macchina')
@section('content')
<link rel="stylesheet" href="{{ asset('modules/produzione/production.css') }}?v={{ filemtime(public_path('modules/produzione/production.css')) }}">
<div class="production-master-page production-states-page">
    <div class="page-header">
        <div>
            <h1>Stati macchina</h1>
            <p>Gestione degli stati operativi delle macchine.</p>
        </div>
        <div class="page-count">{{ $records->total() }} stati</div>
    </div>

    @if (session('status'))
        <div class="notice notice-ok">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice-error"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <h2>Nuovo stato macchina</h2>
    <form method="POST" action="{{ route('produzione.stati.store') }}" class="menu-form menu-form-grid item-create-form">
        @csrf
        @include('produzione::fields', ['record' => null])
        <button type="submit" class="primary-action">Aggiungi stato</button>
    </form>

    @include('produzione::states-list')
    {{ $records->links() }}
</div>
<script>
    document.querySelectorAll('[data-color-control]').forEach(control => {
        const picker = control.querySelector('[data-color-picker]');
        const hex = control.querySelector('[data-color-hex]');
        picker.addEventListener('input', () => { hex.value = picker.value.toUpperCase(); });
        hex.addEventListener('input', () => {
            if (/^#[0-9a-fA-F]{6}$/.test(hex.value)) picker.value = hex.value;
        });
    });
</script>
@endsection
