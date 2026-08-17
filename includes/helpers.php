<?php
/**
 * StockSync - Shared Helper Functions
 *
 * Small utilities used by both the pages and the API endpoints.
 */

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/mailer.php';

/**
 * Short escape helper for printing values into HTML.
 * Same job as htmlspecialchars(), just quicker to type.
 */
function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * The email providers people are allowed to register with.
 *
 * Without this list anything that merely *looks* like an email got in -
 * test@123.com, 123@123.com and so on. Only well known mailbox
 * providers are accepted now.
 */
function allowed_email_domains() {
    return [
        // Google
        'gmail.com', 'googlemail.com',
        // Microsoft
        'outlook.com', 'outlook.co.uk', 'hotmail.com', 'hotmail.co.uk',
        'live.com', 'live.co.uk', 'msn.com',
        // Yahoo
        'yahoo.com', 'yahoo.co.uk', 'yahoo.co.in', 'ymail.com', 'rocketmail.com',
        // Apple
        'icloud.com', 'me.com', 'mac.com',
        // Proton
        'proton.me', 'protonmail.com',
        // Other well known providers
        'aol.com', 'zoho.com', 'gmx.com', 'gmx.net', 'mail.com',
        'yandex.com', 'yandex.ru', 'tutanota.com', 'fastmail.com',
    ];
}

/**
 * Checks an address is both a valid email AND from an accepted provider.
 *
 * Returns an empty string when the address is fine, or the message to
 * show the person when it is not.
 */
function check_email_allowed($email) {
    $email = trim($email);

    if ($email === '') {
        return 'Please enter an email address.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'Please enter a valid email address.';
    }

    // Everything after the @, lower-cased so Gmail.com matches gmail.com.
    $parts  = explode('@', $email);
    $domain = strtolower(end($parts));

    if (!in_array($domain, allowed_email_domains(), true)) {
        return 'Please use an email from a recognised provider such as Gmail, Outlook, Yahoo or iCloud.';
    }

    return '';
}

/**
 * Builds the next display code for a table, e.g. P007 / SUP006 / ORD006.
 * Reads the highest existing number and adds one.
 */
function next_code($table, $prefix, $column = 'code') {
    global $conn;

    // Table and column names cannot be bound, so they are whitelisted
    // by the callers inside this project - never taken from user input.
    $sql = "SELECT `$column` FROM `$table` ORDER BY id DESC";
    $res = $conn->query($sql);

    $max = 0;
    while ($row = $res->fetch_assoc()) {
        $num = (int) preg_replace('/\D/', '', $row[$column]);
        if ($num > $max) {
            $max = $num;
        }
