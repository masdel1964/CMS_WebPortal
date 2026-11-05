<div class="table-panel menu-items-table production-states-panel">
    <table class="data-table production-states-table">
        <thead><tr><th scope="col">Codice</th><th scope="col">Nome</th><th scope="col">Descrizione</th><th scope="col">Colore</th><th scope="col">Abilitato</th><th scope="col">Azioni</th></tr></thead>
        <tbody>
        @forelse ($records as $record)
            @php
                $formId = 'state-form-'.$record->id;
                $useOld = (string) old('_record', '') === (string) $record->id;
                $value = fn ($field) => $useOld ? old($field, $record->{$field}) : $record->{$field};
            @endphp
            <tr>
                <td data-label="Codice">
                    <form id="{{ $formId }}" class="table-edit-form" method="POST" action="{{ route('produzione.stati.update', ['record' => $record->id]) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="_record" value="{{ $record->id }}">
                        <input type="text" name="code" maxlength="50" value="{{ $value('code') }}" aria-label="Codice stato" required>
                    </form>
                </td>
                <td data-label="Nome">
                    <input form="{{ $formId }}" type="text" name="name" maxlength="100" value="{{ $value('name') }}" aria-label="Nome stato" required>
                </td>
                <td data-label="Descrizione" class="production-state-description-cell">
                    <input form="{{ $formId }}" class="production-state-description" type="text" name="description" value="{{ $value('description') }}" aria-label="Descrizione stato" placeholder="Descrizione facoltativa" title="{{ $value('description') }}">
                </td>
                <td data-label="Colore">@include('produzione::color-input', ['colorValue' => $value('color'), 'formId' => $formId])</td>
                <td data-label="Abilitato" class="production-state-enabled"><label class="check-field compact-check"><input form="{{ $formId }}" type="hidden" name="is_active" value="0"><input form="{{ $formId }}" type="checkbox" name="is_active" value="1" @checked($value('is_active')) aria-label="Stato abilitato"><span>Attivo</span></label></td>
                <td data-label="Azioni" class="production-state-actions"><div class="table-actions">
                    <button form="{{ $formId }}" type="submit" class="secondary-action">Salva</button>
                    <form method="POST" action="{{ route('produzione.stati.destroy', ['record' => $record->id]) }}" onsubmit="return confirm('Eliminare questo stato?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="danger-action">Elimina</button>
                    </form>
                </div></td>
            </tr>
        @empty
            <tr><td colspan="6">Nessuno stato presente.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
