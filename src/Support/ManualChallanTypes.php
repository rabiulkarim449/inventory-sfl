<?php

namespace ME\SflInventory\Support;

/**
 * The Manual Delivery Challan types. Each type has its own menu, list, form
 * and print layout; all share one Challan No series.
 *
 * To add a type: add it here (and its print partial), and a menu line in
 * Config/sidebar.php. No migration — the line table holds every column.
 */
class ManualChallanTypes
{
    /** Used only until the Manual Challan > Size list exists (before its migration has run). */
    private const DEFAULT_SIZES = ['XS', 'S', 'M', 'XM', 'L', 'XL', '2XL', '3XL'];

    /** Green columns that are not sizes. */
    public const EXTRA_COLUMNS = ['hanger', 'carton'];

    private static ?array $sizeNames = null;

    private static ?bool $hasSizeTable = null;

    public const TYPES = [
        'shipment' => [
            'title' => 'Delivery Challan for Shipment & Sizeset',
            'menu' => 'Shipment & Sizeset',
            // Green columns: each size (Manual Challan > Size), Hanger and Carton, ticked one by one on the form.
            'has_sizes' => true,
            'optional' => self::EXTRA_COLUMNS,
        ],
        'inventory_return' => [
            'title' => 'Delivery Challan for Inventory & Return',
            'menu' => 'Inventory & Return',
            // Green size columns (Manual Challan > Size), ticked one by one on the form, as on Shipment & Sizeset.
            'has_sizes' => true,
        ],
        'marketing' => [
            'title' => 'Delivery Challan for Marketing & Development Sample',
            'menu' => 'Marketing & Development Sample',
        ],
        'pp_sample' => [
            'title' => 'Delivery Challan for PP Sample',
            'menu' => 'PP Sample',
            // Total Qty = Sample of Buyer + PP Sample from SFL.
            'total_of' => ['buyer_sample_qty', 'sfl_sample_qty'],
        ],
    ];

    /** The type's own permission row on the Role page, e.g. inv_mc_shipment (.list, .add, .approve …). */
    public static function permission(string $type): string
    {
        return 'inv_mc_' . $type;
    }

    /**
     * Every size on the Manual Challan > Size list, in print order.
     * $activeOnly: just the ones offered on a new challan.
     */
    public static function sizes(bool $activeOnly = true): array
    {
        self::$hasSizeTable ??= \Illuminate\Support\Facades\Schema::hasTable('inv_manual_challan_sizes');
        if (! self::$hasSizeTable) {
            return self::DEFAULT_SIZES;
        }
        if (! $activeOnly) {
            return \ME\SflInventory\Models\ManualChallanSize::ordered()->pluck('name')->all();
        }

        return self::$sizeNames ??= \ME\SflInventory\Models\ManualChallanSize::active()->ordered()->pluck('name')->all();
    }

    /** Forget the sizes read in this request (after the list is changed). */
    public static function flushSizes(): void
    {
        self::$sizeNames = null;
    }

    /**
     * The size columns of a type's form: the active sizes, plus any size already
     * ticked on this challan that has since been switched off, so editing keeps it.
     */
    public static function sizesFor(string $type, array $ticked = []): array
    {
        if (! (self::get($type)['has_sizes'] ?? false)) {
            return [];
        }
        $active = self::sizes();
        $kept = array_diff(array_diff($ticked, self::EXTRA_COLUMNS), $active);

        return $kept ? self::sortSizes([...$active, ...$kept]) : $active;
    }

    /** Sizes in the list's order; a name no longer on the list goes last. */
    public static function sortSizes(array $names): array
    {
        $order = array_flip(self::sizes(false));
        $names = array_values(array_unique($names));
        usort($names, fn ($a, $b) => ($order[$a] ?? PHP_INT_MAX) <=> ($order[$b] ?? PHP_INT_MAX));

        return $names;
    }

    /** Green columns a type allows (empty for a type without any); $ticked as in sizesFor(). */
    public static function optionalColumns(string $type, array $ticked = []): array
    {
        return [...self::sizesFor($type, $ticked), ...(self::get($type)['optional'] ?? [])];
    }

    public static function all(): array
    {
        return self::TYPES;
    }

    public static function exists(string $type): bool
    {
        return isset(self::TYPES[$type]);
    }

    public static function get(string $type): array
    {
        return self::TYPES[$type] ?? abort(404);
    }
}
