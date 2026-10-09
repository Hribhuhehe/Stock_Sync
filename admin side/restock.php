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
<title>StockSync - Restock Orders</title>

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
}

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Segoe UI',sans-serif;
}

body{
    background:#f5f5f5;
    display:flex;
}

/* Sidebar */

.sidebar{
    width:260px;
    height:100vh;
    background:#fff;
    border-right:1px solid #e5e5e5;
    position:fixed;
    padding:20px;
}

.logo{
    font-size:28px;
    font-weight:700;
    color:#e6a11b;
    margin-bottom:30px;
}

.logo span{
    color:#111827;
}

.sidebar ul{
    list-style:none;
}

.sidebar ul li{
    margin-bottom:10px;
}

.sidebar ul li a{
    display:flex;
    align-items:center;
    gap:12px;
    text-decoration:none;
    color:#64748b;
    padding:12px 15px;
    border-radius:12px;
    transition:.3s;
}

.sidebar ul li a:hover,
.sidebar ul li.active a{
    background:#f3e8c8;
    color:#e6a11b;
}

/* Main */

.main{
    margin-left:260px;
    width:100%;
    padding:30px;
}

/* Navbar */

.navbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:25px;
}

.navbar h1{
    color:#111827;
}

.profile{
    display:flex;
    align-items:center;
    gap:10px;
}

.profile img{
    width:45px;
    height:45px;
    border-radius:50%;
}

/* Header */

.header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:25px;
}

.header h2{
    color:#1f2937;
}

.add-btn{
    background:#e6a11b;
    color:white;
    border:none;
    padding:12px 20px;
    border-radius:10px;
    cursor:pointer;
    font-size:15px;
    font-weight:600;
    display:inline-flex;
    align-items:center;
    gap:8px;
}

.add-btn:hover{
    background:#d18f0f;
}

/* Search */

.search-box{
    background:white;
    padding:15px;
    border-radius:15px;
    margin-bottom:25px;
    box-shadow:0 2px 10px rgba(0,0,0,0.05);
}

.search-box input{
    width:100%;
    border:none;
    outline:none;
    font-size:16px;
}

/* Cards */

.cards{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
    gap:20px;
    margin-bottom:25px;
}

.card{
    background:white;
    padding:25px;
    border-radius:15px;
    box-shadow:0 2px 10px rgba(0,0,0,0.05);
}

.card h4{
    color:#6b7280;
    margin-bottom:10px;
}

.card h2{
    color:#111827;
    font-size:32px;
}

/* Table */

.table-container{
    background:white;
    padding:20px;
    border-radius:20px;
    overflow-x:auto;
    box-shadow:0 2px 10px rgba(0,0,0,0.05);
}

table{
    width:100%;
    border-collapse:collapse;
}

table th{
    background:#f3e8c8;
    padding:15px;
    text-align:left;
    color:#374151;
}

table td{
    padding:15px;
    border-bottom:1px solid #eee;
}

tr:hover{
    background:#fafafa;
}

/* Status */

.status{
    padding:6px 12px;
    border-radius:20px;
    font-size:13px;
    font-weight:600;
    text-transform:capitalize;
}

.completed{
    background:#dcfce7;
    color:#15803d;
}

.pending{
    background:#fef3c7;
    color:#b45309;
}

.cancelled{
    background:#fee2e2;
    color:#dc2626;
}

/* Buttons */

.btn{
    border:none;
    padding:8px 12px;
    border-radius:8px;
    cursor:pointer;
    color:white;
    margin-right:5px;
}

.view{
    background:#10b981;
}

.edit{
