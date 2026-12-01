<?php
/**
 * Display-only helpers for views. They never change stored data.
 */

if (!function_exists('receipt_no')) {
    /**
     * The receipt number as shown to people: orders.id, zero-padded to 6 digits, e.g. #022090.
     * Same format as the printed receipt ("RECEIPT #022090").
     */
    function receipt_no($orderId)
    {
        return '#' . str_pad((string) (int) $orderId, 6, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('e')) {
    /** HTML-escape for output. */
    function e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
