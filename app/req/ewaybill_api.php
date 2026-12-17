<?php

class ewaybill_api extends Controller {

    public function __construct() {
        parent::__construct();
        $this->password = Config::env('APP_MASTERGST_EWAYBILL_PASSWORD');
        $this->client_secret = Config::env('APP_MASTERGST_EWAYBILL_CLIENT_SECRET');
    }

    public function authenticate() {

        $data = filter_input_array(INPUT_POST);

        $this->userName = $data["USER_NAME"];
        $this->password = $data["PASSWORD"];
        $this->gst = $data["GSTN"];
        $this->req_type = $data["REQ_TYPE"];
        $this->company_id = $data["COMPANY_ID"];


        $url = 'https://api.mastergst.com/ewaybillapi/v1.03/authenticate';

        $queryParams = array(
            'email' => $this->email,
            'username' => $this->userName,
            'password' => $this->password
        );

        $headers = array(
            'accept: */*',
            'ip_address: ' . $_SERVER['SERVER_ADDR'],
            'client_id: ' . $this->client_id,
            'client_secret: ' . $this->client_secret,
            'gstin: ' . $this->gst
        );
        

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_POST, 1);
        curl_setopt($curl, CURLOPT_POSTFIELDS, http_build_query($queryParams));
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);

        if (curl_errno($curl)) {
            $error_message = curl_error($curl);
            die("cURL Error: $error_message");
        }

        $httpStatusCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        curl_close($curl);

        if ($httpStatusCode === 200) {
//            $data = json_decode($response, true); // Setting the second parameter to true will return an associative array

            echo $response;
        } elseif ($httpStatusCode === 404) {
            die("Not Found: The requested entity or API was not found.");
        } elseif ($httpStatusCode === 500) {
            die("Internal Server Error: The server encountered an error while processing the request.");
        } else {
            die("Unexpected HTTP status code: $httpStatusCode");
        }
    }

    public function getgst_details() {


        $data = filter_input_array(INPUT_POST);

        $this->userName = $data["USER_NAME"];
        $this->password = $data["PASSWORD"];
        $this->gst = $data["GSTN"];
        $this->req_type = $data["REQ_TYPE"];
        $this->company_id = $data["COMPANY_ID"];
        $this->auth_token = $data["AUTH_TOKEN"];

        $param1 = $data["GSTN_NEW"];
        $email = $this->email;

        $url = "https://api.mastergst.com/einvoice/type/SYNC_GSTIN_FROMCP/version/V1_03?param1=" . urlencode($param1) . "&email=" . urlencode($email);

        $headers = array(
            "accept: */*",
            "ip_address: " . $_SERVER['SERVER_ADDR'],
            'client_id: ' . $this->client_id,
            'client_secret: ' . $this->client_secret,
            'username: ' . $this->userName,
            'auth-token: ' . $this->auth_token,
            'gstin: ' . $this->gst
        );

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

        $response = curl_exec($ch);

        $httpStatusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);


        if ($httpStatusCode === 200) {
            $data = json_decode($response, true); // Setting the second parameter to true will return an associative array
            echo $response;
        } elseif ($httpStatusCode === 404) {
            die("Not Found: If requested entity is not found or if requested API is not found.");
        } elseif ($httpStatusCode === 500) {
            die("Internal Server Error: Internal server error occurred.");
        } else {
            die("Unexpected HTTP status code: $httpStatusCode");
        }
    }

    public function generate_irn() {
        
        
        $data = filter_input_array(INPUT_POST);

        $this->userName = $data["USER_NAME"];
        $this->password = $data["PASSWORD"];
        $this->gst = $data["GSTN"];
        $this->req_type = $data["REQ_TYPE"];
        $this->company_id = $data["COMPANY_ID"];
        $this->auth_token = $data["AUTH_TOKEN"];
        $bodyJson = $data["BODY"];

// API endpoint URL
        $url = 'https://api.mastergst.com/einvoice/type/GENERATE/version/V1_03';

// Request parameters
        $queryParams = array(
            'email' => $this->email
        );

// Request headers
        $headers = array(
            'accept: */*',
            'ip_address: ' . $_SERVER['SERVER_ADDR'],
            'username: ' . $this->userName,
            'client_id: ' . $this->client_id,
            'client_secret: ' . $this->client_secret,
            'auth-token: ' . $this->auth_token,
            'gstin: ' . $this->gst,
        );
        

// Request body in JSON format
        $requestBody = '{
  "Version": "1.1",
  "TranDtls": {
    "TaxSch": "GST",
    "SupTyp": "B2B",
    "RegRev": "N",
    "EcmGstin": null,
    "IgstOnIntra": "N"
  },
  "DocDtls": {
    "Typ": "INV",
    "No": "OPEN/00120010",
    "Dt": "05/08/2023"
  },
  "SellerDtls": {
    "Gstin": "29AABCT1332L000",
    "LglNm": "ABC company pvt ltd",
    "TrdNm": "NIC Industries",
    "Addr1": "5th block, kuvempu layout",
    "Addr2": "kuvempu layout",
    "Loc": "GANDHINAGAR",
    "Pin": 560001,
    "Stcd": "29",
    "Ph": "9000000000",
    "Em": "abc@gmail.com"
  },
  "BuyerDtls": {
    "Gstin": "29AWGPV7107B1Z1",
    "LglNm": "XYZ company pvt ltd",
    "TrdNm": "XYZ Industries",
    "Pos": "37",
    "Addr1": "7th block, kuvempu layout",
    "Addr2": "kuvempu layout",
    "Loc": "GANDHINAGAR",
    "Pin": 560004,
    "Stcd": "29",
    "Ph": "9000000000",
    "Em": "abc@gmail.com"
  },
  "DispDtls": {
    "Nm": "ABC company pvt ltd",
    "Addr1": "7th block, kuvempu layout",
    "Addr2": "kuvempu layout",
    "Loc": "Banagalore",
    "Pin": 518360,
    "Stcd": "37"
  },
  "ShipDtls": {
    "Gstin": "29AWGPV7107B1Z1",
    "LglNm": "CBE company pvt ltd",
    "TrdNm": "kuvempu layout",
    "Addr1": "7th block, kuvempu layout",
    "Addr2": "kuvempu layout",
    "Loc": "Banagalore",
    "Pin": 518360,
    "Stcd": "37"
  },
  "ItemList": [
    {
      "SlNo": "1",
      "IsServc": "N",
      "PrdDesc": "Rice",
      "HsnCd": "1001",
      "Barcde": "123456",
      "BchDtls": {
        "Nm": "123456",
        "Expdt": "01/08/2020",
        "wrDt": "01/09/2020"
      },
      "Qty": 100.345,
      "FreeQty": 10,
      "Unit": "NOS",
      "UnitPrice": 99.545,
      "TotAmt": 9988.84,
      "Discount": 10,
      "PreTaxVal": 1,
      "AssAmt": 9978.84,
      "GstRt": 12,
      "SgstAmt": 0,
      "IgstAmt": 1197.46,
      "CgstAmt": 0,
      "CesRt": 5,
      "CesAmt": 498.94,
      "CesNonAdvlAmt": 10,
      "StateCesRt": 12,
      "StateCesAmt": 1197.46,
      "StateCesNonAdvlAmt": 5,
      "OthChrg": 10,
      "TotItemVal": 12897.7,
      "OrdLineRef": "3256",
      "OrgCntry": "AG",
      "PrdSlNo": "12345",
      "AttribDtls": [
        {
          "Nm": "Rice",
          "Val": "10000"
        }
      ]
    }
  ],
  "ValDtls": {
    "AssVal": 9978.84,
    "CgstVal": 0,
    "SgstVal": 0,
    "IgstVal": 1197.46,
    "CesVal": 508.94,
    "StCesVal": 1202.46,
    "Discount": 10,
    "OthChrg": 20,
    "RndOffAmt": 0.3,
    "TotInvVal": 12908,
    "TotInvValFc": 12897.7
  },
  "PayDtls": {
    "Nm": "ABCDE",
    "Accdet": "5697389713210",
    "Mode": "Cash",
    "Fininsbr": "SBIN11000",
    "Payterm": "100",
    "Payinstr": "Gift",
    "Crtrn": "test",
    "Dirdr": "test",
    "Crday": 100,
    "Paidamt": 10000,
    "Paymtdue": 5000
  },
  "RefDtls": {
    "InvRm": "TEST",
    "DocPerdDtls": {
      "InvStDt": "01/08/2020",
      "InvEndDt": "01/09/2020"
    },
    "PrecDocDtls": [
      {
        "InvNo": "DOC/002",
        "InvDt": "01/08/2020",
        "OthRefNo": "123456"
      }
    ],
    "ContrDtls": [
      {
        "RecAdvRefr": "DOC/002",
        "RecAdvDt": "01/08/2020",
        "Tendrefr": "Abc001",
        "Contrrefr": "Co123",
        "Extrefr": "Yo456",
        "Projrefr": "Doc-456",
        "Porefr": "Doc-789",
        "PoRefDt": "01/08/2020"
      }
    ]
  },
  "AddlDocDtls": [
    {
      "Url": "https://einv-apisandbox.nic.in",
      "Docs": "Test Doc",
      "Info": "Document Test"
    }
  ],
  "ExpDtls": {
    "ShipBNo": "A-248",
    "ShipBDt": "01/08/2020",
    "Port": "INABG1",
    "RefClm": "N",
    "ForCur": "AED",
    "CntCode": "AE"
  },
  "EwbDtls": {
    "Transid": "12AWGPV7107B1Z1",
    "Transname": "XYZ EXPORTS",
    "Distance": 100,
    "Transdocno": "DOC01",
    "TransdocDt": "01/08/2020",
    "Vehno": "ka123456",
    "Vehtype": "R",
    "TransMode": "1"
  }
}';

// Initialize cURL session
        $curl = curl_init();

// Set cURL options for POST request with JSON data
        curl_setopt($curl, CURLOPT_URL, $url . '?' . http_build_query($queryParams));
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $requestBody);
        curl_setopt($curl, CURLOPT_HTTPHEADER, array_merge($headers, array('Content-Type: application/json')));

// Execute cURL session and fetch the response
        $response = curl_exec($curl);

// Check for cURL errors
        if (curl_errno($curl)) {
            $error_message = curl_error($curl);
            // Handle the error appropriately (e.g., log it, show a message, etc.)
            die("cURL Error: $error_message");
        }

// Get the HTTP status code
        $httpStatusCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

// Close cURL session
        curl_close($curl);

// Handle the response based on the HTTP status code
        if ($httpStatusCode === 200) {
            // Successful request, handle the API response (assumed to be in JSON format)
            $data = json_decode($response, true); // Setting the second parameter to true will return an associative array
            // Now, you can access the data in the response and store them in variables
            $invoiceReferenceNumber = $data['data']['Irn']; // The generated IRN
            // Print the IRN for demonstration
            var_dump($data);
            echo "Invoice Reference Number (IRN): $invoiceReferenceNumber\n";
        } else {
            // Handle different HTTP status codes appropriately
            if ($httpStatusCode === 404) {
                die("Not Found: The requested entity or API was not found.");
            } elseif ($httpStatusCode === 500) {
                die("Internal Server Error: The server encountered an error while processing the request.");
            } else {
                die("Unexpected HTTP status code: $httpStatusCode");
            }
        }
    }

    public function get_irn() {

        $url = 'https://api.mastergst.com/einvoice/type/GETIRN/version/V1_03';

        $queryParams = array(
            'param1' => 'your_irn_here',
            'email' => 'user@example.com',
            'ip_address' => '192.168.0.1',
            'supplier_gstn' => 'optional_supplier_gstin_here'
        );

        $headers = array(
            'client_id: your_client_id_here',
            'client_secret: ' . Config::env('APP_MASTERGST_LOOKUP_CLIENT_SECRET'),
            'username: your_username_here',
            'auth-token: ' . Config::env('APP_MASTERGST_LOOKUP_AUTH_TOKEN'),
            'gstin: your_gstin_number_here'
        );

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url . '?' . http_build_query($queryParams));
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        $response = curl_exec($curl);

        if (curl_errno($curl)) {
            $error_message = curl_error($curl);
            die("cURL Error: $error_message");
        }

        $httpStatusCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($httpStatusCode === 200) {
            $data = json_decode($response, true); // Setting the second parameter to true will return an associative array
            var_dump($data); // For demonstration purposes, we'll just print it here
        } elseif ($httpStatusCode === 404) {
            die("Not Found: If requested entity is not found or if requested API is not found.");
        } elseif ($httpStatusCode === 500) {
            die("Internal Server Error: Internal server error occurred.");
        } else {
            die("Unexpected HTTP status code: $httpStatusCode");
        }
    }

    public function get_irn_doc_details() {

        $url = 'https://api.mastergst.com/einvoice/type/GETIRNBYDOCDETAILS/version/V1_03';

        $queryParams = array(
            'param1' => 'your_document_type_here',
            'docnum' => 'your_document_number_here',
            'email' => 'user@example.com',
            'ip_address' => '192.168.0.1',
            'supplier_gstn' => 'optional_supplier_gstin_here'
        );

        $headers = array(
            'docdate: your_document_date_here', // Format: dd/MM/YYYY
            'client_id: your_client_id_here',
            'client_secret: ' . Config::env('APP_MASTERGST_LOOKUP_CLIENT_SECRET'),
            'username: your_username_here',
            'auth-token: ' . Config::env('APP_MASTERGST_LOOKUP_AUTH_TOKEN'),
            'gstin: your_gstin_number_here'
        );

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url . '?' . http_build_query($queryParams));
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        $response = curl_exec($curl);

        if (curl_errno($curl)) {
            $error_message = curl_error($curl);
            die("cURL Error: $error_message");
        }

        $httpStatusCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($httpStatusCode === 200) {
            $data = json_decode($response, true); // Setting the second parameter to true will return an associative array
            var_dump($data); // For demonstration purposes, we'll just print it here
        } elseif ($httpStatusCode === 404) {
            die("Not Found: If requested entity is not found or if requested API is not found.");
        } elseif ($httpStatusCode === 500) {
            die("Internal Server Error: Internal server error occurred.");
        } else {
            die("Unexpected HTTP status code: $httpStatusCode");
        }
    }

    public function cancel_irn() {

        $url = 'https://api.mastergst.com/einvoice/type/CANCEL/version/V1_03';

        $headers = array(
            'email: ' . $this->email,
            'ip_address: 192.168.0.1',
            'client_id: ' . $this->client_id,
            'client_secret: ' . $this->client_secret,
            'username: ' . $this->userName,
            'auth-token: ' . Config::env('APP_MASTERGST_LOOKUP_AUTH_TOKEN'),
            'gstin: ' . $this->gst,
            'Content-Type: application/json'
        );

        $requestBody = '{
            "Irn": "a5c12dca80e743321740b001fd70953e8738d109865d28ba4013750f2046f229",
            "CnlRsn": "1",
            "CnlRem": "Wrong entry"
        }';

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $requestBody);
        curl_setopt($curl, CURLOPT_HTTPHEADER, $headers);
        $response = curl_exec($curl);

        if (curl_errno($curl)) {
            $error_message = curl_error($curl);
            die("cURL Error: $error_message");
        }

        $httpStatusCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($httpStatusCode === 200) {
            $data = json_decode($response, true); // Setting the second parameter to true will return an associative array
            var_dump($data); // For demonstration purposes, we'll just print it here
        } elseif ($httpStatusCode === 404) {
            die("Not Found: If requested entity is not found or if requested API is not found.");
        } elseif ($httpStatusCode === 500) {
            die("Internal Server Error: Internal server error occurred.");
        } else {
            die("Unexpected HTTP status code: $httpStatusCode");
        }
    }

    private $company_id = 0;
    private $req_type = "";
    private $auth_token = "";
    private $userName = "05AAACH6188F1ZM";
    private $password = '';
    private $email = "dulonbora@gmail.com";
    private $gst = "05AAACH6188F1ZM";
    private $client_id = "b6d9d6a9-7e9d-4763-95fb-b556fa727a0b";
    private $client_secret = '';

}
