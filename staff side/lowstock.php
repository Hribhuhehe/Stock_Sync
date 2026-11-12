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
<title>StockSync - Product Check</title>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>

*{
margin:0;
padding:0;
box-sizing:border-box;
font-family:'Segoe UI',sans-serif;
}

body{
background:#f5f7fb;
color:#333;
}

.container{
width:95%;
margin:auto;
padding:20px;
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

.logo{
display:flex;
align-items:center;
gap:15px;
}

.logo-icon{
width:55px;
height:55px;
background:#f4c20d;
color:white;
display:flex;
align-items:center;
justify-content:center;
border-radius:15px;
font-size:24px;
}

.logo h2{
color:#f4c20d;
}

.logo p{
font-size:13px;
color:#777;
}

.header-icons{
display:flex;
gap:20px;
font-size:20px;
}

/* TITLE */

.page-title{
margin-top:25px;
background:white;
padding:25px;
border-radius:20px;
box-shadow:0 2px 10px rgba(0,0,0,.05);
}

.page-title h1{
margin-bottom:10px;
}

/* FILTERS */

.filters{
margin-top:25px;
background:white;
padding:20px;
border-radius:20px;
display:flex;
flex-wrap:wrap;
gap:15px;
align-items:center;
box-shadow:0 2px 10px rgba(0,0,0,.05);
}

.filters input,
.filters select{
padding:12px;
border:1px solid #ddd;
border-radius:10px;
outline:none;
}

.filters input{
flex:1;
min-width:250px;
}

.btn{
padding:12px 20px;
border:none;
border-radius:10px;
cursor:pointer;
font-weight:600;
}

.export-btn{
background:#e5e7eb;
}

.add-btn{
background:#f4c20d;
}

/* TABLE */

.table-section{
margin-top:25px;
background:white;
padding:20px;
border-radius:20px;
box-shadow:0 2px 10px rgba(0,0,0,.05);
overflow-x:auto;
}

table{
width:100%;
border-collapse:collapse;
}

th{
background:#fff8df;
padding:15px;
text-align:left;
}

td{
padding:15px;
border-bottom:1px solid #eee;
}

/* STATUS */

.available{
background:#dcfce7;
color:#15803d;
padding:6px 12px;
border-radius:20px;
font-size:13px;
}

.low-stock{
background:#fee2e2;
