{{-- props: index, line (old / saved values), units (Inventory → Units). PP Sample line; Total Qty is worked out from the two sample columns. --}}
@php
    $n = "items[$index]";
    $q = fn ($k) => isset($line[$k]) && (float) $line[$k] ? inv_qty($line[$k]) : '';
    // Unit is saved as the short name (PCS, KG …); a new line starts on PCS.
    $unit = array_key_exists('unit', $line) ? (string) $line['unit'] : 'PCS';
    $unitList = collect($units ?? [])->pluck('name', 'short_name');
@endphp
<tr>
    <td class="text-center" data-sl></td>
    <td><input type="text" name="{{ $n }}[po_no]" class="form-control form-control-sm" value="{{ $line['po_no'] ?? '' }}" maxlength="100"></td>
    {{-- Older PP Sample lines kept this in item_code; shown here so an edit carries it into description. --}}
    <td><input type="text" name="{{ $n }}[description]" class="form-control form-control-sm" value="{{ ($line['description'] ?? '') ?: ($line['item_code'] ?? '') }}" maxlength="255"></td>
    <td class="mc-qty"><input type="number" step="any" min="0" name="{{ $n }}[buyer_sample_qty]" data-part class="form-control form-control-sm" value="{{ $q('buyer_sample_qty') }}"></td>
    <td class="mc-qty"><input type="number" step="any" min="0" name="{{ $n }}[sfl_sample_qty]" data-part class="form-control form-control-sm" value="{{ $q('sfl_sample_qty') }}"></td>
    <td><input type="text" name="{{ $n }}[size]" class="form-control form-control-sm" value="{{ $line['size'] ?? '' }}" maxlength="50" style="width:80px"></td>
    <td class="mc-qty"><input type="number" step="any" min="0" name="{{ $n }}[qty]" data-qty class="form-control form-control-sm" value="{{ $q('qty') }}" readonly tabindex="-1"></td>
    <td>
        <select name="{{ $n }}[unit]" data-default="PCS" class="form-control form-control-sm" style="min-width:110px">
            <option value="">— Select —</option>
            @foreach($unitList as $short => $name)
                <option value="{{ $short }}" @selected(strcasecmp($unit, $short) === 0)>{{ $name }} ({{ $short }})</option>
            @endforeach
            {{-- A unit saved earlier that is no longer on the list stays selectable. --}}
            @if($unit !== '' && ! $unitList->keys()->contains(fn ($s) => strcasecmp($s, $unit) === 0))
                <option value="{{ $unit }}" selected>{{ $unit }}</option>
            @endif
        </select>
    </td>
    <td><input type="text" name="{{ $n }}[remarks]" class="form-control form-control-sm" value="{{ $line['remarks'] ?? '' }}" maxlength="255"></td>
    <td class="text-center"><button type="button" class="btn-custom ui-act ui-act-delete" data-remove title="Remove line"><i class="fa-solid fa-xmark"></i></button></td>
</tr>
