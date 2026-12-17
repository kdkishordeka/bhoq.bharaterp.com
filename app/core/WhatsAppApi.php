<?php

require_once __DIR__ . '/Config.php';

class WhatsAppApi {

    private $base_url = "https://owbot.in/api/send/template";
    private $payload = [];
    private $country_code = "91"; // Default India
    private $database = null;

    // Constructor to override country code if needed

    public function __construct($country_code = "91", $database = null) {
        // Remove any '+' sign if passed
        $this->country_code = ltrim($country_code, '+');
        if ($database !== null) {
            $this->database = $database;
        } elseif (class_exists("Session") && method_exists("Session", "is_login") && Session::is_login()) {
            $this->database = Config::getDatabase();
        }
    }

    public function send_marketing_template($phone, $template, $image) {
        $this->payload = [
            'phone' => "+" . $this->country_code . $phone,
            'template' => [
                'name' => $template,
                'language' => ['code' => 'en'],
                'components' => [
                        [
                        'type' => 'header',
                        'parameters' => [
                                ['type' => 'image', 'image' => ['link' => $image]]
                        ]
                    ],
                        ['type' => 'body', 'parameters' => []],
                        [
                        'type' => 'button',
                        'sub_type' => 'quick_reply',
                        'index' => '0',
                        'parameters' => [
                                ['type' => 'payload', 'payload' => 'yes_i_want_it']
                        ]
                    ]
                ]
            ]
        ];
        return $this;
    }

    public function send_otp($phone, $otp) {
        $this->payload = [
            "phone" => "+" . $this->country_code . $phone,
            "template" => [
                "name" => "wine_shop_online_software_otp",
                "language" => ["code" => "en"],
                "components" => [
                        [
                        "type" => "body",
                        "parameters" => [
                                ["type" => "text", "text" => $otp]
                        ]
                    ],
                        [
                        "type" => "button",
                        "sub_type" => "url",
                        "index" => "0",
                        "parameters" => [
                                ["type" => "text", "text" => $otp]
                        ]
                    ]
                ]
            ]
        ];
        return $this;
    }

    public function send_reminder_bharaterp_login($phone, $name, $company, $email, $registered_phone) {
        $this->payload = [
            "phone" => "+" . $this->country_code . $phone,
            "template" => [
                "name" => "reminder_bharaterp_login",
                "language" => ["code" => "en"],
                "components" => [
                        [
                        "type" => "body",
                        "parameters" => [
                                ["type" => "text", "text" => $name], // {{1}} e.g., John Doe
                                ["type" => "text", "text" => $company], // {{2}} e.g., ACME Corp
                                ["type" => "text", "text" => $email], // {{3}} e.g., john@example.com
                                ["type" => "text", "text" => $registered_phone] // {{4}} e.g., 9876543210
                        ]
                    ]
                ]
            ]
        ];
        return $this;
    }

    public function execute() {
        // Company-scoped legacy sends must obey the WhatsApp module switch.
        // Authentication flows do not have a company database yet, so they
        // remain available until a company database is available.
        if ($this->database !== null && !OpenMarketing::isModuleEnabled($this->database)) {
            return [
                'statusCode' => 403,
                'success' => false,
                'message' => OpenMarketing::MODULE_DISABLED
            ];
        }

        $apiKey = Config::env('WHATSAPP_API_KEY');
        if ($apiKey === '') {
            return [
                'statusCode' => 503,
                'success' => false,
                'message' => 'WHATSAPP_API_NOT_CONFIGURED'
            ];
        }

        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $this->base_url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer " . $apiKey,
            "Content-Type: application/json"
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($this->payload));

        $response = curl_exec($ch);

        if (curl_errno($ch)) {
            $error = curl_error($ch);
            curl_close($ch);
            return ['error' => $error];
        }

        curl_close($ch);
        return json_decode($response, true);
    }

}
