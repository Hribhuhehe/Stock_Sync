<?php
/**
 * StockSync API - Dashboard
 *
 * Actions:
 *   stats     - the counters shown on the admin dashboard cards
 *   activity  - the "Recent System Activities" list
 *   chart     - stock movement totals for the overview graph
 *   my_stats  - the counters shown on the user dashboard
 */

require_once '_init.php';

$input  = request_input();
$action = $input['action'] ?? 'stats';

switch ($action) {

    // ---- Admin dashboard counters --------------------------
    case 'stats':
        api_require_manager();

        // These four are the headline figures the proposal shows on the
        // dashboard: Total Products, Inventory Value, Low Stock, Suppliers.
        $totalProducts  = $conn->query("SELECT COUNT(*) AS c FROM products")->fetch_assoc()['c'];
        $lowStockCount  = $conn->query("SELECT COUNT(*) AS c FROM products WHERE stock <= reorder_level")->fetch_assoc()['c'];
        $outOfStock     = $conn->query("SELECT COUNT(*) AS c FROM products WHERE stock <= 0")->fetch_assoc()['c'];
        $totalSuppliers = $conn->query("SELECT COUNT(*) AS c FROM suppliers")->fetch_assoc()['c'];
        $totalCategories= $conn->query("SELECT COUNT(*) AS c FROM categories")->fetch_assoc()['c'];
        $totalUsers     = $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'];
        $totalUnits     = $conn->query("SELECT COALESCE(SUM(stock), 0) AS v FROM products")->fetch_assoc()['v'];
        $stockValue     = $conn->query("SELECT COALESCE(SUM(stock * price), 0) AS v FROM products")->fetch_assoc()['v'];

        // Restock pipeline
        $openRestocks   = $conn->query("SELECT COUNT(*) AS c FROM restock_orders WHERE status IN ('Pending','Ordered')")->fetch_assoc()['c'];
        $totalRestocks  = $conn->query("SELECT COUNT(*) AS c FROM restock_orders")->fetch_assoc()['c'];
        $openAudit      = $conn->query("SELECT COUNT(*) AS c FROM stock_audits WHERE status = 'In Progress'")->fetch_assoc()['c'];

        json_ok([
            'totalProducts'   => (int)$totalProducts,
            'lowStockCount'   => (int)$lowStockCount,
            'outOfStock'      => (int)$outOfStock,
            'totalSuppliers'  => (int)$totalSuppliers,
            'totalCategories' => (int)$totalCategories,
            'totalUsers'      => (int)$totalUsers,
            'totalUnits'      => (int)$totalUnits,
            'stockValue'      => (float)$stockValue,
            'openRestocks'    => (int)$openRestocks,
            'totalRestocks'   => (int)$totalRestocks,
            'openAudit'       => (int)$openAudit
        ]);
        break;

    // ---- Recent activity list ------------------------------
    case 'activity':
        api_require_manager();

        $result = $conn->query(
            "SELECT a.*, u.name AS user_name
             FROM activity_log a
             LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.id DESC
             LIMIT 8"
        );

        $items = [];
        while ($row = $result->fetch_assoc()) {
            $row['time_label'] = activity_time_ago($row['created_at']);
            $items[] = $row;
        }

        json_ok($items);
        break;

    // ---- Stock overview chart ------------------------------
    case 'chart':
        api_require_manager();

        // Units moved in and out over the last 7 days.
        $result = $conn->query(
            "SELECT DATE(created_at) AS d,
                    SUM(CASE WHEN type = 'in'  THEN quantity ELSE 0 END) AS stock_in,
                    SUM(CASE WHEN type = 'out' THEN quantity ELSE 0 END) AS stock_out
             FROM stock_movements
             WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
             GROUP BY DATE(created_at)
             ORDER BY d ASC"
        );

        $points = [];
