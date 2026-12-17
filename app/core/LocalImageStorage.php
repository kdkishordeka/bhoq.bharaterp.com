<?php

class LocalImageStorage {

    public static function save($directory, $name, $extension, $image) {
        if (!preg_match('~^[a-z0-9_-]+(?:/[a-z0-9_-]+)*$~iD', $directory)
                || !preg_match('/^[a-z0-9_-]+$/iD', $name)
                || !in_array($extension, ['jpg', 'png', 'gif', 'webp', 'bmp'], true)
                || $image === '') {
            return '';
        }

        $urlDirectory = '/uploads/' . $directory;
        $path = dirname(__DIR__, 2) . $urlDirectory;
        if (!is_dir($path) && !@mkdir($path, 0755, true) && !is_dir($path)) {
            return '';
        }

        // A new name prevents stale browser and printer caches after replacement.
        $filename = $name . '_' . bin2hex(random_bytes(12)) . '.' . $extension;
        $file = $path . '/' . $filename;
        if (@file_put_contents($file, $image, LOCK_EX) !== strlen($image)) {
            if (is_file($file)) {
                @unlink($file);
            }
            return '';
        }

        return $urlDirectory . '/' . $filename;
    }
}
