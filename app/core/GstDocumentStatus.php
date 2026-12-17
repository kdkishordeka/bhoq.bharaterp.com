<?php

require_once __DIR__ . '/GstDocumentInput.php';

final class GstDocumentStatus {
    public static function registerFields(array $row) {
        $time = $row['KIND'] === 'EWB' ? self::portalTime($row['VALID_UNTIL'] ?? null, true) : null;
        return [(int)self::isPartASlip($row), $time ? $time->getTimestamp() : null];
    }

    public static function isPartASlip(array $row) {
        if ($row['KIND'] !== 'EWB') {
            return false;
        }
        if ($row['STATUS'] === 'PART_A') {
            return true;
        }
        if (!array_key_exists('PAYLOAD', $row)) {
            return !empty($row['IS_PART_A']);
        }
        // Older versions recorded confirmed slips as REGISTERED with a saved Part A request.
        return $row['STATUS'] === 'REGISTERED' && !self::portalTime($row['VALID_UNTIL'] ?? null) && self::storedPartARequest($row);
    }

    public static function storedPartARequest(array $row) {
        $payload = json_decode(GstDocumentInput::text($row, 'PAYLOAD'), true);
        return is_array($payload) && (!empty($row['LINKED_IRN_ID']) || GstDocumentInput::text($row, 'PROVIDER') === 'mygstcafe') && self::partARequest($payload);
    }

    public static function partARequest(array $payload) {
        foreach (['TransMode', 'transMode', 'VehNo', 'vehicleNo', 'TransDocNo', 'transDocNo'] as $field) {
            if (GstDocumentInput::text($payload, $field) !== '') {
                return false;
            }
        }
        return true;
    }

    public static function portalTime($value, $requireClock = false) {
        if (!is_string($value) || $value === '' || strpos($value, "\0") !== false) {
            return null;
        }
        $value = trim($value);
        // Some portal responses add a redundant meridiem to a 24-hour clock.
        $value = preg_replace('/^([0-9]{2}\/[0-9]{2}\/[0-9]{4} (?:1[3-9]|2[0-3]):[0-9]{2}:[0-9]{2}) PM$/D', '$1', $value);
        $formats = ['Y-m-d H:i:s', 'd/m/Y h:i:s A', 'd/m/Y H:i:s'];
        $timezone = new DateTimeZone('Asia/Kolkata');
        foreach ($requireClock ? $formats : array_merge($formats, ['Y-m-d', 'd/m/Y']) as $format) {
            $date = DateTimeImmutable::createFromFormat('!' . $format, $value, $timezone);
            if ($date && $date->format($format) === $value) {
                return $date;
            }
        }
        return null;
    }
}
