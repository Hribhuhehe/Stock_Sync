<?php
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// 1. Protection Guardrail: managers and admins, checked on the server
require_manager();

$currentUser = current_user();

// 2. Fetch Live Dashboard Metrics from Database
// Total Products
$resProducts = $conn->query("SELECT COUNT(*) AS total FROM products");
$totalProducts = $resProducts ? $resProducts->fetch_assoc()['total'] : 0;

// Low Stock Items (anything at or below its reorder level)
$resLowStock = $conn->query("SELECT COUNT(*) AS total FROM products WHERE stock <= reorder_level");
$lowStockCount = $resLowStock ? $resLowStock->fetch_assoc()['total'] : 0;

// Inventory value - one of the four headline figures in the proposal
$resValue = $conn->query("SELECT COALESCE(SUM(stock * price), 0) AS total FROM products");
$stockValue = $resValue ? $resValue->fetch_assoc()['total'] : 0;

// Open restock orders waiting on a supplier
$resRestock = $conn->query("SELECT COUNT(*) AS total FROM restock_orders WHERE status IN ('Pending','Ordered')");
$openRestocks = $resRestock ? $resRestock->fetch_assoc()['total'] : 0;

// Total Suppliers
$resSuppliers = $conn->query("SELECT COUNT(*) AS total FROM suppliers");
$totalSuppliers = $resSuppliers ? $resSuppliers->fetch_assoc()['total'] : 0;

// Unread notifications for the bell badge
$resUnread = $conn->query("SELECT COUNT(*) AS total FROM notifications WHERE is_read = 0");
$unreadCount = $resUnread ? $resUnread->fetch_assoc()['total'] : 0;

// Recent system activity for the activity panel
$activities = [];
$resActivity = $conn->query(
    "SELECT a.action, a.details, a.created_at, u.name AS user_name
     FROM activity_log a
     LEFT JOIN users u ON u.id = a.user_id
     ORDER BY a.id DESC
     LIMIT 5"
);
while ($row = $resActivity->fetch_assoc()) {
    $activities[] = $row;
}

// 3. Handle Add Product POST Request from Modal
$message = "";
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_product'])) {
    $product_name = trim($_POST['product_name'] ?? '');
    $product_qty  = intval($_POST['product_qty'] ?? 0);

    if (!empty($product_name)) {
        // The product code is generated so it is always unique.
        $code     = next_code('products', 'P');
        $category = '';
        $supplier = '';
        $price    = 0;
        $reorder  = 10;

        $stmt = $conn->prepare(
            "INSERT INTO products (code, name, category, supplier, stock, reorder_level, price)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("ssssiid", $code, $product_name, $category, $supplier, $product_qty, $reorder, $price);

        if ($stmt->execute()) {
            $stmt->close();
            log_activity('Product added', "$code - $product_name");
            header("Location: admin-dashboard.php?status=success");
            exit();
        } else {
            $message = "Failed to add product.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>StockSync - Admin Dashboard</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@2.44.0/tabler-icons.min.css">

<style>
