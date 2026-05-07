<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$pdo = db();
$code = trim($_GET['code'] ?? '');

$stmt = $pdo->prepare(
    "SELECT
        res.reservation_code,
        res.customer_name,
        res.customer_email,
        res.customer_phone,
        res.check_in_date,
        res.check_out_date,
        res.guests,
        rm.room_number,
        rt.type_name,
        pay.amount,
        pm.method_name,
        pay.payment_reference,
        pay.paid_at
     FROM reservations res
     INNER JOIN rooms rm ON rm.id = res.room_id
     INNER JOIN room_types rt ON rt.id = rm.room_type_id
     LEFT JOIN payments pay ON pay.reservation_id = res.id
     LEFT JOIN payment_methods pm ON pm.id = pay.payment_method_id
     WHERE res.reservation_code = :code
     LIMIT 1"
);
$stmt->execute(['code' => $code]);
$receipt = $stmt->fetch();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reservation Receipt | Nature Crown Badsbro</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;700&family=Playfair+Display:ital,wght@0,600;1,600&display=swap');

        :root {
            --dark: #080a0b;
            --dark-accent: #111517;
            --mint: #90C1A1;
            --border: rgba(255, 255, 255, 0.08);
            --text-muted: #8a9ea0;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background-color: var(--dark);
            color: #eef2f3;
            font-family: 'Plus Jakarta Sans', sans-serif;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 20px;
        }

        .receipt-container {
            width: 100%;
            max-width: 650px;
            background: var(--dark-accent);
            border: 1px solid var(--border);
            padding: 50px;
            position: relative;
            box-shadow: 0 30px 60px rgba(0,0,0,0.5);
        }

        /* Luxury Watermark */
        .receipt-container::before {
            content: 'PAID';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-30deg);
            font-size: 8rem;
            font-weight: 900;
            color: rgba(144, 193, 161, 0.03);
            pointer-events: none;
            letter-spacing: 20px;
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
            border-bottom: 1px dashed var(--border);
            padding-bottom: 30px;
        }

        .header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            letter-spacing: 4px;
            color: var(--mint);
            text-transform: uppercase;
        }

        .header p {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: var(--text-muted);
            margin-top: 10px;
        }

        .receipt-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 40px;
        }

        .info-group label {
            display: block;
            font-size: 0.6rem;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--mint);
            margin-bottom: 5px;
        }

        .info-group p {
            font-size: 0.95rem;
            font-weight: 500;
        }

        .divider {
            height: 1px;
            background: var(--border);
            margin: 20px 0;
        }

        .amount-section {
            background: rgba(255,255,255,0.02);
            padding: 30px;
            margin-top: 20px;
            border-radius: 4px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .amount-section h2 {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: var(--text-muted);
        }

        .price {
            font-family: 'Playfair Display', serif;
            font-size: 1.8rem;
            color: var(--mint);
        }

        .actions {
            margin-top: 50px;
            display: flex;
            gap: 20px;
            justify-content: center;
        }

        .btn-print {
            background: var(--mint);
            color: var(--dark);
            border: none;
            padding: 14px 30px;
            font-size: 0.7rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 2px;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-print:hover {
            background: #fff;
            transform: translateY(-2px);
        }

        .nav-link {
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            display: flex;
            align-items: center;
            transition: 0.3s;
        }

        .nav-link:hover { color: #fff; }

        .alert-error {
            text-align: center;
            color: #ff5e57;
            padding: 20px;
            border: 1px solid rgba(255, 94, 87, 0.2);
        }

        /* Printing Adjustments */
        @media print {
            body { background: white; color: black; }
            .receipt-container { 
                box-shadow: none; 
                border: 1px solid #eee; 
                max-width: 100%;
                padding: 20px;
            }
            .actions, .nav-link, .topbar { display: none; }
            .receipt-container::before { color: rgba(0,0,0,0.05); }
            .price, .header h1, .info-group label { color: #000 !important; }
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

        .brand:hover { opacity: 0.8; }

        .top-links { display: flex; }
    </style>
</head>
<body>

    <header class="topbar">
        <div class="container topbar-inner">
            <a href="index.php" class="brand">Nature Crown</a>
        </div>
    </header>

    <main class="receipt-container" style="margin-top: 80px;">
        <?php if (!$receipt): ?>
            <div class="header">
                <h1>Error</h1>
            </div>
            <p class="alert-error">Receipt not found. Please verify your reservation code.</p>
            <div class="actions">
                <a class="nav-link" href="index.php">Return to Homepage</a>
            </div>
        <?php else: ?>
            <header class="header">
                <h1>Nature Crown</h1>
                <p>Official Transaction Receipt</p>
            </header>

            <div class="receipt-grid">
                <div class="info-group">
                    <label>Reservation Code</label>
                    <p><?= htmlspecialchars($receipt['reservation_code']) ?></p>
                </div>
                <div class="info-group">
                    <label>Guest Name</label>
                    <p><?= htmlspecialchars($receipt['customer_name']) ?></p>
                </div>
                <div class="info-group">
                    <label>Email Address</label>
                    <p><?= htmlspecialchars($receipt['customer_email']) ?></p>
                </div>
                <div class="info-group">
                    <label>Phone</label>
                    <p><?= htmlspecialchars($receipt['customer_phone']) ?></p>
                </div>
            </div>

            <div class="divider"></div>

            <div class="receipt-grid">
                <div class="info-group">
                    <label>Unit Assigned</label>
                    <p>Unit <?= htmlspecialchars($receipt['room_number']) ?> (<?= htmlspecialchars($receipt['type_name']) ?>)</p>
                </div>
                <div class="info-group">
                    <label>Stay Duration</label>
                    <p><?= htmlspecialchars($receipt['check_in_date']) ?> — <?= htmlspecialchars($receipt['check_out_date']) ?></p>
                </div>
                <div class="info-group">
                    <label>Guests</label>
                    <p><?= (int)$receipt['guests'] ?> Persons</p>
                </div>
                <div class="info-group">
                    <label>Payment Method</label>
                    <p><?= htmlspecialchars((string)$receipt['method_name'] ?: 'Pending') ?></p>
                </div>
            </div>

            <div class="amount-section">
                <div>
                    <h2>Total Amount Paid</h2>
                    <span style="font-size: 0.6rem; color: var(--text-muted);">Ref: <?= htmlspecialchars((string)$receipt['payment_reference'] ?: 'N/A') ?></span>
                </div>
                <div class="price">
                    PHP <?= number_format((float)$receipt['amount'], 2) ?>
                </div>
            </div>

            <div class="actions">
                <button class="btn-print" onclick="window.print()">Print Document</button>
                <a class="nav-link" href="index.php">Back to Home</a>
            </div>
        <?php endif; ?>
    </main>

</body>
</html>