{{-- Mostra le informazioni generali del portale. --}}
@extends("layouts.app")

@section("title", "Info")

@section("content")
    <div class="page-header">
        <div>
            <h1>Info</h1>
            <p>Informazioni generali sul portale.</p>
        </div>
    </div>

    <section class="menu-editor-create">
        <div class="menu-form configuration-form">
            <div>
                <strong>Portale</strong>
                <p>{{ \App\Models\AppSetting::organizationName() }}</p>
            </div>
        </div>
    </section>
@endsection
