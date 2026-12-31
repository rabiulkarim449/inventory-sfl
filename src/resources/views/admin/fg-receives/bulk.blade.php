@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Receive into Finish Store') }}</title>
@endsection

{{-- All styles · colors of a Final Packing List at once: qty pre-filled with what is left (lower it to take part now,
     blank / 0 = not now). One FG Receive is made per style · color. props: rows, fgStore, stores, back --}}
@section('contents')
<div class="flex-grow-1 inv-module">
    @include('sfl-inventory::admin.partials.alerts')
    @include('sfl-inventory::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Receive into Finish Store <small class="text-muted">— all styles · colors</small></h4>
            <a href="{{ $back ?: route('inventory.fg-receives.index') }}" class="btn btn-sm ui-act ui-act-back" title="Back"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('inventory.fg-receives.bulk.store') }}">
                @csrf
                <input type="hidden" name="back" value="{{ old('back', $back) }}">
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Receive Date <span class="text-danger">*</span></label>
                        <input type="date" name="receive_date" class="form-control form-control-sm" value="{{ old('receive_date', now()->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Store <span class="text-danger">*</span></label>
                        <select name="{{ $fgStore ? '' : 'store_id' }}" class="form-control form-control-sm" required @disabled($fgStore)>
                            @foreach($stores as $store)
                                <option value="{{ $store->id }}" @selected(old('store_id', $fgStore?->id) == $store->id)>{{ $store->name }}</option>
                            @endforeach
                        </select>
                        @if($fgStore)<input type="hidden" name="store_id" value="{{ $fgStore->id }}">@endif
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Remarks</label>
                        <input type="text" name="remarks" class="form-control form-control-sm" maxlength="500" value="{{ old('remarks') }}">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle">
                        <thead>
                            <tr><th>Buyer · PO</th><th>Style · Color</th><th>Item</th><th class="text-right">Order</th><th class="text-right">Packed</th><th class="text-right">Already in Store</th><th class="text-right">Left</th><th style="width:150px">Receive now</th></tr>
                        </thead>
                        <tbody>
                            @foreach($rows as $r)
                                @php $po = $r['po']; $left = $r['left']; $done = $left !== null && $left <= 0; @endphp
                                <tr class="{{ $errors->has('qty.' . $po->id) ? 'table-warning' : '' }}">
                                    <td>{{ $po->order?->buyer?->name }}<br><small class="text-muted">{{ $po->po_no }}{{ $po->order ? ' (' . $po->order->order_no . ')' : '' }}</small></td>
                                    <td><strong>{{ $po->style->style_no ?? '' }}</strong> · {{ $po->color->name ?? '' }}</td>
                                    <td>{!! $r['item'] ? e($r['item']->item_code . ' — ' . $r['item']->item_name) : '<small class="text-muted">made from the style on save</small>' !!}</td>
                                    <td class="text-right">{{ number_format($r['order_qty']) }}</td>
                                    <td class="text-right">{{ $r['packed'] === null ? '—' : number_format($r['packed']) }}</td>
                                    <td class="text-right">{{ inv_qty($r['received']) }}</td>
                                    <td class="text-right"><strong>{{ $left === null ? '—' : number_format($left) }}</strong></td>
                                    <td>
                                        @if($done)
                                            <span class="text-success small"><i class="fa-solid fa-check"></i> all received</span>
                                        @elseif($r['packed'] === null)
                                            <span class="text-muted small">no production yet</span>
                                        @else
                                            <input type="number" name="qty[{{ $po->id }}]" min="0" max="{{ $left }}" step="1" class="form-control form-control-sm text-right" data-qty value="{{ old('qty.' . $po->id, $left) }}" placeholder="not now">
                                            @error('qty.' . $po->id)<small class="text-danger d-block">{{ $message }}</small>@enderror
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot><tr><td colspan="7" class="text-right"><strong>Total now</strong></td><td class="text-right"><strong id="bulkTotal">0</strong></td></tr></tfoot>
                    </table>
                </div>
                @error('qty')<div class="alert alert-danger py-2 small">{{ $message }}</div>@enderror
                <p class="small text-muted">Receive now = what is left, filled in. Lower it to take part now and the rest later (this page shows what is still left next time); blank or 0 = not now. Never more than packed.</p>
                <button type="submit" class="btn btn-sm ui-act ui-act-save" title="Save"><i class="fa-solid fa-floppy-disk"></i> Receive</button>
            </form>
        </div>
    </div>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const sum = function () {
            let t = 0;
            document.querySelectorAll('[data-qty]').forEach(function (i) { t += parseInt(i.value || 0, 10) || 0; });
            document.getElementById('bulkTotal').textContent = t.toLocaleString();
        };
        document.addEventListener('input', function (e) { if (e.target.matches('[data-qty]')) { sum(); } });
        sum();
    });
</script>
@endsection
