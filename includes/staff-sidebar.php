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
.app-sidebar .app-logo-text h1{
    font-size:16px;
    font-weight:700;
    line-height:1.1;
    color:#1A1D23;
    margin:0;
}
.app-sidebar .app-logo-text p{
    font-size:11px;
    color:var(--text-muted);
    margin:0;
}
.app-sidebar .app-nav{
    display:flex;
    flex-direction:column;
    gap:4px;
}
.app-sidebar .app-nav a{
    display:flex;
    align-items:center;
    gap:12px;
    padding:11px 12px;
    border-radius:8px;
    text-decoration:none;
    color:var(--text-secondary);
    font-size:14px;
    font-weight:500;
    transition:background .15s, color .15s;
}
.app-sidebar .app-nav a i{ font-size:18px; width:18px; text-align:center; }
.app-sidebar .app-nav a:hover{ background:var(--gold-light); color:var(--gold-dark); }
.app-sidebar .app-nav a.active{ background:var(--gold); color:#fff; }

.app-sidebar .app-badge{
    margin-left:auto;
    background:var(--gold);
    color:#fff;
    font-size:11px;
    font-weight:700;
    min-width:20px;
    height:20px;
    padding:0 6px;
    border-radius:10px;
    display:flex;
    align-items:center;
    justify-content:center;
}
.app-sidebar .app-nav a.active .app-badge{ background:#fff; color:var(--gold-dark); }
.app-sidebar .app-badge.alert{ background:#DC2626; }
.app-sidebar .app-nav a.active .app-badge.alert{ background:#fff; color:#DC2626; }

.app-sidebar .app-divider{ height:1px; background:var(--border); margin:16px 8px; }

.app-sidebar .app-user{
    margin-top:auto;
    display:flex;
    align-items:center;
    gap:10px;
    padding:12px 8px;
    border-top:1px solid var(--border);
}
.app-sidebar .app-avatar{
    width:34px; height:34px;
    border-radius:50%;
    background:var(--gold);
    color:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:14px;
    font-weight:700;
    overflow:hidden;
    flex-shrink:0;
}
.app-sidebar .app-avatar img{ width:100%; height:100%; object-fit:cover; }
.app-sidebar .app-user-name{
    font-size:13px;
    font-weight:600;
    color:#1A1D23;
    overflow:hidden;
    text-overflow:ellipsis;
    white-space:nowrap;
}
.app-sidebar .app-user-role{ font-size:11px; color:var(--text-muted); }

.app-sidebar .app-logout{
    display:flex;
    align-items:center;
    gap:12px;
    padding:11px 12px;
