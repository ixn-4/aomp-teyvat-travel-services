<?php
// ==================== CLIENT INQUIRY PAGE (INQUIRY.PHP) ====================
// ---------------------------------------------------------------------------
// The traveler name in the top header is resolved server-side (when
// available) from, in order:
//   1. query string   (?full_name= / ?traveler_name= / ?name=)
//   2. POST data      (full_name / traveler_name / name)
//   3. PHP session    (full_name / traveler_name / name / client_name / username)
// If none of those is set, the "Traveler Name" placeholder is shown and
// the script at the bottom of this page falls back to a name stored in
// localStorage / sessionStorage by the sign up or login flow.
// ---------------------------------------------------------------------------
session_start();

// ==================== CACHE-CONTROL HEADERS ====================
// Prevent browser back-button caching of authenticated pages
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

// ==================== TRAVELER NAME RESOLUTION ====================
// Email addresses are never treated as a name: candidates containing
// "@" are skipped (see general-inquiry.php for the same rule).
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - Client Inquiry Management</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/client.css">
</head>
<body>

    <!-- ==================== CLIENT INQUIRY PAGE (INQUIRY.PHP) ==================== -->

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
            <a href="payment-updates.php" class="overview-tab">Payment Updates</a>
        </nav>

        <!-- ==================== HERO SECTION ==================== -->
        <section class="overview-hero">
            <span class="overview-eyebrow">YOUR NEXT JOURNEY STARTS WITH A CONVERSATION</span>
            <h1 class="overview-title">Make Time for Your Teyvat Travel</h1>
            <p class="overview-subtitle">Choose a package, pick your dates, and let our travel team take it from here.</p>
        </section>

        <!-- ==================== INQUIRE NOW CARDS ==================== -->
        <section class="inquiry-section">
            <h2 class="inquire-section-heading">Inquire Now!</h2>

            <div class="inquire-cards-grid">
                <!-- General Inquiry Card -->
                <div class="inquire-card-box">
                    <img src="../assets/images/general-inquiry-card.png" alt="General Inquiry" class="inquire-card-img">
                    <a href="general-inquiry.php" class="btn-inquire-choice">Inquire</a>
                </div>

                <!-- Package Inquiry Card -->
                <div class="inquire-card-box">
                    <img src="../assets/images/package-inquiry-card.png" alt="Package Inquiry" class="inquire-card-img">
                    <a href="package-inquiry.php" class="btn-inquire-choice">Inquire</a>
                </div>
            </div>
        </section>

        <!-- ==================== NAVIGATION LINKS ==================== -->
        <!-- Tab links above point to overview.php / inquiry.php / booking.php / payment.php,
             and each Inquire button on this page navigates to its inquiry form
             (general-inquiry.php or package-inquiry.php). -->
    </main>

    <script>
        /* ==================== TRAVELER NAME (STORAGE FALLBACK) ==================== */
        // Fall back to a traveler name stored by the sign up / login flow
        // when PHP did not already supply one via query, POST, or session.
        (function () {
            var nameSpot = document.querySelector('.traveler-name');
            if (!nameSpot) {
                return;
            }

            var nameFromServer = nameSpot.getAttribute('data-name-from-server') === '1';

            function storedTravelerName() {
                var keys = ['travelerName', 'traveler_name', 'fullName', 'full_name', 'clientName', 'client_name', 'name', 'username'];
                var stores = [];
                try { stores.push(window.localStorage); } catch (e) {}
                try { stores.push(window.sessionStorage); } catch (e) {}

                for (var s = 0; s < stores.length; s++) {
                    for (var k = 0; k < keys.length; k++) {
                        var value = stores[s].getItem(keys[k]);
                        if (value && value.trim() !== '' && value.indexOf('@') === -1) {
                            return value.trim();
                        }
                    }
                }
                return '';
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
                return;
            }

            var storedName = storedTravelerName();
            if (storedName) {
                nameSpot.textContent = storedName;
                markAuthenticated(storedName);
            }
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
</body>
</html>
