<?php
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// Any signed-in member of staff may open this page.
require_login('userlogin.php');

$currentUser = current_user();

// The product is loaded in PHP so the page has real content straight
// away, even before any JavaScript runs.
$productId = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $productId);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    header("Location: products.php?error=notfound");
    exit();
}

$state = stock_status((int)$product['stock'], (int)$product['reorder_level']);

// Recent movements tell the story of how the stock got where it is.
$stmt = $conn->prepare(
    "SELECT m.*, u.name AS user_name
     FROM stock_movements m
     LEFT JOIN users u ON u.id = m.user_id
     WHERE m.product_id = ?
     ORDER BY m.id DESC
     LIMIT 8"
);
$stmt->bind_param("i", $productId);
$stmt->execute();
$result = $stmt->get_result();

$movements = [];
while ($row = $result->fetch_assoc()) {
    $movements[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="api-base" content="../api/">
<title>StockSync - <?php echo e($product['name']); ?></title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
    *{ box-sizing:border-box; margin:0; padding:0; }
    body{ background:var(--bg); }

    .detail-grid{
        display:grid;
        grid-template-columns:minmax(260px, 380px) 1fr;
        gap:28px;
        align-items:start;
    }

    .detail-media{
        background:var(--card);
        border:1px solid var(--border);
        border-radius:var(--radius);
        height:320px;
        display:flex;
        align-items:center;
        justify-content:center;
        overflow:hidden;
    }
    .detail-media img{ width:100%; height:100%; object-fit:cover; }
    .detail-media .placeholder{
        display:flex; flex-direction:column; align-items:center; gap:10px;
        color:var(--gold-dark); opacity:.6;
    }
    .detail-media .placeholder i{ font-size:58px; }
    .detail-media .placeholder span{ font-size:13px; }

    .detail-cat{
        font-size:12px; text-transform:uppercase; letter-spacing:.5px;
        color:var(--text-muted); font-weight:600;
    }
    .detail-name{ font-size:26px; font-weight:800; margin:6px 0 10px; }

    .stock-figure{
        display:flex; align-items:baseline; gap:10px; margin:16px 0;
