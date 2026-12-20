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
if (isset($_SESSION['pkg_inquiry_flash']) && is_array($_SESSION['pkg_inquiry_flash'])) {
    $flash = $_SESSION['pkg_inquiry_flash'];
    unset($_SESSION['pkg_inquiry_flash']);
}

function formatInquiryCode(int $inquiryId): string
{
    return 'INQ' . str_pad((string) $inquiryId, 3, '0', STR_PAD_LEFT);
}

function formatInquiryDateRange(?string $startDate, int $numDays): array
{
    $trimmed = trim((string) $startDate);
    if ($trimmed === '') {
        return ['top' => '—', 'year' => ''];
    }

    $start = DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed);
    if ($start === false) {
        return ['top' => $trimmed, 'year' => ''];
    }

    $days = max(1, $numDays);
    $end  = $start->modify('+' . ($days - 1) . ' days');

    if ($start->format('Y-m-d') === $end->format('Y-m-d')) {
        return [
            'top'  => $start->format('F d'),
            'year' => $start->format('Y'),
        ];
    }

    if ($start->format('Y-m') === $end->format('Y-m')) {
        return [
            'top'  => $start->format('F d') . ' - ' . $end->format('d'),
            'year' => $end->format('Y'),
        ];
    }

    if ($start->format('Y') === $end->format('Y')) {
        return [
            'top'  => $start->format('F d') . ' - ' . $end->format('F d'),
            'year' => $end->format('Y'),
        ];
    }

    return [
        'top'  => $start->format('F d, Y') . ' -',
        'year' => $end->format('F d, Y'),
    ];
}

function packageInquiryStatusBadgeClass(string $status): string
{
    return match ($status) {
        'Accepted' => 'status-confirmed',
        'Declined' => 'status-declined',
        default    => 'status-pending',
    };
}

$inquiries = [];
$loadError = '';

try {
    $stmt = $pdo->query("
        SELECT
            pi.package_inquiry_id,
            pi.num_travelers,
            pi.status,
            pi.created_at,
            c.full_name,
            c.email,
            p.package_title,
            p.num_days,
            ps.start_date
        FROM package_inquiries pi
        JOIN clients c            ON c.client_id    = pi.client_id
        JOIN packages p           ON p.package_id   = pi.package_id
        JOIN package_schedules ps ON ps.schedule_id = pi.schedule_id
        ORDER BY
            CASE pi.status
                WHEN 'Pending'  THEN 1
                WHEN 'Accepted' THEN 2
                WHEN 'Declined' THEN 3
                ELSE 4
            END ASC,
            pi.created_at DESC,
            pi.package_inquiry_id DESC
    ");
    $inquiries = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Package inquiries list query failed: ' . $e->getMessage());
    $loadError = 'Could not load package inquiries right now. Please try again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - Package Inquiries</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/admin.css?v=<?= filemtime(__DIR__ . '/css/admin.css') ?>">
    <style>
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

        .page-btn:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }
        .inquiry-alert {
            padding: 11px 14px;
            border-radius: 8px;
            font-size: 0.84rem;
            font-weight: 600;
            margin-bottom: 18px;
        }
        .inquiry-alert-success {
            background: #E6F7EE;
            border: 1px solid #B7E4CC;
            color: #16653E;
        }
        .inquiry-alert-error {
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
        .empty-inquiries-cell {
            text-align: center;
            color: #547B99;
            padding: 28px 20px !important;
            font-size: 0.88rem;
            background-color: #FFFFFF;
        }
        [hidden] {
            display: none !important;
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
                <button type="button" class="admin-tab-pill active admin-tab-dropdown-btn" id="inquiryNavBtn" aria-expanded="false">
                    <span>Inquiry Management</span>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </button>
                <div class="admin-tab-dropdown-menu" id="inquiryNavMenu">
                    <a href="general-inquiries.php">General Inquiries</a>
                    <a href="package-inquiries.php" class="active-sub">Package Inquiries</a>
                </div>
            </div>

            <a href="booking-management.php" class="admin-tab-pill">Booking Management</a>
            <a href="package-management.php" class="admin-tab-pill">Package Management</a>
        </nav>

        <!-- Page Title -->
        <div class="admin-page-header">
            <span class="admin-eyebrow">INQUIRY MANAGEMENT</span>
            <h1 class="admin-page-title">Package Inquiries</h1>
            <p class="admin-page-subtitle">Review travel requests, update their status, and help every journey move forward.</p>
        </div>

        <?php if ($flash): ?>
            <?php $flashClass = ($flash['type'] ?? '') === 'error' ? 'inquiry-alert-error' : 'inquiry-alert-success'; ?>
            <div class="inquiry-alert <?= $flashClass ?>" role="alert">
                <?= htmlspecialchars((string) ($flash['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <!-- Status Filter Tabs -->
        <div class="status-tabs" id="statusTabs">
            <button type="button" class="status-tab active" data-status="all">All Inquiries</button>
            <button type="button" class="status-tab" data-status="pending">Pending</button>
            <button type="button" class="status-tab" data-status="accepted">Accepted</button>
            <button type="button" class="status-tab" data-status="declined">Declined</button>
        </div>

        <!-- Search Toolbar -->
        <div class="toolbar-row">
            <input type="text" id="searchInput" class="search-input" placeholder="Search by inquiry ID, client name, email, or package">
        </div>

        <!-- Inquiries Table Card -->
        <section class="table-card" aria-label="Package Inquiries List">
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Inquiry ID</th>
                            <th>Client Name</th>
                            <th>Selected Package</th>
                            <th>Travel Dates</th>
                            <th class="center-cell">No. of Travelers</th>
                            <th class="center-cell">Status</th>
                            <th class="center-cell">Action</th>
                        </tr>
                    </thead>
                    <tbody id="packageInquiriesBody">
                        <?php if ($loadError !== ''): ?>
                            <tr>
                                <td colspan="7" class="empty-inquiries-cell">
                                    <?= htmlspecialchars($loadError, ENT_QUOTES, 'UTF-8') ?>
                                </td>
                            </tr>
                        <?php elseif (empty($inquiries)): ?>
                            <tr>
                                <td colspan="7" class="empty-inquiries-cell">
                                    No package inquiries have been recorded yet.
                                </td>
                            </tr>
                            <?php for ($i = 0; $i < 7; $i++): ?>
                                <tr class="empty-filler-row"><td colspan="7"></td></tr>
                            <?php endfor; ?>
                        <?php else: ?>
                            <?php foreach ($inquiries as $row): ?>
                                <?php
                                    $inquiryId    = (int) $row['package_inquiry_id'];
                                    $inquiryCode  = formatInquiryCode($inquiryId);
                                    $clientName   = (string) $row['full_name'];
                                    $clientEmail  = (string) $row['email'];
                                    $packageTitle = (string) $row['package_title'];
                                    $travelers    = (int) $row['num_travelers'];
                                    $statusLabel  = (string) $row['status'];
                                    $statusKey    = strtolower($statusLabel);
                                    $badgeClass   = packageInquiryStatusBadgeClass($statusLabel);
                                    $dateStack    = formatInquiryDateRange($row['start_date'] ?? null, (int) $row['num_days']);
                                    $searchKey    = mb_strtolower($inquiryCode . ' ' . $clientName . ' ' . $clientEmail . ' ' . $packageTitle, 'UTF-8');
                                ?>
                                <tr
                                    class="inquiry-data-row"
                                    data-search="<?= htmlspecialchars($searchKey, ENT_QUOTES, 'UTF-8') ?>"
                                    data-status="<?= htmlspecialchars($statusKey, ENT_QUOTES, 'UTF-8') ?>"
                                >
                                    <td class="client-name"><?= htmlspecialchars($inquiryCode, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($packageTitle, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <div class="travel-date-stack">
                                            <span><?= htmlspecialchars($dateStack['top'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php if ($dateStack['year'] !== ''): ?>
                                                <span class="travel-date-year"><?= htmlspecialchars($dateStack['year'], ENT_QUOTES, 'UTF-8') ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="center-cell"><?= $travelers ?></td>
                                    <td class="center-cell">
                                        <span class="status-badge <?= htmlspecialchars($badgeClass, ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td class="center-cell">
                                        <a href="package-inquiries-view.php?id=<?= $inquiryId ?>" class="btn-review">View</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <tr id="emptyInquiriesRow" hidden>
                                <td colspan="7" class="empty-inquiries-cell">
                                    No inquiries match your current filter or search.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Table Footer & Pagination -->
            <div class="table-footer">
                <span class="showing-text" id="showingText">Showing page 1 of 1</span>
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

    const ROWS_PER_PAGE = 8;
    let currentPage = 1;
    let activeStatus = 'all';

    const tbody = document.getElementById('packageInquiriesBody');
    const dataRows = Array.from(document.querySelectorAll('#packageInquiriesBody .inquiry-data-row'));
    const emptyRow = document.getElementById('emptyInquiriesRow');
    const tabs = document.querySelectorAll('#statusTabs .status-tab');
    const searchInput = document.getElementById('searchInput');
    const showingText = document.getElementById('showingText');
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
                renderTable();
            });
        }
        return btn;
    }

    function appendFillerRows(count, startIndex) {
        for (let i = 0; i < count; i++) {
            const tr = document.createElement('tr');
            tr.className = 'empty-filler-row ' + (((startIndex + i) % 2 === 0) ? 'stripe-odd' : 'stripe-even');
            const td = document.createElement('td');
            td.colSpan = 7;
            tr.appendChild(td);
            tbody.appendChild(tr);
        }
    }

    function renderPaginationButtons(totalPages) {
        paginationEl.innerHTML = '';
        paginationEl.appendChild(makePageBtn('Previous', currentPage - 1, { disabled: currentPage <= 1 }));

        for (let page = 1; page <= totalPages; page++) {
            paginationEl.appendChild(makePageBtn(String(page), page, { active: page === currentPage }));
        }

        paginationEl.appendChild(makePageBtn('Next', currentPage + 1, { disabled: currentPage >= totalPages }));
    }

    function renderTable() {
        if (dataRows.length === 0) {
            showingText.textContent = 'Showing 0 inquiries';
            renderPaginationButtons(1);
            return;
        }

        tbody.querySelectorAll('.empty-filler-row').forEach((row) => row.remove());

        const query = (searchInput?.value || '').trim().toLowerCase();
        const filtered = dataRows.filter((row) => {
            const matchesStatus = activeStatus === 'all' || row.dataset.status === activeStatus;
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
            showingText.textContent = 'Showing 0 matching inquiries';
        } else {
            if (emptyRow) emptyRow.hidden = true;
            const start = (currentPage - 1) * ROWS_PER_PAGE;
            const slice = filtered.slice(start, start + ROWS_PER_PAGE);

            slice.forEach((row, idx) => {
                row.hidden = false;
                row.classList.add(idx % 2 === 0 ? 'stripe-odd' : 'stripe-even');
            });

            appendFillerRows(Math.max(0, ROWS_PER_PAGE - slice.length), slice.length);

            const noun = filtered.length === 1 ? 'inquiry' : 'inquiries';
            showingText.textContent = `Showing page ${currentPage} of ${totalPages} (${filtered.length} ${noun})`;
        }

        renderPaginationButtons(totalPages);
    }

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            tabs.forEach((t) => t.classList.remove('active'));
            tab.classList.add('active');
            activeStatus = tab.dataset.status || 'all';
            currentPage = 1;
            renderTable();
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            currentPage = 1;
            renderTable();
        });
    }

    renderTable();
    </script>

</body>
</html>