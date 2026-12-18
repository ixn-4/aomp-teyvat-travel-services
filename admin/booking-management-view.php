<?php
session_start();
$admin_name = $_SESSION['user_name'] ?? 'Travel team';
$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 1;
if ($booking_id < 1) {
    $booking_id = 1;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - Booking Details</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/admin.css">
    <style>
        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
            color: #173B61;
        }
        .admin-navbar {
            background-color: #FFFFFF;
            padding: 12px 36px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid #ECECE0;
        }
        .admin-logo img {
            height: 46px;
            width: auto;
            display: block;
        }
        .admin-nav-right {
            display: flex;
            align-items: center;
            gap: 28px;
        }
        .view-site-link {
            color: #173B61;
            font-size: 0.84rem;
            font-weight: 600;
            text-decoration: none;
        }
        .admin-user-box {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            line-height: 1.25;
        }
        .admin-role-name {
            color: #173B61;
            font-size: 0.84rem;
            font-weight: 600;
        }
        .admin-signout {
            color: #4A77A8;
            font-size: 0.74rem;
            text-decoration: none;
        }
        .booking-view-canvas {
            min-height: calc(100vh - 71px);
            padding: 28px 16px 44px;
            background:
                linear-gradient(rgba(255, 255, 255, 0.35), rgba(255, 255, 255, 0.35)),
                url('../assets/images/teyvat-bg.jpg') center/cover no-repeat fixed;
        }
        .detail-modal-wrap {
            max-width: 780px;
            margin: 0 auto;
            background: #FFFFFF;
            border-radius: 12px;
            box-shadow: 0 10px 28px rgba(23, 59, 97, 0.08);
            padding: 28px 34px 28px;
            border: 1px solid #E6ECF2;
        }
        .detail-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        .detail-modal-title {
            margin: 0;
            font-family: 'Gentium Book Plus', Georgia, serif;
            font-size: 1.5rem;
            font-weight: 700;
            color: #173B61;
        }
        .detail-close-btn {
            background: transparent;
            border: none;
            font-size: 1.25rem;
            line-height: 1;
            color: #173B61;
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 6px;
            text-decoration: none;
            font-weight: 600;
        }
        .detail-close-btn:hover {
            background-color: #F3F6FA;
        }
        .detail-grid-2 {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px 26px;
            margin-bottom: 18px;
        }
        .detail-field label {
            display: block;
            font-family: 'Inter', sans-serif;
            font-size: 0.78rem;
            font-weight: 600;
            color: #173B61;
            margin-bottom: 6px;
        }
        .detail-field input {
            width: 100%;
            box-sizing: border-box;
            padding: 10px 14px;
            border: 1px solid #C9D8E6;
            border-radius: 7px;
            background-color: #FFFFFF;
            color: #475569;
            font-family: 'Inter', sans-serif;
            font-size: 0.82rem;
        }
        .detail-section-box {
            border: 1px solid #C9D8E6;
            border-radius: 10px;
            padding: 18px 22px 20px;
            margin-bottom: 18px;
            background: #FFFFFF;
        }
        .detail-section-title {
            margin: 0 0 14px;
            font-family: 'Gentium Book Plus', Georgia, serif;
            font-size: 1.15rem;
            font-weight: 700;
            color: #173B61;
        }
        .detail-section-box .detail-field {
            margin-bottom: 14px;
        }
        .detail-section-box .detail-field:last-child {
            margin-bottom: 0;
        }
        .payments-table-wrap {
            overflow: hidden;
            border: 1px solid #DCE6F0;
            border-radius: 10px;
            background-color: #FFFFFF;
            margin-top: 8px;
        }
        .payments-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-family: 'Inter', sans-serif;
            font-size: 0.8rem;
        }
        .payments-table thead th {
            background-color: #EBF2F7;
            color: #1E4E79;
            font-weight: 700;
            text-align: left;
            padding: 11px 16px;
            border-bottom: 1px solid #DCE6F0;
        }
        .payments-table thead th:first-child {
            border-top-left-radius: 10px;
        }
        .payments-table thead th:last-child {
            border-top-right-radius: 10px;
        }
        .payments-table thead th.center-col,
        .payments-table tbody td.center-col {
            text-align: center;
        }
        .payments-table tbody tr {
            background-color: #FFFFFF;
        }
        .payments-table tbody tr:nth-child(even) {
            background-color: #F7F9FC;
        }
        .payments-table tbody tr:last-child td {
            border-bottom: none;
        }
        .payments-table tbody td {
            padding: 12px 16px;
            border-bottom: 1px solid #EDF2F7;
            color: #334155;
            vertical-align: middle;
        }
        .payments-filler td {
            height: 40px;
            background-color: #FFFFFF !important;
        }
        .payment-badge-confirming {
            display: inline-block;
            background-color: #FCE39A;
            color: #334155;
            font-weight: 600;
            font-size: 0.72rem;
            padding: 4px 18px;
            border-radius: 5px;
            min-width: 74px;
        }
        .payment-badge-received,
        .payment-badge-completed {
            display: inline-block;
            background-color: #1E6B43;
            color: #FFFFFF;
            font-weight: 600;
            font-size: 0.72rem;
            padding: 4px 18px;
            border-radius: 5px;
            min-width: 74px;
        }
        .payment-badge-cancelled {
            display: inline-block;
            background-color: #FF4D4F;
            color: #FFFFFF;
            font-weight: 600;
            font-size: 0.72rem;
            padding: 4px 18px;
            border-radius: 5px;
            min-width: 74px;
        }
        .btn-pay-view {
            display: inline-block;
            padding: 4px 20px;
            border: 1px solid #C9D8E6;
            border-radius: 5px;
            background: #FFFFFF;
            color: #1E4E79;
            font-family: 'Inter', sans-serif;
            font-size: 0.76rem;
            font-weight: 500;
            text-decoration: none;
            cursor: pointer;
        }
        .btn-pay-view:hover {
            background: #F8FAFC;
        }

        .detail-footer-actions {
            display: flex;
            flex-direction: row;
            justify-content: space-between;
            align-items: center;
            margin-top: 16px;
            width: 100%;
        }
        #footerLeftStatus {
            display: inline-flex;
            align-items: center;
        }
        #footerRightActions {
            display: inline-flex;
            align-items: center;
            margin-left: auto;
        }
        .status-pill-completed {
            display: inline-block;
            background-color: #1E6B43;
            color: #FFFFFF;
            font-family: 'Inter', sans-serif;
            font-size: 0.76rem;
            font-weight: 600;
            padding: 7px 26px;
            border-radius: 6px;
            line-height: 1.2;
        }
        .cancelled-pill {
            display: inline-block;
            background-color: #FF4D4F;
            color: #FFFFFF;
            font-family: 'Inter', sans-serif;
            font-size: 0.76rem;
            font-weight: 600;
            padding: 7px 26px;
            border-radius: 6px;
            line-height: 1.2;
        }
        .btn-cancel-booking {
            display: inline-block;
            background-color: #FCE39A;
            border: 1px solid #F3D172;
            color: #1E293B;
            font-family: 'Inter', sans-serif;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 8px 34px;
            border-radius: 6px;
            cursor: pointer;
        }
        .btn-cancel-booking:hover {
            background-color: #F8D87E;
        }
        .btn-delete-record {
            display: inline-block;
            background-color: #FCE39A;
            border: 1px solid #F3D172;
            color: #1E293B;
            font-family: 'Inter', sans-serif;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 8px 30px;
            border-radius: 6px;
            cursor: pointer;
        }
        .btn-delete-record:hover {
            background-color: #F8D87E;
        }

        .payment-popup-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(23, 59, 97, 0.35);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            z-index: 999;
        }
        .payment-popup-backdrop.is-open {
            display: flex;
        }
        .payment-popup-card {
            width: 100%;
            max-width: 780px;
            max-height: 90vh;
            overflow-y: auto;
            background: #FFFFFF;
            border-radius: 12px;
            border: 1px solid #C9D8E6;
            box-shadow: 0 14px 36px rgba(23, 59, 97, 0.16);
            padding: 26px 32px 26px;
            box-sizing: border-box;
        }
        .payment-popup-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
        }
        .payment-popup-code {
            margin: 0;
            font-family: 'Gentium Book Plus', Georgia, serif;
            font-size: 1.45rem;
            font-weight: 700;
            color: #173B61;
        }
        .payment-popup-box {
            border: 1px solid #C9D8E6;
            border-radius: 10px;
            padding: 18px 22px 20px;
            background: #FFFFFF;
        }
        .payment-popup-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px 24px;
        }
        .proof-box {
            border: 1px solid #C9D8E6;
            border-radius: 8px;
            min-height: 165px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
            background: #FFFFFF;
            box-sizing: border-box;
        }
        .proof-box img {
            max-height: 110px;
            max-width: 100%;
            object-fit: contain;
        }
        .payment-popup-footer {
            display: flex;
            justify-content: flex-end;
            margin-top: 18px;
        }
        .btn-mark-received {
            display: inline-block;
            background-color: #FCE39A;
            border: 1px solid #F3D172;
            color: #1E293B;
            font-family: 'Inter', sans-serif;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 8px 26px;
            border-radius: 6px;
            cursor: pointer;
        }
        .btn-mark-received:hover {
            background-color: #F8D87E;
        }
        .btn-received-solid {
            display: inline-block;
            background-color: #1E5C8A;
            border: 1px solid #1E5C8A;
            color: #FFFFFF;
            font-family: 'Inter', sans-serif;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 8px 34px;
            border-radius: 6px;
            cursor: default;
        }

        @media (max-width: 720px) {
            .admin-navbar {
                padding: 12px 16px;
            }
            .detail-modal-wrap,
            .payment-popup-card {
                padding: 20px 16px;
            }
            .detail-grid-2,
            .payment-popup-grid {
                grid-template-columns: 1fr;
            }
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
    <main class="booking-view-canvas">
        <div class="detail-modal-wrap">
            <div class="detail-modal-header">
                <h1 class="detail-modal-title" id="bookingHeading">Booking ID: BKN001</h1>
                <a href="booking-management.php" class="detail-close-btn" aria-label="Back to Manage Bookings">&times;</a>
            </div>

            <!-- Traveler Info -->
            <div class="detail-grid-2">
                <div class="detail-field">
                    <label for="fullName">Full Name</label>
                    <input type="text" id="fullName" value="Rimuru Tempest" readonly>
                </div>
                <div class="detail-field">
                    <label for="emailAddress">Email Address</label>
                    <input type="text" id="emailAddress" value="rimurutempest@gmail.com" readonly>
                </div>
                <div class="detail-field">
                    <label for="phoneNumber">Phone Number</label>
                    <input type="text" id="phoneNumber" value="+63 912 3456 789" readonly>
                </div>
                <div class="detail-field">
                    <label for="age">Age</label>
                    <input type="text" id="age" value="Your age" readonly>
                </div>
            </div>

            <!-- Travel Details -->
            <section class="detail-section-box" aria-label="Travel Details">
                <h2 class="detail-section-title">Travel Details</h2>

                <div class="detail-field">
                    <label for="travelPackage">Travel Package</label>
                    <input type="text" id="travelPackage" value="Mondstadt" readonly>
                </div>

                <div class="detail-grid-2">
                    <div class="detail-field">
                        <label for="travelers">Number of Travelers</label>
                        <input type="text" id="travelers" value="2" readonly>
                    </div>
                    <div class="detail-field">
                        <label for="totalPrice">Total Price</label>
                        <input type="text" id="totalPrice" value="Php 200,000" readonly>
                    </div>
                    <div class="detail-field">
                        <label for="departureDate">Departure Date</label>
                        <input type="text" id="departureDate" value="December 04 , 2026" readonly>
                    </div>
                    <div class="detail-field">
                        <label for="returnDate">Return Date</label>
                        <input type="text" id="returnDate" value="December 06 , 2026" readonly>
                    </div>
                </div>
            </section>

            <!-- Payments -->
            <section class="detail-section-box" aria-label="Payments">
                <h2 class="detail-section-title">Payments</h2>

                <div class="payments-table-wrap">
                    <table class="payments-table">
                        <thead>
                            <tr>
                                <th>Payment ID</th>
                                <th>Payment</th>
                                <th>Balance</th>
                                <th class="center-col">Status</th>
                                <th class="center-col">Action</th>
                            </tr>
                        </thead>
                        <tbody id="paymentsBody"></tbody>
                    </table>
                </div>
            </section>

            <!-- Footer Action -->
            <div class="detail-footer-actions">
                <div id="footerLeftStatus"></div>
                <div id="footerRightActions"></div>
            </div>
        </div>
    </main>

    <!-- PAYMENT POPUP MODAL (closes back to this booking view when X is clicked) -->
    <div id="paymentPopupModal" class="payment-popup-backdrop" role="dialog" aria-modal="true" aria-labelledby="paymentPopupTitle">
        <div class="payment-popup-card" onclick="event.stopPropagation()">
            <div class="payment-popup-top">
                <h2 class="payment-popup-code" id="paymentPopupTitle">PAY001</h2>
                <button type="button" class="detail-close-btn" onclick="closePaymentPopup()" aria-label="Close Payment Popup">&times;</button>
            </div>

            <div class="payment-popup-box">
                <h3 class="detail-section-title">Payment Details</h3>
                <div class="payment-popup-grid">
                    <div>
                        <div class="detail-field">
                            <label for="popupBookingId">Booking ID</label>
                            <input type="text" id="popupBookingId" value="Autofill" readonly>
                        </div>
                        <div class="detail-field">
                            <label for="popupPaymentOption">Payment Option</label>
                            <input type="text" id="popupPaymentOption" value="Autofill" readonly>
                        </div>
                        <div class="detail-field">
                            <label for="popupPaymentAmount">Payment</label>
                            <input type="text" id="popupPaymentAmount" value="Autofill" readonly>
                        </div>
                        <div class="detail-field">
                            <label for="popupRemainingBalance">Remaining Balance</label>
                            <input type="text" id="popupRemainingBalance" value="Autofill" readonly>
                        </div>
                        <div class="detail-field">
                            <label for="popupPaymentDeadline">Payment Deadline</label>
                            <input type="text" id="popupPaymentDeadline" value="Autofill" readonly>
                        </div>
                    </div>

                    <div>
                        <div class="detail-field">
                            <label for="popupRefNo">Payment Reference No:</label>
                            <input type="text" id="popupRefNo" value="00001-0002-0003-0004" readonly>
                        </div>
                        <div class="detail-field">
                            <label>Proof of Payment</label>
                            <div class="proof-box">
                                <img src="../assets/images/travel-logo-blue.png" alt="Proof of Payment">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="payment-popup-footer" id="paymentPopupFooter"></div>
            </div>
        </div>
    </div>

    <script>
    const bookingId = <?= json_encode($booking_id) ?>;
    let activePaymentIndex = 0;

    const defaultsById = {
        1: {
            id: 1,
            bookingCode: 'BKN001',
            fullName: 'Rimuru Tempest',
            email: 'rimurutempest@gmail.com',
            phone: '+63 912 3456 789',
            age: 'Your age',
            packageName: 'Mondstadt',
            travelers: 2,
            totalPrice: 'Php 200,000',
            departureDisplay: 'December 04 , 2026',
            returnDisplay: 'December 06 , 2026',
            balance: 'Php 20,000',
            paymentDeadline: '05/2026/2027 00:00:00',
            status: 'pending payment',
            payments: [
                {
                    paymentId: 'PAY001',
                    payment: 'Php 20,000',
                    balance: 'Php 20,000',
                    status: 'Confirming',
                    paymentOption: 'GCash',
                    referenceNo: '00001-0002-0003-0004',
                    paymentDeadline: '05/2026/2027 00:00:00'
                }
            ]
        },
        2: {
            id: 2,
            bookingCode: 'BKN002',
            fullName: 'Rimuru Tempest',
            email: 'rimurutempest@gmail.com',
            phone: '+63 912 3456 789',
            age: 'Your age',
            packageName: 'Mondstadt',
            travelers: 2,
            totalPrice: 'Php 200,000',
            departureDisplay: 'December 04 , 2026',
            returnDisplay: 'December 06 , 2026',
            balance: 'Php 20,000',
            paymentDeadline: '05/2026/2027 00:00:00',
            status: 'completed',
            payments: [
                {
                    paymentId: 'PAY002',
                    payment: 'Php 20,000',
                    balance: 'Php 20,000',
                    status: 'Received',
                    paymentOption: 'GCash',
                    referenceNo: '00001-0002-0003-0004',
                    paymentDeadline: '05/2026/2027 00:00:00'
                },
                {
                    paymentId: 'PAY001',
                    payment: 'Php 20,000',
                    balance: 'Php 20,000',
                    status: 'Confirming',
                    paymentOption: 'GCash',
                    referenceNo: '00001-0002-0003-0004',
                    paymentDeadline: '05/2026/2027 00:00:00'
                }
            ]
        }
    };

    function escapeHTML(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatTitleCase(text) {
        const clean = String(text || 'Confirming').trim();
        if (!clean) return 'Confirming';
        return clean.charAt(0).toUpperCase() + clean.slice(1);
    }

    function normalizeStatus(raw) {
        const val = String(raw || '').trim().toLowerCase();
        if (val === 'completed' || val === 'complete') return 'completed';
        if (val === 'cancelled' || val === 'canceled' || val === 'declined') return 'cancelled';
        return 'pending payment';
    }

    function getPaymentBadgeClass(statusText) {
        const key = String(statusText || '').toLowerCase();
        if (key === 'completed' || key === 'received') return 'payment-badge-received';
        if (key === 'cancelled') return 'payment-badge-cancelled';
        return 'payment-badge-confirming';
    }

    function readBookingsList(storageKey) {
        try {
            const parsed = JSON.parse(localStorage.getItem(storageKey));
            return Array.isArray(parsed) ? parsed : [];
        } catch (err) {
            return [];
        }
    }

    function getCurrentBookingRecord() {
        const fallback = defaultsById[bookingId] || defaultsById[1];
        const savedPrimary = readBookingsList('bookings');
        const savedManaged = readBookingsList('managedBookings');
        const combined = [...savedManaged, ...savedPrimary];

        const match = combined.find(item =>
            Number(item.id) === Number(bookingId) ||
            String(item.bookingCode || '').toUpperCase() === String(fallback.bookingCode).toUpperCase()
        );

        const resolvedStatus = match && match.status
            ? normalizeStatus(match.status)
            : normalizeStatus(fallback.status);

        const useDefaultStatuses = Number(bookingId) === 2 && (!match || match.status === 'completed');

        return {
            ...fallback,
            ...(match || {}),
            status: resolvedStatus,
            payments: fallback.payments.map(fp => {
                if (useDefaultStatuses) {
                    return { ...fp };
                }
                const sp = (Array.isArray(match?.payments) ? match.payments : []).find(
                    p => String(p?.paymentId || '').toUpperCase() === String(fp.paymentId).toUpperCase()
                );
                return {
                    ...fp,
                    status: sp?.status ? formatTitleCase(sp.status) : fp.status
                };
            })
        };
    }

    function saveBookingRecord(updatedRecord) {
        ['bookings', 'managedBookings'].forEach((key) => {
            const existing = readBookingsList(key);
            const idx = existing.findIndex(item =>
                Number(item.id) === Number(updatedRecord.id) ||
                String(item.bookingCode || '').toUpperCase() === String(updatedRecord.bookingCode).toUpperCase()
            );
            if (idx >= 0) {
                existing[idx] = { ...existing[idx], ...updatedRecord };
            } else {
                existing.push(updatedRecord);
            }
            localStorage.setItem(key, JSON.stringify(existing));
        });
    }

    function cancelBookingRecord() {
        const rec = getCurrentBookingRecord();
        const updatedPayments = (Array.isArray(rec.payments) ? rec.payments : []).map(p => ({
            ...p,
            status: 'Cancelled'
        }));

        saveBookingRecord({
            ...rec,
            id: rec.id ?? bookingId,
            bookingCode: rec.bookingCode || ('BKN' + String(bookingId).padStart(3, '0')),
            status: 'cancelled',
            balance: '------',
            paymentDeadline: '------',
            payments: updatedPayments
        });

        populateBookingView();
    }

    function openPaymentPopup(index) {
        activePaymentIndex = Number(index) || 0;
        const rec = getCurrentBookingRecord();
        const payments = rec.payments || defaultsById[1].payments;
        const payment = payments[activePaymentIndex] || payments[0];
        const code = rec.bookingCode || ('BKN' + String(rec.id || 1).padStart(3, '0'));
        const isReceived = String(payment.status || '').toLowerCase() === 'received';

        document.getElementById('paymentPopupTitle').textContent = payment.paymentId || 'PAY001';
        document.getElementById('popupBookingId').value = code;
        document.getElementById('popupPaymentOption').value = payment.paymentOption || 'GCash';
        document.getElementById('popupPaymentAmount').value = payment.payment || 'Php 20,000';
        document.getElementById('popupRemainingBalance').value = payment.balance || rec.balance || 'Php 20,000';
        document.getElementById('popupPaymentDeadline').value = payment.paymentDeadline || rec.paymentDeadline || '05/2026/2027 00:00:00';
        document.getElementById('popupRefNo').value = payment.referenceNo || '00001-0002-0003-0004';

        const footerEl = document.getElementById('paymentPopupFooter');
        if (isReceived) {
            footerEl.innerHTML = `<button type="button" class="btn-received-solid" disabled>Received</button>`;
        } else {
            footerEl.innerHTML = `<button type="button" class="btn-mark-received" onclick="markSinglePaymentReceived()">Mark as Received</button>`;
        }

        document.getElementById('paymentPopupModal').classList.add('is-open');
    }

    function closePaymentPopup() {
        document.getElementById('paymentPopupModal').classList.remove('is-open');
    }

    function markSinglePaymentReceived() {
        const rec = getCurrentBookingRecord();
        const payments = [...(rec.payments || defaultsById[1].payments)];

        if (payments[activePaymentIndex]) {
            payments[activePaymentIndex] = {
                ...payments[activePaymentIndex],
                status: 'Received'
            };
        }

        const allReceived = payments.every(p => String(p.status || '').toLowerCase() === 'received');
        saveBookingRecord({
            ...rec,
            id: rec.id ?? bookingId,
            bookingCode: rec.bookingCode || ('BKN' + String(bookingId).padStart(3, '0')),
            status: allReceived ? 'completed' : normalizeStatus(rec.status),
            balance: allReceived ? '------' : rec.balance,
            paymentDeadline: allReceived ? '------' : rec.paymentDeadline,
            payments
        });

        populateBookingView();
        openPaymentPopup(activePaymentIndex);
    }

    function renderPaymentsTable(rec) {
        const tbody = document.getElementById('paymentsBody');
        const list = rec.payments || defaultsById[1].payments;

        let rowsHtml = '';
        list.forEach((p, idx) => {
            const badgeText = formatTitleCase(p.status || 'Confirming');
            const badgeClass = getPaymentBadgeClass(badgeText);
            rowsHtml += `
                <tr>
                    <td>${escapeHTML(p.paymentId)}</td>
                    <td>${escapeHTML(p.payment)}</td>
                    <td>${escapeHTML(p.balance)}</td>
                    <td class="center-col"><span class="${badgeClass}">${escapeHTML(badgeText)}</span></td>
                    <td class="center-col"><button type="button" class="btn-pay-view" onclick="openPaymentPopup(${idx})">View</button></td>
                </tr>
            `;
        });

        rowsHtml += `<tr class="payments-filler"><td colspan="5"></td></tr>`;
        tbody.innerHTML = rowsHtml;
    }

    function renderFooterControls(statusKey) {
        const leftEl = document.getElementById('footerLeftStatus');
        const rightEl = document.getElementById('footerRightActions');

        if (statusKey === 'cancelled') {
            leftEl.innerHTML = `<span class="cancelled-pill">Cancelled</span>`;
            rightEl.innerHTML = `<button type="button" class="btn-delete-record" onclick="deleteBookingRecord()">Delete Booking Record</button>`;
            return;
        }

        if (statusKey === 'completed') {
            leftEl.innerHTML = `<span class="status-pill-completed">Completed</span>`;
            rightEl.innerHTML = `<button type="button" class="btn-delete-record" onclick="deleteBookingRecord()">Delete Booking Record</button>`;
            return;
        }

        leftEl.innerHTML = ``;
        rightEl.innerHTML = `<button type="button" class="btn-cancel-booking" onclick="cancelBookingRecord()">Cancel Booking</button>`;
    }

    function populateBookingView() {
        const rec = getCurrentBookingRecord();
        const code = rec.bookingCode || ('BKN' + String(rec.id || 1).padStart(3, '0'));

        document.getElementById('bookingHeading').textContent = `Booking ID: ${code}`;
        document.getElementById('fullName').value = rec.fullName || 'Rimuru Tempest';
        document.getElementById('emailAddress').value = rec.email || 'rimurutempest@gmail.com';
        document.getElementById('phoneNumber').value = rec.phone || '+63 912 3456 789';
        document.getElementById('age').value = rec.age || 'Your age';
        document.getElementById('travelPackage').value = rec.packageName || 'Mondstadt';
        document.getElementById('travelers').value = rec.travelers ?? 2;
        document.getElementById('totalPrice').value = rec.totalPrice || 'Php 200,000';
        document.getElementById('departureDate').value = rec.departureDisplay || 'December 04 , 2026';
        document.getElementById('returnDate').value = rec.returnDisplay || 'December 06 , 2026';

        renderPaymentsTable(rec);
        renderFooterControls(normalizeStatus(rec.status));
    }

    function deleteBookingRecord() {
        const rec = getCurrentBookingRecord();
        const targetCode = String(rec.bookingCode || '').toUpperCase();

        ['bookings', 'managedBookings'].forEach((key) => {
            const saved = readBookingsList(key);
            const filtered = saved.filter(item =>
                Number(item.id) !== Number(bookingId) &&
                String(item.bookingCode || '').toUpperCase() !== targetCode
            );
            localStorage.setItem(key, JSON.stringify(filtered));
        });

        window.location.href = 'booking-management.php';
    }

    document.addEventListener('DOMContentLoaded', populateBookingView);
    </script>

</body>
</html>