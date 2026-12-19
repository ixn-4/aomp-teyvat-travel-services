<?php
session_start();
$admin_name = $_SESSION['user_name'] ?? 'Travel team';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - General Inquiries</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/admin.css">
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
                    <a href="general-inquiries.php" class="active-sub">General Inquiries</a>
                    <a href="package-inquiries.php">Package Inquiries</a>
                </div>
            </div>

            <a href="booking-management.php" class="admin-tab-pill">Booking Management</a>
            <a href="package-management.php" class="admin-tab-pill">Package Management</a>
        </nav>

        <!-- Page Title -->
        <div class="admin-page-header">
            <span class="admin-eyebrow">INQUIRY MANAGEMENT</span>
            <h1 class="admin-page-title">General Inquiries</h1>
            <p class="admin-page-subtitle">Review client questions, send timely responses, and guide every traveler with confidence.</p>
        </div>

        <!-- Status Filter Tabs -->
        <div class="status-tabs" id="statusTabs">
            <button type="button" class="status-tab active" data-status="all">All Inquiries</button>
            <button type="button" class="status-tab" data-status="pending">Pending</button>
            <button type="button" class="status-tab" data-status="answered">Answered</button>
        </div>

        <!-- Search Toolbar -->
        <div class="toolbar-row">
            <input type="text" id="searchInput" class="search-input" placeholder="Search by client name or inquire id">
        </div>

        <!-- Inquiries Table Card -->
        <section class="table-card">
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Inquire ID</th>
                            <th>Client Name</th>
                            <th>Inquiry</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody id="inquiriesBody">
                        <tr class="empty-filler-row"><td colspan="5"></td></tr>
                    </tbody>
                </table>
            </div>

            <!-- Table Footer & Pagination -->
            <div class="table-footer">
                <span class="showing-text" id="showingText">Showing 1 of 1 inquiry</span>

                <div class="pagination-controls" id="pagination-controls">
                    <button type="button" class="page-btn" onclick="goPrevPage()">Previous</button>
                    <button type="button" class="page-number-btn" onclick="changePage(1)">1</button>
                    <button type="button" class="page-btn" onclick="goNextPage()">Next</button>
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

    function escapeHTML(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatInquiryCode(item) {
        if (item.inquiryCode) return String(item.inquiryCode);
        const num = Number(item.id) || 1;
        return 'INQ' + String(num).padStart(3, '0');
    }

    function truncatePreview(text, maxLen = 74) {
        const clean = String(text ?? '').trim();
        if (clean.length <= maxLen) return clean;
        return clean.slice(0, maxLen).trimEnd() + '....';
    }

    const ROWS_PER_PAGE = 8;
    let currentPage = 1;
    let activeStatus = 'all';
    let lastTotalPages = 1;

    const tabs = document.querySelectorAll('.status-tab');
    const searchInput = document.getElementById('searchInput');
    const showingText = document.getElementById('showingText');
    const tbody = document.getElementById('inquiriesBody');

    const defaultInquiries = [
        {
            id: 1,
            inquiryCode: 'INQ001',
            name: 'Rimuru Tempest',
            email: 'rimurutempest@gmail.com',
            phoneNumber: '',
            message: 'Hi! Do you offer private airport transfers and kid-friendly tour options for a 3-day trip to Mondstadt this December?',
            status: 'pending',
            reply: ''
        },
        {
            id: 2,
            inquiryCode: 'INQ002',
            name: 'Veldora Tempest',
            email: 'veldoratempest@gmail.com',
            phoneNumber: '+63 911 6767 988',
            message: "Hello! We're a group of 3 planning a 4-day trip to Inazuma this December and wanted to ask if inter-island ferry passes, guided shrine tours, and hotel accommodations are included in your package.",
            status: 'pending',
            reply: ''
        }
    ];

    function getInquiries() {
        let saved = null;
        try {
            saved = JSON.parse(localStorage.getItem('generalInquiries'));
        } catch (err) {
            saved = null;
        }

        if (!Array.isArray(saved)) {
            saved = [...defaultInquiries];
            localStorage.setItem('generalInquiries', JSON.stringify(saved));
        } else {
            defaultInquiries.forEach(def => {
                const existingIndex = saved.findIndex(item => Number(item.id) === Number(def.id));
                if (existingIndex === -1) {
                    saved.push({ ...def });
                } else {
                    saved[existingIndex] = {
                        ...def,
                        ...saved[existingIndex],
                        inquiryCode: saved[existingIndex].inquiryCode || def.inquiryCode
                    };
                }
            });
            localStorage.setItem('generalInquiries', JSON.stringify(saved));
        }
        return saved;
    }

    function renderTable() {
        const allInquiries = getInquiries();
        const query = searchInput.value.trim().toLowerCase();

        const filteredInquiries = allInquiries
            .filter(item => {
                const itemStatus = (item.status || 'pending').toLowerCase();
                if (itemStatus === 'closed') return false;

                const statusMatch = activeStatus === 'all' || itemStatus === activeStatus;
                const code = formatInquiryCode(item).toLowerCase();
                const textMatch = !query ||
                    code.includes(query) ||
                    (item.name || '').toLowerCase().includes(query);

                return statusMatch && textMatch;
            })
            .sort((a, b) => Number(a.id) - Number(b.id));

        const totalItems = filteredInquiries.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / ROWS_PER_PAGE));
        lastTotalPages = totalPages;

        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const startIndex = (currentPage - 1) * ROWS_PER_PAGE;
        const pageItems = filteredInquiries.slice(startIndex, startIndex + ROWS_PER_PAGE);

        tbody.innerHTML = '';

        pageItems.forEach(item => {
            const code = formatInquiryCode(item);
            const statusKey = (item.status || 'pending').toLowerCase();
            const safeStatusClass = statusKey === 'answered' ? 'status-confirmed' : 'status-pending';
            const statusLabel = statusKey.charAt(0).toUpperCase() + statusKey.slice(1);

            const tr = document.createElement('tr');
            tr.className = 'inquiry-row';

            tr.innerHTML = `
                <td class="client-name">${escapeHTML(code)}</td>
                <td>${escapeHTML(item.name)}</td>
                <td>
                    <div class="inquiry-preview">${escapeHTML(truncatePreview(item.message))}</div>
                </td>
                <td class="status-cell">
                    <span class="status-badge ${safeStatusClass}">${escapeHTML(statusLabel)}</span>
                </td>
                <td class="action-cell">
                    <a href="general-inquiries-view.php?id=${encodeURIComponent(item.id)}" class="btn-review">View</a>
                </td>
            `;
            tbody.appendChild(tr);
        });

        const neededFillers = ROWS_PER_PAGE - pageItems.length;
        for (let i = 0; i < neededFillers; i++) {
            const fillerTr = document.createElement('tr');
            fillerTr.className = 'empty-filler-row';
            fillerTr.innerHTML = `<td colspan="5"></td>`;
            tbody.appendChild(fillerTr);
        }

        if (showingText) {
            showingText.textContent = `Showing ${currentPage} of ${totalPages} ${totalPages === 1 ? 'inquiry' : 'inquiries'}`;
        }

        renderPaginationButtons(totalPages);
    }

    function renderPaginationButtons(totalPages) {
        const controls = document.getElementById('pagination-controls');
        if (!controls) return;

        let html = `
            <button type="button" class="page-btn" onclick="goPrevPage()">
                Previous
            </button>
        `;

        for (let page = 1; page <= totalPages; page++) {
            if (page === currentPage) {
                html += `<button type="button" class="page-number-btn" onclick="changePage(${page})">${page}</button>`;
            } else {
                html += `
                    <button type="button" class="page-btn" onclick="changePage(${page})">
                        ${page}
                    </button>
                `;
            }
        }

        html += `
            <button type="button" class="page-btn" onclick="goNextPage()">
                Next
            </button>
        `;

        controls.innerHTML = html;
    }

    function changePage(newPage) {
        currentPage = Math.min(Math.max(1, newPage), lastTotalPages);
        renderTable();
    }

    function goPrevPage() {
        currentPage = currentPage > 1 ? currentPage - 1 : lastTotalPages;
        renderTable();
    }

    function goNextPage() {
        currentPage = currentPage < lastTotalPages ? currentPage + 1 : 1;
        renderTable();
    }

    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            tabs.forEach(t => t.classList.remove('active'));
            tab.classList.add('active');
            activeStatus = tab.dataset.status.toLowerCase();
            currentPage = 1;
            renderTable();
        });
    });

    searchInput.addEventListener('input', () => {
        currentPage = 1;
        renderTable();
    });

    document.addEventListener('DOMContentLoaded', renderTable);

    window.addEventListener('storage', (e) => {
        if (e.key === 'generalInquiries') renderTable();
    });
    </script>

</body>
</html>