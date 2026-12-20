<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: 0');

$clientId = (int) ($_SESSION['client_id'] ?? 0);
if (empty($_SESSION['is_authenticated']) || $clientId <= 0) {
    header('Location: login.php?next=' . rawurlencode('general-inquiry.php'));
    exit;
}

require_once dirname(__DIR__) . '/config/db.php';

if (empty($_SESSION['general_inquiry_csrf'])) {
    $_SESSION['general_inquiry_csrf'] = bin2hex(random_bytes(32));
}

$esc = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
};

$textLength = static function (string $value): int {
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
};

$travelerName   = trim((string) ($_SESSION['full_name'] ?? 'Traveler'));
$prefillEmail   = trim((string) ($_SESSION['email'] ?? ''));
$prefillPhone   = trim((string) ($_SESSION['phone_number'] ?? ''));
$clientInitials = 'T';

try {
    $clientStmt = $pdo->prepare('
        SELECT client_id, full_name, email, phone
        FROM clients
        WHERE client_id = :client_id
        LIMIT 1
    ');
    $clientStmt->execute([':client_id' => $clientId]);
    $clientRow = $clientStmt->fetch(PDO::FETCH_ASSOC);

    if ($clientRow === false) {
        $_SESSION = [];
        session_destroy();
        header('Location: login.php?next=' . rawurlencode('general-inquiry.php'));
        exit;
    }

    $travelerName = trim((string) ($clientRow['full_name'] ?? '')) ?: 'Traveler';
    $prefillEmail = trim((string) ($clientRow['email'] ?? ''));
    $prefillPhone = trim((string) ($clientRow['phone'] ?? ''));

    $_SESSION['full_name']     = $travelerName;
    $_SESSION['traveler_name'] = $travelerName;
    $_SESSION['name']          = $travelerName;
    $_SESSION['client_name']   = $travelerName;
    $_SESSION['email']         = $prefillEmail;
    $_SESSION['phone_number']  = $prefillPhone;
} catch (PDOException $e) {
    error_log('General inquiry client lookup failed (client_id=' . $clientId . '): ' . $e->getMessage());
}

$nameParts = preg_split('/\s+/u', $travelerName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
$firstChar = static function (string $word): string {
    $ch = function_exists('mb_substr') ? mb_substr($word, 0, 1, 'UTF-8') : substr($word, 0, 1);
    return function_exists('mb_strtoupper') ? mb_strtoupper($ch, 'UTF-8') : strtoupper($ch);
};
if (count($nameParts) >= 2) {
    $clientInitials = $firstChar($nameParts[0]) . $firstChar($nameParts[count($nameParts) - 1]);
} elseif (count($nameParts) === 1) {
    $clientInitials = $firstChar($nameParts[0]);
}

$formErrors   = [];
$fieldErrors  = [];
$messageValue = '';

$submittedReceipt = null;
if (isset($_GET['submitted']) && is_array($_SESSION['gen_inquiry_success'] ?? null)) {
    $submittedReceipt = $_SESSION['gen_inquiry_success'];
    unset($_SESSION['gen_inquiry_success']);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $postedToken  = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
    $rawMessage   = is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '';
    $messageValue = $rawMessage;

    if (!hash_equals((string) $_SESSION['general_inquiry_csrf'], $postedToken)) {
        $formErrors[] = 'Your session expired. Please refresh the page and try again.';
    }

    if ($rawMessage === '') {
        $fieldErrors['message'] = 'Please enter your question or inquiry.';
    } elseif ($textLength($rawMessage) > 2000) {
        $fieldErrors['message'] = 'Inquiry must be 2,000 characters or fewer.';
    }

    if (!$formErrors && !$fieldErrors) {
        try {
            $insertStmt = $pdo->prepare("
                INSERT INTO general_inquiries (
                    client_id,
                    message,
                    status
                ) VALUES (
                    :client_id,
                    :message,
                    'Pending'
                )
            ");
            $insertStmt->execute([
                ':client_id' => $clientId,
                ':message'   => $rawMessage,
            ]);

            $newInquiryId = (int) $pdo->lastInsertId();

            $_SESSION['general_inquiry_csrf'] = bin2hex(random_bytes(32));
            $_SESSION['gen_inquiry_success']  = [
                'reference'    => 'TTS-GI-' . str_pad((string) $newInquiryId, 4, '0', STR_PAD_LEFT),
                'submitted_at' => date('M j, Y · g:i A'),
                'name'         => $travelerName,
                'email'        => $prefillEmail,
                'phone'        => $prefillPhone !== '' ? $prefillPhone : '—',
                'message'      => $rawMessage,
            ];

            header('Location: general-inquiry.php?submitted=' . $newInquiryId);
            exit;
        } catch (PDOException $e) {
            error_log('General inquiry insert failed (client_id=' . $clientId . '): ' . $e->getMessage());
            $formErrors[] = 'Unable to submit your inquiry right now. Please try again shortly.';
        }
    }

    $formErrors = array_merge($formErrors, array_values($fieldErrors));
}

$clientCssPath = __DIR__ . '/css/client.css';
$clientCssV    = is_file($clientCssPath) ? (string) filemtime($clientCssPath) : '1';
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

    <link rel="stylesheet" href="css/client.css?v=<?= $esc($clientCssV) ?>">
</head>
<body>

    <!-- ==================== TOP HEADER ==================== -->
    <header class="client-navbar overview-header">
        <a href="../home.php" class="client-logo">
            <img src="../assets/images/travel-logo-blue.png" alt="Teyvat Travel Services">
        </a>

        <div class="client-nav-right overview-header-actions">
            <a href="../home.php" class="overview-view-website">View website</a>

            <div class="nav-profile">
                <span class="nav-profile-avatar" aria-hidden="true"><?= $esc($clientInitials) ?></span>
                <div class="nav-profile-info">
                    <span class="nav-profile-name traveler-name" data-name-from-server="1" title="<?= $esc($travelerName) ?>">
                        <?= $esc($travelerName) ?>
                    </span>
                    <a href="logout.php" class="nav-profile-link" id="signOutLink">Sign out</a>
                </div>
            </div>
        </div>
    </header>

    <main class="overview-main">

        <!-- ==================== SUB-NAVIGATION TABS ==================== -->
        <nav class="overview-tabs" aria-label="Client Portal Navigation">
            <a href="overview.php" class="overview-tab">Overview</a>
            <a href="inquiry.php" class="overview-tab active" aria-current="page">Inquiry Management</a>
            <a href="booking.php" class="overview-tab">Booking Updates</a>
            <a href="payment-updates.php" class="overview-tab">Payment Updates</a>
        </nav>

        <!-- ==================== HERO SECTION ==================== -->
        <section class="overview-hero">
            <span class="overview-eyebrow">YOUR NEXT JOURNEY STARTS WITH A CONVERSATION</span>
            <h1 class="overview-title">Make Time for Your Teyvat Travel</h1>
            <p class="overview-subtitle">Choose a package, pick your dates, and let our travel team take it from here.</p>
            <p class="overview-subtitle">Ask about destinations, travel policies, or custom trips — our team will reply shortly.</p>
        </section>

        <!-- ==================== GENERAL INQUIRY FORM ==================== -->
        <section class="client-form-card">
            <h2 class="client-form-title<?= $submittedReceipt !== null ? ' pkg-hidden' : '' ?>" id="genFormHeading">General Inquiry Form</h2>

            <?php if (!empty($formErrors)): ?>
                <div class="auth-error" id="serverGenError" role="alert">
                    <?php foreach ($formErrors as $err): ?>
                        <p><?= $esc($err) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <div class="auth-error" id="clientGenError" role="alert" hidden></div>

            <form id="generalInquiryForm" class="client-form<?= $submittedReceipt !== null ? ' pkg-hidden' : '' ?>" method="post" action="general-inquiry.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $esc((string) $_SESSION['general_inquiry_csrf']) ?>">

                <div class="client-form-row">
                    <div class="client-form-group">
                        <label for="fullName">Full Name</label>
                        <input type="text" id="fullName" class="client-input" value="<?= $esc($travelerName) ?>" readonly>
                    </div>

                    <div class="client-form-group">
                        <label for="emailAddress">Email Address</label>
                        <input type="email" id="emailAddress" class="client-input" value="<?= $esc($prefillEmail) ?>" readonly>
                    </div>
                </div>

                <div class="client-form-row">
                    <div class="client-form-group client-form-half">
                        <label for="phoneNumber">Phone Number</label>
                        <input type="tel" id="phoneNumber" class="client-input" value="<?= $esc($prefillPhone) ?>" readonly>
                    </div>
                </div>

                <div class="client-form-group">
                    <label for="inquiryMessage">Inquiry <span class="required-star">*</span></label>
                    <textarea id="inquiryMessage" name="message" class="client-textarea<?= isset($fieldErrors['message']) ? ' invalid' : '' ?>" maxlength="2000" placeholder="Ask about destinations, travel policies, accessibility needs, or custom trips..." required><?= $esc($messageValue) ?></textarea>
                    <small class="client-error-msg" id="inquiryMessageError"><?= $esc($fieldErrors['message'] ?? '') ?></small>
                </div>

                <p class="client-consent-text">
                    By submitting, you agree that our travel team may contact you about this inquiry.
                </p>

                <div class="client-form-actions">
                    <button type="submit" class="btn-client-submit">Inquire</button>
                </div>
            </form>

            <!-- POST-SUBMIT CONFIRMATION RECEIPT -->
            <div id="genConfirm" class="pkg-confirm<?= $submittedReceipt === null ? ' pkg-hidden' : '' ?>">
                <h2 class="client-form-title">Inquiry Submitted</h2>
                <p class="pkg-invoice-ref"><strong>Inquiry Reference:</strong> <?= $esc((string) ($submittedReceipt['reference'] ?? '—')) ?></p>

                <div class="pkg-invoice-grid">
                    <div class="pkg-invoice-row">
                        <span class="pkg-invoice-label">Type</span>
                        <span class="pkg-invoice-value">General Inquiry</span>
                    </div>
                    <div class="pkg-invoice-row">
                        <span class="pkg-invoice-label">Submitted</span>
                        <span class="pkg-invoice-value"><?= $esc((string) ($submittedReceipt['submitted_at'] ?? '—')) ?></span>
                    </div>
                    <div class="pkg-invoice-row">
                        <span class="pkg-invoice-label">Status</span>
                        <span class="pkg-invoice-value pkg-status">Pending</span>
                    </div>
                </div>

                <div class="pkg-invoice-contact">
                    <p><strong>Contact:</strong> <?= $esc((string) ($submittedReceipt['name'] ?? '—')) ?> &middot; <?= $esc((string) ($submittedReceipt['email'] ?? '—')) ?> &middot; <?= $esc((string) ($submittedReceipt['phone'] ?? '—')) ?></p>
                    <p style="margin-top:8px; white-space:pre-wrap; overflow-wrap:anywhere;"><strong>Message:</strong> <?= $esc((string) ($submittedReceipt['message'] ?? '—')) ?></p>
                </div>

                <a href="general-inquiry.php" class="btn-reset-inquiry" style="display:inline-flex; align-items:center; justify-content:center;">Send Another Inquiry</a>
            </div>
        </section>
    </main>

    <script>
    document.addEventListener("DOMContentLoaded", () => {
        // One-way cleanup of legacy prototype storage keys on sign-out
        const signOutLink = document.getElementById("signOutLink");
        if (signOutLink) {
            signOutLink.addEventListener("click", () => {
                const legacyKeys = [
                    "travelerName", "traveler_name", "fullName", "full_name",
                    "clientName", "client_name", "name", "username",
                    "email", "emailAddress", "email_address",
                    "phoneNumber", "phone_number", "phone",
                    "isAuthenticated", "is_authenticated", "authenticated", "isLoggedIn",
                    "user", "currentUser", "client", "authToken", "token", "bookings"
                ];
                [window.localStorage, window.sessionStorage].forEach((store) => {
                    try { legacyKeys.forEach((k) => store.removeItem(k)); } catch (e) {}
                });
            });
        }

        const form = document.getElementById("generalInquiryForm");
        if (!form) return;

        const messageInput = document.getElementById("inquiryMessage");
        const messageError = document.getElementById("inquiryMessageError");
        const clientErrorBox = document.getElementById("clientGenError");
        const serverErrorBox = document.getElementById("serverGenError");

        form.addEventListener("submit", (e) => {
            messageError.textContent = "";
            messageInput.classList.remove("invalid");
            clientErrorBox.hidden = true;
            if (serverErrorBox) serverErrorBox.hidden = true;

            const trimmed = messageInput.value.trim();
            let errorMsg = "";

            if (trimmed === "") {
                errorMsg = "Please enter your question or inquiry.";
            } else if (trimmed.length > 2000) {
                errorMsg = "Inquiry must be 2,000 characters or fewer.";
            }

            if (errorMsg !== "") {
                e.preventDefault();
                messageError.textContent = errorMsg;
                messageInput.classList.add("invalid");
                clientErrorBox.textContent = errorMsg;
                clientErrorBox.hidden = false;
            }
        });
    });
    </script>
</body>
</html>
