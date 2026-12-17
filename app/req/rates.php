<?php
/**
 * Controller for managing Hotel Rate Plans (Tariffs)
 */
class rates extends Controller {
    private $database = NULL;
    private $userId = 1;
    private $db = NULL;

    private function initialize() {
        Session::apiHeader();
        $auth = new OpenAuth();
        if ($auth->authCompany()) {
            $this->database = $auth->getDatabase();
            $this->userId = $auth->getUid();
            $this->db = new DbCompanyLoader($this->database);
            return true;
        }
        echo json_encode(array("SUCCESS" => -1, "MESSAGE" => "UNAUTHORIZED"));
        return false;
    }

    private function requireHotelPermission($code, $action) {
        $userSession = new Session();
        $userAuth = $userSession->setUserDetals($this->database, $this->userId);
        $access = $userAuth->getAccess();
        if ($access == "ADMIN") {return true;}
        $db = new DbCompanyLoader($this->database);
        $row = $db->select(array("IS_READ", "IS_CREATE", "IS_UPDATE", "IS_DELETE"), tableName::T_USER_SETTINGS)
                  ->filter("USER_ID = ? AND CODE = ? AND IS_ACTIVE = ?", array($this->userId, $code, 1))
                  ->fetchRow();
        $allowed = false;
        if ($row) {
            if ($action === "read") $allowed = intval($row["IS_READ"]) > 0;
            if ($action === "create") $allowed = intval($row["IS_CREATE"]) > 0;
            if ($action === "update") $allowed = intval($row["IS_UPDATE"]) > 0;
            if ($action === "delete") $allowed = intval($row["IS_DELETE"]) > 0;
            if ($action === "create_or_update") $allowed = intval($row["IS_CREATE"]) > 0 || intval($row["IS_UPDATE"]) > 0;
        }
        if ($allowed) return true;
        echo json_encode(array("SUCCESS" => -2, "MESSAGE" => "NO_PERMISSION", "SUB_MESSAGE" => "Permission denied."));
        return false;
    }

    /**
     * Get All Active Rate Plans
     */
    public function lists() {
        if (!$this->initialize()) return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_RATE_PLANS, "read")) return;
        
        $plans = $this->db->select(array("*"), "HOTEL_RATE_PLANS")
                          ->where(array("IS_ACTIVE" => 1))
                          ->order("PLAN_NAME", "ASC")
                          ->fetchAll();
                          
        echo json_encode(array("SUCCESS" => 1, "RS" => $plans));
    }

    /**
     * Save or Update Rate Plan
     */
    public function save() {
        if (!$this->initialize()) return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_RATE_PLANS, "create_or_update")) return;

        $data = filter_input_array(INPUT_POST);
        $id = isset($data['ID']) ? (int)$data['ID'] : 0;
        
        if (empty($data['PLAN_NAME']) || empty($data['PLAN_CODE'])) {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Plan Name and Code are required"));
            return;
        }

        $dbSave = new DbCompanySave($this->database);
        $dbSave->set_table("HOTEL_RATE_PLANS")->set_columns($data);

        if ($id > 0) {
            $data['UPDATED_AT'] = time();
            $res = $dbSave->update(array("ID" => $id));
            $msg = "Rate Plan updated successfully";
        } else {
            unset($data['ID']);
            $data['CREATED_AT'] = time();
            $data['UPDATED_AT'] = time();
            $data['IS_ACTIVE'] = 1;
            $res = $dbSave->insert();
            $msg = "Rate Plan created successfully";
        }

        if ($res !== false) {
            echo json_encode(array("SUCCESS" => 1, "MESSAGE" => $msg));
        } else {
            echo json_encode(array("SUCCESS" => 0, "MESSAGE" => "Database operation failed"));
        }
    }

    /**
     * Delete Rate Plan (Soft Delete)
     */
    public function delete($id = 0) {
        if (!$this->initialize()) return;
        if (!$this->requireHotelPermission(UserSettings::HOTEL_RATE_PLANS, "delete")) return;
        $id = (int)$id;

        if ($id > 0) {
            $dbSave = new DbCompanySave($this->database);
            $res = $dbSave->set_table("HOTEL_RATE_PLANS")
                          ->set_columns(array("IS_ACTIVE" => 0, "UPDATED_AT" => time()))
                          ->update(array("ID" => $id));
            
            echo json_encode(array("SUCCESS" => 1, "MESSAGE" => "Plan deleted"));
        }
    }
}
