<?php

final class GstDocumentWritePolicy {
    private const ENVIRONMENTS = ['sandbox', 'production'];

    public static function canonicalAllowed($company, $environment, $gstin, $kind) {
        $setting = self::setting($company, $environment, $kind);
        return $setting === null || ($setting[0] !== '' && ($setting[0] !== $gstin || $setting[1] === 'canonical'));
    }

    public static function legacyRestricted($company, $kind, $environment = null, $gstin = null) {
        foreach ($environment === null ? self::ENVIRONMENTS : [$environment] as $candidate) {
            $setting = self::setting($company, $candidate, $kind);
            if ($setting !== null && ($gstin === null || $setting[0] === '' || $setting[0] === $gstin)) {
                return true;
            }
        }
        return false;
    }

    public static function isCutover($company, $environment, $gstin, $kind) {
        return self::setting($company, $environment, $kind) === [$gstin, 'canonical'];
    }

    public static function isManaged($company, $environment, $gstin, $kind) {
        $setting = self::setting($company, $environment, $kind);
        return $setting !== null && $setting[0] === $gstin;
    }

    public static function legacyScope($company, $kind) {
        foreach (array_reverse(self::ENVIRONMENTS) as $environment) {
            $setting = self::setting($company, $environment, $kind);
            if ($setting !== null) {
                return ['environment' => $environment, 'gstin' => $setting[0], 'mode' => $setting[1]];
            }
        }
        return null;
    }

    public static function irnDocumentLookupEnabled($company, $environment, $gstin) {
        $key = 'DULON_GST_IRN_LOOKUP_' . (int)$company . '_' . strtoupper($environment);
        return $environment === 'sandbox' && $gstin !== '' && getenv($key) === $gstin;
    }

    private static function setting($company, $environment, $kind) {
        if (!in_array($environment, self::ENVIRONMENTS, true) || !in_array($kind, ['IRN', 'EWB'], true)) {
            throw new InvalidArgumentException('Invalid GST write policy scope.');
        }
        $value = getenv('DULON_GST_WRITER_' . (int)$company . '_' . strtoupper($environment) . '_' . $kind);
        if ($value === false || $value === '') {
            return null;
        }
        if (!preg_match('/^([0-9]{2}[A-Z0-9]{13}):(canonical|paused)$/D', $value, $parts)) {
            return ['', 'paused'];
        }
        return [$parts[1], $parts[2]];
    }
}
