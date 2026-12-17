<?php

class CronJobOrgApi {

    private $api_url = "https://api.cron-job.org/jobs";
    const COMPANY_KEY_TABLE = 'T_CRON_JOB_ORG_KEYS';
    private $api_key = "";

    public static function getCompanyKey(array $database, $companyUuid) {
        if (!$companyUuid || !(new TableMigrator($database))->tableExists(self::COMPANY_KEY_TABLE)) {
            return '';
        }
        $pdo = DbManager::pdo($database);
        $query = $pdo->prepare("SELECT API_KEY FROM " . self::COMPANY_KEY_TABLE . " WHERE COMPANY_UUID = ?");
        $query->execute([$companyUuid]);
        return (string) $query->fetchColumn();
    }

    public static function saveCompanyKey(array $database, $companyUuid, $key) {
        if (!$companyUuid || !is_string($key) || !preg_match('/^[A-Za-z0-9._+=\/-]{1,512}$/D', $key)) {
            throw new InvalidArgumentException('Invalid Cron-job.org API key.');
        }
        $pdo = DbManager::pdo($database);
        $table = self::COMPANY_KEY_TABLE;
        $pdo->exec("CREATE TABLE IF NOT EXISTS $table (
            COMPANY_UUID VARCHAR(64) NOT NULL PRIMARY KEY,
            API_KEY VARCHAR(512) NOT NULL
        ) ENGINE=InnoDB");
        $query = $pdo->prepare("INSERT INTO $table (COMPANY_UUID, API_KEY) VALUES (?, ?)
            ON DUPLICATE KEY UPDATE API_KEY = VALUES(API_KEY)");
        $query->execute([$companyUuid, $key]);
    }

    public function __construct($apiKey = "") {
        $this->api_key = trim($apiKey);
    }

    public function setApiKey($apiKey) {
        $this->api_key = trim($apiKey);
    }

    private function request($endpoint, $method = 'GET', $data = null) {
        if (empty($this->api_key)) {
            return [
                'SUCCESS' => 0,
                'MASSAGE' => 'MISSING_API_KEY',
                'ERROR' => 'cron-job.org API Key is missing or empty'
            ];
        }

        $url = $this->api_url . ($endpoint ? '/' . ltrim($endpoint, '/') : '');
        $ch = curl_init();

        $headers = [
            "Authorization: Bearer " . $this->api_key,
            "Content-Type: application/json",
            "Accept: application/json"
        ];

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

        if ($data !== null && in_array(strtoupper($method), ['PUT', 'POST', 'PATCH'])) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }

        $responseRaw = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if (curl_errno($ch)) {
            $errorMsg = curl_error($ch);
            curl_close($ch);
            return [
                'SUCCESS' => 0,
                'MASSAGE' => 'CURL_ERROR',
                'ERROR' => $errorMsg,
                'HTTP_CODE' => $httpCode
            ];
        }

        curl_close($ch);
        $response = json_decode($responseRaw, true);

        if ($httpCode >= 200 && $httpCode < 300) {
            return [
                'SUCCESS' => 1,
                'MASSAGE' => 'TXN_SUCCESS',
                'HTTP_CODE' => $httpCode,
                'DATA' => $response
            ];
        }

        return [
            'SUCCESS' => 0,
            'MASSAGE' => 'API_FAILED',
            'HTTP_CODE' => $httpCode,
            'ERROR' => isset($response['error']) ? $response['error'] : ($responseRaw ? $responseRaw : 'HTTP ' . $httpCode),
            'DATA' => $response
        ];
    }

    public function getJobs() {
        return $this->request('', 'GET');
    }

    public function getJobHistory($jobId) {
        return $this->request(intval($jobId) . '/history');
    }

    public function getJobDetails($jobId) {
        return $this->request(intval($jobId), 'GET');
    }

    public function createJob($title, $targetUrl, $schedule = null, array $headers = []) {
        if ($schedule === null) {
            $schedule = [
                'timezone' => 'Asia/Kolkata',
                'expiresAt' => 0,
                'hours' => [-1],
                'mdays' => [-1],
                'minutes' => [0],
                'months' => [-1],
                'wdays' => [-1]
            ];
        }

        $payload = [
            'job' => [
                'url' => $targetUrl,
                'enabled' => true,
                'title' => $title,
                'saveResponses' => true,
                'schedule' => $schedule,
                'extendedData' => [
                    'headers' => $headers + [
                        'User-Agent' => 'dulonERP-Cron/1.0'
                    ]
                ]
            ]
        ];

        return $this->request('', 'PUT', $payload);
    }

    public function updateJob($jobId, $data) {
        return $this->request(intval($jobId), 'PATCH', ['job' => $data]);
    }

    public function deleteJob($jobId) {
        return $this->request(intval($jobId), 'DELETE');
    }

    public function autoSetupCron($title, $webhookUrl, array $headers = []) {
        $listRes = $this->getJobs();
        $existingJobId = 0;

        if ($listRes['SUCCESS'] === 1 && isset($listRes['DATA']['jobs']) && is_array($listRes['DATA']['jobs'])) {
            foreach ($listRes['DATA']['jobs'] as $job) {
                if ((isset($job['title']) && strtolower(trim($job['title'])) === strtolower(trim($title))) ||
                        (isset($job['url']) && trim($job['url']) === trim($webhookUrl))) {
                    $existingJobId = intval($job['jobId']);
                    break;
                }
            }
        }

        if ($existingJobId > 0) {
            $updatePayload = [
                'url' => $webhookUrl,
                'enabled' => true,
                'title' => $title,
                'saveResponses' => true,
                'extendedData' => ['headers' => $headers + ['User-Agent' => 'dulonERP-Cron/1.0']]
            ];
            $updRes = $this->updateJob($existingJobId, $updatePayload);
            $updRes['JOB_ID'] = $existingJobId;
            $updRes['ACTION'] = 'UPDATED';
            return $updRes;
        } else {
            $createRes = $this->createJob($title, $webhookUrl, null, $headers);
            if ($createRes['SUCCESS'] === 1 && isset($createRes['DATA']['jobId'])) {
                $createRes['JOB_ID'] = $createRes['DATA']['jobId'];
            }
            $createRes['ACTION'] = 'CREATED';
            return $createRes;
        }
    }

}
