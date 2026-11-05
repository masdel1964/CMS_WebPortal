<select name="work_center_id" aria-label="Centro di lavoro (facoltativo)" data-work-center @if(isset($centerFormId)) form="{{ $centerFormId }}" @endif>
    <option value="">Nessun centro di lavoro</option>
    @foreach ($workCenters as $center)
        <option value="{{ $center->id }}" data-area="{{ $center->area_id }}" @selected((string) $selectedCenter === (string) $center->id) @disabled((string) $selectedArea !== (string) $center->area_id) @if((string) $selectedArea !== (string) $center->area_id) hidden @endif>{{ $center->code }} - {{ $center->name }}</option>
    @endforeach
</select>
