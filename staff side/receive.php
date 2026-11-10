<?php
require_once '../includes/auth.php';
require_once '../includes/helpers.php';

// Any signed-in member of staff may receive a delivery.
require_login('userlogin.php');

$currentUser = current_user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="api-base" content="../api/">
<title>StockSync - Receive Product</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
    *{ box-sizing:border-box; margin:0; padding:0; }
    body{ background:var(--bg); }

    .delivery-card{
        background:var(--card);
        border:1px solid var(--border);
        border-radius:var(--radius);
        padding:20px;
        margin-bottom:16px;
    }
    .delivery-head{
        display:flex;
        align-items:center;
        justify-content:space-between;
        gap:14px;
        flex-wrap:wrap;
        margin-bottom:14px;
    }
    .delivery-head h3{ font-size:16px; margin:0; }
    .delivery-head .meta{ font-size:13px; color:var(--text-secondary); margin-top:3px; }

    .lines{ border-top:1px solid var(--border); }
    .line{
        display:grid;
        grid-template-columns:1fr 110px 110px;
        gap:12px;
        align-items:center;
        padding:11px 0;
        border-bottom:1px solid var(--border);
        font-size:14px;
    }
    .line:last-child{ border-bottom:none; }
    .line .name{ font-weight:600; }
    .line .sub{ font-size:12px; color:var(--text-muted); }
    .line .label{ font-size:12px; color:var(--text-muted); display:block; margin-bottom:3px; }
    .line input{
        width:100%;
        padding:8px 10px;
        border:1px solid var(--border);
        border-radius:8px;
        font-size:14px;
        font-family:inherit;
        text-align:center;
        outline:none;
    }
    .line input:focus{ border-color:var(--gold); }
    .line-head{
        display:grid;
        grid-template-columns:1fr 110px 110px;
        gap:12px;
        padding:0 0 8px;
        font-size:12px;
        color:var(--text-muted);
        font-weight:600;
    }

    .delivery-actions{
        display:flex;
        gap:10px;
        justify-content:flex-end;
        margin-top:16px;
        padding-top:16px;
        border-top:1px solid var(--border);
    }

    @media(max-width:640px){
        .line, .line-head{ grid-template-columns:1fr 80px 80px; }
    }
</style>
</head>
<body>

