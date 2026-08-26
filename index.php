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
            width: 32px;
            height: 32px;
            background: linear-gradient(135deg, var(--gold-accent), var(--gold-deep));
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: #fff;
        }

        .logo-text {
            font-weight: 700;
            font-size: 1.2rem;
            letter-spacing: 1px;
        }

        .logo-tagline {
            color: var(--text-gray);
            font-weight: 300;
            font-size: 0.95rem;
            margin-left: 5px;
        }

        nav {
            display: flex;
            align-items: center;
            gap: 30px;
        }

        nav a {
            color: var(--text-dark);
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            letter-spacing: 1px;
            opacity: 0.8;
            transition: opacity 0.3s;
        }

        nav a:hover {
            opacity: 1;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-left: 20px;
        }

        .icon-btn {
            background: none;
            border: none;
            color: var(--text-dark);
            cursor: pointer;
            opacity: 0.8;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .icon-btn:hover {
            opacity: 1;
        }

        .avatar {
            width: 32px;
            height: 32px;
            background-color: rgba(201, 162, 39, 0.25);
            border: 1px solid rgba(201, 162, 39, 0.45);
            border-radius: 50%;
        }

        /* --- Main Glass Container --- */
        main {
            flex-grow: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px 80px;
            max-width: 1440px;
            margin: 0 auto;
            width: 100%;
            box-sizing: border-box;
        }

        .glass-card {
            background: var(--glass-bg);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 60px;
            width: 100%;
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 40px;
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            box-shadow: 0 30px 70px rgba(20, 20, 15, 0.10);
        }

        /* --- Left Content Area --- */
        .content-left {
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .sub-headline {
            font-size: 2.2rem;
            font-weight: 400;
            letter-spacing: 1px;
            color: #3d3b30;
            margin-bottom: 15px;
            line-height: 1.2;
        }

        .main-headline {
            font-size: 3.5rem;
            font-weight: 800;
            letter-spacing: 2px;
            line-height: 1.1;
            margin-bottom: 30px;
        }

        .description-paragraph {
            font-size: 1.8rem;
            font-weight: 300;
            color: #4a483c;
            line-height: 1.4;
            margin-bottom: 40px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .description-paragraph span {
            display: block;
            margin-bottom: 15px;
        }

        .cta-btn {
            align-self: flex-start;
            background: linear-gradient(var(--gold-accent), var(--gold-deep));
            border: 1px solid var(--gold-deep);
            color: #ffffff;
            padding: 14px 28px;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            letter-spacing: 1px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: all 0.3s ease;
            backdrop-filter: blur(5px);
            text-decoration: none;
        }

        .cta-btn:hover {
            background: linear-gradient(var(--gold-deep), var(--gold-deep));
            border-color: var(--gold-deep);
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(201, 162, 39, 0.28);
        }

        /* Secondary button, same language as the main one but quieter.
           Used for the second door into the system. */
        .cta-row {
            display: flex;
            align-items: center;
            gap: 14px;
            flex-wrap: wrap;
        }

        .cta-btn.secondary {
            background: #ffffff;
            border-color: rgba(20, 20, 15, 0.15);
            color: var(--text-dark);
        }

        .cta-btn.secondary:hover {
            color: var(--gold-deep);
            border-color: var(--gold-accent);
            background: rgba(201, 162, 39, 0.08);
            box-shadow: none;
        }

        /* Greeting shown when somebody is already signed in */
        .signed-in-note {
            color: var(--text-gray);
            font-size: 0.9rem;
            font-weight: 300;
            letter-spacing: 0.5px;
            margin-bottom: 18px;
        }

        .signed-in-note strong {
            color: var(--gold-deep);
            font-weight: 600;
        }

        /* --- Right Illustration Area --- */
        .content-right {
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        /* Placeholder SVG styling mimicking the neon/glow line art */
        .illustration-svg {
            width: 100%;
            max-width: 420px;
            height: auto;
            filter: drop-shadow(0 4px 14px rgba(154, 123, 24, 0.22));
        }

        /* --- Footer --- */
        footer {
            padding: 30px 80px;
            max-width: 1440px;
            margin: 0 auto;
            width: 100%;
            box-sizing: border-box;
            color: var(--text-gray);
            font-size: 0.85rem;
            font-weight: 300;
            letter-spacing: 0.5px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        footer a {
            color: var(--text-gray);
            text-decoration: none;
            transition: color 0.3s;
        }

        footer a:hover {
            color: var(--gold-deep);
        }

        /* Responsive styling */
        @media (max-width: 1024px) {
            .glass-card {
                grid-template-columns: 1fr;
                padding: 40px;
            }
            .content-right {
                margin-top: 40px;
            }
            header, main, footer {
                padding: 20px 40px;
            }
        }

        @media (max-width: 720px) {
            header {
                flex-direction: column;
                gap: 20px;
                align-items: flex-start;
            }
            nav {
                gap: 18px;
                flex-wrap: wrap;
            }
