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
    <title>IMS - Settings</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@2.44.0/tabler-icons.min.css">
    <style>
        :root {
            --gold: #F5A623;
            --gold-dark: #E0940F;
            --gold-light: #FDF1DA;
            --bg: #F7F8FA;
            --card: #FFFFFF;
            --border: #EAECEF;
            --text-primary: #1A1D23;
            --text-secondary: #6B7280;
            --text-muted: #9CA3AF;
            --green: #16A34A;
            --red: #DC2626;
            --sidebar-w: 250px;
            --radius: 12px;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background: var(--bg);
            color: var(--text-primary);
            
            min-height: 100vh;
        }

        /* ---------- Sidebar ---------- */
        .sidebar {
            width: var(--sidebar-w);
            background: var(--card);
            border-right: 1px solid var(--border);
            padding: 24px 16px;
            display: flex;
            flex-direction: column;
            position: sticky;
            top: 0;
            height: 100vh;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0 8px 24px;
        }

        .logo-icon {
            width: 36px;
            height: 36px;
            background: var(--gold);
            border-radius: 9px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 18px;
        }

        .logo-text h1 {
            font-size: 16px;
            font-weight: 700;
            line-height: 1.1;
        }

        .logo-text p {
            font-size: 11px;
            color: var(--text-muted);
        }

        .nav {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 12px;
            border-radius: 8px;
            text-decoration: none;
            color: var(--text-secondary);
            font-size: 14px;
            font-weight: 500;
            transition: background .15s, color .15s;
        }

        .nav a i {
            font-size: 18px;
            width: 18px;
            text-align: center;
        }

        .nav a:hover {
            background: var(--gold-light);
            color: var(--gold-dark);
        }

        .nav a.active {
            background: var(--gold);
            color: #fff;
        }

        .nav-divider {
            height: 1px;
            background: var(--border);
            margin: 16px 8px;
        }

        .logout {
            margin-top: auto;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 12px;
            border-radius: 8px;
            color: var(--text-secondary);
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
        }

        .logout:hover {
            background: var(--gold-light);
            color: var(--gold-dark);
        }

        /* ---------- Main ---------- */
        .main {
            flex: 1;
            padding: 24px 32px 40px;
            max-width: 1100px;
        }

        .header {
            display: flex;
            align-items: center;
            gap: 24px;
            margin-bottom: 28px;
        }

        .search {
            flex: 1;
            display: flex;
            align-items: center;
            gap: 10px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 10px 16px;
            color: var(--text-muted);
            font-size: 14px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .bell-wrap {
            position: relative;
        }

        .bell {
            position: relative;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--card);
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-secondary);
            font-size: 18px;
            cursor: pointer;
        }

        .bell:hover {
            background: var(--gold-light);
            color: var(--gold-dark);
        }

        .bell .badge {
            position: absolute;
            top: -4px;
            right: -4px;
            background: var(--gold);
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            border-radius: 50%;
            width: 17px;
            height: 17px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .bell .badge.hidden {
            display: none;
        }

        .notif-dropdown {
            position: absolute;
            top: 50px;
            right: 0;
            width: 320px;
            background: var(--card);
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: 0 12px 30px rgba(0, 0, 0, .12);
            opacity: 0;
            visibility: hidden;
            transform: translateY(-8px);
            transition: .18s;
            z-index: 50;
            overflow: hidden;
        }

        .notif-dropdown.open {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .notif-dropdown-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 14px 16px;
            border-bottom: 1px solid var(--border);
        }

        .notif-dropdown-head h4 {
            font-size: 14px;
            font-weight: 700;
        }

        .notif-dropdown-head button {
            background: none;
            border: none;
            color: var(--gold-dark);
            font-size: 12px;
            font-weight: 600;
