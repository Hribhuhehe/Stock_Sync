<?php
/**
 * StockSync - Shared Floor Staff sidebar
 *
 * This is the same sidebar the user dashboard already used, moved into
 * one file so every user page shows exactly the same navigation.
 *
 * Include it directly after <body>:
 *     <?php $activePage = 'dashboard'; include '../includes/staff-sidebar.php'; ?>
 *
 * $activePage marks which link is highlighted. It matches the file name
 * without the extension, e.g. 'dashboard', 'browseproduct', 'cart'.
 *
 * The class names are prefixed with "app-" so they never clash with a
 * page's own .sidebar / .nav rules.
 */

if (!isset($activePage)) {
    $activePage = '';
}

// Low stock count drives the badge on the alerts link.
$sidebarLowStock = 0;
$resLowStock = $conn->query("SELECT COUNT(*) AS c FROM products WHERE stock <= reorder_level");
if ($resLowStock) {
    $sidebarLowStock = (int) $resLowStock->fetch_assoc()['c'];
}

// The navigation for Floor Staff, matching the use cases in the
// proposal: view products, update records, receive stock, and act
// on low-stock alerts.
$sidebarLinks = [
    ['key' => 'dashboard',    'href' => 'dashboard.php',    'icon' => 'ti-home',           'label' => 'Dashboard'],
    ['key' => 'products',     'href' => 'products.php',     'icon' => 'ti-package',        'label' => 'Products'],
    ['key' => 'inventory',    'href' => 'inventory.php',    'icon' => 'ti-box',            'label' => 'Stock Levels'],
    ['key' => 'receive',      'href' => 'receive.php',      'icon' => 'ti-truck-delivery', 'label' => 'Receive Product'],
    ['key' => 'lowstock',     'href' => 'lowstock.php',     'icon' => 'ti-alert-triangle', 'label' => 'Low Stock Alerts'],
    ['key' => 'notification', 'href' => 'notification.php', 'icon' => 'ti-bell',           'label' => 'Notifications'],
    ['key' => 'contact',      'href' => 'contact.php',      'icon' => 'ti-mail',           'label' => 'Contact Us'],
    ['key' => 'setting',      'href' => 'setting.php',      'icon' => 'ti-settings',       'label' => 'Settings'],
];
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@2.44.0/tabler-icons.min.css">
<link rel="stylesheet" href="../assets/css/user-theme.css">
<style>
/* ---------- Shared Floor Staff sidebar ---------- */
.app-sidebar{
    --gold:#F5A623;
    --gold-dark:#E0940F;
    --gold-light:#FDF1DA;
    --card:#FFFFFF;
    --border:#EAECEF;
    --text-secondary:#6B7280;
    --text-muted:#9CA3AF;

    width:250px;
    background:var(--card);
    border-right:1px solid var(--border);
    padding:24px 16px;
    display:flex;
    flex-direction:column;
    position:fixed;
    top:0;
    left:0;
    height:100vh;
    overflow-y:auto;
    z-index:900;
    font-family:-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
}

/* Push every page's content clear of the fixed sidebar */
body{ padding-left:250px; }

.app-sidebar .app-logo{
    display:flex;
    align-items:center;
    gap:10px;
    padding:0 8px 24px;
}
.app-sidebar .app-logo-icon{
    width:36px; height:36px;
    background:var(--gold);
    border-radius:9px;
    display:flex;
    align-items:center;
    justify-content:center;
    color:#fff;
    font-size:18px;
    flex-shrink:0;
}
