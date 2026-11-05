@php
    $hex = $colorValue ?? '';
    $pickerValue = preg_match('/^#[0-9a-fA-F]{6}$/', $hex) ? $hex : '#64748B';
@endphp
<span class="production-color-control" data-color-control>
    <input type="color" @if(isset($pickerId)) id="{{ $pickerId }}" @endif value="{{ $pickerValue }}" aria-label="Scegli colore" title="Scegli colore" data-color-picker>
    <input type="text" name="color" value="{{ $hex }}" maxlength="7" pattern="#[0-9a-fA-F]{6}" placeholder="#64748B" aria-label="Codice colore esadecimale" data-color-hex @if(isset($formId)) form="{{ $formId }}" @endif>
</span>
