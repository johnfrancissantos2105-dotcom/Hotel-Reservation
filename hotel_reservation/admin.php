<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';
requireLogin(['admin', 'staff']);

$pdo = db();
$user = currentUser();
$uploadMessage = null;
$uploadError = null;
$statusMessage = null;
$statusError = null;

function syncRoomAvailability(PDO $pdo, int $roomId): void
{
    $activeCountStmt = $pdo->prepare(
        "SELECT COUNT(*) AS active_count
         FROM reservations
         WHERE room_id = :room_id
           AND reservation_status IN ('pending', 'confirmed')
           AND check_out_date > CURDATE()"
    );
    $activeCountStmt->execute(['room_id' => $roomId]);
    $activeCount = (int)($activeCountStmt->fetch()['active_count'] ?? 0);

    $roomStatus = $activeCount > 0 ? 'occupied' : 'available';
    $roomUpdateStmt = $pdo->prepare(
        "UPDATE rooms
         SET status = :status
         WHERE id = :room_id
           AND status != 'maintenance'"
    );
    $roomUpdateStmt->execute([
        'status' => $roomStatus,
        'room_id' => $roomId,
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_reservation_status'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $statusError = 'Invalid form token.';
    } else {
        $reservationId = (int)($_POST['reservation_id'] ?? 0);
        $roomId = (int)($_POST['room_id'] ?? 0);
        $newStatus = (string)($_POST['new_status'] ?? '');
        $adminNote = trim($_POST['admin_note'] ?? '');
        $allowedStatuses = ['pending', 'confirmed', 'cancelled'];

        if ($reservationId <= 0 || $roomId <= 0 || !in_array($newStatus, $allowedStatuses, true)) {
            $statusError = 'Invalid reservation status update request.';
        } else {
            try {
                $pdo->beginTransaction();

                $updateReservationStmt = $pdo->prepare(
                    "UPDATE reservations
                     SET reservation_status = :new_status,
                         cancellation_requested = CASE WHEN :new_status = 'cancelled' THEN 0 ELSE cancellation_requested END,
                         admin_note = :admin_note
                     WHERE id = :reservation_id"
                );
                $updateReservationStmt->execute([
                    'new_status' => $newStatus,
                    'admin_note' => $adminNote === '' ? null : $adminNote,
                    'reservation_id' => $reservationId,
                ]);

                syncRoomAvailability($pdo, $roomId);
                recordAuditLog(
                    $pdo,
                    $user,
                    'reservation_status_update',
                    'Reservation ID ' . $reservationId . ' set to ' . $newStatus
                );
                $pdo->commit();
                $statusMessage = 'Reservation status updated successfully.';
            } catch (Throwable $exception) {
                $pdo->rollBack();
                $statusError = 'Failed to update reservation status.';
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_room_image'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $uploadError = 'Invalid form token.';
    } else {
        $roomId = (int)($_POST['room_id'] ?? 0);
        $file = $_FILES['room_image'] ?? null;

        if ($roomId <= 0 || !$file || $file['error'] !== UPLOAD_ERR_OK) {
            $uploadError = 'Please select a room and valid image file.';
        } else {
            $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            if (!in_array($ext, $allowed, true)) {
                $uploadError = 'Only JPG, PNG, or WEBP images are allowed.';
            } else {
                $newName = 'room_' . $roomId . '_' . time() . '.' . $ext;
                $relativePath = 'uploads/rooms/' . $newName;
                $absolutePath = __DIR__ . '/' . $relativePath;
                if (move_uploaded_file($file['tmp_name'], $absolutePath)) {
                    $insertImageStmt = $pdo->prepare(
                        "INSERT INTO room_images (room_id, image_path) VALUES (:room_id, :image_path)"
                    );
                    $insertImageStmt->execute([
                        'room_id' => $roomId,
                        'image_path' => $relativePath,
                    ]);
                    recordAuditLog(
                        $pdo,
                        $user,
                        'room_image_upload',
                        'Room ID ' . $roomId . ' image uploaded'
                    );
                    $uploadMessage = 'Room image uploaded successfully.';
                } else {
                    $uploadError = 'Unable to move uploaded image.';
                }
            }
        }
    }
}

$stats = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM reservations) AS total_reservations,
        (SELECT COUNT(*) FROM reservations WHERE reservation_status = 'confirmed') AS confirmed_reservations,
        (SELECT COUNT(*) FROM reservations WHERE cancellation_requested = 1) AS cancel_requests,
        (SELECT COUNT(*) FROM rooms WHERE status = 'available') AS available_rooms,
        (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE payment_status = 'paid') AS total_sales"
)->fetch();

$reservations = $pdo->query(
    "SELECT
        res.id AS reservation_id,
        res.reservation_code,
        res.customer_name,
        res.customer_email,
        res.customer_phone,
        res.check_in_date,
        res.check_out_date,
        res.guests,
        res.reservation_status,
        res.cancellation_requested,
        res.admin_note,
        rm.id AS room_id,
        rm.room_number,
        rt.type_name,
        pm.method_name,
        pay.amount,
        pay.payment_reference,
        pay.payment_status
     FROM reservations res
     INNER JOIN rooms rm ON rm.id = res.room_id
     INNER JOIN room_types rt ON rt.id = rm.room_type_id
     LEFT JOIN payments pay ON pay.reservation_id = res.id
     LEFT JOIN payment_methods pm ON pm.id = pay.payment_method_id
     ORDER BY res.created_at DESC"
)->fetchAll();

$roomsForUpload = $pdo->query(
    "SELECT id, room_number FROM rooms ORDER BY room_number"
)->fetchAll();

$galleryRows = $pdo->query(
    "SELECT ri.image_path, rm.room_number
     FROM room_images ri
     INNER JOIN rooms rm ON rm.id = ri.room_id
     ORDER BY ri.uploaded_at DESC
     LIMIT 20"
)->fetchAll();

$auditRows = $pdo->query(
    "SELECT action_name, actor_role, details, ip_address, created_at
     FROM audit_logs
     ORDER BY created_at DESC
     LIMIT 40"
)->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Nature Crown Badsbro</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap');

        :root {
            --dark: #080a0b;
            --dark-card: #111517;
            --mint: #90C1A1;
            --border: rgba(255, 255, 255, 0.08);
            --text-muted: #8a9ea0;
            --success: #2ecc71;
            --error: #e74c3c;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background-color: var(--dark);
            color: #eef2f3;
            font-family: 'Plus Jakarta Sans', sans-serif;
            line-height: 1.6;
        }

        .container { max-width: 1400px; margin: 0 auto; padding: 0 30px; }

        /* Navigation */
        .topbar {
            background: var(--dark-card);
            border-bottom: 1px solid var(--border);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .topbar-inner { display: flex; justify-content: space-between; align-items: center; }
        .brand { font-weight: 700; text-transform: uppercase; letter-spacing: 3px; color: var(--mint); text-decoration: none; }
        .nav-link { color: #fff; text-decoration: none; font-size: 0.75rem; margin-left: 20px; text-transform: uppercase; letter-spacing: 1px; opacity: 0.8; }
        .nav-link:hover { opacity: 1; color: var(--mint); }
        .muted { color: var(--text-muted); font-size: 0.75rem; margin: 0 15px; }

        /* Stats Grid */
        .stats-grid { 
            display: grid; 
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); 
            gap: 20px; 
            margin: 40px 0; 
        }

        .stat-item {
            background: var(--dark-card);
            border: 1px solid var(--border);
            padding: 30px;
            text-align: left;
            position: relative;
            overflow: hidden;
        }

        .stat-item h3 { font-size: 0.65rem; text-transform: uppercase; letter-spacing: 2px; color: var(--text-muted); margin-bottom: 10px; }
        .stat-item p { font-size: 1.8rem; font-weight: 700; color: var(--mint); }
        .stat-item::after {
            content: ''; position: absolute; bottom: 0; left: 0; width: 100%; height: 2px; background: var(--mint); opacity: 0.3;
        }

        /* Table Design */
        .card { background: var(--dark-card); border: 1px solid var(--border); padding: 30px; margin-bottom: 30px; }
        h2 { font-size: 1.1rem; text-transform: uppercase; letter-spacing: 3px; margin-bottom: 25px; color: #fff; border-left: 3px solid var(--mint); padding-left: 15px; }

        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 0.85rem; }
        th { text-align: left; padding: 15px; background: rgba(255,255,255,0.02); text-transform: uppercase; letter-spacing: 1px; color: var(--text-muted); font-size: 0.7rem; border-bottom: 2px solid var(--border); }
        td { padding: 15px; border-bottom: 1px solid var(--border); vertical-align: middle; }
        tr:hover td { background: rgba(255,255,255,0.01); }

        /* Forms & Inputs */
        .compact-select, .compact-input {
            background: var(--dark);
            border: 1px solid var(--border);
            color: #fff;
            padding: 8px 12px;
            font-size: 0.75rem;
            border-radius: 4px;
            margin-bottom: 5px;
            width: 100%;
        }

        .btn-small { background: var(--mint); border: none; padding: 8px 15px; font-size: 0.65rem; font-weight: 700; text-transform: uppercase; cursor: pointer; border-radius: 4px; width: 100%; }
        .btn-primary { background: var(--mint); color: var(--dark); border: none; padding: 15px 30px; text-transform: uppercase; font-weight: 700; letter-spacing: 2px; cursor: pointer; font-size: 0.75rem; }

        /* Gallery & Splits */
        .split { display: grid; grid-template-columns: 1fr 1.5fr; gap: 40px; }
        .gallery-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 15px; }
        .gallery-item img { width: 100%; height: 80px; object-fit: cover; border-radius: 4px; border: 1px solid var(--border); }
        .gallery-item figcaption { font-size: 0.6rem; text-align: center; margin-top: 5px; color: var(--text-muted); }

        .alert-success { color: var(--success); font-size: 0.8rem; margin-bottom: 15px; }
        .alert-error { color: var(--error); font-size: 0.8rem; margin-bottom: 15px; }
        
        .section-gap { padding: 40px 0; }
        label { display: block; font-size: 0.7rem; text-transform: uppercase; color: var(--text-muted); margin-bottom: 15px; }
        select, input[type="file"] { width: 100%; margin-top: 8px; }
    </style>
</head>
<body>

    <header class="topbar">
        <div class="container topbar-inner">
            <a href="index.php" class="brand">Nature Crown</a>
            <div class="top-links">
                <a class="nav-link" href="rooms.php">Inventory</a>
                <a class="nav-link" href="booking.php">Manual Book</a>
                <span class="muted"><?= htmlspecialchars($user['full_name']) ?> | Admin Portal</span>
                <a class="nav-link" href="logout.php" style="color: var(--error);">Logout</a>
            </div>
        </div>
    </header>

    <main class="container">
        <section class="stats-grid">
            <article class="stat-item">
                <h3>System Total</h3>
                <p><?= (int)$stats['total_reservations'] ?></p>
            </article>
            <article class="stat-item">
                <h3>Active Bookings</h3>
                <p><?= (int)$stats['confirmed_reservations'] ?></p>
            </article>
            <article class="stat-item">
                <h3>Available Units</h3>
                <p><?= (int)$stats['available_rooms'] ?></p>
            </article>
            <article class="stat-item">
                <h3>Cancellation Requests</h3>
                <p style="color: var(--error);"><?= (int)$stats['cancel_requests'] ?></p>
            </article>
            <article class="stat-item">
                <h3>Revenue (PHP)</h3>
                <p><?= number_format((float)$stats['total_sales'], 2) ?></p>
            </article>
        </section>

        <section class="card">
            <h2>Guest Reservations</h2>
            <?php if ($statusMessage !== null): ?><p class="alert-success"><?= htmlspecialchars($statusMessage) ?></p><?php endif; ?>
            <?php if ($statusError !== null): ?><p class="alert-error"><?= htmlspecialchars($statusError) ?></p><?php endif; ?>
            
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Customer Details</th>
                            <th>Room Info</th>
                            <th>Stay Period</th>
                            <th>Status</th>
                            <th>Payment Info</th>
                            <th>Reference</th>
                            <th style="width: 200px;">Action Center</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$reservations): ?>
                            <tr><td colspan="8">No records found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($reservations as $row): ?>
                                <tr>
                                    <td><strong style="color: var(--mint);"><?= htmlspecialchars($row['reservation_code']) ?></strong></td>
                                    <td>
                                        <?= htmlspecialchars($row['customer_name']) ?><br>
                                        <span class="muted"><?= htmlspecialchars($row['customer_email']) ?></span>
                                    </td>
                                    <td>Unit <?= htmlspecialchars($row['room_number']) ?> (<?= htmlspecialchars($row['type_name']) ?>)</td>
                                    <td><?= htmlspecialchars($row['check_in_date']) ?> <br> <span class="muted">to</span> <?= htmlspecialchars($row['check_out_date']) ?></td>
                                    <td>
                                        <span style="color: <?= $row['reservation_status'] === 'confirmed' ? 'var(--success)' : '#fff' ?>;">
                                            <?= htmlspecialchars(ucfirst($row['reservation_status'])) ?>
                                        </span>
                                        <?php if ((int)$row['cancellation_requested'] === 1): ?>
                                            <div style="color: var(--error); font-size: 0.65rem; font-weight: 700;">CANCEL PENDING</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>PHP <?= number_format((float)$row['amount'], 2) ?><br><span class="muted"><?= htmlspecialchars((string)$row['payment_status']) ?></span></td>
                                    <td><span class="muted"><?= htmlspecialchars((string)$row['payment_reference'] ?: 'N/A') ?></span></td>
                                    <td>
                                        <form method="post">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                                            <input type="hidden" name="update_reservation_status" value="1">
                                            <input type="hidden" name="reservation_id" value="<?= (int)$row['reservation_id'] ?>">
                                            <input type="hidden" name="room_id" value="<?= (int)$row['room_id'] ?>">
                                            
                                            <select name="new_status" class="compact-select">
                                                <option value="pending" <?= $row['reservation_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                                <option value="confirmed" <?= $row['reservation_status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                                                <option value="cancelled" <?= $row['reservation_status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                            </select>
                                            <input type="text" name="admin_note" class="compact-input" placeholder="Notes..." value="<?= htmlspecialchars((string)$row['admin_note']) ?>">
                                            <button type="submit" class="btn-small">Update</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="split">
            <div class="card">
                <h2>Media Manager</h2>
                <?php if ($uploadMessage !== null): ?><p class="alert-success"><?= htmlspecialchars($uploadMessage) ?></p><?php endif; ?>
                <?php if ($uploadError !== null): ?><p class="alert-error"><?= htmlspecialchars($uploadError) ?></p><?php endif; ?>
                
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                    <input type="hidden" name="upload_room_image" value="1">
                    <label>Select Room Assignment
                        <select name="room_id" required class="compact-select" style="padding: 12px;">
                            <option value="">Choose room...</option>
                            <?php foreach ($roomsForUpload as $room): ?>
                                <option value="<?= (int)$room['id'] ?>">Room <?= htmlspecialchars($room['room_number']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Upload High-Res Photo
                        <input type="file" name="room_image" accept=".jpg,.jpeg,.png,.webp" required>
                    </label>
                    <button type="submit" class="btn-primary" style="width: 100%;">Upload Asset</button>
                </form>
            </div>

            <div class="card">
                <h2>Asset Gallery</h2>
                <div class="gallery-grid">
                    <?php if (!$galleryRows): ?>
                        <p class="muted">Gallery empty.</p>
                    <?php else: ?>
                        <?php foreach ($galleryRows as $img): ?>
                            <figure class="gallery-item">
                                <img src="<?= htmlspecialchars($img['image_path']) ?>" alt="Room">
                                <figcaption>Unit <?= htmlspecialchars($img['room_number']) ?></figcaption>
                            </figure>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="card">
            <h2>Security Audit Logs</h2>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Timestamp</th>
                            <th>Actor</th>
                            <th>Event</th>
                            <th>Action Details</th>
                            <th>Source IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$auditRows): ?>
                            <tr><td colspan="5">Logs clear.</td></tr>
                        <?php else: ?>
                            <?php foreach ($auditRows as $log): ?>
                                <tr>
                                    <td><span class="muted"><?= htmlspecialchars((string)$log['created_at']) ?></span></td>
                                    <td><strong><?= htmlspecialchars((string)$log['actor_role']) ?></strong></td>
                                    <td><code style="color: var(--mint);"><?= htmlspecialchars((string)$log['action_name']) ?></code></td>
                                    <td><?= htmlspecialchars((string)$log['details']) ?></td>
                                    <td><span class="muted"><?= htmlspecialchars((string)$log['ip_address']) ?></span></td>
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