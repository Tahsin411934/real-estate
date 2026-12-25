<?php

return [
    [
        'key'=>'shares-units','label'=>'SHARES & UNITS','icon'=>'building',
        'items'=>[
            ['label'=>'Members Directory','route'=>'admin.members.index','active'=>'admin.members.*','ability'=>'view-members','icon'=>'users'],
            ['label'=>'Building & Unit','route'=>'admin.workspace.section','parameters'=>['section'=>'buildings'],'active'=>'admin.workspace.section','section_key'=>'buildings','ability'=>'view-admin-inventory','icon'=>'building'],
            ['label'=>'Share Registry','route'=>'admin.ownership.index','parameters'=>['kind'=>'shares'],'active'=>'admin.ownership.*','inventory_kind'=>'shares','ability'=>'view-ownership','icon'=>'building'],
            ['label'=>'Point & Ranking','planned'=>true,'ability'=>'view-members','icon'=>'chart','description'=>'Member ranking based on installment payment behaviour.'],
            ['label'=>'Share Transfer','planned'=>true,'ability'=>'view-ownership','icon'=>'users','description'=>'Transfer ownership to a buyer with traceable ownership and transaction history.'],
        ],
    ],
    [
        'key'=>'finance','label'=>'FINANCE','icon'=>'wallet',
        'items'=>[
            ['label'=>'Create New Installment','route'=>'admin.installments.index','active'=>'admin.installments.*','ability'=>'view-installments','icon'=>'calendar','description'=>'Select an agreement to create or maintain its installment schedule.'],
            ['label'=>'Make Payments','planned'=>true,'ability'=>'view-project-finance','icon'=>'wallet','description'=>'Expense vouchers with Save, Save & Print and independent maker/checker approval.'],
            ['label'=>'Receive Installment / Income','planned'=>true,'ability'=>'view-project-finance','icon'=>'wallet','description'=>'Member installments and other income heads, with printable vouchers and maker/checker approval.'],
            ['label'=>'Adjusting Entries / Internal A/C Transfer','planned'=>true,'ability'=>'view-project-finance','icon'=>'wallet','description'=>'Debit head, credit head, amount and adjustment reason; printable vouchers and maker/checker approval.'],
        ],
    ],
    [
        'key'=>'inventory','label'=>'INVENTORY MANAGEMENT','icon'=>'box',
        'items'=>[
            ['label'=>'Inventory Dashboard','route'=>'admin.workspace.section','parameters'=>['section'=>'inventory'],'active'=>'admin.workspace.section','section_key'=>'inventory','ability'=>'view-materials','icon'=>'chart'],
            ['label'=>'Manage Project Inventory / Procurement','route'=>'admin.materials.index','parameters'=>['kind'=>'stock'],'active'=>'admin.materials.*','inventory_kind'=>'stock','ability'=>'view-materials','icon'=>'box','description'=>'Project stock balances. Receipt and issue tools are available from Inventory Dashboard; supplier procurement billing is planned.'],
        ],
    ],
    [
        'key'=>'requisitions','label'=>'REQUISITION MANAGEMENT','icon'=>'box',
        'items'=>[
            ['label'=>'Requisition Dashboard','route'=>'admin.workspace.section','parameters'=>['section'=>'requisitions'],'active'=>'admin.workspace.section','section_key'=>'requisitions','ability'=>'view-materials','icon'=>'chart'],
            ['label'=>'Create Requisition','route'=>'admin.materials.index','parameters'=>['kind'=>'requisitions','create'=>1],'active'=>'admin.materials.*','inventory_kind'=>'requisitions','ability'=>'request-materials','icon'=>'box'],
            ['label'=>'Requisition List & Approval','route'=>'admin.materials.index','parameters'=>['kind'=>'approvals'],'active'=>'admin.materials.*','inventory_kind'=>'approvals','ability'=>'approve-materials','icon'=>'shield'],
        ],
    ],
    [
        'key'=>'directory','label'=>'DIRECTORY','icon'=>'users',
        'items'=>[
            ['label'=>'Head of Expenditure / Debit','planned'=>true,'ability'=>'view-project-finance','icon'=>'wallet','description'=>'Default expenditure heads and additional project-specific debit heads.'],
            ['label'=>'Head of Income / Credit','planned'=>true,'ability'=>'view-project-finance','icon'=>'wallet','description'=>'Default income heads and additional project-specific credit heads.'],
            ['label'=>'Milestones','planned'=>true,'ability'=>'view-installments','icon'=>'calendar','description'=>'Milestones used when publishing installments.'],
            ['label'=>'Supplier / Vendor Directory','planned'=>true,'ability'=>'view-materials','icon'=>'users','description'=>'Project suppliers, vendors and payment counterparties.'],
            ['label'=>'Transaction Mode','planned'=>true,'ability'=>'view-project-finance','icon'=>'wallet','description'=>'Bank name, branch and account number; cash custodians and mobile banking accounts.'],
        ],
    ],
    [
        'key'=>'reports','label'=>'REPORTS','icon'=>'chart',
        'items'=>[
            ['label'=>'GL Transaction List','planned'=>true,'ability'=>'view-project-finance','icon'=>'chart','description'=>'General ledger report. The client will provide the final format.'],
            ['label'=>'Statement of Affairs','planned'=>true,'ability'=>'view-project-finance','icon'=>'chart','description'=>'Financial position as of a date, or through a selected milestone.'],
            ['label'=>'Stock Register','planned'=>true,'ability'=>'view-materials','icon'=>'box','description'=>'Date-range stock receipts and site issues, filtered by supplier or item.'],
            ['label'=>'Sundry Creditors','planned'=>true,'ability'=>'view-project-finance','icon'=>'wallet','description'=>'Supplier-wise bills, payments and outstanding balances.'],
            ['label'=>'Share-wise Share / Flat Cost','planned'=>true,'ability'=>'view-ownership','icon'=>'building','description'=>'Fixed land share cost plus variable costs allocated by flat size; total, paid and due.'],
        ],
    ],
    [
        'key'=>'governance','label'=>'OPERATIONS & GOVERNANCE','icon'=>'shield',
        'items'=>[
            ['label'=>'Construction Update / Milestone','route'=>'admin.workspace.section','parameters'=>['section'=>'construction'],'active'=>'admin.workspace.section','section_key'=>'construction','ability'=>'view-construction','icon'=>'building'],
            ['label'=>'Documents Vault','planned'=>true,'ability'=>'view-admin-projects','icon'=>'folder','description'=>'Project document folders with permission-controlled access.'],
            ['label'=>'Roles & Permission','route'=>'admin.team.index','parameters'=>['kind'=>'roles'],'active'=>'admin.team.*','ability'=>'manage-project-team','icon'=>'shield'],
            ['label'=>'Audit Log / Activity Log','planned'=>true,'ability'=>'manage-project-team','icon'=>'calendar','description'=>'Project-scoped actions and audit history.'],
        ],
    ],
];