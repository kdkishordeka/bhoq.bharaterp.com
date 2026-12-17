<?php

class user_settings extends Controller {

    private $database = NULL;

    public function index() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";
        $response["RS"] = array();

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $db = new DbCompanyLoader($this->database);
            $rows = $db->select([" * "], tableName::T_USER_SETTINGS)
                    ->filter("USER_ID = ? AND IS_ACTIVE = ?", [$arr["USER_ID"], 1])
                    ->fetchAll();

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

    public function sync_global() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $default_data = UserSettings::DEFAULT_USER_SETTINGS;
            $arr = filter_input_array(INPUT_POST);
            $count = 0;

            foreach ($default_data as $data) {
                $db = new DbCompanyLoader($this->database);
                $row = $db->select(["ID"], tableName::T_USER_SETTINGS)
                        ->filter("( USER_ID = ? AND CODE = ? ) AND IS_ACTIVE = ?", [$arr["USER_ID"], $data["CODE"], 1])
                        ->fetchRow();
                if ($row) {
                    $count++;
                } else {
                    $data["USER_ID"] = $arr["USER_ID"];
                    $db1 = new DbCompanySave($this->database);
                    $save = $db1->set_table(tableName::T_USER_SETTINGS)->set_columns($data)->insert();
                    if ($save > 0) {
                        $count++;
                    }
                }
            }
            if (count($default_data) === $count) {
                $response["SUCCESS"] = $count;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function update() {
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $id = $arr["ID"];
            unset($arr["ID"]);
            $db = new DbCompanySave($this->database);
            $up = $db->set_table(tableName::T_USER_SETTINGS)->set_columns($arr)->update(["ID" => $id]);
            if ($up > 0) {
                $response["SUCCESS"] = $id;
                $response["MASSAGE"] = "TXN_SUCCESS";
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

    public function bulk_update() {
        Session::apiHeader();
        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        $this->database = $auth->getDatabase();
        $response = array();
        $response["SUCCESS"] = 0;
        $response["MASSAGE"] = "TXN_FAILED";

        if ($isAuth) {
            $arr = filter_input_array(INPUT_POST);
            $userId = isset($arr["USER_ID"]) ? intval($arr["USER_ID"]) : 0;
            $target = isset($arr["TARGET"]) ? trim($arr["TARGET"]) : 'ALL';

            if ($userId > 0) {
                try {
                    $pdo = DbManager::pdo($this->database);
                } catch (\Exception $e) {
                    $pdo = null;
                }
                if (!$pdo) {
                    $db = new DbCompanySave($this->database);
                    $pdo = method_exists($db, 'getPdo') ? $db->getPdo() : (method_exists($db, 'pdo') ? $db->pdo() : $db);
                }

                if ($target === 'ALL') {
                    $updates = [];
                    $params = [];
                    foreach (['IS_READ', 'IS_CREATE', 'IS_UPDATE', 'IS_DELETE'] as $col) {
                        if (isset($arr[$col])) {
                            $updates[] = "$col = ?";
                            $params[] = intval($arr[$col]) > 0 ? 1 : 0;
                        }
                    }
                    if (!empty($updates)) {
                        $params[] = $userId;
                        $sql = "UPDATE " . tableName::T_USER_SETTINGS . " SET " . implode(", ", $updates) . " WHERE USER_ID = ? AND IS_ACTIVE = 1";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute($params);
                        $response["SUCCESS"] = 1;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                        $response["AFFECTED"] = $stmt->rowCount();
                    }
                } else if ($target === 'MODULE') {
                    $moduleId = isset($arr["MODULE_ID"]) ? intval($arr["MODULE_ID"]) : 0;
                    $updates = [];
                    $params = [];
                    foreach (['IS_READ', 'IS_CREATE', 'IS_UPDATE', 'IS_DELETE'] as $col) {
                        if (isset($arr[$col])) {
                            $updates[] = "$col = ?";
                            $params[] = intval($arr[$col]) > 0 ? 1 : 0;
                        }
                    }
                    if (!empty($updates) && $moduleId > 0) {
                        $params[] = $userId;
                        $params[] = $moduleId;
                        $sql = "UPDATE " . tableName::T_USER_SETTINGS . " SET " . implode(", ", $updates) . " WHERE USER_ID = ? AND MODULE_ID = ? AND IS_ACTIVE = 1";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute($params);
                        $response["SUCCESS"] = 1;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                        $response["AFFECTED"] = $stmt->rowCount();
                    }
                } else if ($target === 'COLUMN') {
                    $field = isset($arr["FIELD"]) ? trim($arr["FIELD"]) : '';
                    $val = (isset($arr["VALUE"]) && intval($arr["VALUE"]) > 0) ? 1 : 0;
                    $moduleId = isset($arr["MODULE_ID"]) ? intval($arr["MODULE_ID"]) : 0;
                    if (in_array($field, ['IS_READ', 'IS_CREATE', 'IS_UPDATE', 'IS_DELETE'])) {
                        if ($moduleId > 0) {
                            $sql = "UPDATE " . tableName::T_USER_SETTINGS . " SET $field = ? WHERE USER_ID = ? AND MODULE_ID = ? AND IS_ACTIVE = 1";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([$val, $userId, $moduleId]);
                        } else {
                            $sql = "UPDATE " . tableName::T_USER_SETTINGS . " SET $field = ? WHERE USER_ID = ? AND IS_ACTIVE = 1";
                            $stmt = $pdo->prepare($sql);
                            $stmt->execute([$val, $userId]);
                        }
                        $response["SUCCESS"] = 1;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                        $response["AFFECTED"] = $stmt->rowCount();
                    }
                } else if ($target === 'ROW') {
                    $id = isset($arr["ID"]) ? intval($arr["ID"]) : 0;
                    $updates = [];
                    $params = [];
                    foreach (['IS_READ', 'IS_CREATE', 'IS_UPDATE', 'IS_DELETE'] as $col) {
                        if (isset($arr[$col])) {
                            $updates[] = "$col = ?";
                            $params[] = intval($arr[$col]) > 0 ? 1 : 0;
                        }
                    }
                    if ($id > 0 && !empty($updates)) {
                        $params[] = $id;
                        $params[] = $userId;
                        $sql = "UPDATE " . tableName::T_USER_SETTINGS . " SET " . implode(", ", $updates) . " WHERE ID = ? AND USER_ID = ? AND IS_ACTIVE = 1";
                        $stmt = $pdo->prepare($sql);
                        $stmt->execute($params);
                        $response["SUCCESS"] = 1;
                        $response["MASSAGE"] = "TXN_SUCCESS";
                        $response["AFFECTED"] = $stmt->rowCount();
                    }
                }
            }
        } else {
            $response["SUCCESS"] = -1;
            $response["MASSAGE"] = "UNAUTHORIZED";
        }
        echo json_encode($response);
    }

}
