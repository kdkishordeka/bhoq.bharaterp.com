<?php

class industry_settings {

    // Define all setting keys as constants
    const retails = "retails";
    const pharmacy = "pharmacy";
    const all = "all";
    const hotel = "hotel";
    const manufacturing = "manufacturing";
    const restaurant = "restaurant";
    const payroll = "payroll";
    const optical = "optical";
    const laundry = "laundry";

    public static function getIndustry() {
        Session::init();

        if (industry != "") {
            return industry;
        }

        $in = Session::getString(Session::INDUSTRY);
        return $in == "" ? "all" : $in;
    }

    public static function sync_industry_config($database, $user_id = 1) {
        $g_db = new DbCompanyLoader(Config::getGlobalDatabase());
        $g_rows = $g_db->select([" * "], tableName::INDUSTRY_CONFIG)->fetchAll();
        $db = new DbCompanyLoader($database);
        $sv = new DbCompanySave($database);
        foreach ($g_rows as $g_row) {
            $isExist = $db->select(["ID"], tableName::INDUSTRY_CONFIG)->where(["UUID" => $g_row["UUID"]])->fetchRow();
            unset($g_row["ID"]);
            if ($isExist) {
                $g_row["UPDATE_BY"] = $user_id;
                $g_row["UPDATE_ON"] = Dates::get_current_millis();
                $sv->set_table(tableName::INDUSTRY_CONFIG)->set_columns($g_row)->update(["ID" => $isExist["ID"]]);
            } else {
                $g_row["CREATE_BY"] = $user_id;
                $g_row["CREATE_ON"] = Dates::get_current_millis();
                $sv->set_table(tableName::INDUSTRY_CONFIG)->set_columns($g_row)->insert();
            }
        }
    }

}
