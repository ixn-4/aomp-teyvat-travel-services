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
    header('Location: login.php?next=' . rawurlencode('payment-updates.php'));
    exit;
}

$rootDir = dirname(__DIR__);
require_once $rootDir . '/config/db.php';

$esc = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
};

$formatPhp = static function (float|int|string $amount): string {
    $value    = (float) $amount;
    $decimals = ((int) round($value * 100) % 100 === 0) ? 0 : 2;
    return 'Php ' . number_format($value, $decimals);
};

$formatDateTime = static function (?string $raw, string $fallback = '—'): string {
    $trimmed = trim((string) $raw);
    if ($trimmed === '') {
        return $fallback;
    }
    $ts = strtotime($trimmed);
    return $ts !== false ? date('M j, Y · g:i A', $ts) : $fallback;
};

$resolveProofUrl = static function (?string $rawPath) use ($rootDir): string {
    $trimmed = ltrim(str_replace('\\', '/', trim((string) $rawPath)), '/');
    if (
        $trimmed === ''
        || strpos($trimmed, '..') !== false
        || strpos($trimmed, "\0") !== false
        || preg_match('#^uploads/payments/[A-Za-z0-9._/-]+$#', $trimmed) !== 1
    ) {
        return '';
    }
    return is_file($rootDir . '/' . $trimmed) ? ('../' . $trimmed) : '';
};

$statusMetaMap = [
    'Pending Payment'    => [
        'key'        => 'pending',
        'badgeClass' => 'booking-badge-pending-payment',
        'badgeStyle' => '',
    ],
    'Confirming'         => [
        'key'        => 'confirming',
        'badgeClass' => 'payment-badge-confirming',
        'modalClass' => 'payment-detail-badge-confirming',
        'badgeStyle' => '',
    ],
    'Received'           => [
        'key'        => 'received',
        'badgeClass' => 'payment-badge-received',
        'modalClass' => 'payment-detail-badge-received',
        'badgeStyle' => '',
    ],
    'Cancelled'          => [
        'key'        => 'cancelled',
        'badgeClass' => 'booking-badge-cancelled',
        'badgeStyle' => '',
    ],
    'Partially Refunded' => [
        'key'        => 'partially_refunded',
        'badgeClass' => 'payment-badge-refunded',
        'badgeStyle' => 'background:#fef3c7;color:#92400e;border:1px solid #fcd34d;',
    ],
    'Refunded'           => [
        'key'        => 'refunded',
        'badgeClass' => 'payment-badge-refunded',
        'badgeStyle' => 'background:#ede9fe;color:#5b21b6;border:1px solid #c4b5fd;',
    ],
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
        header('Location: login.php?next=' . rawurlencode('payment-updates.php'));
        exit;
    }

    $travelerName = trim((string) ($clientRow['full_name'] ?? '')) ?: 'Traveler';

    $_SESSION['full_name']     = $travelerName;
    $_SESSION['traveler_name'] = $travelerName;
    $_SESSION['name']          = $travelerName;
    $_SESSION['client_name']   = $travelerName;
    $_SESSION['email']         = (string) ($clientRow['email'] ?? '');
} catch (PDOException $e) {
    error_log('Payment updates client lookup failed (client_id=' . $clientId . '): ' . $e->getMessage());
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

$paymentsList = [];
$loadError    = '';

try {
    $payStmt = $pdo->prepare('
        SELECT
            p.payment_id,
            p.booking_id,
            p.payment_type,
            p.payment_option,
            p.amount_paid,
            p.reference_number,
            p.proof_image_path,
            p.payment_status,
            p.submitted_at,
            p.verified_at,
            p.refund_amount,
            p.refund_reference,
            p.refund_reason,
            p.refunded_at,
            b.remaining_balance,
            b.payment_deadline,
            b.booking_status
        FROM payments p
        INNER JOIN bookings b
            ON b.booking_id = p.booking_id
        INNER JOIN package_inquiries pi
            ON pi.package_inquiry_id = b.package_inquiry_id
        WHERE pi.client_id = :client_id
        ORDER BY p.submitted_at DESC, p.payment_id DESC
    ');
    $payStmt->execute([':client_id' => $clientId]);

    foreach ($payStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $pId        = (int) $row['payment_id'];
        $bId        = (int) $row['booking_id'];
        $statusText = trim((string) ($row['payment_status'] ?? 'Pending Payment')) ?: 'Pending Payment';
        $meta       = $statusMetaMap[$statusText] ?? $statusMetaMap['Pending Payment'];

        $paymentType   = trim((string) ($row['payment_type'] ?? ''));
        $paymentOption = trim((string) ($row['payment_option'] ?? ''));
        $refundAmount  = (float) ($row['refund_amount'] ?? 0);
        $hasRefund     = (
            $refundAmount > 0.0
            || in_array($statusText, ['Partially Refunded', 'Refunded'], true)
        );

        $paymentsList[] = [
            'rawPaymentId'     => $pId,
            'paymentRef'       => 'PAY-' . str_pad((string) $pId, 4, '0', STR_PAD_LEFT),
            'rawBookingId'     => $bId,
            'bookingRef'       => 'BK-' . str_pad((string) $bId, 4, '0', STR_PAD_LEFT),
            'bookingStatus'    => trim((string) ($row['booking_status'] ?? '')),
            'paymentType'      => $paymentType !== '' ? $paymentType : '—',
            'paymentOption'    => $paymentOption !== '' ? $paymentOption : '—',
            'paymentLabel'     => ($paymentType !== '' && $paymentOption !== '')
                ? $paymentType . ' — ' . $paymentOption
                : ($paymentType !== '' ? $paymentType : ($paymentOption !== '' ? $paymentOption : '—')),
            'amountPaid'       => $formatPhp($row['amount_paid'] ?? 0),
            'remainingBalance' => $formatPhp($row['remaining_balance'] ?? 0),
            'paymentDeadline'  => $formatDateTime($row['payment_deadline'] ?? null, 'No deadline set'),
            'referenceNumber'  => trim((string) ($row['reference_number'] ?? '')) ?: '—',
            'proofUrl'         => $resolveProofUrl($row['proof_image_path'] ?? null),
            'statusLabel'      => $statusText,
            'statusKey'        => $meta['key'],
            'badgeClass'       => $meta['badgeClass'],
            'modalClass'       => $meta['modalClass'] ?? $meta['badgeClass'],
            'badgeStyle'       => $meta['badgeStyle'],
            'submittedAt'      => $formatDateTime($row['submitted_at'] ?? null),
            'verifiedAt'       => $formatDateTime($row['verified_at'] ?? null, ''),
            'hasRefund'        => $hasRefund,
            'refundAmount'     => $formatPhp($refundAmount),
            'refundReference'  => trim((string) ($row['refund_reference'] ?? '')) ?: '—',
            'refundReason'     => trim((string) ($row['refund_reason'] ?? '')) ?: '—',
            'refundedAt'       => $formatDateTime($row['refunded_at'] ?? null, ''),
        ];
    }
} catch (PDOException $e) {
    error_log('Client payments query failed (client_id=' . $clientId . '): ' . $e->getMessage());
    $loadError = 'Unable to load your payments right now. Please refresh shortly.';
}

$clientCssPath = __DIR__ . '/css/client.css';
$clientCssV    = is_file($clientCssPath) ? (string) filemtime($clientCssPath) : '1';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments — Teyvat Travel Services</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/client.css?v=<?= $esc($clientCssV) ?>">
</head>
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
            <a href="booking.php" class="overview-tab">Booking Updates</a>
            <a href="payment-updates.php" class="overview-tab active" aria-current="page">Payment Updates</a>
        </nav>

        <!-- ==================== PAGE HEADER ==================== -->
        <section class="overview-hero">
            <span class="overview-eyebrow">PAYMENT UPDATES</span>
            <h1 class="overview-title booking-page-title">Payments</h1>
            <p class="overview-subtitle booking-page-subtitle">View your payment status efficiently!</p>
        </section>

        <?php if ($loadError !== ''): ?>
            <div class="auth-error" role="alert">
                <p><?= $esc($loadError) ?></p>
            </div>
        <?php endif; ?>

        <!-- ==================== FILTER TABS ==================== -->
        <section class="client-form-card status-page-section">
            <div class="status-filter-bar">
                <div class="status-category-tabs" role="tablist" aria-label="Payment status filter">
                    <button type="button" class="status-tab status-tab-active" data-category="all" role="tab" aria-selected="true">All Payments</button>
                    <button type="button" class="status-tab" data-category="pending" role="tab" aria-selected="false">Pending Payment</button>
                    <button type="button" class="status-tab" data-category="confirming" role="tab" aria-selected="false">Confirming</button>
                    <button type="button" class="status-tab" data-category="received" role="tab" aria-selected="false">Received</button>
                    <button type="button" class="status-tab" data-category="cancelled" role="tab" aria-selected="false">Cancelled</button>
                    <button type="button" class="status-tab" data-category="refunded" role="tab" aria-selected="false">Refunded</button>
                </div>
            </div>

            <!-- ==================== SEARCH BAR ==================== -->
            <div class="status-search-filter-bar">
                <div class="status-search-box">
                    <label for="paymentSearchInput" class="visually-hidden">Search by booking ID</label>
                    <input type="text" id="paymentSearchInput" class="status-search-input" placeholder="Search by payment ID, booking ID, or reference no.">
                </div>
            </div>

            <!-- ==================== PAYMENTS TABLE ==================== -->
            <div class="status-table-wrap">
                <table class="status-table">
                    <thead>
                        <tr>
                            <th class="status-col-id">Payment ID</th>
                            <th class="status-col-id">Booking ID</th>
                            <th class="status-col-status">Status</th>
                            <th class="status-col-id">Balance</th>
                            <th class="status-col-id">Payment Deadline</th>
                            <th class="status-col-id">Payment Method</th>
                            <th class="status-col-id">Payment</th>
                            <th class="status-col-action">Action</th>
                        </tr>
                    </thead>
                    <tbody id="paymentTableBody">
                        
                    </tbody>
                </table>
            </div>

            <!-- ==================== PAGINATION ==================== -->
            <div class="status-pagination">
                <span class="status-pagination-summary" id="paymentPaginationSummary">Showing 0 of 0 payments</span>
                <div class="status-pagination-controls">
                    <button type="button" class="status-pagination-btn status-pagination-prev" id="paymentPaginationPrev">Previous</button>
                    <span class="status-pagination-page status-pagination-page-active" id="paymentPaginationPage">1</span>
                    <button type="button" class="status-pagination-btn status-pagination-next" id="paymentPaginationNext">Next</button>
                </div>
            </div>

            <!-- ==================== EMPTY STATE ==================== -->
            <div id="paymentEmptyState" class="status-empty-state pkg-hidden">
                <p class="status-empty-text">No payments found.</p>
            </div>
        </section>
    </main>

<!-- ==================== PAYMENT DETAIL MODAL ==================== -->
<div id="paymentDetailModal" class="payment-detail-modal pkg-hidden">
    <div class="payment-detail-modal-overlay"></div>
    <div class="payment-detail-modal-card">
        <div class="payment-detail-modal-header">
            <h3 class="payment-detail-modal-title" id="paymentDetailModalTitle">Payment Details</h3>
            <button type="button" class="payment-detail-modal-close" id="btnClosePaymentDetailModal" aria-label="Close">
                &times;
            </button>
        </div>
        <div class="payment-detail-modal-body">
            <!-- Payment Details card (reusing proceed-payment layout) -->
            <div class="invoice-section">
                <div class="invoice-container proceed-payment-card">
                    <h4 class="invoice-section-title">Payment Details</h4>

                    <!-- Row 1: Booking ID (full width) -->
                    <div class="invoice-field invoice-field-full">
                        <label class="invoice-field-label">Booking ID</label>
                        <input type="text" class="invoice-field-box" id="detailBookingId" readonly>
                    </div>

                    <!-- Row 2: Payment Option (left) | Balance/Remaining Balance (right) -->
                    <div class="invoice-grid">
                        <div class="invoice-field">
                            <label class="invoice-field-label">Payment Option</label>
                            <input type="text" class="invoice-field-box" id="detailPaymentOption" readonly>
                        </div>
                        <div class="invoice-field">
                            <label class="invoice-field-label">Remaining Balance</label>
                            <input type="text" class="invoice-field-box" id="detailRemainingBalance" readonly>
                        </div>
                    </div>

                    <!-- Row 3: Payment Amount (left) | Payment Deadline (right) -->
                    <div class="invoice-grid">
                        <div class="invoice-field">
                            <label class="invoice-field-label">Payment</label>
                            <input type="text" class="invoice-field-box" id="detailPaymentAmount" readonly>
                        </div>
                        <div class="invoice-field">
                            <label class="invoice-field-label">Payment Deadline</label>
                            <input type="text" class="invoice-field-box" id="detailPaymentDeadline" readonly>
                        </div>
                    </div>

                    <!-- Row 4: Payment Methods (left) | Proof of Payment (right) -->
                    <div class="invoice-payment-methods-row">
                        <div class="payment-methods-left">
                            <label class="invoice-field-label">Payment Methods:</label>
                            <div class="payment-methods-logos">
                                <div class="payment-methods-logos-row">
                                    <img src="../assets/images/visa.svg" alt="Visa" class="payment-method-logo">
                                    <img src="../assets/images/bdo.svg" alt="BDO" class="payment-method-logo">
                                    <img src="../assets/images/bpi.svg" alt="BPI" class="payment-method-logo">
                                    <img src="../assets/images/metrobank.svg" alt="Metrobank" class="payment-method-logo">
                                </div>
                                <div class="payment-methods-logos-row">
                                    <img src="../assets/images/gcash.svg" alt="Gcash" class="payment-method-logo">
                                    <img src="../assets/images/mastercard.svg" alt="Mastercard" class="payment-method-logo">
                                    <img src="../assets/images/paymaya.svg" alt="PayMaya" class="payment-method-logo">
                                </div>
                            </div>
                            <div class="payment-reference-field">
                                <label class="invoice-field-label">Payment Reference No:</label>
                                <input type="text" class="invoice-field-box" id="detailPaymentReferenceNo" readonly>
                            </div>
                        </div>
                        <div class="payment-proof-right">
                            <label class="invoice-field-label">Proof of Payment</label>
                            <div class="payment-proof-preview">
                                <img src="../assets/images/package-selector-states.png" alt="Teyvat Travel Services" class="payment-proof-preview-img" id="detailProofPreviewImg">
                            </div>
                            <small id="detailProofFallbackNote" class="pkg-hidden" style="display:block; font-size:11.5px; color:#64748b; margin-top:4px; text-align:right;">No proof image on file</small>
                            <!-- Status button directly below Proof of Payment, right-aligned -->
                            <div class="payment-detail-status-wrapper" id="detailStatusWrapper">
                                <!-- Status button inserted here by JS -->
                            </div>
                        </div>
                    </div>
                    <p id="detailTimestampsLine" style="font-size:12px; color:#64748b; margin-top:14px;"></p>

                    <div id="detailRefundSection" class="pkg-hidden" style="margin-top:14px; padding-top:14px; border-top:1px solid #e2e8f0;">
                        <h4 class="invoice-section-title" style="margin-bottom:10px;">Refund Details</h4>
                        <div class="invoice-grid">
                            <div class="invoice-field">
                                <label class="invoice-field-label" for="detailRefundAmount">Refund Amount</label>
                                <input type="text" class="invoice-field-box" id="detailRefundAmount" readonly>
                            </div>
                            <div class="invoice-field">
                                <label class="invoice-field-label" for="detailRefundReference">Refund Reference No.</label>
                                <input type="text" class="invoice-field-box" id="detailRefundReference" readonly>
                            </div>
                        </div>
                        <div class="invoice-grid" style="margin-top:10px;">
                            <div class="invoice-field">
                                <label class="invoice-field-label" for="detailRefundReason">Reason</label>
                                <input type="text" class="invoice-field-box" id="detailRefundReason" readonly>
                            </div>
                            <div class="invoice-field">
                                <label class="invoice-field-label" for="detailRefundedAt">Refunded At</label>
                                <input type="text" class="invoice-field-box" id="detailRefundedAt" readonly>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Customer Support Footer -->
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
    </div>
</div>
<!-- /PAYMENT DETAIL MODAL -->

<script type="application/json" id="paymentListData"><?= json_encode(
    $paymentsList,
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

    const dataEl = document.getElementById("paymentListData");
    const tbody = document.getElementById("paymentTableBody");
    if (!dataEl || !tbody) return;

    let allPayments = [];
    try { allPayments = JSON.parse(dataEl.textContent || "[]"); } catch (e) { console.error(e); }
    if (!Array.isArray(allPayments)) allPayments = [];

    const PAGE_SIZE = 10;
    let activeCategory = "all";
    let currentPage = 1;

    const filterTabs = document.querySelectorAll(".status-tab[data-category]");
    const searchInput = document.getElementById("paymentSearchInput");
    const tableWrap = document.querySelector(".status-table-wrap");
    const paginationWrap = document.querySelector(".status-pagination");
    const summaryEl = document.getElementById("paymentPaginationSummary");
    const pageEl = document.getElementById("paymentPaginationPage");
    const prevBtn = document.getElementById("paymentPaginationPrev");
    const nextBtn = document.getElementById("paymentPaginationNext");
    const emptyState = document.getElementById("paymentEmptyState");
    const emptyText = emptyState ? emptyState.querySelector(".status-empty-text") : null;

    const modal = document.getElementById("paymentDetailModal");
    const overlay = modal ? modal.querySelector(".payment-detail-modal-overlay") : null;
    const closeBtn = document.getElementById("btnClosePaymentDetailModal");
    const titleEl = document.getElementById("paymentDetailModalTitle");
    const bookingIdEl = document.getElementById("detailBookingId");
    const optionEl = document.getElementById("detailPaymentOption");
    const balanceEl = document.getElementById("detailRemainingBalance");
    const amountEl = document.getElementById("detailPaymentAmount");
    const deadlineEl = document.getElementById("detailPaymentDeadline");
    const refEl = document.getElementById("detailPaymentReferenceNo");
    const proofImg = document.getElementById("detailProofPreviewImg");
    const proofNote = document.getElementById("detailProofFallbackNote");
    const statusWrap = document.getElementById("detailStatusWrapper");
    const timestampsEl = document.getElementById("detailTimestampsLine");
    const refundSec = document.getElementById("detailRefundSection");
    const refundAmtEl = document.getElementById("detailRefundAmount");
    const refundRefEl = document.getElementById("detailRefundReference");
    const refundReasonEl = document.getElementById("detailRefundReason");
    const refundedAtEl = document.getElementById("detailRefundedAt");

    const defaultProofSrc = proofImg ? proofImg.getAttribute("src") : "";
    if (proofImg) {
        proofImg.addEventListener("error", () => {
            if (proofImg.getAttribute("src") !== defaultProofSrc) {
                proofImg.src = defaultProofSrc;
                if (proofNote) proofNote.classList.remove("pkg-hidden");
            }
        });
    }

    function matchesCategory(row) {
        if (activeCategory === "all") return true;
        if (activeCategory === "refunded") {
            return row.statusKey === "refunded" || row.statusKey === "partially_refunded";
        }
        return row.statusKey === activeCategory;
    }

    function getFilteredRows() {
        const query = (searchInput ? searchInput.value : "").trim().toLowerCase();
        return allPayments.filter((p) => {
            if (!matchesCategory(p)) return false;
            if (query !== "") {
                const haystack = [
                    p.paymentRef,
                    String(p.rawPaymentId),
                    p.bookingRef,
                    String(p.rawBookingId),
                    p.paymentType,
                    p.paymentOption,
                    p.referenceNumber,
                    p.statusLabel
                ].join(" ").toLowerCase();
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

    function openModal(p) {
        if (!modal) return;
        if (titleEl) titleEl.textContent = "Payment Details — " + p.paymentRef;
        if (bookingIdEl) bookingIdEl.value = p.bookingRef || "—";
        if (optionEl) optionEl.value = p.paymentLabel || "—";
        if (balanceEl) balanceEl.value = p.remainingBalance || "—";
        if (amountEl) amountEl.value = p.amountPaid || "—";
        if (deadlineEl) deadlineEl.value = p.paymentDeadline || "—";
        if (refEl) refEl.value = p.referenceNumber || "—";

        if (proofImg) {
            if (p.proofUrl) {
                proofImg.src = p.proofUrl;
                proofImg.alt = "Proof of payment for " + p.paymentRef;
                if (proofNote) proofNote.classList.add("pkg-hidden");
            } else {
                proofImg.src = defaultProofSrc;
                proofImg.alt = "No proof image available";
                if (proofNote) proofNote.classList.remove("pkg-hidden");
            }
        }

        if (statusWrap) {
            statusWrap.replaceChildren();
            const badge = document.createElement("span");
            badge.className = "payment-detail-badge " + (p.modalClass || p.badgeClass || "");
            if (p.badgeStyle) badge.style.cssText = p.badgeStyle;
            badge.textContent = p.statusLabel;
            statusWrap.appendChild(badge);
        }

        if (timestampsEl) {
            const parts = [];
            if (p.submittedAt && p.submittedAt !== "—") parts.push("Submitted: " + p.submittedAt);
            if (p.verifiedAt) parts.push("Verified: " + p.verifiedAt);
            timestampsEl.textContent = parts.join("  ·  ");
        }

        if (refundSec) {
            if (p.hasRefund) {
                if (refundAmtEl) refundAmtEl.value = p.refundAmount || "—";
                if (refundRefEl) refundRefEl.value = p.refundReference || "—";
                if (refundReasonEl) refundReasonEl.value = p.refundReason || "—";
                if (refundedAtEl) refundedAtEl.value = p.refundedAt || "Pending processing";
                refundSec.classList.remove("pkg-hidden");
            } else {
                refundSec.classList.add("pkg-hidden");
            }
        }

        modal.classList.remove("pkg-hidden");
        document.body.style.overflow = "hidden";
    }

    function closeModal() {
        if (!modal) return;
        modal.classList.add("pkg-hidden");
        document.body.style.overflow = "";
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
            if (emptyState) {
                emptyState.classList.remove("pkg-hidden");
                emptyState.style.display = "";
            }
            if (emptyText) {
                emptyText.textContent = allPayments.length === 0
                    ? "No payments found yet. Submit a payment from Booking Updates to see it here."
                    : "No payments match your current filter or search.";
            }
            if (summaryEl) summaryEl.textContent = "Showing 0 of 0 payments";
            return;
        }

        if (tableWrap) tableWrap.classList.remove("pkg-hidden");
        if (paginationWrap) paginationWrap.classList.remove("pkg-hidden");
        if (emptyState) emptyState.classList.add("pkg-hidden");

        const startIdx = (currentPage - 1) * PAGE_SIZE;
        const pageRows = filtered.slice(startIdx, startIdx + PAGE_SIZE);

        pageRows.forEach((p) => {
            const tr = document.createElement("tr");

            const statusTd = document.createElement("td");
            statusTd.className = "status-col-status";
            const badge = document.createElement("span");
            badge.className = "payment-badge " + (p.badgeClass || "");
            if (p.badgeStyle) badge.style.cssText = p.badgeStyle;
            badge.textContent = p.statusLabel;
            statusTd.appendChild(badge);

            const methodTd = document.createElement("td");
            methodTd.className = "status-col-id";
            methodTd.textContent = p.paymentType;
            if (p.paymentOption && p.paymentOption !== "—") {
                const subEl = document.createElement("div");
                subEl.style.fontSize = "11.5px";
                subEl.style.color = "#64748b";
                subEl.textContent = p.paymentOption;
                methodTd.appendChild(subEl);
            }

            const actionTd = document.createElement("td");
            actionTd.className = "status-col-action";
            const viewBtn = document.createElement("button");
            viewBtn.type = "button";
            viewBtn.className = "btn-status-view";
            viewBtn.textContent = "View";
            viewBtn.addEventListener("click", () => openModal(p));
            actionTd.appendChild(viewBtn);

            tr.append(
                makeCell("status-col-id", p.paymentRef),
                makeCell("status-col-id", p.bookingRef),
                statusTd,
                makeCell("status-col-id", p.remainingBalance),
                makeCell("status-col-id", p.paymentDeadline),
                methodTd,
                makeCell("status-col-id", p.amountPaid),
                actionTd
            );
            tbody.appendChild(tr);
        });

        const endIdx = Math.min(startIdx + PAGE_SIZE, total);
        if (summaryEl) summaryEl.textContent = `Showing ${startIdx + 1}–${endIdx} of ${total} payment${total !== 1 ? "s" : ""}`;
        if (pageEl) pageEl.textContent = String(currentPage);
        if (prevBtn) prevBtn.disabled = currentPage <= 1;
        if (nextBtn) nextBtn.disabled = currentPage >= totalPages;
    }

    filterTabs.forEach((tab) => {
        tab.addEventListener("click", () => {
            activeCategory = tab.dataset.category || "all";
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
