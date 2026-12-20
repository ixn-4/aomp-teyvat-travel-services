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
    header('Location: login.php?next=' . rawurlencode('booking.php'));
    exit;
}

require_once dirname(__DIR__) . '/config/db.php';

$esc = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
};

$formatPhp = static function (float|int|string $amount): string {
    $value    = (float) $amount;
    $decimals = ((int) round($value * 100) % 100 === 0) ? 0 : 2;
    return 'Php ' . number_format($value, $decimals);
};

$formatDate = static function (?string $rawDateTime): string {
    $raw = trim((string) $rawDateTime);
    if ($raw === '') {
        return '—';
    }
    $ts = strtotime($raw);
    return $ts !== false ? date('M j, Y', $ts) : '—';
};

$formatTripDates = static function (?string $startDate, int $numDays): array {
    $raw = trim((string) $startDate);
    if ($raw === '') {
        return ['range' => '—', 'start' => '—', 'return' => '—'];
    }
    $start = DateTimeImmutable::createFromFormat('Y-m-d', substr($raw, 0, 10));
    if ($start === false) {
        return ['range' => '—', 'start' => '—', 'return' => '—'];
    }
    $days = max(1, $numDays);
    $end  = $start->modify('+' . ($days - 1) . ' days');

    if ($days === 1) {
        $range = $start->format('M j, Y');
    } elseif ($start->format('Y') === $end->format('Y')) {
        $range = $start->format('m') === $end->format('m')
            ? $start->format('M j') . '–' . $end->format('j, Y')
            : $start->format('M j') . ' – ' . $end->format('M j, Y');
    } else {
        $range = $start->format('M j, Y') . ' – ' . $end->format('M j, Y');
    }

    return [
        'range'  => $range,
        'start'  => $start->format('M j, Y'),
        'return' => $end->format('M j, Y'),
    ];
};

$statusMetaMap = [
    'Pending Payment' => ['key' => 'pending',   'badge' => 'booking-badge-pending-payment'],
    'Confirmed'       => ['key' => 'confirmed', 'badge' => 'booking-badge-confirmed'],
    'Completed'       => ['key' => 'completed', 'badge' => 'booking-badge-completed'],
    'Cancelled'       => ['key' => 'cancelled', 'badge' => 'booking-badge-cancelled'],
];

$travelerName   = trim((string) ($_SESSION['full_name'] ?? 'Traveler'));
$clientInitials = 'T';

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
        header('Location: login.php?next=' . rawurlencode('booking.php'));
        exit;
    }

    $travelerName = trim((string) ($clientRow['full_name'] ?? '')) ?: 'Traveler';

    $_SESSION['full_name']     = $travelerName;
    $_SESSION['traveler_name'] = $travelerName;
    $_SESSION['name']          = $travelerName;
    $_SESSION['client_name']   = $travelerName;
    $_SESSION['email']         = (string) ($clientRow['email'] ?? '');
} catch (PDOException $e) {
    error_log('Bookings page client lookup failed (client_id=' . $clientId . '): ' . $e->getMessage());
}

$nameParts = preg_split('/\s+/u', $travelerName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
$firstChar = static function (string $word): string {
    $ch = function_exists('mb_substr') ? mb_substr($word, 0, 1, 'UTF-8') : substr($word, 0, 1);
    return function_exists('mb_strtoupper') ? mb_strtoupper($ch, 'UTF-8') : strtoupper($ch);
};
if (count($nameParts) >= 2) {
    $clientInitials = $firstChar($nameParts[0]) . $firstChar($nameParts[count($nameParts) - 1]);
} elseif (count($nameParts) === 1) {
    $clientInitials = $firstChar($nameParts[0]);
}

$bookingsList = [];
$loadError    = '';

try {
    $paymentMethodByBooking = [];
    $payStmt = $pdo->prepare("
        SELECT
            p.booking_id,
            p.payment_option,
            p.payment_type
        FROM payments p
        INNER JOIN bookings b
            ON b.booking_id = p.booking_id
        INNER JOIN package_inquiries pi
            ON pi.package_inquiry_id = b.package_inquiry_id
        WHERE pi.client_id = :client_id
          AND p.payment_status IN ('Received', 'Confirming')
        ORDER BY
            FIELD(p.payment_status, 'Received', 'Confirming'),
            p.submitted_at DESC,
            p.payment_id DESC
    ");
    $payStmt->execute([':client_id' => $clientId]);

    foreach ($payStmt->fetchAll(PDO::FETCH_ASSOC) as $pRow) {
        $bId = (int) $pRow['booking_id'];
        if (isset($paymentMethodByBooking[$bId])) {
            continue;
        }
        $opt  = trim((string) ($pRow['payment_option'] ?? ''));
        $type = trim((string) ($pRow['payment_type'] ?? ''));
        $paymentMethodByBooking[$bId] = ($opt !== '' && $type !== '')
            ? $opt . ' (' . $type . ')'
            : ($opt !== '' ? $opt : ($type !== '' ? $type : '—'));
    }

    $bookingsStmt = $pdo->prepare('
        SELECT
            b.booking_id,
            b.remaining_balance,
            b.payment_deadline,
            b.booking_status,
            b.booking_date,
            pi.num_travelers,
            pi.total_price,
            p.package_title,
            p.num_days,
            d.nation_name,
            ps.start_date
        FROM bookings b
        INNER JOIN package_inquiries pi
            ON pi.package_inquiry_id = b.package_inquiry_id
        LEFT JOIN packages p
            ON p.package_id = pi.package_id
        LEFT JOIN destinations d
            ON d.destination_id = p.destination_id
        LEFT JOIN package_schedules ps
            ON ps.schedule_id = pi.schedule_id
        WHERE pi.client_id = :client_id
        ORDER BY b.booking_date DESC, b.booking_id DESC
    ');
    $bookingsStmt->execute([':client_id' => $clientId]);

    foreach ($bookingsStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $bId        = (int) $row['booking_id'];
        $statusText = trim((string) ($row['booking_status'] ?? 'Pending Payment')) ?: 'Pending Payment';
        $meta       = $statusMetaMap[$statusText] ?? $statusMetaMap['Pending Payment'];

        $nationName = trim((string) ($row['nation_name'] ?? ''));
        $pkgTitle   = trim((string) ($row['package_title'] ?? ''));
        $displayPkg = ($nationName !== '' && $pkgTitle !== '' && stripos($pkgTitle, $nationName) === false)
            ? $nationName . ' — ' . $pkgTitle
            : ($pkgTitle !== '' ? $pkgTitle : ($nationName !== '' ? $nationName : 'Travel Package'));

        $dates     = $formatTripDates($row['start_date'] ?? null, (int) ($row['num_days'] ?? 1));
        $travelers = max(0, (int) ($row['num_travelers'] ?? 0));
        $balance   = (float) ($row['remaining_balance'] ?? 0);

        $bookingsList[] = [
            'rawId'            => $bId,
            'ref'              => 'BK-' . str_pad((string) $bId, 4, '0', STR_PAD_LEFT),
            'packageName'      => $displayPkg,
            'travelDates'      => $dates['range'],
            'departure'        => $dates['start'],
            'returnDate'       => $dates['return'],
            'travelers'        => $travelers,
            'totalPrice'       => $formatPhp($row['total_price'] ?? 0),
            'remainingBalance' => $balance,
            'balanceFormatted' => $formatPhp($balance),
            'paymentDeadline'  => $formatDate($row['payment_deadline'] ?? null),
            'paymentMethod'    => $paymentMethodByBooking[$bId] ?? '—',
            'statusLabel'      => $statusText,
            'statusKey'        => $meta['key'],
            'badgeClass'       => $meta['badge'],
        ];
    }
} catch (PDOException $e) {
    error_log('Client bookings list query failed (client_id=' . $clientId . '): ' . $e->getMessage());
    $loadError = 'Unable to load your bookings right now. Please refresh shortly.';
}

$clientCssPath = __DIR__ . '/css/client.css';
$clientCssV    = is_file($clientCssPath) ? (string) filemtime($clientCssPath) : '1';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookings — Teyvat Travel Services</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/client.css?v=<?= $esc($clientCssV) ?>">
<body>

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
            <a href="inquiry-status.php" class="overview-tab">Inquiry Management</a>
            <a href="booking.php" class="overview-tab active" aria-current="page">Booking Updates</a>
            <a href="payment-updates.php" class="overview-tab">Payment Updates</a>
        </nav>

        <!-- ==================== PAGE HEADER ==================== -->
        <section class="overview-hero">
            <span class="overview-eyebrow">BOOKING UPDATES</span>
            <h1 class="overview-title booking-page-title">Bookings</h1>
            <p class="overview-subtitle booking-page-subtitle">View your booking status efficiently!</p>
        </section>

        <?php if ($loadError !== ''): ?>
            <div class="auth-error" role="alert">
                <p><?= $esc($loadError) ?></p>
            </div>
        <?php endif; ?>

        <!-- ==================== FILTER TABS ==================== -->
        <section class="client-form-card status-page-section">
            <div class="status-filter-bar">
                <div class="status-category-tabs" role="tablist" aria-label="Booking status filter">
                    <button type="button" class="status-tab status-tab-active" data-category="all" role="tab" aria-selected="true">All Bookings</button>
                    <button type="button" class="status-tab" data-category="pending" role="tab" aria-selected="false">Pending Payment</button>
                    <button type="button" class="status-tab" data-category="confirmed" role="tab" aria-selected="false">Confirmed</button>
                    <button type="button" class="status-tab" data-category="completed" role="tab" aria-selected="false">Completed</button>
                    <button type="button" class="status-tab" data-category="cancelled" role="tab" aria-selected="false">Cancelled</button>
                </div>
            </div>

            <!-- ==================== SEARCH BAR ==================== -->
            <div class="status-search-filter-bar">
                <div class="status-search-box">
                    <label for="bookingSearchInput" class="visually-hidden">Search by booking ID</label>
                    <input type="text" id="bookingSearchInput" class="status-search-input" placeholder="Search by booking ID or package">
                </div>
            </div>

            <!-- ==================== BOOKINGS TABLE ==================== -->
            <div class="status-table-wrap">
                <table class="status-table">
                    <thead>
                        <tr>
                            <th class="booking-col-id">Booking ID</th>
                            <th class="booking-col-package">Selected Package</th>
                            <th class="booking-col-dates">Travel Dates</th>
                            <th class="booking-col-travelers">No. of Traveler</th>
                            <th class="booking-col-status">Status</th>
                            <th class="booking-col-balance">Balance</th>
                            <th class="booking-col-deadline">Payment Deadline</th>
                            <th class="booking-col-action">Action</th>
                        </tr>
                    </thead>
                    <tbody id="bookingTableBody">
                        <!-- Rows injected dynamically by JS -->
                    </tbody>
                </table>
            </div>

            <!-- ==================== PAGINATION ==================== -->
            <div class="status-pagination">
                <span class="status-pagination-summary" id="bookingPaginationSummary">Showing 0 of 0 bookings</span>
                <div class="status-pagination-controls">
                    <button type="button" class="status-pagination-btn status-pagination-prev" id="bookingPaginationPrev">Previous</button>
                    <span class="status-pagination-page status-pagination-page-active" id="bookingPaginationPage">1</span>
                    <button type="button" class="status-pagination-btn status-pagination-next" id="bookingPaginationNext">Next</button>
                </div>
            </div>

            <!-- ==================== EMPTY STATE ==================== -->
            <div id="bookingEmptyState" class="status-empty-state pkg-hidden">
                <p class="status-empty-text">No bookings found. Submit a package inquiry to see your bookings here.</p>
            </div>
        </section>
    </main>

    <!-- ==================== BOOKING INVOICE MODAL ==================== -->
    <div id="bookingInvoiceModal" class="booking-invoice-modal pkg-hidden">
        <div class="booking-invoice-modal-overlay"></div>
        <div class="booking-invoice-modal-card">
            <div class="booking-invoice-modal-header">
                <h3 class="booking-invoice-modal-title" id="biModalTitle">Booking Invoice: —</h3>
                <button type="button" class="booking-invoice-modal-close" id="btnCloseBookingInvoiceModal" aria-label="Close">×</button>
            </div>
            <div class="booking-invoice-modal-body">
                <!-- Section 1: Travel Details -->
                <div class="invoice-section">
                    <div class="invoice-container">
                        <h4 class="invoice-section-title">Travel Details</h4>
                        <div class="invoice-field invoice-field-full">
                            <label class="invoice-field-label">Travel Package</label>
                            <span class="invoice-field-value invoice-field-box" id="biPackage">—</span>
                        </div>
                        <div class="invoice-grid">
                            <div class="invoice-field">
                                <label class="invoice-field-label">Number of Travelers</label>
                                <span class="invoice-field-value invoice-field-box" id="biTravelers">—</span>
                            </div>
                            <div class="invoice-field">
                                <label class="invoice-field-label">Total Price</label>
                                <span class="invoice-field-value invoice-field-box" id="biTotalPrice">—</span>
                            </div>
                        </div>
                        <div class="invoice-grid">
                            <div class="invoice-field">
                                <label class="invoice-field-label">Departure Date</label>
                                <span class="invoice-field-value invoice-field-box" id="biDeparture">—</span>
                            </div>
                            <div class="invoice-field">
                                <label class="invoice-field-label">Return Date</label>
                                <span class="invoice-field-value invoice-field-box" id="biReturn">—</span>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Section 2: Payment Summary (state-aware) -->
                <div class="invoice-section">
                    <!-- Pending Payment layout -->
                    <div class="invoice-summary invoice-summary-pending pkg-hidden">
                        <!-- Row 4: Payment Options (left) | Balance (right) -->
                        <div class="invoice-payment-grid">
                            <div class="invoice-payment-left">
                                <label class="invoice-field-label">Payment Options</label>
                                <div class="invoice-options">
                                    <ul class="invoice-options-list">
                                        <li>Full Payment</li>
                                        <li>Half Payment</li>
                                        <li>Down Payment</li>
                                        <li>Installment Payment</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="invoice-payment-right">
                                <label class="invoice-field-label">Balance</label>
                                <span class="invoice-field-value invoice-field-box" id="biBalance">—</span>
                            </div>
                        </div>
                        <!-- Row 5: Payment Deadline (left) | Proceed to Payment (right) -->
                        <div class="invoice-payment-action-row">
                            <div class="invoice-deadline-left">
                                <label class="invoice-field-label">Payment Deadline</label>
                                <span class="invoice-field-value invoice-field-box" id="biDeadline">—</span>
                            </div>
                            <div class="invoice-deadline-right">
                                <button type="button" class="btn-invoice-pay btn-invoice-pay-gold" id="btnProceedToPaymentPending">Proceed to Payment</button>
                            </div>
                        </div>
                        <!-- Customer Support Footer (Pending Payment only) -->
                        <div class="invoice-divider"></div>
                        <div class="invoice-support">
                            <h4 class="invoice-support-heading">CUSTOMER SUPPORT</h4>
                            <div class="invoice-contact-row">
                                <div class="invoice-contact-item">
                                    <span class="invoice-contact-icon">
                                        <img src="../assets/images/email-icon.svg" alt="Email" class="invoice-contact-icon-img">
                                    </span> 
                                    <span class="invoice-contact-value">teyvatservicestravel@gmail.com</span>
                                </div>
                                <div class="invoice-contact-item">
                                    <span class="invoice-contact-icon">
                                        <img src="../assets/images/phone-icon.svg" alt="Phone" class="invoice-contact-icon-img">
                                    </span>
                                    <span class="invoice-contact-value">(+63) 912 345 6789</span>
                                </div>
                                <div class="invoice-contact-item">
                                    <span class="invoice-contact-icon">
                                        <img src="../assets/images/location-icon.png" alt="Location" class="invoice-contact-icon-img">
                                    </span>
                                    <span class="invoice-contact-value">Liyue, Teyvat Travel Services</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Confirmed layout (STRICT: shown ONLY when status === "confirmed") -->
                    <div class="invoice-summary invoice-summary-confirmed pkg-hidden">
                        <!-- 3-column summary row -->
                        <div class="invoice-confirmed-row">
                            <div class="invoice-confirmed-item">
                                <span class="invoice-confirmed-label uppercase">REMAINING BALANCE:</span>
                                <span class="invoice-field-value invoice-field-box invoice-confirmed-box" id="biConfirmedBalance">—</span>
                            </div>
                            <div class="invoice-confirmed-item">
                                <span class="invoice-confirmed-label uppercase">PAYMENT METHOD:</span>
                                <span class="invoice-field-value invoice-field-box invoice-confirmed-box" id="biConfirmedMethod">—</span>
                            </div>
                            <div class="invoice-confirmed-item">
                                <span class="invoice-confirmed-label uppercase">PAYMENT DEADLINE:</span>
                                <span class="invoice-field-value invoice-field-box invoice-confirmed-box" id="biConfirmedDeadline">—</span>
                            </div>
                        </div>
                        <!-- Centered vertical stack: Confirmed badge + Proceed to Payment button -->
                        <div class="invoice-confirmed-actions">
                            <span class="invoice-confirmed-badge" id="biStatusBadgeConfirmed">Confirmed</span>
                            <button type="button" class="btn-invoice-pay btn-invoice-pay-gold" id="btnProceedToPaymentConfirmed">Proceed to Payment</button>
                        </div>
                        <!-- Customer Support Footer (Confirmed only) -->
                        <div class="invoice-divider"></div>
                        <div class="invoice-support">
                            <h4 class="invoice-support-heading">CUSTOMER SUPPORT</h4>
                            <div class="invoice-contact-row">
                                <div class="invoice-contact-item">
                                    <span class="invoice-contact-icon">
                                        <img src="../assets/images/email-icon.svg" alt="Email" class="invoice-contact-icon-img">
                                    </span> 
                                    <span class="invoice-contact-value">teyvattravelservices@gmail.com</span>
                                </div>
                                <div class="invoice-contact-item">
                                    <span class="invoice-contact-icon">
                                        <img src="../assets/images/phone-icon.svg" alt="Phone" class="invoice-contact-icon-img">
                                    </span>
                                    <span class="invoice-contact-value">(+63) 9123456710</span>
                                </div>
                                <div class="invoice-contact-item">
                                    <span class="invoice-contact-icon">
                                        <img src="../assets/images/location-icon.png" alt="Location" class="invoice-contact-icon-img">
                                    </span>
                                    <span class="invoice-contact-value">Liyue, Teyvat Travel Services</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Completed layout (STRICT: shown ONLY when status === "completed") -->
                    <div class="invoice-state invoice-state-completed pkg-hidden">
                        <div class="invoice-state-row">
                            <span class="invoice-status-badge invoice-status-badge-completed pkg-hidden" id="biStatusBadgeCompleted">Completed</span>
                        </div>
                        <p class="invoice-state-message" id="biCompletedMessage">Hope you have amazing journey with Teyvat Travel Services!<br>See you on Your Next Journey.</p>
                    </div>
                    <!-- Canceled layout (STRICT: shown ONLY when status === "cancelled") -->
                    <div class="invoice-state invoice-state-cancelled pkg-hidden">
                        <div class="invoice-state-row">
                            <span class="invoice-status-badge invoice-status-badge-cancelled pkg-hidden" id="biStatusBadgeCanceled">Cancelled</span>
                        </div>
                        <p class="invoice-state-message" id="biCanceledMessage">This journey have been cancelled!<br>Our customer service would process your refund</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

<script type="application/json" id="bookingListData"><?= json_encode(
    $bookingsList,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES
) ?></script>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const signOutLink = document.getElementById("signOutLink");
    if (signOutLink) {
        signOutLink.addEventListener("click", () => {
            const legacyKeys = [
                "travelerName", "traveler_name", "fullName", "full_name",
                "clientName", "client_name", "name", "username",
                "email", "emailAddress", "email_address",
                "phoneNumber", "phone_number", "phone",
                "isAuthenticated", "is_authenticated", "authenticated", "isLoggedIn",
                "user", "currentUser", "client", "authToken", "token", "bookings"
            ];
            [window.localStorage, window.sessionStorage].forEach((store) => {
                try { legacyKeys.forEach((k) => store.removeItem(k)); } catch (e) {}
            });
        });
    }

    const dataEl = document.getElementById("bookingListData");
    const tbody = document.getElementById("bookingTableBody");
    if (!dataEl || !tbody) return;

    let allBookings = [];
    try { allBookings = JSON.parse(dataEl.textContent || "[]"); } catch (e) { console.error(e); }
    if (!Array.isArray(allBookings)) allBookings = [];

    const PAGE_SIZE = 10;
    let activeStatus = "all";
    let currentPage = 1;
    let selectedBooking = null;

    const filterTabs = document.querySelectorAll(".status-tab[data-category]");
    const searchInput = document.getElementById("bookingSearchInput");
    const tableWrap = document.querySelector(".status-table-wrap");
    const paginationWrap = document.querySelector(".status-pagination");
    const summaryEl = document.getElementById("bookingPaginationSummary");
    const pageEl = document.getElementById("bookingPaginationPage");
    const prevBtn = document.getElementById("bookingPaginationPrev");
    const nextBtn = document.getElementById("bookingPaginationNext");
    const emptyState = document.getElementById("bookingEmptyState");
    const emptyText = emptyState ? emptyState.querySelector(".status-empty-text") : null;

    const modal = document.getElementById("bookingInvoiceModal");
    const overlay = modal ? modal.querySelector(".booking-invoice-modal-overlay") : null;
    const closeBtn = document.getElementById("btnCloseBookingInvoiceModal");
    const titleEl = document.getElementById("biModalTitle");
    const pkgEl = document.getElementById("biPackage");
    const travelersEl = document.getElementById("biTravelers");
    const priceEl = document.getElementById("biTotalPrice");
    const depEl = document.getElementById("biDeparture");
    const retEl = document.getElementById("biReturn");

    const pendingSec = modal ? modal.querySelector(".invoice-summary-pending") : null;
    const balanceEl = document.getElementById("biBalance");
    const deadlineEl = document.getElementById("biDeadline");
    const payPendingBtn = document.getElementById("btnProceedToPaymentPending");

    const confirmedSec = modal ? modal.querySelector(".invoice-summary-confirmed") : null;
    const confirmedBalanceEl = document.getElementById("biConfirmedBalance");
    const confirmedMethodEl = document.getElementById("biConfirmedMethod");
    const confirmedDeadlineEl = document.getElementById("biConfirmedDeadline");
    const confirmedBadge = document.getElementById("biStatusBadgeConfirmed");
    const payConfirmedBtn = document.getElementById("btnProceedToPaymentConfirmed");

    const completedSec = modal ? modal.querySelector(".invoice-state-completed") : null;
    const completedBadge = document.getElementById("biStatusBadgeCompleted");

    const cancelledSec = modal ? modal.querySelector(".invoice-state-cancelled") : null;
    const cancelledBadge = document.getElementById("biStatusBadgeCanceled");

    function setVisible(el, show) {
        if (!el) return;
        el.classList.toggle("pkg-hidden", !show);
        el.style.display = show ? "" : "none";
    }

    function closeModal() {
        if (!modal) return;
        modal.classList.add("pkg-hidden");
        document.body.style.overflow = "";
        selectedBooking = null;
    }

    function openModal(booking) {
        if (!modal) return;
        selectedBooking = booking;

        if (titleEl) titleEl.textContent = "Booking Invoice: " + booking.ref;
        if (pkgEl) pkgEl.textContent = booking.packageName || "—";
        if (travelersEl) travelersEl.textContent = booking.travelers > 0 ? String(booking.travelers) : "—";
        if (priceEl) priceEl.textContent = booking.totalPrice || "—";
        if (depEl) depEl.textContent = booking.departure || "—";
        if (retEl) retEl.textContent = booking.returnDate || "—";

        setVisible(pendingSec, false);
        setVisible(confirmedSec, false);
        setVisible(completedSec, false);
        setVisible(cancelledSec, false);
        setVisible(payPendingBtn, false);
        setVisible(payConfirmedBtn, false);

        if (booking.statusKey === "pending") {
            setVisible(pendingSec, true);
            if (balanceEl) balanceEl.textContent = booking.balanceFormatted || "—";
            if (deadlineEl) deadlineEl.textContent = booking.paymentDeadline || "—";
            setVisible(payPendingBtn, booking.remainingBalance > 0);
        } else if (booking.statusKey === "confirmed") {
            setVisible(confirmedSec, true);
            if (confirmedBalanceEl) confirmedBalanceEl.textContent = booking.balanceFormatted || "—";
            if (confirmedMethodEl) confirmedMethodEl.textContent = booking.paymentMethod || "—";
            if (confirmedDeadlineEl) confirmedDeadlineEl.textContent = booking.paymentDeadline || "—";
            setVisible(confirmedBadge, true);
            setVisible(payConfirmedBtn, booking.remainingBalance > 0);
        } else if (booking.statusKey === "completed") {
            setVisible(completedSec, true);
            setVisible(completedBadge, true);
        } else if (booking.statusKey === "cancelled") {
            setVisible(cancelledSec, true);
            setVisible(cancelledBadge, true);
        }

        modal.classList.remove("pkg-hidden");
        document.body.style.overflow = "hidden";
    }

    function redirectToPayment() {
        if (!selectedBooking) return;
        const target = "proceed-payment.php?booking_id=" + encodeURIComponent(String(selectedBooking.rawId));
        closeModal();
        window.location.href = target;
    }

    function getFilteredRows() {
        const query = (searchInput ? searchInput.value : "").trim().toLowerCase();
        return allBookings.filter((b) => {
            if (activeStatus !== "all" && b.statusKey !== activeStatus) return false;
            if (query !== "") {
                const haystack = [b.ref, String(b.rawId), b.packageName, b.statusLabel]
                    .join(" ")
                    .toLowerCase();
                if (!haystack.includes(query)) return false;
            }
            return true;
        });
    }

    function makeCell(className, text) {
        const td = document.createElement("td");
        td.className = className;
        td.textContent = text;
        return td;
    }

    function renderTable() {
        const filtered = getFilteredRows();
        const total = filtered.length;
        const totalPages = Math.max(1, Math.ceil(total / PAGE_SIZE));
        if (currentPage > totalPages) currentPage = totalPages;

        tbody.replaceChildren();

        if (total === 0) {
            if (tableWrap) tableWrap.classList.add("pkg-hidden");
            if (paginationWrap) paginationWrap.classList.add("pkg-hidden");
            if (emptyState) emptyState.classList.remove("pkg-hidden");
            if (emptyText) {
                emptyText.textContent = allBookings.length === 0
                    ? "No bookings found. Submit a package inquiry to see your bookings here."
                    : "No bookings match your current filter or search.";
            }
            if (summaryEl) summaryEl.textContent = "Showing 0 of 0 bookings";
            return;
        }

        if (tableWrap) tableWrap.classList.remove("pkg-hidden");
        if (paginationWrap) paginationWrap.classList.remove("pkg-hidden");
        if (emptyState) emptyState.classList.add("pkg-hidden");

        const startIdx = (currentPage - 1) * PAGE_SIZE;
        const pageRows = filtered.slice(startIdx, startIdx + PAGE_SIZE);

        pageRows.forEach((b) => {
            const tr = document.createElement("tr");

            const statusTd = document.createElement("td");
            statusTd.className = "booking-col-status";
            const badge = document.createElement("span");
            badge.className = "booking-badge " + (b.badgeClass || "booking-badge-pending-payment");
            badge.textContent = b.statusLabel;
            statusTd.appendChild(badge);

            const actionTd = document.createElement("td");
            actionTd.className = "booking-col-action";
            const viewBtn = document.createElement("button");
            viewBtn.type = "button";
            viewBtn.className = "btn-status-view";
            viewBtn.textContent = "View";
            viewBtn.addEventListener("click", () => openModal(b));
            actionTd.appendChild(viewBtn);

            tr.append(
                makeCell("booking-col-id", b.ref),
                makeCell("booking-col-package", b.packageName),
                makeCell("booking-col-dates", b.travelDates),
                makeCell("booking-col-travelers", b.travelers > 0 ? String(b.travelers) : "—"),
                statusTd,
                makeCell("booking-col-balance", b.balanceFormatted),
                makeCell("booking-col-deadline", b.paymentDeadline),
                actionTd
            );
            tbody.appendChild(tr);
        });

        const endIdx = Math.min(startIdx + PAGE_SIZE, total);
        if (summaryEl) summaryEl.textContent = `Showing ${startIdx + 1}–${endIdx} of ${total} bookings`;
        if (pageEl) pageEl.textContent = String(currentPage);
        if (prevBtn) prevBtn.disabled = currentPage <= 1;
        if (nextBtn) nextBtn.disabled = currentPage >= totalPages;
    }

    filterTabs.forEach((tab) => {
        tab.addEventListener("click", () => {
            activeStatus = tab.dataset.category || "all";
            filterTabs.forEach((btn) => {
                const isActive = btn === tab;
                btn.classList.toggle("status-tab-active", isActive);
                btn.setAttribute("aria-selected", isActive ? "true" : "false");
            });
            currentPage = 1;
            renderTable();
        });
    });

    if (searchInput) {
        searchInput.addEventListener("input", () => {
            currentPage = 1;
            renderTable();
        });
    }

    if (prevBtn) {
        prevBtn.addEventListener("click", () => {
            if (currentPage > 1) {
                currentPage -= 1;
                renderTable();
            }
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener("click", () => {
            const totalPages = Math.max(1, Math.ceil(getFilteredRows().length / PAGE_SIZE));
            if (currentPage < totalPages) {
                currentPage += 1;
                renderTable();
            }
        });
    }

    if (payPendingBtn) payPendingBtn.addEventListener("click", redirectToPayment);
    if (payConfirmedBtn) payConfirmedBtn.addEventListener("click", redirectToPayment);
    if (closeBtn) closeBtn.addEventListener("click", closeModal);
    if (overlay) overlay.addEventListener("click", closeModal);
    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape" && modal && !modal.classList.contains("pkg-hidden")) {
            closeModal();
        }
    });

    renderTable();
});
</script>

</body>
</html>
