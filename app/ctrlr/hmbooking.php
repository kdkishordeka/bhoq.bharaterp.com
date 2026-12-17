<?php

class hmbooking extends Controller {

    public function index() {
        if (Session::is_login()) {
            $this->load("hotel/entry/bookings");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }
    

    public function dashboard() {
        if (Session::is_login()) {
            $this->load("hotel/entry/booking_dashboard");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function room_booking() {
        if (Session::is_login()) {
            $this->load("hotel/entry/room_booking");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function room() {
        if (Session::is_login()) {
            $this->load("hotel/entry/room");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function monthly_dashboard() {
        if (Session::is_login()) {
            $this->load("hotel/entry/monthly_dashboard");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function housekeeping() {
        if (Session::is_login()) {
            $this->load("hotel/entry/housekeeping");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function night_audit() {
        if (Session::is_login()) {
            $this->load("hotel/entry/night_audit");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function invoice($bookingId = 0, $type = "") {
        if (Session::is_login()) {
            if (!Session::getCompanyId()) { 
                header("Location: /user/signin"); 
                exit(); 
            }
            if ($type === "" && isset($_GET["type"])) {
                $type = $_GET["type"];
            }
            if ($type !== "final") {
                $type = "preview";
            }
            $this->load_data("hotel/print/invoice", ["bookingId" => intval($bookingId), "type" => $type]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function police_report($date = "") {
        if (Session::is_login()) {
            if (!Session::getCompanyId()) { 
                header("Location: /user/signin"); 
                exit(); 
            }
            if(empty($date)) $date = date("Y-m-d");
            $this->load_data("hotel/print/police_report", ["date" => $date]);
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function customers() {
        if (Session::is_login()) {
            $this->load("hotel/entry/customers");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function revenue_analytics() {
        if (Session::is_login()) {
            $this->load("hotel/entry/revenue_analytics");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function reports() {
        if (Session::is_login()) {
            $this->load("hotel/entry/reports");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function invoice_register() {
        if (Session::is_login()) {
            $this->load("hotel/entry/invoice_register");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function source_report() {
        if (Session::is_login()) {
            $this->load("hotel/entry/source_report");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function collection_report() {
        if (Session::is_login()) {
            $this->load("hotel/entry/collection_report");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function cancellation_report() {
        if (Session::is_login()) {
            $this->load("hotel/entry/cancellation_report");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function occupancy_report() {
        if (Session::is_login()) {
            $this->load("hotel/entry/occupancy_report");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function pending_payment_report() {
        if (Session::is_login()) {
            $this->load("hotel/entry/pending_payment_report");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function room_revenue_report() {
        if (Session::is_login()) {
            $this->load("hotel/entry/room_revenue_report");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function guest_ledger_report() {
        if (Session::is_login()) {
            $this->load("hotel/entry/guest_ledger_report");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function housekeeping_report() {
        if (Session::is_login()) {
            $this->load("hotel/entry/housekeeping_report");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function service_billing() {
        if (Session::is_login()) {
            $this->load("hotel/entry/service_billing");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function guest_history() {
        if (Session::is_login()) {
            $this->load("hotel/entry/guest_history");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function front_desk() {
        if (Session::is_login()) {
            $this->load("hotel/entry/front_desk");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

    public function api_document() {
        if (Session::is_login()) {
            $this->load("hotel/entry/api_document");
        } else {
            header("Location: /user/signin");
            exit();
        }
    }

}
