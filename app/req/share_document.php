<?php

class share_document extends Controller {

    private $database = NULL;
    private $userId = 1;
    private $company_id = 0;

    public function index() {
        
    }

    public function receipt_on_whatsapp() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->userId = $auth->getUid();

        if ($isAuth) {
            $id = filter_input(INPUT_POST, "ID");
            $db = new DbCompanyLoader($this->database);
            $master = $db->select([" * "], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $id, "VCH_TYPE" => "RECEIPT"])->fetchRow();

            if ($master) {
                $ledger = $db->select([" * "], tableName::T_LEDGER_MASTER)->where(["ID" => $master["CR_LEDGER_ID"]])->fetchRow();

                if ($ledger["PHONE_NO"] !== "") {
                    $massage = '✅ *Subscription Payment Successfully Received*
From *BharatERP*

Hi *' . $ledger["LEDGER_NAME"] . '*,
We\'re happy to confirm that your subscription payment of ₹' . number_format($master["TOTAL_AMOUNT"], 2) . ' has been successfully received.

🗓️ Active Till: ' . $master["NOTES"] . '
🧾 Invoice No.: ' . $master["VCH_NO"] . '

Thank you for choosing *BharatERP* .
For any assistance, feel free to reply to this message or call us at 📞 *7636969184*.

— Team OPENLOGIC BUSINESS SOLUTIONS PVT LTD';

                    $wp = new OpenMarketing(null, null, $this->database);
                    $send = $wp->setMobileNo($ledger["PHONE_NO"])->setMessage($massage)->send();

                    if (OpenMarketing::isAccepted($send)) {
                        $db_x = new DbCompanySave($this->database);
                        $db_x->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["IS_WHATSAPP" => 1, "WHATSAPP_ON" => Dates::get_current_millis()])->update(["ID" => $id]);

                        $response["SUCCESS"] = 1;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                    } elseif (isset($send["error"])) {
                        $response["SUCCESS"] = -1;
                        $response["MASSAGE"] = $send["error"];
                    }
                } else {
                    $response["SUCCESS"] = -1;
                    $response["MASSAGE"] = "NO_PHONE_NUMBER";
                }
            } else {
                $response["SUCCESS"] = -1;
                $response["MASSAGE"] = "RECORD_NOT_FOUND";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function sale_invoice_on_whatsapp() {
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $this->company_id = $auth->getId();
        $this->userId = $auth->getUid();

        $share_db = [];
        $share_db["DATABASE_NAME"] = "u171488094_tcrm";
        $share_db["HOST_NAME"] = "localhost";
        $share_db["DB_USER_NAME"] = "u171488094_tcrm";
        $share_db["DB_PASSWORD"] = Config::env('APP_AUTH_DB_PASSWORD');

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $data = array();
            $data["doctype"] = "invoice";
            $data["appname"] = "BHARATERP_ONLINE";
            $data["docfile"] = "";

            $db = new DbCompanyLoader(Config::getServerDb());
            $company = $db->select(["ID", "APP_NAME", "COMPANY_NAME", "TAG_LINE", "EMAIL", "PHONE_NO", "GSTN", "GSTN_REG_TYPE", "PAN_NO", "TIN_NO", "CST_NO", "LICENSE_NO", "SERVICE_TAX_NO", "ADDRESS", "CITY", "STATE", "ZIP", "COUNTRY", "OWNER_NAME", "OWNER_PHONE"], tableName::SV_T_COMPANY)->where(["ID" => $auth->getId()])->fetchRow();
            $data["company"] = $company;
            $db1 = new DbCompanyLoader($this->database);
            $master = $db1->select([" * "], tableName::T_INV_VOUCHER_MASTER)->where(["ID" => $arr["ID"]])->fetchRow();
            $data["master"] = $master;
            $db2 = new DbCompanyLoader($this->database);
            $items = $db2->select([" * "], tableName::T_INV_VOUCHER)->filter("( MASTER_ID = ? AND MODULE_TYPE = ? ) AND ( ITEM_ID > ? AND IS_ACTIVE = ? )", [$master["ID"], "SALE", 0, 1])->fetchAll();
            $data["items"] = $items;

            $columns = array();
            $columns["DOC_ID"] = $this->company_id . "x" . rand(1000000001, 9999999999);
            $columns["DOC_DETAIL"] = json_encode($data);
            $columns["SHARE_ON"] = time() * 1000;
            $columns["VALID_TILL"] = time() * 1000;
            $columns["SHARE_TO"] = $arr["MOBILE_NO"];
            $columns["SHARE_VIA"] = "WHATSAPP-API";
            $columns["SHARED_BY"] = $this->company_id;

            $db_share = new DbCompanySave($share_db);
            $save = $db_share->set_table("SHARED_DOCS")->set_columns($columns)->insert();
            if ($save > 0) {
                $db3 = new DbCompanyLoader($share_db);
                $share_data = $db3->select([" * "], "SHARED_DOCS")->where(["ID" => $save])->fetchRow();
                $share_link = "https://tcrm.uniqitech.com/share/" . $share_data["UUID"];
                if (isset($arr["SAVE_MOBILE_NO"])) {
                    $db4 = new DbCompanySave($this->database);
                    $db4->set_table(tableName::T_INV_VOUCHER_MASTER)->set_columns(["BUYER_PHONE_NO" => $arr["MOBILE_NO"]])->update(["ID" => $arr["ID"]]);
                }

                $owp = new OpenMarketing(null, null, $this->database);
                $owp_resp = $owp->setMobileNo($arr["MOBILE_NO"])->shareDocument($company["COMPANY_NAME"], $share_link)->send();

                if (OpenMarketing::isAccepted($owp_resp)) {
                    $response["SUCCESS"] = $share_data["ID"];
                    $response["MASSAGE"] = "TXN_SUCCESS";
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

}
