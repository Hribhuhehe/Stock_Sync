<?php
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// Store Managers and admins only - checked on the server.
require_manager();

$currentUser = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="api-base" content="../api/">
<title>StockSync Admin Notifications</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Segoe UI',sans-serif;
}

body{
    background:#f5f6fa;
    padding:30px;
}

.container{
    max-width:1300px;
    margin:auto;
}

.header{
    margin-bottom:30px;
}

.header h1{
    font-size:36px;
    color:#111827;
}

.header p{
    color:#6b7280;
    margin-top:8px;
}

/* Summary Cards */

.stats{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:20px;
    margin-bottom:30px;
}

.card{
    background:white;
    padding:20px;
    border-radius:18px;
    box-shadow:0 4px 12px rgba(0,0,0,.05);
}

.card h2{
    color:#e6a11b;
    font-size:32px;
}

.card p{
    color:#6b7280;
}

/* Notifications */

.notification-panel{
    background:white;
    border-radius:20px;
    padding:25px;
    box-shadow:0 4px 12px rgba(0,0,0,.05);
}

.notification-item{
    display:flex;
    align-items:center;
    gap:20px;
    padding:18px 0;
    border-bottom:1px solid #eee;
}

.notification-item:last-child{
    border:none;
}

.icon{
    width:55px;
    height:55px;
    border-radius:15px;
    display:flex;
    align-items:center;
    justify-content:center;
    color:white;
    font-size:22px;
}

/* Colors */

.blue{background:#3b82f6;}
.green{background:#22c55e;}
.red{background:#ef4444;}
.orange{background:#f59e0b;}
.purple{background:#8b5cf6;}
.cyan{background:#06b6d4;}
.indigo{background:#6366f1;}

.content{
    flex:1;
}

.content h3{
    font-size:18px;
    margin-bottom:5px;
}

.content p{
    color:#6b7280;
}

.time{
    color:#9ca3af;
    font-size:14px;
}

.btn-area{
    margin-top:25px;
    display:flex;
    gap:10px;
}

.btn{
    padding:12px 18px;
    border:none;
    border-radius:10px;
    cursor:pointer;
    font-weight:600;
}

.primary{
    background:#e6a11b;
    color:white;
}

.secondary{
    background:#111827;
    color:white;
}

</style>
</head>
<body>
<?php $activePage = 'notificationadmin'; include '../includes/admin-sidebar.php'; ?>


<div class="container">

<div class="header">
    <h1>🔔 Admin Notifications</h1>
    <p>Monitor orders, inventory, suppliers, users, and system activities.</p>
</div>

<div class="stats">

    <div class="card">
        <h2 id="statTotal">0</h2>
        <p>Total Notifications</p>
    </div>
