<?php

return [
    [
        'label'=>'Project Team','icon'=>'users',
        'items'=>[
            ['label'=>'Project Users','route'=>'admin.team.index','parameters'=>['kind'=>'users'],'active'=>'admin.team.*','inventory_kind'=>'users','ability'=>'manage-project-team','icon'=>'users'],
            ['label'=>'Roles & Permissions','route'=>'admin.team.index','parameters'=>['kind'=>'roles'],'active'=>'admin.team.*','inventory_kind'=>'roles','ability'=>'manage-project-team','icon'=>'shield'],
        ],
    ],
    [
        'label' => 'Executive',
        'icon' => 'chart',
        'items' => [
            ['label' => 'My Project', 'icon' => 'building', 'route' => 'admin.projects.index', 'active' => 'admin.projects.*', 'ability' => 'view-admin-projects'],
            ['label' => 'Project Overview', 'icon' => 'chart', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'ability' => 'access-admin'],
        ],
    ],
    [
        'label' => 'Property Inventory',
        'icon' => 'building',
        'items' => [
            ['label' => 'Buildings', 'route' => 'admin.inventory.index', 'parameters' => ['kind' => 'buildings'], 'active' => 'admin.inventory.*', 'inventory_kind' => 'buildings', 'ability' => 'view-admin-inventory', 'icon' => 'building'],
            ['label' => 'Properties', 'route' => 'admin.inventory.index', 'parameters' => ['kind' => 'properties'], 'active' => 'admin.inventory.*', 'inventory_kind' => 'properties', 'ability' => 'view-admin-inventory', 'icon' => 'building'],
            ['label' => 'Land Share Registry', 'route' => 'admin.ownership.index', 'parameters' => ['kind' => 'shares'], 'active' => 'admin.ownership.*', 'inventory_kind' => 'shares', 'ability' => 'view-ownership', 'icon' => 'building'],
            ['label' => 'Unit Allotments', 'route' => 'admin.ownership.index', 'parameters' => ['kind' => 'allotments'], 'active' => 'admin.ownership.*', 'inventory_kind' => 'allotments', 'ability' => 'view-ownership', 'icon' => 'building'],
            ['label' => 'Property Availability', 'route' => 'admin.inventory.index', 'parameters' => ['kind' => 'availability'], 'active' => 'admin.inventory.*', 'inventory_kind' => 'availability', 'ability' => 'view-admin-inventory', 'icon' => 'building'],
            ['label' => 'Property Status History', 'route' => 'admin.inventory.index', 'parameters' => ['kind' => 'history'], 'active' => 'admin.inventory.*', 'inventory_kind' => 'history', 'ability' => 'view-admin-inventory', 'icon' => 'building'],
        ],
    ],
    [
        'label' => 'Members & Access',
        'icon' => 'users',
        'items' => [
            ['label' => 'Members', 'route' => 'admin.members.index', 'active' => 'admin.members.*', 'ability' => 'view-members', 'icon' => 'users'],
            ['label' => 'User Accounts', 'route'=>'admin.access.users', 'active'=>'admin.access.users*', 'ability'=>'manage-access', 'icon'=>'users'],
            ['label' => 'Roles & Permissions', 'route'=>'admin.access.roles', 'active'=>'admin.access.roles*', 'ability'=>'manage-access', 'icon'=>'users'],
            ['label' => 'Project Access', 'route'=>'admin.access.projects', 'active'=>'admin.access.projects*', 'ability'=>'manage-access', 'icon'=>'building'],
            ['label' => 'Activity Logs', 'route'=>'admin.access.activity', 'active'=>'admin.access.activity*', 'ability'=>'manage-access', 'icon'=>'calendar'],
        ],
    ],
    [
        'label' => 'Bookings & Sales',
        'icon' => 'calendar',
        'items' => [
            ['label' => 'Property Inquiries', 'icon' => 'users', 'route' => 'admin.property-inquiries.index', 'active' => 'admin.property-inquiries.*', 'ability' => 'view-contact-messages'],
            ['label' => 'Bookings', 'route' => 'admin.bookings.index', 'active' => 'admin.bookings.index', 'ability' => 'view-bookings', 'icon' => 'calendar'],
            ['label' => 'Booking Cancellations', 'route' => 'admin.bookings.cancellations', 'active' => 'admin.bookings.cancellations', 'ability' => 'view-bookings', 'icon' => 'calendar'],
            ['label' => 'Sale Agreements', 'route' => 'admin.agreements.index', 'active' => 'admin.agreements.*', 'ability' => 'view-agreements', 'icon' => 'calendar'],
        ],
    ],
    [
        'label' => 'Finance',
        'icon' => 'wallet',
        'items' => [
            ['label' => 'Installment Schedules', 'route' => 'admin.installments.index', 'active' => 'admin.installments.*', 'ability' => 'view-installments', 'icon' => 'calendar'],
            ['label' => 'Payments', 'route' => 'admin.payments.index', 'active' => 'admin.payments.index', 'ability' => 'view-payments', 'icon' => 'wallet'],
            ['label' => 'Payment Reversals', 'route' => 'admin.payments.reversals', 'active' => 'admin.payments.reversals', 'ability' => 'view-payments', 'icon' => 'wallet'],
            ['label' => 'Money Receipts', 'route' => 'admin.payments.receipts', 'active' => 'admin.payments.receipts', 'ability' => 'view-payments', 'icon' => 'wallet'],
            ['label' => 'Expense Vouchers'],
            ['label' => 'Member Ledger', 'route' => 'admin.ledger.index', 'active' => 'admin.ledger.*', 'ability' => 'view-ledger', 'icon' => 'wallet'],
        ],
    ],
    [
        'label' => 'Materials & Requisitions',
        'icon' => 'box',
        'items' => [
            ['label' => 'Material Catalog', 'route' => 'admin.materials.index', 'parameters' => ['kind' => 'catalog'], 'active' => 'admin.materials.*', 'inventory_kind' => 'catalog', 'ability' => 'view-materials'],
            ['label' => 'Project Stock', 'route' => 'admin.materials.index', 'parameters' => ['kind' => 'stock'], 'active' => 'admin.materials.*', 'inventory_kind' => 'stock', 'ability' => 'view-materials'],
            ['label' => 'Material Requisitions', 'route' => 'admin.materials.index', 'parameters' => ['kind' => 'requisitions'], 'active' => 'admin.materials.*', 'inventory_kind' => 'requisitions', 'ability' => 'view-materials'],
            ['label' => 'Requisition Approvals', 'route' => 'admin.materials.index', 'parameters' => ['kind' => 'approvals'], 'active' => 'admin.materials.*', 'inventory_kind' => 'approvals', 'ability' => 'approve-materials'],
            ['label' => 'Stock Receipts & Issues', 'route' => 'admin.materials.index', 'parameters' => ['kind' => 'transactions'], 'active' => 'admin.materials.*', 'inventory_kind' => 'transactions', 'ability' => 'view-materials'],
            ['label' => 'Stock Movement History', 'route' => 'admin.materials.index', 'parameters' => ['kind' => 'movements'], 'active' => 'admin.materials.*', 'inventory_kind' => 'movements', 'ability' => 'view-materials'],
        ],
    ],
    [
        'label' => 'Construction',
        'icon' => 'building',
        'items' => [
            ['label' => 'Construction Milestones', 'route' => 'admin.construction.index', 'parameters' => ['kind'=>'milestones'], 'active'=>'admin.construction.*', 'inventory_kind'=>'milestones', 'ability'=>'view-construction'],
            ['label' => 'Site Updates', 'route' => 'admin.construction.index', 'parameters' => ['kind'=>'updates'], 'active'=>'admin.construction.*', 'inventory_kind'=>'updates', 'ability'=>'view-construction'],
        ],
    ],
    [
        'label' => 'Reports & Exports',
        'icon' => 'chart',
        'items' => [
            ['label' => 'Project Reports'],
            ['label' => 'Collection Reports'],
            ['label' => 'Outstanding & Overdue'],
            ['label' => 'Ledger & Receipt Reports'],
            ['label' => 'Saved Report Filters'],
            ['label' => 'PDF & Excel Exports'],
        ],
    ],
];
