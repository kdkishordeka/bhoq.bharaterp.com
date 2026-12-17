<?php

class setting extends Controller {

    public function index() {
        if (Session::is_login()) {
            $this->load("settings/admin/app_app_config");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function change_industry() {
        if (Session::is_login()) {
            $db = new DbCompanyLoader(Config::getDatabase());
            $industrys = $db->select([" * "], tableName::INDUSTRY_CONFIG)->where(["IS_ACTIVE" => 1])->fetchAll();
            $this->load_data("settings/user/change_industry", ["industrys" => $industrys]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function preferences() {
        if (Session::is_login()) {
            $this->load("settings/user/preferences");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function invoice() {
        Session::apiHeader();
        if (Session::is_login()) {
            $db = new DbCompanyLoader(Config::getDatabase());
            $settings = $db->select(["ID", "SETTING_KEY", "SETTING_VALUE"], tableName::INVOICE_SETTINGS)->fetchAll();
            $this->load_data("settings/user/invoice", ["settings" => $settings]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function invoice_format() {
        if (Session::is_login()) {
            $this->load("settings/user/invoice_format");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function custom_fields() {
        if (Session::is_login()) {
            $this->load("settings/user/custom_fields");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function bank_accounts() {
        if (Session::is_login()) {
            $this->load("settings/user/bank_accounts");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function einvoice() {
        header('Location: /setting/gst_setup?service=EINVOICE');
    }

    public function ewaybill() {
        header('Location: /setting/gst_setup?service=EWAYBILL');
    }

    public function gst_setup() {
        $post = $_SERVER['REQUEST_METHOD'] === 'POST';
        $action = $post ? $this->gstSetupValue($_POST, 'action') : '';
        $ajax = $post && isset($_SERVER['HTTP_X_REQUESTED_WITH'])
            && strcasecmp($_SERVER['HTTP_X_REQUESTED_WITH'], 'XMLHttpRequest') === 0;
        header('Cache-Control: private, no-store');
        if (!Session::is_login()) {
            if ($ajax) {
                return $this->gstSetupResponse('Your session has expired. Sign in again and retry.', 401);
            }
            header('Location: /user/signin');
            return;
        }
        $companyId = (int) Session::getCompanyId();
        if ($companyId <= 0 || (!Session::isAdmin() && !Session::admin_access())) {
            if ($ajax) {
                return $this->gstSetupResponse('Only company administrators can manage GST setup.', 403);
            }
            http_response_code(403);
            echo 'Only company administrators can manage GST setup.';
            return;
        }

        require_once __DIR__ . '/../core/GstSetupProfiles.php';
        $csrfKey = 'gst_setup_csrf_' . $companyId;
        $noticeKey = 'gst_setup_notice_' . $companyId;
        if (!isset($_SESSION[$csrfKey])) {
            $strong = false;
            if (function_exists('random_bytes')) {
                $bytes = random_bytes(32);
                $strong = true;
            } else {
                $bytes = function_exists('openssl_random_pseudo_bytes') ? openssl_random_pseudo_bytes(32, $strong) : false;
            }
            if (!$strong || $bytes === false || strlen($bytes) !== 32) {
                if ($ajax) {
                    return $this->gstSetupResponse('The server could not initialize a secure GST setup form.', 503);
                }
                http_response_code(503);
                echo 'The server could not initialize a secure GST setup form.';
                return;
            }
            $_SESSION[$csrfKey] = bin2hex($bytes);
        }

        $input = $post ? $_POST : $_GET;
        $service = $this->gstSetupValue($input, 'service') === 'EWAYBILL' ? 'EWAYBILL' : 'EINVOICE';
        $id = max(0, (int) $this->gstSetupValue($input, 'profile'));
        if ($post && !hash_equals($_SESSION[$csrfKey], $this->gstSetupValue($_POST, 'csrf'))) {
            if ($ajax) {
                return $this->gstSetupResponse('The GST setup form has expired. Reload the page and try again.', 403);
            }
            http_response_code(403);
            echo 'The GST setup form has expired. Reload the page and try again.';
            return;
        }

        $profiles = [];
        $profile = null;
        $loadError = '';
        $notice = null;
        $savedProfile = null;
        $connectionChecksAvailable = false;
        $connectionCheck = null;
        $status = 200;
        try {
            $db = DbManager::pdo(Config::getDatabase());
            $connectionChecksAvailable = GstSetupProfiles::connectionChecksAvailable($db);
            $profiles = GstSetupProfiles::all($db, $companyId, $connectionChecksAvailable);
            foreach ($profiles as $candidate) {
                if ($candidate['API_ID'] === $service && ((int) $candidate['ID'] === $id || (!$post && !isset($input['profile'])))) {
                    $profile = $candidate;
                    break;
                }
            }
            if (!$post && $id > 0 && !$profile) {
                http_response_code(404);
                $loadError = 'That GST profile is unavailable for this company and service.';
            }
            if ($post) {
                if (!in_array($this->gstSetupValue($_POST, 'service'), ['EINVOICE', 'EWAYBILL'], true) || ($id > 0 && !$profile)) {
                    throw new InvalidArgumentException('Select a profile belonging to this company and service.');
                }
                if ($action === 'save') {
                    $environment = $this->gstSetupValue($_POST, 'environment');
                    $gstin = strtoupper($this->gstSetupValue($_POST, 'gstin'));
                    $username = $this->gstSetupValue($_POST, 'username');
                    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
                    $both = $this->gstSetupValue($_POST, 'both') === '1';
                    $id = GstSetupProfiles::save($db, $companyId, $id, $service, $environment, $gstin, $username, $password, $both);
                    error_log(sprintf('GST profile saved company=%d actor=%d profile=%d service=%s live=%d both=%d',
                        $companyId, (int)Session::getUserId(), $id, $service, (int)$environment, (int)$both));
                    $notice = [true, $both ? 'GST profiles saved for both services.' : 'GST profile saved.'];
                    $savedProfile = ['id' => $id, 'gstin' => $gstin, 'username' => $username, 'environment' => $environment];
                    if ($connectionChecksAvailable) {
                        $connectionCheck = $this->gstSetupConnectionData(GstSetupProfiles::latestConnectionCheck($db, $companyId, $id));
                    }
                } elseif ($profile && $profile['HAS_PASSWORD'] && in_array($action, ['test_connection', 'test_generate'], true)) {
                    $notice = $this->gstSetupTest($profile, $action);
                    $checkedAt = $action === 'test_connection' && $connectionChecksAvailable ? (string)round(microtime(true) * 1000) : null;
                    $status = $notice[0] ? 200 : 502;
                    error_log(sprintf('GST profile check company=%d actor=%d profile=%d service=%s action=%s success=%d',
                        $companyId, (int)Session::getUserId(), $id, $service, $action, (int)$notice[0]));
                    if ($checkedAt !== null) {
                        $check = GstSetupProfiles::recordConnectionCheck($db, $companyId, $id, $profile['CREDENTIAL_REVISION'], $checkedAt, $notice[0]);
                        $connectionCheck = $this->gstSetupConnectionData($check);
                        if (!$check || (string)$check['CREDENTIAL_REVISION'] !== (string)$profile['CREDENTIAL_REVISION']) {
                            $notice = [false, 'This profile changed during the test. Check the saved login and test it again.'];
                            $status = 409;
                        } elseif ((float)$check['CONNECTION_CHECKED_AT'] > (float)$checkedAt) {
                            $notice = [false, 'A newer connection result was already saved for this profile.'];
                            $status = 409;
                        }
                    }
                } else {
                    throw new InvalidArgumentException('Save or select the profile before running a test.');
                }
            }
        } catch (InvalidArgumentException $error) {
            $notice = [false, $error->getMessage()];
            $status = 422;
        } catch (GstProfilePasswordException $error) {
            $notice = [false, $error->getMessage()];
            $status = 503;
        } catch (RuntimeException $error) {
            if ($post && $profile && $action !== 'save' && !($error instanceof PDOException)) {
                $notice = [false, $error->getMessage()];
                $status = 502;
            } else {
                $loadError = 'The GST profiles could not be loaded or saved. Try again or contact the administrator.';
            }
        } catch (Exception $error) {
            $loadError = 'The GST profiles could not be loaded or saved. Try again or contact the administrator.';
        }
        if ($post) {
            if ($loadError !== '') {
                $notice = [false, $loadError];
                $status = 500;
            }
            if ($ajax) {
                return $this->gstSetupResponse($notice[1], $status, $savedProfile, $connectionCheck);
            }
            $_SESSION[$noticeKey] = $notice;
            header('Location: /setting/gst_setup?service=' . $service . '&profile=' . $id, true, 303);
            return;
        }

        if ($notice === null && isset($_SESSION[$noticeKey])) {
            $notice = $_SESSION[$noticeKey];
        }
        unset($_SESSION[$noticeKey]);
        $this->load_data('settings/user/gst_setup', [
            'profiles' => $profiles, 'profile' => $profile, 'service' => $service, 'notice' => $notice, 'error' => $loadError,
            'csrf' => $_SESSION[$csrfKey], 'company_gstin' => Session::getCompanyGstNo(),
            'connection_checks_available' => $connectionChecksAvailable, 'connection_check' => $this->gstSetupConnectionData($profile ?: []),
        ]);
    }

    private function gstSetupResponse($message, $status, $profile = null, $connectionCheck = null) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['message' => $message, 'profile' => $profile, 'connection_check' => $connectionCheck]);
    }

    private function gstSetupConnectionData(array $row) {
        if (empty($row['CONNECTION_CHECKED_AT']) || !isset($row['CONNECTION_CHECK_PASSED'])) {
            return ['passed' => null, 'datetime' => '', 'time_label' => ''];
        }
        $seconds = (int)floor($row['CONNECTION_CHECKED_AT'] / 1000);
        $date = (new DateTimeImmutable('@' . $seconds))->setTimezone(new DateTimeZone('Asia/Kolkata'));
        return ['passed' => (bool)$row['CONNECTION_CHECK_PASSED'], 'datetime' => $date->format(DATE_ATOM), 'time_label' => $date->format('d M Y H:i:s') . ' IST'];
    }

    private function gstSetupValue(array $input, $key) {
        return isset($input[$key]) && is_string($input[$key]) ? trim($input[$key]) : '';
    }

    private function gstSetupTest(array $profile, $action) {
        $sandbox = (int) $profile['IS_LIVE_ENVIRONMENT'] === 0;
        $eway = $profile['API_ID'] === 'EWAYBILL';
        $gstin = $profile['COMPANY_GSTIN'];
        if ($action === 'test_generate' && !$sandbox) {
            throw new InvalidArgumentException('Select a saved sandbox profile to generate a test document.');
        }
        $client = mygstcafe::forCurrentCompany($profile['API_ID'], $sandbox ? mygstcafe::SANDBOX_ENVIRONMENT : mygstcafe::PRODUCTION_ENVIRONMENT, $gstin);
        if ($action === 'test_connection') {
            $result = $client->getGstinDetails($gstin, $eway);
            if ($result['SUCCESS'] === 1) {
                return [true, 'MyGSTCafe confirmed the connection for this profile.'];
            }
            return [false, $result['ERROR'] ?: 'MyGSTCafe did not confirm the connection for this profile.'];
        }

        $raw = $this->gstSetupValue($_POST, 'payload');
        $payload = strlen($raw) <= 131072 ? json_decode($raw, true) : null;
        if (!is_array($payload) || ($eway && (empty($payload['docNo']) || empty($payload['docDate']) || empty($payload['itemList'])))
                || (!$eway && (empty($payload['DocDtls']['No']) || empty($payload['DocDtls']['Dt']) || empty($payload['ItemList']) || !isset($payload['SellerDtls']) || !is_array($payload['SellerDtls'])))) {
            throw new InvalidArgumentException('Enter a sandbox JSON document with a document number, date and line items.');
        }
        if ($eway) {
            $payload['fromGstin'] = $gstin;
            $result = $client->generateEwayBill($payload);
        } else {
            $supply = isset($payload['TranDtls']['SupTyp']) ? $payload['TranDtls']['SupTyp'] : '';
            $party = in_array($supply, ['RCMDOM', 'RCMIMP'], true) ? 'BuyerDtls' : 'SellerDtls';
            if (!isset($payload[$party]) || !is_array($payload[$party])) {
                throw new InvalidArgumentException('Enter the sandbox GST registration in the relevant party details.');
            }
            $payload[$party]['Gstin'] = $gstin;
            $result = $client->generateIrn($payload);
        }
        $field = $eway ? 'EwbNo' : 'Irn';
        if ($result['SUCCESS'] === 1 && !empty($result['DATA'][$field])) {
            return [true, 'Sandbox document generated. ' . ($eway ? 'E-Way Bill number ' : 'IRN ') . $result['DATA'][$field]];
        }
        return [false, $result['ERROR'] ?: 'The provider response did not confirm a document number. Check the sandbox before trying again.'];
    }

    public function signatures() {
        if (Session::is_login()) {
            $this->load("settings/user/signatures");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function pos() {
        if (Session::is_login()) {
            $this->load("settings/user/pos");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function printer() {
        if (Session::is_login()) {
            $this->load("settings/user/printer");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function tax() {
        if (Session::is_login()) {
            $this->load("main/settings/company/tax");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function email() {
        if (Session::is_login()) {
            $this->load("main/settings/company/email_setup");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function whatsapp_integrations() {
        if (Session::is_login()) {
            $this->load("settings/user/whatsapp_integrations");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function modules() {
        if (Session::is_login()) {
            $this->load("settings/user/modules");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function localization() {
        if (Session::is_login()) {
            $this->load("main/settings/company/localization");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function type_list() {
        if (Session::is_login()) {
            $this->load("settings/admin/master_list");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function security() {
        if (Session::is_login()) {
            $this->load("main/settings/company/security");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function modules_manage() {
        if (Session::is_login()) {
            $this->load("settings/admin/modules");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function plans() {
        if (Session::is_login()) {
            $this->load("settings/admin/plans");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function saas_dashboard() {
        if (Session::is_login()) {
            $this->load("settings/admin/saas_dashboard");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function company_subscriptions() {
        if (Session::is_login()) {
            $this->load("settings/admin/company_subscriptions");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function billing_gateway() {
        if (Session::is_login()) {
            $this->load("settings/admin/billing_gateway");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function system_email() {
        if (Session::is_login()) {
            $this->load("settings/admin/system_email");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function manage_industry() {
        if (Session::is_login()) {
            $this->load("settings/admin/industry");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function industry($uuid) {
        if (Session::is_login()) {
            $db = new DbCompanyLoader(Config::getDatabase());
            $ind = $db->select([" * "], "INDUSTRY_CONFIG")->where(["UUID" => $uuid])->fetchRow();

            // Prepare UUIDs for SQL
            $module_uuids = array_map(function($v) {
                return "'" . trim($v) . "'";
            }, explode(",", $ind["MODULE_LIST"]));
            $setting_uuids = array_map(function($v) {
                return "'" . trim($v) . "'";
            }, explode(",", $ind["SETTING_LIST"]));

            // Build queries
            $module_sql = "SELECT * FROM MODULES WHERE UUID IN (" . implode(",", $module_uuids) . ")";
            $setting_sql = "SELECT * FROM COMPANY_SETTINGS WHERE UUID IN (" . implode(",", $setting_uuids) . ")";

            // Run queries and print results
            $module_list = $db->setQuery($module_sql)->fetchAll();
            $setting_list = $db->setQuery($setting_sql)->fetchAll();

//            echo "<pre>MODULE_LIST: "; print_r($module_list); echo "</pre>";
//            echo "<pre>SETTING_LIST: "; print_r($setting_list); echo "</pre>";
            //  $this->load_data("industry/{$ind['PAGE']}", [
            $this->load_data("settings/admin/manage_industry_details", [
                "industry" => $ind,
                "module_list" => $module_list,
                "setting_list" => $setting_list
            ]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function setup_industry($code) {
        if (Session::is_login()) {
            $db = new DbCompanyLoader(Config::getDatabase());
            $ind = $db->select([" * "], "INDUSTRY_CONFIG")->where(["PAGE" => $code])->fetchRow();

            // Prepare UUIDs for SQL
            $module_uuids = array_map(function($v) {
                return "'" . trim($v) . "'";
            }, explode(",", $ind["MODULE_LIST"]));
            $setting_uuids = array_map(function($v) {
                return "'" . trim($v) . "'";
            }, explode(",", $ind["SETTING_LIST"]));

            // Build queries
            $module_sql = "SELECT * FROM MODULES WHERE UUID IN (" . implode(",", $module_uuids) . ")";
            $setting_sql = "SELECT * FROM COMPANY_SETTINGS WHERE UUID IN (" . implode(",", $setting_uuids) . ")";

            // Run queries and print results
            $module_list = $db->setQuery($module_sql)->fetchAll();
            $setting_list = $db->setQuery($setting_sql)->fetchAll();

//            echo "<pre>MODULE_LIST: "; print_r($module_list); echo "</pre>";
//            echo "<pre>SETTING_LIST: "; print_r($setting_list); echo "</pre>";

            $this->load_data("industry/{$ind['PAGE']}", [
                //    $this->load_data("settings/admin/manage_industry_details", [
                "industry" => $ind,
                "module_list" => $module_list,
                "setting_list" => $setting_list
            ]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function manage_window() {
        if (Session::is_login()) {
            $this->load("settings/admin/window");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function manage_invoice() {
        if (Session::is_login()) {
            $this->load("settings/admin/invoice");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function report_config() {
        if (Session::is_login()) {
            $this->load("settings/admin/report_config");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function manage_user_access() {
        if (Session::is_login()) {
            $this->load("settings/admin/user_access");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function voucher_setup() {
        if (Session::is_login()) {
            $db = new DbCompanyLoader(Config::getDatabase());
            $ledgers = $db->select([" * "], tableName::T_LEDGER_MASTER)->where(["IS_ACTIVE" => 1])->fetchAll();
            $this->load_data("settings/admin/voucher_setup", ["ledgers" => $ledgers]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function master($id) {
        if (Session::is_login()) {
            $db = new DbCompanyLoader(Config::getDatabase());
            $master = $db->select([" * "], "TYPE_LIST")->where(["UUID" => $id])->fetchRow();
            $this->load_data("settings/user/master_list", ["master" => $master]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function place_setup() {
        if (Session::is_login()) {
            $this->load("settings/admin/places");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function invoice_setting() {
        if (Session::is_login()) {
            $this->load("settings/admin/invoice_setting");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function system_setting() {
        if (Session::is_login()) {
            $this->load("settings/admin/system_setting");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function ai_log() {
        if (Session::is_login()) {
            $this->load("settings/admin/ai_log");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function sync_global_database() {
        if (Session::is_login()) {
            $this->load("settings/admin/sync_global_database");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function manage_industry_modules($uuid) {
        if (Session::is_login()) {
            $db = new DbCompanyLoader(Config::getDatabase());
            $industry = $db->select([" * "], tableName::INDUSTRY_CONFIG)->where(["UUID" => $uuid])->fetchRow();
            $modules = $db->select([" * "], tableName::MODULES)->where(["IS_ACTIVE" => 1])->fetchAll();

            $this->load_data("settings/admin/manage_industry_modules", ["industry" => $industry, "modules" => $modules]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function manage_industry_preference($uuid) {
        if (Session::is_login()) {
            $db = new DbCompanyLoader(Config::getDatabase());
            $industry = $db->select([" * "], tableName::INDUSTRY_CONFIG)->where(["UUID" => $uuid])->fetchRow();
            $settings = $db->select([" * "], tableName::COMPANY_SETTINGS)->where(["IS_ACTIVE" => 1])->fetchAll();

            $this->load_data("settings/admin/manage_industry_preference", ["industry" => $industry, "settings" => $settings]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

}
