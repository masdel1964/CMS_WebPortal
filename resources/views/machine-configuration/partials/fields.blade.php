{{-- Condivide i campi della macchina tra creazione e modifica. --}}
@php
    $value = fn (string $field, mixed $default = "") => old($field, $machine[$field] ?? $default);
    $currentPlant = $value("plant");
    $selectedSite = $sites->first(fn ($site) => $site->name === $currentPlant || $site->city === $currentPlant);
    $selectedSiteId = old("site_id", $selectedSite?->id ?? ($currentPlant === "" ? $sites->firstWhere("is_headquarters", true)?->id : null));
@endphp
<label>Nome<input id="{{ $prefix }}-name" type="text" name="name" value="{{ $value("name") }}" maxlength="255" required></label>
<label>Indirizzo IP<input type="text" name="ip" value="{{ $value("ip") }}" maxlength="45" placeholder="10.0.0.1" required></label>
<label>Porta<input type="text" name="port" value="{{ $value("port", 4840) }}" inputmode="numeric" pattern="[0-9]{1,5}" maxlength="5" required></label>
<label>Stabilimento
    <select name="site_id" required>
        @if ($currentPlant !== "" && ! $selectedSite)
            <option value="" @selected(blank($selectedSiteId))>{{ $currentPlant }} (non codificato)</option>
        @endif
        @foreach ($sites as $site)
            <option value="{{ $site->id }}" @selected((int) $selectedSiteId === $site->id)>
                {{ $site->name }}{{ $site->is_headquarters ? " (HQ)" : "" }}
            </option>
        @endforeach
    </select>
</label>
<label>Reparto<input type="text" name="department" value="{{ $value("department") }}" maxlength="255"></label>
<label>Username<input type="text" name="username" value="{{ $value("username") }}" maxlength="255" autocomplete="off"></label>
<label>Password<input type="password" name="password" value="{{ $value("password") }}" maxlength="255" autocomplete="new-password"></label>
