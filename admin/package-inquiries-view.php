<?php
session_start();
$admin_name = $_SESSION['user_name'] ?? 'Travel team';
$inquiry_id = isset($_GET['id']) ? (int)$_GET['id'] : 3;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - Package Inquiry Details</title>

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
    <main class="review-main">

        <form id="packageInquiryReviewForm" class="inquiry-form-card package-review-modal-card" onsubmit="return false;">
            <div class="form-card-header">
                <h1 class="form-card-title">Package Inquiry</h1>
                <a href="package-inquiries.php" class="close-card-btn" title="Back to Package Inquiries" aria-label="Back to Package Inquiries">&times;</a>
            </div>

            <div class="form-row-two">
                <div class="form-group">
                    <label for="fullName">Full Name</label>
                    <input type="text" id="fullName" class="form-control" value="Rimuru Tempest" readonly>
                </div>

                <div class="form-group">
                    <label for="emailAddress">Email Address</label>
                    <input type="email" id="emailAddress" class="form-control" value="rimurutempest@gmail.com" readonly>
                </div>
            </div>

            <div class="form-row-two">
                <div class="form-group">
                    <label for="phoneNumber">Phone Number</label>
                    <input type="text" id="phoneNumber" class="form-control" value="+63 912 3456 789" readonly>
                </div>

                <div class="form-group">
                    <label for="age">Age</label>
                    <input type="text" id="age" class="form-control" value="Your age" readonly>
                </div>
            </div>

            <div class="inner-section-box">
                <h2 class="inner-section-title">Travel Details</h2>

                <div class="form-group">
                    <label for="travelPackage">Travel Package</label>
                    <input type="text" id="travelPackage" class="form-control" value="Mondstadt" readonly>
                </div>

                <div class="form-row-two">
                    <div class="form-group">
                        <label for="numTravelers">Number of Travelers</label>
                        <input type="text" id="numTravelers" class="form-control" value="2" readonly>
                    </div>

                    <div class="form-group">
                        <label for="totalPrice">Total Price</label>
                        <input type="text" id="totalPrice" class="form-control" value="Php 200,000" readonly>
                    </div>
                </div>

                <div class="form-row-two">
                    <div class="form-group">
                        <label for="departureDate">Departure Date</label>
                        <input type="text" id="departureDate" class="form-control" value="December 04 , 2026" readonly>
                    </div>

                    <div class="form-group">
                        <label for="returnDate">Return Date</label>
                        <input type="text" id="returnDate" class="form-control" value="December 06 , 2026" readonly>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="messageRequest">Message/Request</label>
                <textarea id="messageRequest" class="form-control" readonly>Hi! Do you offer private airport transfers and kid-friendly tour options for a 3-day trip to Mondstadt this December?</textarea>
            </div>

            <div class="form-group" id="adminActionsGroup">
                <label class="section-outer-label">Admin Actions</label>
                <div class="inner-section-box admin-actions-box">
                    <div class="admin-actions-left">
                        <label for="replyToInquiry">Reply to Inquiry</label>
                        <textarea id="replyToInquiry" class="form-control" placeholder="Write a reply..."></textarea>
                    </div>

                    <div class="admin-actions-right">
                        <p class="available-slots-text">Available Slots: <span class="slots-count-green" id="availableSlotsCount">35</span></p>
                        <button type="button" id="acceptInquiryBtn" class="btn-action-gold">Accept</button>
                        <button type="button" id="declineInquiryBtn" class="btn-action-gold">Decline</button>
                    </div>
                </div>
            </div>
        </form>

    </main>

    <script>
    const inquiryId = <?= json_encode($inquiry_id) ?>;

    const fallbackInquiries = {
        3: {
            id: 3,
            inquiryCode: 'INQ003',
            name: 'Rimuru Tempest',
            email: 'rimurutempest@gmail.com',
            phoneNumber: '+63 912 3456 789',
            age: 'Your age',
            packageName: 'Mondstadt',
            travelers: 2,
            totalPrice: 'Php 200,000',
            startDate: '2026-12-04',
            endDate: '2026-12-06',
            message: 'Hi! Do you offer private airport transfers and kid-friendly tour options for a 3-day trip to Mondstadt this December?',
            reply: '',
            status: 'pending'
        },
        4: {
            id: 4,
            inquiryCode: 'INQ004',
            name: 'Aeion Matthew',
            email: 'aeionmatthew@gmail.com',
            phoneNumber: '+63 917 8821 410',
            age: '24',
            packageName: 'Inazuma',
            travelers: 3,
            totalPrice: 'Php 300,000',
            startDate: '2026-12-22',
            endDate: '2026-12-25',
            message: 'Hello! We would like to book the Inazuma package for 3 travelers in late December.',
            reply: '',
            status: 'pending'
        }
    };

    const packagePricePerPerson = {
        'Mondstadt': 100000,
        'Liyue': 100000,
        'Inazuma': 100000,
        'Sumeru': 110000,
        'Fontaine': 120000,
        'Natlan': 115000
    };

    function formatDisplayDate(dateStr, fallbackText) {
        if (!dateStr) return fallbackText;
        const months = [
            'January', 'February', 'March', 'April', 'May', 'June',
            'July', 'August', 'September', 'October', 'November', 'December'
        ];
        const parsed = new Date(dateStr + 'T00:00:00');
        if (isNaN(parsed.getTime())) return fallbackText;
        const monthName = months[parsed.getMonth()];
        const day = String(parsed.getDate()).padStart(2, '0');
        const year = parsed.getFullYear();
        return `${monthName} ${day} , ${year}`;
    }

    function formatCurrencyPhp(amount) {
        const num = Number(amount) || 0;
        return 'Php ' + num.toLocaleString('en-US');
    }

    function loadInquiryData() {
        let savedList = [];
        try {
            savedList = JSON.parse(localStorage.getItem('packageInquiries')) || [];
        } catch (e) {
            savedList = [];
        }

        const matched = Array.isArray(savedList)
            ? savedList.find(item => Number(item.id) === Number(inquiryId))
            : null;

        const base = fallbackInquiries[inquiryId] || fallbackInquiries[3];
        const data = { ...base, ...(matched || {}) };

        const travelersCount = Number(data.travelers) || 2;
        const pkgName = data.packageName || 'Mondstadt';
        const computedTotal = data.totalPrice || formatCurrencyPhp((packagePricePerPerson[pkgName] || 100000) * travelersCount);

        document.getElementById('fullName').value = data.name || 'Rimuru Tempest';
        document.getElementById('emailAddress').value = data.email || 'rimurutempest@gmail.com';
        document.getElementById('phoneNumber').value = data.phoneNumber || '+63 912 3456 789';
        document.getElementById('age').value = data.age || 'Your age';
        document.getElementById('travelPackage').value = pkgName;
        document.getElementById('numTravelers').value = String(travelersCount);
        document.getElementById('totalPrice').value = computedTotal;
        document.getElementById('departureDate').value = formatDisplayDate(data.startDate, 'December 04 , 2026');
        document.getElementById('returnDate').value = formatDisplayDate(data.endDate, 'December 06 , 2026');
        document.getElementById('messageRequest').value = data.message || '';
        document.getElementById('replyToInquiry').value = data.reply || '';

        const adminActionsGroup = document.getElementById('adminActionsGroup');
        const currentStatus = String(data.status || 'pending').toLowerCase();
        if (currentStatus === 'declined') {
            adminActionsGroup.style.display = 'none';
        } else {
            adminActionsGroup.style.display = '';
        }

        return data;
    }

    function updateInquiryStatus(nextStatus) {
        const replyText = document.getElementById('replyToInquiry').value.trim();
        let savedList = [];
        try {
            savedList = JSON.parse(localStorage.getItem('packageInquiries')) || [];
        } catch (e) {
            savedList = [];
        }

        if (!Array.isArray(savedList)) savedList = [];

        const base = fallbackInquiries[inquiryId] || fallbackInquiries[3];
        const idx = savedList.findIndex(item => Number(item.id) === Number(inquiryId));

        if (idx === -1) {
            savedList.push({
                ...base,
                reply: replyText,
                status: nextStatus
            });
        } else {
            savedList[idx] = {
                ...base,
                ...savedList[idx],
                reply: replyText,
                status: nextStatus
            };
        }

        localStorage.setItem('packageInquiries', JSON.stringify(savedList));

        if (nextStatus === 'declined') {
            document.getElementById('adminActionsGroup').style.display = 'none';
        } else {
            window.location.href = 'package-inquiries.php';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        loadInquiryData();

        document.getElementById('acceptInquiryBtn').addEventListener('click', () => {
            updateInquiryStatus('confirmed');
        });

        document.getElementById('declineInquiryBtn').addEventListener('click', () => {
            updateInquiryStatus('declined');
        });
    });
    </script>

</body>
</html>