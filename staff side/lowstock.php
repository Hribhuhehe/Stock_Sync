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
