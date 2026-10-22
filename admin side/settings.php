<?php
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// Admins only - checked on the server, not just in the interface.
require_admin();

$currentUser = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="api-base" content="../api/">
<title>StockSync - Settings</title>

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

.container{
    max-width:1200px;
    margin:auto;
}

.header{
    margin-bottom:25px;
}

.header h2{
    color:#1f2937;
}

/* Cards */

.settings-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(350px,1fr));
    gap:20px;
}

.card{
    background:white;
    padding:25px;
    border-radius:20px;
    box-shadow:0 2px 10px rgba(0,0,0,0.05);
}

.card h3{
    color:#111827;
    margin-bottom:20px;
}

.form-group{
    margin-bottom:15px;
}

.form-group label{
    display:block;
    margin-bottom:6px;
    font-weight:600;
    color:#374151;
}

.form-group input,
.form-group select,
.form-group textarea{
    width:100%;
    padding:12px;
    border:1px solid #d1d5db;
    border-radius:10px;
    outline:none;
    font-family:inherit;
}

.form-group input:focus,
.form-group select:focus,
.form-group textarea:focus{
    border-color:#e6a11b;
    box-shadow:0 0 0 3px rgba(230,161,27,0.15);
}

.form-group textarea{
    resize:none;
    height:100px;
}

.form-hint{
    font-size:12px;
    color:#9ca3af;
    margin-top:4px;
}

.btn{
    background:#e6a11b;
    color:white;
    border:none;
    padding:12px 20px;
    border-radius:10px;
    cursor:pointer;
    font-weight:600;
    margin-top:10px;
    display:inline-flex;
    align-items:center;
    gap:8px;
}

.btn:hover{
    background:#d18f0f;
}

.btn:disabled{
    background:#f0c674;
    cursor:default;
}

/* Toggle Switch */

.switch{
    position:relative;
    display:inline-block;
    width:55px;
    height:28px;
}

.switch input{
    opacity:0;
    width:0;
    height:0;
}

.slider{
    position:absolute;
    cursor:pointer;
    top:0;
    left:0;
    right:0;
    bottom:0;
    background:#ccc;
    border-radius:30px;
    transition:.4s;
}

.slider:before{
    position:absolute;
    content:"";
    height:22px;
    width:22px;
    left:3px;
    bottom:3px;
    background:white;
    border-radius:50%;
    transition:.4s;
}

input:checked + .slider{
    background:#e6a11b;
}

input:checked + .slider:before{
    transform:translateX(27px);
}

.setting-row{
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:15px;
}

/* Toast */

.toast{
    position:fixed;
    bottom:26px;
    right:26px;
    background:#1f2937;
    color:#fff;
    padding:14px 20px;
    border-radius:12px;
    font-size:14px;
    font-weight:600;
    display:flex;
    align-items:center;
    gap:10px;
    box-shadow:0 10px 30px rgba(0,0,0,0.2);
    transform:translateY(20px);
    opacity:0;
    pointer-events:none;
    transition:.25s ease;
    z-index:2000;
}

.toast.show{
    transform:translateY(0);
    opacity:1;
}

.toast i{
    color:#4ade80;
}

/* Responsive */
