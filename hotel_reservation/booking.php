<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

$pdo = db();
$errors = [];
$successMessage = null;
$selectedRoomId = isset($_GET['room_id']) ? (int)$_GET['room_id'] : 0;
$user = currentUser();

// --- DATA FETCHING (ORIGINAL) ---
$rooms = $pdo->query(
    "SELECT r.id, r.room_number, r.status, rt.type_name, rt.base_price, rt.capacity, f.floor_number
     FROM rooms r
     INNER JOIN room_types rt ON rt.id = r.room_type_id
     INNER JOIN floors f ON f.id = r.floor_id
     WHERE r.status = 'available'
     ORDER BY f.floor_number, r.room_number"
)->fetchAll();

$amenities = $pdo->query(
    "SELECT id, amenity_name, category
     FROM amenities
     WHERE status = 'available'
     ORDER BY category, amenity_name"
)->fetchAll();

$paymentMethods = $pdo->query(
    "SELECT id, method_name FROM payment_methods WHERE is_active = 1 ORDER BY method_name"
)->fetchAll();

// --- CALENDAR LOGIC (ORIGINAL) ---
$calendarMonth = (string)($_GET['month'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-\d{2}$/', $calendarMonth)) { $calendarMonth = date('Y-m'); }
$monthStart = DateTimeImmutable::createFromFormat('Y-m-d', $calendarMonth . '-01');
if (!$monthStart) { $monthStart = new DateTimeImmutable(date('Y-m-01')); }
$monthEnd = $monthStart->modify('last day of this month');
$daysInMonth = (int)$monthStart->format('t');

$monthBookingsStmt = $pdo->prepare(
    "SELECT rm.room_number, res.check_in_date, res.check_out_date
     FROM reservations res
     INNER JOIN rooms rm ON rm.id = res.room_id
     WHERE res.reservation_status IN ('pending', 'confirmed')
       AND res.check_in_date <= :month_end
       AND res.check_out_date >= :month_start"
);
$monthBookingsStmt->execute(['month_start' => $monthStart->format('Y-m-d'), 'month_end' => $monthEnd->format('Y-m-d')]);
$monthBookings = $monthBookingsStmt->fetchAll();

$calendarMap = [];
for ($day = 1; $day <= $daysInMonth; $day++) { $calendarMap[$day] = []; }
foreach ($monthBookings as $booking) {
    $start = new DateTimeImmutable((string)$booking['check_in_date']);
    $end = new DateTimeImmutable((string)$booking['check_out_date']);
    for ($current = $start; $current <= $end; $current = $current->modify('+1 day')) {
        if ($current < $monthStart || $current > $monthEnd) continue;
        $dayNum = (int)$current->format('j');
        $calendarMap[$dayNum][] = (string)$booking['room_number'];
    }
}

// --- FORM HANDLING (ORIGINAL) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) { $errors[] = 'Invalid token. Refresh.'; }

    $customerName = trim($_POST['customer_name'] ?? '');
    $customerEmail = trim($_POST['customer_email'] ?? '');
    $customerPhone = trim($_POST['customer_phone'] ?? '');
    $roomId = (int)($_POST['room_id'] ?? 0);
    $checkInDate = trim($_POST['check_in_date'] ?? '');
    $checkOutDate = trim($_POST['check_out_date'] ?? '');
    $guests = (int)($_POST['guests'] ?? 1);
    $paymentMethodId = (int)($_POST['payment_method_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    $paymentReference = trim($_POST['payment_reference'] ?? '');
    $specialRequest = trim($_POST['special_request'] ?? '');
    $selectedAmenities = $_POST['amenities'] ?? [];

    if (!$errors) {
        $reservationCode = 'RES-' . strtoupper(bin2hex(random_bytes(4)));
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare("INSERT INTO reservations (reservation_code, customer_name, customer_email, customer_phone, room_id, user_id, check_in_date, check_out_date, guests, special_request, reservation_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'confirmed')");
            $stmt->execute([$reservationCode, $customerName, $customerEmail, $customerPhone, $roomId, $user['id'] ?? null, $checkInDate, $checkOutDate, $guests, $specialRequest]);
            $resId = (int)$pdo->lastInsertId();

            if (!empty($selectedAmenities)) {
                $aStmt = $pdo->prepare("INSERT INTO reservation_amenities (reservation_id, amenity_id) VALUES (?, ?)");
                foreach ($selectedAmenities as $aid) { $aStmt->execute([$resId, (int)$aid]); }
            }

            $pStmt = $pdo->prepare("INSERT INTO payments (reservation_id, payment_method_id, amount, payment_reference, payment_status, paid_at) VALUES (?, ?, ?, ?, 'paid', NOW())");
            $pStmt->execute([$resId, $paymentMethodId, $amount, $paymentReference]);

            $pdo->query("UPDATE rooms SET status = 'occupied' WHERE id = $roomId");
            $pdo->commit();
            header('Location: receipt.php?code=' . $reservationCode);
            exit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            $errors[] = 'Error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nature Crown | Reservation</title>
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
            min-height: 100vh;
            display: flex;
            overflow: hidden; /* Prevents double scrollbars */
        }

        /* --- FIXED NAVIGATION --- */
        .topbar {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 2000;
            background: rgba(8, 10, 11, 0.9);
            backdrop-filter: blur(15px);
            border-bottom: 1px solid var(--border);
            padding: 15px 0;
        }

        .container { max-width: 1300px; margin: 0 auto; padding: 0 40px; }
        .topbar-inner { display: flex; justify-content: space-between; align-items: center; }

        .brand { 
            font-family: 'Playfair Display', serif; 
            color: #fff; 
            text-decoration: none; 
            letter-spacing: 5px; 
            font-weight: 700; 
            font-size: 1rem;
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

        /* --- SPLIT LAYOUT --- */
        .visual-side {
            flex: 1;
            position: relative;
            height: 100vh;
            background: #000;
            display: none;
            overflow: hidden;
            z-index: 10;
        }

        @media (min-width: 1024px) { .visual-side { display: block; } }

        /* SLIDER LOGIC */
        .slider-wrapper { position: absolute; inset: 0; }
        .slide {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center;
            opacity: 0;
            animation: imageFade 12s infinite ease-in-out;
            filter: brightness(0.4);
        }

        /* Updated with your provided images */
        .slide:nth-child(1) { background-image: url('https://badsbrotelsuites.com/wp-content/uploads/2024/07/Lotus-Poolbar-8.jpg'); animation-delay: 0s; }
        .slide:nth-child(2) { background-image: url('https://badsbrotelsuites.com/wp-content/uploads/2025/03/IMG_3357-a.jpg'); animation-delay: 6s; }

        @keyframes imageFade {
            0%, 100% { opacity: 0; }
            10%, 50% { opacity: 1; }
            60% { opacity: 0; }
        }

        .visual-overlay {
            position: absolute;
            inset: 0;
            z-index: 20;
            background: linear-gradient(75deg, rgba(8,10,11,1) 0%, rgba(8,10,11,0) 70%);
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 10%;
        }

        .visual-overlay h2 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(2rem, 4vw, 3rem);
            font-style: italic;
            line-height: 1.1;
            color: #fff;
        }

        /* --- FORM SIDE --- */
        .form-side {
            flex: 1.3;
            height: 100vh;
            padding: 120px 60px 60px; /* Top padding ensures space for Nav */
            background: var(--dark);
            overflow-y: auto;
            position: relative;
            z-index: 5;
        }

        h1 { 
            font-family: 'Playfair Display', serif;
            font-size: 2rem; 
            margin-bottom: 10px; 
            font-weight: 400;
            color: #fff;
        }
        .subtitle { color: var(--text-muted); font-size: 0.85rem; margin-bottom: 40px; }

        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .field { margin-bottom: 20px; }

        label {
            display: block;
            color: var(--mint);
            font-size: 0.65rem;
            text-transform: uppercase;
            letter-spacing: 2px;
            margin-bottom: 8px;
            font-weight: 600;
        }

        input, select, textarea {
            width: 100%;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid var(--border);
            padding: 14px;
            color: #eef2f3;
            font-family: inherit;
            transition: 0.3s;
            border-radius: 4px;
        }

        input:focus, select:focus {
            border-color: var(--mint);
            outline: none;
            background: rgba(144, 193, 161, 0.08);
        }

        /* Checkbox Styling */
        .checkbox-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 10px;
            margin: 10px 0 30px;
        }

        .check-item {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid var(--border);
            padding: 10px;
            display: flex;
            align-items: center;
            cursor: pointer;
            font-size: 0.8rem;
            border-radius: 4px;
        }
        .check-item input { width: auto; margin-right: 10px; }

        .btn-pay {
            width: 100%;
            background: var(--mint);
            color: var(--dark);
            border: none;
            padding: 18px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
            cursor: pointer;
            font-size: 0.75rem;
            border-radius: 4px;
            transition: 0.3s;
        }
        .btn-pay:hover { background: #fff; transform: translateY(-2px); }

        /* Calendar */
        .cal-section { margin-top: 40px; border-top: 1px solid var(--border); padding-top: 30px; }
        .cal-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(50px, 1fr)); gap: 8px; margin-top: 15px; }
        .cal-day { padding: 8px; text-align: center; border: 1px solid var(--border); font-size: 0.7rem; border-radius: 4px; }
        .busy { background: rgba(220, 100, 100, 0.1); color: #ff9999; border-color: rgba(220, 100, 100, 0.3); }
        .free { background: rgba(144, 193, 161, 0.05); color: var(--mint); border-color: rgba(144, 193, 161, 0.3); }

        @media (max-width: 1023px) {
            .grid { grid-template-columns: 1fr; }
            .form-side { padding: 100px 20px 40px; }
        }
    </style>
</head>
<body>

    <header class="topbar">
        <div class="container topbar-inner">
            <a href="index.php" class="brand">Nature Crown</a>
            <nav class="top-links">
                <a class="nav-link" href="rooms.php">View Suites</a>
                <a class="nav-link" href="customer_login.php">My Account</a>
            </nav>
        </div>
    </header>

    <aside class="visual-side">
        <div class="slider-wrapper">
            <div class="slide"></div>
            <div class="slide"></div>
        </div>
        <div class="visual-overlay">
            <span style="color: var(--mint); letter-spacing: 4px; font-size: 0.65rem; text-transform: uppercase; margin-bottom: 10px; display: block;">The Premier Smart Hotel</span>
            <h2>Nature Crown<br>Badsbro Suites</h2>
        </div>
    </aside>

    <main class="form-side">
        <h1>Complete Reservation</h1>
        <p class="subtitle">Enter your details to finalize your stay in Zamboanga.</p>

        <?php if ($errors): ?>
            <div style="background:rgba(220,100,100,0.15); color:#ff9999; padding:15px; margin-bottom:20px; border-radius:4px; font-size:0.8rem;">
                <?php foreach ($errors as $e) echo "• " . htmlspecialchars($e) . "<br>"; ?>
            </div>
        <?php endif; ?>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
            
            <div class="grid">
                <div class="field">
                    <label>Guest Name</label>
                    <input type="text" name="customer_name" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" required>
                </div>
                <div class="field">
                    <label>Phone Number</label>
                    <input type="text" name="customer_phone" required>
                </div>
            </div>

            <div class="grid">
                <div class="field">
                    <label>Email Address</label>
                    <input type="email" name="customer_email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
                </div>
                <div class="field">
                    <label>Number of Guests</label>
                    <input type="number" name="guests" value="1" min="1" required>
                </div>
            </div>

            <div class="field">
                <label>Select Your Room</label>
                <select name="room_id" id="room" required>
                    <option value="">-- Choose a room --</option>
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?= $r['id'] ?>" data-price="<?= $r['base_price'] ?>" <?= $selectedRoomId == $r['id'] ? 'selected' : '' ?>>
                            Room <?= $r['room_number'] ?> | <?= $r['type_name'] ?> | PHP <?= number_format((float)$r['base_price'], 2) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="grid">
                <div class="field">
                    <label>Check-In Date</label>
                    <input type="date" name="check_in_date" id="in" min="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="field">
                    <label>Check-Out Date</label>
                    <input type="date" name="check_out_date" id="out" required>
                </div>
            </div>

            <label>Optional Amenities</label>
            <div class="checkbox-grid">
                <?php foreach ($amenities as $a): ?>
                    <label class="check-item">
                        <input type="checkbox" name="amenities[]" value="<?= $a['id'] ?>">
                        <span><?= htmlspecialchars($a['amenity_name']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>

            <div class="grid">
                <div class="field">
                    <label>Payment Method</label>
                    <select name="payment_method_id" required>
                        <option value="">-- Select --</option>
                        <?php foreach ($paymentMethods as $pm): ?>
                            <option value="<?= $pm['id'] ?>"><?= htmlspecialchars($pm['method_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label>Reference No.</label>
                    <input type="text" name="payment_reference">
                </div>
            </div>

            <div class="field">
                <label>Total Amount (PHP)</label>
                <input type="number" name="amount" id="total" readonly style="font-weight:700; color:var(--mint); font-size:1.4rem; background:rgba(144,193,161,0.05); border-color:var(--mint);">
            </div>

            <button type="submit" class="btn-pay">Book Now</button>
        </form>

        <section class="cal-section">
            <h3 style="font-weight:300; font-size:0.9rem; text-transform:uppercase; letter-spacing:2px; color:var(--mint);">Availability: <?= $monthStart->format('F Y') ?></h3>
            <div class="cal-grid">
                <?php for ($d = 1; $d <= $daysInMonth; $d++): ?>
                    <?php $count = count($calendarMap[$d]); ?>
                    <div class="cal-day <?= $count > 0 ? 'busy' : 'free' ?>">
                        <div style="font-weight:bold;"><?= $d ?></div>
                        <div style="font-size:0.5rem; opacity:0.6;"><?= $count > 0 ? "Full" : 'Open' ?></div>
                    </div>
                <?php endfor; ?>
            </div>
        </section>
    </main>

    <script>
        const roomS = document.getElementById('room');
        const inD = document.getElementById('in');
        const outD = document.getElementById('out');
        const tot = document.getElementById('total');

        function updatePrice() {
            const price = parseFloat(roomS.options[roomS.selectedIndex]?.dataset.price || 0);
            const d1 = new Date(inD.value);
            const d2 = new Date(outD.value);
            if (price && d1 && d2 && d2 > d1) {
                const diff = Math.ceil((d2 - d1) / (1000 * 60 * 60 * 24));
                tot.value = (diff * price).toFixed(2);
            } else { tot.value = ""; }
        }
        [roomS, inD, outD].forEach(e => e.addEventListener('change', updatePrice));
    </script>
</body>
</html>