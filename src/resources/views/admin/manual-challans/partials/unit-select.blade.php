{{--
    Unit cell of a challan line (PP Sample, Marketing & Development Sample). props: n (items[i]), line, units (Inventory → Units).
    Saved as the short name (PCS, KG …); a new line starts on PCS; a unit no longer on the list stays selectable.
--}}
@php
    $unit = array_key_exists('unit', $line) ? (string) $line['unit'] : 'PCS';
    $unitList = collect($units ?? [])->pluck('name', 'short_name');
@endphp
<td>
    <select name="{{ $n }}[unit]" data-default="PCS" class="form-control form-control-sm" style="min-width:110px">
        <option value="">— Select —</option>
        @foreach($unitList as $short => $name)
            <option value="{{ $short }}" @selected(strcasecmp($unit, $short) === 0)>{{ $name }} ({{ $short }})</option>
        @endforeach
        @if($unit !== '' && ! $unitList->keys()->contains(fn ($s) => strcasecmp($s, $unit) === 0))
            <option value="{{ $unit }}" selected>{{ $unit }}</option>
        @endif
    </select>
</td>
