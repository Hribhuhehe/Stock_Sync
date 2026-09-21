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
:root{
    --gold:#F5A623;
    --gold-dark:#E0940F;
    --gold-light:#FDF1DA;
    --bg:#F0F1F3;
    --card:#FFFFFF;
    --border:#EAECEF;
    --text-primary:#1A1D23;
    --text-secondary:#6B7280;
    --text-muted:#9CA3AF;
    --green:#16A34A;
    --red:#DC2626;
    --radius:14px;
}

*{box-sizing:border-box; margin:0; padding:0;}

body{
    font-family:-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
    background:#f5f5f5;
    color:var(--text-primary);
}

/* Sidebar */
.sidebar{
    width:260px;
    height:100vh;
    background:#fff;
    border-right:1px solid #e5e5e5;
    position:fixed;
    top:0;
    left:0;
    padding:20px;
    transform:translateX(-100%);
    transition:transform .25s ease;
    z-index:1100;
    overflow-y:auto;
}

.sidebar.open{ transform:translateX(0); }

.sidebar-close{
    display:none;
    width:32px; height:32px;
    border-radius:8px;
    border:1px solid var(--border);
    background:#fff;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    font-size:16px;
    color:var(--text-secondary);
    position:absolute;
    top:20px;
    right:20px;
}

.sidebar-close:hover{ background:var(--gold-light); color:var(--gold-dark); }

.sidebar-overlay{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(26,29,35,0.35);
    z-index:1050;
}

.sidebar-overlay.show{ display:block; }

.logo{
    font-size:28px;
    font-weight:700;
    color:#e6a11b;
    margin-bottom:30px;
}

.logo span{ color:#111827; }

.sidebar ul{ list-style:none; }
.sidebar ul li{ margin-bottom:6px; }

.sidebar ul li a{
    display:flex;
    align-items:center;
    gap:12px;
    text-decoration:none;
    color:#64748b;
    padding:12px 15px;
    border-radius:12px;
    transition:.3s;
    font-weight: 500;
}

.sidebar ul li a:hover,
.sidebar ul li.active a{
    background:#f3e8c8;
    color:#e6a11b;
}

/* Main */
.main{ width:100%; padding:30px; }

.navbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:25px;
}

.navbar-left{ display:flex; align-items:center; gap:16px; }

.menu-btn{
    width:44px; height:44px;
    border-radius:10px;
    border:1px solid var(--border);
    background:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    font-size:18px;
    color:var(--text-primary);
}

.menu-btn:hover{ background:var(--gold-light); color:var(--gold-dark); }

.navbar h1{ color:#111827; font-size:22px; }
.navbar-right{ display:flex; align-items:center; gap:14px; }

/* Notifications */
.notif-wrap{ position:relative; }

.notif-btn{
    width:44px; height:44px;
    border-radius:50%;
    border:1px solid var(--border);
    background:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    color:var(--gold-dark);
    font-size:18px;
    position:relative;
}

.notif-btn:hover{ background:var(--gold-light); }

.notif-badge{
    position:absolute;
    top:-4px; right:-4px;
    background:var(--gold);
    color:#1A1D23;
    font-size:11px;
    font-weight:800;
    width:18px; height:18px;
    border-radius:50%;
    display:flex;
    align-items:center;
    justify-content:center;
    border:2px solid #fff;
}

.notif-dropdown{
    display:none;
    position:absolute;
    top:52px; right:0;
    width:280px;
    background:#fff;
    border:1px solid var(--border);
    border-radius:12px;
    box-shadow:0 12px 30px rgba(0,0,0,0.12);
    padding:10px;
    z-index:1200;
}

.notif-dropdown.show{ display:block; }
.notif-dropdown-head{ font-size:13px; font-weight:700; padding:8px 10px; color:var(--text-secondary); }
.notif-item{ display:flex; gap:10px; padding:10px; border-radius:8px; font-size:13px; }
.notif-item:hover{ background:var(--bg); }
.notif-item i{ color:var(--gold-dark); margin-top:2px; }

/* Profile */
.profile-wrap{ position:relative; }
.profile{ display:flex; align-items:center; gap:10px; cursor:pointer; padding:4px 8px 4px 4px; border-radius:30px; }
.profile:hover{ background:var(--bg); }

.profile-avatar{
    width:38px; height:38px;
    border-radius:50%;
    background:var(--gold);
    color:#fff;
    display:flex; align-items:center; justify-content:center;
    font-size:17px;
    overflow:hidden;
}

.profile-avatar img{ width:100%; height:100%; object-fit:cover; }

.profile span{ font-weight:700; font-size:15px; }

.profile-dropdown{
    display:none;
    position:absolute;
    top:52px; right:0;
    width:180px;
    background:#fff;
    border:1px solid var(--border);
    border-radius:12px;
    box-shadow:0 12px 30px rgba(0,0,0,0.12);
    padding:8px;
    z-index:1200;
}

.profile-dropdown.show{ display:block; }
.profile-dropdown a{ display:flex; align-items:center; gap:10px; padding:10px; border-radius:8px; text-decoration:none; color:var(--text-primary); font-size:14px; }
.profile-dropdown a:hover{ background:var(--bg); }

/* Hero */
.hero{
    position:relative;
    background:linear-gradient(115deg, #FDECC5 0%, #FCEFD6 45%, #FFFBF3 100%);
    border-radius:16px;
    padding:36px 40px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:24px;
    margin-bottom:20px;
    overflow:hidden;
}

.hero-text h2{ font-size:26px; font-weight:800; margin-bottom:8px; }
.hero-text p{ font-size:14px; color:var(--text-secondary); margin-bottom:20px; }

.btn-primary{
    background:var(--gold);
    color:#1A1D23;
    border:none;
    padding:12px 20px;
    border-radius:9px;
    font-size:14px;
    font-weight:700;
    display:inline-flex;
    align-items:center;
    gap:8px;
    cursor:pointer;
}

.btn-primary:hover{ background:var(--gold-dark); color:#fff; }
.hero-art{ flex-shrink:0; }

/* Stat cards */
.stats{ display:grid; grid-template-columns:repeat(4, 1fr); gap:16px; margin-bottom:16px; }

.stat-card{
    background:var(--card);
    border:1px solid var(--border);
    border-radius:var(--radius);
    padding:18px;
    display:flex;
    align-items:center;
    gap:14px;
}

.stat-icon{
    width:48px; height:48px;
    border-radius:12px;
    background:var(--gold-light);
    color:var(--gold-dark);
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:21px;
    flex-shrink:0;
}

.stat-label{ font-size:13px; color:var(--text-secondary); margin-bottom:2px; }
.stat-value{ font-size:21px; font-weight:800; }
.stat-trend{ font-size:12px; font-weight:600; color:var(--green); margin-top:2px; }

/* Bottom Grid */
.bottom{ display:grid; grid-template-columns:1fr; gap:16px; margin-bottom:16px; }

.panel{
    background:var(--card);
    border:1px solid var(--border);
    border-radius:var(--radius);
    padding:22px 24px;
}

.panel-head{ display:flex; align-items:center; justify-content:space-between; margin-bottom:18px; }
.panel-head h3{ font-size:15px; font-weight:700; }

select.range{
    font-size:13px; font-weight:600;
    border:1px solid var(--border);
    border-radius:8px;
    padding:7px 12px;
    color:var(--text-primary);
    background:#fff;
}

/* Activities */
.activity-item{ display:flex; align-items:center; gap:12px; padding:11px 0; border-bottom:1px solid var(--border); }
.activity-item:last-child{ border-bottom:none; }

.activity-icon{
    width:32px; height:32px;
    border-radius:8px;
    background:var(--gold-light);
    color:var(--gold-dark);
    display:flex;
    align-items:center;
    justify-content:center;
    font-size:15px;
    flex-shrink:0;
}

.activity-text{ flex:1; font-size:13px; }
.activity-time{ font-size:12px; color:var(--text-muted); white-space:nowrap; }
.view-all{ display:inline-flex; align-items:center; gap:6px; margin-top:14px; font-size:13px; font-weight:700; color:var(--gold-dark); text-decoration:none; }

/* Reports Grid */
.reports-grid{ display:grid; grid-template-columns:repeat(3, 1fr); gap:12px; }
.report-card{
    border:1px solid var(--border);
    border-radius:10px;
    padding:14px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    transition:.2s;
    text-decoration:none;
    color:var(--text-primary);
}
.report-card:hover{ border-color:var(--gold); background:var(--gold-light); }
.report-info h4{ font-size:14px; font-weight:700; }
.report-info p{ font-size:12px; color:var(--text-secondary); }

/* Responsive */
@media(max-width:1100px){
    .stats{ grid-template-columns:repeat(2, 1fr); }
    .bottom{ grid-template-columns:1fr; }
    .reports-grid{ grid-template-columns:1fr; }
}

@media(max-width:600px){
    .profile span{ display:none; }
    .navbar h1{ font-size:18px; }
}

/* Modal */
.modal-overlay{
    display:none;
    position:fixed;
    inset:0;
    background:rgba(26,29,35,0.5);
    align-items:center;
    justify-content:center;
    z-index:1300;
    padding:20px;
}

.modal-overlay.open{ display:flex; }

.modal-box{
    background:var(--card);
    width:100%;
    max-width:420px;
    border-radius:16px;
    padding:28px 28px 24px;
    box-shadow:0 20px 60px rgba(0,0,0,0.25);
    animation:modalIn .18s ease-out;
}

@keyframes modalIn{
    from{ opacity:0; transform:translateY(-10px) scale(0.98); }
    to{ opacity:1; transform:translateY(0) scale(1); }
}

.modal-head{ display:flex; align-items:center; justify-content:space-between; margin-bottom:22px; }
.modal-head h3{ font-size:18px; font-weight:800; }

.modal-close{
    width:32px; height:32px;
    border-radius:8px;
    border:1px solid var(--border);
    background:#fff;
    display:flex;
    align-items:center;
    justify-content:center;
    cursor:pointer;
    font-size:16px;
    color:var(--text-secondary);
}

.modal-close:hover{ background:var(--gold-light); color:var(--gold-dark); }
.form-group{ margin-bottom:16px; }
.form-group label{ display:block; font-size:13px; font-weight:700; margin-bottom:6px; color:var(--text-primary); }
.form-group input{
    width:100%; padding:11px 13px;
    border-radius:9px; border:1px solid var(--border);
    font-size:14px; font-family:inherit; color:var(--text-primary); background:#fff;
}
.form-group input:focus{ outline:none; border-color:var(--gold); box-shadow:0 0 0 3px rgba(245,166,35,0.15); }
.modal-actions{ display:flex; gap:10px; margin-top:22px; }
.btn-secondary{
    flex:1; background:#fff; color:var(--text-primary);
    border:1px solid var(--border); padding:12px 20px;
    border-radius:9px; font-size:14px; font-weight:700; cursor:pointer;
}
.btn-secondary:hover{ background:var(--bg); }
.modal-actions .btn-primary{ flex:1; justify-content:center; }
</style>
</head>
<body>
<?php $activePage = 'admin-dashboard'; include '../includes/admin-sidebar.php'; ?>


<!-- Sidebar -->

<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Main Content -->
<div class="main">

  <div class="navbar">
    
    

      <div class="profile-wrap">
        <div class="profile" id="profileBtn">
          <div class="profile-avatar">
            <?php if(!empty($currentUser['profile_pic'])): ?>
                <img src="<?php echo e($currentUser['profile_pic']); ?>" alt="Profile">
            <?php else: ?>
                <i class="fas fa-user"></i>
            <?php endif; ?>
          </div>
          <span><?php echo e($currentUser['name']); ?></span>
          <i class="fas fa-chevron-down" style="font-size:12px; color:var(--text-secondary);"></i>
        </div>
        <div class="profile-dropdown" id="profileDropdown">
          <a href="settings.php"><i class="fas fa-user-cog"></i> Account settings</a>
          <a href="admin-logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
      </div>
    </div>
  </div>
