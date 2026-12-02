{{-- props: challan, class (table class), minRows (blank rows to pad a printed sheet).
     Shipment & Sizeset lines: only the green columns ticked on this challan appear. --}}
@php
    $sizes = $challan->optionalSizes();
    $hanger = $challan->optionalOn('hanger');
    $carton = $challan->optionalOn('carton');
    $cols = 5 + count($sizes) + 2 + ($hanger ? 1 : 0) + ($carton ? 1 : 0) + 1;
    $n = fn ($v) => $v !== null && (float) $v ? inv_qty($v) : '';
    $unit = $challan->items->pluck('unit')->filter()->unique();
    // Print: Remarks is one blank box down the whole body (no row lines), to write in by hand.
    $mergeRemarks = ! empty($blankRemarks);
    $bodyRows = max($challan->items->count(), $minRows ?? 0);
@endphp
<table class="{{ $class ?? 'table table-bordered table-sm' }}">
    <thead>
        <tr>
            <th>SL NO.</th>
            <th>DESCRIPTION OF ITEM</th>
            <th>PO NUMBER</th>
            <th>STYLE</th>
            <th>COLOR</th>
            @foreach($sizes as $size)<th>{{ $size }}</th>@endforeach
            <th>TOTAL QTY.</th>
            <th>UNIT</th>
            @if($hanger)<th>HANGER</th>@endif
            @if($carton)<th>CARTON</th>@endif
            <th>REMARKS</th>
        </tr>
    </thead>
    <tbody>
        @foreach($challan->items as $item)
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td class="text-left">{{ $item->description }}</td>
                <td>{{ $item->po_no }}</td>
                <td>{{ $item->style }}</td>
                <td>{{ $item->color }}</td>
                @foreach($sizes as $size)<td>{{ $item->sizeQty($size) ? inv_qty($item->sizeQty($size)) : '' }}</td>@endforeach
                <td>{{ inv_qty($item->qty) }}</td>
                <td>{{ $item->unit }}</td>
                @if($hanger)<td>{{ $n($item->hanger) }}</td>@endif
                @if($carton)<td>{{ $n($item->carton) }}</td>@endif
                @if(! $mergeRemarks)
                    <td class="text-left">{{ $item->remarks }}</td>
                @elseif($loop->first)
                    <td rowspan="{{ $bodyRows }}"></td>
                @endif
            </tr>
        @endforeach
        @for($i = $challan->items->count(); $i < ($minRows ?? 0); $i++)
            <tr>
                @for($c = 0; $c < $cols - ($mergeRemarks ? 1 : 0); $c++)<td>&nbsp;</td>@endfor
                @if($mergeRemarks && $challan->items->isEmpty() && $i === 0)<td rowspan="{{ $bodyRows }}"></td>@endif
            </tr>
        @endfor
    </tbody>
    <tfoot>
        <tr>
            <td colspan="5" class="text-right">Total</td>
            @foreach($sizes as $size)
                @php $sizeTotal = $challan->items->sum(fn ($i) => $i->sizeQty($size)); @endphp
                <td>{{ $sizeTotal ? inv_qty($sizeTotal) : '' }}</td>
            @endforeach
            <td>{{ inv_qty($challan->totalQty()) }}</td>
            <td>{{ $unit->count() === 1 ? $unit->first() : '' }}</td>
            @if($hanger)<td>{{ $n($challan->items->sum(fn ($i) => (float) $i->hanger)) }}</td>@endif
            @if($carton)<td>{{ $n($challan->items->sum(fn ($i) => (float) $i->carton)) }}</td>@endif
            <td></td>
        </tr>
    </tfoot>
</table>
