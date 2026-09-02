<?php
/**
 * StockSync API - Settings
 *
 * Company / system settings are global (user_id NULL) and only an
 * admin may change them. Profile and notification preferences are
 * saved per user.
 *
 * Actions: get, save_company, save_system, save_notifications,
 *          save_profile, change_password
 */

require_once '_init.php';

$input  = request_input();
$action = $input['action'] ?? 'get';

switch ($action) {

    // ---- Read every setting this user needs ----------------
    case 'get':
        api_require_login();

        $me = current_user();

        json_ok([
            'profile' => [
                'name'         => $me['name'],
                'email'        => $me['email'],
                'phone'        => get_setting('phone', '', $me['id']),
                'role'         => $me['role'],
                'avatar'       => $me['profile_pic'] ?? '',
                'company_name' => get_setting('company_name', '', $me['id'])
            ],
            'company' => [
                'name'    => get_setting('company_name', 'StockSync'),
                'email'   => get_setting('company_email', ''),
                'phone'   => get_setting('company_phone', ''),
                'address' => get_setting('company_address', '')
            ],
            'system' => [
                'currency' => get_setting('currency', 'Rs'),
                'language' => get_setting('language', 'English'),
                'timezone' => get_setting('timezone', 'Asia/Kathmandu')
            ],
            'notifications' => [
                'email'     => get_setting('notif_email', '1', $me['id']) === '1',
                'lowStock'  => get_setting('notif_low_stock', '1', $me['id']) === '1',
                'orders'    => get_setting('notif_orders', '1', $me['id']) === '1',
                'reports'   => get_setting('notif_reports', '1', $me['id']) === '1',
                'suppliers' => get_setting('notif_suppliers', '0', $me['id']) === '1'
            ]
        ]);
        break;

    // ---- Company details (admin only) ----------------------
    case 'save_company':
        require_method('POST');
        api_require_admin();

        set_setting('company_name',    trim($input['name'] ?? ''));
        set_setting('company_email',   trim($input['email'] ?? ''));
        set_setting('company_phone',   trim($input['phone'] ?? ''));
        set_setting('company_address', trim($input['address'] ?? ''));

        log_activity('Settings updated', 'Company details');

        json_ok(null, 'Company settings saved');
        break;

    // ---- System preferences (admin only) -------------------
    case 'save_system':
        require_method('POST');
        api_require_admin();

        set_setting('currency', trim($input['currency'] ?? 'Rs'));
        set_setting('language', trim($input['language'] ?? 'English'));
        set_setting('timezone', trim($input['timezone'] ?? 'Asia/Kathmandu'));

        log_activity('Settings updated', 'System preferences');

        json_ok(null, 'System settings saved');
        break;

    // ---- Notification preferences (per user) ---------------
    case 'save_notifications':
        require_method('POST');
        api_require_login();

        $userId = $_SESSION['user_id'];
