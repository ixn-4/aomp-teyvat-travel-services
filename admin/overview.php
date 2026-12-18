<?php
session_start();
$admin_name = $_SESSION['user_name'] ?? 'Travel team';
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

    <link rel="stylesheet" href="css/admin.css">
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
                    <span class="kpi-number" id="kpiGeneralPending">2</span>
                    <span class="kpi-label">Pending replies</span>
                </div>
            </div>

            <div class="kpi-card kpi-card-blue">
                <span class="kpi-eyebrow">PACKAGE INQUIRIES</span>
                <div class="kpi-metric-row">
                    <span class="kpi-number" id="kpiPackagePending">2</span>
                    <span class="kpi-label">Pending reviews</span>
                </div>
            </div>

            <div class="kpi-card kpi-card-gold">
                <span class="kpi-eyebrow">BOOKING PAYMENTS</span>
                <div class="kpi-metric-row">
                    <span class="kpi-number" id="kpiPaymentPending">1</span>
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
                                <span class="overview-item-sub" id="ovGenPreview">INQ001 · Rimuru Tempest</span>
                            </div>
                            <span class="status-badge status-pending">Pending</span>
                        </div>

                        <div class="overview-list-row">
                            <div>
                                <strong class="overview-item-heading">Package inquiries</strong>
                                <span class="overview-item-sub" id="ovPkgPreview">INQ003 · Mondstadt</span>
                            </div>
                            <span class="status-badge status-pending">Pending</span>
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
                    <p class="overview-card-desc">Review outstanding balances in Booking Management.</p>

                    <div class="overview-item-list">
                        <div class="overview-list-row">
                            <div>
                                <strong class="overview-item-heading" id="ovBookingPkg">Mondstadt</strong>
                                <span class="overview-item-sub" id="ovBookingMeta">BKN001 · Dec 4–6, 2026</span>
                            </div>
                            <span class="status-badge status-pending" id="ovBookingStatus">Pending Payment</span>
                        </div>

                        <div class="overview-balance-row">
                            <span>Outstanding balance</span>
                            <strong id="ovBookingBalance">Php 20,000</strong>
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
                        <span class="kpi-eyebrow">PINNED PACKAGE</span>
                        <div class="pinned-callout-row">
                            <strong class="pinned-pkg-name" id="ovPinnedName">Inazuma</strong>
                            <span class="status-badge status-confirmed" id="ovPinnedStatus">Active</span>
                        </div>
                        <span class="pinned-pkg-meta" id="ovPinnedMeta">4 Days / 3 Nights · Php 18,000 per person</span>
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
                            <option value="Mondstadt" selected>Mondstadt</option>
                        </select>

                        <select id="chartYearSelect" class="chart-pill-select" aria-label="Filter year">
                            <option value="2026" selected>Year 2026</option>
                            <option value="2025">Year 2025</option>
                        </select>
                    </div>
                </div>

                <div class="booking-chart-box">
                    <div class="chart-y-axis">
                        <span>120</span>
                        <span>90</span>
                        <span>60</span>
                        <span>30</span>
                        <span>0</span>
                    </div>

                    <div class="chart-bars-area" id="chartBarsArea">
                        <div class="chart-grid-lines">
                            <span></span><span></span><span></span><span></span><span></span>
                        </div>

                        <div class="chart-bar-col">
                            <div class="chart-bar-track"><div class="chart-bar-fill" style="height: 25%;"></div></div>
                            <span class="chart-x-label">January</span>
                        </div>
                        <div class="chart-bar-col">
                            <div class="chart-bar-track"><div class="chart-bar-fill" style="height: 62%;"></div></div>
                            <span class="chart-x-label">February</span>
                        </div>
                        <div class="chart-bar-col">
                            <div class="chart-bar-track"><div class="chart-bar-fill" style="height: 62%;"></div></div>
                            <span class="chart-x-label">March</span>
                        </div>
                        <div class="chart-bar-col">
                            <div class="chart-bar-track"><div class="chart-bar-fill" style="height: 62%;"></div></div>
                            <span class="chart-x-label">April</span>
                        </div>
                        <div class="chart-bar-col">
                            <div class="chart-bar-track"><div class="chart-bar-fill" style="height: 92%;"></div></div>
                            <span class="chart-x-label">May</span>
                        </div>
                    </div>
                </div>
            </article>

            <!-- Right: Revenue Summary -->
            <article class="overview-card">
                <h2 class="overview-card-title">Revenue Summary</h2>

                <div class="revenue-summary-callout">
                    <span class="kpi-eyebrow">TOTAL AGENCY REVENUE</span>
                    <div class="revenue-amount-display" id="ovTotalRevenue">Php —</div>
                    <p class="revenue-subtext" id="ovRevenueNote">Revenue total not provided.</p>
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

    const defaultChartDatasets = {
        'Mondstadt_2026': [25, 62, 62, 62, 92],
        'Inazuma_2026': [40, 55, 78, 70, 88],
        'Liyue_2026': [30, 48, 60, 82, 74],
        'Sumeru_2026': [35, 52, 68, 75, 84],
        'Fontaine_2026': [45, 60, 72, 80, 95],
        'Natlan_2026': [28, 44, 58, 66, 79],
        'Snezhnaya_2026': [20, 38, 50, 64, 72],
        'Mondstadt_2025': [20, 45, 50, 58, 70],
        'Inazuma_2025': [35, 50, 64, 68, 80],
        'Liyue_2025': [22, 40, 52, 61, 69]
    };

    function populateChartPackages() {
        const pkgSelect = document.getElementById('chartPkgSelect');
        const yearSelect = document.getElementById('chartYearSelect');
        const packageNames = new Set(['Mondstadt', 'Inazuma', 'Liyue']);
        const years = new Set(['2026', '2025']);

        try {
            const packages = JSON.parse(localStorage.getItem('managedPackages'));
            if (Array.isArray(packages)) {
                packages.forEach(p => {
                    if (p && p.name) packageNames.add(p.name.trim());
                });
            }

            const bookings = JSON.parse(localStorage.getItem('managedBookings')) || JSON.parse(localStorage.getItem('bookings'));
            if (Array.isArray(bookings)) {
                bookings.forEach(b => {
                    const name = b.packageName || b.package;
                    if (name) packageNames.add(name.trim());
                    if (b.travelYear) years.add(String(b.travelYear));
                });
            }
        } catch (e) {}

        const currentPkg = pkgSelect.value || 'Mondstadt';
        pkgSelect.innerHTML = '';
        packageNames.forEach(name => {
            const opt = document.createElement('option');
            opt.value = name;
            opt.textContent = name;
            if (name === currentPkg) opt.selected = true;
            pkgSelect.appendChild(opt);
        });

        const currentYr = yearSelect.value || '2026';
        yearSelect.innerHTML = '';
        Array.from(years).sort((a, b) => Number(b) - Number(a)).forEach(yr => {
            const opt = document.createElement('option');
            opt.value = yr;
            opt.textContent = `Year ${yr}`;
            if (yr === currentYr) opt.selected = true;
            yearSelect.appendChild(opt);
        });
    }

    function getDynamicChartValues(pkg, yr) {
        if (defaultChartDatasets[`${pkg}_${yr}`]) {
            return defaultChartDatasets[`${pkg}_${yr}`];
        }
        const seed = pkg.split('').reduce((acc, ch) => acc + ch.charCodeAt(0), 0) + Number(yr);
        return [0, 1, 2, 3, 4].map(i => 25 + ((seed * (i + 3)) % 65));
    }

    function updateBookingChart() {
        const pkg = document.getElementById('chartPkgSelect').value;
        const yr = document.getElementById('chartYearSelect').value;
        const values = getDynamicChartValues(pkg, yr);
        const fills = document.querySelectorAll('#chartBarsArea .chart-bar-fill');
        fills.forEach((bar, i) => {
            bar.style.height = (values[i] ?? 25) + '%';
        });
    }

    document.getElementById('chartPkgSelect').addEventListener('change', updateBookingChart);
    document.getElementById('chartYearSelect').addEventListener('change', updateBookingChart);

    document.addEventListener('DOMContentLoaded', () => {
        populateChartPackages();
        updateBookingChart();

        try {
            const genList = JSON.parse(localStorage.getItem('generalInquiries'));
            if (Array.isArray(genList) && genList.length > 0) {
                const pendingGen = genList.filter(i => (i.status || 'pending').toLowerCase() === 'pending');
                document.getElementById('kpiGeneralPending').textContent = pendingGen.length;
                if (pendingGen[0]) {
                    const code = pendingGen[0].inquiryCode || pendingGen[0].code || 'INQ001';
                    const sender = pendingGen[0].name || pendingGen[0].customerName || 'Rimuru Tempest';
                    document.getElementById('ovGenPreview').textContent = `${code} · ${sender}`;
                }
            }

            const pkgInqList = JSON.parse(localStorage.getItem('packageInquiries'));
            if (Array.isArray(pkgInqList) && pkgInqList.length > 0) {
                const pendingPkg = pkgInqList.filter(i => (i.status || 'pending').toLowerCase() === 'pending');
                document.getElementById('kpiPackagePending').textContent = pendingPkg.length;
                if (pendingPkg[0]) {
                    const code = pendingPkg[0].inquiryCode || pendingPkg[0].code || 'INQ003';
                    const pkgLabel = pendingPkg[0].packageName || pendingPkg[0].package || pendingPkg[0].destination || 'Mondstadt';
                    document.getElementById('ovPkgPreview').textContent = `${code} · ${pkgLabel}`;
                }
            }

            const bookings = JSON.parse(localStorage.getItem('managedBookings')) || JSON.parse(localStorage.getItem('bookings'));
            if (Array.isArray(bookings) && bookings.length > 0) {
                const pendingPay = bookings.filter(b => (b.status || '').toLowerCase() === 'pending payment');
                document.getElementById('kpiPaymentPending').textContent = pendingPay.length;
                if (pendingPay[0]) {
                    document.getElementById('ovBookingPkg').textContent = pendingPay[0].packageName || pendingPay[0].package || 'Mondstadt';
                    document.getElementById('ovBookingMeta').textContent = `${pendingPay[0].bookingCode || 'BKN001'} · ${pendingPay[0].travelDatesRange || 'Dec 4–6'}, ${pendingPay[0].travelYear || '2026'}`;
                    document.getElementById('ovBookingBalance').textContent = pendingPay[0].balance || 'Php 20,000';
                }
            }

            const packages = JSON.parse(localStorage.getItem('managedPackages'));
            if (Array.isArray(packages) && packages.length > 0) {
                const pinned = packages.find(p => p.isPinned) || packages[0];
                document.getElementById('ovPinnedName').textContent = pinned.name || 'Inazuma';
                document.getElementById('ovPinnedStatus').textContent = pinned.isActive === false ? 'Inactive' : 'Active';
                document.getElementById('ovPinnedMeta').textContent = `${pinned.duration || '4 Days / 3 Nights'} · ${pinned.price || 'Php 18,000'} per person`;
            }
        } catch (err) {}
    });
    </script>

</body>
</html>