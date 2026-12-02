<?php

namespace ME\SflInventory\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use ME\SflInventory\Http\Requests\Concerns\PicksMerchandisingStyle;
use ME\SflInventory\Http\Requests\Concerns\ValidatesItemStore;
use Illuminate\Validation\Validator;
use ME\SflInventory\Models\InvItem;
use ME\SflInventory\Models\InvStore;
use ME\SflInventory\Services\MerchandisingLink;
use ME\SflInventory\Services\StockService;

class InvRequisitionRequest extends FormRequest
{
    use PicksMerchandisingStyle;
    use ValidatesItemStore;

    /** An Inventory-only style ("inv:<style no>") goes into the style text. */
    protected function prepareForValidation(): void
    {
        if ($this->usesMerchandising()) {
            $this->splitLegacyStyle();
        }
    }

    public function authorize(): bool
    {
        $ability = $this->route('requisition') ? 'inv_requisition.edit' : 'inv_requisition.add';

        return (bool) $this->user()?->can($ability);
    }

    public function rules(): array
    {
        return [
            'department_id'          => ['required', 'integer', 'exists:inv_departments,id'],
            // Any active "Requisition For" option — or the one an edited requisition already has.
            'requisition_for'        => ['nullable', 'string', \Illuminate\Validation\Rule::in(
                \ME\SflInventory\Models\InvRequisitionPurpose::active()->pluck('code')->push($this->route('requisition')?->requisition_for)->filter()->all()
            )],
            'store_id'               => ['required', 'integer', 'exists:inv_stores,id'],
            'received_by'            => ['nullable', 'integer', 'exists:hr_employees,id'],
            'buyer_id'               => ['nullable', 'integer', 'exists:inv_buyers,id'],
            'style'                  => ['nullable', 'string', 'max:150'],
            'order_ref'              => ['nullable', 'string', 'max:150'],
            'msfl_style_id'            => ['nullable', 'integer'],
            'msfl_order_po_id' => ['nullable', 'integer'],
            'msfl_buyer_id'            => ['nullable', 'integer'],
            'requisition_date'       => ['required', 'date'],
            'remarks'                => ['nullable', 'string'],
            'items'                  => ['required', 'array', 'min:1'],
            'items.*.item_id'        => ['required', 'integer', 'exists:inv_items,id'],
            'items.*.color_id'       => ['nullable', 'integer', 'exists:inv_colors,id'],
            'items.*.size_id'        => ['nullable', 'integer', 'exists:inv_sizes,id'],
            'items.*.requested_qty'  => ['required', 'numeric', 'min:0.0001'],
        ];
    }

    /**
     * Buyer / Style come from Merchandising: always on a new requisition; on
     * edit only if it was already linked (older, unlinked ones stay editable
     * the old way).
     */
    public function usesMerchandising(): bool
    {
        if (! config('sfl-inventory.requisition_merchandising_link') || ! app(MerchandisingLink::class)->available()) {
            return false;
        }

        $requisition = $this->route('requisition');

        return ! $requisition || $requisition->msfl_buyer_id || $requisition->msfl_style_id;
    }

    /** Requisition drawn from the Buyer Store — Buyer + Style then required (PO optional). */
    public function fromBuyerStore(): bool
    {
        return $this->filled('store_id')
            && InvStore::whereKey($this->input('store_id'))->value('type') === InvStore::TYPE_BUYER;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $this->validateItemStores($v, $this->integer('store_id') ?: null, $this->route('requisition')?->items->pluck('item_id') ?? []);

            if ($v->errors()->isEmpty()) {
                $this->validateStyleColors($v);
            }
            if ($v->errors()->isEmpty()) {
                $this->validateAgainstStock($v);
            }

            if (! $this->usesMerchandising()) {
                return;
            }

            $link = app(MerchandisingLink::class);
            $buyerId = $this->integer('msfl_buyer_id') ?: null;
            $styleId = $this->integer('msfl_style_id') ?: null;
            $poId = $this->integer('msfl_order_po_id') ?: null;
            $legacy = trim((string) $this->input('style')) ?: null;

            if ($this->fromBuyerStore()) {
                $errors = $link->validateBuyerRequisition($buyerId, $styleId, $poId, $legacy);
            } elseif ($buyerId || $styleId || $poId || $legacy) {
                // General Store: buyer/style optional — but if given, they must be consistent.
                $errors = ($buyerId && ! $styleId && ! $poId && ! $legacy)
                    ? ($link->buyers()->contains('id', $buyerId) ? [] : ['msfl_buyer_id' => 'Select the buyer from Merchandising (only approved buyers).'])
                    : $link->validateBuyerReceive($buyerId, $styleId, $poId, $legacy);
            } else {
                $errors = [];
            }

            foreach ($errors as $field => $message) {
                $v->errors()->add($field, $message);
            }
        });
    }

    /**
     * A requisition can only ask for what the store can actually give:
     * Current Stock minus what other approved requisitions already reserve.
     * Lines repeating the same item+variant are summed.
     */
    private function validateAgainstStock(Validator $v): void
    {
        $stock = app(StockService::class);
        $storeId = (int) $this->input('store_id');
        $excludeId = $this->route('requisition')?->id;

        $wanted = [];
        foreach ((array) $this->input('items', []) as $index => $line) {
            $item = InvItem::find($line['item_id'] ?? null);
            if (! $item) {
                continue;
            }
            [$colorId, $sizeId] = $item->resolvedVariant(! empty($line['color_id']) ? (int) $line['color_id'] : null, ! empty($line['size_id']) ? (int) $line['size_id'] : null);
            $key = "{$item->id}|{$colorId}|{$sizeId}";
            $wanted[$key] ??= ['item' => $item, 'color_id' => $colorId, 'size_id' => $sizeId, 'qty' => 0, 'index' => $index];
            $wanted[$key]['qty'] += (float) ($line['requested_qty'] ?? 0);
        }

        // Buyer Store: the style (buyer + style) must also have it.
        $style = $this->buyerStyle();

        foreach ($wanted as $w) {
            if ($style) {
                $balance = $stock->styleBalance($w['item']->id, $storeId, $style['buyer_id'], $style['style'], $style['mer'], $w['color_id'] ? (int) $w['color_id'] : null, $w['size_id'] ? (int) $w['size_id'] : null);
                if ($w['qty'] > $balance['balance'] + 0.0001) {
                    $v->errors()->add(
                        "items.{$w['index']}.requested_qty",
                        "\"{$w['item']->item_code} — {$w['item']->item_name}\": style " . ($style['style'] ?: '(no style)') . ' only has ' . inv_qty(max($balance['balance'], 0)) . ' left in the Buyer Store (received ' . inv_qty($balance['received']) . ', issued ' . inv_qty($balance['issued']) . ').'
                    );
                    continue;
                }
            }

            $available = $stock->availableStock($w['item']->id, $storeId, $w['color_id'] ? (int) $w['color_id'] : null, $w['size_id'] ? (int) $w['size_id'] : null, $excludeId);
            if ($w['qty'] > $available + 0.0001) {
                $v->errors()->add(
                    "items.{$w['index']}.requested_qty",
                    "\"{$w['item']->item_code} — {$w['item']->item_name}\": you asked for " . inv_qty($w['qty']) . ', but only ' . inv_qty(max($available, 0)) . ' is available in this store (current stock minus already-approved requisitions).'
                );
            }
        }
    }

    /** Buyer Store requisition: the buyer + style its stock is drawn from (null for a General Store). */
    private function buyerStyle(): ?array
    {
        if (! $this->fromBuyerStore()) {
            return null;
        }
        if ($this->usesMerchandising()) {
            $link = app(MerchandisingLink::class);
            $merStyleId = $this->integer('msfl_style_id') ?: null;

            return [
                'buyer_id' => $this->integer('msfl_buyer_id') ? $link->inventoryBuyerId($this->integer('msfl_buyer_id')) : null,
                'style'    => $merStyleId ? $link->styleNo($merStyleId) : ($this->input('style') ?: null),
                'mer'      => $merStyleId,
            ];
        }

        return ['buyer_id' => $this->integer('buyer_id') ?: null, 'style' => $this->input('style'), 'mer' => null];
    }

    /**
     * Buyer Store: when the style received an item in more than one colour, the line must say
     * which one (else its issue can't be told apart in stock and the Buyer & Style report), and
     * a colour the style never received can't be asked for.
     */
    private function validateStyleColors(Validator $v): void
    {
        $style = $this->buyerStyle();
        if (! $style) {
            return;
        }
        $stock = app(StockService::class);
        $names = \Illuminate\Support\Facades\DB::table('inv_colors')->pluck('name', 'id'); // deleted colours too: old GRNs may carry one

        foreach ((array) $this->input('items', []) as $index => $line) {
            $item = InvItem::find($line['item_id'] ?? null);
            if (! $item || $item->color_id) {
                continue; // an item with its own fixed colour has no picker
            }
            $colors = collect($stock->styleVariants($item->id, $style['buyer_id'], $style['style'], $style['mer'])['colors'])->filter()->values();
            $picked = ! empty($line['color_id']) ? (int) $line['color_id'] : null;
            $list = $colors->map(fn ($id) => $names[$id] ?? $id)->implode(', ');

            if ($picked === null && $colors->count() > 1) {
                $v->errors()->add("items.{$index}.color_id", "\"{$item->item_code}\": style " . ($style['style'] ?: '(no style)') . " received it in {$list} — pick the colour.");
            } elseif ($picked !== null && $colors->isNotEmpty() && ! $colors->contains($picked)) {
                $v->errors()->add("items.{$index}.color_id", "\"{$item->item_code}\": style " . ($style['style'] ?: '(no style)') . " received it only in {$list}.");
            }
        }
    }
}
