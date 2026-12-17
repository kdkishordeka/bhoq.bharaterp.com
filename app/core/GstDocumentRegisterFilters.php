<?php

final class GstDocumentRegisterFilters {
    public static function fromQuery(array $query) {
        $filters = [];
        foreach (['kind', 'status', 'date_from', 'date_to', 'identifier'] as $field) {
            if (!isset($query[$field])) {
                continue;
            }
            if (!is_string($query[$field])) {
                throw new InvalidArgumentException('Send one value per register filter.');
            }
            $value = trim($query[$field]);
            if ($value !== '') {
                $filters[$field] = $value;
            }
        }
        if (isset($filters['kind'])) {
            $filters['kind'] = strtoupper($filters['kind']);
            if (!in_array($filters['kind'], ['IRN', 'EWB'], true)) {
                throw new InvalidArgumentException('Choose E-Invoice or E-Way Bill.');
            }
        }
        if (isset($filters['status'])) {
            $filters['status'] = strtolower($filters['status']);
            if (!in_array($filters['status'], ['review', 'rejected', 'part_a', 'expiring'], true)) {
                throw new InvalidArgumentException('Choose a status from the register filters.');
            }
        }
        foreach (['date_from', 'date_to'] as $field) {
            if (isset($filters[$field]) && (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $filters[$field], $date) ||
                (int)$date[1] < 1000 || !checkdate((int)$date[2], (int)$date[3], (int)$date[1]))) {
                throw new InvalidArgumentException('Use a valid document date in YYYY-MM-DD format.');
            }
        }
        if (isset($filters['date_from'], $filters['date_to']) && $filters['date_from'] > $filters['date_to']) {
            throw new InvalidArgumentException('The start date must be on or before the end date.');
        }
        if (isset($filters['identifier']) && !self::isDocumentNumber($filters['identifier']) && !self::isReference($filters['identifier'])) {
            throw new InvalidArgumentException('Enter a complete document number, IRN, or E-Way Bill number.');
        }
        return $filters;
    }

    public static function isDocumentNumber($identifier) {
        return (bool)preg_match('~^[A-Z1-9][A-Z0-9/-]{0,15}$~Di', $identifier);
    }

    public static function isReference($identifier) {
        return (bool)preg_match('/^(?:[a-fA-F0-9]{64}|[1-9][0-9]{11}(?:[0-9]{2})?)$/D', $identifier);
    }
}
