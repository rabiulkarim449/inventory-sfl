@extends(adminTheme() . 'layouts.app')

@section('title')
    <title>{{ websiteTitle('Edit FG Receive') }}</title>
@endsection

{{-- Date, remarks and line qty (permission FG Receive Edit). Buyer / style / PO / store / item stay.
     props: receive, summary (MerchandisingLink::finishSummary or null), inStock (item id => store stock) --}}
@section('contents')
<div class="flex-grow-1 inv-module">
    @include('sfl-inventory::admin.partials.alerts')
    @include('sfl-inventory::admin.partials.ui-kit')

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">Edit Finished Goods Receive — {{ $receive->receive_no }}</h4>
            <a href="{{ route('inventory.fg-receives.index') }}" class="btn btn-sm ui-act ui-act-back" title="Back"><i class="fa-solid fa-arrow-left"></i> Back</a>
        </div>
        <div class="card-body">
            <dl class="row mb-3 small">
                <dt class="col-sm-2">Buyer</dt><dd class="col-sm-4">{{ $receive->buyer?->name ?? '—' }}</dd>
                <dt class="col-sm-2">Style / Order Ref</dt><dd class="col-sm-4">{{ collect([$receive->style, $receive->order_ref])->filter()->implode(' / ') ?: '—' }}</dd>
                <dt class="col-sm-2">Store</dt><dd class="col-sm-4">{{ $receive->store?->name ?? '—' }}</dd>
                @if($summary && $summary['packed'] !== null)
                    <dt class="col-sm-2">{{ $summary['scope'] === 'po' ? 'This PO' : 'This style' }}</dt>
                    <dd class="col-sm-4">packed {{ number_format($summary['packed']) }} · received {{ inv_qty($summary['received']) }} · can add {{ number_format($summary['remaining']) }}</dd>
                @endif
            </dl>

            <form method="POST" action="{{ route('inventory.fg-receives.update', $receive) }}">
                @csrf
                @method('PUT')
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Receive Date <span class="text-danger">*</span></label>
                        <input type="date" name="receive_date" class="form-control form-control-sm" value="{{ old('receive_date', $receive->receive_date?->toDateString()) }}" max="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="col-md-9 mb-3">
                        <label class="form-label">Remarks</label>
                        <input type="text" name="remarks" class="form-control form-control-sm" value="{{ old('remarks', $receive->remarks) }}">
                    </div>
                </div>
                <table class="table table-bordered table-sm align-middle" style="max-width:820px">
                    <thead><tr><th>Item</th><th>Unit</th><th class="text-right">In store now</th><th style="width:170px">Quantity</th></tr></thead>
                    <tbody>
                        @foreach($receive->items as $line)
                            <tr>
                                <td>{{ $line->item?->item_code }} — {{ $line->item?->item_name }}</td>
                                <td>{{ $line->item?->unit?->short_name ?? '—' }}</td>
                                <td class="text-right">{{ inv_qty($inStock[$line->item_id] ?? 0) }}</td>
                                <td><input type="number" name="items[{{ $line->id }}]" min="0.0001" step="any" class="form-control form-control-sm text-right" value="{{ old('items.' . $line->id, (float) $line->quantity) }}" required></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="small text-muted">Raising: never more than production has packed. Lowering: only what is still in the store (shipped pieces can't come off). The stock ledger follows the new date / qty. Wrong buyer / style / PO: delete this receive and make a new one.</p>
                <div class="d-flex gap-1">
                    <button type="submit" class="btn btn-sm ui-act ui-act-save" title="Update"><i class="fa-solid fa-floppy-disk"></i> Update</button>
                    <a href="{{ route('inventory.fg-receives.index') }}" class="btn btn-sm ui-act ui-act-cancel" title="Cancel"><i class="fa-solid fa-ban"></i> Cancel</a>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
