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

if (
    ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
    && !empty($_SESSION['is_authenticated'])
    && !empty($_SESSION['client_id'])
) {
    header('Location: ' . ($nextTarget !== '' ? $nextTarget : 'overview.php'));
    exit;
}

if (empty($_SESSION['signup_csrf'])) {
    $_SESSION['signup_csrf'] = bin2hex(random_bytes(32));
}

$textLength = static function (string $value): int {
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
};

$esc = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
};

$signupErrors = [];
$fieldErrors  = [];
$signupValues = [
    'full_name'    => '',
    'phone_number' => '',
    'email'        => '',
    'age'          => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $postedToken     = $_POST['csrf_token'] ?? '';
    $fullName        = $_POST['full_name'] ?? $_POST['fullName'] ?? '';
    $phoneNumber     = $_POST['phone_number'] ?? $_POST['phoneNumber'] ?? '';
    $email           = $_POST['email'] ?? '';
    $age             = $_POST['age'] ?? '';
    $password        = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? $_POST['confirmPassword'] ?? '';

    $csrfToken       = is_string($postedToken) ? $postedToken : '';
    $fullName        = is_string($fullName) ? trim($fullName) : '';
    $phoneNumber     = is_string($phoneNumber) ? trim($phoneNumber) : '';
    $email           = is_string($email) ? strtolower(trim($email)) : '';
    $age             = is_string($age) ? trim($age) : '';
    $password        = is_string($password) ? $password : '';
    $confirmPassword = is_string($confirmPassword) ? $confirmPassword : '';

    $signupValues = [
        'full_name'    => $fullName,
        'phone_number' => $phoneNumber,
        'email'        => $email,
        'age'          => $age,
    ];

    if (!hash_equals((string) $_SESSION['signup_csrf'], $csrfToken)) {
        $signupErrors[] = 'Your session expired. Please refresh the page and try again.';
    }

    if ($fullName === '') {
        $fieldErrors['full_name'] = 'Please enter your full name.';
    } elseif ($textLength($fullName) > 100) {
        $fieldErrors['full_name'] = 'Full name must be 100 characters or fewer.';
    }

    $phoneDigits = (string) preg_replace('/\D/', '', $phoneNumber);
    if ($phoneNumber === '') {
        $fieldErrors['phone_number'] = 'Please enter your phone number.';
    } elseif ($textLength($phoneNumber) > 20 || !preg_match('/^[0-9+\s()\-]+$/', $phoneNumber) || strlen($phoneDigits) < 7) {
        $fieldErrors['phone_number'] = 'Please enter a valid phone number (up to 20 characters).';
    }

    if ($email === '') {
        $fieldErrors['email'] = 'Please enter your email address.';
    } elseif ($textLength($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $fieldErrors['email'] = 'Please enter a valid email address.';
    }

    if ($age === '') {
        $fieldErrors['age'] = 'Please enter your age.';
    } elseif (preg_match('/^\d+$/', $age) !== 1 || (int) $age < 1 || (int) $age > 120) {
        $fieldErrors['age'] = 'Please enter a valid age (1 to 120).';
    }

    if ($password === '') {
        $fieldErrors['password'] = 'Please enter a password.';
    } elseif (strlen($password) < 8) {
        $fieldErrors['password'] = 'Password must be at least 8 characters long.';
    } elseif (strlen($password) > 72) {
        $fieldErrors['password'] = 'Password must be 72 characters or fewer.';
    }

    if ($confirmPassword === '') {
        $fieldErrors['confirm_password'] = 'Please confirm your password.';
    } elseif ($password !== '' && $confirmPassword !== $password) {
        $fieldErrors['confirm_password'] = 'Passwords do not match.';
    }

    $signupErrors = array_merge($signupErrors, array_values($fieldErrors));

    if (!$signupErrors) {
        try {
            $checkStmt = $pdo->prepare('
                SELECT 1
                FROM clients
                WHERE email = :email
                LIMIT 1
            ');
            $checkStmt->execute([':email' => $email]);

            if ($checkStmt->fetchColumn() !== false) {
                $fieldErrors['email'] = 'An account with this email address already exists.';
                $signupErrors         = array_values($fieldErrors);
            } else {
                $passwordHash = password_hash($password, PASSWORD_BCRYPT);

                $insertStmt = $pdo->prepare('
                    INSERT INTO clients (full_name, email, password_hash, phone, age)
                    VALUES (:full_name, :email, :password_hash, :phone, :age)
                ');
                $insertStmt->execute([
                    ':full_name'     => $fullName,
                    ':email'         => $email,
                    ':password_hash' => $passwordHash,
                    ':phone'         => $phoneNumber,
                    ':age'           => (int) $age,
                ]);

                $newClientId = (int) $pdo->lastInsertId();

                session_regenerate_id(true);
                unset($_SESSION['signup_csrf']);

                $_SESSION['client_id']        = $newClientId;
                $_SESSION['full_name']        = $fullName;
                $_SESSION['traveler_name']    = $fullName;
                $_SESSION['name']             = $fullName;
                $_SESSION['client_name']      = $fullName;
                $_SESSION['email']            = $email;
                $_SESSION['phone_number']     = $phoneNumber;
                $_SESSION['is_authenticated'] = true;

                header('Location: ' . ($nextTarget !== '' ? $nextTarget : 'overview.php'));
                exit;
            }
        } catch (PDOException $e) {
            $driverCode = (int) ($e->errorInfo[1] ?? 0);
            if ($e->getCode() === 23000 && $driverCode === 1062) {
                $fieldErrors['email'] = 'An account with this email address already exists.';
                $signupErrors         = array_values($fieldErrors);
            } else {
                error_log('Client signup insert failed: ' . $e->getMessage());
                $signupErrors[] = 'Unable to create your account right now. Please try again shortly.';
            }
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
    <title>Teyvat Travel Services - Client Sign Up</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/client.css?v=<?= $esc($clientCssV) ?>">
</head>
<body>

    <!-- CLIENT SIGN UP TOP NAVIGATION -->
    <header class="client-navbar">
        <a href="../home.php" class="client-logo">
            <img src="../assets/images/travel-logo-blue.png" alt="Teyvat Travel Services">
        </a>

        <div class="client-nav-right">
            <a href="../home.php" class="login-home-link">Home &rarr;</a>
        </div>
    </header>

    <!-- MAIN CONTENT -->
    <main class="signup-main">
        <section class="signup-card">
            <h1 class="signup-title">Welcome!</h1>
            <p class="signup-subtitle">Sign up to manage your journeys.</p>

            <?php if ($signupErrors): ?>
                <div class="auth-error" id="serverSignupError" role="alert">
                    <?php foreach ($signupErrors as $signupError): ?>
                        <p><?= $esc($signupError) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="auth-error" id="signupError" role="alert" hidden></div>

            <form id="clientSignupForm" class="signup-form" method="post" action="signup.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $esc((string) $_SESSION['signup_csrf']) ?>">
                <input type="hidden" name="next" value="<?= $esc($nextTarget) ?>">

                <h2 class="signup-section-label">Profile Details</h2>

                <div class="signup-row">
                    <div class="signup-field">
                        <label for="fullName">Full Name</label>
                        <input
                            type="text"
                            id="fullName"
                            name="full_name"
                            class="signup-input<?= isset($fieldErrors['full_name']) ? ' invalid' : '' ?>"
                            placeholder="Enter your full name"
                            value="<?= $esc($signupValues['full_name']) ?>"
                            maxlength="100"
                            autocomplete="name"
                            required
                        >
                        <small class="auth-field-error" id="fullNameError"><?= $esc($fieldErrors['full_name'] ?? '') ?></small>
                    </div>

                    <div class="signup-field">
                        <label for="phoneNumber">Phone Number</label>
                        <input
                            type="tel"
                            id="phoneNumber"
                            name="phone_number"
                            class="signup-input<?= isset($fieldErrors['phone_number']) ? ' invalid' : '' ?>"
                            placeholder="Enter your phone number"
                            value="<?= $esc($signupValues['phone_number']) ?>"
                            maxlength="20"
                            autocomplete="tel"
                            required
                        >
                        <small class="auth-field-error" id="phoneNumberError"><?= $esc($fieldErrors['phone_number'] ?? '') ?></small>
                    </div>
                </div>

                <div class="signup-row">
                    <div class="signup-field">
                        <label for="email">Email</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="signup-input<?= isset($fieldErrors['email']) ? ' invalid' : '' ?>"
                            placeholder="Enter your email"
                            value="<?= $esc($signupValues['email']) ?>"
                            maxlength="100"
                            autocomplete="email"
                            required
                        >
                        <small class="auth-field-error" id="emailError"><?= $esc($fieldErrors['email'] ?? '') ?></small>
                    </div>

                    <div class="signup-field">
                        <label for="age">Age</label>
                        <input
                            type="number"
                            id="age"
                            name="age"
                            class="signup-input<?= isset($fieldErrors['age']) ? ' invalid' : '' ?>"
                            placeholder="Enter your age"
                            value="<?= $esc($signupValues['age']) ?>"
                            min="1"
                            max="120"
                            autocomplete="off"
                            required
                        >
                        <small class="auth-field-error" id="ageError"><?= $esc($fieldErrors['age'] ?? '') ?></small>
                    </div>
                </div>

                <h2 class="signup-section-label">Account Security</h2>

                <div class="signup-field">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="signup-input<?= isset($fieldErrors['password']) ? ' invalid' : '' ?>"
                            placeholder="At least 8 characters"
                            minlength="8"
                            maxlength="72"
                            autocomplete="new-password"
                            required
                        >
                        <button type="button" class="toggle-password" id="togglePassword" aria-label="Show or hide password" aria-controls="password">
                            <img src="../assets/images/eye-closed.png" alt="Hidden password" id="eyeIcon">
                        </button>
                    </div>
                    <small class="auth-field-error" id="passwordError"><?= $esc($fieldErrors['password'] ?? '') ?></small>
                </div>

                <div class="signup-field">
                    <label for="confirmPassword">Confirm Password</label>
                    <div class="password-wrapper">
                        <input
                            type="password"
                            id="confirmPassword"
                            name="confirm_password"
                            class="signup-input<?= isset($fieldErrors['confirm_password']) ? ' invalid' : '' ?>"
                            placeholder="Confirm your password"
                            minlength="8"
                            maxlength="72"
                            autocomplete="new-password"
                            required
                        >
                        <button type="button" class="toggle-password" id="toggleConfirmPassword" aria-label="Show or hide confirm password" aria-controls="confirmPassword">
                            <img src="../assets/images/eye-closed.png" alt="Hidden confirm password" id="eyeConfirmIcon">
                        </button>
                    </div>
                    <small class="auth-field-error" id="confirmPasswordError"><?= $esc($fieldErrors['confirm_password'] ?? '') ?></small>
                </div>

                <button type="submit" class="btn-signup-submit">Sign Up</button>
            </form>

            <p class="signup-login">
                <a href="login.php<?= $nextTarget !== '' ? '?next=' . rawurlencode($nextTarget) : '' ?>" class="login-link">Log In</a>
            </p>

            <footer class="signup-card-footer">
                <strong>Teyvat Travel Services</strong>
            </footer>
        </section>
    </main>

    <script>
        document.getElementById("clientSignupForm").addEventListener("submit", function (e) {
            const fields = {
                fullName: document.getElementById("fullName"),
                phoneNumber: document.getElementById("phoneNumber"),
                email: document.getElementById("email"),
                age: document.getElementById("age"),
                password: document.getElementById("password"),
                confirmPassword: document.getElementById("confirmPassword")
            };
            const signupError = document.getElementById("signupError");
            const serverError = document.getElementById("serverSignupError");
            const messages = [];

            function setError(input, errorId, message) {
                const errorEl = document.getElementById(errorId);
                if (errorEl) errorEl.textContent = message;
                if (input) input.classList.toggle("invalid", message !== "");
                if (message !== "") messages.push(message);
            }

            Object.values(fields).forEach(function (input) { input.classList.remove("invalid"); });
            ["fullNameError", "phoneNumberError", "emailError", "ageError", "passwordError", "confirmPasswordError"].forEach(function (id) {
                document.getElementById(id).textContent = "";
            });
            signupError.hidden = true;
            if (serverError) serverError.hidden = true;

            const fullName = fields.fullName.value.trim();
            const phoneNumber = fields.phoneNumber.value.trim();
            const email = fields.email.value.trim();
            const age = fields.age.value.trim();
            const password = fields.password.value;
            const confirmPassword = fields.confirmPassword.value;

            if (fullName === "") {
                setError(fields.fullName, "fullNameError", "Please enter your full name.");
            } else if (fullName.length > 100) {
                setError(fields.fullName, "fullNameError", "Full name must be 100 characters or fewer.");
            }

            if (phoneNumber === "") {
                setError(fields.phoneNumber, "phoneNumberError", "Please enter your phone number.");
            } else if (phoneNumber.length > 20 || !/^[0-9+\s()\-]+$/.test(phoneNumber) || phoneNumber.replace(/\D/g, "").length < 7) {
                setError(fields.phoneNumber, "phoneNumberError", "Please enter a valid phone number (up to 20 characters).");
            }

            if (email === "") {
                setError(fields.email, "emailError", "Please enter your email address.");
            } else if (email.length > 100 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                setError(fields.email, "emailError", "Please enter a valid email address.");
            }

            if (age === "") {
                setError(fields.age, "ageError", "Please enter your age.");
            } else if (!/^\d+$/.test(age) || Number(age) < 1 || Number(age) > 120) {
                setError(fields.age, "ageError", "Please enter a valid age (1 to 120).");
            }

            if (password === "") {
                setError(fields.password, "passwordError", "Please enter a password.");
            } else if (password.length < 8) {
                setError(fields.password, "passwordError", "Password must be at least 8 characters long.");
            } else if (password.length > 72) {
                setError(fields.password, "passwordError", "Password must be 72 characters or fewer.");
            }

            if (confirmPassword === "") {
                setError(fields.confirmPassword, "confirmPasswordError", "Please confirm your password.");
            } else if (password !== "" && confirmPassword !== password) {
                setError(fields.confirmPassword, "confirmPasswordError", "Passwords do not match.");
            }

            if (messages.length) {
                e.preventDefault();
                signupError.textContent = messages[0];
                signupError.hidden = false;
            }
        });

        function setupPasswordToggle(inputId, toggleId, iconId, label) {
            const passwordInput = document.getElementById(inputId);
            const togglePassword = document.getElementById(toggleId);
            const eyeIcon = document.getElementById(iconId);

            if (!passwordInput || !togglePassword || !eyeIcon) {
                return;
            }

            passwordInput.type = "password";
            eyeIcon.src = "../assets/images/eye-closed.png";
            eyeIcon.alt = "Hidden " + label;

            togglePassword.addEventListener("click", function () {
                const isHidden = passwordInput.type === "password";
                passwordInput.type = isHidden ? "text" : "password";
                eyeIcon.src = isHidden ? "../assets/images/eye-open.png" : "../assets/images/eye-closed.png";
                eyeIcon.alt = (isHidden ? "Visible " : "Hidden ") + label;
            });
        }

        setupPasswordToggle("password", "togglePassword", "eyeIcon", "password");
        setupPasswordToggle("confirmPassword", "toggleConfirmPassword", "eyeConfirmIcon", "confirm password");
    </script>
</body>
</html>