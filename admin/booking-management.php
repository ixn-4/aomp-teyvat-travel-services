<?php
declare(strict_types=1);
session_start();

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$admin_name = $_SESSION['display_name'] ?? 'Travel team';
require_once __DIR__ . '/../config/db.php';

$flash = null;
if (isset($_SESSION['booking_flash']) && is_array($_SESSION['booking_flash'])) {
    $flash = $_SESSION['booking_flash'];
    unset($_SESSION['booking_flash']);
}

function formatPhp(float|string $amount): string
{
    $value    = (float) $amount;
    $decimals = ((int) round($value * 100) % 100 === 0) ? 0 : 2;
    return 'Php ' . number_format($value, $decimals);
}

function formatBookingCode(int $bookingId): string
{
    return 'BKN' . str_pad((string) $bookingId, 3, '0', STR_PAD_LEFT);
}

function formatTravelDateRange(string $startDate, int $numDays): string
{
    $trimmed = trim($startDate);
    if ($trimmed === '') {
        return '—';
    }

    $start = DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed);
    if ($start === false) {
        return $trimmed;
    }

    $days = max(1, $numDays);
    if ($days === 1) {
        return $start->format('F d, Y');
    }

    $end = $start->modify('+' . ($days - 1) . ' days');

    if ($start->format('Y-m') === $end->format('Y-m')) {
        return $start->format('F d') . ' – ' . $end->format('d, Y');
    }
    if ($start->format('Y') === $end->format('Y')) {
        return $start->format('F d') . ' – ' . $end->format('F d, Y');
    }
    return $start->format('F d, Y') . ' – ' . $end->format('F d, Y');
}

function formatBookingDate(?string $dateTime): string
{
    $trimmed = trim((string) $dateTime);
    if ($trimmed === '') {
        return '—';
    }

    try {
        return (new DateTimeImmutable($trimmed))->format('M d, Y h:i A');
    } catch (Exception) {
        return $trimmed;
    }
}

function bookingStatusKey(string $status): string
{
    return match ($status) {
        'Confirmed' => 'confirmed',
        'Completed' => 'completed',
        'Cancelled' => 'cancelled',
        default     => 'pending payment',
    };
}

function bookingStatusBadgeClass(string $status): string
{
    return match ($status) {
        'Completed' => 'status-badge-completed',
        'Confirmed' => 'status-badge status-confirmed',
        'Cancelled' => 'status-badge-cancelled',
        default     => 'status-badge status-pending',
    };
}

$bookings  = [];
$loadError = '';

try {
    $bookings = $pdo->query("
        SELECT
            b.booking_id,
            b.remaining_balance,
            b.booking_status,
            b.booking_date,
            b.payment_deadline,
            pi.num_travelers,
            pi.total_price,
            p.package_title,
            p.num_days,
            ps.start_date,
            c.full_name
        FROM bookings b
        JOIN package_inquiries pi ON pi.package_inquiry_id = b.package_inquiry_id
        JOIN packages p           ON p.package_id          = pi.package_id
        JOIN package_schedules ps ON ps.schedule_id        = pi.schedule_id
        JOIN clients c            ON c.client_id           = pi.client_id
        ORDER BY b.booking_date DESC, b.booking_id DESC
    ")->fetchAll();
} catch (PDOException $e) {
    error_log('Bookings list query failed: ' . $e->getMessage());
    $loadError = 'Could not load bookings right now. Please try again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - Booking Management</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/admin.css?v=<?= filemtime(__DIR__ . '/css/admin.css') ?>">
    <style>
        .status-badge-completed {
            display: inline-block;
            background-color: #D4EDDA;
            color: #1E5631;
            font-weight: 600;
            font-size: 0.78rem;
            padding: 5px 14px;
            border-radius: 6px;
        }
        .status-badge-cancelled {
            display: inline-block;
            background-color: #FF4D4F;
            color: #FFFFFF;
            font-weight: 600;
            font-size: 0.78rem;
            padding: 5px 14px;
            border-radius: 6px;
        }
        .page-btn {
            cursor: pointer;
            user-select: none;
        }
        .page-number-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 30px;
            height: 30px;
            padding: 0 10px;
            border-radius: 6px;
            background-color: #F8DF94;
            border: 1px solid #F1D075;
            color: #173B61;
            font-family: 'Inter', sans-serif;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
        }

        .booking-alert {
            padding: 11px 14px;
            border-radius: 8px;
            font-size: 0.84rem;
            font-weight: 600;
            margin-bottom: 18px;
        }
        .booking-alert-success {
            background: #E6F7EE;
            border: 1px solid #B7E4CC;
            color: #16653E;
        }
        .booking-alert-error {
            background: #FDECEA;
            border: 1px solid #F4C7C3;
            color: #7A2323;
        }
        .admin-table tbody tr.stripe-odd {
            background-color: #FFFFFF;
        }
        .admin-table tbody tr.stripe-even {
            background-color: #F9FBFD;
        }
        .admin-table tbody tr:not(.empty-filler-row):hover {
            background-color: #F3F8FC;
        }
        .empty-bookings-cell {
            text-align: center;
            color: #547B99;
            padding: 28px 20px !important;
            font-size: 0.88rem;
            background-color: #FFFFFF;
        }
    </style>
</head>
<body>

    <!-- ADMIN TOP NAVIGATION -->
    <header class="admin-navbar">
        <a href="overview.php" class="admin-logo">
            <img src="../assets/images/travel-logo-blue.png" alt="Teyvat Travel Services">
        </a>

        <div class="admin-nav-right">
            <a href="../home.php" class="view-site-link">View website</a>
            <div class="admin-user-box">
                <span class="admin-role-name"><?= htmlspecialchars($admin_name, ENT_QUOTES, 'UTF-8') ?></span>
                <a href="logout.php" class="admin-signout">Sign out</a>
            </div>
        </div>
    </header>

    <!-- MAIN CONTENT -->
    <main class="admin-main">

        <!-- HORIZONTAL ADMIN MODULE NAV -->
        <nav class="admin-module-tabs" aria-label="Admin Modules">
            <a href="overview.php" class="admin-tab-pill">Overview</a>

            <div class="admin-tab-dropdown-wrap" id="inquiryNavDropdown">
                <button type="button" class="admin-tab-pill admin-tab-dropdown-btn" id="inquiryNavBtn" aria-expanded="false">
                    <span>Inquiry Management</span>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </button>
                <div class="admin-tab-dropdown-menu" id="inquiryNavMenu">
                    <a href="general-inquiries.php">General Inquiries</a>
                    <a href="package-inquiries.php">Package Inquiries</a>
                </div>
            </div>

            <a href="booking-management.php" class="admin-tab-pill active">Booking Management</a>
            <a href="package-management.php" class="admin-tab-pill">Package Management</a>
        </nav>

        <!-- Page Title -->
        <div class="admin-page-header">
            <span class="admin-eyebrow">BOOKING MANAGEMENT</span>
            <h1 class="admin-page-title">Manage Bookings</h1>
            <p class="admin-page-subtitle">View, confirm, and track all customer bookings and payment statuses.</p>
        </div>

        <?php if ($flash): ?>
            <?php $flashClass = ($flash['type'] ?? '') === 'error' ? 'booking-alert-error' : 'booking-alert-success'; ?>
            <div class="booking-alert <?= $flashClass ?>" role="alert">
                <?= htmlspecialchars((string) ($flash['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <!-- Status Filter Tabs -->
        <div class="status-tabs" id="bookingStatusTabs">
            <button type="button" class="status-tab active" data-filter="all">All Bookings</button>
            <button type="button" class="status-tab" data-filter="pending payment">Pending Payment</button>
            <button type="button" class="status-tab" data-filter="confirmed">Confirmed</button>
            <button type="button" class="status-tab" data-filter="completed">Completed</button>
            <button type="button" class="status-tab" data-filter="cancelled">Cancelled</button>
        </div>

        <!-- Search Toolbar -->
        <div class="toolbar-row">
            <input type="text" id="bookingSearchInput" class="search-input" placeholder="Search by booking ID, package, or client">
        </div>

        <!-- Bookings Table Card -->
        <section class="table-card" aria-label="Bookings List">
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Selected Package</th>
                            <th>Travel Dates</th>
                            <th class="center-cell">No. of Traveler</th>
                            <th class="center-cell">Status</th>
                            <th>Balance</th>
                            <th>Payment Deadline</th>
                            <th class="center-cell">Action</th>
                        </tr>
                    </thead>
                    <tbody id="bookingsTableBody">
                        <?php if ($loadError !== ''): ?>
                            <tr>
                                <td colspan="8" class="empty-bookings-cell">
                                    <?= htmlspecialchars($loadError, ENT_QUOTES, 'UTF-8') ?>
                                </td>
                            </tr>
                        <?php elseif (empty($bookings)): ?>
                            <tr>
                                <td colspan="8" class="empty-bookings-cell">
                                    No bookings have been recorded yet.
                                </td>
                            </tr>
                            <?php for ($i = 0; $i < 4; $i++): ?>
                                <tr class="empty-filler-row"><td colspan="8"></td></tr>
                            <?php endfor; ?>
                        <?php else: ?>
                            <?php foreach ($bookings as $row): ?>
                                <?php
                                    $bookingId            = (int) $row['booking_id'];
                                    $bookingCode          = formatBookingCode($bookingId);
                                    $packageTitle         = (string) $row['package_title'];
                                    $clientName           = (string) $row['full_name'];
                                    $travelers            = (int) $row['num_travelers'];
                                    $statusLabel          = (string) $row['booking_status'];
                                    $statusKey            = bookingStatusKey($statusLabel);
                                    $badgeClass           = bookingStatusBadgeClass($statusLabel);
                                    $isSettledOrCancelled = in_array($statusLabel, ['Completed', 'Cancelled'], true);
                                    $travelDates          = formatTravelDateRange((string) $row['start_date'], (int) $row['num_days']);
                                    $balanceDisplay       = $isSettledOrCancelled ? '—' : formatPhp($row['remaining_balance']);
                                    $deadlineDisplay      = $isSettledOrCancelled ? '—' : formatBookingDate($row['payment_deadline']);
                                    $searchKey            = mb_strtolower($bookingCode . ' ' . $packageTitle . ' ' . $clientName, 'UTF-8');
                                ?>
                                <tr
                                    class="booking-data-row"
                                    data-search="<?= htmlspecialchars($searchKey, ENT_QUOTES, 'UTF-8') ?>"
                                    data-status="<?= htmlspecialchars($statusKey, ENT_QUOTES, 'UTF-8') ?>"
                                >
                                    <td class="client-name"><?= htmlspecialchars($bookingCode, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($packageTitle, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($travelDates, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="center-cell"><?= $travelers ?></td>
                                    <td class="center-cell">
                                        <span class="<?= htmlspecialchars($badgeClass, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td><?= htmlspecialchars($balanceDisplay, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($deadlineDisplay, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="center-cell">
                                        <a href="booking-management-view.php?id=<?= $bookingId ?>" class="btn-review">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <tr id="emptyBookingsRow" hidden>
                                <td colspan="8" class="empty-bookings-cell">
                                    No bookings match your current filter or search.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="table-footer">
                <span class="showing-text" id="bookingsCountLabel">Showing page 1 of 1</span>
                <div class="pagination-controls" id="pagination-controls"></div>
            </div>
        </section>

    </main>

    <script>
    const inquiryNavWrap = document.getElementById('inquiryNavDropdown');
    const inquiryNavBtn = document.getElementById('inquiryNavBtn');

    inquiryNavBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = inquiryNavWrap.classList.toggle('open');
        inquiryNavBtn.setAttribute('aria-expanded', String(isOpen));
    });

    document.addEventListener('click', () => {
        inquiryNavWrap.classList.remove('open');
        inquiryNavBtn.setAttribute('aria-expanded', 'false');
    });

    const ROWS_PER_PAGE = 5;
    let currentFilter = 'all';
    let currentPage = 1;

    const tbody = document.getElementById('bookingsTableBody');
    const dataRows = Array.from(document.querySelectorAll('#bookingsTableBody .booking-data-row'));
    const emptyRow = document.getElementById('emptyBookingsRow');
    const searchInput = document.getElementById('bookingSearchInput');
    const countLabel = document.getElementById('bookingsCountLabel');
    const paginationEl = document.getElementById('pagination-controls');

    function makePageBtn(label, targetPage, { active = false, disabled = false } = {}) {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.textContent = label;
        btn.className = active ? 'page-number-btn' : 'page-btn';
        btn.disabled = disabled;
        if (active) {
            btn.setAttribute('aria-current', 'page');
        } else if (!disabled) {
            btn.addEventListener('click', () => {
                currentPage = targetPage;
                renderBookingsView();
            });
        }
        return btn;
    }

    function appendFillerRows(count, startIndex) {
        for (let i = 0; i < count; i++) {
            const tr = document.createElement('tr');
            tr.className = 'empty-filler-row ' + (((startIndex + i) % 2 === 0) ? 'stripe-odd' : 'stripe-even');
            const td = document.createElement('td');
            td.colSpan = 8;
            tr.appendChild(td);
            tbody.appendChild(tr);
        }
    }

    function renderPagination(totalPages) {
        paginationEl.innerHTML = '';
        paginationEl.appendChild(makePageBtn('Previous', currentPage - 1, { disabled: currentPage <= 1 }));

        for (let p = 1; p <= totalPages; p++) {
            paginationEl.appendChild(makePageBtn(String(p), p, { active: p === currentPage }));
        }

        paginationEl.appendChild(makePageBtn('Next', currentPage + 1, { disabled: currentPage >= totalPages }));
    }

    function renderBookingsView() {
        if (dataRows.length === 0) {
            countLabel.textContent = 'Showing 0 bookings';
            renderPagination(1);
            return;
        }

        tbody.querySelectorAll('.empty-filler-row').forEach((row) => row.remove());

        const query = (searchInput?.value || '').trim().toLowerCase();
        const filtered = dataRows.filter((row) => {
            const matchesStatus = currentFilter === 'all' || row.dataset.status === currentFilter;
            const matchesSearch = !query || (row.dataset.search || '').includes(query);
            return matchesStatus && matchesSearch;
        });

        const totalPages = Math.max(1, Math.ceil(filtered.length / ROWS_PER_PAGE));
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        dataRows.forEach((row) => {
            row.hidden = true;
            row.classList.remove('stripe-odd', 'stripe-even');
        });

        if (filtered.length === 0) {
            if (emptyRow) emptyRow.hidden = false;
            appendFillerRows(ROWS_PER_PAGE - 1, 1);
            countLabel.textContent = 'Showing 0 matching bookings';
        } else {
            if (emptyRow) emptyRow.hidden = true;
            const start = (currentPage - 1) * ROWS_PER_PAGE;
            const slice = filtered.slice(start, start + ROWS_PER_PAGE);

            slice.forEach((row, idx) => {
                row.hidden = false;
                row.classList.add(idx % 2 === 0 ? 'stripe-odd' : 'stripe-even');
            });

            appendFillerRows(Math.max(0, ROWS_PER_PAGE - slice.length), slice.length);

            const noun = filtered.length === 1 ? 'booking' : 'bookings';
            countLabel.textContent = `Showing page ${currentPage} of ${totalPages} (${filtered.length} ${noun})`;
        }

        renderPagination(totalPages);
    }

    document.querySelectorAll('#bookingStatusTabs .status-tab').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('#bookingStatusTabs .status-tab').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            currentFilter = btn.dataset.filter || 'all';
            currentPage = 1;
            renderBookingsView();
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            currentPage = 1;
            renderBookingsView();
        });
    }

    renderBookingsView();
    </script>

</body>
</html>