<?php
/**
 * StockSync API - Categories
 *
 * Actions: list, create, update, delete
 * The product count for each category is worked out live from the
 * products table, so it is always accurate.
 */

require_once '_init.php';

$input  = request_input();
$action = $input['action'] ?? 'list';

switch ($action) {

    // ---- List categories -----------------------------------
    case 'list':
        api_require_login();

        $search = trim($input['search'] ?? '');

        $sql = "SELECT c.*,
                       (SELECT COUNT(*) FROM products p WHERE p.category = c.name) AS products
                FROM categories c
                WHERE 1";

        $params = [];
        $types  = "";

        if ($search !== '') {
            $sql .= " AND (c.name LIKE ? OR c.description LIKE ? OR c.code LIKE ?)";
            $like = '%' . $search . '%';
            $params = [$like, $like, $like];
            $types  = "sss";
        }

        $sql .= " ORDER BY c.id ASC";

        $stmt = $conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        $categories = [];
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row;
        }
        $stmt->close();

        json_ok($categories);
        break;

    // ---- Create --------------------------------------------
    case 'create':
        require_method('POST');
        api_require_manager();

        $name        = trim($input['name'] ?? '');
        $description = trim($input['description'] ?? '');
        $status      = trim($input['status'] ?? 'Active');

        if ($name === '') {
            json_error('Category name is required.');
        }

        // Category names must stay unique.
        $stmt = $conn->prepare("SELECT id FROM categories WHERE name = ?");
        $stmt->bind_param("s", $name);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($exists) {
            json_error('A category with that name already exists.');
        }

        $code = next_code('categories', 'CAT');

        $stmt = $conn->prepare("INSERT INTO categories (code, name, description, status) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $code, $name, $description, $status);
        $stmt->execute();
        $newId = $stmt->insert_id;
        $stmt->close();

        log_activity('Category added', "$code - $name");

        json_ok(['id' => $newId, 'code' => $code], 'Category added successfully.');
