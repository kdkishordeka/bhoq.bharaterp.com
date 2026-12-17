<?php

class database_migrator extends Controller {

    private $database = NULL;
    private $userId = 1;
    private $errors = [];
    private $warnings = [];
    private $migrationTasks = [
            ['method' => 'appointments', 'label' => 'Appointments'],
            ['method' => 'audit_trail', 'label' => 'Audit Trail'],
            ['method' => 'auth_list', 'label' => 'Auth List'],
            ['method' => 'bank_details', 'label' => 'Bank Details'],
            ['method' => 'bank_reconciliation', 'label' => 'Bank Reconciliation'],
            ['method' => 'bank_statement', 'label' => 'Bank Statement'],
            ['method' => 'bank_feed_accounts', 'label' => 'Bank Feed Accounts'],
            ['method' => 'bank_feed_imports', 'label' => 'Bank Feed Imports'],
            ['method' => 'bank_feed_transactions', 'label' => 'Bank Feed Transactions'],
            ['method' => 'bank_feed_duplicates', 'label' => 'Bank Feed Duplicates'],
            ['method' => 'bank_feed_locks', 'label' => 'Bank Feed Locks'],
            ['method' => 'bank_feed_match_rules', 'label' => 'Bank Feed Match Rules'],
            ['method' => 'barcode_print', 'label' => 'Barcode Print'],
            ['method' => 'budget_master', 'label' => 'Budget Master'],
            ['method' => 'budget_allocation', 'label' => 'Budget Allocation'],
            ['method' => 'collection_ptp', 'label' => 'Collection PTP'],
            ['method' => 'company', 'label' => 'Company'],
            ['method' => 'company_settings', 'label' => 'Company Settings'],
            ['method' => 'company_stamp', 'label' => 'Company Stamp'],
            ['method' => 'contacts', 'label' => 'Contacts'],
            ['method' => 'cost_center_master', 'label' => 'Cost Center Master'],
            ['method' => 'counter_pos', 'label' => 'Counter POS'],
            ['method' => 'coupon_usage', 'label' => 'Coupon Usage'],
            ['method' => 'coupons', 'label' => 'Coupons'],
            ['method' => 'customers', 'label' => 'Customers'],
            ['method' => 'discount_plans', 'label' => 'Discount Plans'],
            ['method' => 'doctors', 'label' => 'Doctors'],
            ['method' => 'documents', 'label' => 'Documents'],
            ['method' => 'einvoice_setup', 'label' => 'E-Invoice Setup'],
            ['method' => 'e_invoice_credentials', 'label' => 'E-Invoice Credentials'],
            ['method' => 'ewaybill_einvoice', 'label' => 'E-Waybill E-Invoice'],
            ['method' => 'fixed_assets_register', 'label' => 'Fixed Assets Register'],
            ['method' => 'gift_cards', 'label' => 'Gift Cards'],
            ['method' => 'gift_card_transactions', 'label' => 'Gift Card Transactions'],
            ['method' => 'google_sheets_exports', 'label' => 'Google Sheets Exports'],
            ['method' => 'google_sheets_sync_logs', 'label' => 'Google Sheets Sync Logs'],
            ['method' => 'google_sheets_field_maps', 'label' => 'Google Sheets Field Maps'],
            ['method' => 'gmail_messages', 'label' => 'Gmail Messages'],
            ['method' => 'gmail_outbox', 'label' => 'Gmail Outbox'],
            ['method' => 'gmail_sync_logs', 'label' => 'Gmail Sync Logs'],
            ['method' => 'outlook_messages', 'label' => 'Outlook Messages'],
            ['method' => 'outlook_outbox', 'label' => 'Outlook Outbox'],
            ['method' => 'outlook_sync_logs', 'label' => 'Outlook Sync Logs'],
            ['method' => 'hotel_booking_rooms', 'label' => 'Hotel Booking Rooms'],
            ['method' => 'hotel_bookings', 'label' => 'Hotel Bookings'],
            ['method' => 'hotel_rooms', 'label' => 'Hotel Rooms'],
            ['method' => 'hotel_rate_plans', 'label' => 'Hotel Rate Plans'],
            ['method' => 'hotel_folio_payments', 'label' => 'Hotel Folio Payments'],
            ['method' => 'hotel_folio_charges', 'label' => 'Hotel Folio Charges'],
            ['method' => 'hotel_booking_adjustments', 'label' => 'Hotel Booking Adjustments'],
            ['method' => 'hr_branches', 'label' => 'HR Branches'],
            ['method' => 'hr_departments', 'label' => 'HR Departments'],
            ['method' => 'hr_designations', 'label' => 'HR Designations'],
            ['method' => 'hr_holidays', 'label' => 'HR Holidays'],
            ['method' => 'hr_employees', 'label' => 'HR Employees'],
            ['method' => 'hr_shifts', 'label' => 'HR Shifts'],
            ['method' => 'hr_attendance', 'label' => 'HR Attendance'],
            ['method' => 'hr_attendance_audit_logs', 'label' => 'HR Attendance Audit Logs'],
            ['method' => 'hr_attendance_regularization_requests', 'label' => 'HR Attendance Regularization Requests'],
            ['method' => 'hr_attendance_import_log', 'label' => 'HR Attendance Import Log'],
            ['method' => 'hr_attendance_import_staging', 'label' => 'HR Attendance Import Staging'],
            ['method' => 'hr_mobile_punches', 'label' => 'HR Mobile Punches'],
            ['method' => 'hr_biometric_devices', 'label' => 'HR Biometric Devices'],
            ['method' => 'hr_biometric_punches', 'label' => 'HR Biometric Punches'],
            ['method' => 'hr_leave_policies', 'label' => 'HR Leave Policies'],
            ['method' => 'hr_leave_requests', 'label' => 'HR Leave Requests'],
            ['method' => 'hr_salary_components', 'label' => 'HR Salary Components'],
            ['method' => 'hr_employee_components', 'label' => 'HR Employee Components'],
            ['method' => 'hr_employee_documents', 'label' => 'HR Employee Documents'],
            ['method' => 'hr_employee_assets', 'label' => 'HR Employee Assets'],
            ['method' => 'hr_salary_templates', 'label' => 'HR Salary Templates'],
            ['method' => 'hr_salary_template_components', 'label' => 'HR Salary Template Components'],
            ['method' => 'hr_employee_loans', 'label' => 'HR Employee Loans'],
            ['method' => 'hr_loan_recoveries', 'label' => 'HR Loan Recoveries'],
            ['method' => 'hr_payroll_adjustments', 'label' => 'HR Payroll Adjustments'],
            ['method' => 'hr_salary_holds', 'label' => 'HR Salary Holds'],
            ['method' => 'hr_bank_exports', 'label' => 'HR Bank Exports'],
            ['method' => 'hr_full_final_settlements', 'label' => 'HR Full & Final Settlements'],
            ['method' => 'hr_payroll_audit_logs', 'label' => 'HR Payroll Audit Logs'],
            ['method' => 'hr_payroll_runs', 'label' => 'HR Payroll Runs'],
            ['method' => 'hr_payslips', 'label' => 'HR Payslips'],
            ['method' => 'industry_config', 'label' => 'Industry Config'],
            ['method' => 'inv_voucher_item', 'label' => 'Inv Voucher Item'],
            ['method' => 'inv_voucher_item_order', 'label' => 'Inv Voucher Item Order'],
            ['method' => 'inv_voucher_master', 'label' => 'Inv Voucher Master'],
            ['method' => 'inv_voucher_master_order', 'label' => 'Inv Voucher Master Order'],
            ['method' => 'inv_voucher_types', 'label' => 'Inv Voucher Types'],
            ['method' => 'inventory_brands', 'label' => 'Inventory Brands'],
            ['method' => 'inventory_salt', 'label' => 'Inventory Salt'],
            ['method' => 'inventory_godown', 'label' => 'Inventory Godown'],
            ['method' => 'inventory_category', 'label' => 'Inventory Category'],
            ['method' => 'inventory_master', 'label' => 'Inventory Master'],
            ['method' => 'inventory_mnf_company', 'label' => 'Inventory MNF Company'],
            ['method' => 'inventory_stock_price', 'label' => 'Inventory Stock Price'],
            ['method' => 'inventory_types', 'label' => 'Inventory Types'],
            ['method' => 'inventory_units', 'label' => 'Inventory Units'],
            ['method' => 'invoice_config', 'label' => 'Invoice Config'],
            ['method' => 'invoice_settings', 'label' => 'Invoice Settings'],
            ['method' => 'invoices', 'label' => 'Invoices'],
            ['method' => 'integration_apps', 'label' => 'Integration Apps'],
            ['method' => 'integration_connections', 'label' => 'Integration Connections'],
            ['method' => 'integration_webhooks', 'label' => 'Integration Webhooks'],
            ['method' => 'integration_sync_logs', 'label' => 'Integration Sync Logs'],
            ['method' => 'integration_field_maps', 'label' => 'Integration Field Maps'],
            ['method' => 'integration_events', 'label' => 'Integration Events'],
            ['method' => 'integration_secrets', 'label' => 'Integration Secrets'],
            ['method' => 'languages', 'label' => 'Languages'],
            ['method' => 'ledger_group', 'label' => 'Ledger Group'],
            ['method' => 'ledger_master', 'label' => 'Ledger Master'],
            ['method' => 'loyalty_settings', 'label' => 'Loyalty Settings'],
            ['method' => 'loyalty_transactions', 'label' => 'Loyalty Transactions'],
            ['method' => 'modules', 'label' => 'Modules'],
            ['method' => 'payment_links', 'label' => 'Payment Links'],
            ['method' => 'payment_webhook_events', 'label' => 'Payment Webhook Events'],
            ['method' => 'payment_settlements', 'label' => 'Payment Settlements'],
            ['method' => 'place_list', 'label' => 'Place List'],
            ['method' => 'pdc_register', 'label' => 'PDC Register'],
            ['method' => 'pre_lead', 'label' => 'Pre Lead'],
            ['method' => 'production_bom_master', 'label' => 'Production BOM Master'],
            ['method' => 'production_bom_items', 'label' => 'Production BOM Items'],
            ['method' => 'production_order_master', 'label' => 'Production Order Master'],
            ['method' => 'production_order_items', 'label' => 'Production Order Items'],
            ['method' => 'production_consumption', 'label' => 'Production Consumption'],
            ['method' => 'production_output', 'label' => 'Production Output'],
            ['method' => 'production_costing', 'label' => 'Production Costing'],
            ['method' => 'prescriptions_eyes', 'label' => 'Prescriptions Eyes'],
            ['method' => 'recurring_templates', 'label' => 'Recurring Templates'],
            ['method' => 'product_image', 'label' => 'Product Image'],
            ['method' => 'report_config', 'label' => 'Report Config'],
            ['method' => 'soft_users', 'label' => 'Soft Users'],
            ['method' => 'statutory_master', 'label' => 'Statutory Master'],
            ['method' => 'system_settings', 'label' => 'System Settings'],
            ['method' => 'tally_settings', 'label' => 'Tally Settings'],
            ['method' => 'tally_ledger_map', 'label' => 'Tally Ledger Map'],
            ['method' => 'tally_export_logs', 'label' => 'Tally Export Logs'],
            ['method' => 'tables', 'label' => 'Tables'],
            ['method' => 'tax_slabs', 'label' => 'Tax Slabs'],
            ['method' => 'tickets_and_activity', 'label' => 'Tickets and Activity'],
            ['method' => 'translations', 'label' => 'Translations'],
            ['method' => 'type_list', 'label' => 'Type List'],
            ['method' => 'ui_lead_master', 'label' => 'UI Lead Master'],
            ['method' => 'user_settings', 'label' => 'User Settings'],
            ['method' => 'users', 'label' => 'Users'],
            ['method' => 'shopify_orders', 'label' => 'Shopify Orders'],
            ['method' => 'shopify_order_items', 'label' => 'Shopify Order Items'],
            ['method' => 'shopify_products', 'label' => 'Shopify Products'],
            ['method' => 'shopify_item_maps', 'label' => 'Shopify Item Maps'],
            ['method' => 'shopify_customer_maps', 'label' => 'Shopify Customer Maps'],
            ['method' => 'shopify_ledger_maps', 'label' => 'Shopify Ledger Maps'],
            ['method' => 'shopify_tax_maps', 'label' => 'Shopify Tax Maps'],
            ['method' => 'shopify_stock_sync', 'label' => 'Shopify Stock Sync'],
            ['method' => 'shopify_webhook_events', 'label' => 'Shopify Webhook Events'],
            ['method' => 'shopify_sync_logs', 'label' => 'Shopify Sync Logs'],
            ['method' => 'amazon_orders', 'label' => 'Amazon Orders'],
            ['method' => 'amazon_order_items', 'label' => 'Amazon Order Items'],
            ['method' => 'amazon_products', 'label' => 'Amazon Products'],
            ['method' => 'amazon_item_maps', 'label' => 'Amazon Item Maps'],
            ['method' => 'amazon_ledger_maps', 'label' => 'Amazon Ledger Maps'],
            ['method' => 'amazon_stock_sync', 'label' => 'Amazon Stock Sync'],
            ['method' => 'amazon_fulfillments', 'label' => 'Amazon Fulfillments'],
            ['method' => 'amazon_invoice_documents', 'label' => 'Amazon Invoice Documents'],
            ['method' => 'amazon_settlements', 'label' => 'Amazon Settlements'],
            ['method' => 'amazon_settlement_lines', 'label' => 'Amazon Settlement Lines'],
            ['method' => 'amazon_returns', 'label' => 'Amazon Returns'],
            ['method' => 'amazon_refunds', 'label' => 'Amazon Refunds'],
            ['method' => 'amazon_report_jobs', 'label' => 'Amazon Report Jobs'],
            ['method' => 'amazon_sync_logs', 'label' => 'Amazon Sync Logs'],
            ['method' => 'flipkart_orders', 'label' => 'Flipkart Orders'],
            ['method' => 'flipkart_order_items', 'label' => 'Flipkart Order Items'],
            ['method' => 'flipkart_products', 'label' => 'Flipkart Products'],
            ['method' => 'flipkart_item_maps', 'label' => 'Flipkart Item Maps'],
            ['method' => 'flipkart_returns', 'label' => 'Flipkart Returns'],
            ['method' => 'flipkart_settlements', 'label' => 'Flipkart Settlements'],
            ['method' => 'flipkart_webhook_events', 'label' => 'Flipkart Webhook Events'],
            ['method' => 'flipkart_sync_logs', 'label' => 'Flipkart Sync Logs'],
            ['method' => 'whatsapp_templates', 'label' => 'WhatsApp Templates'],
            ['method' => 'whatsapp_outbox', 'label' => 'WhatsApp Outbox'],
            ['method' => 'whatsapp_webhook_events', 'label' => 'WhatsApp Webhook Events'],
            ['method' => 'sms_templates', 'label' => 'SMS Templates'],
            ['method' => 'sms_outbox', 'label' => 'SMS Outbox'],
            ['method' => 'sms_delivery_logs', 'label' => 'SMS Delivery Logs'],
            ['method' => 'woocommerce_orders', 'label' => 'WooCommerce Orders'],
            ['method' => 'woocommerce_order_items', 'label' => 'WooCommerce Order Items'],
            ['method' => 'woocommerce_products', 'label' => 'WooCommerce Products'],
            ['method' => 'woocommerce_item_maps', 'label' => 'WooCommerce Item Maps'],
            ['method' => 'woocommerce_customer_maps', 'label' => 'WooCommerce Customer Maps'],
            ['method' => 'woocommerce_ledger_maps', 'label' => 'WooCommerce Ledger Maps'],
            ['method' => 'woocommerce_tax_maps', 'label' => 'WooCommerce Tax Maps'],
            ['method' => 'woocommerce_stock_sync', 'label' => 'WooCommerce Stock Sync'],
            ['method' => 'woocommerce_sync_logs', 'label' => 'WooCommerce Sync Logs'],
            ['method' => 'shiprocket_shipments', 'label' => 'Shiprocket Shipments'],
            ['method' => 'shiprocket_tracking_events', 'label' => 'Shiprocket Tracking Events'],
            ['method' => 'shiprocket_settlements', 'label' => 'Shiprocket Settlements'],
            ['method' => 'window_config', 'label' => 'Window Config'],
            ['method' => 'sync_company_settings_data', 'label' => 'Sync Company Settings'],
            ['method' => 'sync_industry_config_data', 'label' => 'Sync Industry Config'],
            ['method' => 'sync_invebtory_units_data', 'label' => 'Sync Inventory Units'],
            ['method' => 'sync_invoice_config_data', 'label' => 'Sync Invoice Config'],
            ['method' => 'sync_invoice_settings_data', 'label' => 'Sync Invoice Settings'],
            ['method' => 'sync_inv_voucher_types_data', 'label' => 'Sync Voucher Types'],
            ['method' => 'sync_inventory_brands_data', 'label' => 'Sync Inventory Brands'],
            ['method' => 'sync_inventory_category_data', 'label' => 'Sync Inventory Category'],
            ['method' => 'sync_inventory_godown_data', 'label' => 'Sync Inventory Godown'],
            ['method' => 'sync_ledger_group_data', 'label' => 'Sync Ledger Group'],
            ['method' => 'sync_ledger_master_data', 'label' => 'Sync Ledger Master'],
            ['method' => 'sync_modules_data', 'label' => 'Sync Modules'],
            ['method' => 'sync_place_list_data', 'label' => 'Sync Place List'],
            ['method' => 'sync_statutory_master_data', 'label' => 'Sync Statutory Master'],
            ['method' => 'sync_system_settings_data', 'label' => 'Sync System Settings'],
            ['method' => 'sync_user_settings_data', 'label' => 'Sync User Settings'],
            ['method' => 'sync_window_config_data', 'label' => 'Sync Window Config'],
            ['method' => 'create_replace_view_company', 'label' => 'View Company'],
            ['method' => 'create_replace_view_invoices', 'label' => 'View Invoices'],
            ['method' => 'create_replace_view_tickets', 'label' => 'View Tickets'],
            ['method' => 'create_replace_view_task', 'label' => 'View Task'],
            ['method' => 'create_replace_view_lead_task', 'label' => 'View Lead Task'],
            ['method' => 'create_replace_view_lead_activity', 'label' => 'View Lead Activity'],
            ['method' => 'create_replace_view_inventory_master', 'label' => 'View Inventory Master'],
            ['method' => 'create_replace_view_ledger_list', 'label' => 'View Ledger List'],
            ['method' => 'create_replace_view_voucher_item', 'label' => 'View Voucher Item'],
            ['method' => 'create_replace_view_ledger_account', 'label' => 'View Ledger Account'],
            ['method' => 'create_replace_view_ledger_group', 'label' => 'View Ledger Group'],
            ['method' => 'create_replace_view_uilead_master', 'label' => 'View UI Lead Master'],
            ['method' => 'create_replace_view_barcode_print', 'label' => 'View Barcode Print'],
            ['method' => 'create_replace_view_hotel_booking_rooms', 'label' => 'View Hotel Booking Rooms'],
            ['method' => 'create_replace_view_ac_voucher', 'label' => 'View AC Voucher'],
            ['method' => 'create_replace_view_appointments', 'label' => 'View Appointments'],
    ];

    public function index() {
        if (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        $this->database = filter_input_array(INPUT_POST);

        $this->run_migration_stream();
    }

    public function database_upgrade() {
        if (ob_get_level()) {
            ob_end_clean();
        }

        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            $this->send_sse_message([
                'SUCCESS' => -1,
                'MESSAGE' => 'UNAUTHORIZED',
                'PROGRESS' => 0
            ]);
            exit();
        }
        $this->database = $auth->getDatabase();

        $this->run_migration_stream();
    }

    private function run_migration_stream() {
        // Prevent script timeout
        set_time_limit(0);
        ini_set('memory_limit', '512M');

        // Capture all errors as exceptions
        set_error_handler(function ($errno, $errstr, $errfile, $errline) {
            if (!(error_reporting() & $errno)) {
                return false;
            }
            throw new ErrorException($errstr, 0, $errno, $errfile, $errline);
        });

        $totalTasks = count($this->migrationTasks);
        $tablesProcessed = 0;
        $errorCount = 0;

        // Capture fatal errors
        register_shutdown_function(function () use (&$totalTasks, &$tablesProcessed) {
            $error = error_get_last();
            if ($error !== NULL && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
                $this->send_sse_message([
                    'SUCCESS' => 0,
                    'MESSAGE' => 'FATAL ERROR: Migration stopped unexpectedly',
                    'ERROR' => $error['message'] . " in " . $error['file'] . " on line " . $error['line'],
                    'PROGRESS' => round(($tablesProcessed / $totalTasks) * 100),
                    'TOTAL' => $totalTasks,
                    'DONE' => true
                ]);
            }
        });

        $this->send_sse_message([
            'SUCCESS' => 1,
            'MESSAGE' => 'Starting migration...',
            'PROGRESS' => 0,
            'TOTAL' => $totalTasks
        ]);

        foreach ($this->migrationTasks as $index => $task) {
            $currentStep = $index + 1;
            try {
                $method = $task['method'];
                if (method_exists($this, $method)) {
                    // Send progress update before starting the task
                    $this->send_sse_message([
                        'SUCCESS' => 1,
                        'MESSAGE' => "Processing: " . $task['label'],
                        'PROGRESS' => round(($index / $totalTasks) * 100),
                        'TOTAL' => $totalTasks,
                        'ITEM_INDEX' => $currentStep
                    ]);

                    $this->$method();
                    $tablesProcessed++;

                    $progress = round(($currentStep / $totalTasks) * 100);
                    $this->send_sse_message([
                        'SUCCESS' => 1,
                        'MESSAGE' => "Completed: " . $task['label'],
                        'PROGRESS' => $progress,
                        'TOTAL' => $totalTasks,
                        'ITEM_INDEX' => $currentStep
                    ]);
                }
            } catch (\Throwable $e) {
                $errorCount++;
                $errorMessage = $e->getMessage();

                $this->send_sse_message([
                    'SUCCESS' => 0,
                    'MESSAGE' => "Failed: " . $task['label'],
                    'ERROR' => $errorMessage,
                    'PROGRESS' => round(($currentStep / $totalTasks) * 100),
                    'TOTAL' => $totalTasks,
                    'ITEM_INDEX' => $currentStep
                ]);
            }
        }

        $finalMessage = $errorCount > 0 ? "Migration completed with $errorCount error(s). Please check the logs." : 'Database migration completed successfully';

        $this->send_sse_message([
            'SUCCESS' => $errorCount > 0 ? 0 : 1,
            'MESSAGE' => $finalMessage,
            'PROGRESS' => 100,
            'TOTAL' => $totalTasks,
            'DONE' => true
        ]);
        exit();
    }

    private function send_sse_message($data) {
        echo "data: " . json_encode($data) . "\n\n";
        if (ob_get_level() > 0) {
            ob_flush();
        }
        flush();
    }

    private function appointments() {

        $table = tableName::APPOINTMENTS;
        $expectedColumns = TableColumns::appointmentsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);

        // Add indexes as per schema requirements
        $tableMigrator->addIndex($table, "idx_token_id", "TOKEN_ID");
        $tableMigrator->addIndex($table, "idx_doctor_id", "DOCTOR_ID");
        $tableMigrator->addIndex($table, "idx_customer_id", "CUSTOMER_ID");
        $tableMigrator->addIndex($table, "idx_appointment_date", "APPOINTMENT_DATE");
    }

    private function audit_trail() {

        $table = tableName::AUDIT_TRAIL;
        $expectedColumns = TableColumns::auditTrailColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function auth_list() {

        $table = tableName::AUTH_LIST;
        $expectedColumns = TableColumns::authListColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function bank_details() {

        $table = tableName::BANK_DETAILS;
        $expectedColumns = TableColumns::bankDetailsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function bank_reconciliation() {

        $table = tableName::BANK_RECONCILIATION;
        $expectedColumns = TableColumns::bankReconciliationColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function bank_statement() {

        $table = tableName::BANK_STATEMENT;
        $expectedColumns = TableColumns::bankStatementColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function bank_feed_accounts() {

        $table = tableName::BANK_FEED_ACCOUNTS;
        $expectedColumns = TableColumns::bankFeedAccountsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_bank_feed_accounts_account", "ACCOUNT_NUMBER");
        $tableMigrator->addIndex($table, "idx_bank_feed_accounts_ledger", "LEDGER_ID");
    }

    private function bank_feed_imports() {

        $table = tableName::BANK_FEED_IMPORTS;
        $expectedColumns = TableColumns::bankFeedImportsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_bank_feed_imports_account", "ACCOUNT_ID");
        $tableMigrator->addIndex($table, "idx_bank_feed_imports_status", "IMPORT_STATUS");
    }

    private function bank_feed_transactions() {

        $table = tableName::BANK_FEED_TRANSACTIONS;
        $expectedColumns = TableColumns::bankFeedTransactionsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_bank_feed_txn_account", "ACCOUNT_ID");
        $tableMigrator->addIndex($table, "idx_bank_feed_txn_import", "IMPORT_ID");
        $tableMigrator->addIndex($table, "idx_bank_feed_txn_hash", "DUPLICATE_HASH");
        $tableMigrator->addIndex($table, "idx_bank_feed_txn_status", "MATCH_STATUS");
        $tableMigrator->addIndex($table, "idx_bank_feed_txn_date", "TXN_DATE");
    }

    private function bank_feed_duplicates() {

        $table = tableName::BANK_FEED_DUPLICATES;
        $expectedColumns = TableColumns::bankFeedDuplicatesColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_bank_feed_dup_import", "IMPORT_ID");
        $tableMigrator->addIndex($table, "idx_bank_feed_dup_account", "ACCOUNT_ID");
        $tableMigrator->addIndex($table, "idx_bank_feed_dup_hash", "DUPLICATE_HASH");
    }

    private function bank_feed_locks() {

        $table = tableName::BANK_FEED_LOCKS;
        $expectedColumns = TableColumns::bankFeedLocksColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_bank_feed_locks_account", "ACCOUNT_ID");
        $tableMigrator->addIndex($table, "idx_bank_feed_locks_start", "START_DATE");
        $tableMigrator->addIndex($table, "idx_bank_feed_locks_end", "END_DATE");
        $tableMigrator->addIndex($table, "idx_bank_feed_locks_status", "LOCK_STATUS");
    }

    private function bank_feed_match_rules() {

        $table = tableName::BANK_FEED_MATCH_RULES;
        $expectedColumns = TableColumns::bankFeedMatchRulesColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_bank_feed_rules_text", "MATCH_TEXT");
        $tableMigrator->addIndex($table, "idx_bank_feed_rules_ledger", "LEDGER_ID");
    }

    private function barcode_print() {

        $table = tableName::BARCODE_PRINT;
        $expectedColumns = TableColumns::barcodePrintColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function budget_master() {

        $table = tableName::BUDGET_MASTER;
        $expectedColumns = TableColumns::budgetMasterColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function budget_allocation() {

        $table = tableName::BUDGET_ALLOCATION;
        $expectedColumns = TableColumns::budgetAllocationColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function collection_ptp() {

        $table = tableName::COLLECTION_PTP;
        $expectedColumns = TableColumns::collectionPtpColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function company() {

        $table = tableName::COMPANY;
        $expectedColumns = TableColumns::companyColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function company_settings() {

        $table = tableName::COMPANY_SETTINGS;
        $expectedColumns = TableColumns::companySettingsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function company_stamp() {

        $table = tableName::COMPANY_STAMP;
        $expectedColumns = TableColumns::companyStampColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function contacts() {

        $table = tableName::CONTACTS;
        $expectedColumns = TableColumns::contactsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function cost_center_master() {

        $table = tableName::COST_CENTER_MASTER;
        $expectedColumns = TableColumns::costCenterMasterColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function counter_pos() {

        $table = tableName::COUNTER_POS;
        $expectedColumns = TableColumns::counterPosColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function coupon_usage() {

        $table = tableName::COUPON_USAGE;
        $expectedColumns = TableColumns::couponUsageColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function coupons() {

        $table = tableName::COUPONS;
        $expectedColumns = TableColumns::couponsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function discount_plans() {

        $table = tableName::DISCOUNT_PLANS;
        $expectedColumns = TableColumns::discountPlansColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function gift_cards() {

        $table = tableName::GIFT_CARDS;
        $expectedColumns = TableColumns::giftCardsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function gift_card_transactions() {

        $table = tableName::GIFT_CARD_TRANSACTIONS;
        $expectedColumns = TableColumns::giftCardTransactionsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function customers() {

        $table = tableName::CUSTOMERS;
        $expectedColumns = TableColumns::customersColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function doctors() {

        $table = tableName::DOCTORS;
        $expectedColumns = TableColumns::doctorsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function documents() {

        $table = tableName::DOCUMENTS;
        $expectedColumns = TableColumns::documentsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->modifyColumn($table, 'PROCESSING_STATUS', $expectedColumns['PROCESSING_STATUS']);
    }

    private function einvoice_setup() {

        $table = tableName::EINVOICE_SETUP;
        $expectedColumns = TableColumns::einvoiceSetupColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function e_invoice_credentials() {

        $table = tableName::E_INVOICE_CREDENTIALS;
        $expectedColumns = TableColumns::eInvoiceCredentialsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function ewaybill_einvoice() {

        $table = tableName::EWAYBILL_EINVOICE;
        $expectedColumns = TableColumns::ewaybillEinvoiceColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function fixed_assets_register() {

        $table = tableName::FIXED_ASSETS_REGISTER;
        $expectedColumns = TableColumns::fixedAssetsRegisterColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function hotel_booking_rooms() {

        $table = tableName::HOTEL_BOOKING_ROOMS;
        $expectedColumns = TableColumns::hotelBookingRoomsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function hotel_bookings() {

        $table = tableName::HOTEL_BOOKINGS;
        $expectedColumns = TableColumns::hotelBookingsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function hotel_rooms() {

        $table = tableName::HOTEL_ROOMS;
        $expectedColumns = TableColumns::hotelRoomsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function hotel_rate_plans() {

        $table = tableName::HOTEL_RATE_PLANS;
        $expectedColumns = TableColumns::hotelRatePlansColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function hotel_folio_payments() {

        $table = tableName::HOTEL_FOLIO_PAYMENTS;
        $expectedColumns = TableColumns::hotelFolioPaymentsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function hotel_folio_charges() {

        $table = tableName::HOTEL_FOLIO_CHARGES;
        $expectedColumns = TableColumns::hotelFolioChargesColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function hotel_booking_adjustments() {
        $table = tableName::HOTEL_BOOKING_ADJUSTMENTS;
        $expectedColumns = TableColumns::hotelBookingAdjustmentsColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function industry_config() {

        $table = tableName::INDUSTRY_CONFIG;
        $expectedColumns = TableColumns::industryConfigColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function hr_employees() {
        $table = tableName::HR_EMPLOYEES;
        $expectedColumns = TableColumns::hrEmployeesColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_emp_code", "EMP_CODE");
        $tableMigrator->addIndex($table, "idx_hr_emp_branch", "BRANCH_ID");
        $tableMigrator->addIndex($table, "idx_hr_emp_department", "DEPARTMENT_ID");
        $tableMigrator->addIndex($table, "idx_hr_emp_designation", "DESIGNATION_ID");
        $tableMigrator->addIndex($table, "idx_hr_emp_status", "STATUS");
        $tableMigrator->addIndex($table, "idx_hr_emp_shift", "SHIFT_ID");
    }

    private function hr_branches() {
        $table = tableName::HR_BRANCHES;
        $expectedColumns = TableColumns::hrBranchesColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_branch_code", "BRANCH_CODE");
        $tableMigrator->addIndex($table, "idx_hr_branch_status", "STATUS");
    }

    private function hr_departments() {
        $table = tableName::HR_DEPARTMENTS;
        $expectedColumns = TableColumns::hrDepartmentsColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_dept_code", "DEPARTMENT_CODE");
        $tableMigrator->addIndex($table, "idx_hr_dept_branch", "BRANCH_ID");
        $tableMigrator->addIndex($table, "idx_hr_dept_status", "STATUS");
    }

    private function hr_designations() {
        $table = tableName::HR_DESIGNATIONS;
        $expectedColumns = TableColumns::hrDesignationsColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_desig_code", "DESIGNATION_CODE");
        $tableMigrator->addIndex($table, "idx_hr_desig_branch", "BRANCH_ID");
        $tableMigrator->addIndex($table, "idx_hr_desig_dept", "DEPARTMENT_ID");
        $tableMigrator->addIndex($table, "idx_hr_desig_status", "STATUS");
    }

    private function hr_holidays() {
        $table = tableName::HR_HOLIDAYS;
        $expectedColumns = TableColumns::hrHolidaysColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_holiday_date", "HOLIDAY_DATE");
        $tableMigrator->addIndex($table, "idx_hr_holiday_branch", "BRANCH_ID");
        $tableMigrator->addIndex($table, "idx_hr_holiday_status", "STATUS");
    }

    private function hr_shifts() {
        $table = tableName::HR_SHIFTS;
        $expectedColumns = TableColumns::hrShiftsColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_shift_code", "SHIFT_CODE");
        $tableMigrator->addIndex($table, "idx_hr_shift_status", "STATUS");
    }

    private function hr_attendance() {
        $table = tableName::HR_ATTENDANCE;
        $expectedColumns = TableColumns::hrAttendanceColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_att_employee", "EMPLOYEE_ID");
        $tableMigrator->addIndex($table, "idx_hr_att_shift", "SHIFT_ID");
        $tableMigrator->addIndex($table, "idx_hr_att_date", "ATT_DATE");
    }

    private function hr_attendance_audit_logs() {
        $table = tableName::HR_ATTENDANCE_AUDIT_LOGS;
        $expectedColumns = TableColumns::hrAttendanceAuditLogsColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_att_audit_employee", "EMPLOYEE_ID");
        $tableMigrator->addIndex($table, "idx_hr_att_audit_date", "ATT_DATE");
    }

    private function hr_attendance_regularization_requests() {
        $table = tableName::HR_ATTENDANCE_REGULARIZATION_REQUESTS;
        $expectedColumns = TableColumns::hrAttendanceRegularizationRequestsColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_att_reg_employee", "EMPLOYEE_ID");
        $tableMigrator->addIndex($table, "idx_hr_att_reg_date", "ATT_DATE");
        $tableMigrator->addIndex($table, "idx_hr_att_reg_status", "STATUS");
    }

    private function hr_attendance_import_log() {
        $table = tableName::HR_ATTENDANCE_IMPORT_LOG;
        $expectedColumns = TableColumns::hrAttendanceImportLogColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_att_import_status", "IMPORT_STATUS");
    }

    private function hr_attendance_import_staging() {
        $table = tableName::HR_ATTENDANCE_IMPORT_STAGING;
        $expectedColumns = TableColumns::hrAttendanceImportStagingColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_att_stage_import", "IMPORT_ID");
        $tableMigrator->addIndex($table, "idx_hr_att_stage_valid", "IS_VALID");
    }

    private function hr_mobile_punches() {
        $table = tableName::HR_MOBILE_PUNCHES;
        $expectedColumns = TableColumns::hrMobilePunchesColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_mobile_employee", "EMPLOYEE_ID");
        $tableMigrator->addIndex($table, "idx_hr_mobile_date", "PUNCH_DATE");
        $tableMigrator->addIndex($table, "idx_hr_mobile_status", "APPROVAL_STATUS");
    }

    private function hr_biometric_devices() {
        $table = tableName::HR_BIOMETRIC_DEVICES;
        $expectedColumns = TableColumns::hrBiometricDevicesColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_bio_device_code", "DEVICE_CODE");
        $tableMigrator->addIndex($table, "idx_hr_bio_device_status", "STATUS");
    }

    private function hr_biometric_punches() {
        $table = tableName::HR_BIOMETRIC_PUNCHES;
        $expectedColumns = TableColumns::hrBiometricPunchesColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_bio_punch_device", "DEVICE_ID");
        $tableMigrator->addIndex($table, "idx_hr_bio_punch_employee", "EMPLOYEE_ID");
        $tableMigrator->addIndex($table, "idx_hr_bio_punch_date", "PUNCH_DATE");
    }

    private function hr_leave_policies() {
        $table = tableName::HR_LEAVE_POLICIES;
        $expectedColumns = TableColumns::hrLeavePoliciesColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_leave_policy_code", "LEAVE_CODE");
        $tableMigrator->addIndex($table, "idx_hr_leave_policy_status", "STATUS");
    }

    private function hr_leave_requests() {
        $table = tableName::HR_LEAVE_REQUESTS;
        $expectedColumns = TableColumns::hrLeaveRequestsColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_leave_employee", "EMPLOYEE_ID");
        $tableMigrator->addIndex($table, "idx_hr_leave_status", "STATUS");
    }

    private function hr_salary_components() {
        $table = tableName::HR_SALARY_COMPONENTS;
        $expectedColumns = TableColumns::hrSalaryComponentsColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_component_code", "COMPONENT_CODE");
        $tableMigrator->addIndex($table, "idx_hr_component_type", "COMPONENT_TYPE");
    }

    private function hr_employee_components() {
        $table = tableName::HR_EMPLOYEE_COMPONENTS;
        $expectedColumns = TableColumns::hrEmployeeComponentsColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_emp_component_emp", "EMPLOYEE_ID");
        $tableMigrator->addIndex($table, "idx_hr_emp_component_component", "COMPONENT_ID");
    }

    private function hr_employee_documents() {
        $table = tableName::HR_EMPLOYEE_DOCUMENTS;
        $expectedColumns = TableColumns::hrEmployeeDocumentsColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_emp_doc_employee", "EMPLOYEE_ID");
        $tableMigrator->addIndex($table, "idx_hr_emp_doc_type", "DOCUMENT_TYPE");
        $tableMigrator->addIndex($table, "idx_hr_emp_doc_expiry", "EXPIRY_DATE");
    }

    private function hr_employee_assets() {
        $table = tableName::HR_EMPLOYEE_ASSETS;
        $expectedColumns = TableColumns::hrEmployeeAssetsColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_emp_asset_employee", "EMPLOYEE_ID");
        $tableMigrator->addIndex($table, "idx_hr_emp_asset_status", "STATUS");
    }

    private function hr_salary_templates() {
        $table = tableName::HR_SALARY_TEMPLATES;
        $expectedColumns = TableColumns::hrSalaryTemplatesColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_salary_template_code", "TEMPLATE_CODE");
        $tableMigrator->addIndex($table, "idx_hr_salary_template_status", "STATUS");
    }

    private function hr_salary_template_components() {
        $table = tableName::HR_SALARY_TEMPLATE_COMPONENTS;
        $expectedColumns = TableColumns::hrSalaryTemplateComponentsColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_salary_tpl_component_template", "TEMPLATE_ID");
        $tableMigrator->addIndex($table, "idx_hr_salary_tpl_component_component", "COMPONENT_ID");
    }

    private function hr_employee_loans() {
        $table = tableName::HR_EMPLOYEE_LOANS;
        $expectedColumns = TableColumns::hrEmployeeLoansColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_loan_employee", "EMPLOYEE_ID");
        $tableMigrator->addIndex($table, "idx_hr_loan_status", "STATUS");
    }

    private function hr_loan_recoveries() {
        $table = tableName::HR_LOAN_RECOVERIES;
        $expectedColumns = TableColumns::hrLoanRecoveriesColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_loan_recovery_loan", "LOAN_ID");
        $tableMigrator->addIndex($table, "idx_hr_loan_recovery_run", "RUN_ID");
        $tableMigrator->addIndex($table, "idx_hr_loan_recovery_employee", "EMPLOYEE_ID");
    }

    private function hr_payroll_adjustments() {
        $table = tableName::HR_PAYROLL_ADJUSTMENTS;
        $expectedColumns = TableColumns::hrPayrollAdjustmentsColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_adj_employee", "EMPLOYEE_ID");
        $tableMigrator->addIndex($table, "idx_hr_adj_period", "PAY_YEAR, PAY_MONTH");
        $tableMigrator->addIndex($table, "idx_hr_adj_status", "STATUS");
    }

    private function hr_salary_holds() {
        $table = tableName::HR_SALARY_HOLDS;
        $expectedColumns = TableColumns::hrSalaryHoldsColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_salary_hold_employee", "EMPLOYEE_ID");
        $tableMigrator->addIndex($table, "idx_hr_salary_hold_period", "PAY_YEAR, PAY_MONTH");
        $tableMigrator->addIndex($table, "idx_hr_salary_hold_status", "STATUS");
    }

    private function hr_bank_exports() {
        $table = tableName::HR_BANK_EXPORTS;
        $expectedColumns = TableColumns::hrBankExportsColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_bank_export_run", "RUN_ID");
        $tableMigrator->addIndex($table, "idx_hr_bank_export_period", "PAY_YEAR, PAY_MONTH");
        $tableMigrator->addIndex($table, "idx_hr_bank_export_status", "EXPORT_STATUS");
    }

    private function hr_full_final_settlements() {
        $table = tableName::HR_FULL_FINAL_SETTLEMENTS;
        $expectedColumns = TableColumns::hrFullFinalSettlementsColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_fnf_employee", "EMPLOYEE_ID");
        $tableMigrator->addIndex($table, "idx_hr_fnf_status", "STATUS");
        $tableMigrator->addIndex($table, "idx_hr_fnf_settlement_date", "SETTLEMENT_DATE");
    }

    private function hr_payroll_audit_logs() {
        $table = tableName::HR_PAYROLL_AUDIT_LOGS;
        $expectedColumns = TableColumns::hrPayrollAuditLogsColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_audit_action", "ACTION_TYPE");
        $tableMigrator->addIndex($table, "idx_hr_audit_run", "RUN_ID");
        $tableMigrator->addIndex($table, "idx_hr_audit_employee", "EMPLOYEE_ID");
        $tableMigrator->addIndex($table, "idx_hr_audit_period", "PAY_YEAR, PAY_MONTH");
    }

    private function hr_payroll_runs() {
        $table = tableName::HR_PAYROLL_RUNS;
        $expectedColumns = TableColumns::hrPayrollRunsColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_payroll_period", "PAY_YEAR, PAY_MONTH");
    }

    private function hr_payslips() {
        $table = tableName::HR_PAYSLIPS;
        $expectedColumns = TableColumns::hrPayslipsColumns;
        $tableMigrator = new TableMigrator($this->database);
        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }
        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_hr_payslip_run", "RUN_ID");
        $tableMigrator->addIndex($table, "idx_hr_payslip_employee", "EMPLOYEE_ID");
    }

    private function inv_voucher_item() {

        $table = tableName::INV_VOUCHER_ITEM;
        $expectedColumns = TableColumns::invVoucherItemColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function inv_voucher_item_order() {

        $table = tableName::INV_VOUCHER_ITEM_ORDER;
        $expectedColumns = TableColumns::invVoucherItemOrderColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function inv_voucher_master() {

        $table = tableName::INV_VOUCHER_MASTER;
        $expectedColumns = TableColumns::invVoucherMasterColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function inv_voucher_master_order() {

        $table = tableName::INV_VOUCHER_MASTER_ORDER;
        $expectedColumns = TableColumns::invVoucherMasterOrderColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function inv_voucher_types() {

        $table = tableName::INV_VOUCHER_TYPES;
        $expectedColumns = TableColumns::invVoucherTypesColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function inventory_brands() {

        $table = tableName::INVENTORY_BRANDS;
        $expectedColumns = TableColumns::inventoryBrandsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function inventory_salt() {

        $table = tableName::INVENTORY_SALT;
        $expectedColumns = TableColumns::inventorySaltColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function inventory_godown() {

        $table = tableName::INVENTORY_GODOWN;
        $expectedColumns = TableColumns::inventoryGodownColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function inventory_category() {

        $table = tableName::INVENTORY_CATEGORY;
        $expectedColumns = TableColumns::inventoryCategoryColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function inventory_master() {

        $table = tableName::INVENTORY_MASTER;
        $expectedColumns = TableColumns::inventoryMasterColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function inventory_mnf_company() {

        $table = tableName::INVENTORY_MNF_COMPANY;
        $expectedColumns = TableColumns::inventoryMnfCompanyColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function inventory_stock_price() {

        $table = tableName::INVENTORY_STOCK_PRICE;
        $expectedColumns = TableColumns::inventoryStockPriceColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function inventory_types() {

        $table = tableName::INVENTORY_TYPES;
        $expectedColumns = TableColumns::inventoryTypesColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function inventory_units() {

        $table = tableName::INVENTORY_UNITS;
        $expectedColumns = TableColumns::inventoryUnitsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function invoice_config() {

        $table = tableName::INVOICE_CONFIG;
        $expectedColumns = TableColumns::invoiceConfigColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function invoice_settings() {

        $table = tableName::INVOICE_SETTINGS;
        $expectedColumns = TableColumns::invoiceSettingsColumns;
        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function invoices() {

        $table = tableName::INVOICES;
        $expectedColumns = TableColumns::invoicesColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function integration_apps() {

        $table = tableName::INTEGRATION_APPS;
        $expectedColumns = TableColumns::integrationAppsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_integration_apps_code", "CODE");
    }

    private function integration_connections() {

        $table = tableName::INTEGRATION_CONNECTIONS;
        $expectedColumns = TableColumns::integrationConnectionsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_integration_connections_app", "APP_CODE");
    }

    private function integration_webhooks() {

        $table = tableName::INTEGRATION_WEBHOOKS;
        $expectedColumns = TableColumns::integrationWebhooksColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_integration_webhooks_app", "APP_CODE");
    }

    private function integration_sync_logs() {

        $table = tableName::INTEGRATION_SYNC_LOGS;
        $expectedColumns = TableColumns::integrationSyncLogsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_integration_sync_logs_app", "APP_CODE");
    }

    private function integration_field_maps() {

        $table = tableName::INTEGRATION_FIELD_MAPS;
        $expectedColumns = TableColumns::integrationFieldMapsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_integration_field_maps_app", "APP_CODE");
    }

    private function integration_events() {

        $table = tableName::INTEGRATION_EVENTS;
        $expectedColumns = TableColumns::integrationEventsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_integration_events_app", "APP_CODE");
    }

    private function integration_secrets() {

        $table = tableName::INTEGRATION_SECRETS;
        $expectedColumns = TableColumns::integrationSecretsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_integration_secrets_app", "APP_CODE");
    }

    private function google_sheets_exports() {

        $table = tableName::GOOGLE_SHEETS_EXPORTS;
        $expectedColumns = TableColumns::googleSheetsExportsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_google_sheets_exports_type", "EXPORT_TYPE");
        $tableMigrator->addIndex($table, "idx_google_sheets_exports_sheet", "SPREADSHEET_ID");
    }

    private function google_sheets_sync_logs() {

        $table = tableName::GOOGLE_SHEETS_SYNC_LOGS;
        $expectedColumns = TableColumns::googleSheetsSyncLogsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_google_sheets_sync_logs_export", "EXPORT_ID");
        $tableMigrator->addIndex($table, "idx_google_sheets_sync_logs_type", "SYNC_TYPE");
    }

    private function google_sheets_field_maps() {

        $table = tableName::GOOGLE_SHEETS_FIELD_MAPS;
        $expectedColumns = TableColumns::googleSheetsFieldMapsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_google_sheets_field_maps_type", "EXPORT_TYPE");
    }

    private function gmail_messages() {

        $table = tableName::GMAIL_MESSAGES;
        $expectedColumns = TableColumns::gmailMessagesColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_gmail_messages_message", "GMAIL_MESSAGE_ID");
        $tableMigrator->addIndex($table, "idx_gmail_messages_thread", "THREAD_ID");
        $tableMigrator->addIndex($table, "idx_gmail_messages_email", "MATCHED_EMAIL");
        $tableMigrator->addIndex($table, "idx_gmail_messages_date", "MESSAGE_DATE");
    }

    private function gmail_outbox() {

        $table = tableName::GMAIL_OUTBOX;
        $expectedColumns = TableColumns::gmailOutboxColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_gmail_outbox_status", "SEND_STATUS");
        $tableMigrator->addIndex($table, "idx_gmail_outbox_related", "RELATED_ID");
    }

    private function gmail_sync_logs() {

        $table = tableName::GMAIL_SYNC_LOGS;
        $expectedColumns = TableColumns::gmailSyncLogsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_gmail_sync_logs_type", "SYNC_TYPE");
        $tableMigrator->addIndex($table, "idx_gmail_sync_logs_status", "STATUS");
    }

    private function outlook_messages() {

        $table = tableName::OUTLOOK_MESSAGES;
        $expectedColumns = TableColumns::outlookMessagesColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_outlook_messages_message", "OUTLOOK_MESSAGE_ID");
        $tableMigrator->addIndex($table, "idx_outlook_messages_thread", "THREAD_ID");
        $tableMigrator->addIndex($table, "idx_outlook_messages_email", "MATCHED_EMAIL");
        $tableMigrator->addIndex($table, "idx_outlook_messages_date", "MESSAGE_DATE");
    }

    private function outlook_outbox() {

        $table = tableName::OUTLOOK_OUTBOX;
        $expectedColumns = TableColumns::outlookOutboxColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_outlook_outbox_status", "SEND_STATUS");
        $tableMigrator->addIndex($table, "idx_outlook_outbox_related", "RELATED_ID");
    }

    private function outlook_sync_logs() {

        $table = tableName::OUTLOOK_SYNC_LOGS;
        $expectedColumns = TableColumns::outlookSyncLogsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_outlook_sync_logs_type", "SYNC_TYPE");
        $tableMigrator->addIndex($table, "idx_outlook_sync_logs_status", "STATUS");
    }

    private function languages() {

        $table = tableName::LANGUAGES;
        $expectedColumns = TableColumns::languagesColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function ledger_group() {

        $table = tableName::LEDGER_GROUP;
        $expectedColumns = TableColumns::ledgerGroupColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function ledger_master() {

        $table = tableName::LEDGER_MASTER;
        $expectedColumns = TableColumns::ledgerMasterColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function modules() {

        $table = tableName::MODULES;
        $expectedColumns = TableColumns::modulesColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function payment_links() {

        $table = tableName::PAYMENT_LINKS;
        $expectedColumns = TableColumns::paymentLinksColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_payment_links_master", "MASTER_ID");
        $tableMigrator->addIndex($table, "idx_payment_links_provider_link", "PROVIDER_LINK_ID");
    }

    private function payment_webhook_events() {

        $table = tableName::PAYMENT_WEBHOOK_EVENTS;
        $expectedColumns = TableColumns::paymentWebhookEventsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_payment_webhook_event", "EVENT_ID");
        $tableMigrator->addIndex($table, "idx_payment_webhook_link", "PROVIDER_LINK_ID");
    }

    private function payment_settlements() {

        $table = tableName::PAYMENT_SETTLEMENTS;
        $expectedColumns = TableColumns::paymentSettlementsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_payment_settlements_id", "SETTLEMENT_ID");
    }

    private function place_list() {

        $table = tableName::PLACE_LIST;
        $expectedColumns = TableColumns::placeListColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function pdc_register() {

        $table = tableName::PDC_REGISTER;
        $expectedColumns = TableColumns::pdcRegisterColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function pre_lead() {

        $table = tableName::PRE_LEAD;
        $expectedColumns = TableColumns::preLeadColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function production_bom_master() {

        $table = tableName::PRODUCTION_BOM_MASTER;
        $expectedColumns = TableColumns::productionBomMasterColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_finished_item_id", "FINISHED_ITEM_ID");
        $tableMigrator->addIndex($table, "idx_bom_status", "STATUS");
    }

    private function production_bom_items() {

        $table = tableName::PRODUCTION_BOM_ITEMS;
        $expectedColumns = TableColumns::productionBomItemsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_bom_id", "BOM_ID");
        $tableMigrator->addIndex($table, "idx_raw_item_id", "RAW_ITEM_ID");
    }

    private function production_order_master() {

        $table = tableName::PRODUCTION_ORDER_MASTER;
        $expectedColumns = TableColumns::productionOrderMasterColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_production_order_bom_id", "BOM_ID");
        $tableMigrator->addIndex($table, "idx_production_order_item_id", "FINISHED_ITEM_ID");
        $tableMigrator->addIndex($table, "idx_production_order_status", "STATUS");
        $tableMigrator->addIndex($table, "idx_production_order_longdate", "LONGDATE");
    }

    private function production_order_items() {

        $table = tableName::PRODUCTION_ORDER_ITEMS;
        $expectedColumns = TableColumns::productionOrderItemsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_production_order_id", "ORDER_ID");
        $tableMigrator->addIndex($table, "idx_production_order_raw_item_id", "RAW_ITEM_ID");
    }

    private function production_consumption() {

        $table = tableName::PRODUCTION_CONSUMPTION;
        $expectedColumns = TableColumns::productionConsumptionColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_production_consumption_order_id", "ORDER_ID");
        $tableMigrator->addIndex($table, "idx_production_consumption_master_id", "MASTER_ID");
        $tableMigrator->addIndex($table, "idx_production_consumption_raw_item_id", "RAW_ITEM_ID");
    }

    private function production_output() {

        $table = tableName::PRODUCTION_OUTPUT;
        $expectedColumns = TableColumns::productionOutputColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_production_output_order_id", "ORDER_ID");
        $tableMigrator->addIndex($table, "idx_production_output_master_id", "MASTER_ID");
        $tableMigrator->addIndex($table, "idx_production_output_finished_item_id", "FINISHED_ITEM_ID");
    }

    private function production_costing() {

        $table = tableName::PRODUCTION_COSTING;
        $expectedColumns = TableColumns::productionCostingColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_production_costing_order_id", "ORDER_ID");
        $tableMigrator->addIndex($table, "idx_production_costing_bom_id", "BOM_ID");
    }

    private function prescriptions_eyes() {

        $table = tableName::PRESCRIPTIONS_EYES;
        $expectedColumns = TableColumns::prescriptionsEyesColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function recurring_templates() {

        $table = tableName::RECURRING_TEMPLATES;
        $expectedColumns = TableColumns::recurringTemplatesColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function product_image() {

        $table = tableName::PRODUCT_IMAGE;
        $expectedColumns = TableColumns::productImageColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function report_config() {

        $table = tableName::REPORT_CONFIG;
        $expectedColumns = TableColumns::reportConfigColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function soft_users() {

        $table = tableName::SOFT_USERS;
        $expectedColumns = TableColumns::softUsersColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function statutory_master() {

        $table = tableName::STATUTORY_MASTER;
        $expectedColumns = TableColumns::statutoryMasterColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function system_settings() {

        $table = tableName::SYSTEM_SETTINGS;
        $expectedColumns = TableColumns::systemSettingsColumns;
        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function tables() {

        $table = tableName::TABLES;
        $expectedColumns = TableColumns::tablesColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function tax_slabs() {

        $table = tableName::TAX_SLABS;
        $expectedColumns = TableColumns::taxSlabsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function tickets_and_activity() {

        $table = tableName::TICKETS_AND_ACTIVITY;
        $expectedColumns = TableColumns::ticketsAndActivityColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function translations() {

        $table = tableName::TRANSLATIONS;
        $expectedColumns = TableColumns::translationsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function type_list() {

        $table = tableName::TYPE_LIST;
        $expectedColumns = TableColumns::typeListColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function ui_lead_master() {

        $table = tableName::UILEAD_MASTER;
        $expectedColumns = TableColumns::uiLeadMasterColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function user_settings() {

        $table = tableName::USER_SETTINGS;
        $expectedColumns = TableColumns::userSettingsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function users() {

        $table = tableName::USERS;
        $expectedColumns = TableColumns::usersColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function loyalty_settings() {

        $table = tableName::LOYALTY_SETTINGS;
        $expectedColumns = TableColumns::loyaltySettingsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function loyalty_transactions() {

        $table = tableName::LOYALTY_TRANSACTIONS;
        $expectedColumns = TableColumns::loyaltyTransactionsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function tally_settings() {

        $table = tableName::TALLY_SETTINGS;
        $expectedColumns = TableColumns::tallySettingsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function tally_ledger_map() {

        $table = tableName::TALLY_LEDGER_MAP;
        $expectedColumns = TableColumns::tallyLedgerMapColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function tally_export_logs() {

        $table = tableName::TALLY_EXPORT_LOGS;
        $expectedColumns = TableColumns::tallyExportLogsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_tally_export_logs_company", "COMPANY_ID");
        $tableMigrator->addIndex($table, "idx_tally_export_logs_type", "EXPORT_TYPE");
        $tableMigrator->addIndex($table, "idx_tally_export_logs_status", "STATUS");
        $tableMigrator->addIndex($table, "idx_tally_export_logs_push_status", "PUSH_STATUS");
        $tableMigrator->addIndex($table, "idx_tally_export_logs_create", "CREATE_ON");
    }

    private function whatsapp_templates() {

        $table = tableName::WHATSAPP_TEMPLATES;
        $expectedColumns = TableColumns::whatsappTemplatesColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_whatsapp_templates_name", "TEMPLATE_NAME");
    }

    private function whatsapp_outbox() {

        $table = tableName::WHATSAPP_OUTBOX;
        $expectedColumns = TableColumns::whatsappOutboxColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_whatsapp_outbox_msg", "PROVIDER_MESSAGE_ID");
        $tableMigrator->addIndex($table, "idx_whatsapp_outbox_payment", "PAYMENT_LINK_ID");
    }

    private function whatsapp_webhook_events() {

        $table = tableName::WHATSAPP_WEBHOOK_EVENTS;
        $expectedColumns = TableColumns::whatsappWebhookEventsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_whatsapp_webhook_msg", "PROVIDER_MESSAGE_ID");
    }

    private function sms_templates() {

        $table = tableName::SMS_TEMPLATES;
        $expectedColumns = TableColumns::smsTemplatesColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_sms_templates_code", "TEMPLATE_CODE");
        $tableMigrator->addIndex($table, "idx_sms_templates_status", "STATUS");
    }

    private function sms_outbox() {

        $table = tableName::SMS_OUTBOX;
        $expectedColumns = TableColumns::smsOutboxColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_sms_outbox_status", "STATUS");
        $tableMigrator->addIndex($table, "idx_sms_outbox_entity", "ENTITY_ID");
        $tableMigrator->addIndex($table, "idx_sms_outbox_provider_msg", "PROVIDER_MESSAGE_ID");
    }

    private function sms_delivery_logs() {

        $table = tableName::SMS_DELIVERY_LOGS;
        $expectedColumns = TableColumns::smsDeliveryLogsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_sms_delivery_outbox", "OUTBOX_ID");
        $tableMigrator->addIndex($table, "idx_sms_delivery_provider_msg", "PROVIDER_MESSAGE_ID");
        $tableMigrator->addIndex($table, "idx_sms_delivery_status", "STATUS");
    }

    private function woocommerce_orders() {

        $table = tableName::WOOCOMMERCE_ORDERS;
        $expectedColumns = TableColumns::woocommerceOrdersColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_woocommerce_orders_order", "ORDER_ID");
        $tableMigrator->addIndex($table, "idx_woocommerce_orders_status", "STATUS");
        $tableMigrator->addIndex($table, "idx_woocommerce_orders_sync", "SYNC_STATUS");
    }

    private function amazon_orders() {

        $table = tableName::AMAZON_ORDERS;
        $expectedColumns = TableColumns::amazonOrdersColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_amazon_orders_order", "AMAZON_ORDER_ID");
        $tableMigrator->addIndex($table, "idx_amazon_orders_status", "ORDER_STATUS");
        $tableMigrator->addIndex($table, "idx_amazon_orders_sync", "SYNC_STATUS");
    }

    private function amazon_order_items() {

        $table = tableName::AMAZON_ORDER_ITEMS;
        $expectedColumns = TableColumns::amazonOrderItemsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_amazon_order_items_order", "AMAZON_ORDER_ID");
        $tableMigrator->addIndex($table, "idx_amazon_order_items_asin", "ASIN");
        $tableMigrator->addIndex($table, "idx_amazon_order_items_sku", "SELLER_SKU");
    }

    private function amazon_products() {

        $table = tableName::AMAZON_PRODUCTS;
        $expectedColumns = TableColumns::amazonProductsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_amazon_products_asin", "ASIN");
        $tableMigrator->addIndex($table, "idx_amazon_products_sku", "SELLER_SKU");
    }

    private function amazon_item_maps() {

        $table = tableName::AMAZON_ITEM_MAPS;
        $expectedColumns = TableColumns::amazonItemMapsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_amazon_item_maps_asin", "ASIN");
        $tableMigrator->addIndex($table, "idx_amazon_item_maps_sku", "SELLER_SKU");
    }

    private function amazon_ledger_maps() {

        $table = tableName::AMAZON_LEDGER_MAPS;
        $expectedColumns = TableColumns::amazonLedgerMapsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_amazon_ledger_maps_type", "MAP_TYPE");
        $tableMigrator->addIndex($table, "idx_amazon_ledger_maps_key", "EXTERNAL_KEY");
    }

    private function amazon_settlements() {

        $table = tableName::AMAZON_SETTLEMENTS;
        $expectedColumns = TableColumns::amazonSettlementsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_amazon_settlements_id", "SETTLEMENT_ID");
        $tableMigrator->addIndex($table, "idx_amazon_settlements_status", "SETTLEMENT_STATUS");
    }

    private function amazon_settlement_lines() {

        $table = tableName::AMAZON_SETTLEMENT_LINES;
        $expectedColumns = TableColumns::amazonSettlementLinesColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_amazon_settlement_lines_settlement", "SETTLEMENT_ID");
        $tableMigrator->addIndex($table, "idx_amazon_settlement_lines_order", "AMAZON_ORDER_ID");
        $tableMigrator->addIndex($table, "idx_amazon_settlement_lines_match", "MATCH_STATUS");
    }

    private function amazon_returns() {

        $table = tableName::AMAZON_RETURNS;
        $expectedColumns = TableColumns::amazonReturnsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_amazon_returns_order", "AMAZON_ORDER_ID");
        $tableMigrator->addIndex($table, "idx_amazon_returns_status", "RETURN_STATUS");
    }

    private function amazon_refunds() {

        $table = tableName::AMAZON_REFUNDS;
        $expectedColumns = TableColumns::amazonRefundsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_amazon_refunds_order", "AMAZON_ORDER_ID");
        $tableMigrator->addIndex($table, "idx_amazon_refunds_status", "REFUND_STATUS");
    }

    private function amazon_stock_sync() {

        $table = tableName::AMAZON_STOCK_SYNC;
        $expectedColumns = TableColumns::amazonStockSyncColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_amazon_stock_sync_item", "ERP_ITEM_ID");
        $tableMigrator->addIndex($table, "idx_amazon_stock_sync_sku", "SELLER_SKU");
        $tableMigrator->addIndex($table, "idx_amazon_stock_sync_status", "SYNC_STATUS");
    }

    private function amazon_fulfillments() {

        $table = tableName::AMAZON_FULFILLMENTS;
        $expectedColumns = TableColumns::amazonFulfillmentsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_amazon_fulfillments_order", "AMAZON_ORDER_ID");
        $tableMigrator->addIndex($table, "idx_amazon_fulfillments_order_table", "ORDER_TABLE_ID");
        $tableMigrator->addIndex($table, "idx_amazon_fulfillments_status", "FULFILLMENT_STATUS");
    }

    private function amazon_invoice_documents() {

        $table = tableName::AMAZON_INVOICE_DOCUMENTS;
        $expectedColumns = TableColumns::amazonInvoiceDocumentsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_amazon_invoice_docs_order", "AMAZON_ORDER_ID");
        $tableMigrator->addIndex($table, "idx_amazon_invoice_docs_order_table", "ORDER_TABLE_ID");
        $tableMigrator->addIndex($table, "idx_amazon_invoice_docs_status", "DOCUMENT_STATUS");
        $tableMigrator->addIndex($table, "idx_amazon_invoice_docs_retry", "NEXT_RETRY_ON");
    }

    private function amazon_report_jobs() {

        $table = tableName::AMAZON_REPORT_JOBS;
        $expectedColumns = TableColumns::amazonReportJobsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_amazon_report_jobs_report", "REPORT_ID");
        $tableMigrator->addIndex($table, "idx_amazon_report_jobs_status", "PROCESSING_STATUS");
    }

    private function amazon_sync_logs() {

        $table = tableName::AMAZON_SYNC_LOGS;
        $expectedColumns = TableColumns::amazonSyncLogsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_amazon_sync_logs_type", "SYNC_TYPE");
    }

    private function flipkart_orders() {

        $table = tableName::FLIPKART_ORDERS;
        $expectedColumns = TableColumns::flipkartOrdersColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_flipkart_orders_order", "ORDER_ID");
        $tableMigrator->addIndex($table, "idx_flipkart_orders_item", "ORDER_ITEM_ID");
        $tableMigrator->addIndex($table, "idx_flipkart_orders_shipment", "SHIPMENT_ID");
        $tableMigrator->addIndex($table, "idx_flipkart_orders_status", "ORDER_STATUS");
        $tableMigrator->addIndex($table, "idx_flipkart_orders_sync", "SYNC_STATUS");
    }

    private function flipkart_order_items() {

        $table = tableName::FLIPKART_ORDER_ITEMS;
        $expectedColumns = TableColumns::flipkartOrderItemsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_flipkart_order_items_order", "ORDER_ID");
        $tableMigrator->addIndex($table, "idx_flipkart_order_items_item", "ORDER_ITEM_ID");
        $tableMigrator->addIndex($table, "idx_flipkart_order_items_shipment", "SHIPMENT_ID");
        $tableMigrator->addIndex($table, "idx_flipkart_order_items_cancel_group", "CANCELLATION_GROUP_ID");
        $tableMigrator->addIndex($table, "idx_flipkart_order_items_sku", "SKU");
    }

    private function flipkart_products() {

        $table = tableName::FLIPKART_PRODUCTS;
        $expectedColumns = TableColumns::flipkartProductsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_flipkart_products_fsn", "FSN");
        $tableMigrator->addIndex($table, "idx_flipkart_products_sku", "SKU");
        $tableMigrator->addIndex($table, "idx_flipkart_products_sync", "SYNC_STATUS");
    }

    private function flipkart_item_maps() {

        $table = tableName::FLIPKART_ITEM_MAPS;
        $expectedColumns = TableColumns::flipkartItemMapsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_flipkart_item_maps_fsn", "FSN");
        $tableMigrator->addIndex($table, "idx_flipkart_item_maps_sku", "SKU");
        $tableMigrator->addIndex($table, "idx_flipkart_item_maps_status", "MAP_STATUS");
    }

    private function flipkart_returns() {

        $table = tableName::FLIPKART_RETURNS;
        $expectedColumns = TableColumns::flipkartReturnsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_flipkart_returns_id", "RETURN_ID");
        $tableMigrator->addIndex($table, "idx_flipkart_returns_order", "ORDER_ID");
        $tableMigrator->addIndex($table, "idx_flipkart_returns_status", "RETURN_STATUS");
    }

    private function flipkart_settlements() {

        $table = tableName::FLIPKART_SETTLEMENTS;
        $expectedColumns = TableColumns::flipkartSettlementsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_flipkart_settlements_id", "SETTLEMENT_ID");
        $tableMigrator->addIndex($table, "idx_flipkart_settlements_order", "ORDER_ID");
        $tableMigrator->addIndex($table, "idx_flipkart_settlements_match", "MATCH_STATUS");
    }

    private function flipkart_webhook_events() {

        $table = tableName::FLIPKART_WEBHOOK_EVENTS;
        $expectedColumns = TableColumns::flipkartWebhookEventsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_flipkart_webhook_events_type", "EVENT_TYPE");
        $tableMigrator->addIndex($table, "idx_flipkart_webhook_events_event", "EVENT_ID");
        $tableMigrator->addIndex($table, "idx_flipkart_webhook_events_shipment", "SHIPMENT_ID");
        $tableMigrator->addIndex($table, "idx_flipkart_webhook_events_status", "PROCESS_STATUS");
    }

    private function flipkart_sync_logs() {

        $table = tableName::FLIPKART_SYNC_LOGS;
        $expectedColumns = TableColumns::flipkartSyncLogsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_flipkart_sync_logs_type", "SYNC_TYPE");
        $tableMigrator->addIndex($table, "idx_flipkart_sync_logs_status", "STATUS");
    }

    private function shopify_orders() {
        $table = tableName::SHOPIFY_ORDERS;
        $expectedColumns = TableColumns::shopifyOrdersColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_shopify_orders_order", "ORDER_ID");
        $tableMigrator->addIndex($table, "idx_shopify_orders_status", "STATUS");
        $tableMigrator->addIndex($table, "idx_shopify_orders_sync", "SYNC_STATUS");
    }

    private function shopify_order_items() {

        $table = tableName::SHOPIFY_ORDER_ITEMS;
        $expectedColumns = TableColumns::shopifyOrderItemsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_shopify_order_items_order", "ORDER_ID");
        $tableMigrator->addIndex($table, "idx_shopify_order_items_product", "PRODUCT_ID");
        $tableMigrator->addIndex($table, "idx_shopify_order_items_sku", "SKU");
    }

    private function shopify_products() {

        $table = tableName::SHOPIFY_PRODUCTS;
        $expectedColumns = TableColumns::shopifyProductsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_shopify_products_product", "PRODUCT_ID");
        $tableMigrator->addIndex($table, "idx_shopify_products_variant", "VARIANT_ID");
        $tableMigrator->addIndex($table, "idx_shopify_products_inventory", "INVENTORY_ITEM_ID");
        $tableMigrator->addIndex($table, "idx_shopify_products_sku", "SKU");
    }

    private function shopify_item_maps() {

        $table = tableName::SHOPIFY_ITEM_MAPS;
        $expectedColumns = TableColumns::shopifyItemMapsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_shopify_item_maps_product", "PRODUCT_ID");
        $tableMigrator->addIndex($table, "idx_shopify_item_maps_variant", "VARIANT_ID");
        $tableMigrator->addIndex($table, "idx_shopify_item_maps_sku", "SKU");
    }

    private function shopify_customer_maps() {

        $table = tableName::SHOPIFY_CUSTOMER_MAPS;
        $expectedColumns = TableColumns::shopifyCustomerMapsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_shopify_customer_maps_customer", "SHOPIFY_CUSTOMER_ID");
        $tableMigrator->addIndex($table, "idx_shopify_customer_maps_email", "CUSTOMER_EMAIL");
        $tableMigrator->addIndex($table, "idx_shopify_customer_maps_phone", "CUSTOMER_PHONE");
    }

    private function shopify_ledger_maps() {

        $table = tableName::SHOPIFY_LEDGER_MAPS;
        $expectedColumns = TableColumns::shopifyLedgerMapsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_shopify_ledger_maps_type", "MAP_TYPE");
        $tableMigrator->addIndex($table, "idx_shopify_ledger_maps_key", "EXTERNAL_KEY");
    }

    private function shopify_tax_maps() {

        $table = tableName::SHOPIFY_TAX_MAPS;
        $expectedColumns = TableColumns::shopifyTaxMapsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_shopify_tax_maps_key", "TAX_KEY");
    }

    private function shopify_stock_sync() {

        $table = tableName::SHOPIFY_STOCK_SYNC;
        $expectedColumns = TableColumns::shopifyStockSyncColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_shopify_stock_sync_item", "ERP_ITEM_ID");
        $tableMigrator->addIndex($table, "idx_shopify_stock_sync_product", "PRODUCT_ID");
        $tableMigrator->addIndex($table, "idx_shopify_stock_sync_status", "SYNC_STATUS");
    }

    private function shopify_webhook_events() {

        $table = tableName::SHOPIFY_WEBHOOK_EVENTS;
        $expectedColumns = TableColumns::shopifyWebhookEventsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_shopify_webhook_id", "WEBHOOK_ID");
        $tableMigrator->addIndex($table, "idx_shopify_webhook_topic", "TOPIC");
        $tableMigrator->addIndex($table, "idx_shopify_webhook_entity", "ENTITY_ID");
    }

    private function shopify_sync_logs() {

        $table = tableName::SHOPIFY_SYNC_LOGS;
        $expectedColumns = TableColumns::shopifySyncLogsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_shopify_sync_logs_type", "SYNC_TYPE");
    }

    private function woocommerce_order_items() {

        $table = tableName::WOOCOMMERCE_ORDER_ITEMS;
        $expectedColumns = TableColumns::woocommerceOrderItemsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_woocommerce_order_items_order", "ORDER_ID");
        $tableMigrator->addIndex($table, "idx_woocommerce_order_items_product", "PRODUCT_ID");
        $tableMigrator->addIndex($table, "idx_woocommerce_order_items_sku", "SKU");
    }

    private function woocommerce_products() {

        $table = tableName::WOOCOMMERCE_PRODUCTS;
        $expectedColumns = TableColumns::woocommerceProductsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_woocommerce_products_product", "PRODUCT_ID");
        $tableMigrator->addIndex($table, "idx_woocommerce_products_sku", "SKU");
    }

    private function woocommerce_item_maps() {

        $table = tableName::WOOCOMMERCE_ITEM_MAPS;
        $expectedColumns = TableColumns::woocommerceItemMapsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_woocommerce_item_maps_product", "PRODUCT_ID");
        $tableMigrator->addIndex($table, "idx_woocommerce_item_maps_sku", "SKU");
    }

    private function woocommerce_customer_maps() {

        $table = tableName::WOOCOMMERCE_CUSTOMER_MAPS;
        $expectedColumns = TableColumns::woocommerceCustomerMapsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_woocommerce_customer_maps_customer", "WOO_CUSTOMER_ID");
        $tableMigrator->addIndex($table, "idx_woocommerce_customer_maps_email", "CUSTOMER_EMAIL");
        $tableMigrator->addIndex($table, "idx_woocommerce_customer_maps_phone", "CUSTOMER_PHONE");
    }

    private function woocommerce_ledger_maps() {

        $table = tableName::WOOCOMMERCE_LEDGER_MAPS;
        $expectedColumns = TableColumns::woocommerceLedgerMapsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_woocommerce_ledger_maps_type", "MAP_TYPE");
        $tableMigrator->addIndex($table, "idx_woocommerce_ledger_maps_key", "EXTERNAL_KEY");
    }

    private function woocommerce_tax_maps() {

        $table = tableName::WOOCOMMERCE_TAX_MAPS;
        $expectedColumns = TableColumns::woocommerceTaxMapsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_woocommerce_tax_maps_rate", "TAX_RATE_ID");
    }

    private function woocommerce_stock_sync() {

        $table = tableName::WOOCOMMERCE_STOCK_SYNC;
        $expectedColumns = TableColumns::woocommerceStockSyncColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_woocommerce_stock_sync_item", "ERP_ITEM_ID");
        $tableMigrator->addIndex($table, "idx_woocommerce_stock_sync_product", "PRODUCT_ID");
        $tableMigrator->addIndex($table, "idx_woocommerce_stock_sync_status", "SYNC_STATUS");
    }

    private function woocommerce_sync_logs() {

        $table = tableName::WOOCOMMERCE_SYNC_LOGS;
        $expectedColumns = TableColumns::woocommerceSyncLogsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_woocommerce_sync_logs_type", "SYNC_TYPE");
    }

    private function shiprocket_shipments() {

        $table = tableName::SHIPROCKET_SHIPMENTS;
        $expectedColumns = TableColumns::shiprocketShipmentsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_shiprocket_shipments_order", "ORDER_ID");
        $tableMigrator->addIndex($table, "idx_shiprocket_shipments_master", "ERP_MASTER_ID");
        $tableMigrator->addIndex($table, "idx_shiprocket_shipments_awb", "AWB_CODE");
        $tableMigrator->addIndex($table, "idx_shiprocket_shipments_status", "SHIPMENT_STATUS");
    }

    private function shiprocket_tracking_events() {

        $table = tableName::SHIPROCKET_TRACKING_EVENTS;
        $expectedColumns = TableColumns::shiprocketTrackingEventsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_shiprocket_tracking_shipment", "SHIPMENT_TABLE_ID");
        $tableMigrator->addIndex($table, "idx_shiprocket_tracking_awb", "AWB_CODE");
        $tableMigrator->addIndex($table, "idx_shiprocket_tracking_status", "EVENT_STATUS");
    }

    private function shiprocket_settlements() {

        $table = tableName::SHIPROCKET_SETTLEMENTS;
        $expectedColumns = TableColumns::shiprocketSettlementsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_shiprocket_settlements_batch", "IMPORT_BATCH_ID");
        $tableMigrator->addIndex($table, "idx_shiprocket_settlements_awb", "AWB_CODE");
        $tableMigrator->addIndex($table, "idx_shiprocket_settlements_order", "ORDER_ID");
        $tableMigrator->addIndex($table, "idx_shiprocket_settlements_match", "MATCH_STATUS");
        $tableMigrator->addIndex($table, "idx_shiprocket_settlements_utr", "UTR_REFERENCE");
        $tableMigrator->addIndex($table, "idx_shiprocket_settlements_post", "VOUCHER_POST_STATUS");
        $tableMigrator->addIndex($table, "idx_shiprocket_settlements_voucher", "SETTLEMENT_VOUCHER_ID");
        $tableMigrator->addIndex($table, "idx_shiprocket_settlements_reverse", "REVERSAL_VOUCHER_ID");
    }

    private function window_config() {

        $table = tableName::WINDOW_CONFIG;
        $expectedColumns = TableColumns::windowConfigColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function sync_company_settings_data() {
        $table_name = tableName::COMPANY_SETTINGS;

        $db = new DbCompanyLoader(Config::getGlobalDatabase());
        $rows = $db->select([" * "], $table_name)->fetchAll();

        if (count($rows) > 0) {
            try {
                $db1 = new DbCompanyLoader($this->database);
                $sv = new DbCompanySave($this->database);
                foreach ($rows as $row) {
                    $isExist = $db1->select(["ID"], $table_name)->where(["UUID" => $row["UUID"]])->fetchRow();
                    if (!$isExist) {
                        unset($row["ID"]);
                        $sv->set_table($table_name)->set_columns($row)->insert();
                    }
                }
            } catch (\Throwable $e) {
                $this->errors[] = "Synchronization of $table_name failed: " . $e->getMessage();
            }
        }
    }

    private function sync_industry_config_data() {
        $table_name = tableName::INDUSTRY_CONFIG;

        $db = new DbCompanyLoader(Config::getGlobalDatabase());
        $rows = $db->select([" * "], $table_name)->fetchAll();

        if (count($rows) > 0) {
            try {
                $db1 = new DbCompanyLoader($this->database);
                $sv = new DbCompanySave($this->database);
                foreach ($rows as $row) {
                    $isExist = $db1->select(["ID"], $table_name)->where(["UUID" => $row["UUID"]])->fetchRow();
                    if (!$isExist) {
                        unset($row["ID"]);
                        $sv->set_table($table_name)->set_columns($row)->insert();
                    }
                }
            } catch (\Throwable $e) {
                $this->errors[] = "Synchronization of $table_name failed: " . $e->getMessage();
            }
        }
    }

    private function sync_invebtory_units_data() {
        $table_name = tableName::INVENTORY_UNITS;

        $db = new DbCompanyLoader(Config::getGlobalDatabase());
        $rows = $db->select([" * "], $table_name)->fetchAll();

        if (count($rows) > 0) {
            try {
                $db1 = new DbCompanyLoader($this->database);
                $sv = new DbCompanySave($this->database);
                foreach ($rows as $row) {
                    $isExist = $db1->select(["ID"], $table_name)->where(["UUID" => $row["UUID"]])->fetchRow();
                    if (!$isExist) {
                        unset($row["ID"]);
                        $sv->set_table($table_name)->set_columns($row)->insert();
                    }
                }
            } catch (\Throwable $e) {
                $this->errors[] = "Synchronization of $table_name failed: " . $e->getMessage();
            }
        }
    }

    private function sync_invoice_config_data() {
        $table_name = tableName::INVOICE_CONFIG;

        $db = new DbCompanyLoader(Config::getGlobalDatabase());
        $rows = $db->select([" * "], $table_name)->fetchAll();

        if (count($rows) > 0) {
            try {
                $db1 = new DbCompanyLoader($this->database);
                $sv = new DbCompanySave($this->database);
                foreach ($rows as $row) {
                    $isExist = $db1->select(["ID"], $table_name)->where(["UUID" => $row["UUID"]])->fetchRow();
                    if (!$isExist) {
                        unset($row["ID"]);
                        $sv->set_table($table_name)->set_columns($row)->insert();
                    }
                }
            } catch (\Throwable $e) {
                $this->errors[] = "Synchronization of $table_name failed: " . $e->getMessage();
            }
        }
    }

    private function sync_invoice_settings_data() {
        $table_name = tableName::INVOICE_SETTINGS;

        $db = new DbCompanyLoader(Config::getGlobalDatabase());
        $rows = $db->select([" * "], $table_name)->fetchAll();

        if (count($rows) > 0) {
            try {
                $db1 = new DbCompanyLoader($this->database);
                $sv = new DbCompanySave($this->database);
                foreach ($rows as $row) {
                    $isExist = $db1->select(["ID"], $table_name)->where(["UUID" => $row["UUID"]])->fetchRow();
                    if (!$isExist) {
                        unset($row["ID"]);
                        $sv->set_table($table_name)->set_columns($row)->insert();
                    }
                }
            } catch (\Throwable $e) {
                $this->errors[] = "Synchronization of $table_name failed: " . $e->getMessage();
            }
        }
    }

    private function sync_inv_voucher_types_data() {
        $table_name = tableName::INV_VOUCHER_TYPES;

        $db = new DbCompanyLoader(Config::getGlobalDatabase());
        $rows = $db->select([" * "], $table_name)->fetchAll();

        if (count($rows) > 0) {
            try {
                $db1 = new DbCompanyLoader($this->database);
                $sv = new DbCompanySave($this->database);
                foreach ($rows as $row) {
                    $isExist = $db1->select(["ID"], $table_name)->where(["UUID" => $row["UUID"]])->fetchRow();
                    if (!$isExist) {
                        unset($row["ID"]);
                        $sv->set_table($table_name)->set_columns($row)->insert();
                    }
                }
            } catch (\Throwable $e) {
                $this->errors[] = "Synchronization of $table_name failed: " . $e->getMessage();
            }
        }
    }

    private function sync_ledger_group_data() {
        $table_name = tableName::LEDGER_GROUP;

        $db = new DbCompanyLoader(Config::getGlobalDatabase());
        $rows = $db->select([" * "], $table_name)->fetchAll();

        if (count($rows) > 0) {
            try {
                $db1 = new DbCompanyLoader($this->database);
                $sv = new DbCompanySave($this->database);
                foreach ($rows as $row) {
                    $isExist = $db1->select(["ID"], $table_name)->where(["UUID" => $row["UUID"]])->fetchRow();
                    if (!$isExist) {
                        unset($row["ID"]);
                        $sv->set_table($table_name)->set_columns($row)->insert();
                    }
                }
            } catch (\Throwable $e) {
                $this->errors[] = "Synchronization of $table_name failed: " . $e->getMessage();
            }
        }
    }

    private function sync_ledger_master_data() {
        $table_name = tableName::LEDGER_MASTER;

        $db = new DbCompanyLoader(Config::getGlobalDatabase());
        $rows = $db->select([" * "], $table_name)->fetchAll();

        if (count($rows) > 0) {
            try {
                $db1 = new DbCompanyLoader($this->database);
                $sv = new DbCompanySave($this->database);
                foreach ($rows as $row) {
                    $isExist = $db1->select(["ID"], $table_name)->where(["UUID" => $row["UUID"]])->fetchRow();
                    if (!$isExist) {
                        // Extract opening balance info if it exists in the source row before unsetting
                        $op_bal = isset($row["OPENING_BALANCE"]) ? floatval($row["OPENING_BALANCE"]) : 0;
                        $crdr = isset($row["CRDR"]) ? $row["CRDR"] : "DR";

                        unset($row["ID"]);
                        unset($row["OPENING_BALANCE"]);
                        unset($row["TOTAL_DEBIT"]);
                        unset($row["TOTAL_CREDIT"]);
                        unset($row["BALANCE"]);

                        $save_id = $sv->set_table($table_name)->set_columns($row)->insert();
                        if ($save_id > 0 && $op_bal > 0) {
                            $this->create_update_opening([
                                "ID" => $save_id,
                                "OPENING_BALANCE" => $op_bal,
                                "CRDR" => $crdr
                            ]);
                        }
                    }
                }
            } catch (\Throwable $e) {
                $this->errors[] = "Synchronization of $table_name failed: " . $e->getMessage();
            }
        }
    }

    private function create_update_opening($arr) {
        try {
            $db = new DbCompanyLoader($this->database);
            $data = $db->select(["ID"], tableName::T_INV_VOUCHER)
                            ->where([
                                "MASTER_ID" => $arr["ID"],
                                "MODULE_TYPE" => "LEDGER OPENING",
                                "LEDGER_ID_AC" => $arr["ID"],
                                "VCH_TYPE" => "OPP. BALANCE"
                            ])->fetchRow();

            $inv_voucher = array();
            $inv_voucher["MASTER_ID"] = $arr["ID"];
            $inv_voucher["MODULE_TYPE"] = "LEDGER OPENING";
            $inv_voucher["MODULE_ID"] = $arr["ID"];
            $inv_voucher["LEDGER_ID_AC"] = $arr["ID"];
            $inv_voucher["LONGDATE"] = 0;
            $inv_voucher["VOUCHER_GROUP"] = 1;
            $inv_voucher["VCH_TYPE"] = "OPP. BALANCE";
            $inv_voucher["VCH_NO"] = $arr["ID"];
            $inv_voucher["PARTICULARS"] = "OPENING BALANCE";

            if (isset($arr["CRDR"]) && $arr["CRDR"] === "CR") {
                $inv_voucher["DEBIT"] = 0;
                $inv_voucher["CREDIT"] = $arr["OPENING_BALANCE"];
                $inv_voucher["BALANCE"] = $arr["OPENING_BALANCE"] * -1;
                $inv_voucher["CRDR"] = "CR";
            } else {
                $inv_voucher["CREDIT"] = 0;
                $inv_voucher["DEBIT"] = $arr["OPENING_BALANCE"];
                $inv_voucher["BALANCE"] = $arr["OPENING_BALANCE"];
                $inv_voucher["CRDR"] = "DR";
            }
            $inv_voucher["IS_ACTIVE"] = 1;

            $db_save = new DbCompanySave($this->database);
            if ($data) {
                $inv_voucher["UPDATE_ON"] = Dates::get_current_millis();
                $inv_voucher["UPDATE_BY"] = $this->userId;
                $db_save->set_table(tableName::T_INV_VOUCHER)->set_columns($inv_voucher)->update(["ID" => $data["ID"]]);
            } else {
                $inv_voucher["CREATE_ON"] = Dates::get_current_millis();
                $inv_voucher["CREATE_BY"] = $this->userId;
                $db_save->set_table(tableName::T_INV_VOUCHER)->set_columns($inv_voucher)->insert();
            }
        } catch (\Throwable $e) {
            $this->errors[] = "Opening balance creation failed for ledger ID " . $arr["ID"] . ": " . $e->getMessage();
        }
    }

    private function sync_modules_data() {
        $table_name = tableName::MODULES;

        $db = new DbCompanyLoader(Config::getGlobalDatabase());
        $rows = $db->select([" * "], $table_name)->fetchAll();

        if (count($rows) > 0) {
            try {
                $db1 = new DbCompanyLoader($this->database);
                $sv = new DbCompanySave($this->database);
                
                $existing_rows = $db1->select([" * "], $table_name)->fetchAll();
                $map_by_uuid = [];
                $map_by_code = [];
                foreach ($existing_rows as $erow) {
                    if (!empty($erow["UUID"])) {
                        $map_by_uuid[$erow["UUID"]] = $erow;
                    }
                    if (!empty($erow["CODE"])) {
                        $map_by_code[$erow["CODE"]] = $erow;
                    }
                }

                foreach ($rows as $row) {
                    $existing = null;
                    if (!empty($row["UUID"]) && isset($map_by_uuid[$row["UUID"]])) {
                        $existing = $map_by_uuid[$row["UUID"]];
                    } elseif (!empty($row["CODE"]) && isset($map_by_code[$row["CODE"]])) {
                        $existing = $map_by_code[$row["CODE"]];
                    }

                    if ($existing) {
                        if (empty($existing["UUID"]) || $existing["UUID"] !== $row["UUID"]) {
                            $update_data = $row;
                            unset($update_data["ID"]);
                            $sv->set_table($table_name)->set_columns($update_data)->update(["ID" => $existing["ID"]]);
                        }
                    } else {
                        unset($row["ID"]);
                        $sv->set_table($table_name)->set_columns($row)->insert();
                    }
                }
            } catch (\Throwable $e) {
                $this->errors[] = "Synchronization of $table_name failed: " . $e->getMessage();
            }
        }
    }

    private function sync_place_list_data() {
        $table_name = tableName::PLACE_LIST;

        $db = new DbCompanyLoader(Config::getGlobalDatabase());
        $rows = $db->select([" * "], $table_name)->fetchAll();

        if (count($rows) > 0) {
            try {
                $db1 = new DbCompanyLoader($this->database);
                $sv = new DbCompanySave($this->database);
                foreach ($rows as $row) {
                    $isExist = $db1->select(["ID"], $table_name)->where(["UUID" => $row["UUID"]])->fetchRow();
                    if (!$isExist) {
                        unset($row["ID"]);
                        $sv->set_table($table_name)->set_columns($row)->insert();
                    }
                }
            } catch (\Throwable $e) {
                $this->errors[] = "Synchronization of $table_name failed: " . $e->getMessage();
            }
        }
    }

    private function sync_statutory_master_data() {
        $table_name = tableName::STATUTORY_MASTER;

        $db = new DbCompanyLoader(Config::getGlobalDatabase());
        $rows = $db->select([" * "], $table_name)->fetchAll();

        if (count($rows) > 0) {
            try {
                $db1 = new DbCompanyLoader($this->database);
                $sv = new DbCompanySave($this->database);
                foreach ($rows as $row) {
                    $isExist = $db1->select(["ID"], $table_name)->where(["UUID" => $row["UUID"]])->fetchRow();
                    if (!$isExist) {
                        unset($row["ID"]);
                        $sv->set_table($table_name)->set_columns($row)->insert();
                    }
                }
            } catch (\Throwable $e) {
                $this->errors[] = "Synchronization of $table_name failed: " . $e->getMessage();
            }
        }
    }

    private function sync_system_settings_data() {
        $table_name = tableName::SYSTEM_SETTINGS;

        $db = new DbCompanyLoader(Config::getGlobalDatabase());
        $rows = $db->select([" * "], $table_name)->fetchAll();

        if (count($rows) > 0) {
            try {
                $db1 = new DbCompanyLoader($this->database);
                $sv = new DbCompanySave($this->database);
                foreach ($rows as $row) {
                    $isExist = $db1->select(["ID"], $table_name)->where(["SETTING_KEY" => $row["SETTING_KEY"]])->fetchRow();
                    if (!$isExist) {
                        unset($row["ID"]);
                        unset($row["UUID"]);
                        $sv->set_table($table_name)->set_columns($row)->insert();
                    }
                }
            } catch (\Throwable $e) {
                $this->errors[] = "Synchronization of $table_name failed: " . $e->getMessage();
            }
        }
    }

    private function sync_user_settings_data() {
        $table_name = tableName::USER_SETTINGS;

        $db = new DbCompanyLoader(Config::getGlobalDatabase());
        $rows = $db->select([" * "], $table_name)->fetchAll();

        if (count($rows) > 0) {
            try {
                $db1 = new DbCompanyLoader($this->database);
                $sv = new DbCompanySave($this->database);
                foreach ($rows as $row) {
                    $isExist = $db1->select(["ID"], $table_name)->where(["UUID" => $row["UUID"]])->fetchRow();
                    if (!$isExist) {
                        unset($row["ID"]);
                        $sv->set_table($table_name)->set_columns($row)->insert();
                    }
                }
            } catch (\Throwable $e) {
                $this->errors[] = "Synchronization of $table_name failed: " . $e->getMessage();
            }
        }
    }

    private function sync_window_config_data() {
        $table_name = tableName::WINDOW_CONFIG;

        $db = new DbCompanyLoader(Config::getGlobalDatabase());
        $rows = $db->select([" * "], $table_name)->fetchAll();

        if (count($rows) > 0) {
            try {
                $db1 = new DbCompanyLoader($this->database);
                $sv = new DbCompanySave($this->database);
                foreach ($rows as $row) {
                    $isExist = $db1->select(["ID"], $table_name)->where(["UUID" => $row["UUID"]])->fetchRow();
                    if (!$isExist) {
                        unset($row["ID"]);
                        $sv->set_table($table_name)->set_columns($row)->insert();
                    }
                }
            } catch (\Throwable $e) {
                $this->errors[] = "Synchronization of $table_name failed: " . $e->getMessage();
            }
        }
    }

    private function sync_inventory_brands_data() {
        $table_name = tableName::INVENTORY_BRANDS;

        $db = new DbCompanyLoader(Config::getGlobalDatabase());
        $rows = $db->select([" * "], $table_name)->fetchAll();

        if (count($rows) > 0) {
            try {
                $db1 = new DbCompanyLoader($this->database);
                $sv = new DbCompanySave($this->database);
                foreach ($rows as $row) {
                    $isExist = $db1->select(["ID"], $table_name)->where(["UUID" => $row["UUID"]])->fetchRow();
                    if (!$isExist) {
                        unset($row["ID"]);
                        $sv->set_table($table_name)->set_columns($row)->insert();
                    }
                }
            } catch (\Throwable $e) {
                $this->errors[] = "Synchronization of $table_name failed: " . $e->getMessage();
            }
        }
    }

    private function sync_inventory_category_data() {
        $table_name = tableName::INVENTORY_CATEGORY;

        $db = new DbCompanyLoader(Config::getGlobalDatabase());
        $rows = $db->select([" * "], $table_name)->fetchAll();

        if (count($rows) > 0) {
            try {
                $db1 = new DbCompanyLoader($this->database);
                $sv = new DbCompanySave($this->database);
                foreach ($rows as $row) {
                    $isExist = $db1->select(["ID"], $table_name)->where(["UUID" => $row["UUID"]])->fetchRow();
                    if (!$isExist) {
                        unset($row["ID"]);
                        $sv->set_table($table_name)->set_columns($row)->insert();
                    }
                }
            } catch (\Throwable $e) {
                $this->errors[] = "Synchronization of $table_name failed: " . $e->getMessage();
            }
        }
    }

    private function sync_inventory_godown_data() {
        $table_name = tableName::INVENTORY_GODOWN;

        $db = new DbCompanyLoader(Config::getGlobalDatabase());
        $rows = $db->select([" * "], $table_name)->fetchAll();

        if (count($rows) > 0) {
            try {
                $db1 = new DbCompanyLoader($this->database);
                $sv = new DbCompanySave($this->database);
                foreach ($rows as $row) {
                    $isExist = $db1->select(["ID"], $table_name)->where(["UUID" => $row["UUID"]])->fetchRow();
                    if (!$isExist) {
                        unset($row["ID"]);
                        $sv->set_table($table_name)->set_columns($row)->insert();
                    }
                }
            } catch (\Throwable $e) {
                $this->errors[] = "Synchronization of $table_name failed: " . $e->getMessage();
            }
        }
    }

    private function create_replace_view_company() {
        $view_name = "VIEW_COMPANY";
        $view_query = tableName::CR_VIEW_COMPANY;

        $db = new TableMigrator($this->database);
        $db->createOrReplaceView($view_name, $view_query);
    }

    private function create_replace_view_invoices() {
        $view_name = tableName::VIEW_INVOICES;
        $view_query = tableName::CR_VIEW_INVOICES;

        $db = new TableMigrator($this->database);
        $db->createOrReplaceView($view_name, $view_query);
    }

    private function create_replace_view_tickets() {
        $view_name = tableName::VIEW_TICKETS;
        $view_query = tableName::CR_VIEW_TICKETS;

        $db = new TableMigrator($this->database);
        $db->createOrReplaceView($view_name, $view_query);
    }

    private function create_replace_view_task() {
        $view_name = tableName::VIEW_TASK;
        $view_query = tableName::CR_VIEW_TASK;

        $db = new TableMigrator($this->database);
        $db->createOrReplaceView($view_name, $view_query);
    }

    private function create_replace_view_lead_task() {
        $view_name = tableName::VIEW_LEAD_TASK;
        $view_query = tableName::CR_VIEW_LEAD_TASK;

        $db = new TableMigrator($this->database);
        $db->createOrReplaceView($view_name, $view_query);
    }

    private function create_replace_view_lead_activity() {
        $view_name = tableName::VIEW_LEAD_ACTIVITY;
        $view_query = tableName::CR_VIEW_LEAD_ACTIVITY;

        $db = new TableMigrator($this->database);
        $db->createOrReplaceView($view_name, $view_query);
    }

    private function create_replace_view_inventory_master() {
        $view_name = tableName::VIEW_INVENTORY_MASTER;
        $view_query = tableName::CR_VIEW_INVENTORY_MASTER;

        $db = new TableMigrator($this->database);
        $db->createOrReplaceView($view_name, $view_query);
    }

    private function create_replace_view_ledger_list() {
        $view_name = tableName::VIEW_LEDGER_LIST;
        $view_query = tableName::CR_VIEW_LEDGER_LIST;

        $db = new TableMigrator($this->database);
        $db->createOrReplaceView($view_name, $view_query);
    }

    private function create_replace_view_voucher_item() {
        $view_name = tableName::VIEW_INV_VOUCHER_ITEM;
        $view_query = tableName::CR_VIEW_INV_VOUCHER_ITEM;

        $db = new TableMigrator($this->database);
        $db->createOrReplaceView($view_name, $view_query);
    }

    private function create_replace_view_ledger_account() {
        $view_name = tableName::VIEW_LEDGER_ACCOUNT;
        $view_query = tableName::CR_VIEW_LEDGER_ACCOUNT;

        $db = new TableMigrator($this->database);
        $db->createOrReplaceView($view_name, $view_query);
    }

    private function create_replace_view_ledger_group() {
        $view_name = tableName::VIEW_LEDGER_GROUP;
        $view_query = tableName::CR_VIEW_LEDGER_GROUP;

        $db = new TableMigrator($this->database);
        $db->createOrReplaceView($view_name, $view_query);
    }

    private function create_replace_view_uilead_master() {
        $view_name = tableName::VIEW_UILEAD_MASTER;
        $view_query = tableName::CR_VIEW_UILEAD_MASTER;

        $db = new TableMigrator($this->database);
        $db->createOrReplaceView($view_name, $view_query);
    }

    private function create_replace_view_barcode_print() {
        $view_name = tableName::VIEW_BARCODE_PRINT;
        $view_query = tableName::CR_VIEW_BARCODE_PRINT;

        $db = new TableMigrator($this->database);
        $db->createOrReplaceView($view_name, $view_query);
    }

    private function create_replace_view_hotel_booking_rooms() {
        $view_name = tableName::VIEW_HOTEL_BOOKING_ROOMS;
        $view_query = tableName::CR_VIEW_HOTEL_BOOKING_ROOMS;

        $db = new TableMigrator($this->database);
        $db->createOrReplaceView($view_name, $view_query);
    }

    private function create_replace_view_ac_voucher() {
        $view_name = tableName::VIEW_AC_VOUCHER;
        $view_query = tableName::CR_VIEW_AC_VOUCHER;

        $db = new TableMigrator($this->database);
        $db->createOrReplaceView($view_name, $view_query);
    }

    private function create_replace_view_appointments() {
        $view_name = tableName::VIEW_APPOINTMENTS;
        $view_query = tableName::CR_VIEW_APPOINTMENTS;

        $db = new TableMigrator($this->database);
        $db->createOrReplaceView($view_name, $view_query);
    }

    private function drop_table($table) {
        $tableMigrator = new TableMigrator($this->database);
        $tableMigrator->dropTable($table);
    }

    public function db_upgrade() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->globaldb = Config::getServerDb();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            try {
                $db = new DbCompanySave($this->globaldb);
                $up = $db->set_table(tableName::SV_T_COMPANY)->set_columns(["DB_VERSION" => DB_VERSION])->update(["ID" => $auth->getId()]);
                if ($up > 0) {
                    $response["SUCCESS"] = $up;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                }
            } catch (Exception $e) {
                $response["SUCCESS"] = 0;
                $response["MASSAGE"] = "TXN_ERROR: " . $e->getMessage();
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

}
