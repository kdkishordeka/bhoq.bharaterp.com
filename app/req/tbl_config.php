<?php

class tbl_config extends Controller {

    private $database = NULL;

    public function index() {
        
    }

    public function setdata($report) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $datacol = filter_input_array(INPUT_POST);
            $data = array();
//            $data["USER_ID"] = Session::getUserId();
            $data["REPORT_ID"] = $report;
            $data["REPORT_CODE"] = "LEAD";
            $data["DATA_SETS"] = json_encode($datacol);

            $db1 = new DbCompanyLoader($this->database);
            $row = $db1->select([" * "], "REPORT_CONFIG")
                    ->filter(" REPORT_ID = ? ", [$report])
                    //    ->filter(" USER_ID = ? AND REPORT_ID = ? ", [Session::getUserId(), $report])
                    ->fetchRow();

            if ($row && isset($row["ID"]) && $row["ID"] > 0) {
                $data["UPDATE_ON"] = time();
                $data["UPDATE_BY"] = Session::getUserId();
                $db = new DbCompanySave($this->database);
                $update = $db->set_table("REPORT_CONFIG")->set_columns($data)->update(["ID" => $row["ID"]]);
                if ($update > 0) {
                    $db_loader = new DbCompanyLoader($this->database);
                    $data_res = $db_loader->select([" * "], "REPORT_CONFIG")
                            ->where(["ID" => $row["ID"]])
                            ->fetchRow();
                    $response["SUCCESS"] = $update;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["RS"] = $data_res;
                }
            } else {
                $data["CREATE_ON"] = time();
                $db = new DbCompanySave($this->database);
                $save = $db->set_table("REPORT_CONFIG")->set_columns($data)->insert();
                if ($save > 0) {
                    $db_loader = new DbCompanyLoader($this->database);
                    $data_res = $db_loader->select([" * "], "REPORT_CONFIG")
                            ->where(["ID" => $save])
                            ->fetchRow();

                    $response["SUCCESS"] = $save;
                    $response["MASSAGE"] = "TXN_SUCCESS";
                    $response["RS"] = $data_res;
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function ai_layout($report) {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();

        $response = array(
            "SUCCESS" => 0,
            "MASSAGE" => "TXN_FAILED",
            "COLUMNS" => array_fill(0, 13, 1), // default ON like your UI
            "SAVE" => false,
            "RS" => array()
        );

        if (!$isAuth) {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        // Read JSON body (PHP 5.6 safe)
        $rawBody = file_get_contents("php://input");
        $payload = json_decode($rawBody, true);
        if (!is_array($payload))
            $payload = array();
        $prompt = isset($payload["prompt"]) ? trim($payload["prompt"]) : "";

        if ($prompt === "") {
            $response["MASSAGE"] = "PROMPT_REQUIRED";
            echo json_encode($response);
            return;
        }

        $apiKey = trim(Config::env('OPENAI_LAYOUT_API_KEY'));
        if ($apiKey === '') {
            $apiKey = trim(Config::env('OPENAI_API_KEY'));
        }
        if ($apiKey === '') {
            $response["MASSAGE"] = "AI_NOT_CONFIGURED";
            echo json_encode($response);
            return;
        }

        // Column aliases
        $COLS = array(
            0 => array('sl', 'serial', 'serial no', 'sl no', 's no', 'sno'),
            1 => array('date', 'invoice date'),
            2 => array('invoice no', 'invoice', 'bill no', 'bill'),
            3 => array('party', 'party name', 'customer', 'customer name', 'ledger', 'ledger a/c', 'ledger name'),
            4 => array('item total', 'items total', 'total item', 'item amount'),
            5 => array('discount', 'disc'),
            6 => array('taxable', 'taxable amount', 'taxable amt'),
            7 => array('tax', 'tax amount', 'tax amt', 'gst', 'igst', 'cgst', 'sgst'),
            8 => array('total amount', 'total', 'sub total', 'subtotal'),
            9 => array('extra charge', 'extra charged', 'charges', 'delivery charge'),
            10 => array('adjustment', 'round off', 'round-off', 'roundoff'),
            11 => array('grand total', 'grand', 'net total', 'net amount', 'payable'),
            12 => array('action', 'actions', 'menu', 'ellipsis'),
        );

        // helper: safe lowercase
        $toLower = function($s) {
            if (function_exists('mb_strtolower'))
                return mb_strtolower($s, 'UTF-8');
            return strtolower($s);
        };


        $db1 = new DbCompanyLoader($this->database);
        $existingConfigRow = $db1->select([" * "], "REPORT_CONFIG")
                ->where(["REPORT_ID" => $report])
                ->fetchRow();

        $existingConfig = [];
        if (!empty($existingConfigRow) && isset($existingConfigRow["DATA_SETS"])) {
            $existingConfig = json_decode($existingConfigRow["DATA_SETS"], true);
        }

        $system = 'You are a layout interpreter for a 13-column sales report.
        Current user config (array of 0=hidden, 1=shown, index matches columns): ' . json_encode($existingConfig) . '
        When the user asks to show or hide a column, update only those columns in the config and keep all other columns as they are.
        Return STRICT JSON ONLY with schema:

        {
          "only": [string],  // optional; if present, treat as show-only (all others hidden)
          "show": [string],  // optional; turn these ON (set to 1)
          "hide": [string],  // optional; turn these OFF (set to 0)
          "save": boolean    // optional; default false
        }

        Allowed strings (canonical): ["sl","date","invoice no","party name","item total","discount","taxable","tax","total amount","extra charge","adjustment","grand total","action"]
        No prose. No extra fields. Output JSON only.

        If the user prompt is ambiguous, use the current config as the default.
        Respond with STRICT JSON ONLY. Do not include any explanation, markdown, or extra text. Your response must start and end with a single JSON object.
        ';

//        // System prompt (Responses API)
//        $system = 
//        'You are a layout interpreter for a 13-column sales report.
//        Current user config: ' . json_encode($existingConfig) . '
//        Return STRICT JSON ONLY with schema:
//
//        {
//        "only": [string],  // optional; if present, treat as show-only
//        "show": [string],  // optional; turn these ON
//        "hide": [string],  // optional; turn these OFF
//        "save": boolean    // optional; default false
//        }
//
//        Allowed strings (canonical): ["sl","date","invoice no","party name","item total","discount","taxable","tax","total amount","extra charge","adjustment","grand total","action"]
//        No prose. No extra fields. Output JSON only.
//
//        Respond with STRICT JSON ONLY. Do not include any explanation, markdown, or extra text. Your response must start and end with a single JSON object.
//        ';
//        



        $user = $prompt;

        // Build request body (PHP 5.6 arrays)
        $body = array(
            "model" => "gpt-3.5-turbo",
            "input" => array(
                array("role" => "system", "content" => $system),
                array("role" => "user", "content" => $user)
            )
        );

        // cURL call (Responses API)
        $ch = curl_init("https://api.openai.com/v1/responses");
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            "Authorization: Bearer " . $apiKey,
            "Content-Type: application/json"
        ));
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);

        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Add this for debugging:
        error_log("OpenAI raw response: " . $raw);

        if ($err || $code >= 400) {
            $response["MASSAGE"] = "OPENAI_ERROR";
            $response["RS"] = array("status" => $code, "error" => $err, "raw" => $raw);
            echo json_encode($response);
            return;
        }

        $res = json_decode($raw, true);


        $jsonText = '';

        // Extract output_text (Responses API formats)
        if (is_array($res) && !empty($res['output']) && is_array($res['output'])) {
            foreach ($res['output'] as $item) {
                if (isset($item['content']) && is_array($item['content'])) {
                    foreach ($item['content'] as $content) {
                        if (isset($content['type']) && $content['type'] === 'output_text' && isset($content['text'])) {
                            $jsonText .= $content['text'];
                        }
                    }
                }
            }
        } elseif (is_array($res) && isset($res['output_text'])) {
            $jsonText = $res['output_text'];
        }

        $parsed = json_decode($jsonText, true);
        if (!is_array($parsed)) {
            if (preg_match('/\{.*\}/s', $jsonText, $m)) {
                $parsed = json_decode($m[0], true);
            }
        }
        if (!is_array($parsed)) {
            $response["MASSAGE"] = "PARSE_ERROR";
            $response["RS"] = array(
                "model_text" => $jsonText,
                "raw_response" => $raw // <-- Added: show raw OpenAI response
            );
            echo json_encode($response);
            return;
        }

        // Normalize fields (PHP 5.6 safe)
        $only = array();
        if (isset($parsed['only']) && is_array($parsed['only'])) {
            foreach ($parsed['only'] as $v)
                $only[] = $toLower(trim($v));
        }
        $show = array();
        if (isset($parsed['show']) && is_array($parsed['show'])) {
            foreach ($parsed['show'] as $v)
                $show[] = $toLower(trim($v));
        }
        $hide = array();
        if (isset($parsed['hide']) && is_array($parsed['hide'])) {
            foreach ($parsed['hide'] as $v)
                $hide[] = $toLower(trim($v));
        }
        $save = true;
        //   if (isset($parsed['save'])) $save = (bool)$parsed['save'];
        // helper: terms -> indices
        $terms_to_indices = function($terms) use ($COLS) {
            $idxMap = array();
            foreach ($terms as $t) {
                if ($t === '')
                    continue;
                foreach ($COLS as $i => $aliases) {
                    foreach ($aliases as $a) {
                        if ($t === $a) {
                            $idxMap[$i] = true;
                            break;
                        }
                    }
                }
            }
            return array_keys($idxMap);
        };

        // Build columns: start from previous config, not all ON
        if (is_array($existingConfig) && count($existingConfig) === 13) {
            $columns = array_map('intval', array_values($existingConfig));
        } else {
            $columns = array_fill(0, 13, 1);
        }

        if (!empty($only)) {
            $columns = array_fill(0, 13, 0);
            $onlyIdx = $terms_to_indices($only);
            foreach ($onlyIdx as $i)
                $columns[$i] = 1;
        }

        $showIdx = $terms_to_indices($show);
        foreach ($showIdx as $i)
            $columns[$i] = 1;

        $hideIdx = $terms_to_indices($hide);
        foreach ($hideIdx as $i)
            $columns[$i] = 0;


        // Optionally persist (same as your setdata)
        $savedRow = array();
        if ($save) {




            $datacol = array();
            for ($i = 0; $i < 13; $i++) {
                $datacol[(string) $i] = $columns[$i];
            }

            $data = array();
            $data["REPORT_ID"] = $report;
            $data["REPORT_CODE"] = "LEAD";
            $data["DATA_SETS"] = json_encode($datacol);


            if (!empty($existingConfigRow) && isset($existingConfigRow["ID"]) && $existingConfigRow["ID"] > 0) {
                $data["UPDATE_ON"] = time();
                $db = new DbCompanySave($this->database);
                $upd = $db->set_table("REPORT_CONFIG")->set_columns($data)->update(["ID" => $existingConfigRow["ID"]]);
                if ($upd > 0) {
                    $dbL = new DbCompanyLoader($this->database);
                    $savedRow = $dbL->select([" * "], "REPORT_CONFIG")->where(["ID" => $existingConfigRow["ID"]])->fetchRow();
                }
            } else {
                $data["CREATE_ON"] = time();
                $db = new DbCompanySave($this->database);
                $ins = $db->set_table("REPORT_CONFIG")->set_columns($data)->insert();
                if ($ins > 0) {
                    $dbL = new DbCompanyLoader($this->database);
                    $savedRow = $dbL->select([" * "], "REPORT_CONFIG")->where(["ID" => $ins])->fetchRow();
                }
            }
        }

        $response["SUCCESS"] = 1;
        $response["MASSAGE"] = "TXN_SUCCESS";
        $response["COLUMNS"] = $columns;
        $response["SAVE"] = $save ? true : false;
        $response["RS"] = $savedRow;

        echo json_encode($response);
    }

}
