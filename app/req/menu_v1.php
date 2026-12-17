<?php

class menu_v1 extends Controller {

    private $database = NULL;

    public function index() {
        echo '<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Uniqitech Menu API Documentation</title>
  <style>
    body { font-family: Arial, sans-serif; padding: 20px; line-height: 1.6; background: #f9f9f9; }
    h1, h2, h3 { color: #333; }
    code, pre { background: #eee; padding: 5px; border-radius: 4px; }
    .section { margin-bottom: 40px; }
    table { width: 100%; border-collapse: collapse; margin-top: 10px; }
    th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
    th { background: #f0f0f0; }
  </style>
</head>
<body>

  <h1>📘 Uniqitech Menu API Documentation (v1)</h1>

  <div class="section">
    <h2>🔐 Authentication</h2>
    <p>All endpoints require authentication.</p>
    <p><strong>Unauthorized Response:</strong></p>
    <pre><code>{
  "SUCCESS": -1,
  "MASSAGE": "UNAUTHORIZED"
}</code></pre>
  </div>

  <div class="section">
    <h2>📦 Common Response Format</h2>
    <pre><code>{
  "SUCCESS": 1,
  "MASSAGE": "TXN_SUCCESS",
  "RS": [...]
}</code></pre>

    <table>
      <thead>
        <tr>
          <th>Field</th>
          <th>Type</th>
          <th>Description</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td>SUCCESS</td>
          <td>int</td>
          <td>1 for success, -1 for unauthorized</td>
        </tr>
        <tr>
          <td>MASSAGE</td>
          <td>string</td>
          <td>Status message</td>
        </tr>
        <tr>
          <td>RS</td>
          <td>array</td>
          <td>Response data</td>
        </tr>
      </tbody>
    </table>
  </div>

  <div class="section">
    <h2>📌 Endpoints</h2>

    <h3>1. Get Company Details</h3>
    <p><strong>Method:</strong> GET</p>
    <p><strong>URL:</strong> /api/menu_v1/get_company/{company_uuid}</p>
    <p><strong>Description:</strong> Returns company information based on the provided UUID.</p>

    <h3>2. Get Category List</h3>
    <p><strong>Method:</strong> GET</p>
    <p><strong>URL:</strong> /api/menu_v1/category_list/{company_uuid}</p>
    <p><strong>Description:</strong> Returns the list of active inventory categories for the company.</p>

    <h3>3. Get Product List</h3>
    <p><strong>Method:</strong> GET</p>
    <p><strong>URL:</strong> /api/menu_v1/product_list/{company_uuid}</p>
    <p><strong>Description:</strong> Returns all products associated with the company, including category references.</p>

    <h3>3. Get Table List</h3>
    <p><strong>Method:</strong> GET</p>
    <p><strong>URL:</strong> /api/menu_v1/table_list/{company_uuid}</p>
    <p><strong>Description:</strong> Returns all tables associated with the company, including category references.</p>
  </div>

</body>
</html>
';
    }

    public function get_company($uuid) {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($uuid);
        $this->database = $auth->getDatabase();
        if ($isAuth) {
            $row = $auth->getResult();
            if ($row) {
                $response["SUCCESS"] = $row["ID"];
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $row;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function product_list($uuid) {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($uuid);
        $this->database = $auth->getDatabase();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::V_INVENTORY_MASTER)->filter("IS_ACTIVE = ?", [1])->fetchAll();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function category_list($uuid) {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($uuid);
        $this->database = $auth->getDatabase();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::T_INVENTORY_CATEGORY)->filter("IS_ACTIVE = ?", [1])->fetchAll();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function table_list($uuid) {
        Session::apiHeader();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        $auth = new OpenAuth();
        $isAuth = $auth->cronJob($uuid);
        $this->database = $auth->getDatabase();

        if ($isAuth) {
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], "TABLES")->filter("IS_ACTIVE = ?", [1])->fetchAll();
            if (count($rows) > 0) {
                $response["SUCCESS"] = count($rows);
                $response["MASSAGE"] = "TXN_SUCCESS";
                $response["RS"] = $rows;
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

}
