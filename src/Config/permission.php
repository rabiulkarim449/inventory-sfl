<?php

// Merged into config('permission')['modules']['INVENTORY MANAGEMENT'] at runtime
// by SflInventoryServiceProvider::mergeInventoryPermissions(). Feeds the host's
// existing Roles Setup checkbox UI — permission strings used elsewhere are always
// "<module_key>.<action_key>", e.g. 'inv_item.list', 'inv_grn.add'.

$crud = ['list' => 'List', 'add' => 'Create', 'edit' => 'Edit', 'view' => 'View', 'delete' => 'Delete', 'all' => 'All'];

return [
    'INVENTORY MANAGEMENT' => [
        'inv_dashboard' => [
            'label' => 'Inventory Dashboard',
            'permissions' => ['view' => 'View', 'all' => 'All'],
        ],
        'inv_guideline' => [
            'label' => 'User Guideline',
            'permissions' => ['view' => 'View', 'all' => 'All'],
        ],
        'inv_signature' => [
            'label' => 'My Signature',
            'permissions' => ['edit' => 'Edit', 'all' => 'All'],
        ],
        'inv_store' => [
            'label' => 'Stores',
            'permissions' => $crud + ['force_delete' => 'Force Delete'],
        ],
        'inv_item_category' => [
            'label' => 'Item Categories',
            'permissions' => $crud + ['force_delete' => 'Force Delete'],
        ],
        'inv_unit' => [
            'label' => 'Units',
            'permissions' => $crud + ['force_delete' => 'Force Delete'],
        ],
        'inv_requisition_purpose' => [
            'label' => 'Requisition For (Master)',
            'permissions' => $crud + ['force_delete' => 'Force Delete'],
        ],
        'inv_brand' => [
            'label' => 'Brands',
            'permissions' => $crud + ['force_delete' => 'Force Delete'],
        ],
        'inv_color' => [
            'label' => 'Colors',
            'permissions' => $crud + ['force_delete' => 'Force Delete'],
        ],
        'inv_size' => [
            'label' => 'Sizes',
            'permissions' => $crud + ['force_delete' => 'Force Delete'],
        ],
        'inv_operator' => [
            'label' => 'Operators / Store Incharge',
            'permissions' => $crud + ['force_delete' => 'Force Delete'],
        ],
        'inv_item' => [
            'label' => 'Item Master',
            'permissions' => $crud + ['import' => 'Import', 'export' => 'Export', 'merge' => 'Merge Duplicates', 'change_store' => 'Change Store', 'force_delete' => 'Force Delete'],
        ],
        'inv_supplier' => [
            'label' => 'Suppliers',
            'permissions' => $crud + ['force_delete' => 'Force Delete'],
        ],
        'inv_buyer' => [
            'label' => 'Buyers',
            'permissions' => $crud + ['force_delete' => 'Force Delete'],
        ],
        'inv_department' => [
            'label' => 'Departments',
            'permissions' => $crud + ['force_delete' => 'Force Delete'],
        ],
        'inv_machine' => [
            'label' => 'Machines',
            'permissions' => $crud + ['force_delete' => 'Force Delete'],
        ],
        'inv_purchase_requisition' => [
            'label' => 'Purchase Requisition',
            'permissions' => $crud + ['approve' => 'Approve', 'reject' => 'Reject', 'print' => 'Print', 'force_delete' => 'Force Delete'],
        ],
        'inv_purchase_order' => [
            'label' => 'Store Order',
            'permissions' => $crud + ['approve' => 'Approve', 'print' => 'Print', 'export' => 'Export', 'force_delete' => 'Force Delete'],
        ],
        'inv_grn' => [
            'label' => 'Goods Receive Note (GRN)',
            'permissions' => $crud + ['approve' => 'Approve', 'reject' => 'Reject', 'inspect' => 'Inspection (QC result)', 'print' => 'Print', 'export' => 'Export', 'force_delete' => 'Force Delete'],
        ],
        'inv_stock_overview' => [
            'label' => 'Main Store Inventory',
            'permissions' => ['view' => 'View', 'export' => 'Export', 'all' => 'All'],
        ],
        'inv_requisition' => [
            'label' => 'Store Requisition',
            'permissions' => $crud + ['approve' => 'Approve', 'reject' => 'Reject', 'print' => 'Print', 'export' => 'Export', 'delete_approved' => 'Delete Approved (Not Issued)', 'force_delete' => 'Force Delete'],
        ],
        'inv_issue' => [
            'label' => 'Store Issue & Department Receive',
            'permissions' => $crud + ['authorize' => 'Authorize', 'approve' => 'Approve', 'receive' => 'Department Receive', 'return' => 'Return to Store', 'print' => 'Print', 'export' => 'Export'],
        ],
        'inv_sample_challan' => [
            'label' => 'Sample Delivery Challan',
            'permissions' => $crud + ['print' => 'Print'],
        ],
        // Manual Challan: one row per type (see ManualChallanTypes), then Closing Summary.
        ...array_combine(
            array_map([\ME\SflInventory\Support\ManualChallanTypes::class, 'permission'], array_keys(\ME\SflInventory\Support\ManualChallanTypes::all())),
            array_map(fn ($t) => ['label' => $t['menu'] . ' Challan', 'permissions' => $crud + ['approve' => 'Approve / Reject', 'print' => 'Print']], array_values(\ME\SflInventory\Support\ManualChallanTypes::all()))
        ),
        'inv_closing_summary' => [
            'label' => 'Manual Closing Summary',
            'permissions' => $crud + ['print' => 'Print'],
        ],
        'inv_mc_size' => [
            'label' => 'Manual Challan Size',
            'permissions' => ['list' => 'List', 'add' => 'Create', 'edit' => 'Edit', 'delete' => 'Delete', 'all' => 'All'],
        ],
        'inv_transfer' => [
            'label' => 'Internal Stock Transfer',
            'permissions' => $crud + ['approve' => 'Approve', 'receive' => 'Receive', 'print' => 'Print', 'export' => 'Export', 'force_delete' => 'Force Delete'],
        ],
        'inv_production' => [
            'label' => 'Production Consumption',
            'permissions' => $crud + ['export' => 'Export', 'force_delete' => 'Force Delete'],
        ],
        'inv_fg_receive' => [
            'label' => 'Finished Goods Receive',
            'permissions' => $crud + ['print' => 'Print', 'export' => 'Export'],
        ],
        'inv_fg_closing_summary' => [
            'label' => 'Finished Goods Closing Summary',
            'permissions' => ['list' => 'List', 'view' => 'View', 'edit' => 'Edit', 'print' => 'Print', 'all' => 'All'],
        ],
        'inv_gate_pass' => [
            'label' => 'Gate Pass',
            'permissions' => $crud + ['approve' => 'Approve', 'print' => 'Print', 'export' => 'Export'],
        ],
        'inv_shipment' => [
            'label' => 'Shipment',
            'permissions' => $crud + ['print' => 'Print', 'export' => 'Export'],
        ],
        'inv_adjustment' => [
            'label' => 'Stock Adjustment',
            'permissions' => $crud + ['approve' => 'Approve', 'export' => 'Export', 'force_delete' => 'Force Delete'],
        ],
        'inv_negative_stock' => [
            'label' => 'Negative Stock Fix',
            'permissions' => ['view' => 'View', 'fix' => 'Fix', 'all' => 'All'],
        ],
        'inv_stock_ledger' => [
            'label' => 'Stock Ledger',
            'permissions' => ['view' => 'View', 'export' => 'Export', 'all' => 'All'],
        ],
        'inv_report' => [
            'label' => 'Inventory Reports',
            'permissions' => ['view' => 'View', 'export' => 'Export', 'all' => 'All'],
        ],
        'inv_broken_needle' => [
            'label' => 'Broken Needle',
            'permissions' => $crud + ['export' => 'Export', 'force_delete' => 'Force Delete'],
        ],
        'inv_barcode' => [
            'label' => 'Barcode System',
            'permissions' => ['use' => 'Use Barcode System', 'all' => 'All'],
        ],
    ],
];
