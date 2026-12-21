<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once dirname(__DIR__) . '/config/db.php';

$resolveSafeNext = static function ($raw): string {
    if (!is_string($raw)) {
        return '';
    }
    $candidate = trim($raw);
    return preg_match(
        '/^((inquiry|general-inquiry|overview|booking|payment-updates|inquiry-status)\.php|package-inquiry\.php(\?package_id=[1-9]\d*)?)$/',
        $candidate
    ) === 1 ? $candidate : '';
};

$nextTarget = $resolveSafeNext($_POST['next'] ?? $_GET['next'] ?? '');
$esc        = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');

if (
    ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
    && !empty($_SESSION['is_authenticated'])
    && !empty($_SESSION['client_id'])
) {
    header('Location: ' . ($nextTarget !== '' ? $nextTarget : 'overview.php'));
    exit;
}

if (empty($_SESSION['login_csrf'])) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

$loginErrors = [];
$loginEmail  = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $rawEmail    = $_POST['email'] ?? $_POST['username_or_email'] ?? '';
    $rawPassword = $_POST['password'] ?? '';
    $postedToken = $_POST['csrf_token'] ?? '';

    $loginEmail = is_string($rawEmail) ? strtolower(trim($rawEmail)) : '';
    $password   = is_string($rawPassword) ? $rawPassword : '';
    $csrfToken  = is_string($postedToken) ? $postedToken : '';

    if (!hash_equals((string) $_SESSION['login_csrf'], $csrfToken)) {
        $loginErrors[] = 'Your session expired. Please refresh the page and try again.';
    }

    if ($loginEmail === '') {
        $loginErrors[] = 'Please enter your email address.';
    } elseif (!filter_var($loginEmail, FILTER_VALIDATE_EMAIL)) {
        $loginErrors[] = 'Please enter a valid email address.';
    }

    if ($password === '') {
        $loginErrors[] = 'Please enter your password.';
    }

    if (!$loginErrors) {
        try {
            $stmt = $pdo->prepare('
                SELECT
                    client_id,
                    full_name,
                    email,
                    password_hash
                FROM clients
                WHERE email = :email
                LIMIT 1
            ');
            $stmt->execute([':email' => $loginEmail]);
            $client = $stmt->fetch(PDO::FETCH_ASSOC);

            $storedHash = is_array($client) ? (string) ($client['password_hash'] ?? '') : '';

            if (!$client || $storedHash === '' || !password_verify($password, $storedHash)) {
                $loginErrors[] = 'Invalid email or password.';
            } else {
                if (password_needs_rehash($storedHash, PASSWORD_DEFAULT)) {
                    try {
                        $newHash = password_hash($password, PASSWORD_DEFAULT);
                        $rehashStmt = $pdo->prepare('
                            UPDATE clients
                            SET password_hash = :hash
                            WHERE client_id = :id
                        ');
                        $rehashStmt->execute([
                            ':hash' => $newHash,
                            ':id'   => (int) $client['client_id'],
                        ]);
                    } catch (PDOException $e) {
                        error_log('Client password rehash failed: ' . $e->getMessage());
                    }
                }

                session_regenerate_id(true);
                unset($_SESSION['login_csrf']);

                $travelerName = trim((string) ($client['full_name'] ?? ''));
                if ($travelerName === '') {
                    $travelerName = 'Traveler';
                }

                $_SESSION['client_id']        = (int) $client['client_id'];
                $_SESSION['full_name']        = $travelerName;
                $_SESSION['traveler_name']    = $travelerName;
                $_SESSION['name']             = $travelerName;
                $_SESSION['client_name']      = $travelerName;
                $_SESSION['email']            = (string) $client['email'];
                $_SESSION['is_authenticated'] = true;

                header('Location: ' . ($nextTarget !== '' ? $nextTarget : 'overview.php'));
                exit;
            }
        } catch (PDOException $e) {
            error_log('Client login query failed: ' . $e->getMessage());
            $loginErrors[] = 'Unable to sign in right now. Please try again shortly.';
        }
    }
}

$clientCssPath = __DIR__ . '/css/client.css';
$clientCssV    = is_file($clientCssPath) ? (string) filemtime($clientCssPath) : '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - Client Login</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/client.css?v=<?= htmlspecialchars($clientCssV, ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>

    <!-- CLIENT LOGIN TOP NAVIGATION -->
    <header class="client-navbar">
        <a href="../home.php" class="client-logo">
            <img src="../assets/images/travel-logo-blue.png" alt="Teyvat Travel Services">
        </a>

        <div class="client-nav-right">
            <a href="../home.php" class="login-home-link">Home &rarr;</a>
        </div>
    </header>

    <!-- MAIN CONTENT -->
    <main class="login-main">
        <section class="login-card">
            <h1 class="login-title">Welcome back</h1>
            <p class="login-subtitle">Sign in to manage your journey.</p>

            <?php if ($nextTarget !== '' && !$loginErrors): ?>
                <div style="background:#eff6ff; border:1px solid #bfdbfe; color:#1e40af; border-radius:6px; padding:10px 14px; font-size:12.5px; margin-bottom:16px;" role="status">
                    Please log in or sign up to continue your inquiry.
                </div>
            <?php endif; ?>

            <?php if ($loginErrors): ?>
                <div class="auth-error" id="serverLoginError" role="alert">
                    <?php foreach ($loginErrors as $loginError): ?>
                        <p><?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="auth-error" id="loginError" role="alert" hidden></div>

            <form id="clientLoginForm" class="login-form" method="post" action="login.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) $_SESSION['login_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="next" value="<?= $esc($nextTarget) ?>">

                <div class="login-field">
                    <label for="email">Email Address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="login-input"
                        placeholder="Enter your email address"
                        value="<?= htmlspecialchars($loginEmail, ENT_QUOTES, 'UTF-8') ?>"
                        maxlength="100"
                        autocomplete="email"
                        required
                    >
                    <small class="auth-field-error" id="emailError"></small>
                </div>

                <div class="login-field">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="login-input"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        />
                        <button type="button" class="toggle-password" id="togglePassword" aria-label="Show or hide password">
                            <img src="../assets/images/eye-closed.png" alt="Hidden password" id="eyeIcon" />
                        </button>
                    </div>
                    <small class="auth-field-error" id="passwordError"></small>
                    <a href="#" class="forgot-password-link" id="forgotPasswordLink">Forgot password?</a>
                </div>

                <button type="submit" class="btn-login-submit">Login</button>
            </form>

            <p class="login-signup">
                <a href="signup.php<?= $nextTarget !== '' ? '?next=' . rawurlencode($nextTarget) : '' ?>" class="signup-link">Sign Up</a>
            </p>

            <footer class="login-card-footer">
                <strong>Teyvat Travel Services</strong>
            </footer>
        </section>
    </main>

    <script>
        document.getElementById("forgotPasswordLink").addEventListener("click", (e) => {
            e.preventDefault();
            alert("Please contact your Teyvat Travel Services administrator to reset your password.");
        });

        document.getElementById("clientLoginForm").addEventListener("submit", (e) => {
            const emailInput = document.getElementById("email");
            const passwordField = document.getElementById("password");
            const loginError = document.getElementById("loginError");
            const serverError = document.getElementById("serverLoginError");
            const emailError = document.getElementById("emailError");
            const passwordError = document.getElementById("passwordError");
            const messages = [];

            const email = emailInput.value.trim();
            const password = passwordField.value;

            emailError.textContent = "";
            passwordError.textContent = "";
            emailInput.classList.remove("invalid");
            passwordField.classList.remove("invalid");
            loginError.hidden = true;
            if (serverError) serverError.hidden = true;

            if (email === "") {
                emailError.textContent = "Please enter your email address.";
                emailInput.classList.add("invalid");
                messages.push("Please enter your email address.");
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                emailError.textContent = "Please enter a valid email address.";
                emailInput.classList.add("invalid");
                messages.push("Please enter a valid email address.");
            }

            if (password === "") {
                passwordError.textContent = "Please enter your password.";
                passwordField.classList.add("invalid");
                messages.push("Please enter your password.");
            }

            if (messages.length) {
                e.preventDefault();
                loginError.textContent = messages[0];
                loginError.hidden = false;
            }
        });

        const passwordInput = document.getElementById("password");
        const togglePassword = document.getElementById("togglePassword");
        const eyeIcon = document.getElementById("eyeIcon");

        if (passwordInput && togglePassword && eyeIcon) {
            passwordInput.type = "password";
            eyeIcon.src = "../assets/images/eye-closed.png";
            eyeIcon.alt = "Hidden password";

            togglePassword.addEventListener("click", function () {
                const isHidden = passwordInput.type === "password";
                passwordInput.type = isHidden ? "text" : "password";
                eyeIcon.src = isHidden ? "../assets/images/eye-open.png" : "../assets/images/eye-closed.png";
                eyeIcon.alt = isHidden ? "Visible password" : "Hidden password";
            });
        }
    </script>
</body>
</html>