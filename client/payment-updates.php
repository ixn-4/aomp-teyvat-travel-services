<?php
// ==================== CLIENT PAYMENT UPDATES PAGE (PAYMENT-DETAILS.PHP) ====================
// ---------------------------------------------------------------------------
// The traveler name in the top header
//   1. query string   (?full_name= / ?traveler_name= / ?name=)
//   2. POST data      (full_name / traveler_name / name)
//   3. PHP session    (full_name / traveler_name / name / client_name / username)
// If none of those is set, the "Traveler Name" placeholder is shown.
// ---------------------------------------------------------------------------
session_start();

// ==================== CACHE-CONTROL HEADERS ====================
// Prevent browser back-button caching of authenticated pages
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

// ==================== TRAVELER NAME RESOLUTION ====================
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

$nameFromServer = null;
foreach ($nameSources as $candidate) {
    if (is_string($candidate) && $candidate !== '' && stripos($candidate, '@') === false) {
        $nameFromServer = $candidate;
        break;
    }
}

$travelerName = $nameFromServer ?? 'Traveler Name';

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments — Teyvat Travel Services</title>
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
            <a href="inquiry.php" class="overview-tab">Inquiry Management</a>
            <a href="booking.php" class="overview-tab">Booking Updates</a>
            <a href="payment-updates.php" class="overview-tab active" aria-current="page">Payment Updates</a>
        </nav>

        <!-- ==================== PAGE HEADER ==================== -->
        <section class="overview-hero">
            <span class="overview-eyebrow">PAYMENT UPDATES</span>
            <h1 class="overview-title booking-page-title">Payments</h1>
            <p class="overview-subtitle booking-page-subtitle">View your payment status efficiently!</p>
        </section>

        <!-- ==================== FILTER TABS ==================== -->
        <section class="client-form-card status-page-section">
            <div class="status-filter-bar">
                <div class="status-category-tabs" role="tablist" aria-label="Payment status filter">
                    <button type="button" class="status-tab status-tab-active" data-category="all" role="tab" aria-selected="true">All Payments</button>
                    <button type="button" class="status-tab" data-category="confirming" role="tab" aria-selected="false">Confirming</button>
                    <button type="button" class="status-tab" data-category="received" role="tab" aria-selected="false">Received</button>
                </div>
            </div>

            <!-- ==================== SEARCH BAR ==================== -->
            <div class="status-search-filter-bar">
                <div class="status-search-box">
                    <label for="paymentSearchInput" class="visually-hidden">Search by booking ID</label>
                    <input type="text" id="paymentSearchInput" class="status-search-input" placeholder="Search by booking ID">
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
                        <!-- Temporary dummy payment record for testing -->
                        <tr>
                            <td class="status-col-id">PAY002</td>
                            <td class="status-col-id">BKN001</td>
                            <td class="status-col-status"><span class="payment-badge payment-badge-received">Received</span></td>
                            <td class="status-col-id">Php 20,000</td>
                            <td class="status-col-id">05/26/2027 00:00:00</td>
                            <td class="status-col-id">Full Payment</td>
                            <td class="status-col-id">Php 20,000</td>
                            <td class="status-col-action"><button type="button" class="btn-status-view dummy-view-pay" data-payment-id="PAY002">View</button></td>
                        </tr>
                        <tr>
                            <td class="status-col-id">PAY003</td>
                            <td class="status-col-id">BKN002</td>
                            <td class="status-col-status"><span class="payment-badge payment-badge-confirming">Confirming</span></td>
                            <td class="status-col-id">Php 12,500</td>
                            <td class="status-col-id">12/20/2026 00:00:00</td>
                            <td class="status-col-id">Half Payment</td>
                            <td class="status-col-id">Php 6,250</td>
                            <td class="status-col-action"><button type="button" class="btn-status-view dummy-view-pay" data-payment-id="PAY003">View</button></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- ==================== PAGINATION ==================== -->
            <div class="status-pagination">
                <span class="status-pagination-summary" id="paymentPaginationSummary">Showing 2 of 2 payments</span>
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

    <script>
    // ==================== PAYMENT FILTERS & SEARCH ====================
    (function () {
        const tabs = document.querySelectorAll('.status-tab[data-category]');
        const searchInput = document.getElementById('paymentSearchInput');
        const tableBody = document.getElementById('paymentTableBody');
        const emptyState = document.getElementById('paymentEmptyState');
        const summary = document.getElementById('paymentPaginationSummary');

        let activeCategory = 'all';
        let searchTerm = '';

        const allRows = Array.from(tableBody.querySelectorAll('tr'));

        function matchesCategory(row, category) {
            if (category === 'all') return true;
            const badge = row.querySelector('.payment-badge');
            if (!badge) return false;
            const text = badge.textContent.trim().toLowerCase();
            if (category === 'confirming') return text === 'confirming';
            if (category === 'received') return text === 'received';
            return false;
        }

        function matchesSearch(row, term) {
            if (!term) return true;
            const text = row.textContent.toLowerCase();
            return text.includes(term);
        }

        function render() {
            let visible = 0;
            allRows.forEach((row) => {
                const show = matchesCategory(row, activeCategory) && matchesSearch(row, searchTerm);
                row.style.display = show ? '' : 'none';
                if (show) visible++;
            });

            emptyState.style.display = visible === 0 ? '' : 'none';
            summary.textContent = `Showing ${visible} of ${visible} payment${visible !== 1 ? 's' : ''}`;
        }

        tabs.forEach((tab) => {
            tab.addEventListener('click', function () {
                tabs.forEach((t) => {
                    t.classList.remove('status-tab-active');
                    t.setAttribute('aria-selected', 'false');
                });
                tab.classList.add('status-tab-active');
                tab.setAttribute('aria-selected', 'true');
                activeCategory = tab.getAttribute('data-category');
                render();
            });
        });

        searchInput.addEventListener('input', function () {
            searchTerm = this.value.trim().toLowerCase();
            render();
        });

        // Initial render
        render();

    // ==================== PAYMENT DETAIL MODAL ====================
    // Dummy payment data for both statuses
    const paymentDetailsData = {
        'PAY002': {
            paymentId: 'PAY002',
            bookingId: 'BKN001',
            paymentOption: 'Full Payment',
            paymentAmount: 'Php 20,000',
            remainingBalance: '0',
            paymentDeadline: '05/26/2027 00:00:00',
            paymentReferenceNo: '00001-0002-0003-0004',
            status: 'received'
        },
        'PAY003': {
            paymentId: 'PAY003',
            bookingId: 'BKN002',
            paymentOption: 'Half Payment',
            paymentAmount: 'Php 6,250',
            remainingBalance: 'Php 6,250',
            paymentDeadline: '12/20/2026 00:00:00',
            paymentReferenceNo: '00002-0003-0004-0005',
            status: 'confirming'
        }
    };

    // Payment Detail Modal Elements (lazy-initialized)
    let paymentDetailModal = null;
    let btnClosePaymentDetailModal = null;
    let paymentDetailOverlay = null;
    let detailStatusWrapper = null;

    function initModalElements() {
        if (paymentDetailModal) return; // already initialized
        paymentDetailModal = document.getElementById('paymentDetailModal');
        btnClosePaymentDetailModal = document.getElementById('btnClosePaymentDetailModal');
        paymentDetailOverlay = document.querySelector('.payment-detail-modal-overlay');
        detailStatusWrapper = document.getElementById('detailStatusWrapper');
    }

    // Open payment detail modal with data
    function openPaymentDetailModal(paymentId) {
        initModalElements();
        const data = paymentDetailsData[paymentId];
        if (!data) return;

        // Populate fields
        document.getElementById('detailBookingId').value = data.bookingId;
        document.getElementById('detailPaymentOption').value = data.paymentOption;
        document.getElementById('detailPaymentAmount').value = data.paymentAmount;
        document.getElementById('detailRemainingBalance').value = data.remainingBalance;
        document.getElementById('detailPaymentDeadline').value = data.paymentDeadline;
        document.getElementById('detailPaymentReferenceNo').value = data.paymentReferenceNo;

        // Set modal title with Payment ID
        document.getElementById('paymentDetailModalTitle').textContent = 'Payment Details - ' + data.paymentId;

        // Render status badge based on status
        if (data.status === 'confirming') {
            detailStatusWrapper.innerHTML = '<span class="payment-detail-badge payment-detail-badge-confirming">Confirming</span>';
        } else if (data.status === 'received') {
            detailStatusWrapper.innerHTML = '<span class="payment-detail-badge payment-detail-badge-received">Received</span>';
        }

        // Show modal
        paymentDetailModal.classList.remove('pkg-hidden');
        document.body.style.overflow = 'hidden';
    }

    // Close payment detail modal
    function closePaymentDetailModal() {
        initModalElements();
        paymentDetailModal.classList.add('pkg-hidden');
        document.body.style.overflow = '';
    }

    // Event listeners for modal close (delegated to document to work regardless of initialization order)
    document.addEventListener('click', function(e) {
        if (e.target.closest('#btnClosePaymentDetailModal') || e.target.closest('.payment-detail-modal-overlay')) {
            closePaymentDetailModal();
        }
    });

    // ESC key to close modal
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            initModalElements();
            if (paymentDetailModal && !paymentDetailModal.classList.contains('pkg-hidden')) {
                closePaymentDetailModal();
            }
        }
    });

    // ==================== VIEW BUTTON HOOK ====================
    tableBody.addEventListener('click', function (e) {
        const btn = e.target.closest('.dummy-view-pay');
        if (!btn) return;
        const paymentId = btn.getAttribute('data-payment-id');
        openPaymentDetailModal(paymentId);
    });
    })();
</script>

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
                            <!-- Status button directly below Proof of Payment, right-aligned -->
                            <div class="payment-detail-status-wrapper" id="detailStatusWrapper">
                                <!-- Status button inserted here by JS -->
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
        </div>
    </div>
</div>
<!-- /PAYMENT DETAIL MODAL -->

<script>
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
