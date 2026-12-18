<?php
// ==================== AUTH REDIRECT & VERIFICATION ====================
session_start();

$loginErrors = [];
$loginIdentifier = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $identifier = $_POST['username_or_email'] ?? $_POST['usernameOrEmail'] ?? $_POST['username'] ?? $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $explicitName = $_POST['full_name'] ?? $_POST['traveler_name'] ?? $_POST['name'] ?? '';

    $identifier = is_string($identifier) ? trim($identifier) : '';
    $password = is_string($password) ? $password : '';
    $explicitName = is_string($explicitName) ? trim($explicitName) : '';
    $loginIdentifier = $identifier;

    // ==================== LOGIN VERIFICATION ====================
    // TODO(backend auth): replace this placeholder check with a real
    // credential lookup (user store + password_verify()) when one exists.
    // Until then, verification = validated, non-empty submitted inputs.
    if ($identifier === '') {
        $loginErrors[] = 'Please enter your username or email.';
    }
    if ($password === '') {
        $loginErrors[] = 'Please enter your password.';
    }

    // ==================== AUTH REDIRECT ====================
    // Only verified logins reach this point: carry the traveler's name
    // into the session (and the redirect URL) so overview.php can
    // display it in the traveler name spot. Invalid submissions fall
    // through and re-render this page with the errors above.
    if (!$loginErrors) {

        $travelerName = $explicitName;
        if ($travelerName !== '' && strpos($travelerName, '@') !== false) {
            $travelerName = '';
        }

        if ($travelerName === '') {
            $sessionFirstName = trim((string)($_SESSION['first_name'] ?? ''));
            $sessionLastName = trim((string)($_SESSION['last_name'] ?? ''));
            $combinedName = trim($sessionFirstName . ' ' . $sessionLastName);
            if ($combinedName !== '' && strpos($combinedName, '@') === false) {
                $travelerName = $combinedName;
            }
        }

        if ($travelerName === '') {
            foreach (['full_name', 'traveler_name', 'name', 'client_name'] as $sessionNameKey) {
                $sessionName = $_SESSION[$sessionNameKey] ?? '';
                if (is_string($sessionName)) {
                    $sessionName = trim($sessionName);
                    if ($sessionName !== '' && strpos($sessionName, '@') === false) {
                        $travelerName = $sessionName;
                        break;
                    }
                }
            }
        }

        if ($travelerName === '') {
            if (strpos($identifier, '@') !== false) {
                $localPart = trim(preg_replace('/[._-]+/', ' ', substr($identifier, 0, strpos($identifier, '@'))));
                $travelerName = $localPart !== '' ? ucwords(strtolower($localPart)) : 'Traveler';
            } else {
                $travelerName = $identifier;
            }
        }

        $_SESSION['full_name'] = $travelerName;
        $_SESSION['traveler_name'] = $travelerName;
        $_SESSION['name'] = $travelerName;
        $_SESSION['client_name'] = $travelerName;
        $_SESSION['username'] = $identifier;
        if (strpos($identifier, '@') !== false) {
            $_SESSION['email'] = $identifier;
        }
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
    <title>Teyvat Travel Services - Client Login</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/client.css">
</head>
<body>

    <!-- CLIENT LOGIN TOP NAVIGATION -->
    <header class="client-navbar">
        <a href="../home.html" class="client-logo">
            <img src="../assets/images/travel-logo-blue.png" alt="Teyvat Travel Services">
        </a>

        <div class="client-nav-right">
            <a href="../home.html" class="login-home-link">Home &rarr;</a>
        </div>
    </header>

    <!-- MAIN CONTENT -->
    <main class="login-main">
        <section class="login-card">
            <h1 class="login-title">Welcome back</h1>
            <p class="login-subtitle">Sign in to manage your journey.</p>

            <?php if ($loginErrors): ?>
                <div class="auth-error" role="alert">
                    <?php foreach ($loginErrors as $loginError): ?>
                        <p><?php echo htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="auth-error" id="loginError" role="alert" hidden></div>

            <form id="clientLoginForm" class="login-form" method="post" action="login.php" novalidate>
                <div class="login-field">
                    <label for="usernameOrEmail">Username / Email</label>
                    <input type="text" id="usernameOrEmail" name="username_or_email" class="login-input" placeholder="Enter your username or email" value="<?php echo htmlspecialchars($loginIdentifier, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="username" required>
                    <small class="auth-field-error" id="usernameOrEmailError"></small>
                </div>

                <div class="login-field">
                    <label for="password">Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="password" name="password" class="login-input" placeholder="Enter your password" autocomplete="current-password" required />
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
                <a href="signup.php" class="signup-link">Sign Up</a>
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

        /* ==================== AUTH REDIRECT & VERIFICATION (CLIENT-SIDE) ==================== */
        // Mirror the server-side checks so invalid submissions show clear
        // feedback instead of redirecting. Valid submissions store the
        // traveler's name for overview.php's storage fallback and then
        // submit normally to login.php, which verifies again and
        // redirects to overview.php.
        document.getElementById("clientLoginForm").addEventListener("submit", (e) => {
            const identifierInput = document.getElementById("usernameOrEmail");
            const passwordField = document.getElementById("password");
            const loginError = document.getElementById("loginError");
            const identifierError = document.getElementById("usernameOrEmailError");
            const passwordError = document.getElementById("passwordError");
            const messages = [];

            const identifier = identifierInput.value.trim();
            const password = passwordField.value;

            identifierError.textContent = "";
            passwordError.textContent = "";
            identifierInput.classList.remove("invalid");
            passwordField.classList.remove("invalid");

            if (identifier === "") {
                identifierError.textContent = "Please enter your username or email.";
                identifierInput.classList.add("invalid");
                messages.push("Please enter your username or email.");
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
                return;
            }

            // ==================== AUTHENTICATED VIEW WEBSITE STATE ====================
            // Save the authenticated flag + traveler name consistently so
            // overview.php (and home.html via View Website) can read them.
            // An email identifier is never stored as the name: derive a
            // display name from its local part (madlee@gmail.com -> Madlee)
            // and keep the address itself only under the email keys.
            let displayName = identifier;
            if (identifier.indexOf("@") !== -1) {
                const localPart = identifier.split("@")[0].replace(/[._-]+/g, " ").trim().toLowerCase();
                displayName = localPart !== ""
                    ? localPart.replace(/\b\w/g, function (c) { return c.toUpperCase(); })
                    : "Traveler";
            }
            try {
                window.localStorage.setItem("travelerName", displayName);
                window.localStorage.setItem("fullName", displayName);
                if (identifier.indexOf("@") !== -1) {
                    window.localStorage.setItem("email", identifier);
                    window.localStorage.setItem("emailAddress", identifier);
                    window.sessionStorage.setItem("email", identifier);
                    window.sessionStorage.setItem("emailAddress", identifier);
                }
                window.localStorage.setItem("isAuthenticated", "true");
                window.sessionStorage.setItem("travelerName", displayName);
                window.sessionStorage.setItem("fullName", displayName);
                window.sessionStorage.setItem("isAuthenticated", "true");
            } catch (err) {}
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
                if (isHidden) {
                    passwordInput.type = "text";
                    eyeIcon.src = "../assets/images/eye-open.png";
                    eyeIcon.alt = "Visible password";
                } else {
                    passwordInput.type = "password";
                    eyeIcon.src = "../assets/images/eye-closed.png";
                    eyeIcon.alt = "Hidden password";
                }
            });
        }
    </script>
</body>
</html>
