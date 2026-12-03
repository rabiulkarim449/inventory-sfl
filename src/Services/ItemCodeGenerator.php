<?php

namespace ME\SflInventory\Services;

use ME\SflInventory\Models\InvItem;
use ME\SflInventory\Models\InvItemCategory;

/**
 * Item code series per category (Masters → Item Categories: "Item Code Prefix" + "Start No").
 * A sub-category without its own prefix uses its parent's. The next code is the start number
 * or one past the highest code already in the series (deleted items included), whichever is
 * higher, so a code is never handed out twice.
 */
class ItemCodeGenerator
{
    /** [prefix, start] for the category, or null when it has no series. */
    public function series(?int $categoryId): ?array
    {
        $category = $categoryId ? InvItemCategory::withTrashed()->find($categoryId) : null;
        if (! $category) {
            return null;
        }
        $prefix = trim((string) $category->item_code_prefix);
        $start = $category->item_code_start;
        if ($prefix === '' && $category->parent_id) {
            $parent = InvItemCategory::withTrashed()->find($category->parent_id);
            $prefix = trim((string) $parent?->item_code_prefix);
            $start ??= $parent?->item_code_start;
        }

        return $prefix === '' ? null : [$prefix, max(1, (int) ($start ?? 1))];
    }

    /** The next free code for the category, or null when it has no series. */
    public function next(?int $categoryId): ?string
    {
        if (! $series = $this->series($categoryId)) {
            return null;
        }
        [$prefix, $start] = $series;

        $last = 0;
        $width = max(3, strlen((string) $start));
        $pattern = '/^' . preg_quote($prefix, '/') . '(\d+)$/i';
        $like = str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $prefix) . '%';
        foreach (InvItem::withTrashed()->where('item_code', 'like', $like)->pluck('item_code') as $code) {
            if (preg_match($pattern, (string) $code, $m)) {
                $last = max($last, (int) $m[1]);
            }
        }

        return $prefix . str_pad((string) max($start, $last + 1), $width, '0', STR_PAD_LEFT);
    }

    /** True when $code is a code of the category's series (prefix + digits). */
    public function inSeries(?int $categoryId, ?string $code): bool
    {
        $series = $this->series($categoryId);

        return $series && preg_match('/^' . preg_quote($series[0], '/') . '\d+$/i', (string) $code) === 1;
    }
}
