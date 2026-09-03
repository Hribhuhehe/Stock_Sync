<?php
/**
 * StockSync API - Reports
 *
 * Replaces the mock report data the reports page used to hold.
 * Actions: inventory, low-stock, sales, summary, export (CSV download)
 */

require_once '_init.php';

$input  = request_input();
$action = $input['action'] ?? 'inventory';

// The CSV export sends a file, not JSON, so it is handled first.
if ($action === 'export') {
    api_require_manager();
    export_csv($conn, trim($input['type'] ?? 'inventory'));
    exit();
}

switch ($action) {

    // ---- Inventory valuation -------------------------------
    case 'inventory':
        api_require_manager();

        $result = $conn->query(
            "SELECT code, name, category, stock, price, (stock * price) AS valuation
             FROM products
             ORDER BY id ASC"
        );

        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }

        json_ok($rows);
        break;

    // ---- Items that need reordering ------------------------
    case 'low-stock':
        // Floor Staff need this one - "Receive Low Stock Alert" is
        // their use case, so it stays open to any signed-in user.
        api_require_login();

        $result = $conn->query(
            "SELECT code, name, category, stock, reorder_level,
                    CASE WHEN stock = 0 THEN 'Critical' ELSE 'Warning' END AS urgency
             FROM products
             WHERE stock <= reorder_level
             ORDER BY stock ASC"
        );

        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }

        json_ok($rows);
        break;

    // ---- Restock spend per supplier ------------------------
    case 'restock':
        api_require_manager();

        $result = $conn->query(
            "SELECT r.code, r.supplier_name, r.status, r.total_cost, r.created_at,
                    COALESCE(SUM(ri.quantity_ordered), 0)  AS units_ordered,
                    COALESCE(SUM(ri.quantity_received), 0) AS units_received
             FROM restock_orders r
             LEFT JOIN restock_order_items ri ON ri.restock_order_id = r.id
             GROUP BY r.id
             ORDER BY r.id DESC"
        );

        $rows = [];
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }

        json_ok($rows);
        break;

    // ---- Stock movement per product ------------------------
    case 'product-movement':
        api_require_manager();

        $result = $conn->query(
            "SELECT p.code, p.name, p.category, p.stock,
