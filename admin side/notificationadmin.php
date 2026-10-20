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
