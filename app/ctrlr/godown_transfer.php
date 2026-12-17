<?php

class godown_transfer extends Controller {

    private $database = null;

    public function index() {
        if (Session::is_login()) {
            $this->requirePermission("create");
            $this->loadTransferForm(0);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function edit($id) {
        if (Session::is_login()) {
            $this->requirePermission("update");
            $this->loadTransferForm(intval($id));
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function view($id) {
        if (Session::is_login()) {
            $this->requirePermission("read");
            $this->load_data("main/godown_transfer/reports/view", [
                "TRANSFER_ID" => intval($id),
                "PERMISSIONS" => $this->permissions()
            ]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function datewise() {
        if (Session::is_login()) {
            $this->requirePermission("read");
            $this->load_data("main/godown_transfer/reports/datewise", [
                "PERMISSIONS" => $this->permissions()
            ]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function from_godown_report() {
        $this->loadReport("from_godown", "From Godown Wise Transfer");
    }

    public function to_godown_report() {
        $this->loadReport("to_godown", "To Godown Wise Transfer");
    }

    public function item_report() {
        $this->loadReport("item", "Item Wise Godown Transfer");
    }

    public function date_summary() {
        $this->loadReport("date_summary", "Date Wise Transfer Summary");
    }

    private function loadTransferForm($transferId) {
        $this->database = Config::getDatabase();
        $db = new DbCompanyLoader($this->database);
        $godowns = $db->select([" * "], tableName::T_INVENTORY_GODOWN)
                ->where(["IS_ACTIVE" => 1])
                ->fetchAll();

        $this->load_data("main/godown_transfer/enter/godown_transfer", [
            "GODOWNS" => $godowns ? $godowns : [],
            "TRANSFER_ID" => $transferId,
            "PERMISSIONS" => $this->permissions()
        ]);
    }

    private function loadReport($type, $title) {
        if (Session::is_login()) {
            $this->requirePermission("read");
            $this->database = Config::getDatabase();
            $db = new DbCompanyLoader($this->database);
            $godowns = $db->select([" * "], tableName::T_INVENTORY_GODOWN)
                    ->where(["IS_ACTIVE" => 1])
                    ->fetchAll();

            $this->load_data("main/godown_transfer/reports/report", [
                "REPORT_TYPE" => $type,
                "REPORT_TITLE" => $title,
                "GODOWNS" => $godowns ? $godowns : [],
                "PERMISSIONS" => $this->permissions()
            ]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    private function permissions() {
        return [
            "CAN_READ" => UserSettings::canRead(UserSettings::GODOWN_TRANSFER),
            "CAN_CREATE" => UserSettings::canCreate(UserSettings::GODOWN_TRANSFER),
            "CAN_UPDATE" => UserSettings::canUpdate(UserSettings::GODOWN_TRANSFER),
            "CAN_DELETE" => UserSettings::canDelete(UserSettings::GODOWN_TRANSFER),
            "CAN_PRINT" => UserSettings::canRead(UserSettings::GODOWN_TRANSFER_PRINT)
        ];
    }

    private function requirePermission($action) {
        $permissions = $this->permissions();
        $map = [
            "read" => "CAN_READ",
            "create" => "CAN_CREATE",
            "update" => "CAN_UPDATE",
            "delete" => "CAN_DELETE",
            "print" => "CAN_PRINT"
        ];
        $key = isset($map[$action]) ? $map[$action] : "CAN_READ";
        if (empty($permissions[$key])) {
            header("Location: /");
            exit();
        }
    }

}
