<?php
session_start();

// ==================== CACHE-CONTROL HEADERS ====================
// Prevent browser back-button caching of authenticated pages
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

// ==================== TRAVELER NAME RESOLUTION ====================
// Resolve the logged-in user's actual name from query/POST/session.
// Email addresses are never treated as a name: candidates containing
// "@" (e.g. an email stored as the login identifier by older sessions)
// are skipped so the Full Name field never shows an address such as
// madlee@gmail.com. The email itself still auto-fills Email Address
// separately below.
$nameSources = [
    $_GET['full_name'] ?? null,
    $_GET['traveler_name'] ?? null,
    $_GET['name'] ?? null,
    $_POST['full_name'] ?? null,
    $_POST['traveler_name'] ?? null,
    $_POST['name'] ?? null,
];

$sessionFirstName = trim((string)($_SESSION['first_name'] ?? ''));
$sessionLastName = trim((string)($_SESSION['last_name'] ?? ''));
$combinedSessionName = trim($sessionFirstName . ' ' . $sessionLastName);
if ($combinedSessionName !== '') {
    $nameSources[] = $combinedSessionName;
}

foreach (['full_name', 'traveler_name', 'name', 'client_name', 'username'] as $nameKey) {
    $nameSources[] = $_SESSION[$nameKey] ?? null;
}

$travelerName = '';
foreach ($nameSources as $nameSource) {
    if (!is_string($nameSource)) {
        continue;
    }
    $nameSource = trim($nameSource);
    if ($nameSource !== '' && strpos($nameSource, '@') === false) {
        $travelerName = $nameSource;
        break;
    }
}

$nameFromServer = $travelerName !== '';

if (!$nameFromServer) {
    $travelerName = 'Traveler Name';
}

// ==================== SESSION AUTO-FILL ====================
// Full Name: same filtered session sources (combined first/last name
// first, then the name aliases). Falls back to empty (placeholder)
// when no real name is stored yet — never to the email address.
$prefillFullName = '';
$sessionNameSources = [];
if ($combinedSessionName !== '') {
    $sessionNameSources[] = $combinedSessionName;
}
foreach (['full_name', 'traveler_name', 'name', 'client_name', 'username'] as $nameKey) {
    $sessionNameSources[] = $_SESSION[$nameKey] ?? null;
}
foreach ($sessionNameSources as $sessionNameSource) {
    if (!is_string($sessionNameSource)) {
        continue;
    }
    $sessionNameSource = trim($sessionNameSource);
    if ($sessionNameSource !== '' && strpos($sessionNameSource, '@') === false) {
        $prefillFullName = $sessionNameSource;
        break;
    }
}

$prefillEmail = trim((string)($_SESSION['email'] ?? ''));
if ($prefillEmail === '') {
    $sessionUsername = $_SESSION['username'] ?? '';
    if (is_string($sessionUsername) && strpos($sessionUsername, '@') !== false) {
        $prefillEmail = trim($sessionUsername);
    }
}

$prefillPhone = trim((string)(
    $_SESSION['phone_number']
    ?? $_SESSION['phoneNumber']
    ?? $_SESSION['phone']
    ?? ''
));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - General Inquiry</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/client.css">
</head>
<body>

    <!-- ==================== TOP HEADER ==================== -->
    <header class="client-navbar overview-header">
        <a href="../home.html" class="client-logo">
            <img src="../assets/images/travel-logo-blue.png" alt="Teyvat Travel Services">
        </a>

        <div class="client-nav-right overview-header-actions">
            <a href="../home.html" class="overview-view-website">View website</a>

            <div class="overview-user-box">
                <span class="overview-traveler-name traveler-name" data-name-from-server="<?php echo $nameFromServer ? '1' : '0'; ?>"><?php echo htmlspecialchars($travelerName, ENT_QUOTES, 'UTF-8'); ?></span>
                <a href="logout.php" class="overview-signout" id="signOutLink">Sign out</a>
            </div>
        </div>
    </header>

    <main class="overview-main">

        <!-- ==================== SUB-NAVIGATION TABS ==================== -->
        <nav class="overview-tabs" aria-label="Client Portal Navigation">
            <a href="overview.php" class="overview-tab">Overview</a>
            <a href="inquiry.php" class="overview-tab active" aria-current="page">Inquiry Management</a>
            <a href="booking.php" class="overview-tab">Booking Updates</a>
        </nav>

        <!-- ==================== HERO SECTION ==================== -->
        <section class="overview-hero">
            <span class="overview-eyebrow">YOUR NEXT JOURNEY STARTS WITH A CONVERSATION</span>
            <h1 class="overview-title">Make Time for Your Teyvat Travel</h1>
            <p class="overview-subtitle">Choose a package, pick your dates, and let our travel team take it from here.</p>
        </section>

        <!-- ==================== GENERAL INQUIRY FORM ==================== -->
        <section class="client-form-card">
            <h2 class="client-form-title">General Inquiry Form</h2>

            <form id="generalInquiryForm" class="client-form" novalidate>
                <div class="client-form-row">
                    <div class="client-form-group">
                        <label for="fullName">Full Name <span class="required-star">*</span></label>
                        <input type="text" id="fullName" name="fullName" class="client-input" placeholder="Your full name" value="<?php echo htmlspecialchars($prefillFullName, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="name" required>
                        <small class="client-error-msg" id="fullNameError"></small>
                    </div>

                    <div class="client-form-group">
                        <label for="emailAddress">Email Address <span class="required-star">*</span></label>
                        <input type="email" id="emailAddress" name="emailAddress" class="client-input" placeholder="you@example.com" value="<?php echo htmlspecialchars($prefillEmail, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="email" required>
                        <small class="client-error-msg" id="emailAddressError"></small>
                    </div>
                </div>

                <div class="client-form-row">
                    <div class="client-form-group client-form-half">
                        <label for="phoneNumber">Phone Number</label>
                        <input type="tel" id="phoneNumber" name="phoneNumber" class="client-input" placeholder="Country code and phone number" value="<?php echo htmlspecialchars($prefillPhone, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="tel">
                        <small class="client-error-msg" id="phoneNumberError"></small>
                    </div>
                </div>

                <div class="client-form-group">
                    <label for="inquiryMessage">Inquiry</label>
                    <textarea id="inquiryMessage" name="inquiryMessage" class="client-textarea" placeholder="Accessibility needs, preferred activities, or anything we should know..."></textarea>
                    <small class="client-error-msg" id="inquiryMessageError"></small>
                </div>

                <p class="client-consent-text">
                    By submitting, you agree that our travel team may contact you about this inquiry.
                </p>

                <div class="client-form-actions">
                    <button type="submit" class="btn-client-submit">Inquire</button>
                </div>
            </form>
        </section>
    </main>

    <script>
        /* ==================== TRAVELER NAME (STORAGE FALLBACK & AUTO-FILL) ==================== */
        // Fall back to a traveler name stored by the sign up / login flow
        // when PHP did not already supply one via query, POST, or session,
        // and use it to auto-fill the (still editable) Full Name input.
        (function () {
            var nameSpot = document.querySelector('.traveler-name');
            if (!nameSpot) {
                return;
            }

            var nameFromServer = nameSpot.getAttribute('data-name-from-server') === '1';

            function storedValue(keys, skipAtSign) {
                var stores = [];
                try { stores.push(window.localStorage); } catch (e) {}
                try { stores.push(window.sessionStorage); } catch (e) {}

                for (var s = 0; s < stores.length; s++) {
                    for (var k = 0; k < keys.length; k++) {
                        var value = stores[s].getItem(keys[k]);
                        if (value && value.trim() !== '') {
                            // Names never contain "@": skip email-like
                            // stored values so Full Name is never filled
                            // with an address (emails are read separately
                            // via the email keys, without this filter).
                            if (skipAtSign && value.indexOf('@') !== -1) {
                                continue;
                            }
                            return value.trim();
                        }
                    }
                }
                return '';
            }

            function storedTravelerName() {
                return storedValue(['travelerName', 'traveler_name', 'fullName', 'full_name', 'clientName', 'client_name', 'name', 'username'], true);
            }

            // ==================== AUTO-FILL CONTACT DETAILS ====================
            // Fill any still-empty Email/Full Name/Phone inputs from the
            // values saved at sign up / login, exactly like the name.
            function autofillContactDetails() {
                var emailInput = document.getElementById('emailAddress');
                if (emailInput && emailInput.value.trim() === '') {
                    var storedEmail = storedValue(['emailAddress', 'email_address', 'email']);
                    if (storedEmail) {
                        emailInput.value = storedEmail;
                    }
                }

                var phoneInput = document.getElementById('phoneNumber');
                if (phoneInput && phoneInput.value.trim() === '') {
                    var storedPhone = storedValue(['phoneNumber', 'phone_number', 'phone']);
                    if (storedPhone) {
                        phoneInput.value = storedPhone;
                    }
                }
            }

            // ==================== AUTHENTICATED VIEW WEBSITE STATE ====================
            function markAuthenticated(name) {
                try {
                    window.localStorage.setItem('travelerName', name);
                    window.localStorage.setItem('fullName', name);
                    window.localStorage.setItem('isAuthenticated', 'true');
                    window.sessionStorage.setItem('travelerName', name);
                    window.sessionStorage.setItem('fullName', name);
                    window.sessionStorage.setItem('isAuthenticated', 'true');
                } catch (e) {}
            }

            if (nameFromServer) {
                markAuthenticated(nameSpot.textContent.trim());
                autofillContactDetails();
                return;
            }

            var storedName = storedTravelerName();
            if (storedName) {
                nameSpot.textContent = storedName;
                markAuthenticated(storedName);

                var fullNameInput = document.getElementById('fullName');
                if (fullNameInput && fullNameInput.value.trim() === '') {
                    fullNameInput.value = storedName;
                }
            }

            autofillContactDetails();
        })();

        /* ==================== SIGN OUT ==================== */
        // Clear any stored client/session state, then follow the link
        // to ../home.html as normal.
        (function () {
            var signOutLink = document.getElementById('signOutLink');
            if (!signOutLink) {
                return;
            }

            signOutLink.addEventListener('click', function (e) {
                e.preventDefault();
                var keys = [
                    'travelerName', 'traveler_name', 'fullName', 'full_name',
                    'clientName', 'client_name', 'name', 'username',
                    'email', 'emailAddress', 'email_address',
                    'phoneNumber', 'phone_number', 'phone',
                    'isAuthenticated', 'is_authenticated', 'authenticated', 'isLoggedIn',
                    'user', 'currentUser', 'client', 'authToken', 'token'
                ];

                [window.localStorage, window.sessionStorage].forEach(function (store) {
                    try {
                        keys.forEach(function (key) { store.removeItem(key); });
                    } catch (e) {}
                });

                window.location.href = 'logout.php';
            });
        })();
    </script>

    <!-- Form validation, inquiry storage, and submission feedback:
         reused from inquiry.html via the shared client script. -->
    <script src="../js/script.js"></script>
</body>
</html>
