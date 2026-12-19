<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/../config/db.php';

function addAdmin(PDO $pdo, string $username, string $password): array
{
    $display_name = $username;
    $username = strtolower(trim($username));

    if ($username === '' || trim($password) === '') {
        return ['ok' => false, 'message' => 'Username and password are required.'];
    }

    if (mb_strlen($username, 'UTF-8') > 50) {
        return ['ok' => false, 'message' => 'Username must be 50 characters or fewer.'];
    }

    if (strlen($password) < 8) {
        return ['ok' => false, 'message' => 'Password must be at least 8 characters.'];
    }

    if (strlen($password) > 72) {
        return ['ok' => false, 'message' => 'Password must be 72 bytes or fewer for bcrypt.'];
    }

    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

    try {
        $stmt = $pdo->prepare(
            'INSERT INTO Admins (username, password_hash, display_name) VALUES (:username, :password_hash, :display_name)'
        );
        $stmt->execute([
            ':username'      => $username,
            ':password_hash' => $passwordHash,
            ':display_name' => $display_name,
        ]);

        return [
            'ok'       => true,
            'message'  => "Admin account '{$username}' created.",
            'admin_id' => (int) $pdo->lastInsertId(),
        ];
    } catch (PDOException $e) {
        if (isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1062) {
            return ['ok' => false, 'message' => 'That username already exists.'];
        }

        error_log('Add admin failed: ' . $e->getMessage());
        return ['ok' => false, 'message' => 'Could not create admin account.'];
    }
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || trim($password) === '') {
        $error = 'Please enter both username and password.';
    } else {   
        // $result = addAdmin($pdo, $username, $password);
        // if ($result['ok']) {
        //      $success = $result['message'];
        // } else {
        //    $error = $result['message'];
        // }
         

        if ($success === '' && $error === '') {
            try {
                $stmt = $pdo->prepare(
                    'SELECT admin_id, username, password_hash, display_name
                     FROM Admins
                     WHERE username = :username
                     LIMIT 1'
                );
                $stmt->execute([':username' => strtolower($username)]);
                $admin = $stmt->fetch();

                if ($admin && password_verify($password, $admin['password_hash'])) {
                    session_regenerate_id(true);
                    $_SESSION['admin_id'] = (int) $admin['admin_id'];
                    $_SESSION['display_name'] = $admin['display_name'];

                    header('Location: overview.php');
                    exit;
                }

                $error = 'Invalid username or password.';
            } catch (PDOException $e) {
                error_log('Admin login failed: ' . $e->getMessage());
                $error = 'Login is temporarily unavailable. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - Admin Login</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
            color: #173B61;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background:
                linear-gradient(rgba(255, 255, 255, 0.35), rgba(255, 255, 255, 0.45)),
                url('../assets/images/admin-bg.png') center/cover no-repeat fixed;
        }
        .login-navbar {
            background-color: #FFFFFF;
            padding: 12px 36px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #ECECE0;
        }
        .login-logo img {
            height: 46px;
            width: auto;
            display: block;
        }
        .home-link {
            color: #173B61;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
        }
        .home-link:hover {
            text-decoration: underline;
        }
        .login-main {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 16px;
        }
        .login-card {
            width: 100%;
            max-width: 390px;
            background: #FFFFFF;
            border: 1px solid #DCE6F0;
            border-radius: 12px;
            box-shadow: 0 12px 30px rgba(23, 59, 97, 0.1);
            padding: 34px 32px 28px;
        }
        .login-eyebrow {
            display: block;
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            color: #4A77A8;
            text-transform: uppercase;
            margin-bottom: 6px;
        }
        .login-title {
            margin: 0 0 6px;
            font-family: 'Gentium Book Plus', Georgia, serif;
            font-size: 1.8rem;
            font-weight: 700;
            color: #173B61;
        }
        .login-subtitle {
            margin: 0 0 22px;
            font-size: 0.8rem;
            color: #64748B;
        }
        .login-error {
            background: #FEF2F2;
            border: 1px solid #FECACA;
            color: #B91C1C;
            font-size: 0.78rem;
            padding: 8px 12px;
            border-radius: 6px;
            margin-bottom: 14px;
        }
        .form-group {
            margin-bottom: 16px;
        }
        .form-group label {
            display: block;
            font-size: 0.78rem;
            font-weight: 600;
            color: #173B61;
            margin-bottom: 6px;
        }
        .form-control {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #C9D8E6;
            border-radius: 7px;
            font-family: 'Inter', sans-serif;
            font-size: 0.84rem;
            color: #1E293B;
            background: #FFFFFF;
            outline: none;
        }
        .form-control:focus {
            border-color: #4A77A8;
        }
        .password-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .password-wrap .form-control {
            padding-right: 40px;
        }
        .toggle-password-btn {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #64748B;
            cursor: pointer;
            padding: 4px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .toggle-password-btn:hover {
            color: #173B61;
        }
        .btn-login {
            width: 100%;
            margin-top: 6px;
            background: #FCE39A;
            border: 1px solid #F3D172;
            color: #173B61;
            font-family: 'Inter', sans-serif;
            font-size: 0.86rem;
            font-weight: 600;
            padding: 10px 16px;
            border-radius: 7px;
            cursor: pointer;
        }
        .btn-login:hover {
            background: #F9D97A;
        }
        .login-note {
            text-align: center;
            font-size: 0.72rem;
            color: #64748B;
            margin: 12px 0 22px;
        }
        .login-footer {
            text-align: center;
            font-size: 0.72rem;
            color: #64748B;
            line-height: 1.5;
            border-top: 1px solid #EEF2F6;
            padding-top: 14px;
        }
        .login-footer strong {
            display: block;
            color: #173B61;
            font-weight: 700;
        }
    </style>
</head>
<body>

    <header class="login-navbar">
        <a href="../home.php" class="login-logo">
            <img src="../assets/images/travel-logo-blue.png" alt="Teyvat Travel Services">
        </a>
        <a href="../home.php" class="home-link">Home &rarr;</a>
    </header>

    <main class="login-main">
        <div class="login-card">
            <span class="login-eyebrow">TEYVAT ADMINISTRATION</span>
            <h1 class="login-title">Welcome back</h1>
            <p class="login-subtitle">Sign in to manage journeys and customer inquiries.</p>

            <?php if ($error !== ''): ?>
                <div class="login-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php" autocomplete="off">
                <div class="form-group">
                    <label for="username">Username / Email</label>
                    <input type="text" id="username" name="username" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-wrap">
                        <input type="password" id="password" name="password" class="form-control" required>
                        <button type="button" class="toggle-password-btn" id="togglePassword" aria-label="Show password">
                            <!-- Shown when password is visible (type="text") -->
                            <svg id="eyeOpenIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: none;">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <!-- Shown when password is hidden (type="password") -->
                            <svg id="eyeOffIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display: block;">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
                                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"></path>
                                <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login">Login</button>
            </form>

            <p class="login-note">Authorized travel team members only</p>

            <div class="login-footer">
                <strong>Teyvat Travel Services</strong>
                Need access? Contact your administrator.
            </div>
        </div>
    </main>

    <script>
        const passwordInput = document.getElementById('password');
        const toggleBtn = document.getElementById('togglePassword');
        const eyeOpenIcon = document.getElementById('eyeOpenIcon');
        const eyeOffIcon = document.getElementById('eyeOffIcon');

        toggleBtn.addEventListener('click', () => {
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';

            eyeOpenIcon.style.display = isHidden ? 'block' : 'none';
            eyeOffIcon.style.display = isHidden ? 'none' : 'block';
            toggleBtn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
        });
    </script>

</body>
</html>