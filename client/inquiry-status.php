<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: 0');

$nextPage = 'inquiry-status.php';
$clientId = (int) ($_SESSION['client_id'] ?? 0);
if (empty($_SESSION['is_authenticated']) || $clientId <= 0) {
    header('Location: login.php?next=' . rawurlencode($nextPage));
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

$formatTripDatePair = static function (?string $startDate, int $numDays): array {
    $raw = trim((string) $startDate);
    if ($raw === '') {
        return ['start' => '—', 'return' => '—'];
    }
    $start = DateTimeImmutable::createFromFormat('Y-m-d', substr($raw, 0, 10));
    if ($start === false) {
        return ['start' => '—', 'return' => '—'];
    }
    $end = $start->modify('+' . (max(1, $numDays) - 1) . ' days');
    return [
        'start'  => $start->format('M j, Y'),
        'return' => $end->format('M j, Y'),
    ];
};

$formatCreatedDate = static function (?string $dateTime): string {
    $raw = trim((string) $dateTime);
    if ($raw === '') {
        return '';
    }
    $ts = strtotime($raw);
    return $ts !== false ? date('M j, Y', $ts) : '';
};

$inquiryBadgeMap = [
    'Pending'  => 'overview-badge-pending',
    'Answered' => 'overview-badge-completed',
    'Closed'   => 'overview-badge-confirmed',
    'Accepted' => 'overview-badge-completed',
    'Declined' => 'overview-badge-cancelled',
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
        header('Location: login.php?next=' . rawurlencode($nextPage));
        exit;
    }

    $travelerName = trim((string) ($clientRow['full_name'] ?? '')) ?: 'Traveler';

    $_SESSION['full_name']     = $travelerName;
    $_SESSION['traveler_name'] = $travelerName;
    $_SESSION['name']          = $travelerName;
    $_SESSION['client_name']   = $travelerName;
    $_SESSION['email']         = (string) ($clientRow['email'] ?? '');
} catch (PDOException $e) {
    error_log('Inquiry status client lookup failed (client_id=' . $clientId . '): ' . $e->getMessage());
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

$allInquiries = [];
$loadError    = '';

try {
    $genStmt = $pdo->prepare('
        SELECT
            g.general_inquiry_id,
            g.message,
            g.admin_reply,
            g.status,
            g.created_at
        FROM general_inquiries g
        WHERE g.client_id = :client_id
        ORDER BY g.created_at DESC, g.general_inquiry_id DESC
    ');
    $genStmt->execute([':client_id' => $clientId]);

    foreach ($genStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $id        = (int) $row['general_inquiry_id'];
        $status    = trim((string) ($row['status'] ?? 'Pending')) ?: 'Pending';
        $createdAt = (string) ($row['created_at'] ?? '');

        $allInquiries[] = [
            'ref'          => 'TTS-GI-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT),
            'rawId'        => $id,
            'category'     => 'general',
            'categoryText' => 'General Inquiry',
            'packageName'  => '',
            'status'       => $status,
            'statusKey'    => strtolower($status),
            'badgeClass'   => $inquiryBadgeMap[$status] ?? 'overview-badge-pending',
            'createdAt'    => $createdAt,
            'createdLabel' => $formatCreatedDate($createdAt),
            'message'      => (string) ($row['message'] ?? ''),
            'adminReply'   => (string) ($row['admin_reply'] ?? ''),
        ];
    }

    $pkgStmt = $pdo->prepare('
        SELECT
            pi.package_inquiry_id,
            pi.num_travelers,
            pi.total_price,
            pi.message,
            pi.admin_remarks,
            pi.status,
            pi.created_at,
            p.package_title,
            p.num_days,
            d.nation_name,
            ps.start_date
        FROM package_inquiries pi
        LEFT JOIN packages p ON p.package_id = pi.package_id
        LEFT JOIN destinations d ON d.destination_id = p.destination_id
        LEFT JOIN package_schedules ps ON ps.schedule_id = pi.schedule_id
        WHERE pi.client_id = :client_id
        ORDER BY pi.created_at DESC, pi.package_inquiry_id DESC
    ');
    $pkgStmt->execute([':client_id' => $clientId]);

    foreach ($pkgStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $id         = (int) $row['package_inquiry_id'];
        $status     = trim((string) ($row['status'] ?? 'Pending')) ?: 'Pending';
        $createdAt  = (string) ($row['created_at'] ?? '');
        $nationName = trim((string) ($row['nation_name'] ?? ''));
        $pkgTitle   = trim((string) ($row['package_title'] ?? ''));
        $displayPkg = ($nationName !== '' && $pkgTitle !== '' && stripos($pkgTitle, $nationName) === false)
            ? $nationName . ' — ' . $pkgTitle
            : ($pkgTitle !== '' ? $pkgTitle : ($nationName !== '' ? $nationName : 'Package Inquiry'));

        $dates     = $formatTripDatePair($row['start_date'] ?? null, (int) ($row['num_days'] ?? 1));
        $travelers = max(0, (int) ($row['num_travelers'] ?? 0));

        $allInquiries[] = [
            'ref'          => 'TTS-PI-' . str_pad((string) $id, 4, '0', STR_PAD_LEFT),
            'rawId'        => $id,
            'category'     => 'package',
            'categoryText' => 'Package Inquiry',
            'packageName'  => $displayPkg,
            'travelers'    => $travelers > 0 ? $travelers . ($travelers === 1 ? ' traveler' : ' travelers') : '—',
            'totalPrice'   => $formatPhp($row['total_price'] ?? 0),
            'departure'    => $dates['start'],
            'returnDate'   => $dates['return'],
            'status'       => $status,
            'statusKey'    => strtolower($status),
            'badgeClass'   => $inquiryBadgeMap[$status] ?? 'overview-badge-pending',
            'createdAt'    => $createdAt,
            'createdLabel' => $formatCreatedDate($createdAt),
            'message'      => (string) ($row['message'] ?? ''),
            'adminRemarks' => (string) ($row['admin_remarks'] ?? ''),
        ];
    }

    usort($allInquiries, static function (array $a, array $b): int {
        $cmp = strcmp($b['createdAt'], $a['createdAt']);
        return $cmp !== 0 ? $cmp : ($b['rawId'] <=> $a['rawId']);
    });
} catch (PDOException $e) {
    error_log('Client inquiry list query failed (client_id=' . $clientId . '): ' . $e->getMessage());
    $loadError = 'Unable to load your inquiries right now. Please refresh shortly.';
}

$clientCssPath = __DIR__ . '/css/client.css';
$clientCssV    = is_file($clientCssPath) ? (string) filemtime($clientCssPath) : '1';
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
            <a href="inquiry-status.php" class="overview-tab active" aria-current="page">Inquiry Management</a>
            <a href="booking.php" class="overview-tab">Booking Updates</a>
            <a href="payment-updates.php" class="overview-tab">Payment Updates</a>
        </nav>

        <!-- ==================== PAGE HEADER ==================== -->
        <section class="overview-hero">
            <span class="overview-eyebrow">INQUIRY STATUS</span>
            <h1 class="overview-title inquiry-page-title">Inquiries</h1>
            <p class="overview-subtitle inquiry-page-subtitle">View your inquiry status efficiently!</p>
        </section>

        <?php if ($loadError !== ''): ?>
            <div class="auth-error" role="alert">
                <p><?= $esc($loadError) ?></p>
            </div>
        <?php endif; ?>

        <!-- ==================== FILTER TABS ==================== -->
        <section class="client-form-card status-page-section">
            <div class="status-filter-bar">
                <div class="status-category-tabs" role="tablist" aria-label="Inquiry category filter">
                    <button type="button" class="status-tab status-tab-active" data-category="all" role="tab" aria-selected="true">All Inquiries</button>
                    <button type="button" class="status-tab" data-category="general" role="tab" aria-selected="false">General Inquiry</button>
                    <button type="button" class="status-tab" data-category="package" role="tab" aria-selected="false">Package Inquiry</button>
                </div>
                <div style="display:flex; gap:8px; flex-wrap:wrap; margin-left:auto;margin-top: 10px;">
                    <a href="general-inquiry.php" class="overview-btn-outline" style="padding:7px 14px; font-size:12.5px;">+ General Inquiry</a>
                    <a href="package-inquiry.php" class="overview-btn-gold" style="padding:7px 14px; font-size:12.5px;">+ Package Inquiry</a>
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
                        <option value="answered">Answered</option>
                        <option value="closed">Closed</option>
                        <option value="accepted">Accepted</option>
                        <option value="declined">Declined</option>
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

<script type="application/json" id="inquiryListData"><?= json_encode(
    $allInquiries,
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

    const dataEl = document.getElementById("inquiryListData");
    const tbody = document.getElementById("statusTableBody");
    if (!dataEl || !tbody) return;

    let allRows = [];
    try { allRows = JSON.parse(dataEl.textContent || "[]"); } catch (e) { console.error(e); }
    if (!Array.isArray(allRows)) allRows = [];

    const STATUS_OPTIONS_BY_CATEGORY = {
        all: [
            ["all", "All Status"],
            ["pending", "Pending"],
            ["answered", "Answered"],
            ["closed", "Closed"],
            ["accepted", "Accepted"],
            ["declined", "Declined"]
        ],
        general: [
            ["all", "All Status"],
            ["pending", "Pending"],
            ["answered", "Answered"],
            ["closed", "Closed"]
        ],
        package: [
            ["all", "All Status"],
            ["pending", "Pending"],
            ["accepted", "Accepted"],
            ["declined", "Declined"]
        ]
    };

    const PAGE_SIZE = 10;
    let activeCategory = "all";
    let currentPage = 1;

    const categoryTabs = document.querySelectorAll(".status-tab");
    const searchInput = document.getElementById("statusSearchInput");
    const statusSelect = document.getElementById("statusFilterSelect");
    const tableWrap = document.querySelector(".status-table-wrap");
    const paginationWrap = document.querySelector(".status-pagination");
    const summaryEl = document.getElementById("statusPaginationSummary");
    const pageEl = document.getElementById("statusPaginationPage");
    const prevBtn = document.getElementById("statusPaginationPrev");
    const nextBtn = document.getElementById("statusPaginationNext");
    const emptyState = document.getElementById("statusEmptyState");
    const emptyText = emptyState ? emptyState.querySelector(".status-empty-text") : null;

    const genModal = document.getElementById("generalInquiryModal");
    const genMsgEl = document.getElementById("generalInquiryMessageText");
    const genReplySec = document.getElementById("generalInquiryReplySection");
    const genReplyEl = document.getElementById("generalInquiryReplyText");
    const genCloseBtn = document.getElementById("btnCloseGeneralInquiryModal");

    const pkgModal = document.getElementById("packageInquiryModal");
    const pkgNameEl = document.getElementById("pkgDetailPkgName");
    const pkgTravEl = document.getElementById("pkgDetailTravelers");
    const pkgTotalEl = document.getElementById("pkgDetailTotalPrice");
    const pkgDepEl = document.getElementById("pkgDetailDeparture");
    const pkgRetEl = document.getElementById("pkgDetailReturn");
    const pkgMsgEl = document.getElementById("pkgDetailMessage");
    const pkgAdminSec = document.getElementById("pkgDetailAdminSection");
    const pkgAdminEl = document.getElementById("pkgDetailAdminResponse");
    const pkgAdminBadge = document.getElementById("pkgDetailAdminBadge");
    const pkgCloseBtn = document.getElementById("btnClosePackageInquiryModal");

    function closeModal(modal) {
        if (modal) modal.classList.add("pkg-hidden");
    }

    function openGeneralModal(row) {
        if (!genModal) return;
        genMsgEl.textContent = row.message && row.message.trim() !== "" ? row.message : "No message provided.";

        const reply = (row.adminReply || "").trim();
        if (reply !== "") {
            genReplyEl.textContent = reply;
            genReplySec.classList.remove("pkg-hidden");
        } else {
            genReplyEl.textContent = "";
            genReplySec.classList.add("pkg-hidden");
        }
        genModal.classList.remove("pkg-hidden");
    }

    function openPackageModal(row) {
        if (!pkgModal) return;
        pkgNameEl.textContent = row.packageName || "—";
        pkgTravEl.textContent = row.travelers || "—";
        pkgTotalEl.textContent = row.totalPrice || "—";
        pkgDepEl.textContent = row.departure || "—";
        pkgRetEl.textContent = row.returnDate || "—";
        pkgMsgEl.textContent = row.message && row.message.trim() !== "" ? row.message : "No message provided.";

        const remarks = (row.adminRemarks || "").trim();
        const isReviewed = row.status && row.status !== "Pending";
        if (remarks !== "" || isReviewed) {
            pkgAdminEl.textContent = remarks !== "" ? remarks : "No additional remarks provided.";
            pkgAdminBadge.textContent = row.status || "";
            pkgAdminSec.classList.remove("pkg-hidden");
        } else {
            pkgAdminEl.textContent = "";
            pkgAdminBadge.textContent = "";
            pkgAdminSec.classList.add("pkg-hidden");
        }
        pkgModal.classList.remove("pkg-hidden");
    }

    function syncStatusOptions() {
        if (!statusSelect) return;
        const previous = statusSelect.value;
        const options = STATUS_OPTIONS_BY_CATEGORY[activeCategory] || STATUS_OPTIONS_BY_CATEGORY.all;
        statusSelect.replaceChildren();
        options.forEach(([value, label]) => {
            statusSelect.appendChild(new Option(label, value));
        });
        statusSelect.value = options.some(([value]) => value === previous) ? previous : "all";
    }

    function getFilteredRows() {
        const query = (searchInput ? searchInput.value : "").trim().toLowerCase();
        const statusFilter = statusSelect ? statusSelect.value : "all";

        return allRows.filter((row) => {
            if (activeCategory !== "all" && row.category !== activeCategory) return false;
            if (statusFilter !== "all" && row.statusKey !== statusFilter) return false;
            if (query !== "") {
                const haystack = [row.ref, row.categoryText, row.packageName, row.message, row.status]
                    .join(" ")
                    .toLowerCase();
                if (!haystack.includes(query)) return false;
            }
            return true;
        });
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
                emptyText.textContent = allRows.length === 0
                    ? "No inquiries found. Submit a package or general inquiry to see it here."
                    : "No inquiries match your current search or filter.";
            }
            if (summaryEl) summaryEl.textContent = "Showing 0 of 0 inquiries";
            return;
        }

        if (tableWrap) tableWrap.classList.remove("pkg-hidden");
        if (paginationWrap) paginationWrap.classList.remove("pkg-hidden");
        if (emptyState) emptyState.classList.add("pkg-hidden");

        const startIdx = (currentPage - 1) * PAGE_SIZE;
        const pageRows = filtered.slice(startIdx, startIdx + PAGE_SIZE);

        pageRows.forEach((row) => {
            const tr = document.createElement("tr");

            const idTd = document.createElement("td");
            idTd.textContent = row.ref;
            if (row.createdLabel) {
                const dateEl = document.createElement("div");
                dateEl.style.fontSize = "11.5px";
                dateEl.style.color = "#64748b";
                dateEl.textContent = row.createdLabel;
                idTd.appendChild(dateEl);
            }

            const catTd = document.createElement("td");
            catTd.textContent = row.categoryText;
            if (row.packageName) {
                const subEl = document.createElement("div");
                subEl.style.fontSize = "12px";
                subEl.style.color = "#64748b";
                subEl.textContent = row.packageName;
                catTd.appendChild(subEl);
            }

            const statusTd = document.createElement("td");
            const badge = document.createElement("span");
            badge.className = "overview-badge " + (row.badgeClass || "overview-badge-pending");
            badge.textContent = row.status;
            statusTd.appendChild(badge);

            const actionTd = document.createElement("td");
            const viewBtn = document.createElement("button");
            viewBtn.type = "button";
            viewBtn.className = "overview-btn-outline";
            viewBtn.style.padding = "5px 14px";
            viewBtn.style.fontSize = "12px";
            viewBtn.textContent = "View";
            viewBtn.addEventListener("click", () => {
                if (row.category === "package") {
                    openPackageModal(row);
                } else {
                    openGeneralModal(row);
                }
            });
            actionTd.appendChild(viewBtn);

            tr.append(idTd, catTd, statusTd, actionTd);
            tbody.appendChild(tr);
        });

        const endIdx = Math.min(startIdx + PAGE_SIZE, total);
        if (summaryEl) summaryEl.textContent = `Showing ${startIdx + 1}–${endIdx} of ${total} inquiries`;
        if (pageEl) pageEl.textContent = String(currentPage);
        if (prevBtn) prevBtn.disabled = currentPage <= 1;
        if (nextBtn) nextBtn.disabled = currentPage >= totalPages;
    }

    categoryTabs.forEach((tab) => {
        tab.addEventListener("click", () => {
            activeCategory = tab.dataset.category || "all";
            categoryTabs.forEach((btn) => {
                const isActive = btn === tab;
                btn.classList.toggle("status-tab-active", isActive);
                btn.setAttribute("aria-selected", isActive ? "true" : "false");
            });
            syncStatusOptions();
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

    if (statusSelect) {
        statusSelect.addEventListener("change", () => {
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
            currentPage += 1;
            renderTable();
        });
    }

    if (genCloseBtn) genCloseBtn.addEventListener("click", () => closeModal(genModal));
    if (pkgCloseBtn) pkgCloseBtn.addEventListener("click", () => closeModal(pkgModal));

    [genModal, pkgModal].forEach((modal) => {
        if (!modal) return;
        const overlay = modal.querySelector(".general-inquiry-modal-overlay, .package-inquiry-modal-overlay");
        if (overlay) overlay.addEventListener("click", () => closeModal(modal));
    });

    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape") {
            closeModal(genModal);
            closeModal(pkgModal);
        }
    });

    syncStatusOptions();
    renderTable();
});
</script>

</body>
</html>
