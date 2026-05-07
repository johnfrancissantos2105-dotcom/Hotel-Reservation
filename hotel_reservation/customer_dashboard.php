<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
requireLogin(['customer']);

$pdo = db();
$user = currentUser();
$actionMessage = null;
$actionError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_cancel'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $actionError = 'Invalid form token.';
    } else {
        $reservationId = (int)($_POST['reservation_id'] ?? 0);
        if ($reservationId <= 0) {
            $actionError = 'Invalid reservation request.';
        } else {
            $updateStmt = $pdo->prepare(
                "UPDATE reservations
                 SET cancellation_requested = 1
                 WHERE id = :reservation_id
                   AND user_id = :user_id
                   AND reservation_status IN ('pending', 'confirmed')"
            );
            $updateStmt->execute([
                'reservation_id' => $reservationId,
                'user_id' => (int)$user['id'],
            ]);
            if ($updateStmt->rowCount() > 0) {
                recordAuditLog(
                    $pdo,
                    $user,
                    'cancellation_requested',
                    'Reservation ID ' . $reservationId . ' cancellation requested'
                );
                $actionMessage = 'Cancellation request sent to admin.';
            } else {
                $actionError = 'Unable to request cancellation for this booking.';
            }
        }
    }
}

$bookingsStmt = $pdo->prepare(
    "SELECT
        res.id,
        res.reservation_code,
        res.check_in_date,
        res.check_out_date,
        res.guests,
        res.reservation_status,
        res.cancellation_requested,
        rm.room_number,
        rt.type_name
     FROM reservations res
     INNER JOIN rooms rm ON rm.id = res.room_id
     INNER JOIN room_types rt ON rt.id = rm.room_type_id
     WHERE res.user_id = :user_id
     ORDER BY res.created_at DESC"
);
$bookingsStmt->execute(['user_id' => (int)$user['id']]);
$bookings = $bookingsStmt->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings | Nature Crown Hotel</title>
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

        .top-links { display: flex; }

        /* --- PAGE CONTENT --- */
        main {
            margin-top: 100px;
            padding: 60px 0;
            flex: 1;
        }

        /* Hero Section */
        .hero-section {
            position: relative;
            height: 45vh;
            background: #000;
            margin: -100px 0 60px -40px;
            width: calc(100% + 80px);
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        .hero-bg {
            position: absolute;
            inset: 0;
            animation: zoomEffect 20s infinite alternate;
        }

        .hero-bg:nth-child(1) {
            background-image: url('https://badsbrotelsuites.com/wp-content/uploads/2024/07/Lotus-Poolbar-8.jpg');
            background-size: cover;
            background-position: center;
            opacity: 0;
            animation-delay: 0s;
        }

        .hero-bg:nth-child(2) {
            background-image: url('https://badsbrotelsuites.com/wp-content/uploads/2024/07/Lotus-Poolbar-12.jpg');
            background-size: cover;
            background-position: center;
            opacity: 0;
            animation-delay: 10s;
        }

        @keyframes zoomEffect {
            from { transform: scale(1); opacity: 1; }
            50% { opacity: 1; }
            to { transform: scale(1.05); opacity: 0; }
        }

        .hero-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(to bottom, rgba(8,10,11,0.3), rgba(8,10,11,0.9));
            z-index: 5;
        }

        .hero-content {
            position: relative;
            z-index: 10;
            color: #fff;
        }

        .hero-content h1 {
            font-family: 'Playfair Display', serif;
            font-size: 2.5rem;
            margin-bottom: 10px;
            font-weight: 400;
        }

        .hero-content p {
            color: var(--text-muted);
            font-size: 1rem;
        }

        /* Card styling */
        .card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(10px);
        }

        h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.2rem;
            margin-bottom: 10px;
            color: #fff;
            font-weight: 400;
            letter-spacing: -0.5px;
        }

        .muted {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin-bottom: 25px;
        }

        /* Alert messages */
        .alert-success {
            background: rgba(144, 193, 161, 0.15);
            border: 1px solid var(--mint);
            color: var(--mint);
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }

        .alert-error {
            background: rgba(220, 100, 100, 0.15);
            border: 1px solid #dc6464;
            color: #ff9999;
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.9rem;
        }

        /* Table styling */
        .table-wrap {
            overflow-x: auto;
            margin-top: 30px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        thead {
            background: rgba(144, 193, 161, 0.08);
            border-bottom: 2px solid var(--border);
        }

        th {
            padding: 15px 12px;
            text-align: left;
            color: var(--mint);
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            font-size: 0.75rem;
        }

        td {
            padding: 15px 12px;
            border-bottom: 1px solid var(--border);
            color: #eef2f3;
        }

        tbody tr {
            transition: 0.3s;
        }

        tbody tr:hover {
            background: rgba(144, 193, 161, 0.05);
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        /* Button styling */
        .btn-small {
            display: inline-block;
            background: var(--mint);
            color: var(--dark);
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 700;
            cursor: pointer;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
            box-shadow: 0 4px 15px var(--mint-glow);
        }

        .btn-small:hover {
            background: transparent;
            color: var(--mint);
            border: 1px solid var(--mint);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px var(--mint-glow);
        }

        .inline-form {
            display: inline;
        }

        @media (max-width: 900px) {
            .container { padding: 0 20px; }
            
            h2 { font-size: 1.8rem; }
            
            .card { padding: 20px; }
            
            th, td { padding: 12px 8px; }
            
            .nav-link { margin-left: 15px; font-size: 0.6rem; }
            
            main { margin-top: 80px; }
        }

        @media (max-width: 600px) {
            .topbar { padding: 15px 0; }
            
            .top-links { display: none; }
            
            .container { padding: 0 15px; }
            
            h2 { font-size: 1.5rem; }
            
            .card { padding: 15px; }
            
            th, td { padding: 10px 5px; font-size: 0.8rem; }
            
            .btn-small { padding: 6px 12px; font-size: 0.65rem; }
        }
    </style>
</head>
<body>
    <header class="topbar">
        <div class="container topbar-inner">
            <a href="index.php" class="brand">Nature Crown</a>
            <nav class="top-links">
                <a class="nav-link" href="rooms.php">View Suites</a>
                <a class="nav-link" href="booking.php">Make Reservation</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <div class="hero-section">
        <div class="hero-bg"></div>
        <div class="hero-bg"></div>
        <div class="hero-overlay"></div>
        <div class="hero-content">
            <h1>My Reservations</h1>
            <p>Manage your bookings</p>
        </div>
    </div>

    <main class="container">
        <section class="card">
            <h2>Welcome, <?= htmlspecialchars($user['full_name']) ?></h2>
            <p class="muted">Your reservations are listed below.</p>
            <?php if ($actionMessage !== null): ?><p class="alert-success"><?= htmlspecialchars($actionMessage) ?></p><?php endif; ?>
            <?php if ($actionError !== null): ?><p class="alert-error"><?= htmlspecialchars($actionError) ?></p><?php endif; ?>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Code</th><th>Room</th><th>Dates</th><th>Guests</th><th>Status</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php if (!$bookings): ?>
                            <tr><td colspan="6">No bookings yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($bookings as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['reservation_code']) ?></td>
                                    <td>Room <?= htmlspecialchars($row['room_number']) ?> (<?= htmlspecialchars($row['type_name']) ?>)</td>
                                    <td><?= htmlspecialchars($row['check_in_date']) ?> to <?= htmlspecialchars($row['check_out_date']) ?></td>
                                    <td><?= (int)$row['guests'] ?></td>
                                    <td><?= htmlspecialchars(ucfirst($row['reservation_status'])) ?></td>
                                    <td>
                                        <?php if ((int)$row['cancellation_requested'] === 1): ?>
                                            <span class="muted">Cancellation requested</span>
                                        <?php elseif ($row['reservation_status'] === 'cancelled'): ?>
                                            <span class="muted">Cancelled</span>
                                        <?php else: ?>
                                            <form method="post" class="inline-form">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                                                <input type="hidden" name="request_cancel" value="1">
                                                <input type="hidden" name="reservation_id" value="<?= (int)$row['id'] ?>">
                                                <button type="submit" class="btn-small">Request Cancel</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</body>
</html>

