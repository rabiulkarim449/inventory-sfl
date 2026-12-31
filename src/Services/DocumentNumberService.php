<?php

namespace ME\SflInventory\Services;

use Illuminate\Support\Facades\DB;

/**
 * Generates unique, sequential document numbers (PO-000001, GRN-000001, ...)
 * for any Inventory document. Mirrors ME\AccSfl\Services\VoucherNumberService.
 */
class DocumentNumberService
{
    public function next(string $modelClass, string $column, string $prefix, int $pad = 6): string
    {
        return DB::transaction(function () use ($modelClass, $column, $prefix, $pad) {
            $last = $modelClass::withTrashed()
                ->where($column, 'like', "{$prefix}-%")
                ->lockForUpdate()
                ->max(DB::raw("CAST(SUBSTRING_INDEX(`{$column}`, '-', -1) AS UNSIGNED)"));

            $next = str_pad((string) ((int) $last + 1), $pad, '0', STR_PAD_LEFT);

            return "{$prefix}-{$next}";
        });
    }

    /**
     * "<PREFIX>-<ddmmyy><001>": the Manual Challan date formula behind a prefix, e.g. SHP-311226003 —
     * the counter restarts every day (date = the document's own date); deleted documents keep their number.
     */
    public function dailyDmy(string $modelClass, string $column, string $prefix, $date, int $pad = 3): string
    {
        $prefix .= '-' . \Illuminate\Support\Carbon::parse($date ?? now())->format('dmy');

        return DB::transaction(function () use ($modelClass, $column, $prefix, $pad) {
            $last = $modelClass::withTrashed()
                ->where($column, 'like', "{$prefix}%")
                ->whereRaw("LENGTH(`{$column}`) = ?", [strlen($prefix) + $pad])
                ->lockForUpdate()
                ->max(DB::raw('CAST(SUBSTRING(`' . $column . '`, ' . (strlen($prefix) + 1) . ') AS UNSIGNED)'));

            return $prefix . str_pad((string) ((int) $last + 1), $pad, '0', STR_PAD_LEFT);
        });
    }

    /** "<PREFIX><YYMMDD>-<001>": the counter restarts every day (date = the document's own date), e.g. CL261017-001. */
    public function daily(string $modelClass, string $column, string $prefix, $date, int $pad = 3): string
    {
        $prefix .= \Illuminate\Support\Carbon::parse($date ?? now())->format('ymd') . '-';

        return DB::transaction(function () use ($modelClass, $column, $prefix, $pad) {
            $last = $modelClass::withTrashed()
                ->where($column, 'like', "{$prefix}%")
                ->lockForUpdate()
                ->max(DB::raw("CAST(SUBSTRING_INDEX(`{$column}`, '-', -1) AS UNSIGNED)"));

            return $prefix . str_pad((string) ((int) $last + 1), $pad, '0', STR_PAD_LEFT);
        });
    }
}
