<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';

$pdo = db();

// Fetching Floor Overview
$floorsStmt = $pdo->query(
    "SELECT f.floor_number, f.label,
            COUNT(r.id) AS total_rooms,
            SUM(CASE WHEN r.status = 'available' THEN 1 ELSE 0 END) AS available_rooms,
            SUM(CASE WHEN r.status = 'occupied' THEN 1 ELSE 0 END) AS occupied_rooms
     FROM floors f
     LEFT JOIN rooms r ON r.floor_id = f.id
     GROUP BY f.id, f.floor_number, f.label
     ORDER BY f.floor_number"
);
$floors = $floorsStmt->fetchAll();

// Fetching Rooms
$roomsStmt = $pdo->query(
    "SELECT r.id, r.room_number, r.status, r.description, rt.type_name, rt.capacity, rt.base_price, f.floor_number,
            (SELECT image_path FROM room_images ri WHERE ri.room_id = r.id ORDER BY ri.uploaded_at DESC LIMIT 1) AS image_path
     FROM rooms r
     INNER JOIN room_types rt ON rt.id = r.room_type_id
     INNER JOIN floors f ON f.id = r.floor_id
     ORDER BY f.floor_number, r.room_number"
);
$rooms = $roomsStmt->fetchAll();

// Fetching Amenities
$amenitiesStmt = $pdo->query(
    "SELECT amenity_name, category, status, description
     FROM amenities
     ORDER BY category, amenity_name"
);
$amenities = $amenitiesStmt->fetchAll();

// Fetching Payments
$paymentsStmt = $pdo->query(
    "SELECT method_name FROM payment_methods WHERE is_active = 1 ORDER BY method_name"
);
$paymentMethods = $paymentsStmt->fetchAll(PDO::FETCH_COLUMN);

function statusClass(string $status): string
{
    return match ($status) {
        'available' => 'status-available',
        'occupied' => 'status-occupied',
        default => 'status-maintenance',
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Room Inventory | Nature Crown Badsbro</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,600;1,400&display=swap');

        :root {
            --dark: #080a0b;
            --dark-accent: #0f1416;
            --mint: #90C1A1;
            --mint-glow: rgba(144, 193, 161, 0.3);
            --glass: rgba(255, 255, 255, 0.03);
            --border: rgba(255, 255, 255, 0.07);
            --text-muted: #8a9ea0;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background-color: var(--dark);
            color: #eef2f3;
            font-family: 'Plus Jakarta Sans', sans-serif;
            line-height: 1.7;
            overflow-x: hidden;
        }

        .container { max-width: 1300px; margin: 0 auto; padding: 0 30px; }

        /* --- ADVANCED HERO SLIDER --- */
        .hero-slider {
            height: 75vh;
            width: 100%;
            position: relative;
            overflow: hidden;
            background: #000;
        }

        .slider-track { position: absolute; inset: 0; }

        .slide {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center;
            opacity: 0;
            transform: scale(1.1);
            animation: kenBurns 18s infinite ease-in-out;
            filter: brightness(0.4) saturate(1.2);
        }

        .slide:nth-child(1) { background-image: url('https://badsbrotelsuites.com/wp-content/uploads/2025/03/IMG_3357-a.jpg'); animation-delay: 0s; }
        .slide:nth-child(2) { background-image: url('https://badsbrotelsuites.com/wp-content/uploads/2024/07/drawer.jpg'); animation-delay: 6s; }
        .slide:nth-child(3) { background-image: url('https://badsbrotelsuites.com/wp-content/uploads/2024/05/IMG_7024-a-1-1024x682.jpg'); animation-delay: 12s; }

        @keyframes kenBurns {
            0% { opacity: 0; transform: scale(1.1); }
            10%, 33% { opacity: 1; }
            43% { opacity: 0; transform: scale(1); }
            100% { opacity: 0; }
        }

        .hero-content {
            position: absolute;
            inset: 0;
            z-index: 10;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            background: linear-gradient(to bottom, transparent, var(--dark));
        }

        .hero-content span {
            color: var(--mint);
            text-transform: uppercase;
            letter-spacing: 12px;
            font-size: 0.75rem;
            font-weight: 700;
            margin-bottom: 15px;
            text-shadow: 0 0 20px var(--mint-glow);
        }

        .hero-content h1 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(3rem, 8vw, 5.5rem);
            font-weight: 400;
            letter-spacing: -1px;
        }

        /* --- LUXURY NAVIGATION --- */
        .topbar {
            background: rgba(8, 10, 11, 0.8);
            backdrop-filter: blur(20px);
            border-bottom: 1px solid var(--border);
            padding: 20px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .topbar-inner { display: flex; justify-content: space-between; align-items: center; }
        .brand { font-family: 'Playfair Display', serif; color: #fff; text-decoration: none; letter-spacing: 5px; font-weight: 600; font-size: 1.2rem; }
        .nav-link { color: #fff; text-decoration: none; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 3px; margin-left: 35px; transition: 0.4s; font-weight: 600; opacity: 0.7; }
        .nav-link:hover { opacity: 1; color: var(--mint); }

        /* --- MODERN CONTENT SECTION --- */
        .section-header {
            margin: 100px 0 40px;
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .section-header h2 { font-family: 'Playfair Display', serif; font-size: 2.5rem; font-weight: 400; }
        .section-header::after { content: ''; flex: 1; height: 1px; background: var(--border); }

        /* --- FLOOR CARD DESIGN --- */
        .grid-floors { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 30px; }
        .floor-item { 
            padding: 40px; 
            background: var(--dark-accent); 
            border: 1px solid var(--border);
            transition: 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
            position: relative;
            overflow: hidden;
        }
        .floor-item:hover { transform: translateY(-10px); border-color: var(--mint); box-shadow: 0 20px 40px rgba(0,0,0,0.4); }
        .floor-item h3 { font-family: 'Playfair Display', serif; color: var(--mint); margin-bottom: 25px; font-size: 1.5rem; }
        
        .capacity-bar { width: 100%; height: 4px; background: #1a1a1a; margin: 20px 0; position: relative; border-radius: 2px; }
        .capacity-fill { height: 100%; background: var(--mint); border-radius: 2px; box-shadow: 0 0 10px var(--mint-glow); }

        .floor-stat { display: flex; justify-content: space-between; font-size: 0.8rem; margin-bottom: 10px; }
        .floor-stat span { color: var(--text-muted); }
        .floor-stat strong { color: #fff; }

        /* --- ADVANCED TABLE --- */
        .card { background: var(--dark-accent); border: 1px solid var(--border); border-radius: 4px; overflow: hidden; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; background: transparent; }
        th { text-align: left; padding: 25px 20px; font-size: 0.65rem; text-transform: uppercase; letter-spacing: 3px; color: var(--mint); border-bottom: 1px solid var(--border); font-weight: 700; }
        td { padding: 25px 20px; border-bottom: 1px solid var(--border); vertical-align: middle; }
        
        tr:hover td { background: rgba(255,255,255,0.01); }

        .room-id-tag { font-family: 'Playfair Display', serif; font-size: 1.1rem; color: #fff; display: block; }
        .room-thumb { 
            width: 110px; height: 70px; object-fit: cover; border-radius: 3px; 
            filter: grayscale(1) contrast(1.1); transition: 0.5s; cursor: zoom-in;
        }
        .room-thumb:hover { filter: grayscale(0); transform: scale(1.08); }

        /* --- STATUS PILLS --- */
        .status { 
            font-size: 0.55rem; text-transform: uppercase; letter-spacing: 2px; padding: 6px 12px; border-radius: 50px; font-weight: 700; 
            border: 1px solid transparent; display: inline-block;
        }
        .status-available { border-color: var(--mint); color: var(--mint); background: rgba(144, 193, 161, 0.05); }
        .status-occupied { border-color: #ff5e57; color: #ff5e57; background: rgba(255, 94, 87, 0.05); }
        
        .btn-reserve { 
            background: var(--mint); color: var(--dark); text-decoration: none; font-size: 0.65rem; 
            font-weight: 800; padding: 12px 24px; text-transform: uppercase; letter-spacing: 2px;
            transition: 0.3s; display: inline-block;
        }
        .btn-reserve:hover { background: #fff; letter-spacing: 3px; box-shadow: 0 5px 15px rgba(144, 193, 161, 0.3); }

        /* --- AMENITIES & PAYMENTS --- */
        .split-box { display: grid; grid-template-columns: 1.6fr 1fr; gap: 60px; margin: 80px 0 120px; }
        .amenity-item { padding: 20px 0; border-bottom: 1px solid var(--border); }
        .amenity-item:last-child { border: none; }
        .payment-card { 
            background: linear-gradient(145deg, #11181a, #080a0b);
            padding: 40px; border: 1px solid var(--border); border-radius: 12px;
        }
        .payment-pill { 
            display: inline-block; padding: 14px 28px; background: rgba(255,255,255,0.03); 
            border: 1px solid var(--border); margin: 0 12px 12px 0; font-size: 0.7rem; 
            font-weight: 600; letter-spacing: 1px; color: #fff;
        }

        @media (max-width: 1000px) { .split-box { grid-template-columns: 1fr; } .hero-slider { height: 50vh; } }
    </style>
</head>
<body>

    <header class="topbar">
        <div class="container topbar-inner">
            <a href="index.php" class="brand">Nature Crown</a>
            <nav>
                <a class="nav-link" href="booking.php">Make Reservation</a>
                <a class="nav-link" href="customer_login.php">My Account</a>
            </nav>
        </div>
    </header>

    <section class="hero-slider">
        <div class="slider-track">
            <div class="slide"></div>
            <div class="slide"></div>
            <div class="slide"></div>
        </div>
        <div class="hero-content">
            <span>Redefining Excellence</span>
            <h1>The Grand Inventory</h1>
        </div>
    </section>

    <main class="container">
        
        <div class="section-header">
            <h2>Floor Analytics</h2>
        </div>

        <section class="grid-floors">
            <?php foreach ($floors as $floor): ?>
                <?php 
                    $occupancyRate = ($floor['total_rooms'] > 0) ? ($floor['occupied_rooms'] / $floor['total_rooms']) * 100 : 0;
                ?>
                <article class="floor-item">
                    <h3><?= htmlspecialchars($floor['label']) ?></h3>
                    <div class="floor-stat"><span>Units</span><strong><?= $floor['total_rooms'] ?></strong></div>
                    <div class="floor-stat"><span>Available</span><strong><?= $floor['available_rooms'] ?></strong></div>
                    
                    <div class="capacity-bar">
                        <div class="capacity-fill" style="width: <?= $occupancyRate ?>%;"></div>
                    </div>
                    <p style="font-size: 0.6rem; color: var(--mint); letter-spacing: 1px; text-transform: uppercase;">Occupancy: <?= round($occupancyRate) ?>%</p>
                </article>
            <?php endforeach; ?>
        </section>

        <div class="section-header">
            <h2>Live Room Status</h2>
        </div>

        <section class="card">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Room Info</th>
                            <th>Category</th>
                            <th>Base Rate</th>
                            <th>Current Status</th>
                            <th>Gallery Preview</th>
                            <th>Operations</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rooms as $room): ?>
                            <tr>
                                <td>
                                    <span class="room-id-tag"><?= htmlspecialchars($room['room_number']) ?></span>
                                    <span style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px;">Floor <?= $room['floor_number'] ?></span>
                                </td>
                                <td style="font-weight: 600;"><?= htmlspecialchars($room['type_name']) ?></td>
                                <td style="color: var(--mint); font-weight: 700;">PHP <?= number_format((float)$room['base_price'], 2) ?></td>
                                <td><span class="status <?= statusClass($room['status']) ?>"><?= ucfirst($room['status']) ?></span></td>
                                <td>
                                    <?php if (!empty($room['image_path'])): ?>
                                        <img class="room-thumb" src="<?= htmlspecialchars((string)$room['image_path']) ?>" alt="Suite View">
                                    <?php else: ?>
                                        <div style="width: 110px; height: 70px; background: #111; display: flex; align-items: center; justify-content: center; font-size: 0.5rem; letter-spacing: 1px; color: #444; border: 1px dashed #333;">NO VISUAL</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($room['status'] === 'available'): ?>
                                        <a class="btn-reserve" href="booking.php?room_id=<?= urlencode((string)$room['id']) ?>">Book Suite</a>
                                    <?php else: ?>
                                        <span style="color: #444; font-size: 0.6rem; font-weight: 700; letter-spacing: 2px;">LOCKED</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <div class="split-box">
            <div>
                <div class="section-header"><h2>Premier Services</h2></div>
                <div style="background: var(--dark-accent); border: 1px solid var(--border); padding: 0 40px;">
                    <?php foreach ($amenities as $amenity): ?>
                        <div class="amenity-item">
                            <span class="category-tag"><?= $amenity['category'] ?></span>
                            <strong style="font-family: 'Playfair Display', serif; font-size: 1.2rem; display: block; margin-bottom: 5px; color: #fff;"><?= htmlspecialchars($amenity['amenity_name']) ?></strong>
                            <p style="font-size: 0.85rem; color: var(--text-muted); font-weight: 300;"><?= htmlspecialchars((string)$amenity['description']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div>
                <div class="section-header"><h2>Settlement</h2></div>
                <div class="payment-card">
                    <p style="font-size: 0.9rem; color: var(--text-muted); margin-bottom: 35px; line-height: 1.8;">Secure transactions powered by Nature Crown. We facilitate instant booking confirmations via encrypted gateways.</p>
                    <div style="display: flex; flex-wrap: wrap;">
                        <?php foreach ($paymentMethods as $method): ?>
                            <div class="payment-pill"><?= htmlspecialchars((string)$method) ?></div>
                        <?php endforeach; ?>
                    </div>
                    <div style="margin-top: 40px; padding-top: 30px; border-top: 1px solid var(--border); font-size: 0.7rem; color: var(--text-muted); letter-spacing: 1px; text-transform: uppercase;">
                        Global Encrypted Standards • PCI-DSS Compliant
                    </div>
                </div>
            </div>
        </div>
    </main>

</body>
</html>