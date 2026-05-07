<?php
declare(strict_types=1);
require_once __DIR__ . '/auth.php';

$pdo = db();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid form token. Please refresh and try again.';
    }

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $ip = clientIp();

    if ($error === null) {
        $attemptsStmt = $pdo->prepare(
            "SELECT COUNT(*) AS failed_attempts
             FROM login_attempts
             WHERE email = :email
               AND ip_address = :ip_address
               AND attempt_type = 'admin'
               AND attempted_at >= (NOW() - INTERVAL 15 MINUTE)"
        );
        $attemptsStmt->execute([
            'email' => $email,
            'ip_address' => $ip,
        ]);
        $failedAttempts = (int)($attemptsStmt->fetch()['failed_attempts'] ?? 0);
        if ($failedAttempts >= 5) {
            $error = 'Too many failed login attempts. Please wait 15 minutes.';
        }
    }

    if ($error === null) {
        $stmt = $pdo->prepare("SELECT id, full_name, email, role, password_hash FROM users WHERE email = :email AND is_active = 1");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user && in_array($user['role'], ['admin', 'staff'], true) && password_verify($password, $user['password_hash'])) {
            $_SESSION['user'] = [
                'id' => (int)$user['id'],
                'full_name' => $user['full_name'],
                'email' => $user['email'],
                'role' => $user['role'],
            ];

            $clearAttemptsStmt = $pdo->prepare(
                "DELETE FROM login_attempts
                 WHERE email = :email
                   AND ip_address = :ip_address
                   AND attempt_type = 'admin'"
            );
            $clearAttemptsStmt->execute([
                'email' => $email,
                'ip_address' => $ip,
            ]);

            recordAuditLog($pdo, $_SESSION['user'], 'admin_login_success', 'Admin/staff login success');
            header('Location: admin.php');
            exit;
        }

        $insertAttemptStmt = $pdo->prepare(
            "INSERT INTO login_attempts (email, ip_address, attempt_type)
             VALUES (:email, :ip_address, 'admin')"
        );
        $insertAttemptStmt->execute([
            'email' => $email,
            'ip_address' => $ip,
        ]);
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Portal | Nature Crown Badsbro</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600&family=Playfair+Display:ital,wght@0,600;1,600&display=swap');

        :root {
            --badsbro-dark: #0D1112;
            --badsbro-green: #90C1A1; /* The signature Badsbro Mint */
            --glass: rgba(255, 255, 255, 0.05);
            --border: rgba(255, 255, 255, 0.1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background-color: var(--badsbro-dark);
            color: #fff;
            font-family: 'Plus Jakarta Sans', sans-serif;
            height: 100vh;
            display: flex;
            overflow: hidden;
        }

        /* --- THE BADSBRO STYLE SLIDER --- */
        .visual-side {
            flex: 1.4;
            position: relative;
            background: #000;
        }

        .slider-wrapper {
            position: absolute;
            width: 100%;
            height: 100%;
        }

        .slide {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center;
            opacity: 0;
            transition: transform 1.5s ease-in-out;
            animation: imageFade 18s infinite ease-in-out;
            filter: brightness(0.6) contrast(1.1);
        }

        /* Animations for 3 images */
        .slide:nth-child(1) { 
            background-image: url('http://badsbrotelsuites.com/wp-content/uploads/2024/05/contact-us-pic-1.png');
            animation-delay: 0s; 
        }
        .slide:nth-child(2) { 
            background-image: url('https://badsbrotelsuites.com/wp-content/uploads/2025/03/EXECUTIVE-SUITE-1-1.jpg');
            animation-delay: 6s; 
        }
        .slide:nth-child(3) { 
            background-image: url('https://badsbrotelsuites.com/wp-content/uploads/2024/07/Lotus-Poolbar-12.jpg');
            animation-delay: 12s; 
        }

        @keyframes imageFade {
            0% { opacity: 0; transform: scale(1); }
            5% { opacity: 1; }
            33% { opacity: 1; }
            38% { opacity: 0; transform: scale(1.05); }
            100% { opacity: 0; }
        }

        .visual-overlay {
            position: absolute;
            inset: 0;
            z-index: 10;
            background: linear-gradient(75deg, rgba(13,17,18,0.95) 0%, rgba(13,17,18,0) 60%);
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 10%;
        }

        .visual-overlay span {
            color: var(--badsbro-green);
            text-transform: uppercase;
            letter-spacing: 8px;
            font-size: 0.7rem;
            margin-bottom: 15px;
            font-weight: 600;
        }

        .visual-overlay h2 {
            font-family: 'Playfair Display', serif;
            font-size: clamp(2.5rem, 5vw, 4.5rem);
            line-height: 1.1;
            font-style: italic;
        }

        /* --- LOGIN FORM SIDE --- */
        .form-side {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 60px;
            border-left: 1px solid var(--border);
            z-index: 20;
            background: var(--badsbro-dark);
        }

        .login-card { width: 100%; max-width: 380px; }

        .brand {
            color: var(--badsbro-green);
            font-family: 'Playfair Display', serif;
            text-decoration: none;
            letter-spacing: 6px;
            font-size: 1.2rem;
            display: block;
            margin-bottom: 50px;
            text-align: center;
        }

        h1 { font-size: 2.2rem; margin-bottom: 12px; font-weight: 400; letter-spacing: -1px; }
        .subtitle { color: #556064; font-size: 0.9rem; margin-bottom: 40px; }

        .field { margin-bottom: 25px; }
        .field label {
            display: block;
            color: var(--badsbro-green);
            font-size: 0.6rem;
            text-transform: uppercase;
            letter-spacing: 3px;
            margin-bottom: 10px;
            font-weight: 600;
        }

        input {
            width: 100%;
            background: var(--glass);
            border: 1px solid var(--border);
            padding: 18px;
            color: #fff;
            font-family: inherit;
            transition: 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        }

        input:focus {
            border-color: var(--badsbro-green);
            background: rgba(255,255,255,0.08);
            outline: none;
        }

        .btn-submit {
            width: 100%;
            background: var(--badsbro-green);
            color: var(--badsbro-dark);
            border: none;
            padding: 20px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 4px;
            cursor: pointer;
            font-size: 0.75rem;
            transition: 0.4s;
        }

        .btn-submit:hover {
            background: #fff;
            transform: translateY(-3px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.4);
        }

        .alert {
            background: rgba(231, 76, 60, 0.1);
            color: #ff6b6b;
            padding: 15px;
            font-size: 0.8rem;
            border-left: 2px solid #ff6b6b;
            margin-bottom: 30px;
        }

        .system-footer {
            margin-top: 50px;
            text-align: center;
            font-size: 0.6rem;
            color: #333;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
    </style>
</head>
<body>

    <aside class="visual-side">
        <div class="slider-wrapper">
            <div class="slide"></div>
            <div class="slide"></div>
            <div class="slide"></div>
        </div>
        <div class="visual-overlay">
            <span>The Premier Smart Hotel</span>
            <h2>Nature Crown<br>Badsbro Suites</h2>
        </div>
    </aside>

    <main class="form-side">
        <div class="login-card">
            <a href="index.php" class="brand">BADSBROTEL</a>
            
            <h1>Staff Access</h1>
            <p class="subtitle">Enter your credentials to manage guest services and hotel operations.</p>

            <?php if ($error): ?>
                <div class="alert"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                
                <div class="field">
                    <label>Employee Email</label>
                    <input type="email" name="email" required placeholder="name@badsbrotel.com">
                </div>

                <div class="field">
                    <label>Access Key</label>
                    <input type="password" name="password" required placeholder="••••••••">
                </div>

                <button type="submit" class="btn-submit">Authorize Session</button>
            </form>

            <div class="system-footer">
                Secured Node: Ipil, Zamboanga Sibugay
            </div>
        </div>
    </main>

</body>
</html>