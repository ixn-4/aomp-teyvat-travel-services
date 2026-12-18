<?php
// ==================== CLIENT OVERVIEW PAGE ====================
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
    <title>Client Overview — Teyvat Travel Services </title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/client.css">
</head>
<body>

    <!-- ==================== CLIENT OVERVIEW PAGE ==================== -->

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
            <a href="overview.php" class="overview-tab active" aria-current="page">Overview</a>
            <a href="inquiry.php" class="overview-tab">Inquiry Management</a>
            <a href="booking.php" class="overview-tab">Booking Updates</a>
            <a href="payment-updates.php" class="overview-tab">Payment Updates</a>
        </nav>

        <!-- ==================== TRAVELER OVERVIEW HERO ==================== -->
        <section class="overview-hero">
            <span class="overview-eyebrow">TRAVELER OVERVIEW</span>
            <h1 class="overview-title">Make Time for Your Teyvat Travel</h1>
            <p class="overview-subtitle">Start planning your next trip, follow your inquiries, and check your booking status.</p>
        </section>

        <!-- ==================== PLAN YOUR TRIP CARDS ==================== -->
        <section class="overview-section">
            <h2 class="overview-section-title">Plan your trip</h2>

            <div class="overview-cards-grid">
                <article class="overview-card">
                    <span class="overview-card-eyebrow">PACKAGE INQUIRY</span>
                    <h3 class="overview-card-title">Package Inquiry</h3>
                    <p class="overview-card-text">Choose a package, travel dates, and group size to request a quote.</p>
                    <div class="overview-card-action">
                        <a href="general-inquiry.php" class="overview-btn-gold">Request a quote</a>
                    </div>
                </article>

                <article class="overview-card">
                    <span class="overview-card-eyebrow">TRAVEL QUESTIONS</span>
                    <h3 class="overview-card-title">General Inquiry</h3>
                    <p class="overview-card-text">Ask about destinations, travel policies, or custom trips.</p>
                    <div class="overview-card-action">
                        <a href="general-inquiry.php" class="overview-btn-gold">Ask a quote</a>
                    </div>
                </article>
            </div>
        </section>

        <!-- ==================== YOUR TRAVEL ACTIVITY SECTION ==================== -->
        <section class="overview-section">
            <h2 class="overview-section-title">Your travel activity</h2>

            <div class="overview-cards-grid">
                <article class="overview-card">
                    <h3 class="overview-card-title">Bookings</h3>
                    <p class="overview-card-text">Check travel dates and payment status.</p>

                    <div class="overview-activity-list" id="overviewBookingsList">
                        <!-- Booking rows rendered dynamically from localStorage bookings data -->
                    </div>
                    <div id="overviewBookingsEmpty" class="overview-activity-empty pkg-hidden">
                        <p class="overview-activity-empty-text">No bookings yet. Submit a package inquiry to see your bookings here.</p>
                    </div>

                    <div class="overview-card-action">
                        <a href="booking.php" class="overview-btn-outline">View all booking</a>
                    </div>
                </article>

                <article class="overview-card">
                    <h3 class="overview-card-title">Inquiries</h3>
                    <p class="overview-card-text">See where your questions and requests stand.</p>

                    <div class="overview-activity-list">
                        <div class="overview-activity-row">
                            <div class="overview-activity-info">
                                <span class="overview-activity-name">General Inquiry</span>
                                <span class="overview-activity-meta">INQ001</span>
                            </div>
                            <span class="overview-badge overview-badge-pending">Pending</span>
                        </div>

                        <div class="overview-activity-row">
                            <div class="overview-activity-info">
                                <span class="overview-activity-name">Package Inquiry</span>
                                <span class="overview-activity-meta">INQ002</span>
                            </div>
                            <span class="overview-badge overview-badge-pending">Pending</span>
                        </div>
                    </div>

                    <div class="overview-card-action">
                        <a href="inquiry.php" class="overview-btn-outline">View all inquiries</a>
                    </div>
                </article>
            </div>
        </section>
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
            // Viewing overview.php with a server-provided (session/query)
            // or stored traveler name means the user is authenticated:
            // sync the flag + name into storage so home.html hides its
            // Login/Sign Up button after clicking "View website".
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
                // Remember the server-provided name for future visits.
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

        /* ==================== BOOKINGS CARD (DYNAMIC FROM localStorage) ====================
         * Renders the "Bookings" activity rows from the traveler's booking records stored
         * in localStorage (same store used by booking.php, incl. temporary ?demo=1 mock data).
         * Graceful fallbacks for missing/null fields; empty state when no bookings exist.
         * TEMPORARY HOOK: reads the demo bookings seeded by booking.php?demo=1 — remove
         * the demo block in booking.php before final deployment.
         */
        (function () {
            var listEl = document.getElementById('overviewBookingsList');
            var emptyEl = document.getElementById('overviewBookingsEmpty');
            if (!listEl) {
                return;
            }

            function escapeHtml(text) {
                var div = document.createElement('div');
                div.textContent = text == null ? '' : String(text);
                return div.innerHTML;
            }

            function getField(item) {
                var keys = Array.prototype.slice.call(arguments, 1);
                for (var i = 0; i < keys.length; i++) {
                    var v = item[keys[i]];
                    if (v !== null && v !== undefined && String(v).trim() !== '') {
                        return v;
                    }
                }
                return '—';
            }

            function statusMap(status) {
                var s = (status || '').trim().toLowerCase().replace(/cancelled/, 'canceled');
                var map = {
                    pending: { label: 'Pending Payment', cls: 'overview-badge-pending-payment' },
                    confirmed: { label: 'Confirmed', cls: 'overview-badge-confirmed' },
                    completed: { label: 'Completed', cls: 'overview-badge-completed' },
                    canceled: { label: 'Canceled', cls: 'overview-badge-canceled' }
                };
                return map[s] || { label: (s ? s.charAt(0).toUpperCase() + s.slice(1) : 'Pending'), cls: 'overview-badge-pending-payment' };
            }

            function renderBookings() {
                var raw = null;
                try { raw = window.localStorage.getItem('bookings'); } catch (e) {}
                var items = [];
                if (raw) {
                    try { items = JSON.parse(raw); } catch (e) { items = []; }
                }
                if (!Array.isArray(items)) {
                    items = [];
                }

                listEl.innerHTML = '';
                if (items.length === 0) {
                    if (emptyEl) {
                        emptyEl.classList.remove('pkg-hidden');
                    }
                    return;
                }
                if (emptyEl) {
                    emptyEl.classList.add('pkg-hidden');
                }

                items.forEach(function (item) {
                    var status = getField(item, 'status') || 'pending';
                    var st = statusMap(status);
                    var name = getField(item, 'package', 'selectedPackage', 'packageName', 'destination');
                    var travelers = getField(item, 'travelers', 'noOfTravelers', 'travelerCount', 'guests');
                    var dates = getField(item, 'travelDates', 'travelDateRange', 'dates', 'travelDate');

                    var metaParts = [];
                    if (dates !== '—') { metaParts.push(dates); }
                    if (travelers !== '—') { metaParts.push(travelers + ' travelers'); }
                    var meta = metaParts.join(' · ') || '—';

                    var row = document.createElement('div');
                    row.className = 'overview-activity-row';
                    row.innerHTML =
                        '<div class="overview-activity-info">' +
                        '<span class="overview-activity-name">' + escapeHtml(name) + '</span>' +
                        '<span class="overview-activity-meta">' + escapeHtml(meta) + '</span>' +
                        '</div>' +
                        '<span class="overview-badge ' + st.cls + '">' + escapeHtml(st.label) + '</span>';
                    listEl.appendChild(row);
                });
            }

            renderBookings();
        })();
    </script>
</body>
</html>
