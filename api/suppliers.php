<?php
/**
 * StockSync API - Suppliers
 *
 * Actions: list, get, create, update, delete
 * Suppliers carry an address, which the supplier page uses for the
 * location/map lookup.
 */

require_once '_init.php';

$input  = request_input();
$action = $input['action'] ?? 'list';

switch ($action) {

    // ---- List suppliers ------------------------------------
    case 'list':
        api_require_login();

        $search = trim($input['search'] ?? '');

        $sql    = "SELECT * FROM suppliers WHERE 1";
        $params = [];
        $types  = "";

        if ($search !== '') {
            $sql .= " AND (name LIKE ? OR contact_person LIKE ? OR email LIKE ? OR phone LIKE ? OR code LIKE ?)";
            $like = '%' . $search . '%';
            $params = [$like, $like, $like, $like, $like];
            $types  = "sssss";
        }

        $sql .= " ORDER BY id ASC";

        $stmt = $conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        $suppliers = [];
        while ($row = $result->fetch_assoc()) {
            $suppliers[] = $row;
        }
        $stmt->close();

        json_ok($suppliers);
        break;

    // ---- Single supplier -----------------------------------
    case 'get':
        api_require_login();

        $id = (int)($input['id'] ?? 0);

        $stmt = $conn->prepare("SELECT * FROM suppliers WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $supplier = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$supplier) {
            json_error('Supplier not found.', 404);
        }

        json_ok($supplier);
        break;

    // ---- Create --------------------------------------------
    case 'create':
        require_method('POST');
        api_require_manager();

        $name    = trim($input['name'] ?? '');
        $contact = trim($input['contact_person'] ?? '');
        $email   = trim($input['email'] ?? '');
        $phone   = trim($input['phone'] ?? '');
        $address = trim($input['address'] ?? '');
        $status  = trim($input['status'] ?? 'active');

        if ($name === '') {
            json_error('Supplier name is required.');
        }
        if ($contact === '') {
            json_error('Contact person is required.');
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            json_error('Enter a valid email.');
