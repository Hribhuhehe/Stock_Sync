<?php
/**
 * StockSync - Shared admin-side sidebar
 *
 * This is the sidebar the admin pages already used (gold logo,
 * list of links with Font Awesome icons), moved into one file so
 * every admin page shows exactly the same navigation.
 *
 * Include it directly after <body>:
 *     <?php $activePage = 'product'; include '../includes/admin-sidebar.php'; ?>
 *
 * $activePage matches the file name without the extension.
 *
 * Class names are prefixed with "adm-" so they never clash with a
 * page's own .sidebar / .nav-links rules.
 */

if (!isset($activePage)) {
    $activePage = '';
}

// Low stock count drives the little warning badge on Inventory.
$adminLowStock = 0;
$resLow = $conn->query("SELECT COUNT(*) AS c FROM products WHERE stock <= reorder_level");
if ($resLow) {
    $adminLowStock = (int) $resLow->fetch_assoc()['c'];
}

// The management navigation. "admin_only" links are hidden from a
// Store Manager, because user accounts and company settings belong
// to the administrator alone.
$adminLinks = [
    ['key' => 'admin-dashboard',  'href' => 'admin-dashboard.php',  'icon' => 'fa-chart-line',      'label' => 'Dashboard'],
    ['key' => 'product',          'href' => 'product.php',          'icon' => 'fa-box',             'label' => 'Products'],
    ['key' => 'category',         'href' => 'category.php',         'icon' => 'fa-tags',            'label' => 'Categories'],
    ['key' => 'inventory',        'href' => 'inventory.php',        'icon' => 'fa-warehouse',       'label' => 'Stock Levels'],
    ['key' => 'audit',            'href' => 'audit.php',            'icon' => 'fa-clipboard-check', 'label' => 'Stock Audit'],
    ['key' => 'supplier',         'href' => 'supplier.php',         'icon' => 'fa-truck',           'label' => 'Suppliers'],
    ['key' => 'restock',          'href' => 'restock.php',          'icon' => 'fa-dolly',           'label' => 'Restock Orders'],
    ['key' => 'report',           'href' => 'report.php',           'icon' => 'fa-file-alt',        'label' => 'Reports'],
    ['key' => 'notificationadmin','href' => 'notificationadmin.php','icon' => 'fa-bell',            'label' => 'Notifications'],
    ['key' => 'user',             'href' => 'user.php',             'icon' => 'fa-users',           'label' => 'Users',    'admin_only' => true],
    ['key' => 'settings',         'href' => 'settings.php',         'icon' => 'fa-cog',             'label' => 'Settings', 'admin_only' => true],
];
?>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
/* ---------- Shared admin sidebar ---------- */
.adm-sidebar{
    width:260px;
    height:100vh;
    background:#fff;
    border-right:1px solid #e5e5e5;
    position:fixed;
    top:0;
    left:0;
    padding:20px;
    overflow-y:auto;
    z-index:900;
    font-family:'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
    display:flex;
    flex-direction:column;
}

/* Push every admin page clear of the fixed sidebar, and cancel the
   per-page margin those pages used for their own sidebar. */
body{ padding-left:260px; }
.main, .container, .dashboard-container, .content-wrapper{ margin-left:0 !important; }

.adm-sidebar .adm-logo{
    font-size:28px;
    font-weight:700;
    color:#e6a11b;
    margin-bottom:30px;
    padding:0 4px;
}
.adm-sidebar .adm-logo span{ color:#111827; }

.adm-sidebar ul{ list-style:none; margin:0; padding:0; }
.adm-sidebar ul li{ margin-bottom:6px; }

.adm-sidebar ul li a{
    display:flex;
    align-items:center;
    gap:12px;
    text-decoration:none;
    color:#64748b;
    padding:11px 15px;
    border-radius:12px;
    transition:.2s;
