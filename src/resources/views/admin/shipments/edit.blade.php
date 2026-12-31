@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Edit Shipment') }}</title>
@endsection

{{-- Header always; line qty never below what its gate passes carry. Item / PO / store stay.
     props: shipment, buyers, passed (item id => on gate passes), inStock (item id => store stock), poLabels --}}
@section('contents')
<div class="flex-grow-1 inv-module">
    @include('sfl-inventory::admin.partials.alerts')
    @include('sfl-inventory::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Edit Shipment — {{ $shipment->shipment_no }}</h4>
            <a href="{{ route('inventory.shipments.index') }}" class="btn btn-sm ui-act ui-act-back" title="Back"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            @if($shipment->gatePasses->isNotEmpty())
                <div class="alert alert-info py-2 small">Gate pass {{ $shipment->gatePasses->pluck('gate_pass_no')->implode(', ') }} is made for this shipment — a line can't go below what is on it.</div>
            @endif
            <form method="POST" action="{{ route('inventory.shipments.update', $shipment) }}">
                @csrf
                @method('PUT')
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Shipment Date <span class="text-danger">*</span></label>
                        <input type="date" name="shipment_date" class="form-control form-control-sm" value="{{ old('shipment_date', $shipment->shipment_date?->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                        <small class="text-muted">A new date gives that day's next SHP / IN / PL number.</small>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Buyer</label>
                        <select name="buyer_id" class="form-control form-control-sm">
                            <option value="">—</option>
                            @foreach($buyers as $b)
                                <option value="{{ $b->id }}" @selected(old('buyer_id', $shipment->buyer_id) == $b->id)>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Invoice No</label>
                        <input type="text" name="invoice_no" class="form-control form-control-sm" maxlength="100" value="{{ old('invoice_no', $shipment->invoice_no) }}">
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Packing List No</label>
                        <input type="text" name="packing_list_no" class="form-control form-control-sm" maxlength="100" value="{{ old('packing_list_no', $shipment->packing_list_no) }}">
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">Remarks</label>
                        <textarea name="remarks" class="form-control form-control-sm" rows="2">{{ old('remarks', $shipment->remarks) }}</textarea>
                    </div>
                </div>

                <table class="table table-bordered table-sm align-middle">
                    <thead><tr><th>Item</th><th>PO (Merchandising)</th><th>Unit</th><th class="text-right">In store</th><th class="text-right">On gate pass</th><th style="width:170px">Quantity</th></tr></thead>
                    <tbody>
                        @foreach($shipment->items as $line)
                            <tr>
                                <td>{{ $line->item?->item_code }} — {{ $line->item?->item_name }}</td>
                                <td>{{ $poLabels[$line->msfl_order_po_id] ?? '—' }}</td>
                                <td>{{ $line->item?->unit?->short_name ?? '—' }}</td>
                                <td class="text-right">{{ inv_qty($inStock[$line->item_id] ?? 0) }}</td>
                                <td class="text-right">{{ isset($passed[$line->item_id]) ? inv_qty($passed[$line->item_id]) : '–' }}</td>
                                <td><input type="number" name="items[{{ $line->id }}]" min="0.0001" step="any" class="form-control form-control-sm text-right" value="{{ old('items.' . $line->id, (float) $line->quantity) }}" required></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="small text-muted">Item, PO and store stay — if they are wrong, delete the shipment (only before its gate pass) and enter it again. Raising a qty is checked like a new shipment (store stock, what reached the Finish Store for the PO).</p>
                <div class="d-flex gap-1">
                    <button type="submit" class="btn btn-sm ui-act ui-act-save" title="Update"><i class="fa-solid fa-floppy-disk"></i> Update</button>
                    <a href="{{ route('inventory.shipments.index') }}" class="btn btn-sm ui-act ui-act-cancel" title="Cancel"><i class="fa-solid fa-ban"></i> Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
