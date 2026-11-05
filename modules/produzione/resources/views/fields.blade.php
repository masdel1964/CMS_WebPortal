{{-- Campi condivisi: ripristina old() soltanto sul modulo che ha generato l’errore. --}}
@php
    $editing = $record !== null;
    $useOld = (string) old('_record', '') === ($editing ? (string) $record->id : 'new');
    $value = fn ($field, $default = '') => $useOld ? old($field, $default) : ($record?->{$field} ?? $default);
@endphp
<input type="hidden" name="_record" value="{{ $editing ? $record->id : 'new' }}">
@if (isset($definition['parent']))
<label>{{ $definition['parent_label'] }}
    <select name="{{ $definition['parent'] }}" required>
        <option value="">Seleziona…</option>
        @foreach ($parents as $parent)
            <option value="{{ $parent->id }}" @selected((string) $value($definition['parent']) === (string) $parent->id)>{{ $parent->label }}</option>
        @endforeach
    </select>
</label>
@endif
<label>Codice<input type="text" name="code" maxlength="50" value="{{ $value('code') }}" required></label>
<label>Nome<input type="text" name="name" maxlength="{{ $definition['entity'] === 'stati' ? 100 : 150 }}" value="{{ $value('name') }}" required></label>
@if ($definition['entity'] === 'macchine')
    <label class="check-field"><input type="hidden" name="is_connected" value="0"><input type="checkbox" name="is_connected" value="1" @checked($value('is_connected', false))><span>Macchina collegata</span></label>
    <label class="check-field"><input type="hidden" name="use_standard_schedule" value="0"><input type="checkbox" name="use_standard_schedule" value="1" @checked($value('use_standard_schedule', true))><span>Calendario standard</span></label>
    <label>Centro di lavoro (facoltativo)
        @include('produzione::work-center-select', ['selectedCenter' => $value('work_center_id'), 'selectedArea' => $value('area_id')])
    </label>
    <label>Costruttore<input type="text" name="manufacturer" maxlength="150" value="{{ $value('manufacturer') }}"></label>
    <label>Modello<input type="text" name="model" maxlength="150" value="{{ $value('model') }}"></label>
    <label>Matricola<input type="text" name="serial_number" maxlength="100" value="{{ $value('serial_number') }}"></label>
    <label>Entrata in servizio<input type="date" name="commissioned_on" value="{{ $value('commissioned_on') }}"></label>
    <label>Dismissione<input type="date" name="decommissioned_on" value="{{ $value('decommissioned_on') }}"></label>
@endif
@if ($definition['entity'] === 'stati')
    <div class="production-color-field">
        <label for="new-state-color">Colore</label>
        @include('produzione::color-input', ['colorValue' => $value('color'), 'pickerId' => 'new-state-color'])
    </div>
@endif
<label class="production-description">Descrizione<textarea name="description" rows="2">{{ $value('description') }}</textarea></label>
<label class="check-field"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($value('is_active', true))><span>Abilitato</span></label>
