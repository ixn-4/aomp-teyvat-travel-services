<?php
// ==================== CLIENT INQUIRY STATUS PAGE ====================
session_start();

// ==================== CACHE-CONTROL HEADERS ====================
// Prevent browser back-button caching of authenticated pages
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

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
    <title>Inquiry — Teyvat Travel Services</title>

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
            <a href="payment-updates.php" class="overview-tab">Payment Updates</a>
        </nav>

        <!-- ==================== PAGE HEADER ==================== -->
        <section class="overview-hero">
            <span class="overview-eyebrow">INQUIRY STATUS</span>
            <h1 class="overview-title inquiry-page-title">Inquiries</h1>
            <p class="overview-subtitle inquiry-page-subtitle">View your inquiry status efficiently!</p>
        </section>

        <!-- ==================== FILTER TABS ==================== -->
        <section class="client-form-card status-page-section">
            <div class="status-filter-bar">
                <div class="status-category-tabs" role="tablist" aria-label="Inquiry category filter">
                    <button type="button" class="status-tab status-tab-active" data-category="all" role="tab" aria-selected="true">All Inquiries</button>
                    <button type="button" class="status-tab" data-category="general" role="tab" aria-selected="false">General Inquiry</button>
                    <button type="button" class="status-tab" data-category="package" role="tab" aria-selected="false">Package Inquiry</button>
                </div>
            </div>

            <!-- ==================== SEARCH & STATUS FILTER BAR ==================== -->
            <div class="status-search-filter-bar">
                <div class="status-search-box">
                    <label for="statusSearchInput" class="visually-hidden">Search by Inquiry</label>
                    <input type="text" id="statusSearchInput" class="status-search-input" placeholder="Search by Inquiry">
                </div>
                <div class="status-filter-box">
                    <label for="statusFilterSelect" class="visually-hidden">Filter by Status</label>
                    <select id="statusFilterSelect" class="status-filter-select">
                        <option value="all">All Status</option>
                        <option value="pending">Pending</option>
                    </select>
                </div>
            </div>

            <!-- ==================== INQUIRIES TABLE ==================== -->
            <div class="status-table-wrap">
                <table class="status-table">
                    <thead>
                        <tr>
                            <th class="status-col-id">Inquiry ID</th>
                            <th class="status-col-category">Inquiry Category</th>
                            <th class="status-col-status">Status</th>
                            <th class="status-col-action">Action</th>
                        </tr>
                    </thead>
                    <tbody id="statusTableBody">
                        <!-- Rows injected dynamically by JS -->
                    </tbody>
                </table>
            </div>

            <!-- ==================== PAGINATION ==================== -->
            <div class="status-pagination">
                <span class="status-pagination-summary" id="statusPaginationSummary">Showing 0 of 0 inquiries</span>
                <div class="status-pagination-controls">
                    <button type="button" class="status-pagination-btn status-pagination-prev" id="statusPaginationPrev">Previous</button>
                    <span class="status-pagination-page status-pagination-page-active" id="statusPaginationPage">1</span>
                    <button type="button" class="status-pagination-btn status-pagination-next" id="statusPaginationNext">Next</button>
                </div>
            </div>

            <!-- ==================== EMPTY STATE ==================== -->
            <div id="statusEmptyState" class="status-empty-state pkg-hidden">
                <p class="status-empty-text">No inquiries found. Submit a package or general inquiry to see it here.</p>
                <div class="client-form-actions status-actions" style="margin-top: 16px;">
                    <a href="general-inquiry.php" class="btn-pkg-submit">Submit General Inquiry</a>
                    <a href="package-inquiry.php" class="btn-pkg-submit">Submit Package Inquiry</a>
                </div>
            </div>
        </section>
    </main>

    <script src="../js/script.js"></script>

    <!-- ==================== GENERAL INQUIRY VIEW MODAL ==================== -->
    <div id="generalInquiryModal" class="general-inquiry-modal pkg-hidden">
        <div class="general-inquiry-modal-overlay"></div>
        <div class="general-inquiry-modal-card">
            <div class="general-inquiry-modal-header">
                <h3 class="general-inquiry-modal-title">General Inquiry</h3>
                <button type="button" class="general-inquiry-modal-close" id="btnCloseGeneralInquiryModal" aria-label="Close">×</button>
            </div>
            <div class="general-inquiry-modal-body">
                <!-- Original Inquiry -->
                <div class="general-inquiry-section">
                    <label class="general-inquiry-modal-label">Inquiry</label>
                    <div class="general-inquiry-message-box">
                        <pre class="general-inquiry-message-text" id="generalInquiryMessageText"></pre>
                    </div>
                </div>
                <!-- Admin Reply (conditional, shown only when answered) -->
                <div class="general-inquiry-section general-inquiry-reply-section pkg-hidden" id="generalInquiryReplySection">
                    <div class="general-inquiry-reply-divider"></div>
                    <label class="general-inquiry-modal-label">Reply Message</label>
                    <div class="general-inquiry-message-box">
                        <pre class="general-inquiry-reply-text" id="generalInquiryReplyText"></pre>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== PACKAGE INQUIRY VIEW MODAL ==================== -->
    <div id="packageInquiryModal" class="package-inquiry-modal pkg-hidden">
        <div class="package-inquiry-modal-overlay"></div>
        <div class="package-inquiry-modal-card">
            <div class="package-inquiry-modal-header">
                <h3 class="package-inquiry-modal-title">Package Inquiry</h3>
                <button type="button" class="package-inquiry-modal-close" id="btnClosePackageInquiryModal" aria-label="Close">×</button>
            </div>
            <div class="package-inquiry-modal-body">
                <!-- Travel Details -->
                <div class="package-inquiry-section">
                    <h4 class="package-inquiry-section-title">Travel Details</h4>
                    <div class="package-inquiry-detail-row package-inquiry-detail-full">
                        <label class="package-inquiry-detail-label">Travel Package</label>
                        <span class="package-inquiry-detail-value" id="pkgDetailPkgName">—</span>
                    </div>
                    <div class="package-inquiry-detail-grid">
                        <div class="package-inquiry-detail-col">
                            <label class="package-inquiry-detail-label">Number of Travelers</label>
                            <span class="package-inquiry-detail-value" id="pkgDetailTravelers">—</span>
                        </div>
                        <div class="package-inquiry-detail-col">
                            <label class="package-inquiry-detail-label">Total Price</label>
                            <span class="package-inquiry-detail-value" id="pkgDetailTotalPrice">—</span>
                        </div>
                    </div>
                    <div class="package-inquiry-detail-grid">
                        <div class="package-inquiry-detail-col">
                            <label class="package-inquiry-detail-label">Departure Date</label>
                            <span class="package-inquiry-detail-value" id="pkgDetailDeparture">—</span>
                        </div>
                        <div class="package-inquiry-detail-col">
                            <label class="package-inquiry-detail-label">Return Date</label>
                            <span class="package-inquiry-detail-value" id="pkgDetailReturn">—</span>
                        </div>
                    </div>
                </div>
                <!-- Message/Request -->
                <div class="package-inquiry-section package-inquiry-message-section">
                    <label class="package-inquiry-modal-label">Message/Request</label>
                    <div class="package-inquiry-message-box">
                        <pre class="package-inquiry-message-text" id="pkgDetailMessage"></pre>
                    </div>
                </div>
                <!-- Admin Response (conditional, shown only when accepted/answered) -->
                <div class="package-inquiry-section package-inquiry-admin-section pkg-hidden" id="pkgDetailAdminSection">
                    <div class="package-inquiry-reply-divider"></div>
                    <label class="package-inquiry-modal-label">Admin Response</label>
                    <div class="package-inquiry-message-box">
                        <pre class="package-inquiry-admin-text" id="pkgDetailAdminResponse"></pre>
                    </div>
                    <div class="package-inquiry-admin-status">
                        <span class="package-inquiry-admin-badge" id="pkgDetailAdminBadge"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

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
