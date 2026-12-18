<?php
// ==================== AUTH REDIRECT & VERIFICATION ====================
session_start();

$signupErrors = [];
$fieldErrors = [];
$signupValues = [
    'full_name' => '',
    'phone_number' => '',
    'email' => '',
    'age' => '',
    'username' => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    // ==================== SIGN UP FIELD COLLECTION ====================
    $fullName = $_POST['full_name'] ?? $_POST['fullName'] ?? '';
    $phoneNumber = $_POST['phone_number'] ?? $_POST['phoneNumber'] ?? '';
    $email = $_POST['email'] ?? '';
    $age = $_POST['age'] ?? '';
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? $_POST['confirmPassword'] ?? '';

    $fullName = is_string($fullName) ? trim($fullName) : '';
    $phoneNumber = is_string($phoneNumber) ? trim($phoneNumber) : '';
    $email = is_string($email) ? trim($email) : '';
    $age = is_string($age) ? trim($age) : '';
    $username = is_string($username) ? trim($username) : '';
    $password = is_string($password) ? $password : '';
    $confirmPassword = is_string($confirmPassword) ? $confirmPassword : '';

    // Keep submitted (non-password) values so the form can re-render
    // with them intact when validation fails.
    $signupValues = [
        'full_name' => $fullName,
        'phone_number' => $phoneNumber,
        'email' => $email,
        'age' => $age,
        'username' => $username,
    ];

    // ==================== SIGN UP VERIFICATION ====================
    // TODO(backend registration): persist the verified client (user
    // store + hashed password) here when a database/table exists.
    // Until then, verification = the field checks below.
    if ($fullName === '') {
        $fieldErrors['full_name'] = 'Please enter your full name.';
    }

    if ($phoneNumber === '') {
        $fieldErrors['phone_number'] = 'Please enter your phone number.';
    } elseif (!preg_match('/^[0-9+\s()\-]+$/', $phoneNumber) || strlen(preg_replace('/\D/', '', $phoneNumber)) < 7) {
        $fieldErrors['phone_number'] = 'Please enter a valid phone number.';
    }

    if ($email === '') {
        $fieldErrors['email'] = 'Please enter your email.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $fieldErrors['email'] = 'Please enter a valid email address.';
    }

    if ($age === '') {
        $fieldErrors['age'] = 'Please enter your age.';
    } elseif (filter_var($age, FILTER_VALIDATE_INT) === false || (int) $age < 1 || (int) $age > 120) {
        $fieldErrors['age'] = 'Please enter a valid age.';
    }

    if ($username === '') {
        $fieldErrors['username'] = 'Please enter a username.';
    }

    if ($password === '') {
        $fieldErrors['password'] = 'Please enter a password.';
    }

    if ($confirmPassword === '') {
        $fieldErrors['confirm_password'] = 'Please confirm your password.';
    } elseif ($password !== '' && $confirmPassword !== $password) {
        $fieldErrors['confirm_password'] = 'Passwords do not match.';
    }

    $signupErrors = array_values($fieldErrors);

    // ==================== AUTH REDIRECT ====================
    // Only a fully verified sign-up reaches this point: carry the
    // traveler's name (Full Name, falling back to Username) into the
    // session and the redirect URL so overview.php displays it, and
    // mark the authenticated state for home.html. Any failed check
    // above blocks the redirect and re-renders with clear messages.
    if (!$signupErrors) {
        $travelerName = $fullName !== '' ? $fullName : $username;

        $_SESSION['full_name'] = $travelerName;
        $_SESSION['traveler_name'] = $travelerName;
        $_SESSION['name'] = $travelerName;
        $_SESSION['client_name'] = $travelerName;
        $_SESSION['username'] = $username;
        $_SESSION['email'] = $email;
        $_SESSION['phone_number'] = $phoneNumber;
        // ==================== AUTHENTICATED VIEW WEBSITE STATE ====================
        $_SESSION['is_authenticated'] = true;

        header('Location: overview.php?name=' . urlencode($travelerName));
        exit;
    }
}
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

    <link rel="stylesheet" href="css/client.css">
</head>
<body>

    <!-- CLIENT SIGN UP TOP NAVIGATION -->
    <header class="client-navbar">
        <a href="../home.html" class="client-logo">
            <img src="../assets/images/travel-logo-blue.png" alt="Teyvat Travel Services">
        </a>

        <div class="client-nav-right">
            <a href="../home.html" class="login-home-link">Home &rarr;</a>
        </div>
    </header>

    <!-- MAIN CONTENT -->
    <main class="signup-main">
        <section class="signup-card">
            <h1 class="signup-title">Welcome!</h1>
            <p class="signup-subtitle">Sign up to manage your journeys.</p>

            <?php if ($signupErrors): ?>
                <div class="auth-error" role="alert">
                    <?php foreach ($signupErrors as $signupError): ?>
                        <p><?php echo htmlspecialchars($signupError, ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="auth-error" id="signupError" role="alert" hidden></div>

            <form id="clientSignupForm" class="signup-form" method="post" action="signup.php" novalidate>
                <h2 class="signup-section-label">Profile Details</h2>

                <div class="signup-row">
                    <div class="signup-field">
                        <label for="fullName">Full Name</label>
                        <input type="text" id="fullName" name="full_name" class="signup-input" placeholder="Enter your full name" value="<?php echo htmlspecialchars($signupValues['full_name'], ENT_QUOTES, 'UTF-8'); ?>" autocomplete="name" required>
                        <small class="auth-field-error" id="fullNameError"><?php echo htmlspecialchars($fieldErrors['full_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small>
                    </div>

                    <div class="signup-field">
                        <label for="phoneNumber">Phone Number</label>
                        <input type="tel" id="phoneNumber" name="phone_number" class="signup-input" placeholder="Enter your phone number" value="<?php echo htmlspecialchars($signupValues['phone_number'], ENT_QUOTES, 'UTF-8'); ?>" autocomplete="tel" required>
                        <small class="auth-field-error" id="phoneNumberError"><?php echo htmlspecialchars($fieldErrors['phone_number'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small>
                    </div>
                </div>

                <div class="signup-row">
                    <div class="signup-field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" class="signup-input" placeholder="Enter your email" value="<?php echo htmlspecialchars($signupValues['email'], ENT_QUOTES, 'UTF-8'); ?>" autocomplete="email" required>
                        <small class="auth-field-error" id="emailError"><?php echo htmlspecialchars($fieldErrors['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small>
                    </div>

                    <div class="signup-field">
                        <label for="age">Age</label>
                        <input type="number" id="age" name="age" class="signup-input" placeholder="Enter your age" value="<?php echo htmlspecialchars($signupValues['age'], ENT_QUOTES, 'UTF-8'); ?>" min="0" autocomplete="off" required>
                        <small class="auth-field-error" id="ageError"><?php echo htmlspecialchars($fieldErrors['age'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small>
                    </div>
                </div>

                <h2 class="signup-section-label">Account Details</h2>

                <div class="signup-field">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" class="signup-input" placeholder="Enter your username" value="<?php echo htmlspecialchars($signupValues['username'], ENT_QUOTES, 'UTF-8'); ?>" autocomplete="username" required>
                    <small class="auth-field-error" id="usernameError"><?php echo htmlspecialchars($fieldErrors['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small>
                </div>

                <div class="signup-field">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" class="signup-input" placeholder="Enter a password" autocomplete="new-password" required>
                        <button type="button" class="toggle-password" id="togglePassword" aria-label="Show or hide password" aria-controls="password">
                            <img src="../assets/images/eye-closed.png" alt="Hidden password" id="eyeIcon">
                        </button>
                    </div>
                    <small class="auth-field-error" id="passwordError"><?php echo htmlspecialchars($fieldErrors['password'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small>
                </div>

                <div class="signup-field">
                    <label for="confirmPassword">Confirm Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="confirmPassword" name="confirm_password" class="signup-input" placeholder="Confirm your password" autocomplete="new-password" required>
                        <button type="button" class="toggle-password" id="toggleConfirmPassword" aria-label="Show or hide confirm password" aria-controls="confirmPassword">
                            <img src="../assets/images/eye-closed.png" alt="Hidden confirm password" id="eyeConfirmIcon">
                        </button>
                    </div>
                    <small class="auth-field-error" id="confirmPasswordError"><?php echo htmlspecialchars($fieldErrors['confirm_password'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small>
                </div>

                <button type="submit" class="btn-signup-submit">Sign Up</button>
            </form>

            <p class="signup-login">
                <a href="login.php" class="login-link">Log In</a>
            </p>

            <footer class="signup-card-footer">
                <strong>Teyvat Travel Services</strong>
            </footer>
        </section>
    </main>

    <script>
        /* ==================== AUTH REDIRECT & VERIFICATION (CLIENT-SIDE) ==================== */
        // Mirror the server-side checks so invalid submissions show clear
        // feedback instead of redirecting. Valid submissions store the
        // authenticated state + traveler's name, then submit normally to
        // signup.php, which verifies again and redirects to overview.php.
        document.getElementById("clientSignupForm").addEventListener("submit", function (e) {
            const fields = {
                fullName: document.getElementById("fullName"),
                phoneNumber: document.getElementById("phoneNumber"),
                email: document.getElementById("email"),
                age: document.getElementById("age"),
                username: document.getElementById("username"),
                password: document.getElementById("password"),
                confirmPassword: document.getElementById("confirmPassword")
            };
            const signupError = document.getElementById("signupError");
            const messages = [];

            function setError(input, errorId, message) {
                const errorEl = document.getElementById(errorId);
                if (errorEl) errorEl.textContent = message;
                if (input) input.classList.toggle("invalid", message !== "");
                if (message !== "") messages.push(message);
            }

            Object.values(fields).forEach(function (input) { input.classList.remove("invalid"); });
            ["fullNameError", "phoneNumberError", "emailError", "ageError", "usernameError", "passwordError", "confirmPasswordError"].forEach(function (id) {
                document.getElementById(id).textContent = "";
            });

            const fullName = fields.fullName.value.trim();
            const phoneNumber = fields.phoneNumber.value.trim();
            const email = fields.email.value.trim();
            const age = fields.age.value.trim();
            const username = fields.username.value.trim();
            const password = fields.password.value;
            const confirmPassword = fields.confirmPassword.value;

            if (fullName === "") setError(fields.fullName, "fullNameError", "Please enter your full name.");
            if (phoneNumber === "") {
                setError(fields.phoneNumber, "phoneNumberError", "Please enter your phone number.");
            } else if (!/^[0-9+\s()\-]+$/.test(phoneNumber) || phoneNumber.replace(/\D/g, "").length < 7) {
                setError(fields.phoneNumber, "phoneNumberError", "Please enter a valid phone number.");
            }
            if (email === "") {
                setError(fields.email, "emailError", "Please enter your email.");
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                setError(fields.email, "emailError", "Please enter a valid email address.");
            }
            if (age === "") {
                setError(fields.age, "ageError", "Please enter your age.");
            } else if (!/^\d+$/.test(age) || Number(age) < 1 || Number(age) > 120) {
                setError(fields.age, "ageError", "Please enter a valid age.");
            }
            if (username === "") setError(fields.username, "usernameError", "Please enter a username.");
            if (password === "") setError(fields.password, "passwordError", "Please enter a password.");
            if (confirmPassword === "") {
                setError(fields.confirmPassword, "confirmPasswordError", "Please confirm your password.");
            } else if (password !== "" && confirmPassword !== password) {
                setError(fields.confirmPassword, "confirmPasswordError", "Passwords do not match.");
            }

            if (messages.length) {
                e.preventDefault();
                signupError.textContent = messages[0];
                signupError.hidden = false;
                return;
            }

            // ==================== AUTHENTICATED VIEW WEBSITE STATE ====================
            const travelerName = fullName !== "" ? fullName : username;
            try {
                window.localStorage.setItem("travelerName", travelerName);
                window.localStorage.setItem("fullName", travelerName);
                window.localStorage.setItem("email", email);
                window.localStorage.setItem("emailAddress", email);
                window.localStorage.setItem("phoneNumber", phoneNumber);
                window.localStorage.setItem("phone_number", phoneNumber);
                window.localStorage.setItem("isAuthenticated", "true");
                window.sessionStorage.setItem("travelerName", travelerName);
                window.sessionStorage.setItem("fullName", travelerName);
                window.sessionStorage.setItem("email", email);
                window.sessionStorage.setItem("emailAddress", email);
                window.sessionStorage.setItem("phoneNumber", phoneNumber);
                window.sessionStorage.setItem("phone_number", phoneNumber);
                window.sessionStorage.setItem("isAuthenticated", "true");
            } catch (err) {}
        });

        function setupPasswordToggle(inputId, toggleId, iconId) {
            const passwordInput = document.getElementById(inputId);
            const togglePassword = document.getElementById(toggleId);
            const eyeIcon = document.getElementById(iconId);

            if (!passwordInput || !togglePassword || !eyeIcon) {
                return;
            }

            passwordInput.type = "password";
            eyeIcon.src = "../assets/images/eye-closed.png";

            togglePassword.addEventListener("click", function () {
                const isHidden = passwordInput.type === "password";
                if (isHidden) {
                    passwordInput.type = "text";
                    eyeIcon.src = "../assets/images/eye-open.png";
                    eyeIcon.alt = eyeIcon.alt.replace("Hidden", "Visible");
                } else {
                    passwordInput.type = "password";
                    eyeIcon.src = "../assets/images/eye-closed.png";
                    eyeIcon.alt = eyeIcon.alt.replace("Visible", "Hidden");
                }
            });
        }

        setupPasswordToggle("password", "togglePassword", "eyeIcon");
        setupPasswordToggle("confirmPassword", "toggleConfirmPassword", "eyeConfirmIcon");
    </script>
</body>
</html>
