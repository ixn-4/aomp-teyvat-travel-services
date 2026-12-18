<?php
session_start();
$admin_name = $_SESSION['user_name'] ?? 'Travel team';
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

    <link rel="stylesheet" href="css/admin.css">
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

        <!-- Status Filter Tabs -->
        <div class="status-tabs" id="bookingStatusTabs">
            <button type="button" class="status-tab active" data-filter="all" onclick="setBookingFilter('all', this)">All Bookings</button>
            <button type="button" class="status-tab" data-filter="pending payment" onclick="setBookingFilter('pending payment', this)">Pending Payment</button>
            <button type="button" class="status-tab" data-filter="confirmed" onclick="setBookingFilter('confirmed', this)">Confirmed</button>
            <button type="button" class="status-tab" data-filter="completed" onclick="setBookingFilter('completed', this)">Completed</button>
            <button type="button" class="status-tab" data-filter="cancelled" onclick="setBookingFilter('cancelled', this)">Cancelled</button>
        </div>

        <!-- Search Toolbar -->
        <div class="toolbar-row">
            <input type="text" id="bookingSearchInput" class="search-input" placeholder="Search by booking ID" oninput="renderBookingsTable()">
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
                    <tbody id="bookingsTableBody"></tbody>
                </table>
            </div>

            <div class="table-footer">
                <span class="showing-text" id="bookingsCountLabel">Showing 1 of 1 page</span>
                <div class="pagination-controls" id="pagination-controls">
                    <button type="button" class="page-btn" onclick="renderBookingsTable()">Previous</button>
                    <button type="button" class="page-number-btn" onclick="renderBookingsTable()">1</button>
                    <button type="button" class="page-btn" onclick="renderBookingsTable()">Next</button>
                </div>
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

    const LOCKED_BOOKINGS = [
        {
            id: 1,
            bookingCode: 'BKN001',
            packageName: 'Mondstadt',
            travelDates: 'December 04 - 06 2026',
            travelers: 2,
            status: 'pending payment',
            statusLabel: 'Pending Payment',
            balance: 'Php 20,000',
            paymentDeadline: '05/2026/2027 00:00:00'
        },
        {
            id: 2,
            bookingCode: 'BKN002',
            packageName: 'Inazuma',
            travelDates: 'December 22 - 25 2026',
            travelers: 3,
            status: 'completed',
            statusLabel: 'Completed',
            balance: '------',
            paymentDeadline: '------'
        }
    ];

    let currentFilter = 'all';

    function escapeHTML(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function normalizeBookingStatus(rawStatus) {
        const val = String(rawStatus ?? '').trim().toLowerCase();
        if (val === 'completed' || val === 'complete') return 'completed';
        if (val === 'cancelled' || val === 'canceled' || val === 'declined') return 'cancelled';
        if (val === 'confirmed' || val === 'confirm') return 'confirmed';
        return 'pending payment';
    }

    function getStatusLabel(statusKey) {
        switch (statusKey) {
            case 'completed':
                return 'Completed';
            case 'cancelled':
                return 'Cancelled';
            case 'confirmed':
                return 'Confirmed';
            default:
                return 'Pending Payment';
        }
    }

    function getStatusBadge(statusKey, statusLabel) {
        const key = normalizeBookingStatus(statusKey);
        const label = statusLabel || getStatusLabel(key);
        if (key === 'completed') {
            return `<span class="status-badge-completed">${escapeHTML(label)}</span>`;
        }
        if (key === 'confirmed') {
            return `<span class="status-badge status-confirmed">${escapeHTML(label)}</span>`;
        }
        if (key === 'cancelled') {
            return `<span class="status-badge-cancelled">${escapeHTML(label)}</span>`;
        }
        return `<span class="status-badge status-pending">${escapeHTML(label)}</span>`;
    }

    function readStoredBookings() {
        const combined = [];
        ['managedBookings', 'bookings'].forEach((key) => {
            try {
                const parsed = JSON.parse(localStorage.getItem(key));
                if (Array.isArray(parsed)) {
                    combined.push(...parsed);
                }
            } catch (err) {}
        });
        return combined;
    }

    function getMergedBookings() {
        const saved = readStoredBookings();
        const seenCodes = new Set();

        const merged = LOCKED_BOOKINGS.map(locked => {
            const match = saved.find(item =>
                Number(item.id) === Number(locked.id) ||
                String(item.bookingCode || '').toUpperCase() === locked.bookingCode
            );

            seenCodes.add(locked.bookingCode);

            const resolvedStatus = match && match.status
                ? normalizeBookingStatus(match.status)
                : normalizeBookingStatus(locked.status);

            const isSettledOrCancelled = resolvedStatus === 'completed' || resolvedStatus === 'cancelled';

            return {
                ...locked,
                packageName: match?.packageName || match?.package || locked.packageName,
                travelDates: match?.travelDates || match?.travelDatesRange || locked.travelDates,
                travelers: match?.travelers ?? locked.travelers,
                status: resolvedStatus,
                statusLabel: getStatusLabel(resolvedStatus),
                balance: isSettledOrCancelled ? '------' : (match?.balance || locked.balance),
                paymentDeadline: isSettledOrCancelled ? '------' : (match?.paymentDeadline || locked.paymentDeadline)
            };
        });

        saved.forEach(item => {
            const code = String(item.bookingCode || '').trim().toUpperCase();
            if (!code || seenCodes.has(code)) return;
            seenCodes.add(code);

            const resolvedStatus = normalizeBookingStatus(item.status);
            const isSettledOrCancelled = resolvedStatus === 'completed' || resolvedStatus === 'cancelled';

            merged.push({
                id: item.id ?? code,
                bookingCode: code,
                packageName: item.packageName || item.package || '—',
                travelDates: item.travelDates || item.travelDatesRange || '—',
                travelers: item.travelers ?? 1,
                status: resolvedStatus,
                statusLabel: getStatusLabel(resolvedStatus),
                balance: isSettledOrCancelled ? '------' : (item.balance || '------'),
                paymentDeadline: isSettledOrCancelled ? '------' : (item.paymentDeadline || '------')
            });
        });

        return merged;
    }

    function setBookingFilter(filterKey, btnEl) {
        currentFilter = filterKey;
        document.querySelectorAll('#bookingStatusTabs .status-tab').forEach(btn => btn.classList.remove('active'));
        if (btnEl) btnEl.classList.add('active');
        renderBookingsTable();
    }

    function renderBookingsTable() {
        const searchTerm = (document.getElementById('bookingSearchInput')?.value || '').trim().toLowerCase();
        const tbody = document.getElementById('bookingsTableBody');
        const countLabel = document.getElementById('bookingsCountLabel');

        const rows = getMergedBookings().filter(item => {
            const matchesStatus = currentFilter === 'all' || item.status === currentFilter;
            const matchesSearch = !searchTerm
                || item.bookingCode.toLowerCase().includes(searchTerm)
                || item.packageName.toLowerCase().includes(searchTerm);
            return matchesStatus && matchesSearch;
        });

        let html = '';
        rows.forEach(item => {
            html += `
                <tr>
                    <td class="client-name">${escapeHTML(item.bookingCode)}</td>
                    <td>${escapeHTML(item.packageName)}</td>
                    <td>${escapeHTML(item.travelDates)}</td>
                    <td class="center-col">${escapeHTML(item.travelers)}</td>
                    <td class="center-col">${getStatusBadge(item.status, item.statusLabel)}</td>
                    <td>${escapeHTML(item.balance)}</td>
                    <td>${escapeHTML(item.paymentDeadline)}</td>
                    <td class="center-col"><a href="booking-management-view.php?id=${encodeURIComponent(item.id)}" class="btn-review">View</a></td>
                </tr>
            `;
        });

        const fillerRows = Math.max(1, 5 - rows.length);
        for (let i = 0; i < fillerRows; i++) {
            html += `<tr class="empty-filler-row"><td colspan="8"></td></tr>`;
        }

        tbody.innerHTML = html;
        countLabel.textContent = 'Showing 1 of 1 page';
    }

    document.addEventListener('DOMContentLoaded', renderBookingsTable);
    window.addEventListener('storage', (e) => {
        if (e.key === 'bookings' || e.key === 'managedBookings') {
            renderBookingsTable();
        }
    });
    window.addEventListener('focus', renderBookingsTable);
    </script>

</body>
</html>