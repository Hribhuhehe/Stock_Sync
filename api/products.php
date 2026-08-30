<?php
/**
 * StockSync API - Products
 *
 * Actions:
 *   list    (GET)   - all products, with optional search + status filter
 *   get     (GET)   - a single product by id
 *   create  (POST)  - admin only
 *   update  (POST)  - admin only
 *   delete  (POST)  - admin only
 */

require_once '_init.php';

$input  = request_input();
$action = $input['action'] ?? 'list';

switch ($action) {

    // ---- List products -------------------------------------
    case 'list':
        api_require_login();

        $search = trim($input['search'] ?? '');
        $status = trim($input['status'] ?? 'all');

        $sql    = "SELECT * FROM products WHERE 1";
        $params = [];
        $types  = "";

        if ($search !== '') {
            $sql .= " AND (name LIKE ? OR code LIKE ? OR category LIKE ? OR supplier LIKE ?)";
            $like = '%' . $search . '%';
            $params = array_merge($params, [$like, $like, $like, $like]);
            $types .= "ssss";
        }

        $sql .= " ORDER BY id ASC";

        $stmt = $conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        $products = [];
        while ($row = $result->fetch_assoc()) {
            $state = stock_status((int)$row['stock'], (int)$row['reorder_level']);
            $row['status_label'] = $state['label'];
            $row['status_class'] = $state['cls'];
            // Pages live one folder deep, so the stored path needs ../ in front.
            $row['image_url'] = !empty($row['image']) ? '../' . $row['image'] : '';

            // Status filter is applied after the label is worked out.
            if ($status !== 'all' && $status !== '' && $state['cls'] !== $status) {
                continue;
            }

            $products[] = $row;
        }
        $stmt->close();

        json_ok($products);
        break;

    // ---- Single product ------------------------------------
    case 'get':
        api_require_login();

        $id = (int)($input['id'] ?? 0);

        $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$product) {
            json_error('Product not found.', 404);
        }

        $state = stock_status((int)$product['stock'], (int)$product['reorder_level']);
        $product['status_label'] = $state['label'];
        $product['status_class'] = $state['cls'];
        $product['image_url']    = !empty($product['image']) ? '../' . $product['image'] : '';

        json_ok($product);
        break;

