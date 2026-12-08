<?php

namespace ME\SflInventory\Models;

use App\Traits\HasAudit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A size-wise column of the Shipment & Sizeset manual challan (Manual Challan > Size).
 * Challans keep the size by its name, so a size a challan already uses keeps its name
 * and cannot be deleted; switch it off (Inactive) to hide it from new challans.
 */
class ManualChallanSize extends Model
{
    use HasAudit;

    protected $table = 'inv_manual_challan_sizes';

    protected $fillable = ['name', 'sort_order', 'is_active', 'created_by'];

    protected $casts = ['is_active' => 'boolean', 'sort_order' => 'integer'];

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /** Ticked on any challan, deleted ones included (their print must still work). */
    public function isUsed(): bool
    {
        return ManualChallan::withTrashed()->whereJsonContains('optional_columns', $this->getOriginal('name') ?? $this->name)->exists();
    }
}
