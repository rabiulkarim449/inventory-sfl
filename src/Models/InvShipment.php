<?php

namespace ME\SflInventory\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use App\Traits\HasAudit;

class InvShipment extends Model
{
    use HasAudit;
    use HasFactory;
    use SoftDeletes;

    protected $table = 'inv_shipments';

    protected $fillable = [
        'shipment_no', 'shipment_date', 'buyer_id', 'invoice_no', 'packing_list_no', 'gate_pass_id',
        'store_id', 'status', 'remarks', 'created_by',
    ];

    protected $casts = [
        'shipment_date' => 'date',
    ];

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(InvBuyer::class, 'buyer_id');
    }

    /**
     * @deprecated legacy direction, kept for records created before the
     * shipment-first flow. New records use gatePasses() below instead.
     */
    public function gatePass(): BelongsTo
    {
        return $this->belongsTo(InvGatePass::class, 'gate_pass_id');
    }

    /**
     * Gate pass(es) issued against this shipment to let the goods actually
     * leave the gate — the shipment is the record of what/how much/for
     * whom, the gate pass is the security exit document.
     */
    public function gatePasses(): HasMany
    {
        return $this->hasMany(InvGatePass::class, 'shipment_id');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(InvStore::class, 'store_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvShipmentItem::class, 'shipment_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Next Invoice / Packing List No of a shipment entered without a Commercial Invoice — the Manual Challan
     * formula with a prefix: IN / PL + ddmmyy + 3-digit serial (IN311226001). One series per prefix,
     * restarts each day; deleted shipments keep their number. Call inside a transaction.
     */
    public static function nextPaperNo(string $column, string $prefix, \DateTimeInterface $date): string
    {
        $prefix .= $date->format('dmy');
        $last = static::withTrashed()->where($column, 'like', $prefix . '%')->whereRaw('LENGTH(' . $column . ') = ?', [strlen($prefix) + 3])
            ->lockForUpdate()->max(DB::raw('CAST(SUBSTRING(' . $column . ', ' . (strlen($prefix) + 1) . ') AS UNSIGNED)'));

        return $prefix . str_pad((string) (((int) $last) + 1), 3, '0', STR_PAD_LEFT);
    }
}
