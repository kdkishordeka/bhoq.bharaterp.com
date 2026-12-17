<?php

require_once __DIR__ . '/../core/SaleInvoiceQuantity.php';

class print_action extends Controller {

    private $database = null;

    public function index() {
        
    }

    public function sale($cuuid, $uuid) {

        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);

        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($cuuid);
        $this->database = $auth->getDatabase();

        if ($isAuth) {
            $company = $auth->getResult();

            $db = new DbCompanyLoader($this->database);
            $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)->filter("UUID = ? AND IS_ACTIVE = ?", [$uuid, 1])->fetchRow();
            if (!$master) {
                http_response_code(404);
                return;
            }
            $moduleType = $this->printedSaleModule($master);

            $db2 = new DbCompanyLoader($this->database);
            $ledger = $db2->select([" * "], tableName::T_LEDGER_MASTER)->where(["ID" => $master["LEDGER_ID"]])->fetchRow();

            $db1 = new DbCompanyLoader($this->database);
            $items = $db1->select([" * "], tableName::V_INV_VOUCHER_ITEM)->filter("MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = ?", [$master["ID"], $moduleType, 1])->fetchAll();

            $db3 = new DbCompanyLoader($this->database);
            $tex_summary = $db3->select(["MASTER_ID", "MODULE_TYPE", "GST_PERCENTAGE", "SUM(TOTAL_AMOUNT_EXCL_TAX) AS TAXABLE", "SUM(TOTAL_TAX_AMOUNT) AS TAX_AMOUNT"], tableName::V_INV_VOUCHER_ITEM)
                    ->filter("MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = ?", [$master["ID"], $moduleType, 1])
                    ->groupBy("GST_PERCENTAGE")
                    ->fetchAll();

            $current_invoice = system_settings::getSetting(system_settings::SALE_INVOICE);
            $this->load_data("print_format/sale/" . $current_invoice, [
                "company" => $company,
                "master" => $master,
                "items" => $items,
                "ledger" => $ledger,
                "tex_summary" => $tex_summary,
                "browser_print" => true
            ]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    private function printedSaleModule(array $master) {
        return isset($master['VCH_TYPE'], $master['REF_TYPE']) && $master['VCH_TYPE'] === voucherNames::SALE_RETURN
            && $master['REF_TYPE'] === 'SALE LINE RETURN'
            ? voucherNames::SALE_RETURN
            : voucherNames::SALE;
    }

    public function pos($cuuid, $uuid) {

        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);

        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($cuuid);
        $this->database = $auth->getDatabase();

        if ($isAuth) {
            $company = $auth->getResult();

            $db = new DbCompanyLoader($this->database);
            $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)->filter("UUID = ? AND IS_ACTIVE = ?", [$uuid, 1])->fetchRow();

            $db2 = new DbCompanyLoader($this->database);
            $ledger = $db2->select([" * "], tableName::T_LEDGER_MASTER)->where(["ID" => $master["LEDGER_ID"]])->fetchRow();

            $db1 = new DbCompanyLoader($this->database);
            $items = $db1->select([" * "], tableName::V_INV_VOUCHER_ITEM)->filter("MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = ?", [$master["ID"], "SALE", 1])->fetchAll();

            $db3 = new DbCompanyLoader($this->database);
            $tex_summary = $db3->select(["MASTER_ID", "MODULE_TYPE", "GST_PERCENTAGE", "SUM(TOTAL_AMOUNT_EXCL_TAX) AS TAXABLE", "SUM(TOTAL_TAX_AMOUNT) AS TAX_AMOUNT"], tableName::V_INV_VOUCHER_ITEM)
                    ->filter("MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = ?", [$master["ID"], "SALE", 1])
                    ->groupBy("GST_PERCENTAGE")
                    ->fetchAll();

            $current_invoice = system_settings::getSetting(system_settings::POS_INVOICE);
            $this->load_data("print_format/pos/" . $current_invoice, ["company" => $company, "master" => $master, "items" => $items, 'ledger' => $ledger, "tex_summary" => $tex_summary]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function godown_transfer($cuuid, $uuid) {
        if (!Session::is_login()) {
            header("Location: /user/signin");
            exit();
        }
        if (!UserSettings::canRead(UserSettings::GODOWN_TRANSFER_PRINT)) {
            echo "No permission to print godown transfer";
            return;
        }

        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($cuuid);
        $this->database = $auth->getDatabase();

        if ($isAuth) {
            $company = $auth->getResult();

            $db = new DbCompanyLoader($this->database);
            $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("UUID = ? AND VCH_TYPE = ? AND IS_ACTIVE = ?", [$uuid, voucherNames::GODOWN_TRANSFER, 1])
                    ->fetchRow();

            if (!$master) {
                echo "Godown transfer not found";
                return;
            }

            $db1 = new DbCompanyLoader($this->database);
            $items = $db1->select([" * "], tableName::T_INV_VOUCHER)
                    ->filter("MASTER_ID = ? AND VCH_TYPE = ? AND VOUCHER_GROUP = ? AND IS_ACTIVE = ?", [$master["ID"], voucherNames::GODOWN_TRANSFER, voucherGroup::TRANSFER_OUT, 1])
                    ->fetchAll();

            $db2 = new DbCompanyLoader($this->database);
            $fromGodown = $db2->select([" * "], tableName::T_INVENTORY_GODOWN)
                    ->where(["ID" => $master["GODOWN_ID_OUT"]])
                    ->fetchRow();

            $db3 = new DbCompanyLoader($this->database);
            $toGodown = $db3->select([" * "], tableName::T_INVENTORY_GODOWN)
                    ->where(["ID" => $master["GODOWN_ID_IN"]])
                    ->fetchRow();

            $this->load_data("print_format/godown_transfer/slip", [
                "company" => $company,
                "master" => $master,
                "items" => $items ? $items : [],
                "from_godown" => $fromGodown ? $fromGodown : [],
                "to_godown" => $toGodown ? $toGodown : []
            ]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function stock_adj_in($cuuid, $uuid) {
        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($cuuid);
        $this->database = $auth->getDatabase();

        if ($isAuth) {
            $company = $auth->getResult();

            $db = new DbCompanyLoader($this->database);
            $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("UUID = ? AND VCH_TYPE = ? AND IS_ACTIVE = ?", [$uuid, voucherNames::STOCK_ADJUSTMENT_IN, 1])
                    ->fetchRow();

            if (!$master) {
                echo "Stock adjustment in voucher not found";
                return;
            }

            $ledger = $db->select([" * "], tableName::T_LEDGER_MASTER)
                    ->where(["ID" => $master["LEDGER_ID"]])
                    ->fetchRow();

            $items = $db->select([" * "], tableName::V_INV_VOUCHER_ITEM)
                    ->filter("MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = ?", [$master["ID"], voucherNames::STOCK_ADJUSTMENT_IN, 1])
                    ->fetchAll();

            $this->load_data("print_format/stock_adj_in/slip", [
                "company" => $company,
                "master" => $master,
                "items" => $items ? $items : [],
                "ledger" => $ledger ? $ledger : []
            ]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function purchase($cuuid, $uuid) {

        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($cuuid);
        $this->database = $auth->getDatabase();

        if ($isAuth) {
            $company = $auth->getResult();

            $db = new DbCompanyLoader($this->database);
            $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)->filter("UUID = ? AND IS_ACTIVE = ?", [$uuid, 1])->fetchRow();

            $db2 = new DbCompanyLoader($this->database);
            $ledger = $db2->select([" * "], tableName::T_LEDGER_MASTER)->where(["ID" => $master["LEDGER_ID"]])->fetchRow();

            $db1 = new DbCompanyLoader($this->database);
            $items = $db1->select([" * "], tableName::V_INV_VOUCHER_ITEM)->filter("MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = ?", [$master["ID"], "PURCHASE", 1])->fetchAll();

            $db3 = new DbCompanyLoader($this->database);
            $tex_summary = $db3->select(["MASTER_ID", "MODULE_TYPE", "GST_PERCENTAGE", "SUM(TOTAL_AMOUNT_EXCL_TAX) AS TAXABLE", "SUM(TOTAL_TAX_AMOUNT) AS TAX_AMOUNT"], tableName::V_INV_VOUCHER_ITEM)
                    ->filter("MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = ?", [$master["ID"], "PURCHASE", 1])
                    ->groupBy("GST_PERCENTAGE")
                    ->fetchAll();

            $current_invoice = system_settings::getSetting(system_settings::PURCHASE_INVOICE);
            $this->load_data("print_format/purchase/" . $current_invoice, ["company" => $company, "master" => $master, "items" => $items, 'ledger' => $ledger, "tex_summary" => $tex_summary]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function purchase_order($cuuid, $uuid) {

        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($cuuid);
        $this->database = $auth->getDatabase();

        if ($isAuth) {
            $company = $auth->getResult();

            $db = new DbCompanyLoader($this->database);
            $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)->filter("UUID = ? AND IS_ACTIVE = ?", [$uuid, 1])->fetchRow();

            $db2 = new DbCompanyLoader($this->database);
            $ledger = $db2->select([" * "], tableName::T_LEDGER_MASTER)->where(["ID" => $master["LEDGER_ID"]])->fetchRow();

            $db1 = new DbCompanyLoader($this->database);
            $items = $db1->select([" * "], tableName::V_INV_VOUCHER_ITEM)->filter("MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = ?", [$master["ID"], "PURCHASE ORDER", 1])->fetchAll();

            $db3 = new DbCompanyLoader($this->database);
            $tex_summary = $db3->select(["MASTER_ID", "MODULE_TYPE", "GST_PERCENTAGE", "SUM(TOTAL_AMOUNT_EXCL_TAX) AS TAXABLE", "SUM(TOTAL_TAX_AMOUNT) AS TAX_AMOUNT"], tableName::V_INV_VOUCHER_ITEM)
                    ->filter("MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = ?", [$master["ID"], "PURCHASE ORDER", 1])
                    ->groupBy("GST_PERCENTAGE")
                    ->fetchAll();

            $current_invoice = system_settings::getSetting(system_settings::PURCHASE_ORDER_INVOICE);
            $this->load_data("print_format/purchase_order/" . $current_invoice, ["company" => $company, "master" => $master, "items" => $items, 'ledger' => $ledger, "tex_summary" => $tex_summary]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function receipt($cuuid, $uuid) {

        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);

        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($cuuid);
        $this->database = $auth->getDatabase();

        if ($isAuth) {
            $company = $auth->getResult();

            $db = new DbCompanyLoader($this->database);
            $master = $db->select([" * "], tableName::V_AC_VOUCHER)->filter("UUID = ? AND IS_ACTIVE = ?", [$uuid, 1])->fetchRow();

            $current_invoice = system_settings::getSetting(system_settings::RECEIPT_FORMAT);
            $this->load_data("print_format/receipt/" . $current_invoice, ["company" => $company, "master" => $master]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function payment($cuuid, $uuid) {

        ini_set('display_errors', 1);
        ini_set('display_startup_errors', 1);
        error_reporting(E_ALL);

        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($cuuid);
        $this->database = $auth->getDatabase();

        if ($isAuth) {
            $company = $auth->getResult();

            $db = new DbCompanyLoader($this->database);
            $master = $db->select([" * "], tableName::V_AC_VOUCHER)->filter("UUID = ? AND IS_ACTIVE = ?", [$uuid, 1])->fetchRow();

            $current_invoice = system_settings::getSetting(system_settings::PAYMENT_FORMAT);
            $this->load_data("print_format/payment/" . $current_invoice, ["company" => $company, "master" => $master]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function pos_invoice($cuuid, $uuid) {
        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($cuuid);
        $this->database = $auth->getDatabase();

        if ($isAuth) {
            $company = $auth->getResult();

            $db = new DbCompanyLoader($this->database);
            $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)->filter("UUID = ? AND IS_ACTIVE = ?", [$uuid, 1])->fetchRow();

            $db1 = new DbCompanyLoader($this->database);
            $items = $db1->select([" * "], tableName::V_INV_VOUCHER_ITEM)->filter("MASTER_ID = ? AND IS_ACTIVE = ?", [$master["ID"], 1])->fetchAll();

            $this->load_data("print_format/sale_pos_invoice", ["company" => $company, "master" => $master, "items" => $items]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function invoice_pdf($cuuid, $uuid, $size = '88mm') {
        // Load company and invoice data
        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($cuuid);
        $this->database = $auth->getDatabase();

        if (!$isAuth) {
            header("Location: /user/signin");
            exit();
        }

        $company = $auth->getResult();

        $db = new DbCompanyLoader($this->database);
        $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                ->filter("UUID = ? AND IS_ACTIVE = ?", [$uuid, 1])
                ->fetchRow();
        if (!$master) {
            http_response_code(404);
            return;
        }
        $moduleType = $this->printedSaleModule($master);

        $db1 = new DbCompanyLoader($this->database);
        $items = $db1->select([" * "], tableName::V_INV_VOUCHER_ITEM)
                ->filter("MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = ?", [$master["ID"], $moduleType, 1])
                ->fetchAll();

        $db2 = new DbCompanyLoader($this->database);
        $ledger = $db2->select([" * "], tableName::T_LEDGER_MASTER)->where(["ID" => $master["LEDGER_ID"]])->fetchRow();
        $db3 = new DbCompanyLoader($this->database);
        $tex_summary = $db3->select(["MASTER_ID", "MODULE_TYPE", "GST_PERCENTAGE", "SUM(TOTAL_AMOUNT_EXCL_TAX) AS TAXABLE", "SUM(TOTAL_TAX_AMOUNT) AS TAX_AMOUNT"], tableName::V_INV_VOUCHER_ITEM)
                ->filter("MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = ?", [$master["ID"], $moduleType, 1])
                ->groupBy("GST_PERCENTAGE")
                ->fetchAll();
        $current_invoice = system_settings::getSetting(system_settings::SALE_INVOICE);

        // Start output buffering to capture HTML
        ob_start();
        $this->load_data("print_format/sale/" . $current_invoice, [
            "company" => $company,
            "master" => $master,
            "items" => $items,
            "ledger" => $ledger,
            "tex_summary" => $tex_summary
        ]);
        $html = ob_get_clean();

        // Paper size config
        $customSizes = [
            '88mm' => [88, 210],
            '58mm' => [58, 210],
            'label' => [100, 150],
            'A4' => 'A4',
            'A5' => 'A5',
        ];

        $format = isset($customSizes[$size]) ? $customSizes[$size] : 'A4';

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => $format,
            'margin_left' => 0,
            'margin_right' => 0,
            'margin_top' => 0,
            'margin_bottom' => 0,
            'curlAllowUnsafeSslRequests' => true
        ]);

        // Optional CSS (you can remove this if not needed)
        // $stylesheet = @file_get_contents('https://appnew.uniqitech.com/print_assets/css/style.css');
        // if ($stylesheet !== false) {
        //     $mpdf->WriteHTML($stylesheet, \Mpdf\HTMLParserMode::HEADER_CSS);
        // }

        $mpdf->WriteHTML($html);
        $mpdf->Output("$uuid.pdf", 'I');
    }

//
//    public function invoice_pdf($cuuid, $uuid) {
//        $size = "88mm";
//
//        $customSizes = [
//            '88mm' => [88, 210],
//            '58mm' => [58, 210],
//            'label' => [100, 150],
//        ];
//
//        // Convert to array [width, height] in mm
//        $format = isset($customSizes[$size]) ? $customSizes[$size] : strtoupper($size);
//
//        $mpdf = new Mpdf([
//            'mode' => 'utf-8',
//            'format' => $format,
//            'margin_left' => 5,
//            'margin_right' => 5,
//            'margin_top' => 5,
//            'margin_bottom' => 5,
//            'curlAllowUnsafeSslRequests' => true
//        ]);
//
//        $css_url = 'https://appnew.uniqitech.com/print_assets/css/style.css';
//        $stylesheet = @file_get_contents($css_url);
//        if ($stylesheet !== false) {
//            $mpdf->WriteHTML($stylesheet, 1); // 1 = CSS mode
//        } else {
//            die("Could not load CSS from $css_url");
//        }
//        // Load HTML content
//        $url = "https://appnew.uniqitech.com/print_action/sale/$cuuid/$uuid";
//        $html = @file_get_contents($url);
//        if ($html === false) {
//            die("Could not load HTML content from $url");
//        }
//
//        $mpdf->WriteHTML($html);
//        $mpdf->Output("$uuid.pdf", 'I');
//    }

    public function barcode($cuuid) {
        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($cuuid);
        $this->database = $auth->getDatabase();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::V_BARCODE_PRINT)->where(["IS_ACTIVE" => 1])->fetchAll();
            $current_invoice = system_settings::getSetting(system_settings::BARCODE_FORMAT);
            $this->load_data("/print_format/barcode/" . $current_invoice, ["rows" => $rows]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function kot($cuuid, $uuid) {
        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($cuuid);
        $this->database = $auth->getDatabase();
        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $station = isset($_GET["station"]) ? strtoupper(trim($_GET["station"])) : "";
            $cancelledMode = isset($_GET["cancelled"]) && intval($_GET["cancelled"]) > 0;
            $cancelledItemId = isset($_GET["item_id"]) ? intval($_GET["item_id"]) : 0;
            $masterFilter = $cancelledMode ? ["UUID" => $uuid] : ["UUID" => $uuid, "IS_ACTIVE" => 1];
            $master = $db->select([" * "], "INV_VOUCHER_MASTER_ORDER")->where($masterFilter)->fetchRow();
            $items = [];
            $table = [];
            $waiter = [];
            $hotelFoodOrder = [];
            if ($master) {
                $hotelFoodOrder = $db->select([" * "], tableName::HOTEL_FOOD_ORDERS)
                        ->where(["KOT_MASTER_ID" => intval($master["ID"]), "IS_ACTIVE" => 1])
                        ->fetchRow();
                if ($cancelledMode) {
                    $cancelFilter = "MASTER_ID = ? AND MODULE_TYPE = ? AND IS_ACTIVE = ? AND CANCEL_REASON <> ?";
                    $cancelParams = array($master["ID"], "KOT", 0, "");
                    if ($cancelledItemId > 0) {
                        $cancelFilter .= " AND ID = ?";
                        $cancelParams[] = $cancelledItemId;
                    }
                    $items = $db->select([" * "], "INV_VOUCHER_ITEM_ORDER")
                            ->filter($cancelFilter, $cancelParams)
                            ->order("CANCELLED_ON", "DESC")
                            ->fetchAll();
                } else {
                    $items = $db->select([" * "], "INV_VOUCHER_ITEM_ORDER")->where(["MASTER_ID" => $master["ID"], "IS_ACTIVE" => 1])->fetchAll();
                }
                foreach ($items as $index => $item) {
                    $pricingId = isset($item["PRICING_ID"]) ? intval($item["PRICING_ID"]) : 0;
                    $itemId = isset($item["ITEM_ID"]) ? intval($item["ITEM_ID"]) : 0;
                    $stationMapping = $this->get_kot_station_mapping($pricingId, $itemId);
                    if ($stationMapping !== "") {
                        $items[$index]["KITCHEN_STATION"] = $stationMapping;
                    }
                    if ($pricingId > 0) {
                        $product = $db->select(["CATEGORY_NAME", "GROUP_NAME"], tableName::V_INVENTORY_MASTER)->where(["ID" => $pricingId])->fetchRow();
                        if ($product) {
                            $items[$index]["CATEGORY_NAME"] = isset($product["CATEGORY_NAME"]) ? $product["CATEGORY_NAME"] : "";
                            $items[$index]["GROUP_NAME"] = isset($product["GROUP_NAME"]) ? $product["GROUP_NAME"] : "";
                        }
                    }
                }
                if (in_array($station, array("KITCHEN", "BAR", "TANDOOR", "PACKING", "DESSERT"))) {
                    $items = $this->filter_kot_items_for_station($items, $station, $master);
                } else {
                    $station = "";
                }
                if ($master["TABLE_ID"] > 0) {
                    $table = $db->select([" * "], "TABLES")->where(["ID" => $master["TABLE_ID"]])->fetchRow();
                }
                if ($master["WAITER_ID"] > 0) {
                    $waiter = $db->select([" * "], "USERS")->where(["ID" => $master["WAITER_ID"]])->fetchRow();
                }
            }
            $company = $auth->getResult();

            $company["COMPANY_LOGO"] = system_settings::getCompanyLogo($db);
            $this->load_data("print_format/rms/kot", ["company" => $company, "master" => $master, "items" => $items, "table" => $table, "waiter" => $waiter, "hotelFoodOrder" => $hotelFoodOrder, "station" => $station, "cancelledMode" => $cancelledMode]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function order_token($cuuid, $uuid) {
        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($cuuid);
        $this->database = $auth->getDatabase();
        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $master = $db->select([" * "], tableName::INV_VOUCHER_MASTER_ORDER)->where(["UUID" => $uuid, "IS_ACTIVE" => 1])->fetchRow();
            $items = [];
            $table = [];
            $waiter = [];
            if ($master) {
                $items = $db->select([" * "], tableName::INV_VOUCHER_ITEM_ORDER)->where(["MASTER_ID" => $master["ID"], "IS_ACTIVE" => 1])->fetchAll();
                $items = is_array($items) ? $items : [];
                if (intval($master["TABLE_ID"]) > 0) {
                    $table = $db->select([" * "], tableName::TABLES)->where(["ID" => $master["TABLE_ID"]])->fetchRow();
                }
                if (intval($master["WAITER_ID"]) > 0) {
                    $waiter = $db->select([" * "], tableName::USERS)->where(["ID" => $master["WAITER_ID"]])->fetchRow();
                }
                $master["TOKEN_NO"] = $this->order_token_no($master);
            }
            $company = $auth->getResult();
            $company["COMPANY_LOGO"] = system_settings::getCompanyLogo($db);
            $this->load_data("print_format/rms/order_token", ["company" => $company, "master" => $master, "items" => $items, "table" => $table, "waiter" => $waiter]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function rms_pos($cuuid, $id) {
        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($cuuid);
        $this->database = $auth->getDatabase();
        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $master = $db->select([" * "], "INV_VOUCHER_MASTER")->where(["ID" => $id])->fetchRow();
            $items = [];
            $table = [];
            $waiter = [];
            $guestCount = 0;
            if ($master) {
                $items = $db->select([" * "], tableName::V_INV_VOUCHER_ITEM)->where(["MASTER_ID" => $master['ID'], "MODULE_TYPE" => "SALE", "IS_ACTIVE" => 1])->fetchAll();
                if (intval($master["TABLE_ID"]) > 0) {
                    $table = $db->select([" * "], "TABLES")->where(["ID" => $master["TABLE_ID"]])->fetchRow();
                }
                if (intval($master["WAITER_ID"]) > 0) {
                    $waiter = $db->select([" * "], "USERS")->where(["ID" => $master["WAITER_ID"]])->fetchRow();
                }
                $covers = $db->select(["IFNULL(SUM(GUEST_COUNT), 0) AS GUEST_COUNT"], "INV_VOUCHER_MASTER_ORDER")
                        ->where(["CONVERT_ID" => $master["ID"], "IS_ACTIVE" => 1])
                        ->fetchRow();
                $guestCount = $covers ? intval($covers["GUEST_COUNT"]) : 0;
            }
            $company = $auth->getResult();

            $company["COMPANY_LOGO"] = system_settings::getCompanyLogo($db);
            $this->load_data("print_format/rms/invoice", ["company" => $company, "master" => $master, "items" => $items, "table" => $table, "waiter" => $waiter, "guestCount" => $guestCount]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    private function filter_kot_items_for_station($items, $station, $master) {
        $mode = isset($master["DELIVERY_MODE"]) ? strtoupper(str_replace("-", "_", trim($master["DELIVERY_MODE"]))) : "";
        if ($station === "PACKING" && in_array($mode, array("TAKEAWAY", "DELIVERY"))) {
            return $items;
        }
        $filtered = array();
        foreach ($items as $item) {
            if ($this->kot_item_station($item) === $station) {
                $filtered[] = $item;
            }
        }
        return $filtered;
    }

    private function kot_item_station($item) {
        $mappedStation = isset($item["KITCHEN_STATION"]) ? strtoupper(trim($item["KITCHEN_STATION"])) : "";
        if (in_array($mappedStation, array("KITCHEN", "BAR", "TANDOOR", "PACKING", "DESSERT"))) {
            return $mappedStation;
        }
        $text = strtoupper(implode(" ", array(
            isset($item["CATEGORY_NAME"]) ? $item["CATEGORY_NAME"] : "",
            isset($item["GROUP_NAME"]) ? $item["GROUP_NAME"] : "",
            isset($item["ITEM_NAME"]) ? $item["ITEM_NAME"] : "",
            isset($item["DESCRIPTION"]) ? $item["DESCRIPTION"] : ""
        )));
        foreach (array("BAR", "BEVERAGE", "DRINK", "JUICE", "TEA", "COFFEE", "MOCKTAIL", "WATER", "SODA", "COLD DRINK", "LASSI", "SHAKE") as $keyword) {
            if (strpos($text, $keyword) !== false) {
                return "BAR";
            }
        }
        foreach (array("TANDOOR", "TIKKA", "NAAN", "ROTI", "KEBAB", "KABOB") as $keyword) {
            if (strpos($text, $keyword) !== false) {
                return "TANDOOR";
            }
        }
        foreach (array("DESSERT", "SWEET", "ICE CREAM", "CAKE", "PASTRY", "GULAB", "RASMALAI") as $keyword) {
            if (strpos($text, $keyword) !== false) {
                return "DESSERT";
            }
        }
        foreach (array("PARCEL", "PACKING", "PACKAGING") as $keyword) {
            if (strpos($text, $keyword) !== false) {
                return "PACKING";
            }
        }
        return "KITCHEN";
    }

    private function get_kot_station_mapping($pricingId, $itemId) {
        $migrator = new TableMigrator($this->database);
        if (!$migrator->tableExists(tableName::RMS_KITCHEN_STATIONS)) {
            return "";
        }
        $migrator->syncColumns(tableName::RMS_KITCHEN_STATIONS, TableColumns::rmsKitchenStationsColumns);
        $db = new DbCompanyLoader($this->database);
        $row = null;
        if (intval($pricingId) > 0) {
            $row = $db->select(array("STATION_CODE"), tableName::RMS_KITCHEN_STATIONS)->where(array("PRICING_ID" => intval($pricingId), "IS_ACTIVE" => 1))->fetchRow();
        }
        if (!$row && intval($itemId) > 0) {
            $row = $db->select(array("STATION_CODE"), tableName::RMS_KITCHEN_STATIONS)->where(array("ITEM_ID" => intval($itemId), "IS_ACTIVE" => 1))->fetchRow();
        }
        $station = $row ? strtoupper(trim($row["STATION_CODE"])) : "";
        return in_array($station, array("KITCHEN", "BAR", "TANDOOR", "PACKING", "DESSERT")) ? $station : "";
    }

    private function order_token_no($order) {
        $ref = isset($order["ORDER_REFF"]) ? strtoupper(trim($order["ORDER_REFF"])) : "";
        if ($ref !== "") {
            $ref = preg_replace('/[^A-Z0-9\-]/', '', $ref);
            if ($ref !== "") {
                return substr($ref, -8);
            }
        }
        $vchNo = isset($order["VCH_NO"]) ? strtoupper(trim($order["VCH_NO"])) : "";
        $digits = preg_replace('/\D+/', '', $vchNo);
        if ($digits !== "") {
            return substr($digits, -4);
        }
        return str_pad(strval(intval(isset($order["ID"]) ? $order["ID"] : 0)), 4, "0", STR_PAD_LEFT);
    }

}
