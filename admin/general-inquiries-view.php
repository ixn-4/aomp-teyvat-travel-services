<?php
session_start();
$admin_name = $_SESSION['user_name'] ?? 'Travel team';
$inquiry_id = isset($_GET['id']) ? (int) $_GET['id'] : 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - General Inquiry</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/admin.css">
    <style>
        .detail-page-main {
            min-height: calc(100vh - 74px);
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 36px 24px 56px;
        }

        .detail-modal-card {
            width: 100%;
            max-width: 820px;
            background-color: #FFFFFF;
            border: 1px solid #B5CBE0;
            border-radius: 12px;
            padding: 28px 32px 32px;
            box-shadow: 0 10px 30px rgba(23, 59, 97, 0.12);
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .detail-card-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .detail-card-heading {
            font-family: 'Gentium Book Plus', Georgia, serif;
            font-size: 1.55rem;
            font-weight: 700;
            color: #173B61;
            margin: 0;
        }

        .detail-close-x {
            background: none;
            border: none;
            color: #173B61;
            font-size: 1.15rem;
            font-weight: 700;
            line-height: 1;
            padding: 4px 8px;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }

        .detail-close-x:hover {
            background-color: #EEF5FC;
        }

        .detail-grid-two {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px 24px;
        }

        .detail-field {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .detail-field label {
            font-family: 'Inter', sans-serif;
            font-size: 0.78rem;
            font-weight: 600;
            color: #173B61;
        }

        .detail-input {
            width: 100%;
            padding: 9px 12px;
            border: 1px solid #B5CBE0;
            border-radius: 6px;
            font-family: 'Inter', sans-serif;
            font-size: 0.82rem;
            color: #173B61;
            background-color: #FFFFFF;
            outline: none;
        }

        .detail-input[readonly] {
            background-color: #FFFFFF;
        }

        .detail-textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #B5CBE0;
            border-radius: 6px;
            font-family: 'Inter', sans-serif;
            font-size: 0.82rem;
            line-height: 1.5;
            color: #173B61;
            background-color: #FFFFFF;
            resize: vertical;
            outline: none;
        }

        .detail-textarea::placeholder {
            color: #7C93AB;
        }

        .detail-textarea:focus,
        .detail-input:focus {
            border-color: #1B5E91;
        }

        .inquiry-box-area {
            min-height: 165px;
        }

        .reply-box-area {
            min-height: 145px;
        }

        .detail-footer-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 4px;
        }

        .detail-status-msg {
            margin-right: auto;
            font-size: 0.8rem;
            font-weight: 600;
            color: #16653E;
        }

        .btn-gold-action {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 145px;
            padding: 10px 24px;
            border: none;
            border-radius: 6px;
            background-color: #F8DF94;
            color: #173B61;
            font-family: 'Inter', sans-serif;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            transition: background-color 0.2s ease;
        }

        .btn-gold-action:hover {
            background-color: #F2D275;
        }

        @media (max-width: 720px) {
            .detail-modal-card {
                padding: 22px 18px 24px;
            }

            .detail-grid-two {
                grid-template-columns: 1fr;
            }

            .btn-gold-action {
                width: 100%;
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
    <main class="detail-page-main">

        <section class="detail-modal-card" aria-label="General Inquiry">
            <div class="detail-card-top">
                <h1 class="detail-card-heading">General Inquiry</h1>
                <a href="general-inquiries.php" class="detail-close-x" title="Close" aria-label="Close">&times;</a>
            </div>

            <div class="detail-grid-two">
                <div class="detail-field">
                    <label for="fullName">Full Name</label>
                    <input type="text" id="fullName" class="detail-input" readonly>
                </div>

                <div class="detail-field">
                    <label for="emailAddress">Email Address</label>
                    <input type="text" id="emailAddress" class="detail-input" readonly>
                </div>
            </div>

            <div class="detail-grid-two">
                <div class="detail-field">
                    <label for="phoneNumber">Phone Number</label>
                    <input type="text" id="phoneNumber" class="detail-input" readonly>
                </div>
                <div></div>
            </div>

            <div class="detail-field">
                <label for="inquiryText">Inquiry</label>
                <textarea id="inquiryText" class="detail-textarea inquiry-box-area" readonly></textarea>
            </div>

            <div class="detail-field">
                <label id="replyFieldLabel" for="replyText">Reply to Inquiry</label>
                <textarea id="replyText" class="detail-textarea reply-box-area" placeholder="Write a reply..."></textarea>
            </div>

            <div class="detail-footer-actions">
                <span class="detail-status-msg" id="detailStatusMsg" aria-live="polite"></span>
                <button type="button" id="primaryActionBtn" class="btn-gold-action">Send Reply</button>
            </div>
        </section>

    </main>

    <script>
    const requestedId = <?= json_encode($inquiry_id) ?>;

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

    function loadInquiries() {
        let saved = null;
        try {
            saved = JSON.parse(localStorage.getItem('generalInquiries'));
        } catch (err) {
            saved = null;
        }
        if (!Array.isArray(saved) || saved.length === 0) {
            saved = [...defaultInquiries];
            localStorage.setItem('generalInquiries', JSON.stringify(saved));
        }
        return saved;
    }

    let inquiries = loadInquiries();
    let currentIndex = inquiries.findIndex(item => Number(item.id) === Number(requestedId));
    if (currentIndex === -1 && inquiries.length > 0) {
        currentIndex = 0;
    }

    const activeInquiry = inquiries[currentIndex];
    const replyLabel = document.getElementById('replyFieldLabel');
    const replyTextarea = document.getElementById('replyText');
    const primaryBtn = document.getElementById('primaryActionBtn');
    const statusMsg = document.getElementById('detailStatusMsg');

    function syncAnsweredState(isAnswered) {
        if (isAnswered) {
            replyLabel.textContent = 'Replied Message';
            replyTextarea.readOnly = true;
            primaryBtn.textContent = 'Close this Inquiry';
            primaryBtn.dataset.mode = 'close';
        } else {
            replyLabel.textContent = 'Reply to Inquiry';
            replyTextarea.readOnly = false;
            primaryBtn.textContent = 'Send Reply';
            primaryBtn.dataset.mode = 'send';
        }
    }

    if (activeInquiry) {
        document.getElementById('fullName').value = activeInquiry.name || '';
        document.getElementById('emailAddress').value = activeInquiry.email || '';
        document.getElementById('phoneNumber').value = activeInquiry.phoneNumber || '';
        document.getElementById('inquiryText').value = activeInquiry.message || '';
        replyTextarea.value = activeInquiry.reply || '';

        const statusLower = (activeInquiry.status || 'pending').toLowerCase();
        syncAnsweredState(statusLower === 'answered');
    }

    primaryBtn.addEventListener('click', () => {
        if (!activeInquiry) return;

        if (primaryBtn.dataset.mode === 'send') {
            const text = replyTextarea.value.trim();
            if (!text) {
                statusMsg.style.color = '#7A2323';
                statusMsg.textContent = 'Please write a reply before sending.';
                return;
            }

            inquiries[currentIndex].reply = text;
            inquiries[currentIndex].status = 'answered';
            localStorage.setItem('generalInquiries', JSON.stringify(inquiries));

            syncAnsweredState(true);
            statusMsg.style.color = '#16653E';
            statusMsg.textContent = 'Reply sent.';
        } else {
            inquiries[currentIndex].status = 'closed';
            localStorage.setItem('generalInquiries', JSON.stringify(inquiries));
            window.location.href = 'general-inquiries.php';
        }
    });
    </script>

</body>
</html>