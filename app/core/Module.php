<?php

class Module {

    const ACCOUNTING = 1001;
    const INVOICE = 1002;
    const POS = 1003;
    const EXPENSES = 1004;
    const CRM = 1005;
    const SALES = 1006;
    const SUBSCRIPTIONS = 1007;
    const RENTAL = 1008;
    const INVENTORY = 1009;
    const MANUFACTURING = 1010;
    const PURCHASE = 1011;
    const MAINTENANCE = 1012;
    const DESK = 1013;
    const RETURNS = 1014;
    const ORDER = 1015;
    const CHALLAN = 1016;
    const TABLE_ORDER = 1017;
    const QUOTATION = 1018;
    const EWAYBILL = 1019;
    const EINVOICE = 1020;
    const FREE_WHATSAPP = 1021;
    const ROOM_BOOKING = 1022;
    const OPTICAL = 1023;
    const AI_IMAPORT = 1024;
    const STOCK_ADJUSTMENT = 1025;
    const HR_PAYROLL = 1026;
    const LAUNDRY = 1027;

    public static function getStatus($code) {

        Session::init();
        $ok = FALSE;
        $settings = Session::getArr(Session::APP_MODULES);
        foreach ($settings as $list) {
            if ($list["CODE"] == $code) {
                $ok = $list["STATUS"] == 1;
                break; // Exit the loop once the setting is found
            }
        }
        if (!$ok) {
            return FALSE;
        }
        return Entitlement::hasModule($code);
    }

    public static function sync_modules($database, $user_id = 1) {
        $g_db = new DbCompanyLoader(Config::getGlobalDatabase());
        $g_rows = $g_db->select([" * "], tableName::MODULES)->fetchAll();
        $db = new DbCompanyLoader($database);
        $sv = new DbCompanySave($database);

        $existing_rows = $db->select([" * "], tableName::MODULES)->fetchAll();
        if (!is_array($existing_rows)) {
            $existing_rows = [];
        }

        if (is_array($g_rows)) {
            foreach ($g_rows as $g_row) {
                $g_uuid = !empty($g_row["UUID"]) ? $g_row["UUID"] : null;
                $g_code = !empty($g_row["CODE"]) ? (int)$g_row["CODE"] : null;
                $g_name = !empty($g_row["NAME"]) ? strtoupper(trim($g_row["NAME"])) : null;

                // Collect all matching rows from client DB
                $matching_indices = [];
                foreach ($existing_rows as $idx => $erow) {
                    $e_uuid = !empty($erow["UUID"]) ? $erow["UUID"] : null;
                    $e_code = !empty($erow["CODE"]) ? (int)$erow["CODE"] : null;
                    $e_name = !empty($erow["NAME"]) ? strtoupper(trim($erow["NAME"])) : null;

                    $is_uuid_match = ($g_uuid !== null && $e_uuid !== null && $g_uuid === $e_uuid);
                    $is_code_match = ($g_code !== null && $e_code !== null && $g_code === $e_code);
                    $is_name_match = ($g_name !== null && $e_name !== null && $g_name === $e_name);

                    if ($is_uuid_match || $is_code_match || $is_name_match) {
                        $matching_indices[] = $idx;
                    }
                }

                if (!empty($matching_indices)) {
                    // Pick primary row to keep
                    $primary_idx = null;

                    // Prefer UUID match first
                    foreach ($matching_indices as $idx) {
                        $erow = $existing_rows[$idx];
                        if (!empty($erow["UUID"]) && $g_uuid !== null && $erow["UUID"] === $g_uuid) {
                            $primary_idx = $idx;
                            break;
                        }
                    }

                    // Prefer CODE match second
                    if ($primary_idx === null) {
                        foreach ($matching_indices as $idx) {
                            $erow = $existing_rows[$idx];
                            if (!empty($erow["CODE"]) && $g_code !== null && (int)$erow["CODE"] === $g_code) {
                                $primary_idx = $idx;
                                break;
                            }
                        }
                    }

                    if ($primary_idx === null) {
                        $primary_idx = $matching_indices[0];
                    }

                    $primary_row = $existing_rows[$primary_idx];

                    // Check if any duplicate or existing row has STATUS = 1 to preserve activation
                    $has_status_1 = false;
                    foreach ($matching_indices as $idx) {
                        if (isset($existing_rows[$idx]["STATUS"]) && (int)$existing_rows[$idx]["STATUS"] === 1) {
                            $has_status_1 = true;
                            break;
                        }
                    }

                    // Remove all duplicate rows from client database
                    foreach ($matching_indices as $idx) {
                        if ($idx !== $primary_idx) {
                            $dup_id = $existing_rows[$idx]["ID"];
                            $sv->set_table(tableName::MODULES)->delete(["ID" => $dup_id]);
                            unset($existing_rows[$idx]);
                        }
                    }

                    // Prepare update payload from global row
                    unset($g_row["ID"]);
                    unset($g_row["STATUS"]);

                    $g_row["UPDATE_BY"] = $user_id;
                    $g_row["UPDATE_ON"] = Dates::get_current_millis();

                    if ($has_status_1) {
                        $g_row["STATUS"] = 1;
                    } elseif (isset($primary_row["STATUS"])) {
                        $g_row["STATUS"] = $primary_row["STATUS"];
                    }

                    $sv->set_table(tableName::MODULES)->set_columns($g_row)->update(["ID" => $primary_row["ID"]]);

                    // Update local existing_rows memory
                    $existing_rows[$primary_idx] = array_merge($primary_row, $g_row);
                } else {
                    unset($g_row["ID"]);
                    $g_row["CREATE_BY"] = $user_id;
                    $g_row["CREATE_ON"] = Dates::get_current_millis();
                    $new_id = $sv->set_table(tableName::MODULES)->set_columns($g_row)->insert();
                    if ($new_id) {
                        $g_row["ID"] = $new_id;
                        $existing_rows[] = $g_row;
                    }
                }
            }
        }

        // Cleanup pass for any remaining duplicate CODEs or NAMEs in client DB
        $fresh_rows = $db->select([" * "], tableName::MODULES)->fetchAll();
        if (is_array($fresh_rows)) {
            $seen_codes = [];
            $seen_names = [];
            foreach ($fresh_rows as $frow) {
                $code = !empty($frow["CODE"]) ? (int)$frow["CODE"] : null;
                $name = !empty($frow["NAME"]) ? strtoupper(trim($frow["NAME"])) : null;

                $is_dup = false;
                if ($code !== null && isset($seen_codes[$code])) {
                    $is_dup = true;
                }
                if ($name !== null && isset($seen_names[$name])) {
                    $is_dup = true;
                }

                if ($is_dup) {
                    $sv->set_table(tableName::MODULES)->delete(["ID" => $frow["ID"]]);
                } else {
                    if ($code !== null) {
                        $seen_codes[$code] = $frow["ID"];
                    }
                    if ($name !== null) {
                        $seen_names[$name] = $frow["ID"];
                    }
                }
            }
        }
    }

}
