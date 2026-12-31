<?php

namespace ME\SflInventory\Observers;

use ME\SflInventory\Models\InvShipment;
use ME\SflInventory\Services\DocumentNumberService;

class InvShipmentObserver
{
    public function __construct(private readonly DocumentNumberService $documentNumbers)
    {
    }

    public function creating(InvShipment $shipment): void
    {
        if (empty($shipment->shipment_no)) {
            // SHP-<ddmmyy><daily serial> of the shipment date, e.g. SHP-311226003 (older SHP-000001 … stay as they are).
            $shipment->shipment_no = $this->documentNumbers->dailyDmy(
                InvShipment::class,
                'shipment_no',
                config('sfl-inventory.document_prefixes.shipment', 'SHP'),
                $shipment->shipment_date
            );
        }
    }
}
