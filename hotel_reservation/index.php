<?php
declare(strict_types=1);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nature Crown Badsbro | Online Booking</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,700;1,400&display=swap');

        :root {
            --dark: #080a0b;
            --mint: #90C1A1;
            --mint-glow: rgba(144, 193, 161, 0.2);
            --border: rgba(255, 255, 255, 0.08);
            --text-muted: #8a9ea0;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background-color: var(--dark);
            color: #eef2f3;
            font-family: 'Plus Jakarta Sans', sans-serif;
            overflow-x: hidden;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* --- NAVIGATION --- */
        .topbar {
            position: fixed;
            top: 0;
            width: 100%;
            z-index: 1000;
            background: linear-gradient(to bottom, rgba(8,10,11,0.9), transparent);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid var(--border);
            padding: 20px 0;
        }

        .container { max-width: 1300px; margin: 0 auto; padding: 0 40px; }
        .topbar-inner { display: flex; justify-content: space-between; align-items: center; }

        .brand { 
            font-family: 'Playfair Display', serif; 
            color: #fff; 
            text-decoration: none; 
            letter-spacing: 5px; 
            font-weight: 700; 
            font-size: 1.1rem;
            text-transform: uppercase;
        }

        .nav-link { 
            color: #fff; 
            text-decoration: none; 
            font-size: 0.65rem; 
            text-transform: uppercase; 
            letter-spacing: 2px; 
            margin-left: 30px; 
            transition: 0.4s; 
            font-weight: 600;
            opacity: 0.7;
        }
        .nav-link:hover { opacity: 1; color: var(--mint); }

        /* --- ADVANCED HERO SECTION --- */
        .hero-page {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            position: relative;
            padding-top: 80px;
            overflow: hidden;
        }

        /* The Background Image with a Ken Burns effect */
        .hero-bg {
            position: absolute;
            top: 0;
            right: 0;
            width: 60%;
            height: 100%;
            background-image: url('https://badsbrotelsuites.com/wp-content/uploads/2025/03/IMG_3357-a.jpg');
            background-size: cover;
            background-position: center;
            z-index: -1;
            mask-image: linear-gradient(to left, black 70%, transparent 100%);
            -webkit-mask-image: linear-gradient(to left, black 70%, transparent 100%);
            animation: zoomEffect 20s infinite alternate;
        }

        @keyframes zoomEffect {
            from { transform: scale(1); }
            to { transform: scale(1.1); }
        }

        .hero-card {
            max-width: 650px;
            padding: 40px 0;
            z-index: 10;
        }

        .eyebrow {
            color: var(--mint);
            font-weight: 700;
            letter-spacing: 6px;
            font-size: 0.7rem;
            margin-bottom: 20px;
            display: block;
            position: relative;
            padding-left: 50px;
        }

        .eyebrow::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            width: 35px;
            height: 1px;
            background: var(--mint);
        }

        h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(3rem, 7vw, 5rem);
            line-height: 1.1;
            margin-bottom: 30px;
            font-weight: 400;
            letter-spacing: -1px;
        }

        .lead {
            font-size: 1.1rem;
            color: var(--text-muted);
            margin-bottom: 45px;
            max-width: 500px;
            line-height: 1.8;
            font-weight: 300;
        }

        /* --- BUTTON DESIGN --- */
        .btn-primary {
            display: inline-block;
            background: var(--mint);
            color: var(--dark);
            text-decoration: none;
            font-size: 0.75rem;
            font-weight: 800;
            padding: 20px 45px;
            text-transform: uppercase;
            letter-spacing: 3px;
            transition: 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
            border: 1px solid var(--mint);
            box-shadow: 0 10px 30px var(--mint-glow);
        }

        .btn-primary:hover {
            background: transparent;
            color: #fff;
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.4);
            border-color: #fff;
        }

        /* Decorative Elements */
        .scroll-hint {
            position: absolute;
            bottom: 40px;
            left: 40px;
            font-size: 0.6rem;
            letter-spacing: 4px;
            text-transform: uppercase;
            color: var(--text-muted);
            writing-mode: vertical-rl;
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .scroll-hint::after {
            content: '';
            width: 1px;
            height: 60px;
            background: var(--border);
        }

        @media (max-width: 900px) {
            .hero-bg { width: 100%; opacity: 0.4; mask-image: none; }
            .hero-card { text-align: center; margin: 0 auto; }
            .eyebrow { padding-left: 0; }
            .eyebrow::before { display: none; }
            .top-links { display: none; } /* Could add a hamburger menu here later */
        }
    </style>
</head>
<body>

    <header class="topbar">
        <div class="container topbar-inner">
            <a href="index.php" class="brand">Nature Crown</a>
            <nav class="top-links">
                <a class="nav-link" href="rooms.php">Suites</a>
                <a class="nav-link" href="booking.php">Reserve</a>
                <a class="nav-link" href="customer_login.php">Member Access</a>
                <a class="nav-link" href="login.php">Administration</a>
            </nav>
        </div>
    </header>

    <div class="hero-bg"></div>

    <main class="container hero-page">
        <section class="hero-card">
            <span class="eyebrow">ONLINE BOOKING & RESERVATION</span>
            <h1>Sanctuary of <br><em>Modern Luxury</em></h1>
            <p class="lead">
                Experience seamless luxury. Book premium rooms and reserve curated event spaces for your most significant celebrations in one integrated system.
            </p>
            <a class="btn-primary" href="rooms.php">Begin Your Journey</a>
        </section>
    </main>

    <div class="scroll-hint">
        Scroll To Explore
    </div>

</body>
</html>