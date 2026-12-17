<?php

class tally extends Controller {
    public function __construct() {
        parent::__construct();
    }

    public function integration_health() {
        if (Session::is_login()) {
             $this->load_data("accounts/tally/integration_health", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function integration_retry_center() {
        if (Session::is_login()) {
             $this->load_data("accounts/tally/integration_retry_center", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function razorpay_links() {
        if (Session::is_login()) {
             $this->load_data("accounts/razorpay/payment_links", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function google_sheets_logs() {
        if (Session::is_login()) {
             $this->load_data("accounts/google_sheets/sync_logs", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function google_sheets_health() {
        if (Session::is_login()) {
             $this->load_data("accounts/google_sheets/health", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function google_sheets_field_maps() {
        if (Session::is_login()) {
             $this->load_data("accounts/google_sheets/field_maps", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function google_sheets_import_history() {
        if (Session::is_login()) {
             $this->load_data("accounts/google_sheets/import_history", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function google_sheets_retry_center() {
        if (Session::is_login()) {
             $this->load_data("accounts/google_sheets/retry_center", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function google_sheets_schedule_settings() {
        if (Session::is_login()) {
             $this->load_data("accounts/google_sheets/schedule_settings", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function google_sheets_conflict_queue() {
        if (Session::is_login()) {
             $this->load_data("accounts/google_sheets/conflict_queue", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function google_sheets_readiness() {
        if (Session::is_login()) {
             $this->load_data("accounts/google_sheets/readiness", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function gmail_config() {
        if (Session::is_login()) {
             $this->load_data("accounts/gmail/config", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function gmail_health() {
        if (Session::is_login()) {
             $this->load_data("accounts/gmail/health", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function gmail_templates() {
        if (Session::is_login()) {
             $this->load_data("accounts/gmail/templates", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function gmail_delivery_analytics() {
        if (Session::is_login()) {
             $this->load_data("accounts/gmail/delivery_analytics", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function gmail_outbox() {
        if (Session::is_login()) {
             $this->load_data("accounts/gmail/outbox", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function gmail_messages() {
        if (Session::is_login()) {
             $this->load_data("accounts/gmail/messages", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function outlook_config() {
        if (Session::is_login()) {
             $this->load_data("accounts/outlook/config", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function outlook_health() {
        if (Session::is_login()) {
             $this->load_data("accounts/outlook/health", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function outlook_templates() {
        if (Session::is_login()) {
             $this->load_data("accounts/outlook/templates", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function outlook_delivery_analytics() {
        if (Session::is_login()) {
             $this->load_data("accounts/outlook/delivery_analytics", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function outlook_outbox() {
        if (Session::is_login()) {
             $this->load_data("accounts/outlook/outbox", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function outlook_messages() {
        if (Session::is_login()) {
             $this->load_data("accounts/outlook/messages", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function sms_config() {
        if (Session::is_login()) {
             $this->load_data("accounts/sms/config", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function sms_templates() {
        if (Session::is_login()) {
             $this->load_data("accounts/sms/templates", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function sms_outbox() {
        if (Session::is_login()) {
             $this->load_data("accounts/sms/outbox", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function whatsapp_cloud_health() {
        if (Session::is_login()) {
             $this->load_data("accounts/whatsapp_cloud/health", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function whatsapp_cloud_templates() {
        if (Session::is_login()) {
             $this->load_data("accounts/whatsapp_cloud/templates", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function whatsapp_cloud_outbox() {
        if (Session::is_login()) {
             $this->load_data("accounts/whatsapp_cloud/outbox", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function whatsapp_cloud_webhooks() {
        if (Session::is_login()) {
             $this->load_data("accounts/whatsapp_cloud/webhooks", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function whatsapp_cloud_inbox() {
        if (Session::is_login()) {
             $this->load_data("accounts/whatsapp_cloud/inbox", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function whatsapp_cloud_delivery_analytics() {
        if (Session::is_login()) {
             $this->load_data("accounts/whatsapp_cloud/delivery_analytics", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function bank_feed_config() {
        if (Session::is_login()) {
             $this->load_data("accounts/bank_feeds/config", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function bank_feed_dashboard() {
        if (Session::is_login()) {
             $this->load_data("accounts/bank_feeds/dashboard", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function bank_feed_imports() {
        if (Session::is_login()) {
             $this->load_data("accounts/bank_feeds/imports", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function bank_feed_transactions() {
        if (Session::is_login()) {
             $this->load_data("accounts/bank_feeds/transactions", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function bank_feed_reconciliation() {
        if (Session::is_login()) {
             $this->load_data("accounts/bank_feeds/reconciliation", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function bank_feed_rules() {
        if (Session::is_login()) {
             $this->load_data("accounts/bank_feeds/rules", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

    public function bank_feed_audit() {
        if (Session::is_login()) {
             $this->load_data("accounts/bank_feeds/audit", array());
        } else {
             header("Location: /user/signin");
             exit();
        }
    }

}
