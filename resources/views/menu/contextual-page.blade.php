{{-- Presenta il contenuto iniziale di una voce contestuale. --}}
@extends("layouts.app")

@section("title", $menuItem->label)

@section("content")
    <div class="page-header">
        <div>
            <h1>{{ $menuItem->label }}</h1>
            <p>{{ $menuItem->section->label }}</p>
        </div>
    </div>
@endsection
