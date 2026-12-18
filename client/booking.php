<?php

// ==================== CLIENT BOOKING UPDATES PAGE (BOOKING.PHP) ====================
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

// ==================== TEMPORARY DEMO / MOCK BOOKING DATA (REMOVE BEFORE DEPLOY) ====================
// Temporary mock data used to demo the Booking Updates page across all lifecycle states
// (pending / confirmed / completed / cancelled) plus "All Bookings".
// Seeded into localStorage ONLY when no booking data exists yet, so it never overwrites
// REMOVE THIS ENTIRE BLOCK BEFORE FINAL DEPLOYMENT.
$demoMode = !empty($_GET['demo']);

$demoBookings = [
    [
        "id" => 1, "bookingId" => "BKN001",
        "package" => "Mondstadt", "selectedPackage" => "Mondstadt", "packageName" => "Mondstadt",
        "travelDates" => "Dec 26–28, 2026", "travelDateRange" => "Dec 26–28, 2026", "dates" => "Dec 26–28, 2026",
        "travelers" => "2", "noOfTravelers" => 2, "travelerCount" => 2,
        "status" => "pending",
        "balance" => "8500", "remainingBalance" => "8500",
        "paymentDeadline" => "2026-12-20", "deadline" => "2026-12-20",
        "totalPrice" => 12500, "price" => 12500, "total" => 12500, "amount" => 12500,
        "departureDate" => "2026-12-26", "departure" => "2026-12-26", "startDate" => "2026-12-26",
        "returnDate" => "2026-12-28", "return" => "2026-12-28", "endDate" => "2026-12-28",
        "paymentMethod" => "—", "paymentOption" => "—", "method" => "—", "paymentType" => "—",
    ],
    [
        "id" => 2, "bookingId" => "BKN002",
        "package" => "Liyue", "selectedPackage" => "Liyue", "packageName" => "Liyue",
        "travelDates" => "Jan 10–13, 2027", "travelDateRange" => "Jan 10–13, 2027", "dates" => "Jan 10–13, 2027",
        "travelers" => "4", "noOfTravelers" => 4, "travelerCount" => 4,
        "status" => "confirmed",
        "balance" => "0", "remainingBalance" => "0",
        "paymentDeadline" => "2026-12-15", "deadline" => "2026-12-15",
        "totalPrice" => 15000, "price" => 15000, "total" => 15000, "amount" => 15000,
        "departureDate" => "2027-01-10", "departure" => "2027-01-10", "startDate" => "2027-01-10",
        "returnDate" => "2027-01-13", "return" => "2027-01-13", "endDate" => "2027-01-13",
        "paymentMethod" => "Online Banking", "paymentOption" => "Online Banking", "method" => "Online Banking", "paymentType" => "Online Banking",
    ],
    [
        "id" => 3, "bookingId" => "BKN003",
        "package" => "Inazuma", "selectedPackage" => "Inazuma", "packageName" => "Inazuma",
        "travelDates" => "Nov 05–08, 2026", "travelDateRange" => "Nov 05–08, 2026", "dates" => "Nov 05–08, 2026",
        "travelers" => "2", "noOfTravelers" => 2, "travelerCount" => 2,
        "status" => "completed",
        "balance" => "0", "remainingBalance" => "0",
        "paymentDeadline" => null, "deadline" => null,
        "totalPrice" => 18000, "price" => 18000, "total" => 18000, "amount" => 18000,
        "departureDate" => "2026-11-05", "departure" => "2026-11-05", "startDate" => "2026-11-05",
        "returnDate" => "2026-11-08", "return" => "2026-11-08", "endDate" => "2026-11-08",
        "paymentMethod" => "Credit Card", "paymentOption" => "Credit Card", "method" => "Credit Card", "paymentType" => "Credit Card",
    ],
    [
        "id" => 4, "bookingId" => "BKN004",
        "package" => "Sumeru", "selectedPackage" => "Sumeru", "packageName" => "Sumeru",
        "travelDates" => "Dec 01–04, 2026", "travelDateRange" => "Dec 01–04, 2026", "dates" => "Dec 01–04, 2026",
        "travelers" => "3", "noOfTravelers" => 3, "travelerCount" => 3,
        "status" => "cancelled",
        "balance" => "0", "remainingBalance" => "0",
        "paymentDeadline" => null, "deadline" => null,
        "totalPrice" => 12500, "price" => 12500, "total" => 12500, "amount" => 12500,
        "departureDate" => "2026-12-01", "departure" => "2026-12-01", "startDate" => "2026-12-01",
        "returnDate" => "2026-12-04", "return" => "2026-12-04", "endDate" => "2026-12-04",
        "paymentMethod" => "—", "paymentOption" => "—", "method" => "—", "paymentType" => "—",
    ],
    [
        "id" => 5, "bookingId" => "BKN005",
        "package" => "Fontaine", "selectedPackage" => "Fontaine", "packageName" => "Fontaine",
        "travelDates" => "Jan 20–22, 2027", "travelDateRange" => "Jan 20–22, 2027", "dates" => "Jan 20–22, 2027",
        "travelers" => "1", "noOfTravelers" => 1, "travelerCount" => 1,
        "status" => "pending",
        "balance" => "6200", "remainingBalance" => "6200",
        "paymentDeadline" => "2026-12-22", "deadline" => "2026-12-22",
        "totalPrice" => 12500, "price" => 12500, "total" => 12500, "amount" => 12500,
        "departureDate" => "2027-01-20", "departure" => "2027-01-20", "startDate" => "2027-01-20",
        "returnDate" => "2027-01-22", "return" => "2027-01-22", "endDate" => "2027-01-22",
        "paymentMethod" => "—", "paymentOption" => "—", "method" => "—", "paymentType" => "—",
    ],
    [
        "id" => 6, "bookingId" => "BKN006",
        "package" => "Natlan", "selectedPackage" => "Natlan", "packageName" => "Natlan",
        "travelDates" => "Oct 18–21, 2026", "travelDateRange" => "Oct 18–21, 2026", "dates" => "Oct 18–21, 2026",
        "travelers" => "5", "noOfTravelers" => 5, "travelerCount" => 5,
        "status" => "completed",
        "balance" => "0", "remainingBalance" => "0",
        "paymentDeadline" => null, "deadline" => null,
        "totalPrice" => 12500, "price" => 12500, "total" => 12500, "amount" => 12500,
        "departureDate" => "2026-10-18", "departure" => "2026-10-18", "startDate" => "2026-10-18",
        "returnDate" => "2026-10-21", "return" => "2026-10-21", "endDate" => "2026-10-21",
        "paymentMethod" => "Gcash", "paymentOption" => "Gcash", "method" => "Gcash", "paymentType" => "Gcash",
    ],
];

if ($demoMode) {
    echo '<script><!-- TEMPORARY DEMO SEED (REMOVE BEFORE DEPLOY) -->';
    echo '(function(){try{';
    echo 'if(!localStorage.getItem("bookings")){';
    echo 'localStorage.setItem("bookings",'.json_encode($demoBookings).');';
    echo '}}catch(e){}})();';
    echo '</script>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bookings — Teyvat Travel Services</title>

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
            <a href="inquiry.php" class="overview-tab">Inquiry Management</a>
            <a href="booking.php" class="overview-tab active" aria-current="page">Booking Updates</a>
            <a href="payment-updates.php" class="overview-tab">Payment Updates</a>
        </nav>

        <!-- ==================== PAGE HEADER ==================== -->
        <section class="overview-hero">
            <span class="overview-eyebrow">BOOKING UPDATES</span>
            <h1 class="overview-title booking-page-title">Bookings</h1>
            <p class="overview-subtitle booking-page-subtitle">View your booking status efficiently!</p>
        </section>

        <!-- ==================== FILTER TABS ==================== -->
        <section class="client-form-card status-page-section">
            <div class="status-filter-bar">
                <div class="status-category-tabs" role="tablist" aria-label="Booking status filter">
                    <button type="button" class="status-tab status-tab-active" data-category="all" role="tab" aria-selected="true">All Bookings</button>
                    <button type="button" class="status-tab" data-category="pending" role="tab" aria-selected="false">Pending Payment</button>
                    <button type="button" class="status-tab" data-category="confirmed" role="tab" aria-selected="false">Confirmed</button>
                    <button type="button" class="status-tab" data-category="completed" role="tab" aria-selected="false">Completed</button>
                    <button type="button" class="status-tab" data-category="cancelled" role="tab" aria-selected="false">Cancelled</button>
                </div>
            </div>

            <!-- ==================== SEARCH BAR ==================== -->
            <div class="status-search-filter-bar">
                <div class="status-search-box">
                    <label for="bookingSearchInput" class="visually-hidden">Search by booking ID</label>
                    <input type="text" id="bookingSearchInput" class="status-search-input" placeholder="Search by booking ID">
                </div>
            </div>

            <!-- ==================== BOOKINGS TABLE ==================== -->
            <div class="status-table-wrap">
                <table class="status-table">
                    <thead>
                        <tr>
                            <th class="booking-col-id">Booking ID</th>
                            <th class="booking-col-package">Selected Package</th>
                            <th class="booking-col-dates">Travel Dates</th>
                            <th class="booking-col-travelers">No. of Traveler</th>
                            <th class="booking-col-status">Status</th>
                            <th class="booking-col-balance">Balance</th>
                            <th class="booking-col-deadline">Payment Deadline</th>
                            <th class="booking-col-action">Action</th>
                        </tr>
                    </thead>
                    <tbody id="bookingTableBody">
                        <!-- Rows injected dynamically by JS -->
                    </tbody>
                </table>
            </div>

            <!-- ==================== PAGINATION ==================== -->
            <div class="status-pagination">
                <span class="status-pagination-summary" id="bookingPaginationSummary">Showing 0 of 0 bookings</span>
                <div class="status-pagination-controls">
                    <button type="button" class="status-pagination-btn status-pagination-prev" id="bookingPaginationPrev">Previous</button>
                    <span class="status-pagination-page status-pagination-page-active" id="bookingPaginationPage">1</span>
                    <button type="button" class="status-pagination-btn status-pagination-next" id="bookingPaginationNext">Next</button>
                </div>
            </div>

            <!-- ==================== EMPTY STATE ==================== -->
            <div id="bookingEmptyState" class="status-empty-state pkg-hidden">
                <p class="status-empty-text">No bookings found. Submit a package inquiry to see your bookings here.</p>
            </div>
        </section>
    </main>

    <script src="../js/script.js"></script>

    <!-- ==================== TEMPORARY DUMMY UI TEST BLOCK (burahin bago ang final deployment) ===================== -->
    <script>
    (function () {
      // Temporary dummy bookings mapped to the table columns:
      // Booking ID | Selected Package | Travel Dates | No. of Traveler | Status | Balance | Payment Deadline | Action
      const dummyBookings = [
        {
          id: "BK-101",
          packageName: "Mondstadt",
          travelDate: "Dec 25, 2026",
          guests: 2,
          total: "₱12,500.00",
          balance: "₱8,500.00",
          paymentDeadline: "Dec 20, 2026",
          status: "pending"
        },
        {
          id: "BK-102",
          packageName: "Liyue",
          travelDate: "Jan 15, 2027",
          guests: 3,
          total: "₱18,000.00",
          balance: "₱0.00",
          paymentDeadline: "Dec 15, 2026",
          status: "confirmed"
        },
        {
          id: "BK-103",
          packageName: "Inazuma",
          travelDate: "Nov 10, 2026",
          guests: 1,
          total: "₱9,800.00",
          balance: "₱0.00",
          paymentDeadline: "-----",
          status: "completed"
        },
        {
          id: "BK-104",
          packageName: "Fontaine",
          travelDate: "Dec 30, 2026",
          guests: 2,
          total: "₱21,400.00",
          balance: "₱0.00",
          paymentDeadline: "-----",
          status: "cancelled"
        }
      ];

      const statusLabels = {
        pending: "Pending Payment",
        confirmed: "Confirmed",
        completed: "Completed",
        cancelled: "Cancelled"
      };

      const statusBadgeClass = {
        pending: "booking-badge-pending-payment",
        confirmed: "booking-badge-confirmed",
        completed: "booking-badge-completed",
        cancelled: "booking-badge-cancelled"
      };

      function normalizeFilter(text) {
        const t = (text || "").trim().toLowerCase();
        if (t.includes("pending")) return "pending";
        if (t.includes("confirm")) return "confirmed";
        if (t.includes("complet")) return "completed";
        if (t.includes("cancel")) return "cancelled";
        return "all";
      }

      function setActiveFilterButton(activeKey) {
        document.querySelectorAll(".status-tab[data-category]").forEach((btn) => {
          const isActive = btn.dataset.category === activeKey;
          btn.classList.toggle("status-tab-active", isActive);
          btn.setAttribute("aria-selected", isActive ? "true" : "false");
        });
      }

      function escapeHtml(text) {
        const div = document.createElement("div");
        div.textContent = text == null ? "" : String(text);
        return div.innerHTML;
      }

      function fallback() {
        for (var i = 0; i < arguments.length; i++) {
          var v = arguments[i];
          if (v != null && String(v).trim() !== "") {
            return String(v);
          }
        }
        return "-----";
      }

      function renderDummyTable(filterKey) {
        const tbody = document.getElementById("bookingTableBody");
        const summary = document.getElementById("bookingPaginationSummary");
        const emptyState = document.getElementById("bookingEmptyState");
        const pagination = document.querySelector(".status-pagination");

        if (!tbody) return;

        setActiveFilterButton(filterKey);

        const filtered =
          filterKey === "all"
            ? dummyBookings
            : dummyBookings.filter((item) => item.status === filterKey);

        const tableWrap = document.querySelector(".status-table-wrap");

        tbody.innerHTML = "";

        if (filtered.length === 0) {
          if (emptyState) emptyState.classList.remove("pkg-hidden");
          if (pagination) pagination.classList.add("pkg-hidden");
          if (tableWrap) tableWrap.classList.add("pkg-hidden");
          if (summary) summary.textContent = "Showing 0 of 0 bookings";
          return;
        }

        if (emptyState) emptyState.classList.add("pkg-hidden");
        if (pagination) pagination.classList.remove("pkg-hidden");
        if (tableWrap) tableWrap.classList.remove("pkg-hidden");

        filtered.forEach((b) => {
          const statusKey = String(b.status || "").trim().toLowerCase().replace(/cancelled/, "cancelled");
          const badgeCls = statusBadgeClass[statusKey] || "booking-badge-pending-payment";
          const badgeLabel = statusLabels[statusKey] || fallback(b.status, "Pending");

          const tr = document.createElement("tr");
          tr.innerHTML =
            '<td class="booking-col-id">' + escapeHtml(fallback(b.id, "—")) + '</td>' +
            '<td class="booking-col-package">' + escapeHtml(fallback(b.packageName, b.package, "—")) + '</td>' +
            '<td class="booking-col-dates">' + escapeHtml(fallback(b.travelDate, b.travelDates, "—")) + '</td>' +
            '<td class="booking-col-travelers">' + escapeHtml(fallback(b.guests, b.travelers, "—")) + '</td>' +
            '<td class="booking-col-status"><span class="booking-badge ' + escapeHtml(badgeCls) + '">' + escapeHtml(badgeLabel) + '</span></td>' +
            '<td class="booking-col-balance">' + escapeHtml(fallback(b.balance, b.total, "-----")) + '</td>' +
            '<td class="booking-col-deadline">' + escapeHtml(fallback(b.paymentDeadline, b.deadline, "-----")) + '</td>' +
            '<td class="booking-col-action"><button type="button" class="btn-status-view dummy-view-btn" data-id="' + escapeHtml(String(b.id)) + '">View</button></td>';
          tbody.appendChild(tr);
        });

        if (summary) {
          summary.textContent = "Showing 1–" + filtered.length + " of " + filtered.length + " bookings";
        }
      }

      function openDummyInvoice(b) {
        const modal = document.getElementById("bookingInvoiceModal");
        if (!modal) return;

        const titleEl = document.getElementById("biModalTitle");
        const pkgEl = document.getElementById("biPackage");
        const travelersEl = document.getElementById("biTravelers");
        const priceEl = document.getElementById("biTotalPrice");
        const depEl = document.getElementById("biDeparture");
        const retEl = document.getElementById("biReturn");
        const deadlineEl = document.getElementById("biDeadline");
        const balanceEl = document.getElementById("biBalance");
        if (titleEl) titleEl.textContent = "Booking Invoice: " + escapeHtml(String(b.id));
        if (pkgEl) pkgEl.textContent = fallback(b.packageName, "—");
        if (travelersEl) travelersEl.textContent = fallback(b.guests, b.travelers, "—");
        if (priceEl) priceEl.textContent = fallback(b.total, "—");
        if (depEl) depEl.textContent = fallback(b.travelDate, b.travelDates, "—");
        if (retEl) retEl.textContent = "—";

        // Strict status normalization (handles both "cancelled" and "cancelled")
        const status = String(b.status || "").trim().toLowerCase().replace(/cancelled/, "cancelled");

        const stateContainers = [
            ".invoice-summary-pending",
            ".invoice-summary-confirmed",
            ".invoice-state-completed",
            ".invoice-state-cancelled",
        ];
        stateContainers.forEach((sel) => {
            document.querySelectorAll(sel).forEach((el) => {
                el.classList.add("pkg-hidden");
                el.style.display = "none";
            });
        });
        ["btnProceedToPaymentPending", "btnProceedToPaymentConfirmed"].forEach((id) => {
            const el = document.getElementById(id);
            if (el) {
                el.classList.add("pkg-hidden");
                el.style.display = "none";
            }
        });

        // Helper: un-hide a single container (class + inline style)
        function showOnly(el) {
            if (!el) return;
            el.classList.remove("pkg-hidden");
            el.style.display = "";
        }

        // Wire "Proceed to Payment" buttons — always redirect to proceed-payment.php
        ["btnProceedToPaymentPending", "btnProceedToPaymentConfirmed"].forEach(function(btnId) {
            var origBtn = document.getElementById(btnId);
            if (!origBtn) return;
            var btn = origBtn.cloneNode(true);
            origBtn.parentNode.replaceChild(btn, origBtn);
            btn.addEventListener("click", function(e) {
                e.preventDefault();
                e.stopImmediatePropagation();
                var bookingId = btn.getAttribute("data-booking-id") || "";
                var balance = btn.getAttribute("data-balance") || "";

                // Always route to proceed-payment.php
                var targetPage = "proceed-payment.php";

                var href = targetPage + "?booking_id=" + encodeURIComponent(bookingId);
                if (balance !== "" && balance !== "-----") {
                    href += "&balance=" + encodeURIComponent(balance);
                }

                // Close modal overlay then redirect
                var modal = document.getElementById("bookingInvoiceModal");
                if (modal) {
                    modal.classList.add("pkg-hidden");
                    modal.style.display = "none";
                }
                document.body.style.overflow = "";
                window.location.href = href;
            });
        });

        if (status === "pending") {
          const sec = document.querySelector(".invoice-summary-pending");
          const btn = document.getElementById("btnProceedToPaymentPending");
          showOnly(sec);
          if (deadlineEl) deadlineEl.textContent = fallback(b.paymentDeadline, b.deadline, "-----");
          if (balanceEl) balanceEl.textContent = fallback(b.balance, b.total, "-----");
          showOnly(btn);
          if (btn) {
            btn.setAttribute("data-booking-id", String(b.id));
            btn.setAttribute("data-balance", fallback(b.balance, b.total, "-----"));
            btn.setAttribute("data-deadline", fallback(b.paymentDeadline, b.deadline, "-----"));
          }
        } else if (status === "confirmed") {
          const sec = document.querySelector(".invoice-summary-confirmed");
          const badge = document.getElementById("biStatusBadgeConfirmed");
          const btn = document.getElementById("btnProceedToPaymentConfirmed");
          showOnly(sec);
          if (badge) { badge.classList.remove("pkg-hidden"); badge.style.display = ""; badge.textContent = "Confirmed"; }
          showOnly(btn);
          const confirmedBalanceEl = document.getElementById("biConfirmedBalance");
          const confirmedMethodEl = document.getElementById("biConfirmedMethod");
          const confirmedDeadlineEl = document.getElementById("biConfirmedDeadline");
          if (confirmedBalanceEl) confirmedBalanceEl.textContent = fallback(b.balance, b.total, "-----");
          if (confirmedMethodEl) confirmedMethodEl.textContent = fallback(b.paymentMethod, b.paymentOption, b.method, b.paymentType, "—");
          if (confirmedDeadlineEl) confirmedDeadlineEl.textContent = fallback(b.paymentDeadline, b.deadline, "-----");
          if (btn) {
            btn.setAttribute("data-booking-id", String(b.id));
            btn.setAttribute("data-balance", fallback(b.balance, b.total, "-----"));
            btn.setAttribute("data-deadline", fallback(b.paymentDeadline, b.deadline, "-----"));
          }
        } else if (status === "completed") {
          const sec = document.querySelector(".invoice-state-completed");
          const badge = document.getElementById("biStatusBadgeCompleted");
          const msg = document.getElementById("biCompletedMessage");
          showOnly(sec);
          if (badge) { badge.classList.remove("pkg-hidden"); badge.style.display = ""; badge.textContent = "Completed"; }
          if (msg) { msg.classList.remove("pkg-hidden"); msg.style.display = ""; msg.innerHTML = "Hope you have amazing journey with Teyvat Travel Services!<br>See you on Your Next Journey."; }
        } else if (status === "cancelled") {
          const sec = document.querySelector(".invoice-state-cancelled");
          const badge = document.getElementById("biStatusBadgeCanceled");
          const msg = document.getElementById("biCanceledMessage");
          showOnly(sec);
          if (badge) { badge.classList.remove("pkg-hidden"); badge.style.display = ""; badge.textContent = "Cancelled"; }
          if (msg) { msg.classList.remove("pkg-hidden"); msg.style.display = ""; msg.innerHTML = "This journey have been cancelled!<br>Our customer service would process your refund"; }
        }

        modal.classList.remove("pkg-hidden");
        document.body.style.overflow = "hidden";
      }

      // View button delegation (opens the Booking Invoice modal for the dummy row)
      const tbody = document.getElementById("bookingTableBody");
      if (tbody) {
        tbody.addEventListener("click", function (e) {
          const btn = e.target.closest(".dummy-view-btn");
          if (!btn) return;
          const id = btn.getAttribute("data-id");
          const b = dummyBookings.find((item) => item.id === id);
          if (b) openDummyInvoice(b);
        });
      }

      // Wire filter buttons + initial render on DOMContentLoaded so this runs
      // AFTER script.js's booking render (which otherwise wipes the table to empty).
      window.addEventListener("DOMContentLoaded", function () {
        const candidateButtons = Array.from(document.querySelectorAll("button, a")).filter((el) => {
          const txt = (el.textContent || "").trim().toLowerCase();
          return (
            txt === "all bookings" ||
            txt === "pending payment" ||
            txt === "confirmed" ||
            txt === "completed" ||
            txt === "cancelled" ||
            txt === "cancelled"
          );
        });

        candidateButtons.forEach((btn) => {
          btn.addEventListener("click", function (e) {
            if (btn.tagName === "A") e.preventDefault();
            const key = normalizeFilter(btn.textContent);
            renderDummyTable(key);
          });
        });

        // pnapakita agad ang All Bookings pagbukas ng page
        renderDummyTable("all");
      });
    })();
    </script>

    <!-- ==================== BOOKING INVOICE MODAL ==================== -->
    <div id="bookingInvoiceModal" class="booking-invoice-modal pkg-hidden">
        <div class="booking-invoice-modal-overlay"></div>
        <div class="booking-invoice-modal-card">
            <div class="booking-invoice-modal-header">
                <h3 class="booking-invoice-modal-title" id="biModalTitle">Booking Invoice: —</h3>
                <button type="button" class="booking-invoice-modal-close" id="btnCloseBookingInvoiceModal" aria-label="Close">×</button>
            </div>
            <div class="booking-invoice-modal-body">
                <!-- Section 1: Travel Details -->
                <div class="invoice-section">
                    <div class="invoice-container">
                        <h4 class="invoice-section-title">Travel Details</h4>
                        <div class="invoice-field invoice-field-full">
                            <label class="invoice-field-label">Travel Package</label>
                            <span class="invoice-field-value invoice-field-box" id="biPackage">—</span>
                        </div>
                        <div class="invoice-grid">
                            <div class="invoice-field">
                                <label class="invoice-field-label">Number of Travelers</label>
                                <span class="invoice-field-value invoice-field-box" id="biTravelers">—</span>
                            </div>
                            <div class="invoice-field">
                                <label class="invoice-field-label">Total Price</label>
                                <span class="invoice-field-value invoice-field-box" id="biTotalPrice">—</span>
                            </div>
                        </div>
                        <div class="invoice-grid">
                            <div class="invoice-field">
                                <label class="invoice-field-label">Departure Date</label>
                                <span class="invoice-field-value invoice-field-box" id="biDeparture">—</span>
                            </div>
                            <div class="invoice-field">
                                <label class="invoice-field-label">Return Date</label>
                                <span class="invoice-field-value invoice-field-box" id="biReturn">—</span>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Section 2: Payment Summary (state-aware) -->
                <div class="invoice-section">
                    <!-- Pending Payment layout -->
                    <div class="invoice-summary invoice-summary-pending pkg-hidden">
                        <!-- Row 4: Payment Options (left) | Balance (right) -->
                        <div class="invoice-payment-grid">
                            <div class="invoice-payment-left">
                                <label class="invoice-field-label">Payment Options</label>
                                <div class="invoice-options">
                                    <ul class="invoice-options-list">
                                        <li>Full Payment</li>
                                        <li>Half Payment</li>
                                        <li>Down Payment</li>
                                        <li>Installment Payment</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="invoice-payment-right">
                                <label class="invoice-field-label">Balance</label>
                                <span class="invoice-field-value invoice-field-box" id="biBalance">—</span>
                            </div>
                        </div>
                        <!-- Row 5: Payment Deadline (left) | Proceed to Payment (right) -->
                        <div class="invoice-payment-action-row">
                            <div class="invoice-deadline-left">
                                <label class="invoice-field-label">Payment Deadline</label>
                                <span class="invoice-field-value invoice-field-box" id="biDeadline">—</span>
                            </div>
                            <div class="invoice-deadline-right">
                                <button type="button" class="btn-invoice-pay btn-invoice-pay-gold" id="btnProceedToPaymentPending">Proceed to Payment</button>
                            </div>
                        </div>
                        <!-- Customer Support Footer (Pending Payment only) -->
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
                    <!-- Confirmed layout (STRICT: shown ONLY when status === "confirmed") -->
                    <div class="invoice-summary invoice-summary-confirmed pkg-hidden">
                        <!-- 3-column summary row -->
                        <div class="invoice-confirmed-row">
                            <div class="invoice-confirmed-item">
                                <span class="invoice-confirmed-label uppercase">REMAINING BALANCE:</span>
                                <span class="invoice-field-value invoice-field-box invoice-confirmed-box" id="biConfirmedBalance">—</span>
                            </div>
                            <div class="invoice-confirmed-item">
                                <span class="invoice-confirmed-label uppercase">PAYMENT METHOD:</span>
                                <span class="invoice-field-value invoice-field-box invoice-confirmed-box" id="biConfirmedMethod">—</span>
                            </div>
                            <div class="invoice-confirmed-item">
                                <span class="invoice-confirmed-label uppercase">PAYMENT DEADLINE:</span>
                                <span class="invoice-field-value invoice-field-box invoice-confirmed-box" id="biConfirmedDeadline">—</span>
                            </div>
                        </div>
                        <!-- Centered vertical stack: Confirmed badge + Proceed to Payment button -->
                        <div class="invoice-confirmed-actions">
                            <span class="invoice-confirmed-badge" id="biStatusBadgeConfirmed">Confirmed</span>
                            <button type="button" class="btn-invoice-pay btn-invoice-pay-gold" id="btnProceedToPaymentConfirmed">Proceed to Payment</button>
                        </div>
                        <!-- Customer Support Footer (Confirmed only) -->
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
                    <!-- Completed layout (STRICT: shown ONLY when status === "completed") -->
                    <div class="invoice-state invoice-state-completed pkg-hidden">
                        <div class="invoice-state-row">
                            <span class="invoice-status-badge invoice-status-badge-completed pkg-hidden" id="biStatusBadgeCompleted">Completed</span>
                        </div>
                        <p class="invoice-state-message" id="biCompletedMessage">Hope you have amazing journey with Teyvat Travel Services!<br>See you on Your Next Journey.</p>
                    </div>
                    <!-- Canceled layout (STRICT: shown ONLY when status === "cancelled") -->
                    <div class="invoice-state invoice-state-cancelled pkg-hidden">
                        <div class="invoice-state-row">
                            <span class="invoice-status-badge invoice-status-badge-cancelled pkg-hidden" id="biStatusBadgeCanceled">Cancelled</span>
                        </div>
                        <p class="invoice-state-message" id="biCanceledMessage">This journey have been cancelled!<br>Our customer service would process your refund</p>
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
