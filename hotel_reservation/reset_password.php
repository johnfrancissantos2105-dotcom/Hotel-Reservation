    <?php
    declare(strict_types=1);
    require_once __DIR__ . '/auth.php';

    $pdo = db();
    $error = null;
    $success = null;
    $token = trim($_GET['token'] ?? $_POST['token'] ?? '');

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $error = 'Invalid form token. Please refresh and try again.';
        } else {
            $password = $_POST['password'] ?? '';
            $confirm = $_POST['confirm_password'] ?? '';

            if ($token === '') {
                $error = 'Invalid reset token.';
            } elseif (strlen($password) < 8) {
                $error = 'Password must be at least 8 characters.';
            } elseif ($password !== $confirm) {
                $error = 'Password confirmation does not match.';
            } else {
                $rowStmt = $pdo->query(
                    "SELECT id, user_id, reset_token_hash, expires_at
                    FROM password_resets
                    WHERE used_at IS NULL
                    ORDER BY id DESC"
                );
                $rows = $rowStmt->fetchAll();

                $matchedReset = null;
                foreach ($rows as $row) {
                    if (password_verify($token, (string)$row['reset_token_hash'])) {
                        $matchedReset = $row;
                        break;
                    }
                }

                if (!$matchedReset) {
                    $error = 'Reset token is invalid or expired.';
                } else {
                    $expiresAt = new DateTimeImmutable((string)$matchedReset['expires_at']);
                    if ($expiresAt < new DateTimeImmutable()) {
                        $error = 'Reset token has already expired.';
                    } else {
                        $newHash = password_hash($password, PASSWORD_DEFAULT);
                        try {
                            $pdo->beginTransaction();

                            $updateUserStmt = $pdo->prepare(
                                "UPDATE users SET password_hash = :password_hash WHERE id = :user_id"
                            );
                            $updateUserStmt->execute([
                                'password_hash' => $newHash,
                                'user_id' => (int)$matchedReset['user_id'],
                            ]);

                            $markUsedStmt = $pdo->prepare(
                                "UPDATE password_resets SET used_at = NOW() WHERE id = :id"
                            );
                            $markUsedStmt->execute(['id' => (int)$matchedReset['id']]);

                            $pdo->commit();
                            recordAuditLog($pdo, null, 'password_reset_completed', 'Password reset completed for user ID ' . (int)$matchedReset['user_id']);
                            $success = 'Password reset successful. You can now login.';
                        } catch (Throwable $exception) {
                            $pdo->rollBack();
                            $error = 'Unable to reset password right now.';
                        }
                    }
                }
            }
        }
    }
    ?>
    <!doctype html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Reset Password | Nature Crown Hotel</title>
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
                margin-top: 120px;
                padding: 60px 0;
                flex: 1;
                display: flex;
                align-items: center;
                justify-content: center;
            }

            /* Card styling */
            .card {
                background: rgba(255, 255, 255, 0.03);
                border: 1px solid var(--border);
                border-radius: 12px;
                padding: 50px;
                box-shadow: 0 8px 32px rgba(0, 0, 0, 0.2);
                backdrop-filter: blur(10px);
                max-width: 450px;
                width: 100%;
            position: relative;
            z-index: 10;
        }

        /* Background slider */
        .page-bg {
            position: fixed;
            inset: 0;
            z-index: 1;
            top: 80px;
        }

        .bg-slide {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center;
            opacity: 0;
            animation: slideFade 16s infinite ease-in-out;
            filter: brightness(0.3);
        }

        .bg-slide:nth-child(1) {
            background-image: url('https://badsbrotelsuites.com/wp-content/uploads/2024/07/Lotus-Poolbar-12.jpg');
            animation-delay: 0s;
        }

        .bg-slide:nth-child(2) {
            background-image: url('https://badsbrotelsuites.com/wp-content/uploads/2024/07/Lotus-Poolbar-8.jpg');
            animation-delay: 8s;
        }

        @keyframes slideFade {
            0%, 100% { opacity: 0; }
            10%, 90% { opacity: 1; }
            }

            /* Form styling */
            .booking-form {
                display: flex;
                flex-direction: column;
                gap: 20px;
            }

            .booking-form label {
                display: flex;
                flex-direction: column;
                color: var(--mint);
                font-size: 0.8rem;
                text-transform: uppercase;
                letter-spacing: 1px;
                font-weight: 600;
                gap: 8px;
            }

            .booking-form input {
                background: rgba(255, 255, 255, 0.05);
                border: 1px solid var(--border);
                color: #eef2f3;
                padding: 12px 16px;
                border-radius: 6px;
                font-family: inherit;
                font-size: 0.95rem;
                transition: 0.3s;
            }

            .booking-form input:focus {
                outline: none;
                border-color: var(--mint);
                background: rgba(144, 193, 161, 0.1);
            }

            /* Button styling */
            .btn-primary {
                display: inline-block;
                background: var(--mint);
                color: var(--dark);
                border: none;
                padding: 14px 28px;
                border-radius: 6px;
                font-size: 0.8rem;
                font-weight: 700;
                cursor: pointer;
                text-transform: uppercase;
                letter-spacing: 1.5px;
                transition: 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
                box-shadow: 0 4px 15px var(--mint-glow);
                margin-top: 10px;
                width: 100%;
            }

            .btn-primary:hover {
                background: transparent;
                color: var(--mint);
                border: 1px solid var(--mint);
                transform: translateY(-2px);
                box-shadow: 0 6px 20px var(--mint-glow);
            }

            /* Alert messages */
            .alert-error {
                background: rgba(220, 100, 100, 0.15);
                border: 1px solid #dc6464;
                color: #ff9999;
                padding: 15px 20px;
                border-radius: 8px;
                margin-bottom: 20px;
                font-size: 0.9rem;
            }

            .alert-success {
                background: rgba(144, 193, 161, 0.15);
                border: 1px solid var(--mint);
                color: var(--mint);
                padding: 15px 20px;
                border-radius: 8px;
                margin-bottom: 20px;
                font-size: 0.9rem;
            }

            /* Links styling */
            .links-section {
                margin-top: 25px;
                text-align: center;
                font-size: 0.9rem;
            }

            .links-section a {
                color: var(--mint);
                text-decoration: none;
                transition: 0.3s;
                margin: 0 8px;
            }

            .links-section a:hover {
                text-decoration: underline;
                opacity: 0.8;
            }

            .muted {
                color: var(--text-muted);
            }

            @media (max-width: 900px) {
                .container { padding: 0 20px; }
                .topbar { padding: 15px 0; }
                
                h1 { font-size: 1.8rem; }
                
                .card { padding: 30px; }
                
                main { margin-top: 100px; padding: 40px 0; }
            }

            @media (max-width: 600px) {
                .topbar { padding: 12px 0; }
                .container { padding: 0 15px; }
                
                h1 { font-size: 1.5rem; }
                .card { padding: 20px; }
                
                .nav-link { margin-left: 15px; font-size: 0.6rem; }
                .brand { font-size: 0.9rem; letter-spacing: 2px; }
            }
        </style>
    </head>
    <body>
        <div class="page-bg">
            <div class="bg-slide"></div>
            <div class="bg-slide"></div>
        </div>

        <header class="topbar">
            <div class="container topbar-inner">
                <a href="index.php" class="brand">Nature Crown</a>
                <nav class="top-links">
                    <a class="nav-link" href="customer_login.php">Login</a>
                    <a class="nav-link" href="index.php">Home</a>
                </nav>
            </div>
        </header>

        <main class="container">
            <section class="card">
                <h1>Reset Password</h1>
                <?php if ($error !== null): ?><p class="alert-error"><?= htmlspecialchars($error) ?></p><?php endif; ?>
                <?php if ($success !== null): ?><p class="alert-success"><?= htmlspecialchars($success) ?></p><?php endif; ?>

                <?php if ($success === null): ?>
                    <form method="post" class="booking-form">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken()) ?>">
                        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
                        <label>New Password<input type="password" name="password" required></label>
                        <label>Confirm Password<input type="password" name="confirm_password" required></label>
                        <button type="submit" class="btn-primary">Reset Password</button>
                    </form>
                <?php else: ?>
                    <div class="links-section">
                        <p class="muted">Your password has been reset successfully.</p>
                        <p><a href="customer_login.php">Login to your account</a></p>
                    </div>
                <?php endif; ?>

                <div class="links-section">
                    <p><a href="customer_login.php">Customer Login</a> | <a href="login.php">Staff Portal</a></p>
                </div>
            </section>
        </main>
    </body>
    </html>

