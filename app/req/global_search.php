<?php

class global_search extends Controller {

    const MAX_TOTAL_RESULTS = 30;
    const MAX_SECTION_RESULTS = 12;

    public function search() {
        Session::apiHeader();

        $response = [
            "SUCCESS" => 0,
            "MESSAGE" => "TXN_FAILED",
            "RS" => []
        ];

        $auth = new OpenAuth();
        $isAuth = $auth->authCompany();
        if (!$isAuth && !Session::is_login()) {
            $response["SUCCESS"] = -1;
            $response["MESSAGE"] = "UNAUTHORIZED";
            echo json_encode($response);
            return;
        }

        $input = filter_input_array(INPUT_POST);
        $query = trim($this->value($input, "q", ""));
        if (strlen($query) < 2) {
            $response["MESSAGE"] = "MIN_QUERY_LENGTH";
            echo json_encode($response);
            return;
        }

        $database = $isAuth ? $auth->getDatabase() : Config::getDatabase();
        $db = new DbCompanyLoader($database);
        $like = "%" . $query . "%";
        $results = [];

        $this->searchLedgers($db, $query, $like, $results);
        $this->searchItems($db, $query, $like, $results);
        $this->searchVouchers($db, $query, $like, $results);
        $this->searchCustomers($db, $query, $like, $results);
        $this->searchHotelBookings($db, $query, $like, $results);
        $this->searchReports($query, $results);

        $this->sortResults($results);
        $results = array_slice($results, 0, self::MAX_TOTAL_RESULTS);
        $this->stripInternalFields($results);
        $response["SUCCESS"] = count($results);
        $response["MESSAGE"] = count($results) > 0 ? "TXN_SUCCESS" : "NO_RESULT";
        $response["RS"] = $results;

        echo json_encode($response);
    }

    private function searchLedgers(PDO $db, $query, $like, &$results) {
        if (!UserSettings::canRead(UserSettings::LEDGER_MASTER)) {
            return;
        }

        $rows = $this->fetchRows($db, "
            SELECT ID, UUID, LEDGER_NAME, LEDGER_ALIAS, PHONE_NO, GSTN, EMAIL, CHILD_GROUP_ID
            FROM " . tableName::T_LEDGER_MASTER . "
            WHERE IS_ACTIVE = 1
              AND (LEDGER_NAME LIKE ? OR LEDGER_ALIAS LIKE ? OR PHONE_NO LIKE ? OR GSTN LIKE ? OR EMAIL LIKE ?)
            ORDER BY LEDGER_NAME ASC
            LIMIT " . self::MAX_SECTION_RESULTS,
            [$like, $like, $like, $like, $like]
        );

        foreach ($rows as $row) {
            $results[] = $this->result(
                "ledger",
                $row["LEDGER_NAME"],
                $this->joinParts([$this->value($row, "PHONE_NO"), $this->value($row, "GSTN"), $this->value($row, "EMAIL")]),
                "/ledger/ledger_statement/" . $this->value($row, "UUID", $row["ID"]),
                "ti ti-user",
                $this->score($query, [$row["LEDGER_NAME"], $this->value($row, "LEDGER_ALIAS"), $this->value($row, "PHONE_NO"), $this->value($row, "GSTN"), $this->value($row, "EMAIL")], 40)
            );
        }
    }

    private function searchItems(PDO $db, $query, $like, &$results) {
        if (!UserSettings::canRead(UserSettings::INVENTORY_MASTER)) {
            return;
        }

        $rows = $this->fetchRows($db, "
            SELECT ID, ITEM_CODE, SHORT_CODE, SKU, ITEM_NAME, CATEGORY_NAME, BRAND_NAME, HSN_CODE, UNIT
            FROM " . tableName::T_INVENTORY_MASTER . "
            WHERE IS_ACTIVE = 1
              AND (ITEM_NAME LIKE ? OR ITEM_CODE LIKE ? OR SHORT_CODE LIKE ? OR SKU LIKE ? OR HSN_CODE LIKE ?)
            ORDER BY ITEM_NAME ASC
            LIMIT " . self::MAX_SECTION_RESULTS,
            [$like, $like, $like, $like, $like]
        );

        foreach ($rows as $row) {
            $results[] = $this->result(
                "item",
                $row["ITEM_NAME"],
                $this->joinParts([$this->value($row, "ITEM_CODE"), $this->value($row, "CATEGORY_NAME"), $this->value($row, "BRAND_NAME"), $this->value($row, "UNIT")]),
                "/inventory/product_list",
                "ti ti-package",
                $this->score($query, [$row["ITEM_NAME"], $this->value($row, "ITEM_CODE"), $this->value($row, "SHORT_CODE"), $this->value($row, "SKU"), $this->value($row, "HSN_CODE")], 70)
            );
        }
    }

    private function searchVouchers(PDO $db, $query, $like, &$results) {
        $canSearch = UserSettings::canRead(UserSettings::SALE) ||
                UserSettings::canRead(UserSettings::PURCHASE) ||
                UserSettings::canRead(UserSettings::PAYMENT) ||
                UserSettings::canRead(UserSettings::RECEIPT) ||
                UserSettings::canRead(UserSettings::JOURNAL);

        if (!$canSearch) {
            return;
        }

        $rows = $this->fetchRows($db, "
            SELECT ID, UUID, CATEGORY, VCH_TYPE, VCH_NO, PREFIX, BILL_NO, LEDGER_NAME, BUYER_NAME, LONGDATE, GRAND_TOTAL, RECEIPT_TOTAL, IS_ACTIVE
            FROM " . tableName::T_INV_VOUCHER_MASTER . "
            WHERE IS_ACTIVE = 1
              AND (VCH_NO LIKE ? OR BILL_NO LIKE ? OR LEDGER_NAME LIKE ? OR BUYER_NAME LIKE ? OR PREFIX LIKE ?)
            ORDER BY ID DESC
            LIMIT " . self::MAX_SECTION_RESULTS,
            [$like, $like, $like, $like, $like]
        );

        foreach ($rows as $row) {
            $category = strtoupper(trim($row["CATEGORY"] ?: $row["VCH_TYPE"]));
            if (!$this->canViewVoucherCategory($category)) {
                continue;
            }

            $amount = floatval($this->value($row, "GRAND_TOTAL", 0));
            if ($amount == 0) {
                $amount = floatval($this->value($row, "RECEIPT_TOTAL", 0));
            }

            $results[] = $this->result(
                "voucher",
                trim(($row["CATEGORY"] ?: $row["VCH_TYPE"]) . " " . ($row["VCH_NO"] ?: $row["BILL_NO"])),
                $this->joinParts([$row["LEDGER_NAME"] ?: $row["BUYER_NAME"], $amount > 0 ? "Amount: " . number_format($amount, 2) : ""]),
                $this->voucherUrl($category, $row["ID"]),
                "ti ti-file-text",
                $this->score($query, [$this->value($row, "VCH_NO"), $this->value($row, "BILL_NO"), $this->value($row, "PREFIX"), $this->value($row, "LEDGER_NAME"), $this->value($row, "BUYER_NAME")], 100)
            );
        }
    }

    private function searchCustomers(PDO $db, $query, $like, &$results) {
        if (!UserSettings::canRead(UserSettings::HOTEL_CUSTOMERS)) {
            return;
        }

        $rows = $this->fetchRows($db, "
            SELECT ID, UUID, FULL_NAME, MOBILE_NUMBER, EMAIL, COMPANY_NAME, GSTIN
            FROM " . tableName::T_CUSTOMERS . "
            WHERE IS_ACTIVE = 1
              AND (FULL_NAME LIKE ? OR MOBILE_NUMBER LIKE ? OR EMAIL LIKE ? OR COMPANY_NAME LIKE ? OR GSTIN LIKE ?)
            ORDER BY ID DESC
            LIMIT " . self::MAX_SECTION_RESULTS,
            [$like, $like, $like, $like, $like]
        );

        foreach ($rows as $row) {
            $results[] = $this->result(
                "customer",
                $row["FULL_NAME"],
                $this->joinParts([$this->value($row, "MOBILE_NUMBER"), $this->value($row, "COMPANY_NAME"), $this->value($row, "GSTIN")]),
                "/hmbooking/customers",
                "ti ti-users",
                $this->score($query, [$row["FULL_NAME"], $this->value($row, "MOBILE_NUMBER"), $this->value($row, "EMAIL"), $this->value($row, "COMPANY_NAME"), $this->value($row, "GSTIN")], 50)
            );
        }
    }

    private function searchHotelBookings(PDO $db, $query, $like, &$results) {
        if (!UserSettings::canRead(UserSettings::HOTEL_ADVANCE_BOOKINGS)) {
            return;
        }

        $rows = $this->fetchRows($db, "
            SELECT ID, BOOKING_CODE, CUSTOMER_NAME, STATUS, CHECK_IN_DATE, CHECK_OUT_DATE, TOTAL_AMOUNT, BALANCE_AMOUNT
            FROM " . tableName::T_HOTEL_BOOKINGS . "
            WHERE IS_ACTIVE = 1
              AND (BOOKING_CODE LIKE ? OR CUSTOMER_NAME LIKE ? OR INVOICE_NUMBER LIKE ? OR GSTIN LIKE ?)
            ORDER BY ID DESC
            LIMIT " . self::MAX_SECTION_RESULTS,
            [$like, $like, $like, $like]
        );

        foreach ($rows as $row) {
            $results[] = $this->result(
                "booking",
                "Booking " . $row["BOOKING_CODE"],
                $this->joinParts([$this->value($row, "CUSTOMER_NAME"), $this->value($row, "STATUS"), "Balance: " . number_format(floatval($this->value($row, "BALANCE_AMOUNT", 0)), 2)]),
                "/hmbooking",
                "ti ti-calendar-check",
                $this->score($query, [$row["BOOKING_CODE"], $this->value($row, "CUSTOMER_NAME")], 80)
            );
        }
    }

    private function searchReports($query, &$results) {
        $menus = array_merge(
            $this->flattenMenu(Menu::reports_menu),
            $this->flattenMenu(Menu::getSettingsMenu()),
            $this->flattenMenu(Menu::getTableOrder()),
            $this->flattenMenu(Menu::getHotelManagement()),
            $this->flattenMenu(Menu::getInventoryMenu()),
            $this->flattenMenu(Menu::getSale()),
            $this->flattenMenu(Menu::getPurchase()),
            $this->flattenMenu(Menu::getAccounts())
        );

        $needle = strtolower($query);
        $seen = [];
        $count = 0;
        foreach ($menus as $item) {
            if ($count >= self::MAX_SECTION_RESULTS) {
                break;
            }

            $label = $this->value($item, "label");
            $url = $this->value($item, "url");
            if ($label === "" || $url === "" || isset($seen[$url])) {
                continue;
            }

            if (strpos(strtolower($label), $needle) === false && strpos(strtolower($url), $needle) === false) {
                continue;
            }

            $seen[$url] = true;
            $count++;
            $results[] = $this->result(
                "page",
                $label,
                $url,
                $url,
                $this->iconClass($this->value($item, "icon")),
                $this->score($query, [$label, $url], 10)
            );
        }
    }

    private function fetchRows(PDO $db, $sql, $params) {
        try {
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return $rows ? $rows : [];
        } catch (Exception $ex) {
            return [];
        }
    }

    private function flattenMenu($items) {
        $flat = [];
        foreach ($items as $item) {
            if (isset($item["url"])) {
                $flat[] = $item;
            }
            if (isset($item["sub_menu"]) && is_array($item["sub_menu"])) {
                $flat = array_merge($flat, $this->flattenMenu($item["sub_menu"]));
            }
        }
        return $flat;
    }

    private function voucherUrl($category, $id) {
        $map = [
            "COUNTER SALE" => "/voucher/counter_sale/",
            "SALE" => "/voucher/sale/",
            "PURCHASE" => "/voucher/purchase/",
            "PURCHASE RETURN" => "/voucher/purchase_return/",
            "SALE RETURN" => "/voucher/sale_return/",
            "PURCHASE ORDER" => "/voucher/purchase_order/",
            "PROFORMA" => "/voucher/proforma/",
            "QUOTATION" => "/voucher/quotation/",
            "CHALLAN" => "/voucher/challan/",
            "PAYMENT" => "/voucher/payment/",
            "RECEIPT" => "/voucher/receipt/",
            "JOURNAL" => "/voucher/journal/",
            "CREDIT NOTE" => "/voucher/credit_note/",
            "DEBIT NOTE" => "/voucher/debit_note/",
            "CONTRA" => "/voucher/contra/"
        ];

        return (isset($map[$category]) ? $map[$category] : "/sale/datewise?id=") . $id;
    }

    private function canViewVoucherCategory($category) {
        $map = [
            "COUNTER SALE" => UserSettings::SALE,
            "SALE" => UserSettings::SALE,
            "PURCHASE" => UserSettings::PURCHASE,
            "PURCHASE RETURN" => UserSettings::PUUCHASE_RETURN,
            "SALE RETURN" => UserSettings::SALE_RETURN,
            "PURCHASE ORDER" => UserSettings::PURCHASE_ORDER,
            "PROFORMA" => UserSettings::PROFORMA,
            "QUOTATION" => UserSettings::QUOTATION,
            "CHALLAN" => UserSettings::CHALLAN,
            "PAYMENT" => UserSettings::PAYMENT,
            "RECEIPT" => UserSettings::RECEIPT,
            "JOURNAL" => UserSettings::JOURNAL,
            "CREDIT NOTE" => UserSettings::CREDIT_NOTE,
            "DEBIT NOTE" => UserSettings::DEBIT_NOTE,
            "CONTRA" => UserSettings::CONTRA
        ];

        return isset($map[$category]) ? UserSettings::canRead($map[$category]) : false;
    }

    private function result($type, $title, $subtitle, $url, $icon, $score = 0) {
        return [
            "type" => $type,
            "title" => trim((string) $title),
            "subtitle" => trim((string) $subtitle),
            "url" => $url,
            "icon" => $icon,
            "_score" => intval($score)
        ];
    }

    private function score($query, $fields, $typeBoost = 0) {
        $needle = strtolower(trim((string) $query));
        $needleDigits = preg_replace('/\D+/', '', $needle);
        $best = 0;

        foreach ($fields as $field) {
            $text = strtolower(trim((string) $field));
            if ($text === "") {
                continue;
            }

            $score = 0;
            if ($text === $needle) {
                $score = 1000;
            } elseif (strpos($text, $needle) === 0) {
                $score = 750;
            } elseif (strpos($text, $needle) !== false) {
                $score = 450;
            }

            $textDigits = preg_replace('/\D+/', '', $text);
            if ($needleDigits !== "" && $textDigits !== "") {
                if ($textDigits === $needleDigits) {
                    $score = max($score, 950);
                } elseif (strpos($textDigits, $needleDigits) === 0) {
                    $score = max($score, 700);
                } elseif (strpos($textDigits, $needleDigits) !== false) {
                    $score = max($score, 420);
                }
            }

            if ($score > 0) {
                $score += max(0, 80 - strlen($text));
            }

            if ($score > $best) {
                $best = $score;
            }
        }

        return $best + intval($typeBoost);
    }

    private function sortResults(&$results) {
        usort($results, function ($a, $b) {
            $aScore = isset($a["_score"]) ? intval($a["_score"]) : 0;
            $bScore = isset($b["_score"]) ? intval($b["_score"]) : 0;
            if ($aScore == $bScore) {
                return strcasecmp($a["title"], $b["title"]);
            }
            return $aScore > $bScore ? -1 : 1;
        });
    }

    private function stripInternalFields(&$results) {
        foreach ($results as $index => $row) {
            if (isset($results[$index]["_score"])) {
                unset($results[$index]["_score"]);
            }
        }
    }

    private function value($array, $key, $default = "") {
        return is_array($array) && isset($array[$key]) ? $array[$key] : $default;
    }

    private function iconClass($icon) {
        $icon = trim((string) $icon);
        if ($icon === "") {
            return "ti ti-search";
        }
        if (strpos($icon, "ti ") === 0 || strpos($icon, "ti-") === 0) {
            return $icon;
        }
        return "ti ti-" . $icon;
    }

    private function joinParts($parts) {
        $clean = [];
        foreach ($parts as $part) {
            $part = trim((string) $part);
            if ($part !== "") {
                $clean[] = $part;
            }
        }
        return implode(" | ", $clean);
    }
}
