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
