<?php

/**
 * Canonical RMS statuses and allowed transitions.
 * Stored values remain compatible with the current RMS tables.
 */
class RmsStatusCatalog {

    public static function statuses($domain) {
        $domain = strtoupper(trim(strval($domain)));
        $map = array(
            "TABLE" => array("AVAILABLE", "RESERVED", "OCCUPIED", "BILL_PRESENTED", "CLEANING", "MAINTENANCE", "OUT_OF_ORDER", "BLOCKED"),
            "KITCHEN" => array("SENT_TO_KITCHEN", "PREPARING", "READY", "SERVED", "CANCELLED"),
            "FULFILLMENT" => array("ACCEPTED", "PREPARING", "READY", "DISPATCHED", "DELIVERED", "CANCELLED"),
            "PAYMENT" => array("UNPAID", "PARTIAL", "PAID", "VOID"),
            "SALE" => array("UNPAID", "PARTIAL", "BILLED", "PAID", "PARTIALLY_REFUNDED", "VOID", "REFUNDED"),
            "ORDER" => array("UNBILLED", "BILLED", "CANCELLED", "VOID"),
            "PUBLIC_ORDER" => array("PENDING", "APPROVED", "REJECTED", "CANCELLED", "EXPIRED")
        );
        return isset($map[$domain]) ? $map[$domain] : array();
    }

    public static function normalize($domain, $status, $fallback = "") {
        $status = strtoupper(trim(strval($status)));
        return in_array($status, self::statuses($domain), true) ? $status : strtoupper(trim(strval($fallback)));
    }

    public static function canTransition($domain, $from, $to) {
        $domain = strtoupper(trim(strval($domain)));
        $from = strtoupper(trim(strval($from)));
        $to = strtoupper(trim(strval($to)));
        if ($from === $to) {
            return true;
        }

        $transitions = array(
            "TABLE" => array(
                "AVAILABLE" => array("RESERVED", "OCCUPIED", "MAINTENANCE", "OUT_OF_ORDER", "BLOCKED"),
                "RESERVED" => array("AVAILABLE", "OCCUPIED", "CLEANING"),
                "OCCUPIED" => array("BILL_PRESENTED", "AVAILABLE", "CLEANING"),
                "BILL_PRESENTED" => array("CLEANING", "AVAILABLE", "OCCUPIED"),
                "CLEANING" => array("AVAILABLE", "OCCUPIED"),
                "MAINTENANCE" => array("AVAILABLE", "OUT_OF_ORDER"),
                "OUT_OF_ORDER" => array("AVAILABLE", "MAINTENANCE"),
                "BLOCKED" => array("AVAILABLE")
            ),
            "KITCHEN" => array(
                "SENT_TO_KITCHEN" => array("PREPARING", "READY", "CANCELLED"),
                "PREPARING" => array("READY", "CANCELLED"),
                "READY" => array("SERVED", "PREPARING", "CANCELLED"),
                "SERVED" => array(),
                "CANCELLED" => array()
            ),
            "FULFILLMENT" => array(
                "ACCEPTED" => array("PREPARING", "READY", "CANCELLED"),
                "PREPARING" => array("READY", "CANCELLED"),
                "READY" => array("DISPATCHED", "CANCELLED"),
                "DISPATCHED" => array("DELIVERED", "CANCELLED"),
                "DELIVERED" => array(),
                "CANCELLED" => array()
            ),
            "PAYMENT" => array(
                "UNPAID" => array("PARTIAL", "PAID", "VOID"),
                "PARTIAL" => array("PAID", "VOID"),
                "PAID" => array("VOID"),
                "VOID" => array()
            ),
            "SALE" => array(
                "UNPAID" => array("PARTIAL", "PAID", "VOID"),
                "PARTIAL" => array("BILLED", "PAID", "VOID"),
                "BILLED" => array("VOID", "PARTIALLY_REFUNDED", "REFUNDED"),
                "PAID" => array("VOID", "PARTIALLY_REFUNDED", "REFUNDED"),
                "PARTIALLY_REFUNDED" => array("PARTIALLY_REFUNDED", "REFUNDED"),
                "VOID" => array(),
                "REFUNDED" => array()
            ),
            "ORDER" => array(
                "UNBILLED" => array("BILLED", "CANCELLED", "VOID"),
                "BILLED" => array("VOID"),
                "CANCELLED" => array(),
                "VOID" => array()
            ),
            "PUBLIC_ORDER" => array(
                "PENDING" => array("APPROVED", "REJECTED", "CANCELLED", "EXPIRED"),
                "APPROVED" => array("CANCELLED"),
                "REJECTED" => array(),
                "CANCELLED" => array(),
                "EXPIRED" => array()
            )
        );

        return isset($transitions[$domain][$from]) && in_array($to, $transitions[$domain][$from], true);
    }
}

