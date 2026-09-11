<?php
/**
 * StockSync API - Users
 *
 * Admin only. Password hashes are never sent to the browser.
 * An admin cannot delete or demote their own account, which stops
 * the system being locked out by accident.
 */

require_once '_init.php';

$input  = request_input();
$action = $input['action'] ?? 'list';

switch ($action) {

    // ---- List users ----------------------------------------
    case 'list':
        api_require_admin();

        $search = trim($input['search'] ?? '');

        $sql    = "SELECT id, name, email, role, status, company_name, phone, profile_pic, created_at FROM users WHERE 1";
        $params = [];
        $types  = "";

        if ($search !== '') {
            $sql .= " AND (name LIKE ? OR email LIKE ? OR role LIKE ?)";
            $like = '%' . $search . '%';
            $params = [$like, $like, $like];
            $types  = "sss";
        }

        $sql .= " ORDER BY id ASC";

        $stmt = $conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        $users = [];
        while ($row = $result->fetch_assoc()) {
            $users[] = $row;
        }
        $stmt->close();

        json_ok($users);
        break;

    // ---- Create --------------------------------------------
    case 'create':
        require_method('POST');
        api_require_admin();

        $name     = trim($input['name'] ?? '');
        $email    = trim($input['email'] ?? '');
        $role     = trim($input['role'] ?? 'staff');
        $password = $input['password'] ?? '';

        if ($name === '') {
            json_error('Full name is required.');
        }
        $emailProblem = check_email_allowed($email);
        if ($emailProblem !== '') {
            json_error($emailProblem);
        }
        if (!in_array($role, ['admin', 'manager', 'staff'], true)) {
            json_error('Role must be admin, manager or staff.');
        }
        if (strlen($password) < 8) {
            json_error('Password must be at least 8 characters long.');
        }

        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($exists) {
            json_error('That email is already registered.');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $email, $hash, $role);
        $stmt->execute();
