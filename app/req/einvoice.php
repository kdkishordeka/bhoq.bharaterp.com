<?php

require_once __DIR__ . '/../core/GstDocumentWritePolicy.php';

class einvoice extends Controller {

    private $database = NULL;
    private $userId = 1;
    private $companyId = 0;

    public function __construct() {
        parent::__construct();
    }

    public function getTokenFromMastersIndia() {
        $url = "https://sandb-api.mastersindia.co/api/v1/token-auth/";

        $payload = json_encode(array(
            "username" => system_settings::getSetting(system_settings::E_WAY_USERNAME),
            "password" => system_settings::getSetting(system_settings::E_WAY_PASSWORD)
        ));

        $headers = array(
            "Content-Type: application/json",
            "Accept: application/json"
        );

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $result = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode == 200) {
            $data = json_decode($result, true);
            if (isset($data['token'])) {
                echo json_encode(array(
                    "SUCCESS" => 1,
                    "MESSAGE" => "Token generated successfully",
                    "TOKEN" => $data['token']
                ));
                $this->update_config(system_settings::E_INV_TXN, $data['token']);
            } else {
                echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Token not found", "BODY" => $data));
            }
        } else {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Token generation failed", "STATUS" => $httpCode, "BODY" => $result));
        }
    }

    public function generateEinvoice() {
        if (!$this->allowLegacyMutation()) {
            return;
        }
        $url = "https://sandb-api.mastersindia.co/api/v1/einvoice/";

        $token = system_settings::getSetting(system_settings::E_WAY_TXN);
        $gstin = system_settings::getSetting(system_settings::E_WAY_GSTIN);
$payload = [
  "user_gstin" => "05AAABC0181E1ZE",
  "transaction_details" => [
    "supply_type" => "B2B",                    // ✅ fixed
    "sub_supply_type" => "Supply",
    "transaction_type" => 1
  ],
  "document_details" => [                      // ✅ added this section
    "document_type" => "INV",                // ✅ Use enum code, not description
    "document_number" => "INV123456",
    "document_date" => "01/07/2025"
  ],
  "seller_details" => [
    "gstin" => "05AAABC0181E1ZE",
    "legal_name" => "ABC Pvt Ltd",
    "address1" => "Block A, Tech Park",
    "location" => "Guwahati",
    "pincode" => 781001,
    "state_code" => "05",           // ✅ Matches 05 from GSTIN
    "place_of_supply" => "05"
  ],
  "buyer_details" => [
    "gstin" => "05AAABB0639G1Z8",
    "legal_name" => "XYZ Traders",
    "address1" => "Street 123",
    "location" => "Chandigarh",
    "pincode" => 160002,
    "state_code" => "05",              // ✅ Must match GSTIN
    "place_of_supply" => "05" 
  ],
  "value_details" => [
    "total_assessable_value" => 50000,
    "total_cgst_value" => 2250,
    "total_sgst_value" => 2250,
    "total_igst_value" => 0,
    "total_cess_value" => 0,
    "total_invoice_value" => 54500
  ],
  "item_list" => [
    [
      "item_serial_number" => "1",
      "product_description" => "Product A",
      "is_service" => "N",
      "hsn_code" => "1001",
      "bar_code" => "123456",
      "quantity" => 10,
      "unit" => "NOS",
      "unit_price" => 5000,
      "total_amount" => 50000,
      "pre_tax_value" => 0,
      "discount" => 0,
      "assessable_value" => 50000,
      "gst_rate" => 18,
      "cgst_amount" => 2250,
      "sgst_amount" => 2250,
      "igst_amount" => 0,
      "total_item_value" => 54500
    ]
  ]
];



        $headers = array(
            "Authorization: JWT $token",
            "Content-Type: application/json"
        );

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode == 200) {
            echo json_encode(array("SUCCESS" => 1, "MESSAGE" => "E-Invoice Generated", "RESPONSE" => json_decode($response, true)));
        } else {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Failed to generate E-Invoice", "STATUS" => $httpCode, "RESPONSE" => $response));
        }
    }

    public function cancelEinvoice() {
        if (!$this->allowLegacyMutation()) {
            return;
        }
        $url = "https://sandb-api.mastersindia.co/api/v1/einvoice/cancel/";

        $token = system_settings::getSetting(system_settings::E_INV_TXN);
        $gstin = system_settings::getSetting(system_settings::E_INV_GSTIN);

        $data = filter_input_array(INPUT_POST);
        $payload = $data['BODY']; // { "Irn": "...", "CnlRsn": "1", "CnlRem": "Wrong entry" }

        $headers = array(
            "Authorization: JWT $token",
            "gstin: $gstin",
            "Content-Type: application/json"
        );

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode == 200) {
            echo json_encode(array("SUCCESS" => 1, "MESSAGE" => "E-Invoice Cancelled", "RESPONSE" => json_decode($response, true)));
        } else {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Failed to cancel E-Invoice", "STATUS" => $httpCode, "RESPONSE" => $response));
        }
    }

    private function allowLegacyMutation() {
        $auth = new OpenAuth();
        if (!$auth->authCompany()) {
            echo json_encode(['SUCCESS' => 0, 'MESSAGE' => 'UNAUTHORIZED']);
            return false;
        }
        if (GstDocumentWritePolicy::legacyRestricted($auth->getId(), 'IRN', 'sandbox')) {
            echo json_encode(['SUCCESS' => 0, 'MESSAGE' => 'Use the GST Document Register for sandbox e-invoice actions.',
                'REGISTER_URL' => '/gst_documents?environment=sandbox']);
            return false;
        }
        return true;
    }

    private function update_config($key, $value) {
        $this->database = Config::getDatabase();
        $arr = array("SETTING_VALUE" => $value);

        $db = new DbCompanySave($this->database);
        if (strlen($key) > 0) {
            $result = $db->set_table("SYSTEM_SETTINGS")->set_columns($arr)->update(["SETTING_KEY" => $key]);
        }

        if ($result > 0) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], "SYSTEM_SETTINGS")->fetchAll();
            Session::setSession(Session::SYSTEM_SETTINGS, $rows);
        }
    }
}
