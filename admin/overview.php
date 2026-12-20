<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/db.php';

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$admin_name = $_SESSION['display_name'] ?? 'Travel team';

function formatCode(string $prefix, int $id): string
{
    return sprintf('%s%03d', $prefix, $id);
}

function formatDateRange(string $startDate, int $numDays): string
{
    $start = new DateTimeImmutable($startDate);
    $days  = max(1, $numDays);
    $end   = $start->modify('+' . ($days - 1) . ' days');

    if ($start->format('Y-m-d') === $end->format('Y-m-d')) {
        return $start->format('M j, Y');
    }
    if ($start->format('Y-m') === $end->format('Y-m')) {
        return $start->format('M j') . '–' . $end->format('j, Y');
    }
    if ($start->format('Y') === $end->format('Y')) {
        return $start->format('M j') . '–' . $end->format('M j, Y');
    }
    return $start->format('M j, Y') . '–' . $end->format('M j, Y');
}

function formatPhp(float|string $amount): string
{
    $value    = (float) $amount;
    $decimals = ((int) round($value * 100) % 100 === 0) ? 0 : 2;
    return 'Php ' . number_format($value, $decimals);
}

function formatShortDate(?string $dateTime): string
{
    $trimmed = trim((string) $dateTime);
    if ($trimmed === '') {
        return '';
    }

    try {
        return (new DateTimeImmutable($trimmed))->format('M j, Y');
    } catch (Exception) {
        return '';
    }
}

$generalPendingCount    = 0;
$packagePendingCount    = 0;
$paymentPendingCount    = 0;
$overdueBookingCount    = 0;
$nextGeneral            = null;
$nextPackage            = null;
$nextBooking            = null;
$pinnedPackage          = null;
$defaultYear            = (int) date('Y');
$chartPackages          = [];
$chartSeries            = []; // Values: [year => ['all' => [12 counts], package_id => [12 counts]]]
$totalRevenue           = 0.0;
$totalRefunded          = 0.0;
$verifiedPaymentCount   = 0;
$refundedPaymentCount   = 0;
$confirmingPaymentCount = 0;

try {
    $generalPendingCount = (int) $pdo
        ->query("SELECT COUNT(*) FROM general_inquiries WHERE status = 'Pending'")
        ->fetchColumn();

    $stmt = $pdo->query("
        SELECT gi.general_inquiry_id, c.full_name
        FROM general_inquiries gi
        JOIN clients c ON c.client_id = gi.client_id
        WHERE gi.status = 'Pending'
        ORDER BY gi.created_at ASC, gi.general_inquiry_id ASC
        LIMIT 1
    ");
    $nextGeneral = $stmt->fetch() ?: null;

    $packagePendingCount = (int) $pdo
        ->query("SELECT COUNT(*) FROM package_inquiries WHERE status = 'Pending'")
        ->fetchColumn();

    $stmt = $pdo->query("
        SELECT pi.package_inquiry_id, p.package_title
        FROM package_inquiries pi
        JOIN packages p ON p.package_id = pi.package_id
        WHERE pi.status = 'Pending'
        ORDER BY pi.created_at ASC, pi.package_inquiry_id ASC
        LIMIT 1
    ");
    $nextPackage = $stmt->fetch() ?: null;

    $paymentPendingCount = (int) $pdo
        ->query("SELECT COUNT(*) FROM bookings WHERE booking_status = 'Pending Payment'")
        ->fetchColumn();

    $overdueBookingCount = (int) $pdo
        ->query("
            SELECT COUNT(*)
            FROM bookings
            WHERE booking_status IN ('Pending Payment', 'Confirmed')
              AND remaining_balance > 0
              AND payment_deadline IS NOT NULL
              AND payment_deadline < NOW()
        ")
        ->fetchColumn();

    $stmt = $pdo->query("
        SELECT
            b.booking_id,
            b.remaining_balance,
            b.payment_deadline,
            b.booking_status,
            p.package_title,
            p.num_days,
            ps.start_date,
            (b.payment_deadline IS NOT NULL AND b.payment_deadline < NOW()) AS is_overdue
        FROM bookings b
        JOIN package_inquiries pi ON pi.package_inquiry_id = b.package_inquiry_id
        JOIN packages p           ON p.package_id          = pi.package_id
        JOIN package_schedules ps ON ps.schedule_id        = pi.schedule_id
        WHERE b.booking_status IN ('Pending Payment', 'Confirmed')
          AND b.remaining_balance > 0
        ORDER BY
            (b.payment_deadline IS NULL) ASC,
            b.payment_deadline ASC,
            ps.start_date ASC,
            b.booking_id ASC
        LIMIT 1
    ");
    $nextBooking = $stmt->fetch() ?: null;

    $stmt = $pdo->query("
        SELECT package_title, price, num_days, num_nights, is_featured, status
        FROM packages
        ORDER BY
            (status = 'active') DESC,
            is_featured DESC,
            created_at DESC,
            package_id DESC
        LIMIT 1
    ");
    $pinnedPackage = $stmt->fetch() ?: null;

    $chartPackages = $pdo->query("
        SELECT package_id, package_title, status
        FROM packages
        ORDER BY (status = 'active') DESC, package_title ASC
    ")->fetchAll();

    $rows = $pdo->query("
        SELECT
            pi.package_id,
            YEAR(ps.start_date)  AS travel_year,
            MONTH(ps.start_date) AS travel_month,
            COUNT(b.booking_id)  AS booking_count
        FROM bookings b
        JOIN package_inquiries pi ON pi.package_inquiry_id = b.package_inquiry_id
        JOIN package_schedules ps ON ps.schedule_id        = pi.schedule_id
        WHERE b.booking_status <> 'Cancelled'
        GROUP BY pi.package_id, YEAR(ps.start_date), MONTH(ps.start_date)
        ORDER BY travel_year DESC, pi.package_id ASC, travel_month ASC
    ")->fetchAll();

    foreach ($rows as $row) {
        $yrKey  = (string) $row['travel_year'];
        $pkgKey = (string) $row['package_id'];
        $idx    = (int) $row['travel_month'] - 1; // MySQL months 1–12 -> array index 0–11
        $count  = (int) $row['booking_count'];

        if (!isset($chartSeries[$yrKey])) {
            $chartSeries[$yrKey] = ['all' => array_fill(0, 12, 0)];
        }
        if (!isset($chartSeries[$yrKey][$pkgKey])) {
            $chartSeries[$yrKey][$pkgKey] = array_fill(0, 12, 0);
        }

        $chartSeries[$yrKey][$pkgKey][$idx] += $count;
        $chartSeries[$yrKey]['all'][$idx]   += $count;
    }

    $revRow = $pdo->query("
        SELECT
            COALESCE(SUM(
                CASE
                    WHEN payment_status IN ('Received', 'Partially Refunded', 'Refunded')
                        THEN GREATEST(amount_paid - refund_amount, 0)
                    ELSE 0
                END
            ), 0) AS total_revenue,
            COALESCE(SUM(
                CASE
                    WHEN payment_status IN ('Partially Refunded', 'Refunded')
                        THEN refund_amount
                    ELSE 0
                END
            ), 0) AS total_refunded,
            COALESCE(SUM(
                CASE
                    WHEN payment_status IN ('Received', 'Partially Refunded', 'Refunded')
                        THEN 1
                    ELSE 0
                END
            ), 0) AS verified_count,
            COALESCE(SUM(
                CASE
                    WHEN payment_status IN ('Partially Refunded', 'Refunded')
                        THEN 1
                    ELSE 0
                END
            ), 0) AS refunded_count,
            COALESCE(SUM(
                CASE
                    WHEN payment_status = 'Confirming'
                        THEN 1
                    ELSE 0
                END
            ), 0) AS confirming_count
        FROM payments
    ")->fetch();

    if ($revRow) {
        $totalRevenue           = (float) $revRow['total_revenue'];
        $totalRefunded          = (float) $revRow['total_refunded'];
        $verifiedPaymentCount   = (int) $revRow['verified_count'];
        $refundedPaymentCount   = (int) $revRow['refunded_count'];
        $confirmingPaymentCount = (int) $revRow['confirming_count'];
    }

} catch (PDOException $e) {
    error_log('Overview KPI query failed: ' . $e->getMessage());
}

$yearSet = [$defaultYear => true];
foreach (array_keys($chartSeries) as $yr) {
    $yearSet[(int) $yr] = true;
}
$chartYears = array_keys($yearSet);
rsort($chartYears, SORT_NUMERIC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - Dashboard Overview</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/admin.css?v=<?= filemtime(__DIR__ . '/css/admin.css') ?>">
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
            <a href="overview.php" class="admin-tab-pill active">Overview</a>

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

            <a href="booking-management.php" class="admin-tab-pill">Booking Management</a>
            <a href="package-management.php" class="admin-tab-pill">Package Management</a>
        </nav>

        <!-- Page Title -->
        <div class="admin-page-header">
            <span class="admin-eyebrow">ADMIN OVERVIEW</span>
            <h1 class="admin-page-title">Dashboard Overview</h1>
            <p class="admin-page-subtitle">Review pending inquiries, track booking payments, and manage travel packages.</p>
        </div>

        <!-- TOP KPI SUMMARY CARDS -->
        <section class="overview-kpi-grid">
            <div class="kpi-card kpi-card-blue">
                <span class="kpi-eyebrow">GENERAL INQUIRIES</span>
                <div class="kpi-metric-row">
                    <span class="kpi-number" id="kpiGeneralPending"><?= $generalPendingCount ?></span>
                    <span class="kpi-label">Pending replies</span>
                </div>
            </div>

            <div class="kpi-card kpi-card-blue">
                <span class="kpi-eyebrow">PACKAGE INQUIRIES</span>
                <div class="kpi-metric-row">
                    <span class="kpi-number" id="kpiPackagePending"><?= $packagePendingCount ?></span>
                    <span class="kpi-label">Pending reviews</span>
                </div>
            </div>

            <div class="kpi-card kpi-card-gold">
                <span class="kpi-eyebrow">BOOKING PAYMENTS</span>
                <div class="kpi-metric-row">
                    <span class="kpi-number" id="kpiPaymentPending"><?= $paymentPendingCount ?></span>
                    <span class="kpi-label">Pending payment</span>
                </div>
            </div>
        </section>

        <!-- MIDDLE ACTION CARDS (3 COLUMNS) -->
        <section class="overview-cards-grid">
            <!-- Card 1: Inquiries to review -->
            <article class="overview-card">
                <div class="overview-card-top">
                    <h2 class="overview-card-title">Inquiries to review</h2>
                    <p class="overview-card-desc">Reply to general questions and review requests for package quotes.</p>

                    <div class="overview-item-list">
                        <div class="overview-list-row">
                            <div>
                                <strong class="overview-item-heading">General inquiries</strong>
                                <span class="overview-item-sub" id="ovGenPreview">
                                    <?php if ($nextGeneral): ?>
                                        <?= htmlspecialchars(formatCode('INQ', (int) $nextGeneral['general_inquiry_id']) . ' · ' . $nextGeneral['full_name'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php else: ?>
                                        No pending inquiries
                                    <?php endif; ?>
                                </span>
                            </div>
                            <?php if ($nextGeneral): ?>
                                <span class="status-badge status-pending">Pending</span>
                            <?php endif; ?>
                        </div>

                        <div class="overview-list-row">
                            <div>
                                <strong class="overview-item-heading">Package inquiries</strong>
                                <span class="overview-item-sub" id="ovPkgPreview">
                                    <?php if ($nextPackage): ?>
                                        <?= htmlspecialchars(formatCode('INQ', (int) $nextPackage['package_inquiry_id']) . ' · ' . $nextPackage['package_title'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php else: ?>
                                        No pending inquiries
                                    <?php endif; ?>
                                </span>
                            </div>
                            <?php if ($nextPackage): ?>
                                <span class="status-badge status-pending">Pending</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="overview-card-footer">
                    <a href="general-inquiries.php" class="btn-overview-gold">Review Inquiries</a>
                </div>
            </article>

            <!-- Card 2: Bookings to follow up -->
            <article class="overview-card">
                <div class="overview-card-top">
                    <h2 class="overview-card-title">Bookings to follow up</h2>
                    <p class="overview-card-desc">
                        Review outstanding balances in Booking Management.
                        <?php if ($overdueBookingCount > 0): ?>
                            <?= htmlspecialchars(sprintf(' %d overdue.', $overdueBookingCount), ENT_QUOTES, 'UTF-8') ?>
                        <?php endif; ?>
                    </p>

                    <div class="overview-item-list">
                        <div class="overview-list-row">
                            <div>
                                <strong class="overview-item-heading" id="ovBookingPkg">
                                    <?= $nextBooking ? htmlspecialchars((string) $nextBooking['package_title'], ENT_QUOTES, 'UTF-8') : 'No pending balances' ?>
                                </strong>
                                <span class="overview-item-sub" id="ovBookingMeta">
                                    <?php if ($nextBooking): ?>
                                        <?php
                                            $bookingMeta = formatCode('BKN', (int) $nextBooking['booking_id'])
                                                . ' · '
                                                . formatDateRange((string) $nextBooking['start_date'], (int) $nextBooking['num_days']);
                                            $dueLabel = formatShortDate($nextBooking['payment_deadline'] ?? null);
                                            if ($dueLabel !== '') {
                                                $bookingMeta .= ((int) $nextBooking['is_overdue'] === 1)
                                                    ? " · Overdue ({$dueLabel})"
                                                    : " · Due {$dueLabel}";
                                            }
                                        ?>
                                        <?= htmlspecialchars($bookingMeta, ENT_QUOTES, 'UTF-8') ?>
                                    <?php else: ?>
                                        All current bookings are settled
                                    <?php endif; ?>
                                </span>
                            </div>
                            <?php if ($nextBooking): ?>
                                <?php
                                    $bookingBadgeClass = ($nextBooking['booking_status'] === 'Confirmed')
                                        ? 'status-confirmed'
                                        : 'status-pending';
                                ?>
                                <span class="status-badge <?= $bookingBadgeClass ?>" id="ovBookingStatus">
                                    <?= htmlspecialchars((string) $nextBooking['booking_status'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="overview-balance-row">
                            <span>Outstanding balance</span>
                            <strong id="ovBookingBalance">
                                <?= $nextBooking ? htmlspecialchars(formatPhp($nextBooking['remaining_balance']), ENT_QUOTES, 'UTF-8') : 'Php 0' ?>
                            </strong>
                        </div>
                    </div>
                </div>

                <div class="overview-card-footer">
                    <a href="booking-management.php" class="btn-overview-gold">Manage Bookings</a>
                </div>
            </article>

            <!-- Card 3: Manage travel packages -->
            <article class="overview-card">
                <div class="overview-card-top">
                    <span class="admin-eyebrow">PACKAGE MANAGEMENT</span>
                    <h2 class="overview-card-title">Manage travel packages</h2>
                    <p class="overview-card-desc">Update pricing, itineraries, and inclusions for your travel offers.</p>

                    <div class="pinned-package-callout">
                        <span class="kpi-eyebrow">
                            <?= ($pinnedPackage && (int) $pinnedPackage['is_featured'] === 1) ? 'PINNED PACKAGE' : 'LATEST PACKAGE' ?>
                        </span>
                        <div class="pinned-callout-row">
                            <strong class="pinned-pkg-name" id="ovPinnedName">
                                <?= $pinnedPackage ? htmlspecialchars($pinnedPackage['package_title'], ENT_QUOTES, 'UTF-8') : 'No packages yet' ?>
                            </strong>
                            <?php if ($pinnedPackage): ?>
                                <?php
                                    $isActive   = ($pinnedPackage['status'] === 'active');
                                    $badgeClass = $isActive ? 'status-confirmed' : 'status-pending';
                                ?>
                                <span class="status-badge <?= $badgeClass ?>" id="ovPinnedStatus">
                                    <?= $isActive ? 'Active' : 'Archived' ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <span class="pinned-pkg-meta" id="ovPinnedMeta">
                            <?php if ($pinnedPackage): ?>
                                <?php
                                    $days     = (int) $pinnedPackage['num_days'];
                                    $nights   = (int) $pinnedPackage['num_nights'];
                                    $duration = sprintf(
                                        '%d %s / %d %s',
                                        $days,
                                        $days === 1 ? 'Day' : 'Days',
                                        $nights,
                                        $nights === 1 ? 'Night' : 'Nights'
                                    );
                                ?>
                                <?= htmlspecialchars($duration . ' · ' . formatPhp($pinnedPackage['price']) . ' per person', ENT_QUOTES, 'UTF-8') ?>
                            <?php else: ?>
                                Add a tour package in Package Management
                            <?php endif; ?>
                        </span>
                    </div>
                </div>

                <div class="overview-card-footer">
                    <a href="package-management.php" class="btn-overview-gold">Manage Packages</a>
                </div>
            </article>
        </section>

        <!-- BOTTOM ANALYTICS CARDS (2 COLUMNS) -->
        <section class="overview-bottom-grid">
            <!-- Left: Booking Summary Chart -->
            <article class="overview-card">
                <div class="booking-summary-header">
                    <h2 class="overview-card-title">Booking Summary</h2>

                    <div class="chart-filters">
                        <select id="chartPkgSelect" class="chart-pill-select" aria-label="Filter package">
                            <option value="all" selected>All Packages</option>
                            <?php foreach ($chartPackages as $pkg): ?>
                                <?php
                                    $pkgLabel = $pkg['package_title'] . ($pkg['status'] === 'archived' ? ' (Archived)' : '');
                                ?>
                                <option value="<?= (int) $pkg['package_id'] ?>">
                                    <?= htmlspecialchars($pkgLabel, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <select id="chartYearSelect" class="chart-pill-select" aria-label="Filter year">
                            <?php foreach ($chartYears as $yr): ?>
                                <option value="<?= $yr ?>" <?= $yr === $defaultYear ? 'selected' : '' ?>>
                                    Year <?= $yr ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="booking-chart-box">
                    <div class="chart-y-axis" id="chartYAxis">
                        <span>4</span>
                        <span>3</span>
                        <span>2</span>
                        <span>1</span>
                        <span>0</span>
                    </div>

                    <div class="chart-bars-area" id="chartBarsArea">
                        <div class="chart-grid-lines">
                            <span></span><span></span><span></span><span></span><span></span>
                        </div>
                        <?php
                            $shortMonths = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
                            foreach ($shortMonths as $mLabel):
                        ?>
                            <div class="chart-bar-col">
                                <div class="chart-bar-track"><div class="chart-bar-fill" style="height: 0%;"></div></div>
                                <span class="chart-x-label"><?= $mLabel ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </article>

            <!-- Right: Revenue Summary -->
            <article class="overview-card">
                <h2 class="overview-card-title">Revenue Summary</h2>

                <div class="revenue-summary-callout">
                    <span class="kpi-eyebrow"><?= $totalRefunded > 0 ? 'NET AGENCY REVENUE' : 'TOTAL AGENCY REVENUE' ?></span>
                    <div class="revenue-amount-display" id="ovTotalRevenue">
                        <?= htmlspecialchars(formatPhp($totalRevenue), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <p class="revenue-subtext" id="ovRevenueNote">
                        <?php
                            if ($verifiedPaymentCount === 0) {
                                $revNote = 'No verified payments recorded yet.';
                            } else {
                                $revNote = sprintf(
                                    'From %d verified %s received.',
                                    $verifiedPaymentCount,
                                    $verifiedPaymentCount === 1 ? 'payment' : 'payments'
                                );
                            }

                            if ($refundedPaymentCount > 0) {
                                $revNote .= sprintf(
                                    ' Net after %s refunded (%d %s).',
                                    formatPhp($totalRefunded),
                                    $refundedPaymentCount,
                                    $refundedPaymentCount === 1 ? 'payment' : 'payments'
                                );
                            }

                            if ($confirmingPaymentCount > 0) {
                                $revNote .= sprintf(
                                    ' %d awaiting verification.',
                                    $confirmingPaymentCount
                                );
                            }

                            echo htmlspecialchars($revNote, ENT_QUOTES, 'UTF-8');
                        ?>
                    </p>
                </div>
            </article>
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

    const chartSeries = <?= json_encode(
        (object) $chartSeries,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?: '{}' ?>;

    const monthNames = [
        'January', 'February', 'March', 'April', 'May', 'June',
        'July', 'August', 'September', 'October', 'November', 'December'
    ];

    function getNiceAxisMax(maxVal) {
        if (maxVal <= 4) return 4;
        const rawStep = maxVal / 4;
        if (rawStep <= 10) return Math.ceil(rawStep) * 4;
        return Math.ceil(rawStep / 5) * 5 * 4;
    }

    function updateBookingChart() {
        const pkgKey = document.getElementById('chartPkgSelect').value;
        const yrKey  = document.getElementById('chartYearSelect').value;
        const counts = chartSeries[yrKey]?.[pkgKey] ?? Array(12).fill(0);

        const axisMax = getNiceAxisMax(Math.max(...counts));
        const step    = axisMax / 4;

        const yLabels = document.querySelectorAll('#chartYAxis span');
        yLabels.forEach((span, i) => {
            span.textContent = String(axisMax - (step * i));
        });

        const cols = document.querySelectorAll('#chartBarsArea .chart-bar-col');
        cols.forEach((col, i) => {
            const count = Number(counts[i] ?? 0);
            const pct   = (count / axisMax) * 100;
            const fill  = col.querySelector('.chart-bar-fill');

            fill.style.height = `${pct}%`;
            col.title = `${monthNames[i]} ${yrKey}: ${count} ${count === 1 ? 'booking' : 'bookings'}`;
        });
    }

    document.getElementById('chartPkgSelect').addEventListener('change', updateBookingChart);
    document.getElementById('chartYearSelect').addEventListener('change', updateBookingChart);

    document.addEventListener('DOMContentLoaded', updateBookingChart);
    </script>

</body>
</html>