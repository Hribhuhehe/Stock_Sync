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
    background:#f5f6fa;
    color:#333;
}

.container{
    width:95%;
    margin:auto;
    padding:20px;
}

/* NAVBAR */

.navbar{
    background:#fff;
    padding:20px 30px;
    border-radius:20px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    box-shadow:0 2px 10px rgba(0,0,0,0.05);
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
    border-radius:15px;
    display:flex;
    justify-content:center;
    align-items:center;
    color:#fff;
    font-size:24px;
}

.logo h2{
    color:#f4c20d;
}

.logo p{
    color:#777;
    font-size:14px;
}

.search{
    position:relative;
    width:400px;
}

.search input{
    width:100%;
    padding:14px 20px 14px 45px;
    border:1px solid #ddd;
    border-radius:12px;
    outline:none;
}
