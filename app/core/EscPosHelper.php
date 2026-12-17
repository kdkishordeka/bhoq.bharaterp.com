<?php

/**
 * BharatERP / DulonERP — Backend ESC/POS Binary Helper
 * Generates raw ESC/POS binary streams in PHP for Network TCP sockets,
 * KOT kitchen order tickets, and background print relays.
 */
class EscPosHelper {

    private $paperWidth;
    private $maxCols;
    private $buffer = "";

    /**
     * @param int $paperWidth 58 or 80 mm
     */
    public function __construct($paperWidth = 80) {
        $this->paperWidth = intval($paperWidth) === 58 ? 58 : 80;
        $this->maxCols = $this->paperWidth === 58 ? 32 : 48;
        $this->init();
    }

    /**
     * Initialize printer (ESC @)
     */
    public function init() {
        $this->buffer .= "\x1B\x40";
        return $this;
    }

    /**
     * Text alignment (ESC a n)
     * @param string $align 'left', 'center', 'right'
     */
    public function align($align = 'left') {
        $map = ['left' => 0, 'center' => 1, 'right' => 2];
        $val = isset($map[strtolower($align)]) ? $map[strtolower($align)] : 0;
        $this->buffer .= "\x1B\x61" . chr($val);
        return $this;
    }

    /**
     * Bold text (ESC E n)
     */
    public function bold($enable = true) {
        $this->buffer .= "\x1B\x45" . ($enable ? "\x01" : "\x00");
        return $this;
    }

    /**
     * Set font size multiplier (GS ! n)
     * @param int $w 1 to 8
     * @param int $h 1 to 8
     */
    public function size($w = 1, $h = 1) {
        $w = min(max(1, intval($w)), 8) - 1;
        $h = min(max(1, intval($h)), 8) - 1;
        $byte = ($w << 4) | $h;
        $this->buffer .= "\x1D\x21" . chr($byte);
        return $this;
    }

    /**
     * Feed paper lines (ESC d n)
     */
    public function feed($lines = 1) {
        $n = min(max(1, intval($lines)), 255);
        $this->buffer .= "\x1B\x64" . chr($n);
        return $this;
    }

    /**
     * Add text
     */
    public function text($str = '') {
        $this->buffer .= (string) $str;
        return $this;
    }

    /**
     * Add line with linefeed (LF)
     */
    public function line($str = '') {
        $this->buffer .= (string) $str . "\x0A";
        return $this;
    }

    /**
     * Dividing line separator
     */
    public function separator($char = '-') {
        $this->line(str_repeat($char, $this->maxCols));
        return $this;
    }

    /**
     * Double divider separator
     */
    public function doubleSeparator() {
        return $this->separator('=');
    }

    /**
     * 2-column row aligned left and right
     */
    public function row2($left = '', $right = '') {
        $left = trim((string) $left);
        $right = trim((string) $right);
        $spaceNeeded = $this->maxCols - (strlen($left) + strlen($right));
        if ($spaceNeeded > 0) {
            $this->line($left . str_repeat(' ', $spaceNeeded) . $right);
        } else {
            $this->line($left);
            $indent = max(0, $this->maxCols - strlen($right));
            $this->line(str_repeat(' ', $indent) . $right);
        }
        return $this;
    }

    /**
     * Formats standard item row
     */
    public function itemRow($itemName, $qty, $rate, $total, $unit = '') {
        $itemName = trim((string) $itemName);
        $qtyStr = trim((string) $qty);
        $rateStr = is_numeric($rate) ? number_format($rate, 2) : (string) $rate;
        $totalStr = is_numeric($total) ? number_format($total, 2) : (string) $total;

        $this->line($itemName);
        $detailLeft = '  ' . $qtyStr . ($unit ? ' ' . $unit : '') . ' x ' . $rateStr;
        $this->row2($detailLeft, $totalStr);
        return $this;
    }

    /**
     * Native ESC/POS QR Code (Model 2)
     */
    public function qrCode($data = '', $size = null) {
        if (empty($data)) return $this;
        if (!$size) {
            $size = $this->paperWidth === 58 ? 4 : 6;
        }

        $len = strlen($data) + 3;
        $pL = $len % 256;
        $pH = intval(floor($len / 256));

        // Model 2
        $this->buffer .= "\x1D\x28\x6B\x04\x00\x31\x41\x32\x00";
        // Module Size
        $this->buffer .= "\x1D\x28\x6B\x03\x00\x31\x43" . chr($size);
        // Error Correction M
        $this->buffer .= "\x1D\x28\x6B\x03\x00\x31\x45\x31";
        // Store Data
        $this->buffer .= "\x1D\x28\x6B" . chr($pL) . chr($pH) . "\x31\x50\x30" . $data;
        // Print QR
        $this->buffer .= "\x1D\x28\x6B\x03\x00\x31\x51\x30";
        return $this;
    }

    /**
     * Dynamic UPI Payment QR Code
     */
    public function upiQrCode($vpa, $payeeName, $amount, $invoiceNo = '') {
        if (empty($vpa)) return $this;
        $amtStr = is_numeric($amount) ? number_format($amount, 2, '.', '') : (string) $amount;
        $encodedName = rawurlencode($payeeName ?: 'Merchant');
        $encodedRef = rawurlencode($invoiceNo ?: 'BILL');
        $upiUrl = "upi://pay?pa={$vpa}&pn={$encodedName}&am={$amtStr}&tr={$encodedRef}&cu=INR";

        $this->align('center');
        $this->bold(true)->line('SCAN & PAY VIA UPI')->bold(false);
        $this->qrCode($upiUrl);
        $this->line('UPI ID: ' . $vpa);
        $this->align('left');
        return $this;
    }

    /**
     * Cash Drawer Kick (ESC p m t1 t2)
     */
    public function cashDrawer($pin = 0) {
        $this->buffer .= "\x1B\x70" . chr($pin) . "\x19\xFA";
        return $this;
    }

    /**
     * Paper Cut (GS V)
     */
    public function cut($partial = false) {
        $this->feed(3);
        $this->buffer .= "\x1D\x56" . ($partial ? "\x01" : "\x00");
        return $this;
    }

    /**
     * Get binary ESC/POS string
     */
    public function getBinary() {
        return $this->buffer;
    }

    /**
     * Get Base64 encoded ESC/POS string
     */
    public function getBase64() {
        return base64_encode($this->buffer);
    }
}

