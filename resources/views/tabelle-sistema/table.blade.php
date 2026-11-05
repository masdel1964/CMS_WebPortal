{{-- Tabella riutilizzata per metadati tecnici del portale e tabelle dell’area Produzione. --}}
<div class="table-panel">
    <table class="data-table">
        <thead>
            <tr><th>Tabella</th><th>Schema</th><th>Colonne</th><th>Record</th><th>Descrizione</th></tr>
        </thead>
        <tbody>
            @forelse ($tables as $table)
                <tr>
                    <td><code>{{ $table["name"] }}</code></td>
                    <td>{{ $table["schema"] }}</td>
                    <td>{{ $table["columns"] }}</td>
                    <td>{{ number_format($table["records"], 0, ",", ".") }}</td>
                    <td class="field-value"><div class="field-content">{{ $table["description"] }}</div></td>
                </tr>
            @empty
                <tr><td colspan="5" class="empty-state">Nessuna tabella disponibile.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
