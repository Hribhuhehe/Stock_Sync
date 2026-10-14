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
<title>StockSync - Stock Audit</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>

*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Segoe UI',sans-serif;
}

body{
    background:#f5f5f5;
}

.main{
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

.add-btn:hover{ background:#d18f0f; }

.btn-secondary{
    background:#fff;
    color:#374151;
    border:1px solid #e5e7eb;
    padding:12px 20px;
    border-radius:10px;
    cursor:pointer;
    font-size:15px;
    font-weight:600;
    display:inline-flex;
    align-items:center;
    gap:8px;
}

.btn-secondary:hover{ background:#f3e8c8; color:#b45309; }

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

.card h4{ color:#6b7280; margin-bottom:10px; }
.card h2{ color:#111827; font-size:32px; }

/* Table */

.table-container{
    background:white;
    padding:20px;
    border-radius:20px;
    overflow-x:auto;
    box-shadow:0 2px 10px rgba(0,0,0,0.05);
    margin-bottom:25px;
}

.table-container h3{
    margin-bottom:16px;
    color:#111827;
    font-size:16px;
}

table{ width:100%; border-collapse:collapse; }

table th{
    background:#f3e8c8;
    color:#374151;
    padding:14px 15px;
    text-align:left;
    font-size:13px;
}

table td{
    padding:13px 15px;
    border-bottom:1px solid #eee;
    font-size:14px;
}

tr:hover{ background:#fafafa; }

.status{
    padding:6px 12px;
    border-radius:20px;
    font-size:12px;
    font-weight:600;
}

.status.inprogress{ background:#dbeafe; color:#1d4ed8; }
.status.completed{ background:#dcfce7; color:#15803d; }
.status.cancelled{ background:#fee2e2; color:#dc2626; }

.btn{
    border:none;
    padding:8px 12px;
    border-radius:8px;
    cursor:pointer;
    color:white;
    margin-right:4px;
}

.view{ background:#10b981; }
.edit{ background:#3b82f6; }
.delete{ background:#ef4444; }

/* Count sheet */
