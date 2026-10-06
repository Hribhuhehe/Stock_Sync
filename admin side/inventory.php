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
<title>StockSync - Inventory</title>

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

.header-actions{
    display:flex;
    gap:10px;
}

.add-btn{
    background:#e6a11b;
    color:white;
    border:none;
    padding:12px 20px;
    border-radius:10px;
    cursor:pointer;
    font-size:15px;
}

.secondary-btn{
    background:white;
    color:#374151;
    border:1px solid #e5e7eb;
    padding:12px 20px;
    border-radius:10px;
    cursor:pointer;
    font-size:15px;
}

/* Search / filter row */

.filter-row{
    display:flex;
    gap:15px;
    margin-bottom:20px;
}

.search-box{
    background:white;
    padding:15px;
    border-radius:15px;
    flex:1;
}

.search-box input{
    width:100%;
    border:none;
    outline:none;
    font-size:16px;
}

.filter-select{
    background:white;
    border-radius:15px;
    padding:15px;
    border:none;
    font-size:15px;
    color:#374151;
    min-width:180px;
}

/* Cards */

.cards{
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:20px;
    margin-bottom:25px;
}

.card{
    background:white;
    padding:20px;
    border-radius:15px;
}

.card h4{
    color:#64748b;
}

.card h2{
    margin-top:10px;
}

.card.alert h2{
    color:#dc2626;
}

.card.warn h2{
    color:#b45309;
}

/* Table */

.table-container{
    background:white;
    border-radius:20px;
    padding:20px;
    overflow-x:auto;
}

table{
    width:100%;
    border-collapse:collapse;
}

table th{
    background:#f3e8c8;
    padding:15px;
    text-align:left;
    white-space:nowrap;
}

table td{
    padding:15px;
    border-bottom:1px solid #eee;
    white-space:nowrap;
}

.status{
    padding:6px 12px;
    border-radius:20px;
    font-size:13px;
}

.instock{
    background:#dcfce7;
    color:#15803d;
}

.lowstock{
    background:#fef3c7;
    color:#b45309;
}

.outstock{
    background:#fee2e2;
    color:#dc2626;
}

.qty-cell{
    font-weight:600;
}

.btn{
    border:none;
    padding:8px 12px;
    border-radius:8px;
    cursor:pointer;
}

.adjust{
    background:#3b82f6;
    color:white;
}

.history{
    background:#f3f4f6;
    color:#374151;
}

.no-results{
    text-align:center;
    color:#64748b;
    padding:20px !important;
}

/* Responsive */

@media(max-width:1000px){

.cards{
    grid-template-columns:repeat(2,1fr);
}

}

@media(max-width:768px){

.sidebar{
    display:none;
}

.main{
    margin-left:0;
}

.cards{
    grid-template-columns:1fr;
}

.filter-row{
    flex-direction:column;
}

}

/* Modal */

.modal-overlay{
    display:none;
    position:fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(17,24,39,.5);
    align-items:center;
    justify-content:center;
    z-index:1000;
}

.modal-overlay.open{
    display:flex;
}

.modal{
    background:white;
    width:100%;
    max-width:420px;
    border-radius:16px;
    padding:25px;
    max-height:90vh;
    overflow-y:auto;
}

.modal h3{
    margin-bottom:6px;
    color:#111827;
}

.modal .modal-sub{
    color:#64748b;
    font-size:13px;
    margin-bottom:20px;
}

.form-group{
    margin-bottom:16px;
}

.form-group label{
