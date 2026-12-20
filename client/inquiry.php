<?php
declare(strict_types=1);

// ==================== CLIENT INQUIRY PAGE (INQUIRY.PHP) ====================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ==================== CACHE-CONTROL HEADERS ====================
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: 0');

// ==================== AUTH GUARD ====================
$clientId = (int) ($_SESSION['client_id'] ?? 0);
if (empty($_SESSION['is_authenticated']) || $clientId <= 0) {
    header('Location: login.php?next=' . rawurlencode('inquiry.php'));
    exit;
}

require_once dirname(__DIR__) . '/config/db.php';

$esc = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
};

$travelerName = trim((string) ($_SESSION['full_name'] ?? 'Traveler'));

try {
    $clientStmt = $pdo->prepare('
        SELECT client_id, full_name, email
        FROM clients
        WHERE client_id = :client_id
        LIMIT 1
    ');
    $clientStmt->execute([':client_id' => $clientId]);
    $clientRow = $clientStmt->fetch(PDO::FETCH_ASSOC);

    if ($clientRow === false) {
        $_SESSION = [];
        session_destroy();
        header('Location: login.php?next=' . rawurlencode('inquiry.php'));
        exit;
    }

    $dbName       = trim((string) ($clientRow['full_name'] ?? ''));
    $travelerName = $dbName !== '' ? $dbName : 'Traveler';

    $_SESSION['full_name']     = $travelerName;
    $_SESSION['traveler_name'] = $travelerName;
    $_SESSION['name']          = $travelerName;
    $_SESSION['client_name']   = $travelerName;
    $_SESSION['email']         = (string) ($clientRow['email'] ?? '');
} catch (PDOException $e) {
    error_log('Client inquiry hub lookup failed (client_id=' . $clientId . '): ' . $e->getMessage());
}

if ($travelerName === '') {
    $travelerName = 'Traveler';
}

$clientInitials = 'T';
$nameParts      = preg_split('/\s+/u', $travelerName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
$firstChar      = static function (string $word): string {
    $ch = function_exists('mb_substr') ? mb_substr($word, 0, 1, 'UTF-8') : substr($word, 0, 1);
    return function_exists('mb_strtoupper') ? mb_strtoupper($ch, 'UTF-8') : strtoupper($ch);
};

if (count($nameParts) >= 2) {
    $clientInitials = $firstChar($nameParts[0]) . $firstChar($nameParts[count($nameParts) - 1]);
} elseif (count($nameParts) === 1) {
    $clientInitials = $firstChar($nameParts[0]);
}

$clientCssPath = __DIR__ . '/css/client.css';
$clientCssV    = is_file($clientCssPath) ? (string) filemtime($clientCssPath) : '1';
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

    <link rel="stylesheet" href="css/client.css?v=<?= $esc($clientCssV) ?>">
</head>
<body>

    <!-- ==================== CLIENT INQUIRY PAGE (INQUIRY.PHP) ==================== -->

    <!-- ==================== TOP HEADER ==================== -->
    <header class="client-navbar overview-header">
        <a href="../home.php" class="client-logo">
            <img src="../assets/images/travel-logo-blue.png" alt="Teyvat Travel Services">
        </a>

        <div class="client-nav-right overview-header-actions">
            <a href="../home.php" class="overview-view-website">View website</a>

            <div class="nav-profile">
                <span class="nav-profile-avatar" aria-hidden="true"><?= $esc($clientInitials) ?></span>
                <div class="nav-profile-info">
                    <span class="nav-profile-name traveler-name" data-name-from-server="1" title="<?= $esc($travelerName) ?>">
                        <?= $esc($travelerName) ?>
                    </span>
                    <a href="logout.php" class="nav-profile-link" id="signOutLink">Sign out</a>
                </div>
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
        /* ==================== SIGN OUT CLEANUP ==================== */
        (function () {
            const signOutLink = document.getElementById('signOutLink');
            if (!signOutLink) return;

            signOutLink.addEventListener('click', function () {
                const legacyKeys = [
                    'travelerName', 'traveler_name', 'fullName', 'full_name',
                    'clientName', 'client_name', 'name', 'username',
                    'email', 'emailAddress', 'email_address',
                    'phoneNumber', 'phone_number', 'phone',
                    'isAuthenticated', 'is_authenticated', 'authenticated', 'isLoggedIn',
                    'user', 'currentUser', 'client', 'authToken', 'token',
                    'bookings'
                ];

                [window.localStorage, window.sessionStorage].forEach(function (store) {
                    try {
                        legacyKeys.forEach(function (key) { store.removeItem(key); });
                    } catch (e) {}
                });
            });
        })();
    </script>
</body>
</html>
