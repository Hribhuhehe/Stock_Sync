<?php
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// Any signed-in user may open this page.
require_login('userlogin.php');

$currentUser = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="api-base" content="../api/">
<title>StockSync Notifications</title>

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
color:#333;
}

.container{
width:95%;
margin:auto;
padding:25px;
}

/* HEADER */

.header{
background:#fff;
padding:20px 30px;
border-radius:20px;
display:flex;
justify-content:space-between;
align-items:center;
box-shadow:0 2px 10px rgba(0,0,0,.05);
}

.header h1{
font-size:30px;
}

.notification-count{
background:#f4c20d;
color:#fff;
padding:8px 14px;
border-radius:50px;
font-weight:bold;
}

/* FILTERS */

.filters{
margin-top:25px;
display:flex;
gap:15px;
flex-wrap:wrap;
}

.filter-btn{
padding:12px 20px;
border:none;
border-radius:12px;
background:#fff;
cursor:pointer;
font-weight:600;
box-shadow:0 2px 8px rgba(0,0,0,.05);
}

.filter-btn.active{
background:#f4c20d;
color:#fff;
}

/* NOTIFICATION CARDS */

.notifications{
