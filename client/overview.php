<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: 0');

$clientId = (int) ($_SESSION['client_id'] ?? 0);
if (empty($_SESSION['is_authenticated']) || $clientId <= 0) {
    header('Location: login.php');
    exit;
}

require_once dirname(__DIR__) . '/config/db.php';

$esc = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
};

$formatTripDates = static function (?string $startDate, int $numDays): string {
    $raw = trim((string) $startDate);
    if ($raw === '') {
        return '';
    }
    $start = DateTimeImmutable::createFromFormat('Y-m-d', $raw);
    if ($start === false) {
        return '';
    }
    $days = max(1, $numDays);
    if ($days === 1) {
        return $start->format('M j, Y');
    }
    $end = $start->modify('+' . ($days - 1) . ' days');
    if ($start->format('Y') === $end->format('Y')) {
        return $start->format('m') === $end->format('m')
            ? $start->format('M j') . '–' . $end->format('j, Y')
            : $start->format('M j') . ' – ' . $end->format('M j, Y');
    }
    return $start->format('M j, Y') . ' – ' . $end->format('M j, Y');
};

$formatCreatedDate = static function (?string $dateTime): string {
    $raw = trim((string) $dateTime);
    if ($raw === '') {
        return '';
    }
    $ts = strtotime($raw);
    return $ts !== false ? date('M j, Y', $ts) : '';
};

$bookingBadgeMap = [
    'Pending Payment' => 'overview-badge-pending-payment',
    'Confirmed'       => 'overview-badge-confirmed',
    'Completed'       => 'overview-badge-completed',
    'Cancelled'       => 'overview-badge-cancelled',
];

$inquiryBadgeMap = [
    'Pending'  => 'overview-badge-pending',
    'Accepted' => 'overview-badge-completed',
    'Answered' => 'overview-badge-completed',
    'Declined' => 'overview-badge-cancelled',
    'Closed'   => 'overview-badge-confirmed',
];

$travelerName    = trim((string) ($_SESSION['full_name'] ?? 'Traveler'));
$recentBookings  = [];
$recentInquiries = [];
$activityError   = '';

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
        header('Location: login.php');
        exit;
    }

    $dbName       = trim((string) ($clientRow['full_name'] ?? ''));
    $travelerName = $dbName !== '' ? $dbName : 'Traveler';

    $_SESSION['full_name']     = $travelerName;
    $_SESSION['traveler_name'] = $travelerName;
    $_SESSION['name']          = $travelerName;
    $_SESSION['client_name']   = $travelerName;
    $_SESSION['email']         = (string) ($clientRow['email'] ?? '');

    $bookingsStmt = $pdo->prepare('
        SELECT
            b.booking_id,
            b.booking_status,
            b.booking_date,
            pi.num_travelers,
            p.package_title,
            p.num_days,
            ps.start_date
        FROM bookings b
        INNER JOIN package_inquiries pi
            ON pi.package_inquiry_id = b.package_inquiry_id
        LEFT JOIN packages p
            ON p.package_id = pi.package_id
        LEFT JOIN package_schedules ps
            ON ps.schedule_id = pi.schedule_id
        WHERE pi.client_id = :client_id
        ORDER BY b.booking_date DESC, b.booking_id DESC
        LIMIT 5
    ');
    $bookingsStmt->execute([':client_id' => $clientId]);
    $recentBookings = $bookingsStmt->fetchAll(PDO::FETCH_ASSOC);

    $inquiriesStmt = $pdo->prepare("
        SELECT inquiry_type, inquiry_id, title, status, created_at
        FROM (
            SELECT
                'General' AS inquiry_type,
                g.general_inquiry_id AS inquiry_id,
                'General Inquiry' AS title,
                CAST(g.status AS CHAR) AS status,
                g.created_at AS created_at
            FROM general_inquiries g
            WHERE g.client_id = :general_client_id

            UNION ALL

            SELECT
                'Package' AS inquiry_type,
                pi.package_inquiry_id AS inquiry_id,
                COALESCE(NULLIF(TRIM(p.package_title), ''), 'Package Inquiry') AS title,
                CAST(pi.status AS CHAR) AS status,
                pi.created_at AS created_at
            FROM package_inquiries pi
            LEFT JOIN packages p
                ON p.package_id = pi.package_id
            WHERE pi.client_id = :package_client_id
        ) AS combined_inquiries
        ORDER BY created_at DESC, inquiry_id DESC
        LIMIT 5
    ");
    $inquiriesStmt->execute([
        ':general_client_id' => $clientId,
        ':package_client_id' => $clientId,
    ]);
    $recentInquiries = $inquiriesStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('Client overview load failed (client_id=' . $clientId . '): ' . $e->getMessage());
    $activityError = 'Unable to load your latest travel activity right now. Please refresh shortly.';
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
    <title>Client Overview — Teyvat Travel Services </title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/client.css?v=<?= $esc($clientCssV) ?>">
</head>
<body>

    <!-- ==================== CLIENT OVERVIEW PAGE ==================== -->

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
            <a href="overview.php" class="overview-tab active" aria-current="page">Overview</a>
            <a href="inquiry-status.php" class="overview-tab">Inquiry Management</a>
            <a href="booking.php" class="overview-tab">Booking Updates</a>
            <a href="payment-updates.php" class="overview-tab">Payment Updates</a>
        </nav>

        <!-- ==================== TRAVELER OVERVIEW HERO ==================== -->
        <section class="overview-hero">
            <span class="overview-eyebrow">TRAVELER OVERVIEW</span>
            <h1 class="overview-title">Make Time for Your Teyvat Travel</h1>
            <p class="overview-subtitle">Start planning your next trip, follow your inquiries, and check your booking status.</p>
        </section>

        <?php if ($activityError !== ''): ?>
            <div class="auth-error" role="alert">
                <p><?= $esc($activityError) ?></p>
            </div>
        <?php endif; ?>

        <!-- ==================== PLAN YOUR TRIP CARDS ==================== -->
        <section class="overview-section">
            <h2 class="overview-section-title">Plan your trip</h2>

            <div class="overview-cards-grid">
                <article class="overview-card">
                    <span class="overview-card-eyebrow">PACKAGE INQUIRY</span>
                    <h3 class="overview-card-title">Package Inquiry</h3>
                    <p class="overview-card-text">Choose a package, travel dates, and group size to request a quote.</p>
                    <div class="overview-card-action">
                        <a href="package-inquiry.php" class="overview-btn-gold">Request a quote</a>
                    </div>
                </article>

                <article class="overview-card">
                    <span class="overview-card-eyebrow">TRAVEL QUESTIONS</span>
                    <h3 class="overview-card-title">General Inquiry</h3>
                    <p class="overview-card-text">Ask about destinations, travel policies, or custom trips.</p>
                    <div class="overview-card-action">
                        <a href="general-inquiry.php" class="overview-btn-gold">Ask a question</a>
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

                    <?php if (empty($recentBookings)): ?>
                        <div id="overviewBookingsEmpty" class="overview-activity-empty">
                            <p class="overview-activity-empty-text">No bookings yet. Submit a package inquiry to see your bookings here.</p>
                        </div>
                    <?php else: ?>
                        <div class="overview-activity-list" id="overviewBookingsList">
                            <?php foreach ($recentBookings as $booking): ?>
                                <?php
                                    $bId       = (int) $booking['booking_id'];
                                    $pkgName   = trim((string) ($booking['package_title'] ?? '')) ?: ('Booking #' . $bId);
                                    $dateText  = $formatTripDates($booking['start_date'] ?? null, (int) ($booking['num_days'] ?? 1));
                                    $travelers = max(0, (int) ($booking['num_travelers'] ?? 0));
                                    $metaParts = [];
                                    if ($dateText !== '') {
                                        $metaParts[] = $dateText;
                                    }
                                    if ($travelers > 0) {
                                        $metaParts[] = $travelers . ($travelers === 1 ? ' traveler' : ' travelers');
                                    }
                                    $metaText   = !empty($metaParts) ? implode(' · ', $metaParts) : ('Booking #' . $bId);
                                    $statusText = trim((string) ($booking['booking_status'] ?? 'Pending Payment'));
                                    $badgeClass = $bookingBadgeMap[$statusText] ?? 'overview-badge-pending-payment';
                                ?>
                                <div class="overview-activity-row">
                                    <div class="overview-activity-info">
                                        <span class="overview-activity-name"><?= $esc($pkgName) ?></span>
                                        <span class="overview-activity-meta"><?= $esc($metaText) ?></span>
                                    </div>
                                    <span class="overview-badge <?= $esc($badgeClass) ?>"><?= $esc($statusText) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="overview-card-action">
                        <a href="booking.php" class="overview-btn-outline">View all bookings</a>
                    </div>
                </article>

                <article class="overview-card">
                    <h3 class="overview-card-title">Inquiries</h3>
                    <p class="overview-card-text">See where your questions and requests stand.</p>

                    <?php if (empty($recentInquiries)): ?>
                        <div id="overviewInquiriesEmpty" class="overview-activity-empty">
                            <p class="overview-activity-empty-text">No inquiries yet. Send a package or general inquiry to track it here.</p>
                        </div>
                    <?php else: ?>
                        <div class="overview-activity-list" id="overviewInquiriesList">
                            <?php foreach ($recentInquiries as $inquiry): ?>
                                <?php
                                    $inqType    = (string) ($inquiry['inquiry_type'] ?? 'General');
                                    $inqId      = (int) ($inquiry['inquiry_id'] ?? 0);
                                    $inqTitle   = trim((string) ($inquiry['title'] ?? '')) ?: ($inqType . ' Inquiry');
                                    $inqDate    = $formatCreatedDate($inquiry['created_at'] ?? null);
                                    $metaParts  = [$inqType . ' Inquiry', '#' . $inqId];
                                    if ($inqDate !== '') {
                                        $metaParts[] = $inqDate;
                                    }
                                    $statusText = trim((string) ($inquiry['status'] ?? 'Pending'));
                                    $badgeClass = $inquiryBadgeMap[$statusText] ?? 'overview-badge-pending';
                                ?>
                                <div class="overview-activity-row">
                                    <div class="overview-activity-info">
                                        <span class="overview-activity-name"><?= $esc($inqTitle) ?></span>
                                        <span class="overview-activity-meta"><?= $esc(implode(' · ', $metaParts)) ?></span>
                                    </div>
                                    <span class="overview-badge <?= $esc($badgeClass) ?>"><?= $esc($statusText) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="overview-card-action">
                        <a href="inquiry-status.php" class="overview-btn-outline">View all inquiries</a>
                    </div>
                </article>
            </div>
        </section>
    </main>

    <script>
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
