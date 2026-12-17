<?php

class database_migrator extends Controller {

    private $database = NULL;
    private $userId = 1;
    private $companyId = 0;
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
            ['method' => 'email_templates', 'label' => 'Email Templates'],
            ['method' => 'hotel_booking_rooms', 'label' => 'Hotel Booking Rooms'],
            ['method' => 'hotel_bookings', 'label' => 'Hotel Bookings'],
            ['method' => 'hotel_rooms', 'label' => 'Hotel Rooms'],
            ['method' => 'hotel_rate_plans', 'label' => 'Hotel Rate Plans'],
            ['method' => 'hotel_folio_payments', 'label' => 'Hotel Folio Payments'],
            ['method' => 'hotel_folio_charges', 'label' => 'Hotel Folio Charges'],
            ['method' => 'hotel_booking_adjustments', 'label' => 'Hotel Booking Adjustments'],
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
            ['method' => 'plans', 'label' => 'Plans'],
            ['method' => 'plan_modules', 'label' => 'Plan Modules'],
            ['method' => 'plan_limits', 'label' => 'Plan Limits'],
            ['method' => 'company_subscriptions', 'label' => 'Company Subscriptions'],
            ['method' => 'company_module_subscriptions', 'label' => 'Company Module Subscriptions'],
            ['method' => 'usage_counters', 'label' => 'Usage Counters'],
            ['method' => 'billing_invoices', 'label' => 'Billing Invoices'],
            ['method' => 'payments', 'label' => 'Payments'],
            ['method' => 'upgrade_requests', 'label' => 'Upgrade Requests'],
            ['method' => 'payment_links', 'label' => 'Payment Links'],
            ['method' => 'payment_webhook_events', 'label' => 'Payment Webhook Events'],
            ['method' => 'payment_settlements', 'label' => 'Payment Settlements'],
            ['method' => 'upi_payment', 'label' => 'UPI Payment'],
            ['method' => 'place_list', 'label' => 'Place List'],
            ['method' => 'pdc_register', 'label' => 'PDC Register'],
            ['method' => 'pre_lead', 'label' => 'Pre Lead'],
            ['method' => 'prescriptions_eyes', 'label' => 'Prescriptions Eyes'],
            ['method' => 'recurring_templates', 'label' => 'Recurring Templates'],
            ['method' => 'product_image', 'label' => 'Product Image'],
            ['method' => 'report_config', 'label' => 'Report Config'],
            ['method' => 'soft_users', 'label' => 'Soft Users'],
            ['method' => 'statutory_master', 'label' => 'Statutory Master'],
            ['method' => 'system_settings', 'label' => 'System Settings'],
            ['method' => 'tables', 'label' => 'Tables'],
            ['method' => 'rms_table_change_logs', 'label' => 'RMS Table Change Logs'],
            ['method' => 'tax_slabs', 'label' => 'Tax Slabs'],
            ['method' => 'tickets_and_activity', 'label' => 'Tickets and Activity'],
            ['method' => 'translations', 'label' => 'Translations'],
            ['method' => 'type_list', 'label' => 'Type List'],
            ['method' => 'ui_lead_master', 'label' => 'UI Lead Master'],
            ['method' => 'user_settings', 'label' => 'User Settings'],
            ['method' => 'users', 'label' => 'Users'],
            ['method' => 'whatsapp_templates', 'label' => 'WhatsApp Templates'],
            ['method' => 'whatsapp_outbox', 'label' => 'WhatsApp Outbox'],
            ['method' => 'whatsapp_webhook_events', 'label' => 'WhatsApp Webhook Events'],
            ['method' => 'sms_templates', 'label' => 'SMS Templates'],
            ['method' => 'sms_outbox', 'label' => 'SMS Outbox'],
            ['method' => 'sms_delivery_logs', 'label' => 'SMS Delivery Logs'],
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
            ['method' => 'ensure_godown_setting_enabled', 'label' => 'Register Godown Management Setting (Default Disabled)'],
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
            ['method' => 'rms_schema_migrations', 'label' => 'RMS Schema v1-v11'],
            ['method' => 'gst_document_schema_migrations', 'label' => 'GST Document Register Schema'],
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
        $this->companyId = isset($this->database["COMPANY_ID"]) ? intval($this->database["COMPANY_ID"]) : 0;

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
        $this->companyId = intval($auth->getId());

        $this->run_migration_stream();
    }

    public function cleanup_database() {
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

        try {
            $tableMigrator = new TableMigrator($this->database);

            $this->send_sse_message([
                'SUCCESS' => 1,
                'MESSAGE' => 'Dropping all tables and views...',
                'PROGRESS' => 0
            ]);

            $tableMigrator->exec("SET FOREIGN_KEY_CHECKS = 0;");

            // Get all tables and views
            $stmt = $tableMigrator->query("SHOW FULL TABLES");
            $tables = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($tables as $row) {
                $name = array_values($row)[0];
                $type = array_values($row)[1];

                if ($type === 'VIEW') {
                    $tableMigrator->exec("DROP VIEW IF EXISTS `$name` ");
                } else {
                    $tableMigrator->exec("DROP TABLE IF EXISTS `$name` ");
                }
            }

            $tableMigrator->exec("SET FOREIGN_KEY_CHECKS = 1;");

            $this->send_sse_message([
                'SUCCESS' => 1,
                'MESSAGE' => 'All tables and views dropped successfully.',
                'PROGRESS' => 10
            ]);

            $this->run_migration_stream();
        } catch (\Throwable $e) {
            $this->send_sse_message([
                'SUCCESS' => 0,
                'MESSAGE' => 'Error during database cleanup.',
                'ERROR' => $e->getMessage(),
                'PROGRESS' => 0
            ]);
            exit();
        }
    }

    private function rms_schema_migrations() {
        if (!class_exists("RmsMigrations")) {
            throw new RuntimeException("RMS_MIGRATION_CLASS_UNAVAILABLE");
        }
        $result = RmsMigrations::apply($this->database, RmsMigrations::CURRENT_VERSION);
        if (!is_array($result) || intval(isset($result["CURRENT_VERSION"]) ? $result["CURRENT_VERSION"] : 0) < RmsMigrations::CURRENT_VERSION) {
            throw new RuntimeException("RMS_MIGRATION_INCOMPLETE");
        }
    }

    private function gst_document_schema_migrations() {
        require_once __DIR__ . '/../core/GstDocumentMigrations.php';
        $tableMigrator = new TableMigrator($this->database);
        GstDocumentMigrations::apply($tableMigrator->pdo());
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

        // If SL_NO is currently TEXT, we modify it to its expected definition
        $slNoType = $tableMigrator->getColumnType($table, 'SL_NO');
        if ($slNoType && (strtolower($slNoType) === 'text' || strtolower($slNoType) === 'varchar')) {
            // Convert empty string/NULL values to 0 before altering type to BIGINT
            try {
                $tableMigrator->exec("UPDATE `$table` SET `SL_NO` = '0' WHERE `SL_NO` = '' OR `SL_NO` IS NULL");
            } catch (Exception $e) {
                
            }

            $tableMigrator->modifyColumn($table, 'SL_NO', $expectedColumns['SL_NO']);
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

    private function plans() {

        $table = tableName::PLANS;
        $expectedColumns = TableColumns::plansColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_plans_code", "CODE");
    }

    private function plan_modules() {

        $table = tableName::PLAN_MODULES;
        $expectedColumns = TableColumns::planModulesColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_plan_modules_plan", "PLAN_ID");
        $tableMigrator->addIndex($table, "idx_plan_modules_module", "MODULE_CODE");
    }

    private function plan_limits() {

        $table = tableName::PLAN_LIMITS;
        $expectedColumns = TableColumns::planLimitsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_plan_limits_plan", "PLAN_ID");
    }

    private function company_subscriptions() {

        $table = tableName::COMPANY_SUBSCRIPTIONS;
        $expectedColumns = TableColumns::companySubscriptionsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_company_subscriptions_company", "COMPANY_ID");
    }

    private function company_module_subscriptions() {

        $table = tableName::COMPANY_MODULE_SUBSCRIPTIONS;
        $expectedColumns = TableColumns::companyModuleSubscriptionsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_company_module_subscriptions_company", "COMPANY_ID");
        $tableMigrator->addIndex($table, "idx_company_module_subscriptions_module", "MODULE_CODE");
    }

    private function usage_counters() {

        $table = tableName::USAGE_COUNTERS;
        $expectedColumns = TableColumns::usageCountersColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_usage_counters_company_key_period", "COMPANY_ID, LIMIT_KEY, PERIOD_MONTH, PERIOD_YEAR");
    }

    private function billing_invoices() {

        $table = tableName::BILLING_INVOICES;
        $expectedColumns = TableColumns::billingInvoicesColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_billing_invoices_company", "COMPANY_ID");
    }

    private function payments() {

        $table = tableName::PAYMENTS;
        $expectedColumns = TableColumns::paymentsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_payments_company", "COMPANY_ID");
    }

    private function upgrade_requests() {

        $table = tableName::UPGRADE_REQUESTS;
        $expectedColumns = TableColumns::upgradeRequestsColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_upgrade_requests_company_status", "COMPANY_ID, STATUS");
        $this->seed_billing_defaults();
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

    private function upi_payment() {
        $table = tableName::UPI_PAYMENT;
        $expectedColumns = TableColumns::upiPaymentColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_upi_payment_txn_id", "TRANSACTION_ID");
        $tableMigrator->addIndex($table, "idx_upi_payment_utr_no", "UTR_NO");
        $tableMigrator->addIndex($table, "idx_upi_payment_order_id", "ORDER_ID");
        $tableMigrator->addIndex($table, "idx_upi_payment_status", "STATUS");
        $tableMigrator->addIndex($table, "idx_upi_payment_app_package", "APP_PACKAGE");
        $tableMigrator->addIndex($table, "idx_upi_payment_app_name", "APP_NAME");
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

    private function rms_table_change_logs() {

        $table = tableName::RMS_TABLE_CHANGE_LOGS;
        $expectedColumns = TableColumns::rmsTableChangeLogsColumns;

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

    private function email_templates() {

        $table = tableName::EMAIL_TEMPLATES;
        $expectedColumns = TableColumns::emailTemplatesColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
        $tableMigrator->addIndex($table, "idx_email_templates_app_code", "APP_CODE");
        $tableMigrator->addIndex($table, "idx_email_templates_code", "TEMPLATE_CODE");
        $tableMigrator->addIndex($table, "idx_email_templates_status", "STATUS");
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

    private function window_config() {

        $table = tableName::WINDOW_CONFIG;
        $expectedColumns = TableColumns::windowConfigColumns;

        $tableMigrator = new TableMigrator($this->database);

        if (!$tableMigrator->tableExists($table)) {
            $tableMigrator->createTable($table, $expectedColumns);
        }

        $tableMigrator->syncColumns($table, $expectedColumns);
    }

    private function seed_billing_defaults() {
        if (!class_exists("BillingDefaults")) {
            throw new RuntimeException("BillingDefaults class is not loaded");
        }

        $companyId = $this->migration_company_id();
        $result = BillingDefaults::seed($this->database, $this->userId, FALSE, $companyId);
        if (intval(isset($result["SUCCESS"]) ? $result["SUCCESS"] : 0) <= 0) {
            $message = $this->billing_seed_message($result);
            throw new RuntimeException($message);
        }

        if (!$this->billing_defaults_ready()) {
            $result = BillingDefaults::seed($this->database, $this->userId, TRUE, $companyId);
            if (intval(isset($result["SUCCESS"]) ? $result["SUCCESS"] : 0) <= 0) {
                $message = $this->billing_seed_message($result);
                throw new RuntimeException($message);
            }
        }

        if ($this->active_billing_row_count(tableName::PLANS) <= 0) {
            throw new RuntimeException("Default plans were not inserted");
        }
        if ($this->active_billing_row_count(tableName::PLAN_MODULES) <= 0) {
            throw new RuntimeException("Default plan modules were not inserted");
        }
        if ($this->active_billing_row_count(tableName::PLAN_LIMITS) <= 0) {
            throw new RuntimeException("Default plan limits were not inserted");
        }
    }

    private function billing_defaults_ready() {
        return $this->active_billing_row_count(tableName::PLANS) > 0 && $this->active_billing_row_count(tableName::PLAN_MODULES) > 0 && $this->active_billing_row_count(tableName::PLAN_LIMITS) > 0;
    }

    private function billing_seed_message($result) {
        $message = isset($result["MASSAGE"]) ? $result["MASSAGE"] : "DEFAULT_PLAN_SEED_FAILED";
        if (isset($result["ERRORS"]) && is_array($result["ERRORS"]) && count($result["ERRORS"]) > 0) {
            $message .= ": " . implode(" | ", $result["ERRORS"]);
        }

        $counts = [];
        foreach (["ACTIVE_PLANS", "ACTIVE_PLAN_MODULES", "ACTIVE_PLAN_LIMITS"] as $key) {
            if (isset($result[$key])) {
                $counts[] = $key . "=" . intval($result[$key]);
            }
        }
        if (count($counts) > 0) {
            $message .= " (" . implode(", ", $counts) . ")";
        }

        return $message;
    }

    private function migration_company_id() {
        if (intval($this->companyId) > 0) {
            return intval($this->companyId);
        }

        try {
            if (!is_array($this->database) || empty($this->database["DATABASE_NAME"])) {
                return 0;
            }
            $db = new DbCompanyLoader(Config::getServerDb());
            $company = $db->select(["ID"], tableName::SV_T_COMPANY)
                    ->where(["DATABASE_NAME" => $this->database["DATABASE_NAME"], "IS_ACTIVE" => 1])
                    ->fetchRow();
            if ($company) {
                $this->companyId = intval($company["ID"]);
            }
        } catch (\Throwable $e) {
            return 0;
        }

        return intval($this->companyId);
    }

    private function active_billing_row_count($table) {
        try {
            $migrator = new TableMigrator($this->database);
            if (!$migrator->tableExists($table)) {
                return 0;
            }
            $db = new DbCompanyLoader($this->database);
            $row = $db->select(["COUNT(*) AS TOTAL"], $table)
                    ->where(["IS_ACTIVE" => 1])
                    ->fetchRow();
            return $row ? intval($row["TOTAL"]) : 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function seed_default_plans() {
        $plans = [
                ["CODE" => "FREE", "NAME" => "Free", "DESCRIPTION" => "Limited free access for small teams and trials", "MONTHLY_PRICE" => 0, "YEARLY_PRICE" => 0, "DISPLAY_ORDER" => 1],
                ["CODE" => "STARTER", "NAME" => "Starter", "DESCRIPTION" => "Core sales, purchase, inventory and accounting", "MONTHLY_PRICE" => 499, "YEARLY_PRICE" => 4990, "DISPLAY_ORDER" => 2],
                ["CODE" => "PROFESSIONAL", "NAME" => "Professional", "DESCRIPTION" => "Starter plus POS, CRM and advanced reports", "MONTHLY_PRICE" => 999, "YEARLY_PRICE" => 9990, "DISPLAY_ORDER" => 3],
                ["CODE" => "ENTERPRISE", "NAME" => "Enterprise", "DESCRIPTION" => "All modules with advanced controls and add-ons", "MONTHLY_PRICE" => 1999, "YEARLY_PRICE" => 19990, "DISPLAY_ORDER" => 4]
        ];

        $db = new DbCompanyLoader($this->database);
        $save = new DbCompanySave($this->database);
        foreach ($plans as $plan) {
            $exists = $db->select(["ID"], tableName::PLANS)->where(["CODE" => $plan["CODE"]])->fetchRow();
            if (!$exists) {
                $plan["CREATE_ON"] = Dates::get_current_millis();
                $save->set_table(tableName::PLANS)->set_columns($plan)->insert();
            }
        }
    }

    private function seed_default_plan_modules() {
        $db = new DbCompanyLoader($this->database);
        $plans = $db->select(["ID", "CODE"], tableName::PLANS)->where(["IS_ACTIVE" => 1])->fetchAll();
        if (!is_array($plans)) {
            return;
        }

        $moduleMap = [
            "FREE" => [Module::ACCOUNTING, Module::INVOICE, Module::SALES, Module::PURCHASE, Module::INVENTORY, Module::RETURNS, Module::CHALLAN, Module::QUOTATION, Module::LAUNDRY],
            "STARTER" => [Module::ACCOUNTING, Module::INVOICE, Module::SALES, Module::PURCHASE, Module::INVENTORY, Module::RETURNS, Module::CHALLAN, Module::QUOTATION, Module::STOCK_ADJUSTMENT],
            "PROFESSIONAL" => [Module::ACCOUNTING, Module::INVOICE, Module::POS, Module::CRM, Module::SALES, Module::PURCHASE, Module::INVENTORY, Module::RETURNS, Module::ORDER, Module::CHALLAN, Module::TABLE_ORDER, Module::QUOTATION, Module::FREE_WHATSAPP, Module::STOCK_ADJUSTMENT],
            "ENTERPRISE" => [Module::ACCOUNTING, Module::INVOICE, Module::POS, Module::EXPENSES, Module::CRM, Module::SALES, Module::SUBSCRIPTIONS, Module::RENTAL, Module::INVENTORY, Module::MANUFACTURING, Module::PURCHASE, Module::MAINTENANCE, Module::DESK, Module::RETURNS, Module::ORDER, Module::CHALLAN, Module::TABLE_ORDER, Module::QUOTATION, Module::EWAYBILL, Module::EINVOICE, Module::FREE_WHATSAPP, Module::ROOM_BOOKING, Module::OPTICAL, Module::AI_IMAPORT, Module::STOCK_ADJUSTMENT, Module::HR_PAYROLL, Module::LAUNDRY]
        ];

        $save = new DbCompanySave($this->database);
        foreach ($plans as $plan) {
            $code = strtoupper($plan["CODE"]);
            if (!isset($moduleMap[$code])) {
                continue;
            }
            foreach ($moduleMap[$code] as $moduleCode) {
                $exists = $db->select(["ID"], tableName::PLAN_MODULES)
                        ->where(["PLAN_ID" => $plan["ID"], "MODULE_CODE" => $moduleCode])
                        ->fetchRow();
                if (!$exists) {
                    $save->set_table(tableName::PLAN_MODULES)
                            ->set_columns([
                                "PLAN_ID" => $plan["ID"],
                                "MODULE_CODE" => $moduleCode,
                                "IS_ENABLED" => 1,
                                "CREATE_ON" => Dates::get_current_millis()
                            ])
                            ->insert();
                }
            }
        }
    }

    private function seed_default_plan_limits() {
        $db = new DbCompanyLoader($this->database);
        $plans = $db->select(["ID", "CODE"], tableName::PLANS)->where(["IS_ACTIVE" => 1])->fetchAll();
        if (!is_array($plans)) {
            return;
        }

        $limitMap = [
            "FREE" => [
                Entitlement::LIMIT_SALES_INVOICE_MONTHLY => 50,
                Entitlement::LIMIT_PURCHASE_INVOICE_MONTHLY => 20,
                Entitlement::LIMIT_PRODUCTS_TOTAL => 100,
                Entitlement::LIMIT_LEDGERS_TOTAL => 100,
                Entitlement::LIMIT_USERS_TOTAL => 1,
                Entitlement::LIMIT_WHATSAPP_MONTHLY => 10,
                Entitlement::LIMIT_AI_IMPORT_MONTHLY => 0
            ],
            "STARTER" => [
                Entitlement::LIMIT_SALES_INVOICE_MONTHLY => 500,
                Entitlement::LIMIT_PURCHASE_INVOICE_MONTHLY => 250,
                Entitlement::LIMIT_PRODUCTS_TOTAL => 2000,
                Entitlement::LIMIT_LEDGERS_TOTAL => 2000,
                Entitlement::LIMIT_USERS_TOTAL => 3,
                Entitlement::LIMIT_WHATSAPP_MONTHLY => 100,
                Entitlement::LIMIT_AI_IMPORT_MONTHLY => 0
            ],
            "PROFESSIONAL" => [
                Entitlement::LIMIT_SALES_INVOICE_MONTHLY => 3000,
                Entitlement::LIMIT_PURCHASE_INVOICE_MONTHLY => 1500,
                Entitlement::LIMIT_PRODUCTS_TOTAL => 10000,
                Entitlement::LIMIT_LEDGERS_TOTAL => 10000,
                Entitlement::LIMIT_USERS_TOTAL => 10,
                Entitlement::LIMIT_WHATSAPP_MONTHLY => 1000,
                Entitlement::LIMIT_AI_IMPORT_MONTHLY => 100
            ],
            "ENTERPRISE" => [
                Entitlement::LIMIT_SALES_INVOICE_MONTHLY => -1,
                Entitlement::LIMIT_PURCHASE_INVOICE_MONTHLY => -1,
                Entitlement::LIMIT_PRODUCTS_TOTAL => -1,
                Entitlement::LIMIT_LEDGERS_TOTAL => -1,
                Entitlement::LIMIT_USERS_TOTAL => -1,
                Entitlement::LIMIT_WHATSAPP_MONTHLY => -1,
                Entitlement::LIMIT_AI_IMPORT_MONTHLY => -1
            ]
        ];

        $save = new DbCompanySave($this->database);
        foreach ($plans as $plan) {
            $code = strtoupper($plan["CODE"]);
            if (!isset($limitMap[$code])) {
                continue;
            }
            foreach ($limitMap[$code] as $limitKey => $limitValue) {
                $exists = $db->select(["ID"], tableName::PLAN_LIMITS)
                        ->where(["PLAN_ID" => $plan["ID"], "LIMIT_KEY" => $limitKey])
                        ->fetchRow();
                if (!$exists) {
                    $save->set_table(tableName::PLAN_LIMITS)
                            ->set_columns([
                                "PLAN_ID" => $plan["ID"],
                                "LIMIT_KEY" => $limitKey,
                                "LIMIT_VALUE" => $limitValue,
                                "CREATE_ON" => Dates::get_current_millis()
                            ])
                            ->insert();
                }
            }
        }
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

    public function sync_inv_voucher_types_data() {
        $isApiCall = false;
        if (!$this->database) {
            $isApiCall = true;
            Session::apiHeader();
            $auth = new OpenAuth();
            if (!$auth->authCompany()) {
                echo json_encode(["SUCCESS" => -1, "MASSAGE" => "UNAUTHORIZED"]);
                return;
            }
            $this->database = $auth->getDatabase();
            $this->companyId = intval($auth->getId());
        }

        $table_name = tableName::INV_VOUCHER_TYPES;
        $db = new DbCompanyLoader(Config::getGlobalDatabase());
        $rows = $db->select([" * "], $table_name)->fetchAll();
        $synced = 0;

        if (count($rows) > 0) {
            try {
                $db1 = new DbCompanyLoader($this->database);
                $sv = new DbCompanySave($this->database);
                $ledger_db = new DbCompanyLoader($this->database);
                $ledger_list = $ledger_db->select(["ID", "UUID"], tableName::T_LEDGER_MASTER)->where(["IS_ACTIVE" => 1])->fetchAll();

                foreach ($rows as $row) {
                    $isExist = $db1->select(["ID", "UUID"], $table_name)
                            ->filter("UUID = ? OR CATEGORY_NAME = ?", [$row["UUID"], $row["CATEGORY_NAME"]])
                            ->fetchRow();
                    if ($isExist) {
                        if (empty($isExist["UUID"]) || $isExist["UUID"] !== $row["UUID"]) {
                            $sv->set_table($table_name)->set_columns(["UUID" => $row["UUID"]])->update(["ID" => $isExist["ID"]]);
                        }
                        $synced++;
                    } else {
                        if (!empty($ledger_list)) {
                            $row["PARTY_LEDGER_ID"] = $this->findLedgerByUuid($ledger_list, $row["PARTY_LEDGER_UUID"]);
                            $row["AC_LEDGER_ID"] = $this->findLedgerByUuid($ledger_list, $row["AC_LEDGER_UUID"]);
                            $row["CASH_LEDGER_ID"] = $this->findLedgerByUuid($ledger_list, $row["CASH_LEDGER_UUID"]);
                            $row["BANK_LEDGER_ID"] = $this->findLedgerByUuid($ledger_list, $row["BANK_LEDGER_UUID"]);
                            $row["GIFT_CARD_LEDGER_ID"] = $this->findLedgerByUuid($ledger_list, $row["GIFT_CARD_LEDGER_UUID"]);
                            $row["VAT_LEDGER_ID"] = $this->findLedgerByUuid($ledger_list, $row["VAT_LEDGER_UUID"]);
                            $row["GST_LEDGER_ID"] = $this->findLedgerByUuid($ledger_list, $row["GST_LEDGER_UUID"]);
                            $row["CESS_LEDGER_ID"] = $this->findLedgerByUuid($ledger_list, $row["CESS_LEDGER_UUID"]);
                            $row["ADV_LEDGER_ID"] = $this->findLedgerByUuid($ledger_list, $row["ADV_LEDGER_UUID"]);
                            $row["TPF_LEDGER_ID"] = $this->findLedgerByUuid($ledger_list, $row["TPF_LEDGER_UUID"]);
                            $row["TCS_LEDGER_ID"] = $this->findLedgerByUuid($ledger_list, $row["TCS_LEDGER_UUID"]);
                            $row["COUNCIL_LEDGER_ID"] = $this->findLedgerByUuid($ledger_list, $row["COUNCIL_LEDGER_UUID"]);
                            $row["REBATE_LEDGER_ID"] = $this->findLedgerByUuid($ledger_list, $row["REBATE_LEDGER_UUID"]);
                            $row["EXTRA_CHARGE_LEDGER_ID"] = $this->findLedgerByUuid($ledger_list, $row["EXTRA_CHARGE_LEDGER_UUID"]);
                            $row["DELIVERY_LEDGER_ID"] = $this->findLedgerByUuid($ledger_list, $row["DELIVERY_LEDGER_UUID"]);
                            $row["ADJUSTMENT_LEDGER_ID"] = $this->findLedgerByUuid($ledger_list, $row["ADJUSTMENT_LEDGER_UUID"]);
                            $row["ROUND_OFF_LEDGER_ID"] = $this->findLedgerByUuid($ledger_list, $row["ROUND_OFF_LEDGER_UUID"]);
                            $row["DISCOUNT_LEDGER_ID"] = $this->findLedgerByUuid($ledger_list, $row["DISCOUNT_LEDGER_UUID"]);
                        }
                        unset($row["ID"]);
                        $save_id = $sv->set_table($table_name)->set_columns($row)->insert();
                        if ($save_id > 0) {
                            $synced++;
                        }
                    }
                }
            } catch (\Throwable $e) {
                $this->errors[] = "Synchronization of $table_name failed: " . $e->getMessage();
            }
        }

        if ($isApiCall) {
            echo json_encode([
                "SUCCESS" => $synced,
                "MASSAGE" => ($synced > 0 || count($rows) === 0) ? "TXN_SUCCESS" : "TXN_FAILED",
                "COUNT" => $synced,
                "TOTAL" => count($rows)
            ]);
        }
    }

    private function findLedgerByUuid($ledgerList, $value) {
        if (!empty($value) && is_array($ledgerList)) {
            foreach ($ledgerList as $item) {
                if (isset($item['UUID']) && $item['UUID'] === $value) {
                    return $item['ID'];
                }
            }
        }
        return 0;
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
        try {
            Module::sync_modules($this->database, 1);
        } catch (\Throwable $e) {
            $this->errors[] = "Synchronization of " . tableName::MODULES . " failed: " . $e->getMessage();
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

    private function ensure_godown_setting_enabled() {
        $table_name = tableName::COMPANY_SETTINGS;
        try {
            $db = new DbCompanyLoader($this->database);
            $sv = new DbCompanySave($this->database);

            $row = $db->select(["ID", "SETTING_VALUE"], $table_name)
                      ->where(["CODE" => settings::GODOWN])
                      ->fetchRow();

            if ($row && isset($row["ID"])) {
                // Setting already exists; preserve user's configuration, do NOT force overwrite
            } else {
                $sv->set_table($table_name)
                   ->set_columns([
                       "APP" => "MAIN",
                       "MODULE_NAME" => "Inventory",
                       "MODULE_ID" => "2b812ae9-e9ee-11ef-b350-40ebd87ce1f5",
                       "SL" => 2,
                       "CODE" => settings::GODOWN,
                       "SETTING_NAME" => "Manage Godown",
                       "SETTING_DESCRIPTION" => "Manage Multiple Godown",
                       "SETTING_VALUE" => 0, // Default DISABLED as required!
                       "IS_ACTIVE" => 1
                   ])->insert();
            }

            // Ensure Default Main Location Godown (ID=1) exists
            $godownTable = tableName::INVENTORY_GODOWN;
            $godown = $db->select(["ID"], $godownTable)->where(["ID" => 1])->fetchRow();
            if (!$godown) {
                $now = time() * 1000;
                $sv->set_table($godownTable)
                   ->set_columns([
                       "ID" => 1,
                       "GODOWN_NAME" => "Main Location",
                       "DESCRIPTION" => "Default Main Location",
                       "IS_ACTIVE" => 1,
                       "CREATE_ON" => $now,
                       "CREATE_BY" => 1
                   ])->insert();
            }
        } catch (\Throwable $e) {
            $this->errors[] = "Failed to enable godown setting: " . $e->getMessage();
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
