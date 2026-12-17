<?php

class voucher extends Controller {

    private $database = null;

    public function index() {
        
    }

    public function setup() {
        if (Session::is_login()) {
            $db = new DbCompanyLoader(Config::getDatabase());
            $ledgers = $db->select([" * "], tableName::T_LEDGER_MASTER)->where(["IS_ACTIVE" => 1])->fetchAll();
            $this->load_data("settings/user/voucher_setup", ["ledgers" => $ledgers]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function counter_sale($id) {
        if (Session::is_login()) {
            $db = new Db_Loader_Comp();
            $ledger = $db->select([" * "], tableName::T_LEDGER_MASTER)
                    ->where(["NATURE" => "ASSET"])
                    ->order("ID", "DESC")
                    ->fetch_all();
            $db1 = new Db_Loader_Comp();
            $product = $db1->select([" * "], tableName::V_INVENTORY_MASTER)
                    ->order("ITEM_NAME", "ASC")
                    ->fetch_all();
            $db2 = new Db_Loader_Comp();
            $vch = $db2->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                    ->where(["ID" => voucherGroup::COUNTER_SALE])
                    ->fetch_row();
            $db3 = new Db_Loader_Comp();
            $master = $db3->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->where(["ID" => $id])
                    ->fetch_row();
            $this->load_data("sale/pos", ["product" => $product, "ledger" => $ledger, "vch" => $vch, "master" => $master]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function sale($uuid) {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $vch = $db->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                    ->filter("( ID = ? AND IS_ACTIVE = ? )", [voucherGroup::SALE, 1])
                    ->fetchRow();
            $db1 = new DbCompanyLoader($this->database);
            $row = $db1->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("( CATEGORY = ? AND ID = ? ) AND IS_ACTIVE = ? ", [$vch["CATEGORY_NAME"], $uuid, 1])
                    ->fetchRow();

            $country_code = system_settings::getSetting(system_settings::COUNTRY_CODE);
            $states = [];
            if (!empty($country_code)) {
                $db = new DbCompanyLoader($this->database);
                $states = $db->select(["ID", "PARENT_ID", "PLACE_CODE", "PLACE_TYPE", "PLACE_NAME"], 'PLACE_LIST')
                        ->filter("( PARENT_ID = ? AND PLACE_TYPE = ? ) AND IS_ACTIVE = ?", [$country_code, "State", 1])
                        ->fetchAll();
            }

            $data = ["MASTER" => $row, "VCH_SETUP" => $vch, "STATES" => $states];
            $company = Session::getArr(Session::COMPANY_DETAIL);
            $gstAdmin = Session::isAdmin() || Session::admin_access();
            if ($row && $row['VCH_TYPE'] === 'SALE' && $row['CATEGORY'] === 'SALE' && !empty($company['IS_DATABASE']) && $gstAdmin &&
                (int)Session::getCompanyId() > 0 && (int)Session::getUserId() > 0 && (Module::getStatus(Module::EINVOICE) || Module::getStatus(Module::EWAYBILL)) &&
                (Session::isAdmin() || AccessGuard::canUserAccessGodown((int)Session::getUserId(), (int)($row['GODOWN_ID'] ?? 0), 'CAN_VIEW', $this->database, true))) {
                $gstEnvironment = ($_GET['environment'] ?? '') === 'sandbox' ? 'sandbox' : 'production';
                $data['gst_readiness_url'] = '/gst_documents/sale_readiness?environment=' . $gstEnvironment . '&sale=' . rawurlencode((string)$row['ID']);
            }
            $openEwayBill = isset($_GET['eway_bill']) && $_GET['eway_bill'] === '1';
            $freeQuantityItem = $row && (new DbCompanyLoader($this->database))
                ->select(["ID"], tableName::T_INV_VOUCHER_ITEM)
                ->where(["MASTER_ID" => $row["ID"], "MODULE_TYPE" => voucherNames::SALE, "IS_ACTIVE" => 1])
                ->filter("QNTY_UNBILLED > ?", [0])
                ->fetchRow();
            if ($openEwayBill && $row && $row['VCH_TYPE'] === 'SALE' && $this->canReadRegisterBill()) {
                $this->load_data("main/sale/enter/sale_with_ewaybill", $data);
            } elseif ($freeQuantityItem) {
                $this->load_data("main/sale/enter/" . system_settings::SALE_WITH_FREE_QTY, $data);
            } elseif (Session::isMobile()) {
                $this->load_data("main/sale/mobile/enter/sale", $data);
            } else {
                $current_window = system_settings::getSetting(system_settings::SALE_WINDOW);
                $this->load_data("main/sale/enter/" . $current_window, $data);
            }
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function proforma($uuid) {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $vch = $db->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                    ->filter("( ID = ? AND IS_ACTIVE = ? )", [voucherGroup::PROFORMA, 1])
                    ->fetchRow();
            $db1 = new DbCompanyLoader($this->database);
            $row = $db1->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("( CATEGORY = ? AND ID = ? ) AND IS_ACTIVE = ? ", [$vch["CATEGORY_NAME"], $uuid, 1])
                    ->fetchRow();


            $current_window = system_settings::getSetting(system_settings::PROFORMA_WINDOW);
            $this->load_data("main/proforma/enter/" . $current_window, ["MASTER" => $row, "VCH_SETUP" => $vch]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function quotation($uuid) {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $vch = $db->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                    ->filter("( ID = ? AND IS_ACTIVE = ? )", [voucherGroup::QUOTATION, 1])
                    ->fetchRow();
            $db1 = new DbCompanyLoader($this->database);
            $row = $db1->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->filter(" ID = ? AND IS_ACTIVE = ? ", [$uuid, 1])
                    ->fetchRow();

            $current_window = system_settings::getSetting(system_settings::QUOTATION_WINDOW);
            $this->load_data("main/quotation/enter/" . $current_window, ["MASTER" => $row, "VCH_SETUP" => $vch]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function purchase($id) {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $vch = $db->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                    ->filter("( ID = ? AND IS_ACTIVE = ? )", [voucherGroup::PURCHASE, 1])
                    ->fetchRow();
            $db1 = new DbCompanyLoader($this->database);
            $master = $db1->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("( CATEGORY = ? AND ID = ? ) AND IS_ACTIVE = ? ", [$vch["CATEGORY_NAME"], $id, 1])
                    ->fetchRow();

            $current_window = system_settings::getSetting(system_settings::PURCHASE_WINDOW);
            $this->load_data("main/purchase/enter/" . $current_window, ["MASTER" => $master, "VCH_SETUP" => $vch]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function purchase_order($id) {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $vch = $db->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                    ->filter("( ID = ? AND IS_ACTIVE = ? )", [voucherGroup::PURCHASE_ORDER, 1])
                    ->fetchRow();
            $db1 = new DbCompanyLoader($this->database);
            $master = $db1->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("( CATEGORY = ? AND ID = ? ) AND IS_ACTIVE = ? ", [$vch["CATEGORY_NAME"], $id, 1])
                    ->fetchRow();


            $current_window = system_settings::getSetting(system_settings::PURCHASE_ORDER_WINDOW);
            $this->load_data("main/purchase_order/enter/" . $current_window, ["MASTER" => $master, "VCH_SETUP" => $vch]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function purchase_return($uuid) {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $vch = $db->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                    ->filter("( ID = ? AND IS_ACTIVE = ? )", [voucherGroup::PURCHASE_RETURN, 1])
                    ->fetchRow();
            $db1 = new DbCompanyLoader($this->database);
            $row = $db1->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("( CATEGORY = ? AND ID = ? ) AND IS_ACTIVE = ? ", [$vch["CATEGORY_NAME"], $uuid, 1])
                    ->fetchRow();

            $current_window = system_settings::getSetting(system_settings::PURCHASE_RETURN_WINDOW);
            $this->load_data("main/purchase_return/enter/" . $current_window, ["MASTER" => $row, "VCH_SETUP" => $vch]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function sale_return($id) {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $vch = $db->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                    ->filter("( ID = ? AND IS_ACTIVE = ? )", [voucherGroup::SALE_RETURN, 1])
                    ->fetchRow();
            $db1 = new DbCompanyLoader($this->database);
            $master = $db1->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("( CATEGORY = ? AND ID = ? ) AND IS_ACTIVE = ? ", [$vch["CATEGORY_NAME"], $id, 1])
                    ->fetchRow();
            if (isset($master['REF_TYPE']) && $master['REF_TYPE'] === 'SALE LINE RETURN') {
                if (!UserSettings::canRead(UserSettings::SALE_RETURN) || !AccessGuard::canUserAccessGodown(
                    Session::getUserId(), (int) $master['GODOWN_ID'], 'CAN_VIEW', $this->database, true
                )) {
                    http_response_code(403);
                    return;
                }
                $lines = $db->select(['*'], tableName::T_INV_VOUCHER)
                        ->where(['MASTER_ID' => $master['ID'], 'MODULE_TYPE' => voucherNames::SALE_RETURN,
                            'REF_TYPE' => $master['REF_TYPE'], 'IS_ACTIVE' => 1])->fetchAll() ?: [];
                $this->load_data('main/sale_return/enter/linked', ['MASTER' => $master, 'LINES' => $lines]);
                return;
            }
            $this->load_data("main/sale_return/enter/sale_return", ["MASTER" => $master, "VCH_SETUP" => $vch]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function stock_adj_in($id) {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $vch = $db->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                    ->filter("( ID = ? AND IS_ACTIVE = ? )", [voucherGroup::ADJUSTMENT_IN, 1])
                    ->fetchRow();
            $db1 = new DbCompanyLoader($this->database);
            $master = $db1->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("( ID = ? ) AND IS_ACTIVE = ? ", [$id, 1])
                    ->fetchRow();
            $this->load_data("main/stock_adj_in/enter/stock_adjustment_in", ["MASTER" => $master, "VCH_SETUP" => $vch]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function stock_adj_out($id) {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $vch = $db->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                    ->filter("( ID = ? AND IS_ACTIVE = ? )", [voucherGroup::ADJUSTMENT_OUT, 1])
                    ->fetchRow();
            $db1 = new DbCompanyLoader($this->database);
            $master = $db1->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("( ID = ? ) AND IS_ACTIVE = ? ", [$id, 1])
                    ->fetchRow();
            $this->load_data("main/stock_adj_out/enter/stock_adjustment_out", ["MASTER" => $master, "VCH_SETUP" => $vch]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function sale_order($id) {
        
    }

    public function breakage($id) {
        if (Session::is_login()) {
            $db = new Db_Loader_Comp();
            $ledgers = $db->select([" * "], tableName::T_LEDGER_MASTER)
                    ->where(["NATURE" => "ASSET"])
                    ->order("ID", "DESC")
                    ->fetch_all();
            $db1 = new Db_Loader_Comp();
            $product = $db1->select([" * "], tableName::V_INVENTORY_MASTER)
                    ->order("NAME", "ASC")
                    ->fetch_all();
            $db2 = new Db_Loader_Comp();
            $master = $db2->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->where(["ID" => $id])
                    ->fetch_row();
            $db3 = new Db_Loader_Comp();
            $vch = $db3->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                    ->where(["ID" => voucherGroup::BREAKAGE])
                    ->fetch_row();
            $this->load_data("breakage/breakage", ["product" => $product, "ledger" => $ledgers, "vch" => $vch, "master" => $master]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function transfer_in($id) {
        
    }

    public function transfer_out($id) {
        
    }

    public function adjustement_in($id) {
        
    }

    public function adjustement_out($id) {
        
    }

    public function grn($id) {
        
    }

    public function purchase_estimate($id) {
        
    }

    public function challan($uuid) {
        if (Session::is_login()) {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $vch = $db->select([" * "], tableName::T_INV_VOUCHER_TYPES)
                    ->filter("( ID = ? AND IS_ACTIVE = ? )", [voucherGroup::CHALLAN, 1])
                    ->fetchRow();
            $db1 = new DbCompanyLoader($this->database);
            $row = $db1->select([" * "], tableName::T_INV_VOUCHER_MASTER)
                    ->filter("( CATEGORY = ? AND ID = ? ) AND IS_ACTIVE = ? ", [$vch["CATEGORY_NAME"], $uuid, 1])
                    ->fetchRow();

            $current_window = system_settings::getSetting(system_settings::CHALLAN_WINDOW);
            $this->load_data("main/challan/enter/" . $current_window, ["MASTER" => $row, "VCH_SETUP" => $vch]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function production($id) {
        
    }

    public function consumption($id) {
        
    }

    public function stock_out($id) {
        
    }

    public function stock_in($id) {
        
    }

    public function lost($id) {
        
    }

    public function payment($id) {
        if (Session::is_login()) {
            $db = new Db_Loader_Comp();
            $ledgers = $db->select([" * "], tableName::V_LEDGER_LIST)
                    ->order("LEDGER_NAME", "ASC")
                    ->fetch_all();
            $db1 = new Db_Loader_Comp();
            $ac_ledger = $db1->select([" * "], tableName::T_AC_VOUCHER)
                    ->where(["ID" => $id])
                    ->fetch_row();
            $this->load_data("/accounts/payment_edit", ["ledgers" => $ledgers, "ac_ledger" => $ac_ledger]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function receipt($id) {
        if (Session::is_login()) {
            $db = new Db_Loader_Comp();
            $ledgers = $db->select([" * "], tableName::V_LEDGER_LIST)
                    ->order("LEDGER_NAME", "ASC")
                    ->fetch_all();
            $db1 = new Db_Loader_Comp();
            $ac_ledger = $db1->select([" * "], tableName::T_AC_VOUCHER)
                    ->where(["ID" => $id])
                    ->fetch_row();
            $this->load_data("/accounts/receipt_edit", ["ledgers" => $ledgers, "ac_ledger" => $ac_ledger]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function journal($id) {
        
    }

    public function credit_note($id) {
        
    }

    public function debit_note($id) {
        
    }

    public function contra($id) {
        
    }

    public function memorandum($id) {
        
    }

    public function vch_payment($id) {
        
    }

    public function vch_receipt($id) {
        
    }

    public function dr_note($id) {
        
    }

    public function cr_note($id) {
        
    }

    public function rebate($id) {
        
    }

    public function ewaybill_print($id) {
        if (!Session::is_login()) {
            header("Location: /user/signin");
            return;
        }
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            header('Allow: GET');
            $this->ewayBillPrintError(405, 'Open the E-Way Bill summary with GET.');
            return;
        }
        if ((!is_string($id) && !is_int($id)) || !preg_match('/^[1-9][0-9]{0,17}$/D', (string)$id)) {
            $this->ewayBillPrintError(404, 'The E-Way Bill could not be found.');
            return;
        }
        $requestedEnvironment = isset($_GET['environment']) ? $_GET['environment'] : 'production';
        if (!in_array($requestedEnvironment, ['sandbox', 'production'], true)) {
            $this->ewayBillPrintError(400, 'Choose a valid E-Way Bill environment.');
            return;
        }
        $sandbox = $requestedEnvironment === 'sandbox';
        require_once __DIR__ . '/../core/GstDocumentInput.php';
        try {
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $master = $db->select(['*'], tableName::T_INV_VOUCHER_MASTER)->where(['ID' => $id])->fetchRow();
            if (!$master) {
                $this->ewayBillPrintError(404, 'The E-Way Bill could not be found.');
                return;
            }
            if (!Session::isAdmin() && !AccessGuard::canUserAccessGodown((int)Session::getUserId(), (int)($master['GODOWN_ID'] ?? 0), 'CAN_VIEW', $this->database, true)) {
                $this->ewayBillPrintError(403, 'You do not have access to the warehouse on this sale.');
                return;
            }
            $bill = null;
            $activeSale = $master['VCH_TYPE'] === 'SALE' && (int)$master['IS_ACTIVE'] === 1;
            $legacy = $master;
            if ($activeSale && $this->canReadRegisterBill()) {
                require_once __DIR__ . '/../core/GstDocumentStore.php';
                $store = new GstDocumentStore($db->getPdo(), (int)Session::getCompanyId(), true);
                if ($store->isInstalled() && $store->supportsSaleLinks()) {
                    $bill = $store->saleBill($requestedEnvironment, $id);
                }
                if (!$bill && !$sandbox && !GstDocumentInput::isEwayBillNumber(GstDocumentInput::text($legacy, 'EWAY_BILL_NO')) &&
                    !$this->isStoredEwayBillPdf(GstDocumentInput::text($legacy, 'EWAY_BILL_PDF_URL'))) {
                    $legacy = $store->legacySaleBill($id) ?: $master;
                }
            }
        } catch (Exception $error) {
            error_log('E-Way Bill summary failed: ' . get_class($error));
            $this->ewayBillPrintError(503, 'The E-Way Bill summary is temporarily unavailable.');
            return;
        }
        $saleNumber = $master['VCH_NO'];
        $companyName = Session::getCompanyName();
        $saleUrl = $activeSale ? '/voucher/sale/' . rawurlencode($id) : '';
        $registerUrl = $officialPdf = '';
        $partA = false;
        if ($bill) {
            if (!GstDocumentInput::isEwayBillNumber($bill['REFERENCE'])) {
                $this->ewayBillPrintError(404, 'This register record does not have a confirmed E-Way Bill or Part A slip number.');
                return;
            }
            require_once __DIR__ . '/../core/GstDocumentService.php';
            $status = GstDocumentService::displayedStatus($bill);
            $partA = $status === 'PART_A';
            $query = '?environment=' . $requestedEnvironment . '&gstin=' . rawurlencode($bill['GSTIN']) . '&id=' . (int)$bill['ID'];
            $registerUrl = '/gst_documents' . $query;
            if ($bill['PROVIDER'] === 'clear' && $bill['STATUS'] === 'REGISTERED' && !$partA) {
                $officialPdf = '/gst_documents/ewb_pdf' . $query;
            }
            $saleNumber = $bill['DOCUMENT_NUMBER'];
            $numberLabel = $partA ? 'Part A slip number' : 'E-Way Bill number';
            $details = [
                $numberLabel => $bill['REFERENCE'], 'Sale number' => $saleNumber, 'Invoice date' => $bill['DOCUMENT_DATE'],
                'Seller GSTIN' => $bill['GSTIN'], 'Status' => ucfirst(strtolower($status)),
                'Issued at' => $bill['ISSUED_AT'], 'Valid until' => $bill['VALID_UNTIL'],
            ];
            if ($partA) {
                $details['Status'] = 'Part A slip';
                unset($details['Valid until']);
            }
            if ($bill['OPERATION_STATE'] === 'SENDING' || $bill['OPERATION_STATE'] === 'REVIEW') {
                $details['Latest operation'] = $bill['OPERATION_STATE'] === 'SENDING' ? 'In progress' : 'Needs review';
            }
        } elseif (!$sandbox) {
            $url = GstDocumentInput::text($legacy, 'EWAY_BILL_PDF_URL');
            if ($this->isStoredEwayBillPdf($url)) {
                header('Location: ' . $url, true, 302);
                return;
            }
            $number = GstDocumentInput::text($legacy, 'EWAY_BILL_NO');
            if (!GstDocumentInput::isEwayBillNumber($number)) {
                $this->ewayBillPrintError(404, 'The E-Way Bill has not been generated for this voucher.');
                return;
            }
            $details = [
                'E-Way Bill number' => $number, 'Sale number' => $saleNumber,
                'Saved status' => GstDocumentInput::text($legacy, 'EWAY_BILL_STATUS'),
                'Saved issue date' => GstDocumentInput::text($legacy, 'EWAY_BILL_DATE'),
                'Saved validity' => GstDocumentInput::text($legacy, 'EWAY_BILL_VALID_UPTO') ?: GstDocumentInput::text($legacy, 'EWAY_BILL_VALID_TILL'),
            ];
        } else {
            $this->ewayBillPrintError(404, 'This sale has no linked Sandbox E-Way Bill.');
            return;
        }
        header('Content-Type: text/html; charset=utf-8');
        require view_path . '/main/sale/reports/ewaybill_print.php';
    }

    private function canReadRegisterBill() {
        $company = Session::getArr(Session::COMPANY_DETAIL);
        return !empty($company['IS_DATABASE']) && (int)Session::getCompanyId() > 0 &&
            (Session::isAdmin() || Session::admin_access()) && Module::getStatus(Module::EWAYBILL);
    }

    private function isStoredEwayBillPdf($url) {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }
        $parts = parse_url($url);
        if (!in_array(strtolower($parts['scheme']), ['http', 'https'], true) || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }
        return strtolower($parts['host']) !== 'ewaybillgst.gov.in' || empty($parts['path']) ||
            !preg_match('~^/pdf/[0-9]+/?$~D', $parts['path']);
    }

    private function ewayBillPrintError($status, $message) {
        http_response_code($status);
        header('Content-Type: text/plain; charset=utf-8');
        echo $message;
    }

}
