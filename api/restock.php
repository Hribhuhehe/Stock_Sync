<?php
/**
 * StockSync API - Restock Orders
 *
 * This is the "Process Restock Order" use case from the proposal.
 * When stock runs low the Store Manager raises an order to a
 * SUPPLIER. When the goods arrive, Floor Staff receive them and the
 * stock goes UP.
 *
 * An order moves through: Pending -> Ordered -> Received
 *                                 \-> Cancelled
 *
 * Actions: list, get, create, update_status, receive, delete, suggest
 */

require_once '_init.php';

$input  = request_input();
$action = $input['action'] ?? 'list';

switch ($action) {

    // ---- List restock orders -------------------------------
    case 'list':
        api_require_login();

        $search = trim($input['search'] ?? '');
        $status = trim($input['status'] ?? 'all');

        $sql = "SELECT r.*,
                       u.name AS created_by_name,
                       COUNT(ri.id)                          AS item_count,
                       COALESCE(SUM(ri.quantity_ordered), 0) AS total_units
                FROM restock_orders r
                LEFT JOIN restock_order_items ri ON ri.restock_order_id = r.id
                LEFT JOIN users u ON u.id = r.created_by
                WHERE 1";

        $params = [];
        $types  = "";

        if ($search !== '') {
            $sql .= " AND (r.code LIKE ? OR r.supplier_name LIKE ? OR r.status LIKE ?)";
            $like = '%' . $search . '%';
            $params = [$like, $like, $like];
            $types  = "sss";
        }

        if ($status !== 'all' && $status !== '') {
            $sql .= " AND r.status = ?";
            $params[] = $status;
            $types   .= "s";
        }

        $sql .= " GROUP BY r.id ORDER BY r.id DESC";

        $stmt = $conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();

        $orders = [];
        while ($row = $result->fetch_assoc()) {
            $orders[] = $row;
        }
        $stmt->close();

        json_ok($orders);
        break;

    // ---- One restock order with its lines -------------------
    case 'get':
        api_require_login();

        $id = (int)($input['id'] ?? 0);

        $stmt = $conn->prepare(
            "SELECT r.*, u.name AS created_by_name, v.name AS received_by_name
             FROM restock_orders r
             LEFT JOIN users u ON u.id = r.created_by
             LEFT JOIN users v ON v.id = r.received_by
             WHERE r.id = ?"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$order) {
            json_error('Restock order not found.', 404);
        }

        $stmt = $conn->prepare(
            "SELECT ri.*, p.code AS product_code, p.stock AS current_stock
             FROM restock_order_items ri
             LEFT JOIN products p ON p.id = ri.product_id
             WHERE ri.restock_order_id = ?"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        $items = [];
        while ($row = $result->fetch_assoc()) {
            $items[] = $row;
        }
        $stmt->close();

        $order['items'] = $items;

        json_ok($order);
        break;

    // ---- Which products need reordering? --------------------
    // Feeds the "raise an order from the low stock list" shortcut.
    case 'suggest':
        api_require_manager();

        $result = $conn->query(
            "SELECT id, code, name, supplier, stock, reorder_level, cost_price, price,
                    GREATEST(reorder_level * 2 - stock, 1) AS suggested_quantity
             FROM products
             WHERE stock <= reorder_level
             ORDER BY (stock - reorder_level) ASC"
        );

        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }

        json_ok($rows);
        break;

    // ---- Create a restock order -----------------------------
    case 'create':
        require_method('POST');
        api_require_manager();

        $supplierId   = (int)($input['supplier_id'] ?? 0);
        $expectedDate = trim($input['expected_date'] ?? '');
        $note         = trim($input['note'] ?? '');
        $items        = $input['items'] ?? [];

        if ($supplierId <= 0) {
            json_error('Please choose a supplier.');
        }
        if (!is_array($items) || empty($items)) {
            json_error('Please add at least one product to the order.');
        }

        $stmt = $conn->prepare("SELECT id, name FROM suppliers WHERE id = ?");
        $stmt->bind_param("i", $supplierId);
        $stmt->execute();
        $supplier = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$supplier) {
            json_error('Supplier not found.', 404);
        }

        // Costs come from the products table, never from the browser.
        $lines = [];
        $total = 0;

        foreach ($items as $item) {
            $productId = (int)($item['product_id'] ?? 0);
            $quantity  = (int)($item['quantity'] ?? 0);

            if ($productId <= 0 || $quantity <= 0) {
                continue;
            }

            $stmt = $conn->prepare("SELECT id, name, cost_price, price FROM products WHERE id = ?");
            $stmt->bind_param("i", $productId);
            $stmt->execute();
            $product = $stmt->get_result()->fetch_assoc();
            $stmt->close();
