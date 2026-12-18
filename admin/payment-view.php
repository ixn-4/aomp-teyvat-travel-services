<?php
session_start();
$admin_name = $_SESSION['user_name'] ?? 'Travel team';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - Payment View</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Basic:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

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
    <main class="review-main">
        <section class="inquiry-form-card">
            <div class="form-card-header">
                <h1 class="form-card-title" id="paymentHeadingTitle">PAY001</h1>
                <a href="booking-management.php" id="closePaymentBtn" class="close-card-btn" aria-label="Close payment view">X</a>
            </div>

            <div class="inner-section-box">
                <h2 class="inner-section-title">Payment Details</h2>

                <div class="form-group">
                    <label for="payBookingId">Booking ID</label>
                    <input type="text" id="payBookingId" class="form-control" value="BKN001" readonly>
                </div>

                <div class="form-row-two">
                    <div class="form-group">
                        <label for="paymentOption">Payment Option</label>
                        <input type="text" id="paymentOption" class="form-control" value="GCash / Bank Transfer" readonly>
                    </div>

                    <div class="form-group">
                        <label for="paymentRefNo">Payment Reference No:</label>
                        <input type="text" id="paymentRefNo" class="form-control" value="00001-0002-0003-0004" readonly>
                    </div>
                </div>

                <div class="payment-proof-grid">
                    <div class="payment-left-fields">
                        <div class="form-group">
                            <label for="paymentAmount">Payment</label>
                            <input type="text" id="paymentAmount" class="form-control" value="Php 20,000" readonly>
                        </div>

                        <div class="form-group">
                            <label for="remainingBalance">Remaining Balance</label>
                            <input type="text" id="remainingBalance" class="form-control" value="Php 20,000" readonly>
                        </div>

                        <div class="form-group">
                            <label for="paymentDeadline">Payment Deadline</label>
                            <input type="text" id="paymentDeadline" class="form-control" value="05/2026/2027  00:00:00" readonly>
                        </div>
                    </div>

                    <div class="form-group payment-proof-col">
                        <label>Proof of Payment</label>
                        <div class="proof-preview-box">
                            <img id="proofImageEl" src="../assets/images/travel-logo-blue.png" alt="Proof of Payment">
                        </div>
                    </div>
                </div>

                <div class="form-actions" id="paymentActionRow">
                    <button type="button" id="markReceivedBtn" class="btn-action-gold">Mark as Received</button>
                </div>
            </div>
        </section>
    </main>

    <script>
        document.addEventListener("DOMContentLoaded", () => {
            const params = new URLSearchParams(window.location.search);
            const bookingId = Number(params.get('booking_id'));
            const paymentId = params.get('payment_id') || 'PAY001';

            const closeBtn = document.getElementById('closePaymentBtn');
            if (bookingId) {
                closeBtn.href = `booking-management-view.php?id=${encodeURIComponent(bookingId)}`;
            }

            let savedBookings = [];
            try {
                savedBookings = JSON.parse(localStorage.getItem('managedBookings')) || [];
            } catch (err) {
                savedBookings = [];
            }

            const bIndex = savedBookings.findIndex(item => Number(item.id) === bookingId);
            const booking = bIndex !== -1 ? savedBookings[bIndex] : null;
            let payment = null;
            let pIndex = -1;

            if (booking && Array.isArray(booking.payments)) {
                pIndex = booking.payments.findIndex(p => String(p.paymentId).toLowerCase() === paymentId.toLowerCase());
                payment = pIndex !== -1 ? booking.payments[pIndex] : booking.payments[0];
            }

            const markBtn = document.getElementById('markReceivedBtn');

            function applyPaymentButtonUI(status) {
                const isReceived = (status || 'confirming').toLowerCase() === 'received';
                if (isReceived) {
                    markBtn.textContent = 'Received';
                    markBtn.classList.remove('btn-action-gold');
                    markBtn.classList.add('btn-received-blue');
                    markBtn.disabled = true;
                } else {
                    markBtn.textContent = 'Mark as Received';
                    markBtn.classList.remove('btn-received-blue');
                    markBtn.classList.add('btn-action-gold');
                    markBtn.disabled = false;
                }
            }

            if (booking && payment) {
                const code = booking.bookingCode || ('BKN' + String(booking.id).padStart(3, '0'));
                document.getElementById('paymentHeadingTitle').textContent = payment.paymentId || paymentId;
                document.getElementById('payBookingId').value = code;
                document.getElementById('paymentOption').value = payment.paymentOption || 'GCash / Bank Transfer';
                document.getElementById('paymentRefNo').value = payment.referenceNo || '00001-0002-0003-0004';
                document.getElementById('paymentAmount').value = payment.amount || '';
                document.getElementById('remainingBalance').value = payment.remainingBalance || '';
                document.getElementById('paymentDeadline').value = payment.deadline || '';
                if (payment.proofImage) {
                    document.getElementById('proofImageEl').src = payment.proofImage;
                }
                applyPaymentButtonUI(payment.status);
            }

            markBtn.addEventListener('click', () => {
                if (!booking || bIndex === -1 || !payment) return;

                const targetIdx = pIndex !== -1 ? pIndex : 0;
                savedBookings[bIndex].payments[targetIdx].status = 'received';

                if ((savedBookings[bIndex].status || '').toLowerCase() === 'pending payment') {
                    savedBookings[bIndex].status = 'confirmed';
                }

                localStorage.setItem('managedBookings', JSON.stringify(savedBookings));
                applyPaymentButtonUI('received');
                alert(`Payment ${payment.paymentId} marked as Received!`);
            });
        });
    </script>

</body>
</html>