<?php

class inventory extends Controller {

    private $database = null;

    public function index() {
        
    }

    public function product_list() {
        if (Session::is_login()) {
            AccessGuard::requireModule(Module::INVENTORY);
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("PRODUCT_LIST");

            if (Session::isMobile()) {
                $this->load_data("/main/inventory/mobile/reports/product_list", ["report_config" => $data]);
            } else {
                $this->load_data("/main/inventory/reports/product_list", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function price_list() {
        if (Session::is_login()) {
            AccessGuard::requireModule(Module::INVENTORY);
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("PRICE_LIST");

            if (Session::isMobile()) {
                $this->load_data("/main/inventory/mobile/reports/price_list", ["report_config" => $data]);
            } else {
                $this->load_data("/main/inventory/reports/price_list", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function category_list() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("CATEGORY_LIST");

            if (Session::isMobile()) {
                $this->load_data("/main/inventory/mobile/category/reports/category", ["report_config" => $data]);
            } else {
                $this->load_data("/main/inventory/category/reports/category", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function sub_category_list() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("SUB_CATEGORY_LIST");

            if (Session::isMobile()) {
                $this->load_data("/main/inventory/mobile/category/reports/sub_category", ["report_config" => $data]);
            } else {
                $this->load_data("/main/inventory/category/reports/sub_category", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function warehouse() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("GODOWN_LIST");

            if (Session::isMobile()) {
                $this->load_data("/main/inventory/mobile/warehouse/reports/warehouse", ["report_config" => $data]);
            } else {
                $this->load_data("/main/inventory/warehouse/reports/warehouse", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function units() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("UNIT_LIST");

            if (Session::isMobile()) {
                $this->load_data("/main/inventory/mobile/units/reports/units", ["report_config" => $data]);
            } else {
                $this->load_data("/main/inventory/units/reports/units", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function brands() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("BRAND_LIST");

            $db1 = new DbCompanyLoader($this->database);
            $plases = $db1->select(["PLACE_NAME"], "PLACE_LIST")->filter("PLACE_TYPE = ? AND IS_ACTIVE = ?", ["Country", 1])->order("PLACE_NAME", "ASC")->fetchAll();

            if (Session::isMobile()) {
                $this->load_data("main/inventory/mobile/brands/reports/brands", ["report_config" => $data, "plases" => $plases]);
            } else {
                $this->load_data("main/inventory/brands/reports/brands", ["report_config" => $data, "plases" => $plases]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function colors() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("COLOR_LIST");

            if (Session::isMobile()) {
                $this->load_data("main/inventory/mobile/color/reports/colors", ["report_config" => $data]);
            } else {
                $this->load_data("main/inventory/color/reports/colors", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function size() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("SIZE_LIST");

            if (Session::isMobile()) {
                $this->load_data("main/inventory/mobile/size/reports/sizes", ["report_config" => $data]);
            } else {
                $this->load_data("main/inventory/size/reports/sizes", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function tax_configuration() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("TAX_LIST");

            if (Session::isMobile()) {
                $this->load_data("/main/inventory/mobile/tax/reports/tax", ["report_config" => $data]);
            } else {
                $this->load_data("/main/inventory/tax/reports/tax", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function inward_outward_details($id) {
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $db = new DbCompanyLoader($this->database);
            $row = $db->select([" * "], tableName::V_INVENTORY_MASTER)->where(["ID" => $id])->fetchRow();
            $this->load_data("/main/inventory/reports/inward_outward_details", ["item" => $row]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function statement() {
        if (Session::is_login()) {
            $rd = new ReportConfig(Config::getDatabase());
            $report_config = $rd->fetchReportConfig("INVENTORY_STATEMENT");
            $this->load_data("main/inventory/reports/statement", ["report_config" => $report_config]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function current_stock() {
        if (Session::is_login()) {
            $rd = new ReportConfig(Config::getDatabase());
            $report_config = $rd->fetchReportConfig("CURRENT_STOCK");
            $this->load_data("main/inventory/reports/current_stock", ["report_config" => $report_config]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function closing_stock() {
        if (Session::is_login()) {
            $rd = new ReportConfig(Config::getDatabase());
            $report_config = $rd->fetchReportConfig("CLOSING_STOCK");
            $this->load_data("main/inventory/reports/closing_stock", ["report_config" => $report_config]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function import_inventory() {
        if (Session::is_login()) {
            $this->load("main/inventory/import/excel_import_item");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function import_inventory_invoice() {
        if (Session::is_login()) {
            $this->load("main/inventory/import/pdf_import_item");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function barcode_print_config() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $rowm = $db->select([" * "], "INVOICE_CONFIG")->where(["CODE" => "BARCODE"])->fetchAll();
            $this->load_data(Session::isRTL() ? "main/inventory/barcode/enter/barcode_configure" : "main/inventory/barcode/enter/barcode_configure", ["row" => $rowm]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function barcode() {
        if (Session::is_login()) {
            if (Session::isMobile()) {
                $this->load_data("/main/inventory/mobile/barcode/barcode", ["report_config" => $data]);
            } else {
                $this->load_data("main/inventory/barcode/enter/barcode", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function near_expiry() {
        if (Session::is_login()) {
            $this->load("main/inventory/reports/near_expiry");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function items_margin_list() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("MARGIN_LIST");

            if (Session::isMobile()) {
                $this->load_data("/main/inventory/mobile/reports/margin_list", ["report_config" => $data]);
            } else {
                $this->load_data("main/inventory/reports/margin_list", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function manufacturing() {
        $this->database = Config::getDatabase();
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $rc = new ReportConfig($this->database);
            $data = $rc->fetchReportConfig("MENUFACTURING_LIST");

            if (Session::isMobile()) {
                $this->load_data("/main/inventory/mobile/manufacturing/reports/manufacturing_company_list", ["report_config" => $data]);
            } else {
                $this->load_data("main/inventory/manufacturing/reports/manufacturing_company_list", ["report_config" => $data]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function bulk_price_update() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $taxs = $db->select([" * "], tableName::T_STATUTORY_MASTER)->where(["IS_ACTIVE" => 1])->fetchAll();

            if (Session::isMobile()) {
                $this->load_data("/main/inventory/mobile/reports/bulk_price_update", ["taxs" => $taxs]);
            } else {
                $this->load_data("main/inventory/reports/bulk_price_update", ["taxs" => $taxs]);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function product_list_with_rack_self() {
        if (Session::is_login()) {
            $this->load("/main/inventory/reports/product_list_with_rack_self");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function product_list_with_min_max() {
        if (Session::is_login()) {
            $this->load("/main/inventory/reports/product_list_with_min_max");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function product_list_with_mfg_exp() {
        if (Session::is_login()) {
            $this->load("/main/inventory/reports/product_list_with_mfg_exp");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function product_list_with_mnf_com() {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $mnf_coms = $db->select([" * "], tableName::T_INVENTORY_MNF_COMPANY)->where(["IS_ACTIVE" => 1])->fetchAll();
            $this->load_data("/main/inventory/reports/product_list_with_mnf_com", ["mnf_coms" => $mnf_coms]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function batch_stock() {
        if (Session::is_login()) {
            $this->load("main/inventory/reports/batch_stock");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function dump_stock() {
        if (Session::is_login()) {
            $this->load("main/inventory/reports/dump_stock");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function hold_ban_stock() {
        if (Session::is_login()) {
            $this->load("main/inventory/reports/hold_ban_stock");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function min_level_stock() {
        if (Session::is_login()) {
            $this->load("main/inventory/reports/min_level_stock");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function max_level_stock() {
        if (Session::is_login()) {
            $this->load("main/inventory/reports/max_level_stock");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function expiry_item() {
        if (Session::is_login()) {
            $this->load("main/inventory/reports/expiry_item");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function stock_life_statement() {
        if (Session::is_login()) {
            $this->load("main/inventory/reports/stock_life_statement");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function batch_purchase_type() {
        if (Session::is_login()) {
            $this->load("main/inventory/reports/batch_purchase_type");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function product_list_by_seller() {
        if (Session::is_login()) {
            $this->load("main/inventory/reports/product_list_by_seller");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function gst_tax_summary() {
        if (Session::is_login()) {
            $this->load("main/inventory/reports/gst_tax_summary");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function abc_analysis() {
        if (Session::is_login()) {
            $this->load("main/inventory/reports/abc_analysis");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function distributor_purchase_summary() {
        if (Session::is_login()) {
            $this->load("main/inventory/reports/distributor_purchase_summary");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function batch_traceability() {
        if (Session::is_login()) {
            $this->load("main/inventory/reports/batch_traceability");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function item_profitability() {
        if (Session::is_login()) {
            $this->load("main/inventory/reports/item_profitability");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

}
