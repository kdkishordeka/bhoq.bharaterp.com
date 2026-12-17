<?php

class Dates {

    public static function get_today_duration() {
        $first = strtotime(date('Y-M-d 00:00:01'));
        $last = strtotime(date('Y-M-d 23:59:59'));
        return array($first, $last);
    }

    public static function get_yesterday_duration() {
        $today_first = strtotime(date('Y-M-d 00:00:01'));
        $first = $today_first - 86400;
        $last = $today_first - 2;

        return array($first, $last);
    }

    public static function get_last_7day_duration() {
        $today_first = strtotime(date('Y-M-d 00:00:01'));
        $first = time() - ( 86400 * 7 );
        $last = time();

        return array($first, $last);
    }

    public static function get_this_month_duration() {
        $curMonth = date('F');
        $curYear = date('Y');
        $timestamp = strtotime($curMonth . ' ' . $curYear);
        $first = strtotime(date('Y-m-01 00:00:00', $timestamp));
        $last = strtotime(date('Y-m-t 23:59:59', $timestamp));
        return array($first, $last);
    }

    public static function get_last_month_duration() {
        $curMonth = date('F');
        $curYear = date('Y');
        $timestamp = strtotime($curMonth . ' ' . $curYear);
        $this_month = strtotime(date('Y-m-01 00:00:01', $timestamp));
        $last = $this_month - 2;

        return array(0, $last);
    }

    public static function get_first_millis($str_date) {
        $fdate = $str_date . " 00:00:01";
        $start = strtotime(date($fdate));
        return $start;
    }

    public static function get_last_millis($str_date) {
        $tdate = $str_date . " 23:59:59";
        $end = strtotime(date($tdate));
        return $end;
    }

    public static function get_current_millis() {
        return round(microtime(true) * 1000);
    }

    public static function get_exp_millis($mm_yyyy) {
        $date = DateTime::createFromFormat('m-Y', $mm_yyyy);

        if (!$date) {
            return 0;
        }
        $date->modify('last day of this month');
        return $date->getTimestamp();
    }

    public static function getCurrentFiscalYearStart() {
        $currentYear = date('Y');
        $currentMonth = date('m');

        if ($currentMonth >= 4) {
            $fiscalStart = strtotime("$currentYear-04-01 00:00:00");
        } else {
            $fiscalStart = strtotime(($currentYear - 1) . "-04-01 00:00:00");
        }

        return $fiscalStart;
    }

    public static function getCurrentFiscalYearEnd() {
        $currentYear = date('Y');
        $currentMonth = date('m');
        if ($currentMonth >= 4) {
            $fiscalEnd = strtotime(($currentYear + 1) . "-03-31 23:59:59");
        } else {
            $fiscalEnd = strtotime("$currentYear-03-31 23:59:59");
        }
        return $fiscalEnd;
    }

    public static function getNext12MonthsWithCurrent() {
        $months = [];
        $currentMonth = (int) date('m');
        $currentYear = (int) date('Y');

        for ($i = 0; $i < 12; $i++) {
            $month = $currentMonth + $i;
            $year = $currentYear;

            if ($month > 12) {
                $month -= 12;
                $year++;
            }

            $formattedMonth = str_pad($month, 2, '0', STR_PAD_LEFT);

            $months[] = [
                'month' => $formattedMonth,
                'year' => $year,
                'name' => date('F', mktime(0, 0, 0, $month, 1, $year)),
                'full' => date('F Y', mktime(0, 0, 0, $month, 1, $year))
            ];
        }

        return $months;
    }

    public static $one_hr_millis = 3600000;
    public static $one_min_millis = 60000;
    public static $one_day_millis = 86400000;
    public static $seven_day_millis = 604800000;
    public static $thirty_day_millis = 2592000000;
    public static $thirty_day_seconds = 2592000;
    private static $this_month = [];

}
