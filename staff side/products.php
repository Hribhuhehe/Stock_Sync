<?php
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// Any signed-in user may open this page.
require_login('userlogin.php');

$currentUser = current_user();

// Categories fill the filter dropdown.
$categories = [];
$res = $conn->query("SELECT name FROM categories WHERE status = 'Active' ORDER BY name ASC");
while ($row = $res->fetch_assoc()) {
    $categories[] = $row['name'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="api-base" content="../api/">
<title>StockSync - Products</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
    *{ box-sizing:border-box; margin:0; padding:0; }
    body{ background:var(--bg); }

    /* Filter bar, built from the same card + field styles as the rest */
    .filters{
        display:flex;
        gap:12px;
        margin-bottom:24px;
        flex-wrap:wrap;
    }
    .filters .search-field{
        flex:1;
        min-width:220px;
        position:relative;
    }
    .filters .search-field i{
        position:absolute;
        left:14px;
        top:50%;
        transform:translateY(-50%);
        color:var(--text-muted);
        font-size:14px;
    }
    .filters .search-field input{
        width:100%;
        padding:11px 13px 11px 40px;
        border:1px solid var(--border);
        border-radius:9px;
        font-size:14px;
        font-family:inherit;
        outline:none;
        background:#fff;
    }
    .filters .search-field input:focus{
        border-color:var(--gold);
        box-shadow:0 0 0 3px rgba(245,166,35,.15);
    }
    .filters select{
        padding:11px 13px;
        border:1px solid var(--border);
        border-radius:9px;
        font-size:14px;
        font-family:inherit;
        background:#fff;
        outline:none;
        cursor:pointer;
    }
    .filters select:focus{ border-color:var(--gold); }

    .result-count{
        font-size:13px;
        color:var(--text-secondary);
        margin-bottom:16px;
    }

    .stock-note{
        font-size:12px;
        color:var(--text-muted);
    }
</style>
</head>
<body>

<?php $activePage = 'products'; include '../includes/staff-sidebar.php'; ?>

