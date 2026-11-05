{{-- Un modulo per record, associato ai controlli tramite form= per evitare form HTML annidati. --}}
@php
    $machine = $definition['entity'] === 'macchine';
    $columns = [
        'code' => ['label' => 'Codice', 'max' => 50, 'width' => 140, 'required' => true],
        'name' => ['label' => 'Nome', 'max' => 150, 'width' => 200, 'required' => true],
        $definition['parent'] => ['label' => $definition['parent_label'], 'type' => 'parent', 'width' => 220],
        'description' => ['label' => 'Descrizione', 'width' => 240],
    ];
    if ($machine) {
        $columns += [
            'is_connected' => ['label' => 'Collegamento', 'type' => 'connected', 'width' => 130],
            'use_standard_schedule' => ['label' => 'Calendario', 'type' => 'schedule', 'width' => 140],
            'work_center_id' => ['label' => 'CdL (facoltativo)', 'type' => 'center', 'width' => 220],
            'manufacturer' => ['label' => 'Costruttore', 'max' => 150, 'width' => 140],
            'model' => ['label' => 'Modello', 'max' => 150, 'width' => 140],
            'serial_number' => ['label' => 'Matricola', 'max' => 100, 'width' => 140],
            'commissioned_on' => ['label' => 'Entrata in servizio', 'type' => 'date', 'width' => 150],
            'decommissioned_on' => ['label' => 'Dismissione', 'type' => 'date', 'width' => 150],
        ];
    }
@endphp
<div class="table-panel menu-items-table production-catalog-panel {{ $machine ? 'production-machines-panel production-work-units-panel' : '' }}">
    <table class="data-table production-catalog-table">
        <colgroup>
            @foreach ($columns as $column)<col style="width: {{ $column['width'] }}px">@endforeach
            <col style="width: 92px"><col style="width: 156px">
        </colgroup>
        <thead><tr>
            @foreach ($columns as $column)<th scope="col">{{ $column['label'] }}</th>@endforeach
            <th scope="col">Abilitato</th><th scope="col">Azioni</th>
        </tr></thead>
        <tbody>
        @forelse ($records as $record)
            @php
                $formId = 'master-form-'.$record->id;
                $useOld = (string) old('_record', '') === (string) $record->id;
                $value = fn ($field) => $useOld ? old($field, $record->{$field}) : $record->{$field};
            @endphp
            <tr>
                @foreach ($columns as $field => $column)
                    <td data-label="{{ $column['label'] }}" @class(['production-catalog-description' => $field === 'description'])>
                        @if ($loop->first)
                            <form id="{{ $formId }}" class="table-edit-form" method="POST" action="{{ route('produzione.'.$definition['entity'].'.update', ['record' => $record->id]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="_record" value="{{ $record->id }}">
                            </form>
                        @endif
                        @if (($column['type'] ?? '') === 'parent')
                            <select form="{{ $formId }}" name="{{ $field }}" aria-label="{{ $column['label'] }}" required>
                                <option value="">Seleziona…</option>
                                @foreach ($parents as $parent)
                                    <option value="{{ $parent->id }}" @selected((string) $value($field) === (string) $parent->id)>{{ $parent->label }}</option>
                                @endforeach
                            </select>
                        @elseif (($column['type'] ?? '') === 'connected')
                            <select form="{{ $formId }}" name="is_connected" aria-label="Macchina collegata" required>
                                <option value="1" @selected($value('is_connected'))>Collegata</option>
                                <option value="0" @selected(!$value('is_connected'))>Non collegata</option>
                            </select>
                        @elseif (($column['type'] ?? '') === 'schedule')
                            <select form="{{ $formId }}" name="use_standard_schedule" aria-label="Calendario macchina" required>
                                <option value="1" @selected($value('use_standard_schedule'))>Standard</option>
                                <option value="0" @selected(!$value('use_standard_schedule'))>Specifico</option>
                            </select>
                        @elseif (($column['type'] ?? '') === 'center')
                            @include('produzione::work-center-select', ['selectedCenter' => $value('work_center_id'), 'selectedArea' => $value('area_id'), 'centerFormId' => $formId])
                        @else
                            <input form="{{ $formId }}" type="{{ $column['type'] ?? 'text' }}" name="{{ $field }}" value="{{ $value($field) }}" aria-label="{{ $column['label'] }}" title="{{ $value($field) }}" @if(isset($column['max'])) maxlength="{{ $column['max'] }}" @endif @required($column['required'] ?? false)>
                        @endif
                    </td>
                @endforeach
                <td data-label="Abilitato">
                    <label class="check-field compact-check">
                        <input form="{{ $formId }}" type="hidden" name="is_active" value="0">
                        <input form="{{ $formId }}" type="checkbox" name="is_active" value="1" @checked($value('is_active')) aria-label="Record abilitato"><span>Attivo</span>
                    </label>
                </td>
                <td data-label="Azioni" class="production-catalog-actions"><div class="table-actions">
                    <button form="{{ $formId }}" type="submit" class="secondary-action">Salva</button>
                    <form method="POST" action="{{ route('produzione.'.$definition['entity'].'.destroy', ['record' => $record->id]) }}" onsubmit="return confirm('Eliminare questo record?')">
                        @csrf @method('DELETE')
                        <button type="submit" class="danger-action">Elimina</button>
                    </form>
                </div></td>
            </tr>
        @empty
            <tr><td colspan="{{ count($columns) + 2 }}">Nessun record presente.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
