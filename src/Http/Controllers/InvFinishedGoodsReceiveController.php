<?php

namespace ME\SflInventory\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use ME\SflInventory\Http\Requests\InvFinishedGoodsReceiveRequest;
use ME\SflInventory\Models\InvBuyer;
use ME\SflInventory\Models\InvFinishedGoodsReceive;
use ME\SflInventory\Models\InvItem;
use ME\SflInventory\Models\InvStore;
use ME\SflInventory\Services\InvOperatorScopeService;
use ME\SflInventory\Services\MerchandisingLink;
use ME\SflInventory\Services\StockService;

class InvFinishedGoodsReceiveController extends Controller
{
    public function __construct(
        private readonly StockService $stock,
        private readonly InvOperatorScopeService $operatorScope,
    ) {
    }

    public function index(Request $request): View
    {
        $this->authorize('inv_fg_receive.list');

        $receivesQuery = InvFinishedGoodsReceive::query()
            ->with(['buyer', 'store', 'creator', 'items.item.unit'])
            ->when($request->filled('search'), fn ($q) => $q->where('receive_no', 'like', '%' . $request->search . '%'))
            ->when($request->filled('item_id'), fn ($q) => $q->whereHas('items', fn ($iq) => $iq->where('item_id', $request->item_id)))
            ->when($request->filled('buyer_id'), fn ($q) => $q->where('buyer_id', $request->buyer_id))
            ->when($request->filled('store_id'), fn ($q) => $q->where('store_id', $request->store_id))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('receive_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('receive_date', '<=', $request->date_to))
            ->tap(fn ($q) => $this->operatorScope->applyToStore($q, 'store_id', 'created_by'));

        // Total qty over every filtered document (just the picked item's lines when filtered by item).
        $grandQty = (float) \Illuminate\Support\Facades\DB::table('inv_finished_goods_receive_items')
            ->whereIn('fg_receive_id', (clone $receivesQuery)->reorder()->select('id'))
            ->when($request->filled('item_id'), fn ($q) => $q->where('item_id', $request->item_id))
            ->sum('quantity');
        $filterItems = \ME\SflInventory\Models\InvItem::active()->orderBy('item_name')->get(['id', 'item_code', 'item_name']);

        $receives = $receivesQuery
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $buyers = InvBuyer::active()->orderBy('name')->get();
        $stores = InvStore::active()->orderBy('name')->get();

        return view('sfl-inventory::admin.fg-receives.index', compact('receives', 'buyers', 'stores', 'grandQty', 'filterItems'));
    }

    /**
     * ?msfl_order_po_id= (from Merchandising's Final Packing List / production status) picks
     * that PO's buyer / style / PO, and the finished-good item last received for the style.
     */
    public function create(Request $request): View
    {
        $this->authorize('inv_fg_receive.add');

        $defaultItemId = null;
        $link = app(MerchandisingLink::class);
        if ($request->filled('msfl_order_po_id') && ! $request->session()->hasOldInput() && $link->available()) {
            $po = \ME\MerchandisingSfl\Models\OrderPo::with('order')->find($request->integer('msfl_order_po_id'));
            if ($po) {
                $request->session()->flashInput(['msfl_buyer_id' => $po->order?->buyer_id, 'msfl_style_id' => $po->style_id, 'msfl_order_po_id' => $po->id]);
                $defaultItemId = $link->styleFinishedItemId((int) $po->style_id);
            }
        }

        return view('sfl-inventory::admin.fg-receives.create', $this->formOptions() + ['defaultItemId' => $defaultItemId]);
    }

    public function store(InvFinishedGoodsReceiveRequest $request): RedirectResponse
    {
        $link = app(MerchandisingLink::class);
        $data = $this->withMerchandising($request->validated(), $link);
        $receive = DB::transaction(fn () => $this->createReceive($data, $link));

        return redirect()->route('inventory.fg-receives.index')->with('success', "Finished goods receive {$receive->receive_no} posted and stock updated.");
    }

    /**
     * Merchandising-linked: inventory buyer, style text and order ref come
     * from the Merchandising buyer / style / PO picked — never retyped.
     */
    private function withMerchandising(array $data, MerchandisingLink $link): array
    {
        if ($link->available() && ! empty($data['msfl_buyer_id']) && ! empty($data['msfl_style_id'])) {
            $data['buyer_id'] = $link->inventoryBuyerId((int) $data['msfl_buyer_id']);
            $data['style'] = $link->styleNo((int) $data['msfl_style_id']);
            $data['order_ref'] = ! empty($data['msfl_order_po_id']) ? $link->orderRef((int) $data['msfl_order_po_id']) : null;
        } elseif ($link->available() && ! empty($data['msfl_buyer_id'])) {
            // Inventory-only style (see the request): style text stays as picked.
            $data['buyer_id'] = $link->inventoryBuyerId((int) $data['msfl_buyer_id']);
            $data['order_ref'] = null;
        }

        return $data;
    }

    /** The receive + its lines + one stock-in ledger row per line (call inside a transaction). */
    private function createReceive(array $data, MerchandisingLink $link): InvFinishedGoodsReceive
    {
        $receive = InvFinishedGoodsReceive::create([
            'receive_date' => $data['receive_date'],
            'style'        => $data['style'] ?? null,
            'buyer_id'     => $data['buyer_id'] ?? null,
            'order_ref'    => $data['order_ref'] ?? null,
            'msfl_style_id'              => $data['msfl_style_id'] ?? null,
            'msfl_order_po_id'  => $data['msfl_order_po_id'] ?? null,
            'msfl_buyer_id'              => $data['msfl_buyer_id'] ?? null,
            'store_id'     => $data['store_id'],
            'remarks'      => $data['remarks'] ?? null,
            'created_by'   => auth()->id(),
        ]);

        foreach ($data['items'] as $line) {
            // No item picked: the style's own finished-good item (made from the style the first time).
            $line['item_id'] = ($line['item_id'] ?? null) ?: $link->finishedGoodItem((int) $data['msfl_style_id']);
            $receive->items()->create(['item_id' => $line['item_id'], 'quantity' => $line['quantity']]);
        }
        $this->postStockIn($receive);

        return $receive;
    }

    /** One stock-in ledger row per line, on the receive date. */
    private function postStockIn(InvFinishedGoodsReceive $receive): void
    {
        foreach ($receive->items()->get() as $receiveItem) {
            $this->stock->post([
                'item_id'          => $receiveItem->item_id,
                'store_id'         => $receive->store_id,
                'transaction_date' => $receive->receive_date,
                'transaction_type' => 'finished_goods',
                'qty_in'           => $receiveItem->quantity,
                'reference_type'   => 'inv_finished_goods_receive',
                'reference_id'     => $receive->id,
                'remarks'          => "FG Receive {$receive->receive_no}",
                'created_by'       => $receive->created_by,
            ]);
        }
    }

    // ------------------------------------------------------------ all styles at once (from the Final Packing List)

    /**
     * ?pos[]= PO lines (a Final Packing List's styles · colors): one row each with packed / already in the
     * Finish Store / left, the qty to take now pre-filled with what is left (can be lowered, blank = not now).
     */
    public function bulkCreate(Request $request): View|RedirectResponse
    {
        $this->authorize('inv_fg_receive.add');
        $link = app(MerchandisingLink::class);
        abort_unless($link->available(), 404);

        $rows = $this->bulkRows(array_map('intval', (array) $request->input('pos', [])), $link);
        if ($rows->isEmpty()) {
            return redirect()->route('inventory.fg-receives.create')->with('error', 'No style · color picked to receive.');
        }

        return view('sfl-inventory::admin.fg-receives.bulk', [
            'rows' => $rows,
            'fgStore' => InvStore::active()->where('type', InvStore::TYPE_FINISH)->first(),
            'stores' => InvStore::active()->where('type', InvStore::TYPE_FINISH)->orderBy('name')->get(),
            'back' => $request->input('back'),
        ]);
    }

    public function bulkStore(Request $request): RedirectResponse
    {
        $this->authorize('inv_fg_receive.add');
        $link = app(MerchandisingLink::class);
        abort_unless($link->available(), 404);

        $data = $request->validate([
            'receive_date' => ['required', 'date', 'before_or_equal:today'],
            'store_id'     => ['required', 'integer', 'exists:inv_stores,id'],
            'remarks'      => ['nullable', 'string', 'max:500'],
            'qty'          => ['required', 'array'],
            'qty.*'        => ['nullable', 'integer', 'min:0'],
            'back'         => ['nullable', 'string', 'max:500'],
        ]);
        $store = InvStore::find($data['store_id']);
        if ($store->type !== InvStore::TYPE_FINISH) {
            return back()->withInput()->withErrors(['store_id' => "{$store->name} is not a " . InvStore::TYPE_LABELS[InvStore::TYPE_FINISH] . '.']);
        }
        $picked = collect($data['qty'])->map(fn ($q) => (int) $q)->filter(fn ($q) => $q > 0);
        if ($picked->isEmpty()) {
            return back()->withInput()->withErrors(['qty' => 'Enter the qty of at least one style · color (blank = not now).']);
        }

        $pos = \ME\MerchandisingSfl\Models\OrderPo::query()->with(['order', 'style', 'color'])->whereIn('id', $picked->keys())->get()->keyBy('id');
        try {
            $made = DB::transaction(function () use ($picked, $pos, $data, $link) {
                $made = [];
                foreach ($picked as $poId => $qty) {
                    $po = $pos->get($poId) ?? throw \Illuminate\Validation\ValidationException::withMessages(['qty' => 'A picked style · color no longer exists.']);
                    $what = ($po->style->style_no ?? '') . ' · ' . ($po->color->name ?? '');
                    // Checked one after another inside the transaction: each sees the ones saved before it (style total too).
                    foreach ($link->validateFinishReceive((int) $po->order?->buyer_id, (int) $po->style_id, $po->id, $qty) as $message) {
                        throw \Illuminate\Validation\ValidationException::withMessages(["qty.{$poId}" => "{$what}: {$message}"]);
                    }
                    $made[] = $this->createReceive($this->withMerchandising([
                        'receive_date' => $data['receive_date'], 'store_id' => $data['store_id'], 'remarks' => $data['remarks'] ?? null,
                        'msfl_buyer_id' => $po->order?->buyer_id, 'msfl_style_id' => $po->style_id, 'msfl_order_po_id' => $po->id,
                        'items' => [['item_id' => null, 'quantity' => $qty]],
                    ], $link), $link)->receive_no . " ({$what} {$qty})";
                }

                return $made;
            });
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        $back = $data['back'] ?? null;
        $to = $back && str_starts_with($back, url('/')) ? redirect()->to($back) : redirect()->route('inventory.fg-receives.index');

        return $to->with('success', 'Received into the Finish Store: ' . implode(', ', $made) . '.');
    }

    /** Rows of the all-styles receive: po, item (style's finished good, or null = made on save), packed, received, left. */
    private function bulkRows(array $poIds, MerchandisingLink $link)
    {
        return \ME\MerchandisingSfl\Models\OrderPo::query()->with(['order.buyer', 'style', 'color'])->whereIn('id', $poIds)->get()
            ->sortBy(fn ($po) => ($po->style->style_no ?? '') . '|' . ($po->color->name ?? ''))
            ->map(function ($po) use ($link) {
                $sum = $link->finishSummary((int) $po->style_id, $po->id);
                $itemId = $link->styleFinishedItemId((int) $po->style_id);

                return [
                    'po' => $po,
                    'item' => $itemId ? InvItem::find($itemId) : null,
                    'order_qty' => (int) $sum['order_qty'],
                    'packed' => $sum['packed'],
                    'received' => (float) $sum['received'],
                    'left' => $sum['remaining'],
                ];
            })->values();
    }

    // ------------------------------------------------------------ edit / delete (permission FG Receive Edit / Delete)

    /** Date, remarks and line qty; buyer / style / PO / store / item stay (wrong style = delete and receive again). */
    public function edit(InvFinishedGoodsReceive $fg_receive): View
    {
        $this->authorize('inv_fg_receive.edit');
        $fg_receive->load(['buyer', 'store', 'items.item.unit']);
        $link = app(MerchandisingLink::class);
        $summary = $link->available() && $fg_receive->msfl_style_id ? $link->finishSummary((int) $fg_receive->msfl_style_id, $fg_receive->msfl_order_po_id ?: null) : null;

        return view('sfl-inventory::admin.fg-receives.edit', [
            'receive' => $fg_receive,
            'summary' => $summary,
            'inStock' => $fg_receive->items->pluck('item_id')->unique()->mapWithKeys(fn ($id) => [$id => $this->stock->currentStock((int) $id, (int) $fg_receive->store_id)]),
        ]);
    }

    public function update(Request $request, InvFinishedGoodsReceive $fg_receive): RedirectResponse
    {
        $this->authorize('inv_fg_receive.edit');
        $fg_receive->load('items.item');
        $data = $request->validate([
            'receive_date' => ['required', 'date', 'before_or_equal:today'],
            'remarks'      => ['nullable', 'string'],
            'items'        => ['required', 'array'],
            'items.*'      => ['required', 'numeric', 'min:0.0001'],
        ]);

        $errors = [];
        $old = $fg_receive->items->keyBy('id');
        $new = $old->map(fn ($line) => (float) ($data['items'][$line->id] ?? $line->quantity));
        // Lowering: only what is still in the store can come off (shipped / issued pieces can't).
        foreach ($old->groupBy('item_id') as $itemId => $lines) {
            $less = (float) $lines->sum('quantity') - (float) $lines->sum(fn ($l) => $new[$l->id]);
            $inStock = $this->stock->currentStock((int) $itemId, (int) $fg_receive->store_id);
            if ($less > 0.0001 && $less > $inStock + 0.0001) {
                $errors['items'] = ($lines->first()->item?->item_name ?? 'Item') . ': only ' . inv_qty($inStock) . ' left in the store (the rest has gone out), so it can be lowered by at most that — you lowered it by ' . inv_qty($less) . '.';
            }
        }
        if (! $errors && ($error = $this->shippedBlock($fg_receive, (float) $old->sum('quantity') - (float) $new->sum()))) {
            $errors['items'] = $error;
        }
        // Raising: never more than production has packed (what this receive already holds is counted as received).
        $more = (float) $new->sum() - (float) $old->sum('quantity');
        $link = app(MerchandisingLink::class);
        if (! $errors && $more > 0.0001 && $link->available() && $fg_receive->msfl_style_id) {
            $errors += $link->validateFinishReceive((int) $fg_receive->msfl_buyer_id ?: null, (int) $fg_receive->msfl_style_id, $fg_receive->msfl_order_po_id ?: null, $more);
        }
        if ($errors) {
            return back()->withInput()->withErrors($errors);
        }

        DB::transaction(function () use ($fg_receive, $old, $new, $data) {
            $fg_receive->update(['receive_date' => $data['receive_date'], 'remarks' => $data['remarks'] ?? null]);
            foreach ($old as $id => $line) {
                $line->update(['quantity' => $new[$id]]);
            }
            // The stock-in rows follow the receive (date / qty): replaced, so the ledger shows it as if entered right.
            \ME\SflInventory\Models\InvStockTransaction::query()->where('reference_type', 'inv_finished_goods_receive')
                ->where('reference_id', $fg_receive->id)->where('transaction_type', 'finished_goods')->delete();
            $this->postStockIn($fg_receive->fresh());
        });

        return redirect()->route('inventory.fg-receives.index')->with('success', "Finished goods receive {$fg_receive->receive_no} updated (stock follows).");
    }

    /**
     * A PO's receives taken down by $less: still at least what has shipped against that PO? (one style item
     * holds every color, so the store stock alone can't tell colors apart). Null = fine.
     */
    private function shippedBlock(InvFinishedGoodsReceive $receive, float $less): ?string
    {
        if ($less <= 0.0001 || ! $receive->msfl_order_po_id) {
            return null;
        }
        $received = (float) \ME\SflInventory\Models\InvFinishedGoodsReceiveItem::query()
            ->whereHas('receive', fn ($q) => $q->where('msfl_order_po_id', $receive->msfl_order_po_id))->sum('quantity');
        $shipped = (float) DB::table('inv_shipment_items as i')->join('inv_shipments as s', 's.id', '=', 'i.shipment_id')
            ->whereNull('s.deleted_at')->where('i.msfl_order_po_id', $receive->msfl_order_po_id)->sum('i.quantity');

        return $received - $less < $shipped - 0.0001
            ? inv_qty($shipped) . ' pcs of this PO have already shipped and ' . inv_qty($received) . ' are received in all, so the receives can come down by at most ' . inv_qty(max(0, $received - $shipped)) . '.'
            : null;
    }

    /** Only while its pieces are still in the store; the stock comes off with a reversal row. */
    public function destroy(InvFinishedGoodsReceive $fg_receive): RedirectResponse
    {
        $this->authorize('inv_fg_receive.delete');
        $fg_receive->load('items.item');
        foreach ($fg_receive->items->groupBy('item_id') as $itemId => $lines) {
            $qty = (float) $lines->sum('quantity');
            $inStock = $this->stock->currentStock((int) $itemId, (int) $fg_receive->store_id);
            if ($qty > $inStock + 0.0001) {
                return back()->with('error', "Can't delete {$fg_receive->receive_no}: " . ($lines->first()->item?->item_name ?? 'the item') . ' has only ' . inv_qty($inStock) . ' left in the store but this receive brought in ' . inv_qty($qty) . ' — some has already gone out (shipment / issue).');
            }
        }

        if ($error = $this->shippedBlock($fg_receive, (float) $fg_receive->items->sum('quantity'))) {
            return back()->with('error', "Can't delete {$fg_receive->receive_no}: {$error}");
        }

        DB::transaction(function () use ($fg_receive) {
            foreach ($fg_receive->items as $line) {
                $this->stock->post([
                    'item_id'          => $line->item_id,
                    'store_id'         => $fg_receive->store_id,
                    'transaction_date' => now()->toDateString(),
                    'transaction_type' => 'finished_goods_reversal',
                    'qty_out'          => $line->quantity,
                    'rate'             => 0,
                    'reference_type'   => 'inv_finished_goods_receive',
                    'reference_id'     => $fg_receive->id,
                    'remarks'          => "Reversal of FG Receive {$fg_receive->receive_no}",
                    'created_by'       => auth()->id(),
                ]);
            }
            $fg_receive->delete();
        });

        return back()->with('success', "Finished goods receive {$fg_receive->receive_no} deleted and stock reversed.");
    }

    /**
     * For the receive form: how many pieces production has packed for the
     * style / PO, how many are already in the Finish Store, and what's left.
     */
    public function productionSummary(Request $request): JsonResponse
    {
        $this->authorize('inv_fg_receive.add');

        $link = app(MerchandisingLink::class);
        $styleId = (int) $request->input('style_id');
        abort_unless($link->available() && $styleId, 404);

        return response()->json($link->finishSummary($styleId, (int) $request->input('po_id') ?: null));
    }

    private function formOptions(): array
    {
        // Finished goods only ever go into the one store marked "For
        // Finished Goods" — locked here rather than left as a free choice.
        $fgStore = InvStore::active()->where('type', InvStore::TYPE_FINISH)->first();

        return [
            'buyers'  => InvBuyer::active()->orderBy('name')->get(),
            'stores'  => InvStore::active()->orderBy('name')->get(),
            'fgStore' => $fgStore,
            'items'   => InvItem::active()->ofType('finished_good')->orderBy('item_name')->get(),
            // Buyer -> Style -> PO from Merchandising (see MerchandisingLink).
            'merLinked'                  => app(MerchandisingLink::class)->available(),
            'merBuyersOptions'           => app(MerchandisingLink::class)->buyers(),
            'merStylesOptions'           => app(MerchandisingLink::class)->styles(),
            'merLegacyStyles'            => app(MerchandisingLink::class)->legacyStyles(),
            'merOrderPosOptions' => app(MerchandisingLink::class)->pos(),
            'styleItems'                 => app(MerchandisingLink::class)->available() ? app(MerchandisingLink::class)->styleFinishedItems() : collect(),
        ];
    }
}
