<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: 0');

$rawBookingId = $_POST['booking_id'] ?? $_GET['booking_id'] ?? '';
$bookingId    = (is_string($rawBookingId) && preg_match('/^[1-9]\d*$/', trim($rawBookingId)) === 1)
    ? (int) trim($rawBookingId)
    : 0;
$nextPage = $bookingId > 0
    ? 'proceed-payment.php?booking_id=' . $bookingId
    : 'booking.php';

$clientId = (int) ($_SESSION['client_id'] ?? 0);
if (empty($_SESSION['is_authenticated']) || $clientId <= 0) {
    header('Location: login.php?next=' . rawurlencode($nextPage));
    exit;
}

$rootDir = dirname(__DIR__);
require_once $rootDir . '/config/db.php';

if (empty($_SESSION['payment_csrf'])) {
    $_SESSION['payment_csrf'] = bin2hex(random_bytes(32));
}

$esc = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
};

$formatPhp = static function (float|int|string $amount): string {
    $value    = (float) $amount;
    $decimals = ((int) round($value * 100) % 100 === 0) ? 0 : 2;
    return 'Php ' . number_format($value, $decimals);
};

$formatDateTime = static function (?string $raw): string {
    $trimmed = trim((string) $raw);
    if ($trimmed === '') {
        return 'No deadline set';
    }
    $ts = strtotime($trimmed);
    return $ts !== false ? date('M j, Y · g:i A', $ts) : '—';
};

$allowedPaymentTypes   = ['Full Payment', 'Half Payment', 'Balance Payment'];
$allowedPaymentMethods = ['GCash', 'PayMaya', 'BDO', 'BPI', 'Metrobank', 'Visa', 'Mastercard'];

$booking           = null;
$confirmingPayment = null;
$accessError       = '';
$bookingRef        = $bookingId > 0 ? 'BK-' . str_pad((string) $bookingId, 4, '0', STR_PAD_LEFT) : '';

$submittedReceipt = null;
if (
    isset($_GET['submitted'])
    && is_array($_SESSION['payment_submit_success'] ?? null)
    && (int) ($_SESSION['payment_submit_success']['booking_id'] ?? 0) === $bookingId
) {
    $submittedReceipt = $_SESSION['payment_submit_success'];
    unset($_SESSION['payment_submit_success']);
}

if ($bookingId <= 0) {
    $accessError = 'Invalid booking reference. Please select a booking from Booking Updates.';
} else {
    try {
        $bookingStmt = $pdo->prepare('
            SELECT
                b.booking_id,
                b.remaining_balance,
                b.payment_deadline,
                b.booking_status,
                pi.total_price,
                p.package_title,
                d.nation_name
            FROM bookings b
            INNER JOIN package_inquiries pi
                ON pi.package_inquiry_id = b.package_inquiry_id
            LEFT JOIN packages p
                ON p.package_id = pi.package_id
            LEFT JOIN destinations d
                ON d.destination_id = p.destination_id
            WHERE b.booking_id = :booking_id
              AND pi.client_id = :client_id
            LIMIT 1
        ');
        $bookingStmt->execute([
            ':booking_id' => $bookingId,
            ':client_id'  => $clientId,
        ]);
        $booking = $bookingStmt->fetch(PDO::FETCH_ASSOC) ?: null;

        if ($booking === null) {
            $accessError = 'This booking could not be found under your account.';
        } else {
            $confirmingStmt = $pdo->prepare("
                SELECT payment_id, payment_type, payment_option, amount_paid, reference_number, submitted_at
                FROM payments
                WHERE booking_id = :booking_id
                  AND payment_status = 'Confirming'
                ORDER BY submitted_at DESC, payment_id DESC
                LIMIT 1
            ");
            $confirmingStmt->execute([':booking_id' => $bookingId]);
            $confirmingPayment = $confirmingStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }
    } catch (PDOException $e) {
        error_log('Proceed payment booking load failed (booking_id=' . $bookingId . '): ' . $e->getMessage());
        $accessError = 'Unable to load booking details right now. Please try again shortly.';
    }
}

$remainingBalance = $booking !== null ? max(0.0, (float) $booking['remaining_balance']) : 0.0;
$totalPrice       = $booking !== null ? max(0.0, (float) $booking['total_price']) : 0.0;
$bookingStatus    = $booking !== null ? (string) $booking['booking_status'] : '';
$isPayableStatus  = in_array($bookingStatus, ['Pending Payment', 'Confirmed'], true);
$isPartiallyPaid  = ($totalPrice > 0.0 && $remainingBalance < ($totalPrice - 0.01));
$halfMinAmount    = $remainingBalance > 1.0 ? round($remainingBalance * 0.30, 2) : $remainingBalance;
$suggestedHalf    = round($remainingBalance * 0.50, 2);

if ($booking !== null && $submittedReceipt === null) {
    if (!$isPayableStatus) {
        $accessError = 'This booking is marked "' . $bookingStatus . '" and cannot accept payments.';
    } elseif ($remainingBalance <= 0.0) {
        $accessError = 'This booking has no remaining balance left to pay.';
    }
}

$canShowForm = ($booking !== null && $accessError === '' && $submittedReceipt === null && $confirmingPayment === null);

$formErrors  = [];
$fieldErrors = [];
$formValues  = [
    'payment_type'     => $isPartiallyPaid ? 'Balance Payment' : '',
    'payment_option'   => '',
    'amount_paid'      => $isPartiallyPaid ? number_format($remainingBalance, 2, '.', '') : '',
    'reference_number' => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $booking !== null && $accessError === '') {
    $postedToken   = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
    $paymentType   = is_string($_POST['payment_type'] ?? null) ? trim($_POST['payment_type']) : '';
    $paymentMethod = is_string($_POST['payment_option'] ?? null) ? trim($_POST['payment_option']) : '';
    $rawAmount     = is_string($_POST['amount_paid'] ?? null) ? trim($_POST['amount_paid']) : '';
    $referenceNo   = is_string($_POST['reference_number'] ?? null) ? trim($_POST['reference_number']) : '';

    $formValues = [
        'payment_type'     => $paymentType,
        'payment_option'   => $paymentMethod,
        'amount_paid'      => $rawAmount,
        'reference_number' => $referenceNo,
    ];

    if (!hash_equals((string) $_SESSION['payment_csrf'], $postedToken)) {
        $formErrors[] = 'Your session expired. Please refresh the page and try again.';
    }

    if (!in_array($paymentType, $allowedPaymentTypes, true)) {
        $fieldErrors['payment_type'] = 'Please select a valid payment type.';
    }

    if (!in_array($paymentMethod, $allowedPaymentMethods, true)) {
        $fieldErrors['payment_option'] = 'Please choose the payment method you used.';
    }

    $cleanAmount = str_replace([',', ' '], '', $rawAmount);
    $amountPaid  = 0.0;
    if ($cleanAmount === '' || preg_match('/^\d+(\.\d{1,2})?$/', $cleanAmount) !== 1) {
        $fieldErrors['amount_paid'] = 'Please enter a valid payment amount (e.g., 12500 or 12500.50).';
    } else {
        $amountPaid = round((float) $cleanAmount, 2);
        if ($amountPaid <= 0.0) {
            $fieldErrors['amount_paid'] = 'Payment amount must be greater than zero.';
        } elseif ($paymentType === 'Full Payment' || $paymentType === 'Balance Payment') {
            if (abs($amountPaid - $remainingBalance) > 0.01) {
                $fieldErrors['amount_paid'] = $paymentType . ' must match the remaining balance (' . $formatPhp($remainingBalance) . ').';
            } else {
                $amountPaid = round($remainingBalance, 2);
            }
        } elseif ($paymentType === 'Half Payment') {
            if ($remainingBalance <= 1.0) {
                $fieldErrors['payment_type'] = 'Remaining balance is too small for a half payment; please select Full Payment or Balance Payment.';
            } elseif ($amountPaid < $halfMinAmount - 0.01 || $amountPaid >= $remainingBalance - 0.01) {
                $fieldErrors['amount_paid'] = 'Half Payment must be at least ' . $formatPhp($halfMinAmount) . ' (30%) and less than ' . $formatPhp($remainingBalance) . '.';
            }
        }
    }

    $refLen = function_exists('mb_strlen') ? mb_strlen($referenceNo, 'UTF-8') : strlen($referenceNo);
    if ($referenceNo === '') {
        $fieldErrors['reference_number'] = 'Please enter your payment reference number.';
    } elseif ($refLen > 100) {
        $fieldErrors['reference_number'] = 'Reference number must be 100 characters or fewer.';
    }

    $uploadInfo  = $_FILES['proof_of_payment'] ?? null;
    $tmpFilePath = '';
    $fileExt     = '';
    $mimeMap     = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    if (!is_array($uploadInfo) || ($uploadInfo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $fieldErrors['proof_of_payment'] = 'Please upload your proof of payment image (PNG, JPG, or WebP).';
    } elseif (($uploadInfo['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        $fieldErrors['proof_of_payment'] = 'File upload failed. Please try again with an image under 5 MB.';
    } elseif (($uploadInfo['size'] ?? 0) <= 0 || ($uploadInfo['size'] ?? 0) > 5 * 1024 * 1024) {
        $fieldErrors['proof_of_payment'] = 'Proof of payment must be between 1 byte and 5 MB.';
    } elseif (!is_uploaded_file((string) ($uploadInfo['tmp_name'] ?? ''))) {
        $fieldErrors['proof_of_payment'] = 'Invalid uploaded file.';
    } else {
        $tmpFilePath = (string) $uploadInfo['tmp_name'];
        $finfo       = new finfo(FILEINFO_MIME_TYPE);
        $detected    = (string) $finfo->file($tmpFilePath);
        if (!isset($mimeMap[$detected]) || @getimagesize($tmpFilePath) === false) {
            $fieldErrors['proof_of_payment'] = 'Only valid PNG, JPG, or WebP images are allowed.';
        } else {
            $fileExt = $mimeMap[$detected];
        }
    }

    $savedAbsPath = '';
    if (!$formErrors && !$fieldErrors) {
        try {
            $pdo->beginTransaction();

            $lockStmt = $pdo->prepare('
                SELECT b.remaining_balance, b.booking_status
                FROM bookings b
                INNER JOIN package_inquiries pi
                    ON pi.package_inquiry_id = b.package_inquiry_id
                WHERE b.booking_id = :booking_id
                  AND pi.client_id = :client_id
                FOR UPDATE
            ');
            $lockStmt->execute([
                ':booking_id' => $bookingId,
                ':client_id'  => $clientId,
            ]);
            $locked = $lockStmt->fetch(PDO::FETCH_ASSOC);

            if ($locked === false || !in_array((string) $locked['booking_status'], ['Pending Payment', 'Confirmed'], true)) {
                $pdo->rollBack();
                $formErrors[] = 'This booking is no longer eligible for payment.';
            } elseif ((float) $locked['remaining_balance'] <= 0.0) {
                $pdo->rollBack();
                $formErrors[] = 'This booking is already fully paid.';
            } else {
                $dupConfirmStmt = $pdo->prepare("
                    SELECT 1 FROM payments
                    WHERE booking_id = :booking_id AND payment_status = 'Confirming'
                    LIMIT 1
                ");
                $dupConfirmStmt->execute([':booking_id' => $bookingId]);

                $dupRefStmt = $pdo->prepare("
                    SELECT 1 FROM payments
                    WHERE reference_number = :ref
                      AND payment_status IN ('Confirming', 'Received')
                    LIMIT 1
                ");
                $dupRefStmt->execute([':ref' => $referenceNo]);

                if ($dupConfirmStmt->fetchColumn() !== false) {
                    $pdo->rollBack();
                    $formErrors[] = 'A payment for this booking is already awaiting admin verification.';
                } elseif ($dupRefStmt->fetchColumn() !== false) {
                    $pdo->rollBack();
                    $fieldErrors['reference_number'] = 'This payment reference number has already been submitted.';
                } else {
                    $uploadDir = $rootDir . '/uploads/payments';
                    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                        $pdo->rollBack();
                        $formErrors[] = 'Server storage for proof uploads is unavailable right now.';
                    } else {
                        $filename     = bin2hex(random_bytes(16)) . '.' . $fileExt;
                        $savedAbsPath = $uploadDir . '/' . $filename;
                        $relativePath = 'uploads/payments/' . $filename;

                        if (!move_uploaded_file($tmpFilePath, $savedAbsPath)) {
                            $pdo->rollBack();
                            $savedAbsPath = '';
                            $formErrors[] = 'Unable to save your proof of payment. Please try again.';
                        } else {
                            $insertStmt = $pdo->prepare("
                                INSERT INTO payments (
                                    booking_id,
                                    payment_type,
                                    payment_option,
                                    amount_paid,
                                    reference_number,
                                    proof_image_path,
                                    payment_status
                                ) VALUES (
                                    :booking_id,
                                    :payment_type,
                                    :payment_option,
                                    :amount_paid,
                                    :reference_number,
                                    :proof_image_path,
                                    'Confirming'
                                )
                            ");
                            $insertStmt->execute([
                                ':booking_id'       => $bookingId,
                                ':payment_type'     => $paymentType,
                                ':payment_option'   => $paymentMethod,
                                ':amount_paid'      => number_format($amountPaid, 2, '.', ''),
                                ':reference_number' => $referenceNo,
                                ':proof_image_path' => $relativePath,
                            ]);

                            $newPaymentId = (int) $pdo->lastInsertId();
                            $pdo->commit();

                            $_SESSION['payment_csrf'] = bin2hex(random_bytes(32));
                            $_SESSION['payment_submit_success'] = [
                                'booking_id'       => $bookingId,
                                'booking_ref'      => $bookingRef,
                                'payment_ref'      => 'PAY-' . str_pad((string) $newPaymentId, 4, '0', STR_PAD_LEFT),
                                'payment_type'     => $paymentType,
                                'payment_option'   => $paymentMethod,
                                'amount_paid'      => $formatPhp($amountPaid),
                                'reference_number' => $referenceNo,
                                'submitted_at'     => date('M j, Y · g:i A'),
                            ];

                            header('Location: proceed-payment.php?booking_id=' . $bookingId . '&submitted=' . $newPaymentId);
                            exit;
                        }
                    }
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($savedAbsPath !== '' && is_file($savedAbsPath)) {
                @unlink($savedAbsPath);
            }
            error_log('Proceed payment insert failed (booking_id=' . $bookingId . '): ' . $e->getMessage());
            $formErrors[] = 'Unable to submit your payment right now. Please try again shortly.';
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
    <title>Teyvat Travel Services-Proceeding to Payment</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/client.css?v=<?= $esc($clientCssV) ?>">
</head>
<body class="proceed-payment-page">

<!-- Payment PENDING PAYMENT VIEW -->
<div id="paymentModal" class="booking-invoice-modal">
    <div class="booking-invoice-modal-overlay"></div>
    <div class="booking-invoice-modal-card">
        <form id="proceedPaymentForm" method="post" action="proceed-payment.php?booking_id=<?= (int) $bookingId ?>" enctype="multipart/form-data" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $esc((string) $_SESSION['payment_csrf']) ?>">
            <input type="hidden" name="booking_id" value="<?= (int) $bookingId ?>">

            <div class="booking-invoice-modal-header">
                <h3 class="booking-invoice-modal-title" id="paymentModalTitle">
                    <?= $bookingRef !== '' ? 'Payment — ' . $esc($bookingRef) : 'Payment' ?>
                </h3>
                <a href="booking.php" class="booking-invoice-modal-close" id="btnClosePaymentModal" aria-label="Close" style="text-decoration:none; display:inline-flex; align-items:center; justify-content:center;">×</a>
            </div>
        <div class="booking-invoice-modal-body">
            <?php if ($submittedReceipt !== null): ?>
                <div class="invoice-section">
                    <div class="invoice-container proceed-payment-card">
                        <h4 class="invoice-section-title">Payment Submitted for Review</h4>
                        <p class="pkg-invoice-ref"><strong>Payment Reference:</strong> <?= $esc((string) $submittedReceipt['payment_ref']) ?></p>

                        <div class="pkg-invoice-grid">
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Booking</span>
                                <span class="pkg-invoice-value"><?= $esc((string) $submittedReceipt['booking_ref']) ?></span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Payment Type</span>
                                <span class="pkg-invoice-value"><?= $esc((string) $submittedReceipt['payment_type']) ?></span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Payment Method</span>
                                <span class="pkg-invoice-value"><?= $esc((string) $submittedReceipt['payment_option']) ?></span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Amount Paid</span>
                                <span class="pkg-invoice-value"><?= $esc((string) $submittedReceipt['amount_paid']) ?></span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Transaction Ref.</span>
                                <span class="pkg-invoice-value"><?= $esc((string) $submittedReceipt['reference_number']) ?></span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Status</span>
                                <span class="pkg-invoice-value pkg-status">Confirming</span>
                            </div>
                        </div>

                        <p style="font-size:13px; color:#64748b; margin-top:12px;">
                            Submitted <?= $esc((string) $submittedReceipt['submitted_at']) ?>. Our team will verify your proof of payment and update your booking status shortly.
                        </p>

                        <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:16px;">
                            <a href="payment-updates.php" class="btn-invoice-pay btn-invoice-pay-gold" style="text-decoration:none; display:inline-flex; align-items:center; justify-content:center;">View Payment Updates</a>
                            <a href="booking.php" class="overview-btn-outline" style="text-decoration:none; display:inline-flex; align-items:center; justify-content:center;">Back to Bookings</a>
                        </div>
                    </div>
                </div>

            <?php elseif ($accessError !== ''): ?>
                <div class="invoice-section">
                    <div class="invoice-container proceed-payment-card">
                        <h4 class="invoice-section-title">Payment Unavailable</h4>
                        <div class="auth-error" role="alert"><p><?= $esc($accessError) ?></p></div>
                        <a href="booking.php" class="overview-btn-outline" style="text-decoration:none; display:inline-flex; align-items:center; justify-content:center; margin-top:12px;">Back to Bookings</a>
                    </div>
                </div>

            <?php elseif ($confirmingPayment !== null): ?>
                <div class="invoice-section">
                    <div class="invoice-container proceed-payment-card">
                        <h4 class="invoice-section-title">Payment Awaiting Verification</h4>
                        <p style="font-size:13.5px; color:#334155; margin-bottom:14px;">
                            A payment for <strong><?= $esc($bookingRef) ?></strong> is currently being reviewed by our team. Please wait for verification before submitting another payment.
                        </p>
                        <div class="pkg-invoice-grid">
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Payment Type</span>
                                <span class="pkg-invoice-value"><?= $esc((string) $confirmingPayment['payment_type']) ?></span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Method</span>
                                <span class="pkg-invoice-value"><?= $esc((string) ($confirmingPayment['payment_option'] ?? '—')) ?></span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Amount</span>
                                <span class="pkg-invoice-value"><?= $esc($formatPhp($confirmingPayment['amount_paid'])) ?></span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Reference No.</span>
                                <span class="pkg-invoice-value"><?= $esc((string) $confirmingPayment['reference_number']) ?></span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Status</span>
                                <span class="pkg-invoice-value pkg-status">Confirming</span>
                            </div>
                        </div>
                        <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:16px;">
                            <a href="payment-updates.php" class="btn-invoice-pay btn-invoice-pay-gold" style="text-decoration:none; display:inline-flex; align-items:center; justify-content:center;">View Payment Updates</a>
                            <a href="booking.php" class="overview-btn-outline" style="text-decoration:none; display:inline-flex; align-items:center; justify-content:center;">Back to Bookings</a>
                        </div>
                    </div>
                </div>

            <?php elseif ($canShowForm): ?>
                <div class="invoice-section">
                    <div class="invoice-container proceed-payment-card">
                        <h4 class="invoice-section-title">Payment Details</h4>

                        <?php if (!empty($formErrors)): ?>
                            <div class="auth-error" id="serverPaymentError" role="alert">
                                <?php foreach ($formErrors as $err): ?>
                                    <p><?= $esc($err) ?></p>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <div class="auth-error" id="clientPaymentError" role="alert" hidden></div>

                        <!-- Row 1: Booking ID -->
                        <div class="invoice-field invoice-field-full">
                            <label class="invoice-field-label" for="paymentBookingId">Booking ID</label>
                            <input type="text" class="invoice-field-box" id="paymentBookingId" readonly value="<?= $esc($bookingRef) ?>">
                        </div>

                        <!-- Row 2: Payment Type | Remaining Balance -->
                        <div class="invoice-grid">
                            <div class="invoice-field">
                                <label class="invoice-field-label" for="paymentTypeSelect">Payment Type <span class="required-star">*</span></label>
                                <select class="invoice-field-box<?= isset($fieldErrors['payment_type']) ? ' invalid' : '' ?>" id="paymentTypeSelect" name="payment_type" required>
                                    <option value="">Select payment type</option>
                                    <?php if ($isPartiallyPaid): ?>
                                        <option value="Balance Payment"<?= $formValues['payment_type'] === 'Balance Payment' ? ' selected' : '' ?>>Balance Payment</option>
                                        <option value="Half Payment"<?= $formValues['payment_type'] === 'Half Payment' ? ' selected' : '' ?>>Half Payment (Partial)</option>
                                    <?php else: ?>
                                        <option value="Full Payment"<?= $formValues['payment_type'] === 'Full Payment' ? ' selected' : '' ?>>Full Payment</option>
                                        <option value="Half Payment"<?= $formValues['payment_type'] === 'Half Payment' ? ' selected' : '' ?>>Half Payment (Partial)</option>
                                        <option value="Balance Payment"<?= $formValues['payment_type'] === 'Balance Payment' ? ' selected' : '' ?>>Balance Payment</option>
                                    <?php endif; ?>
                                </select>
                                <small class="client-error-msg" id="paymentTypeError"><?= $esc($fieldErrors['payment_type'] ?? '') ?></small>
                            </div>
                            <div class="invoice-field">
                                <label class="invoice-field-label" for="paymentBalance">Remaining Balance</label>
                                <input type="text" class="invoice-field-box" id="paymentBalance" readonly value="<?= $esc($formatPhp($remainingBalance)) ?>">
                            </div>
                        </div>

                        <!-- Row 3: Amount to Pay | Payment Deadline -->
                        <div class="invoice-grid">
                            <div class="invoice-field">
                                <label class="invoice-field-label" for="paymentAmount">Amount to Pay (PHP) <span class="required-star">*</span></label>
                                <input type="text" inputmode="decimal" class="invoice-field-box<?= isset($fieldErrors['amount_paid']) ? ' invalid' : '' ?>" id="paymentAmount" name="amount_paid" value="<?= $esc($formValues['amount_paid']) ?>" placeholder="e.g., 12500.00" required>
                                <small id="paymentAmountHint" style="font-size:11.5px; color:#64748b; display:block; margin-top:4px;"></small>
                                <small class="client-error-msg" id="paymentAmountError"><?= $esc($fieldErrors['amount_paid'] ?? '') ?></small>
                            </div>
                            <div class="invoice-field">
                                <label class="invoice-field-label" for="paymentDeadline">Payment Deadline</label>
                                <input type="text" class="invoice-field-box" id="paymentDeadline" readonly value="<?= $esc($formatDateTime($booking['payment_deadline'] ?? null)) ?>">
                            </div>
                        </div>

                        <!-- Row 4: Payment Methods | Proof of Payment -->
                        <div class="invoice-payment-methods-row">
                            <div class="payment-methods-left">
                                <label class="invoice-field-label" for="paymentMethodSelect">Payment Method <span class="required-star">*</span></label>
                                <div class="payment-methods-logos">
                                    <div class="payment-methods-logos-row">
                                        <img src="../assets/images/VISA.svg" alt="Visa" class="payment-method-logo">
                                        <img src="../assets/images/bdo.svg" alt="BDO" class="payment-method-logo">
                                        <img src="../assets/images/bpi.svg" alt="BPI" class="payment-method-logo">
                                        <img src="../assets/images/metrobank.svg" alt="Metrobank" class="payment-method-logo">
                                    </div>
                                    <div class="payment-methods-logos-row">
                                        <img src="../assets/images/gcash.svg" alt="GCash" class="payment-method-logo">
                                        <img src="../assets/images/mastercard.svg" alt="Mastercard" class="payment-method-logo">
                                        <img src="../assets/images/paymaya.svg" alt="PayMaya" class="payment-method-logo">
                                    </div>
                                </div>
                                <select class="invoice-field-box<?= isset($fieldErrors['payment_option']) ? ' invalid' : '' ?>" id="paymentMethodSelect" name="payment_option" required style="margin-top:8px;">
                                    <option value="">Choose payment method used</option>
                                    <?php foreach ($allowedPaymentMethods as $method): ?>
                                        <option value="<?= $esc($method) ?>"<?= $formValues['payment_option'] === $method ? ' selected' : '' ?>><?= $esc($method) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="client-error-msg" id="paymentMethodError"><?= $esc($fieldErrors['payment_option'] ?? '') ?></small>

                                <div class="payment-reference-field">
                                    <label class="invoice-field-label" for="paymentReferenceNo">Payment Reference No. <span class="required-star">*</span></label>
                                    <input type="text" class="invoice-field-box<?= isset($fieldErrors['reference_number']) ? ' invalid' : '' ?>" id="paymentReferenceNo" name="reference_number" maxlength="100" value="<?= $esc($formValues['reference_number']) ?>" placeholder="Input payment reference no." required>
                                    <small class="client-error-msg" id="paymentReferenceError"><?= $esc($fieldErrors['reference_number'] ?? '') ?></small>
                                </div>
                            </div>

                            <div class="payment-proof-right">
                                <label class="invoice-field-label" for="proofFileInput">Proof of Payment <span class="required-star">*</span></label>
                                <div class="payment-proof-preview">
                                    <img src="../assets/images/package-selector-states.png" alt="Proof preview" class="payment-proof-preview-img" id="paymentProofPreviewImg">
                                </div>
                                <button type="button" class="btn-insert-proof" id="btnInsertProof">Insert Proof of Payment</button>
                                <input type="file" id="proofFileInput" name="proof_of_payment" accept="image/png,image/jpeg,image/webp" style="display: none;">
                                <small class="client-error-msg" id="proofFileError"><?= $esc($fieldErrors['proof_of_payment'] ?? '') ?></small>
                            </div>
                        </div>

                        <!-- Submit Row -->
                        <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                            <a href="booking.php" class="overview-btn-outline" style="text-decoration:none; display:inline-flex; align-items:center; justify-content:center;">Cancel</a>
                            <button type="submit" class="btn-invoice-pay btn-invoice-pay-gold" id="btnSubmitPayment">Submit Payment</button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>

<script type="application/json" id="proceedPaymentMeta"><?= json_encode([
    'remainingBalance' => $remainingBalance,
    'halfMinAmount'    => $halfMinAmount,
    'suggestedHalf'    => $suggestedHalf,
    'hadServerErrors'  => !empty($formErrors),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const overlay = document.querySelector("#paymentModal .booking-invoice-modal-overlay");
    if (overlay) {
        overlay.addEventListener("click", () => { window.location.href = "booking.php"; });
    }
    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape") { window.location.href = "booking.php"; }
    });

    const form = document.getElementById("proceedPaymentForm");
    const typeSelect = document.getElementById("paymentTypeSelect");
    const amountInput = document.getElementById("paymentAmount");
    const amountHint = document.getElementById("paymentAmountHint");
    const methodSelect = document.getElementById("paymentMethodSelect");
    const refInput = document.getElementById("paymentReferenceNo");
    const fileInput = document.getElementById("proofFileInput");
    const btnInsertProof = document.getElementById("btnInsertProof");
    const proofPreview = document.getElementById("paymentProofPreviewImg");
    const submitBtn = document.getElementById("btnSubmitPayment");

    if (!form || !typeSelect || !amountInput) return;

    const metaEl = document.getElementById("proceedPaymentMeta");
    let meta = { remainingBalance: 0, halfMinAmount: 0, suggestedHalf: 0, hadServerErrors: false };
    try { meta = JSON.parse(metaEl.textContent || "{}"); } catch (e) {}

    const defaultPreviewSrc = proofPreview ? proofPreview.getAttribute("src") : "";
    const clientErrorBox = document.getElementById("clientPaymentError");
    const serverErrorBox = document.getElementById("serverPaymentError");
    const typeErr = document.getElementById("paymentTypeError");
    const amountErr = document.getElementById("paymentAmountError");
    const methodErr = document.getElementById("paymentMethodError");
    const refErr = document.getElementById("paymentReferenceError");
    const fileErr = document.getElementById("proofFileError");

    const MAX_BYTES = 5 * 1024 * 1024;
    const ALLOWED_TYPES = ["image/jpeg", "image/png", "image/webp"];

    function fmtPlain(num) {
        return Number(num || 0).toFixed(2);
    }

    function fmtPhp(num) {
        const val = Number(num || 0);
        const hasCents = Math.round(val * 100) % 100 !== 0;
        return "Php " + val.toLocaleString("en-PH", {
            minimumFractionDigits: hasCents ? 2 : 0,
            maximumFractionDigits: hasCents ? 2 : 0
        });
    }

    function syncAmountForType(preserveExisting) {
        const selected = typeSelect.value;
        if (selected === "Full Payment" || selected === "Balance Payment") {
            amountInput.value = fmtPlain(meta.remainingBalance);
            amountInput.readOnly = true;
            if (amountHint) amountHint.textContent = "Locked to the exact remaining balance.";
        } else if (selected === "Half Payment") {
            amountInput.readOnly = false;
            if (!preserveExisting || amountInput.value.trim() === "") {
                amountInput.value = fmtPlain(meta.suggestedHalf);
            }
            if (amountHint) {
                amountHint.textContent = `Enter between ${fmtPhp(meta.halfMinAmount)} (30%) and less than ${fmtPhp(meta.remainingBalance)}.`;
            }
        } else {
            amountInput.readOnly = false;
            if (amountHint) amountHint.textContent = "";
        }
    }

    typeSelect.addEventListener("change", () => {
        if (typeErr) typeErr.textContent = "";
        if (amountErr) amountErr.textContent = "";
        syncAmountForType(false);
    });

    if (btnInsertProof && fileInput) {
        btnInsertProof.addEventListener("click", () => fileInput.click());
    }

    if (fileInput && proofPreview) {
        fileInput.addEventListener("change", () => {
            if (fileErr) fileErr.textContent = "";
            const file = fileInput.files && fileInput.files[0];
            if (!file) {
                proofPreview.src = defaultPreviewSrc;
                return;
            }
            if (!ALLOWED_TYPES.includes(file.type)) {
                if (fileErr) fileErr.textContent = "Only PNG, JPG, or WebP images are allowed.";
                fileInput.value = "";
                proofPreview.src = defaultPreviewSrc;
                return;
            }
            if (file.size > MAX_BYTES) {
                if (fileErr) fileErr.textContent = "Proof of payment must be 5 MB or smaller.";
                fileInput.value = "";
                proofPreview.src = defaultPreviewSrc;
                return;
            }
            const reader = new FileReader();
            reader.onload = (evt) => { proofPreview.src = evt.target.result; };
            reader.readAsDataURL(file);
        });
    }

    form.addEventListener("submit", (e) => {
        [typeErr, amountErr, methodErr, refErr, fileErr].forEach((el) => { if (el) el.textContent = ""; });
        [typeSelect, amountInput, methodSelect, refInput].forEach((el) => { if (el) el.classList.remove("invalid"); });
        if (clientErrorBox) clientErrorBox.hidden = true;
        if (serverErrorBox) serverErrorBox.hidden = true;

        const errors = [];
        const pType = typeSelect.value;
        const pMethod = methodSelect ? methodSelect.value : "";
        const rawAmt = amountInput.value.replace(/[, ]+/g, "").trim();
        const refVal = refInput ? refInput.value.trim() : "";
        const file = fileInput && fileInput.files ? fileInput.files[0] : null;

        if (!pType) {
            if (typeErr) typeErr.textContent = "Please select a payment type.";
            typeSelect.classList.add("invalid");
            errors.push("Please select a payment type.");
        }

        if (!/^\d+(\.\d{1,2})?$/.test(rawAmt) || Number(rawAmt) <= 0) {
            if (amountErr) amountErr.textContent = "Please enter a valid positive payment amount.";
            amountInput.classList.add("invalid");
            errors.push("Please enter a valid positive payment amount.");
        } else {
            const numAmt = Number(rawAmt);
            if ((pType === "Full Payment" || pType === "Balance Payment") && Math.abs(numAmt - meta.remainingBalance) > 0.01) {
                const msg = `${pType} must match ${fmtPhp(meta.remainingBalance)}.`;
                if (amountErr) amountErr.textContent = msg;
                amountInput.classList.add("invalid");
                errors.push(msg);
            } else if (pType === "Half Payment" && (numAmt < meta.halfMinAmount - 0.01 || numAmt >= meta.remainingBalance - 0.01)) {
                const msg = `Half Payment must be at least ${fmtPhp(meta.halfMinAmount)} and less than ${fmtPhp(meta.remainingBalance)}.`;
                if (amountErr) amountErr.textContent = msg;
                amountInput.classList.add("invalid");
                errors.push(msg);
            }
        }

        if (!pMethod) {
            if (methodErr) methodErr.textContent = "Please choose the payment method you used.";
            if (methodSelect) methodSelect.classList.add("invalid");
            errors.push("Please choose the payment method you used.");
        }

        if (refVal === "") {
            if (refErr) refErr.textContent = "Please enter your payment reference number.";
            if (refInput) refInput.classList.add("invalid");
            errors.push("Please enter your payment reference number.");
        }

        if (!file) {
            if (fileErr) fileErr.textContent = "Please upload your proof of payment image.";
            errors.push("Please upload your proof of payment image.");
        }

        if (errors.length) {
            e.preventDefault();
            if (clientErrorBox) {
                clientErrorBox.textContent = errors[0];
                clientErrorBox.hidden = false;
            }
            return;
        }

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = "Submitting...";
        }
    });

    syncAmountForType(Boolean(meta.hadServerErrors));
});
</script>

</body>
</html>
