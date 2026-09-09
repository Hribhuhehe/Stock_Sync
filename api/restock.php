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

