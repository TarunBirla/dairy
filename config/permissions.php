<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Granular Module -> Sub-Module Permission Catalog
    |--------------------------------------------------------------------------
    | Matches the exact 9 subscription modules and every sidebar sub-module.
    | Each sub-module supports 4 granular actions: view, create, edit, delete.
    */

    'modules' => [
        'procurement' => [
            'label' => 'Procurement & Farmers',
            'label_hi' => 'दूध संकलन व किसान',
            'submodules' => [
                'collections' => [
                    'label' => 'Collection (Milk Entry)',
                    'routes' => ['collections.*'],
                ],
                'farmers' => [
                    'label' => 'Farmers Master',
                    'routes' => ['farmers.index', 'farmers.create', 'farmers.next-code', 'farmers.store', 'farmers.sample-template', 'farmers.bulk-import', 'farmers.show', 'farmers.passbook.*', 'farmers.edit', 'farmers.update', 'farmers.destroy', 'farmers.advance.*', 'farmers.update-installment'],
                ],
                'mobile_dairy' => [
                    'label' => 'Smart Dairy Suite (8-in-1)',
                    'routes' => ['mobile-dairy.*', 'farmers.mobile-dairy'],
                ],
                'rates' => [
                    'label' => 'Rate Charts (Fat/SNF)',
                    'routes' => ['rates.*'],
                ],
                'settlements' => [
                    'label' => 'Farmer Settlements',
                    'routes' => ['settlements.*'],
                ],
                'advances' => [
                    'label' => 'Advance & Loans',
                    'routes' => ['advances.*'],
                ],
                'deductions' => [
                    'label' => 'Deductions',
                    'routes' => ['deductions.*'],
                ],
                'deduction_categories' => [
                    'label' => 'Deductions Category',
                    'routes' => ['deduction-categories.*'],
                ],
                'wallets' => [
                    'label' => 'Deduction Wallet',
                    'routes' => ['wallets.*'],
                ],
                'farmer_invoices' => [
                    'label' => 'Farmer Invoices',
                    'routes' => ['farmer-invoices.*'],
                ],
            ],
        ],

        'milk_sales' => [
            'label' => 'Milk Sales & Buyers',
            'label_hi' => 'थोक दूध बिक्री व खरीदार',
            'submodules' => [
                'milk_sales_entry' => [
                    'label' => 'Milk Sale',
                    'routes' => ['milk-sales.index', 'milk-sales.store', 'milk-sales.update', 'milk-sales.destroy', 'milk-sales.slip', 'milk-sales.buyer-rates', 'milk-sales.calculate-rate', 'milk-sales.invoices'],
                ],
                'buyers' => [
                    'label' => 'Buyer Master',
                    'routes' => ['buyers.index', 'buyers.store', 'buyers.update', 'buyers.toggle-status', 'buyers.destroy', 'buyers.bill'],
                ],
                'buyers_khata' => [
                    'label' => 'Buyer Khata',
                    'routes' => ['buyers.khata*', 'buyers.payments.*'],
                ],
                'buyer_invoices' => [
                    'label' => 'Customer Bill',
                    'routes' => ['buyer-invoices.*'],
                ],
                'milk_sales_rates' => [
                    'label' => 'Sale Rate Chart',
                    'routes' => ['milk-sales.rate-chart*'],
                ],
                'milk_sales_reports' => [
                    'label' => 'Sale Report',
                    'routes' => ['reports.milk-sales.*'],
                ],
            ],
        ],

        'fleet' => [
            'label' => 'Driver / Vehicles',
            'label_hi' => 'ड्राइवर व वाहन',
            'submodules' => [
                'drivers' => [
                    'label' => 'Add / Manage Drivers',
                    'routes' => ['drivers.*'],
                ],
                'vehicles' => [
                    'label' => 'Add / Manage Vehicles',
                    'routes' => ['vehicles.index', 'vehicles.store', 'vehicles.update', 'vehicles.destroy'],
                ],
                'vehicle_advances' => [
                    'label' => 'Vehicle Advance',
                    'routes' => ['vehicles.advances.*'],
                ],
            ],
        ],

        'products' => [
            'label' => 'Products & Inventory',
            'label_hi' => 'उत्पाद व स्टॉक',
            'submodules' => [
                'products_list' => [
                    'label' => 'All Products & Add Product',
                    'routes' => ['products.index', 'products.create', 'products.store', 'products.edit', 'products.update', 'products.toggle-stock', 'products.quick-stock', 'products.destroy'],
                ],
                'product_categories' => [
                    'label' => 'Categories',
                    'routes' => ['products.categories.*'],
                ],
                'purchases' => [
                    'label' => 'Buy Product (Purchase)',
                    'routes' => ['purchases.*'],
                ],
                'product_sales' => [
                    'label' => 'Sales Product',
                    'routes' => ['product-sales.*'],
                ],
                'inventory' => [
                    'label' => 'Product Stock & Bottle Tracking',
                    'routes' => ['inventory.*'],
                ],
                'dealers' => [
                    'label' => 'Product Dealers & Payments',
                    'routes' => ['dealers.*', 'dealer-payments.*'],
                ],
            ],
        ],

        'expenses' => [
            'label' => 'Expenses & Finance',
            'label_hi' => 'खर्च व लाभ-हानि',
            'submodules' => [
                'expenses_list' => [
                    'label' => 'Expenses',
                    'routes' => ['expenses.index', 'expenses.store', 'expenses.categories.*'],
                ],
                'profit_loss' => [
                    'label' => 'Profit & Loss',
                    'routes' => ['expenses.profit-loss'],
                ],
            ],
        ],

        'pos_billing' => [
            'label' => 'POS Billing & Retail',
            'label_hi' => 'POS काउंटर बिलिंग',
            'submodules' => [
                'pos_terminal' => [
                    'label' => 'POS Counter Billing',
                    'routes' => ['pos.index', 'pos.hub', 'pos.terminal', 'pos.reports', 'pos.store', 'pos.orders.*', 'pos.receipt', 'pos.history'],
                ],
                'pos_cashbook' => [
                    'label' => 'Counter Cashbook',
                    'routes' => ['pos.cashbook*'],
                ],
                'customers' => [
                    'label' => 'Customers List & Subscriptions',
                    'routes' => ['customers.*', 'subscriptions.*'],
                ],
                'invoices' => [
                    'label' => 'Invoices',
                    'routes' => ['invoices.*'],
                ],
                'payments' => [
                    'label' => 'Payments Received',
                    'routes' => ['payments.*'],
                ],
            ],
        ],

        'delivery' => [
            'label' => 'Delivery & Dispatch',
            'label_hi' => 'डिलीवरी व डिस्पैच',
            'submodules' => [
                'vacations' => [
                    'label' => 'Customer Vacations (leave)',
                    'routes' => ['vacations.*'],
                ],
                'bookings' => [
                    'label' => 'Product Booking',
                    'routes' => ['bookings.*'],
                ],
                'load_unload' => [
                    'label' => 'Load / Unload',
                    'routes' => ['load-unload.*'],
                ],
                'dispatch' => [
                    'label' => 'Milk Dispatched',
                    'routes' => ['dispatch.*'],
                ],
                'delivery_board' => [
                    'label' => 'Delivery Entries',
                    'routes' => [
                        'delivery.board', 'delivery.generate-schedule', 'delivery.update-status',
                        'delivery.items.*', 'delivery.quick-deliver', 'delivery.deliver-customer',
                        'delivery.undo-deliver', 'delivery.bulk-deliver', 'delivery.receive-cash',
                        'delivery.skip-customer',
                    ],
                ],
                'delivery_boy_app' => [
                    'label' => 'Delivery Boy App',
                    'routes' => ['delivery.boy-app'],
                ],
                'delivery_routes' => [
                    'label' => 'Delivery Routes',
                    'routes' => ['delivery.routes*', 'delivery.boys.*'],
                ],
            ],
        ],

        'staff' => [
            'label' => 'Staff & HR Management',
            'label_hi' => 'स्टाफ व वेतन प्रबंधन',
            'submodules' => [
                'staff_members' => [
                    'label' => 'Staff Members & Permissions',
                    'routes' => ['staff.index', 'staff.store', 'staff.update', 'staff.destroy', 'staff.permissions.update', 'users.*'],
                ],
                'staff_attendance' => [
                    'label' => 'Staff Attendance',
                    'routes' => ['staff.attendance*'],
                ],
                'staff_advances' => [
                    'label' => 'Staff Advances',
                    'routes' => ['staff.advances*'],
                ],
                'staff_salaries' => [
                    'label' => 'Staff Salary List',
                    'routes' => ['staff.salaries*'],
                ],
            ],
        ],

        'reports' => [
            'label' => 'Reports & Settings',
            'label_hi' => 'रिपोर्ट्स व सेटिंग्स',
            'submodules' => [
                'reports_analytics' => [
                    'label' => 'Reports & Analytics',
                    'routes' => ['reports.*'],
                ],
                'settings' => [
                    'label' => 'Settings & Center Information',
                    'routes' => ['settings.*'],
                ],
            ],
        ],
    ],
];
