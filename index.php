<?php
/**
 * StockSync - Landing page
 *
 * This is the front door of the application. It is what somebody sees
 * before they sign in, and it sits at the project root so the plain
 * address http://localhost/stocksync/ opens it.
 *
 * It is session aware: if you are already signed in, the header and the
 * main button take you straight to your own dashboard instead of asking
 * you to log in again.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$currentUser = current_user();

// Where the buttons should point depends on who is looking at the page.
if ($currentUser) {
    $primaryLink  = is_manager()
        ? 'admin side/admin-dashboard.php'
        : 'staff side/dashboard.php';
    $primaryLabel = 'GO TO DASHBOARD';
} else {
    $primaryLink  = 'staff side/userlogin.php';
    $primaryLabel = 'DISCOVER STOCKSYNC';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StockSync - Universal Inventory System</title>
    <style>
        :root {
            /* Light theme: white page, black type, mustard accent */
            --bg-page:    #fbfbf9;   /* page background - near white */
            --text-dark:  #14140f;   /* main type - near black */
            --text-gray: #6b6a5e;        /* secondary type */
            --gold-accent: #c9a227;      /* mustard */
            --gold-deep: #9a7b18;        /* darker mustard, for text on white */
            --glass-bg: rgba(255, 255, 255, 0.72);
            --glass-border: rgba(201, 162, 39, 0.22);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--bg-page);
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow-x: hidden;
            /* The same blurry spheres, now a soft mustard wash on white */
            background-image:
                radial-gradient(circle at 80% 20%, rgba(201, 162, 39, 0.20) 0%, transparent 42%),
                radial-gradient(circle at 20% 80%, rgba(201, 162, 39, 0.16) 0%, transparent 52%),
                radial-gradient(circle at 50% 50%, rgba(201, 162, 39, 0.08) 0%, transparent 62%);
            background-attachment: fixed;
        }

        /* --- Header / Navigation --- */
        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 30px 80px;
            width: 100%;
            max-width: 1440px;
            margin: 0 auto;
            box-sizing: border-box;
        }

        .logo-area {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .logo-icon {
