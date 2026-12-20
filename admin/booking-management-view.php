<?php
declare(strict_types=1);
session_start();

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$admin_name = $_SESSION['display_name'] ?? 'Travel team';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/mail.php';

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

$flash = null;
if (isset($_SESSION['booking_flash']) && is_array($_SESSION['booking_flash'])) {
    $flash = $_SESSION['booking_flash'];
    unset($_SESSION['booking_flash']);
}

function formatPhp(float|string $amount): string
{
    $value    = (float) $amount;
    $decimals = ((int) round($value * 100) % 100 === 0) ? 0 : 2;
    return 'Php ' . number_format($value, $decimals);
}


function formatBookingCode(int $bookingId): string
{
    return 'BKN' . str_pad((string) $bookingId, 3, '0', STR_PAD_LEFT);
}

function formatPaymentCode(int $paymentId): string
{
    return 'PAY' . str_pad((string) $paymentId, 3, '0', STR_PAD_LEFT);
}

function generateRefundReference(int $paymentId, DateTimeInterface $refundedAt): string
{
    return 'RF-' . $refundedAt->format('Ymd') . '-' . str_pad((string) $paymentId, 4, '0', STR_PAD_LEFT);
}

function formatSingleDate(?string $dateStr): string
{
    $trimmed = trim((string) $dateStr);
    if ($trimmed === '') {
        return '—';
    }

    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed);
    return $dt !== false ? $dt->format('F d, Y') : $trimmed;
}

function computeReturnDate(?string $startDate, int $numDays): string
{
    $trimmed = trim((string) $startDate);
    if ($trimmed === '') {
        return '—';
    }

    $start = DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed);
    if ($start === false) {
        return '—';
    }

    $days = max(1, $numDays);
    return $start->modify('+' . ($days - 1) . ' days')->format('F d, Y');
}

function formatDateTime(?string $dateTime): string
{
    $trimmed = trim((string) $dateTime);
    if ($trimmed === '') {
        return '—';
    }

    try {
        return (new DateTimeImmutable($trimmed))->format('M d, Y h:i A');
    } catch (Exception) {
        return $trimmed;
    }
}

function computeBalanceDeadline(?string $startDate): ?string
{
    $trimmed = trim((string) $startDate);
    if ($trimmed === '') {
        return null;
    }

    $start = DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed);
    if ($start === false) {
        return null;
    }

    $today = new DateTimeImmutable('today');
    $ideal = $start->modify('-30 days');

    if ($ideal > $today) {
        return $ideal->setTime(23, 59, 59)->format('Y-m-d H:i:s');
    }

    $weekOut  = $today->modify('+7 days');
    $eve      = $start->modify('-1 day');
    $fallback = ($weekOut <= $eve) ? $weekOut : $eve;

    if ($fallback < $today) {
        $fallback = $today;
    }

    return $fallback->setTime(23, 59, 59)->format('Y-m-d H:i:s');
}

function describeCancellationPolicy(?string $startDate): array
{
    $trimmed = trim((string) $startDate);
    if ($trimmed === '') {
        return [
            'days_until' => null,
            'tier'       => 'unknown',
            'note'       => 'check the scheduled departure date for refund eligibility.',
        ];
    }

    $start = DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed);
    if ($start === false) {
        return [
            'days_until' => null,
            'tier'       => 'unknown',
            'note'       => 'check the scheduled departure date for refund eligibility.',
        ];
    }

    $today     = new DateTimeImmutable('today');
    $daysUntil = (int) $today->diff($start)->format('%r%a');

    if ($daysUntil >= 7) {
        return [
            'days_until' => $daysUntil,
            'tier'       => 'partial_refund',
            'note'       => 'eligible for a partial refund (7+ days before departure; processed within 7–14 business days after approval).',
        ];
    }

    if ($daysUntil >= 0) {
        return [
            'days_until' => $daysUntil,
            'tier'       => 'fee_applies',
            'note'       => 'within 6 days of departure, so a cancellation fee may apply (approved refunds take 7–14 business days).',
        ];
    }

    return [
        'days_until' => $daysUntil,
        'tier'       => 'departed',
        'note'       => 'departure date has already passed.',
    ];
}

function cleanupUploadedProofFiles(array $paths): void
{
    $uploadsRoot = realpath(__DIR__ . '/../assets/images/uploads');
    if ($uploadsRoot === false || !is_dir($uploadsRoot)) {
        return;
    }

    $prefix = $uploadsRoot . DIRECTORY_SEPARATOR;

    foreach (array_unique($paths) as $rawPath) {
        $normalized = str_replace('\\', '/', trim((string) $rawPath));
        if ($normalized === '' || !str_starts_with($normalized, '../assets/images/uploads/')) {
            continue;
        }

        $resolved = realpath(__DIR__ . '/' . $normalized);
        if ($resolved !== false && is_file($resolved) && str_starts_with($resolved, $prefix)) {
            @unlink($resolved);
        }
    }
}

function paymentStatusBadgeClass(string $status): string
{
    return match ($status) {
        'Received'           => 'payment-badge-received',
        'Partially Refunded' => 'payment-badge-partial-refund',
        'Refunded'           => 'payment-badge-refunded',
        'Cancelled'          => 'payment-badge-cancelled',
        default              => 'payment-badge-confirming',
    };
}

$rawId      = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$booking_id = ($rawId !== false && $rawId !== null && $rawId > 0) ? $rawId : 0;
$notFound   = ($booking_id === 0);

$booking    = null;
$payments   = [];
$loadError  = '';
$formErrors = [];

try {
    if (!$notFound) {
        $stmt = $pdo->prepare("
            SELECT
                b.booking_id,
                b.package_inquiry_id,
                b.admin_id,
                b.remaining_balance,
                b.payment_deadline,
                b.booking_status,
                b.booking_date,
                pi.num_travelers,
                pi.total_price,
                pi.schedule_id,
                c.full_name,
                c.email,
                c.phone,
                c.age,
                p.package_title,
                p.num_days,
                ps.start_date,
                ps.booked_slots,
                ps.max_slots
            FROM bookings b
            JOIN package_inquiries pi ON pi.package_inquiry_id = b.package_inquiry_id
            JOIN clients c            ON c.client_id           = pi.client_id
            JOIN packages p           ON p.package_id          = pi.package_id
            JOIN package_schedules ps ON ps.schedule_id        = pi.schedule_id
            WHERE b.booking_id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $booking_id]);
        $row = $stmt->fetch();

        if (!$row) {
            $notFound = true;
        } else {
            $booking = $row;

            $payStmt = $pdo->prepare("
                SELECT
                    payment_id,
                    booking_id,
                    verified_by,
                    payment_type,
                    payment_option,
                    amount_paid,
                    reference_number,
                    proof_image_path,
                    payment_status,
                    submitted_at,
                    verified_at,
                    refund_amount,
                    refund_reference,
                    refund_reason,
                    refunded_by,
                    refunded_at
                FROM payments
                WHERE booking_id = :id
                ORDER BY submitted_at ASC, payment_id ASC
            ");
            $payStmt->execute([':id' => $booking_id]);

            $runningBalance = (float) $booking['total_price'];
            foreach ($payStmt->fetchAll() as $pRow) {
                $amountPaid = (float) $pRow['amount_paid'];
                if (in_array($pRow['payment_status'], ['Received', 'Partially Refunded', 'Refunded'], true)) {
                    $runningBalance = max(0.0, $runningBalance - $amountPaid);
                }

                $pRow['balance_after'] = $runningBalance;
                $payments[]            = $pRow;
            }
        }
    }
} catch (PDOException $e) {
    error_log('Booking view query failed: ' . $e->getMessage());
    $loadError = 'Could not load booking details right now. Please try again.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = (string) ($_POST['csrf_token'] ?? '');
    $postAction  = trim((string) ($_POST['action'] ?? ''));

    if (!hash_equals($csrfToken, $postedToken)) {
        http_response_code(403);
        $formErrors[] = 'Invalid or expired form token. Please refresh the page and try again.';
    } elseif ($postAction === 'mark_received' && $loadError === '') {
        $postBookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
        $postBookingId = ($postBookingId !== false && $postBookingId !== null && $postBookingId > 0)
            ? $postBookingId
            : 0;

        $postPaymentId = filter_input(INPUT_POST, 'payment_id', FILTER_VALIDATE_INT);
        $postPaymentId = ($postPaymentId !== false && $postPaymentId !== null && $postPaymentId > 0)
            ? $postPaymentId
            : 0;

        if ($notFound || !$booking || $postBookingId !== $booking_id || $booking_id <= 0 || $postPaymentId <= 0) {
            $formErrors[] = 'Invalid booking or payment target for this request.';
        } else {
            $adminId = (int) $_SESSION['admin_id'];

            try {
                $pdo->beginTransaction();

                $lockBookingStmt = $pdo->prepare("
                    SELECT
                        b.booking_id,
                        b.booking_status,
                        pi.total_price,
                        ps.start_date
                    FROM bookings b
                    JOIN package_inquiries pi ON pi.package_inquiry_id = b.package_inquiry_id
                    JOIN package_schedules ps ON ps.schedule_id        = pi.schedule_id
                    WHERE b.booking_id = :booking_id
                    FOR UPDATE
                ");
                $lockBookingStmt->execute([':booking_id' => $booking_id]);
                $lockedBooking = $lockBookingStmt->fetch();

                if (!$lockedBooking) {
                    $pdo->rollBack();
                    $formErrors[] = 'Booking not found or already deleted.';
                } elseif (in_array((string) $lockedBooking['booking_status'], ['Cancelled', 'Completed'], true)) {
                    $pdo->rollBack();
                    $formErrors[] = 'Cannot verify payments for a booking that is already ' . $lockedBooking['booking_status'] . '.';
                } else {
                    $lockPayStmt = $pdo->prepare("
                        SELECT payment_id, payment_type, payment_option, reference_number, amount_paid, payment_status
                        FROM payments
                        WHERE payment_id = :payment_id AND booking_id = :booking_id
                        FOR UPDATE
                    ");
                    $lockPayStmt->execute([
                        ':payment_id' => $postPaymentId,
                        ':booking_id' => $booking_id,
                    ]);
                    $lockedPayment = $lockPayStmt->fetch();

                    if (!$lockedPayment) {
                        $pdo->rollBack();
                        $formErrors[] = 'Payment record not found for this booking.';
                    } elseif ($lockedPayment['payment_status'] === 'Received') {
                        $pdo->rollBack();
                        $formErrors[] = formatPaymentCode($postPaymentId) . ' has already been marked as Received.';
                    } elseif ($lockedPayment['payment_status'] === 'Cancelled') {
                        $pdo->rollBack();
                        $formErrors[] = formatPaymentCode($postPaymentId) . ' is cancelled and cannot be marked as Received.';
                    } else {
                        $updPayStmt = $pdo->prepare("
                            UPDATE payments
                            SET
                                payment_status = 'Received',
                                verified_by    = :admin_id,
                                verified_at    = NOW()
                            WHERE payment_id = :payment_id AND booking_id = :booking_id
                        ");
                        $updPayStmt->execute([
                            ':admin_id'   => $adminId,
                            ':payment_id' => $postPaymentId,
                            ':booking_id' => $booking_id,
                        ]);

                        $sumStmt = $pdo->prepare("
                            SELECT COALESCE(SUM(amount_paid), 0)
                            FROM payments
                            WHERE booking_id = :booking_id AND payment_status = 'Received'
                        ");
                        $sumStmt->execute([':booking_id' => $booking_id]);

                        $totalPriceCents = (int) round(((float) $lockedBooking['total_price']) * 100);
                        $receivedCents   = (int) round(((float) $sumStmt->fetchColumn()) * 100);
                        $remainingCents  = max(0, $totalPriceCents - $receivedCents);

                        $newBalance = number_format($remainingCents / 100, 2, '.', '');
                        $newStatus  = ($remainingCents === 0) ? 'Completed' : 'Confirmed';
                        $wasPending  = ((string) $lockedBooking['booking_status'] === 'Pending Payment');
                        $newDeadline = null;

                        if ($newStatus === 'Completed') {
                            $updBookingStmt = $pdo->prepare("
                                UPDATE bookings
                                SET
                                    remaining_balance = :remaining_balance,
                                    booking_status    = :booking_status,
                                    payment_deadline  = NULL,
                                    admin_id          = COALESCE(admin_id, :admin_id)
                                WHERE booking_id = :booking_id
                            ");
                            $updParams = [
                                ':remaining_balance' => $newBalance,
                                ':booking_status'    => $newStatus,
                                ':admin_id'          => $adminId,
                                ':booking_id'        => $booking_id,
                            ];
                        } elseif ($wasPending) {
                            $newDeadline = computeBalanceDeadline($lockedBooking['start_date']);
                            $updBookingStmt = $pdo->prepare("
                                UPDATE bookings
                                SET
                                    remaining_balance = :remaining_balance,
                                    booking_status    = :booking_status,
                                    payment_deadline  = :payment_deadline,
                                    admin_id          = COALESCE(admin_id, :admin_id)
                                WHERE booking_id = :booking_id
                            ");
                            $updParams = [
                                ':remaining_balance' => $newBalance,
                                ':booking_status'    => $newStatus,
                                ':payment_deadline'  => $newDeadline,
                                ':admin_id'          => $adminId,
                                ':booking_id'        => $booking_id,
                            ];
                        } else {
                            $updBookingStmt = $pdo->prepare("
                                UPDATE bookings
                                SET
                                    remaining_balance = :remaining_balance,
                                    booking_status    = :booking_status,
                                    admin_id          = COALESCE(admin_id, :admin_id)
                                WHERE booking_id = :booking_id
                            ");
                            $updParams = [
                                ':remaining_balance' => $newBalance,
                                ':booking_status'    => $newStatus,
                                ':admin_id'          => $adminId,
                                ':booking_id'        => $booking_id,
                            ];
                        }

                        $updBookingStmt->execute($updParams);

                        $pdo->commit();

                        $payCode          = formatPaymentCode($postPaymentId);
                        $bookingCode      = formatBookingCode($booking_id);
                        $deadlineNote     = ($newDeadline !== null)
                            ? ' Balance deadline set to ' . formatDateTime($newDeadline) . '.'
                            : '';

                        $clientName       = (string) $booking['full_name'];
                        $clientEmail      = (string) $booking['email'];
                        $packageTitle     = (string) $booking['package_title'];
                        $departureDisplay = formatSingleDate($lockedBooking['start_date'] ?? null);
                        $returnDisplay    = computeReturnDate($lockedBooking['start_date'] ?? null, (int) $booking['num_days']);
                        $payType          = trim((string) ($lockedPayment['payment_type'] ?? ''));
                        $payOption        = trim((string) ($lockedPayment['payment_option'] ?? ''));
                        $payRef           = trim((string) ($lockedPayment['reference_number'] ?? ''));
                        $amountDisplay    = formatPhp($lockedPayment['amount_paid']);
                        $balanceDisplay   = ($newStatus === 'Completed') ? 'Php 0' : formatPhp($newBalance);

                        $activeDeadlineSql = ($newStatus === 'Completed')
                            ? null
                            : ($newDeadline ?? ($booking['payment_deadline'] ?? null));
                        $deadlineDisplay   = ($activeDeadlineSql !== null && trim((string) $activeDeadlineSql) !== '')
                            ? formatDateTime((string) $activeDeadlineSql)
                            : '';

                        $safeName     = htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8');
                        $safeBooking  = htmlspecialchars($bookingCode, ENT_QUOTES, 'UTF-8');
                        $safePayCode  = htmlspecialchars($payCode, ENT_QUOTES, 'UTF-8');
                        $safePackage  = htmlspecialchars($packageTitle, ENT_QUOTES, 'UTF-8');
                        $safeDates    = htmlspecialchars("{$departureDisplay} to {$returnDisplay}", ENT_QUOTES, 'UTF-8');
                        $safeType     = htmlspecialchars($payType !== '' ? $payType : '—', ENT_QUOTES, 'UTF-8');
                        $safeOption   = htmlspecialchars($payOption !== '' ? $payOption : '—', ENT_QUOTES, 'UTF-8');
                        $safeRef      = htmlspecialchars($payRef !== '' ? $payRef : '—', ENT_QUOTES, 'UTF-8');
                        $safeAmount   = htmlspecialchars($amountDisplay, ENT_QUOTES, 'UTF-8');
                        $safeBalance  = htmlspecialchars($balanceDisplay, ENT_QUOTES, 'UTF-8');
                        $safeStatus   = htmlspecialchars($newStatus, ENT_QUOTES, 'UTF-8');

                        $deadlineRowHtml = '';
                        $deadlineLineTxt = '';
                        $closingHtml     = '<p style="margin:0; font-size:13px; color:#16653E;"><strong>Your booking is now fully paid and Completed.</strong> We look forward to hosting your trip!</p>';
                        $closingTxt      = "\nYour booking is now fully paid and Completed. We look forward to hosting your trip!\n";

                        if ($newStatus !== 'Completed') {
                            if ($deadlineDisplay !== '') {
                                $safeDeadline    = htmlspecialchars($deadlineDisplay, ENT_QUOTES, 'UTF-8');
                                $deadlineRowHtml = "<tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Balance Deadline</td><td style=\"padding:8px 14px; color:#B42318; font-weight:700; border-top:1px solid #E2E8F0;\">{$safeDeadline}</td></tr>";
                                $deadlineLineTxt = "Balance Deadline: {$deadlineDisplay}\n";
                                $closingHtml     = "<p style=\"margin:0; font-size:13px; color:#475569;\">Please settle your remaining balance of <strong>{$safeBalance}</strong> on or before <strong>{$safeDeadline}</strong>.</p>";
                                $closingTxt      = "\nPlease settle your remaining balance of {$balanceDisplay} on or before {$deadlineDisplay}.\n";
                            } else {
                                $closingHtml     = "<p style=\"margin:0; font-size:13px; color:#475569;\">Your remaining balance is <strong>{$safeBalance}</strong>. We will notify you of any upcoming payment reminders.</p>";
                                $closingTxt      = "\nYour remaining balance is {$balanceDisplay}.\n";
                            }
                        }

                        $bodyHtml = "
                            <p style=\"margin:0 0 14px;\">Hi {$safeName},</p>
                            <p style=\"margin:0 0 14px;\">We have verified and received your payment (<strong>{$safePayCode}</strong>) for booking <strong>{$safeBooking}</strong>. Here is your payment receipt:</p>
                            <table role=\"presentation\" width=\"100%\" cellspacing=\"0\" cellpadding=\"0\" style=\"margin:0 0 16px; border:1px solid #E2E8F0; border-radius:6px; background-color:#F8FAFC; font-size:13px;\">
                                <tr><td style=\"padding:8px 14px; color:#64748B; width:40%;\">Booking ID</td><td style=\"padding:8px 14px; color:#173B61; font-weight:700;\">{$safeBooking}</td></tr>
                                <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Payment ID</td><td style=\"padding:8px 14px; color:#1E293B; border-top:1px solid #E2E8F0;\">{$safePayCode}</td></tr>
                                <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Package</td><td style=\"padding:8px 14px; color:#1E293B; border-top:1px solid #E2E8F0;\">{$safePackage}</td></tr>
                                <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Travel Dates</td><td style=\"padding:8px 14px; color:#1E293B; border-top:1px solid #E2E8F0;\">{$safeDates}</td></tr>
                                <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Payment Type / Option</td><td style=\"padding:8px 14px; color:#1E293B; border-top:1px solid #E2E8F0;\">{$safeType} ({$safeOption})</td></tr>
                                <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Reference No.</td><td style=\"padding:8px 14px; color:#1E293B; border-top:1px solid #E2E8F0;\">{$safeRef}</td></tr>
                                <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Amount Received</td><td style=\"padding:8px 14px; color:#16653E; font-weight:700; border-top:1px solid #E2E8F0;\">{$safeAmount}</td></tr>
                                <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Remaining Balance</td><td style=\"padding:8px 14px; color:#173B61; font-weight:700; border-top:1px solid #E2E8F0;\">{$safeBalance}</td></tr>
                                <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Booking Status</td><td style=\"padding:8px 14px; color:#1E293B; font-weight:700; border-top:1px solid #E2E8F0;\">{$safeStatus}</td></tr>
                                {$deadlineRowHtml}
                            </table>
                            {$closingHtml}
                        ";

                        $textBody = "Hi {$clientName},\n\n"
                            . "We have verified and received your payment ({$payCode}) for booking {$bookingCode}.\n\n"
                            . "Booking ID: {$bookingCode}\n"
                            . "Payment ID: {$payCode}\n"
                            . "Package: {$packageTitle}\n"
                            . "Travel Dates: {$departureDisplay} to {$returnDisplay}\n"
                            . "Payment Type / Option: " . ($payType !== '' ? $payType : '—') . " (" . ($payOption !== '' ? $payOption : '—') . ")\n"
                            . "Reference No.: " . ($payRef !== '' ? $payRef : '—') . "\n"
                            . "Amount Received: {$amountDisplay}\n"
                            . "Remaining Balance: {$balanceDisplay}\n"
                            . "Booking Status: {$newStatus}\n"
                            . $deadlineLineTxt
                            . $closingTxt;

                        $htmlBody = buildTeyvatEmailHtml('PAYMENT RECEIPT', "Payment {$payCode} Received", $bodyHtml);
                        $mailRes  = sendAgencyEmail(
                            $clientEmail,
                            $clientName,
                            "Payment Receipt: {$payCode} for Booking {$bookingCode} - Teyvat Travel Services",
                            $htmlBody,
                            $textBody
                        );

                        $baseMsg = ($newStatus === 'Completed')
                            ? "{$payCode} marked as Received. Booking is now fully paid and Completed."
                            : "{$payCode} marked as Received. Booking status is Confirmed (remaining balance: {$balanceDisplay}).{$deadlineNote}";

                        if ($mailRes['sent'] && $mailRes['mode'] === 'log') {
                            $_SESSION['booking_flash'] = [
                                'type'    => 'success',
                                'message' => "{$baseMsg} (Receipt logged to logs/mail.log.)",
                            ];
                        } elseif ($mailRes['sent']) {
                            $_SESSION['booking_flash'] = [
                                'type'    => 'success',
                                'message' => "{$baseMsg} Receipt emailed to {$clientEmail}.",
                            ];
                        } else {
                            $_SESSION['booking_flash'] = [
                                'type'    => 'warning',
                                'message' => "{$baseMsg} However, the receipt email could not be sent: {$mailRes['error']}",
                            ];
                        }

                        header("Location: booking-management-view.php?id={$booking_id}");
                        exit;
                    }
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Mark payment received failed: ' . $e->getMessage());
                $formErrors[] = 'Could not verify this payment right now. Please try again.';
            }
        }
    } elseif ($postAction === 'cancel_booking' && $loadError === '') {
        $postBookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
        $postBookingId = ($postBookingId !== false && $postBookingId !== null && $postBookingId > 0)
            ? $postBookingId
            : 0;

        if ($notFound || !$booking || $postBookingId !== $booking_id || $booking_id <= 0) {
            $formErrors[] = 'Invalid booking target for cancellation.';
        } else {
            $adminId = (int) $_SESSION['admin_id'];

            try {
                $pdo->beginTransaction();

                $lockBookingStmt = $pdo->prepare("
                    SELECT
                        b.booking_id,
                        b.booking_status,
                        pi.schedule_id,
                        pi.num_travelers,
                        ps.start_date
                    FROM bookings b
                    JOIN package_inquiries pi ON pi.package_inquiry_id = b.package_inquiry_id
                    JOIN package_schedules ps ON ps.schedule_id        = pi.schedule_id
                    WHERE b.booking_id = :booking_id
                    FOR UPDATE
                ");
                $lockBookingStmt->execute([':booking_id' => $booking_id]);
                $lockedBooking = $lockBookingStmt->fetch();

                if (!$lockedBooking) {
                    $pdo->rollBack();
                    $formErrors[] = 'Booking not found or already deleted.';
                } else {
                    $policy = describeCancellationPolicy($lockedBooking['start_date']);

                    if ((string) $lockedBooking['booking_status'] === 'Cancelled') {
                        $pdo->rollBack();
                        $formErrors[] = 'This booking is already cancelled.';
                    } elseif (
                        (string) $lockedBooking['booking_status'] === 'Completed'
                        && ($policy['days_until'] === null || $policy['days_until'] < 0)
                    ) {
                        $pdo->rollBack();
                        $formErrors[] = 'Completed bookings cannot be cancelled after the departure date has passed.';
                    } else {
                        $scheduleId   = (int) $lockedBooking['schedule_id'];
                        $numTravelers = max(0, (int) $lockedBooking['num_travelers']);
                        $released     = 0;

                        $lockSchedStmt = $pdo->prepare("
                            SELECT max_slots, booked_slots
                            FROM package_schedules
                            WHERE schedule_id = :schedule_id
                            FOR UPDATE
                        ");
                        $lockSchedStmt->execute([':schedule_id' => $scheduleId]);
                        $lockedSched = $lockSchedStmt->fetch();

                        if ($lockedSched) {
                            $maxSlots    = (int) $lockedSched['max_slots'];
                            $oldBooked   = (int) $lockedSched['booked_slots'];
                            $newBooked   = max(0, $oldBooked - $numTravelers);
                            $released    = $oldBooked - $newBooked;
                            $schedStatus = ($newBooked >= $maxSlots) ? 'Full' : 'Open';

                            $updSchedStmt = $pdo->prepare("
                                UPDATE package_schedules
                                SET booked_slots = :booked_slots, status = :status
                                WHERE schedule_id = :schedule_id
                            ");
                            $updSchedStmt->execute([
                                ':booked_slots' => $newBooked,
                                ':status'       => $schedStatus,
                                ':schedule_id'  => $scheduleId,
                            ]);
                        }

                        $updBookingStmt = $pdo->prepare("
                            UPDATE bookings
                            SET
                                booking_status    = 'Cancelled',
                                remaining_balance = 0.00,
                                payment_deadline  = NULL,
                                admin_id          = COALESCE(admin_id, :admin_id)
                            WHERE booking_id = :booking_id
                        ");
                        $updBookingStmt->execute([
                            ':admin_id'   => $adminId,
                            ':booking_id' => $booking_id,
                        ]);

                        $updPayStmt = $pdo->prepare("
                            UPDATE payments
                            SET payment_status = 'Cancelled'
                            WHERE booking_id = :booking_id
                              AND payment_status IN ('Pending Payment', 'Confirming')
                        ");
                        $updPayStmt->execute([':booking_id' => $booking_id]);
                        $cancelledPayments = $updPayStmt->rowCount();

                        $recStmt = $pdo->prepare("
                            SELECT COUNT(*) AS received_count, COALESCE(SUM(amount_paid), 0) AS received_total
                            FROM payments
                            WHERE booking_id = :booking_id AND payment_status = 'Received'
                        ");
                        $recStmt->execute([':booking_id' => $booking_id]);
                        $recRow        = $recStmt->fetch();
                        $receivedCount = (int) ($recRow['received_count'] ?? 0);
                        $receivedTotal = (float) ($recRow['received_total'] ?? 0);

                        $pdo->commit();

                        $bookingCode = formatBookingCode($booking_id);
                        $slotNoun    = $released === 1 ? 'slot' : 'slots';
                        $payNote     = '';
                        if ($cancelledPayments > 0) {
                            $payNoun = $cancelledPayments === 1 ? 'unverified payment' : 'unverified payments';
                            $payNote = " {$cancelledPayments} {$payNoun} marked Cancelled.";
                        }
                        $refundNote = '';
                        if ($receivedCount > 0) {
                            $recNoun    = $receivedCount === 1 ? 'payment' : 'payments';
                            $refundNote = " {$receivedCount} Received {$recNoun} (" . formatPhp($receivedTotal) . ") kept for refund review — {$policy['note']}";
                        }

                        $clientName       = (string) $booking['full_name'];
                        $clientEmail      = (string) $booking['email'];
                        $packageTitle     = (string) $booking['package_title'];
                        $departureDisplay = formatSingleDate($lockedBooking['start_date'] ?? null);
                        $returnDisplay    = computeReturnDate($lockedBooking['start_date'] ?? null, (int) $booking['num_days']);

                        $safeName    = htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8');
                        $safeBooking = htmlspecialchars($bookingCode, ENT_QUOTES, 'UTF-8');
                        $safePackage = htmlspecialchars($packageTitle, ENT_QUOTES, 'UTF-8');
                        $safeDates   = htmlspecialchars("{$departureDisplay} to {$returnDisplay}", ENT_QUOTES, 'UTF-8');

                        if ($receivedCount > 0) {
                            $recTotalDisplay = formatPhp($receivedTotal);
                            $safeRecTotal    = htmlspecialchars($recTotalDisplay, ENT_QUOTES, 'UTF-8');
                            $safePolicyNote  = htmlspecialchars(ucfirst($policy['note']), ENT_QUOTES, 'UTF-8');
                            $refundEmailHtml = "<div style=\"margin:0 0 14px; padding:12px 14px; background-color:#FFF6DD; border-left:4px solid #D97706; border-radius:4px; font-size:13px; color:#7A5200;\"><strong>Refund Review:</strong> Your verified payments totaling <strong>{$safeRecTotal}</strong> are being reviewed for refund processing. {$safePolicyNote}</div>";
                            $refundEmailTxt  = "\nRefund Review:\nYour verified payments totaling {$recTotalDisplay} are being reviewed for refund processing. " . ucfirst($policy['note']) . "\n";
                        } else {
                            $unverifiedLine  = ($cancelledPayments > 0)
                                ? ' Any unverified payment submissions have been marked as Cancelled.'
                                : '';
                            $refundEmailHtml = "<p style=\"margin:0 0 14px; font-size:13px; color:#475569;\">No verified payments were received for this booking, so no refund is due.{$unverifiedLine}</p>";
                            $refundEmailTxt  = "\nNo verified payments were received for this booking, so no refund is due.{$unverifiedLine}\n";
                        }

                        $bodyHtml = "
                            <p style=\"margin:0 0 14px;\">Hi {$safeName},</p>
                            <p style=\"margin:0 0 14px;\">This email confirms that your booking <strong>{$safeBooking}</strong> has been <strong>cancelled</strong> and your reserved travel slots have been released.</p>
                            <table role=\"presentation\" width=\"100%\" cellspacing=\"0\" cellpadding=\"0\" style=\"margin:0 0 16px; border:1px solid #E2E8F0; border-radius:6px; background-color:#F8FAFC; font-size:13px;\">
                                <tr><td style=\"padding:8px 14px; color:#64748B; width:40%;\">Booking ID</td><td style=\"padding:8px 14px; color:#173B61; font-weight:700;\">{$safeBooking}</td></tr>
                                <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Package</td><td style=\"padding:8px 14px; color:#1E293B; border-top:1px solid #E2E8F0;\">{$safePackage}</td></tr>
                                <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Travel Dates</td><td style=\"padding:8px 14px; color:#1E293B; border-top:1px solid #E2E8F0;\">{$safeDates}</td></tr>
                                <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Booking Status</td><td style=\"padding:8px 14px; color:#B42318; font-weight:700; border-top:1px solid #E2E8F0;\">Cancelled</td></tr>
                            </table>
                            {$refundEmailHtml}
                            <p style=\"margin:0; font-size:13px; color:#475569;\">If you have any questions or would like to rebook for another date, simply reply to this email.</p>
                        ";

                        $textBody = "Hi {$clientName},\n\n"
                            . "This email confirms that your booking {$bookingCode} has been cancelled and your reserved travel slots have been released.\n\n"
                            . "Booking ID: {$bookingCode}\n"
                            . "Package: {$packageTitle}\n"
                            . "Travel Dates: {$departureDisplay} to {$returnDisplay}\n"
                            . "Booking Status: Cancelled\n"
                            . $refundEmailTxt
                            . "\nIf you have any questions or would like to rebook for another date, simply reply to this email.\n";

                        $htmlBody = buildTeyvatEmailHtml('BOOKING CANCELLATION', "Booking {$bookingCode} Cancelled", $bodyHtml);
                        $mailRes  = sendAgencyEmail(
                            $clientEmail,
                            $clientName,
                            "Booking Cancelled: {$bookingCode} ({$packageTitle}) - Teyvat Travel Services",
                            $htmlBody,
                            $textBody
                        );

                        $baseMsg = "Booking {$bookingCode} cancelled.{$payNote} {$released} schedule {$slotNoun} released.{$refundNote}";

                        if ($mailRes['sent'] && $mailRes['mode'] === 'log') {
                            $_SESSION['booking_flash'] = [
                                'type'    => 'success',
                                'message' => "{$baseMsg} (Cancellation email logged to logs/mail.log.)",
                            ];
                        } elseif ($mailRes['sent']) {
                            $_SESSION['booking_flash'] = [
                                'type'    => 'success',
                                'message' => "{$baseMsg} Cancellation notice emailed to {$clientEmail}.",
                            ];
                        } else {
                            $_SESSION['booking_flash'] = [
                                'type'    => 'warning',
                                'message' => "{$baseMsg} However, the cancellation email could not be sent: {$mailRes['error']}",
                            ];
                        }

                        header("Location: booking-management-view.php?id={$booking_id}");
                        exit;
                    }
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Cancel booking failed: ' . $e->getMessage());
                $formErrors[] = 'Could not cancel this booking right now. Please try again.';
            }
        }
    } elseif ($postAction === 'delete_booking' && $loadError === '') {
        $postBookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
        $postBookingId = ($postBookingId !== false && $postBookingId !== null && $postBookingId > 0)
            ? $postBookingId
            : 0;

        if ($notFound || !$booking || $postBookingId !== $booking_id || $booking_id <= 0) {
            $formErrors[] = 'Invalid booking target for deletion.';
        } else {
            $proofFilesToDelete = [];

            try {
                $pdo->beginTransaction();

                $lockBookingStmt = $pdo->prepare("
                    SELECT booking_id, booking_status
                    FROM bookings
                    WHERE booking_id = :booking_id
                    FOR UPDATE
                ");
                $lockBookingStmt->execute([':booking_id' => $booking_id]);
                $lockedBooking = $lockBookingStmt->fetch();

                if (!$lockedBooking) {
                    $pdo->rollBack();
                    $formErrors[] = 'Booking not found or already deleted.';
                } elseif (!in_array((string) $lockedBooking['booking_status'], ['Completed', 'Cancelled'], true)) {
                    $pdo->rollBack();
                    $formErrors[] = 'Only Completed or Cancelled bookings can be deleted. Cancel this booking first so its schedule slots are released.';
                } else {
                    $proofStmt = $pdo->prepare("
                        SELECT proof_image_path
                        FROM payments
                        WHERE booking_id = :booking_id
                    ");
                    $proofStmt->execute([':booking_id' => $booking_id]);

                    $paymentPaths = $proofStmt->fetchAll(PDO::FETCH_COLUMN);
                    $paymentCount = count($paymentPaths);
                    foreach ($paymentPaths as $proofPath) {
                        $trimmed = trim((string) ($proofPath ?? ''));
                        if ($trimmed !== '') {
                            $proofFilesToDelete[] = $trimmed;
                        }
                    }

                    $delStmt = $pdo->prepare("
                        DELETE FROM bookings
                        WHERE booking_id = :booking_id
                    ");
                    $delStmt->execute([':booking_id' => $booking_id]);

                    $pdo->commit();

                    if (!empty($proofFilesToDelete)) {
                        cleanupUploadedProofFiles($proofFilesToDelete);
                    }

                    $bookingCode = formatBookingCode($booking_id);
                    $payNote     = '';
                    if ($paymentCount > 0) {
                        $payNoun = $paymentCount === 1 ? 'payment record' : 'payment records';
                        $payNote = " and {$paymentCount} {$payNoun}";
                    }

                    $_SESSION['booking_flash'] = [
                        'type'    => 'success',
                        'message' => "Booking {$bookingCode}{$payNote} deleted.",
                    ];

                    header('Location: booking-management.php');
                    exit;
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                if (isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1451) {
                    $formErrors[] = 'Cannot delete this booking because it is still referenced by related records.';
                } else {
                    error_log('Delete booking failed: ' . $e->getMessage());
                    $formErrors[] = 'Could not delete this booking record right now. Please try again.';
                }
            }
        }
    } elseif ($postAction === 'record_refund' && $loadError === '') {
        $postBookingId = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
        $postBookingId = ($postBookingId !== false && $postBookingId !== null && $postBookingId > 0)
            ? $postBookingId
            : 0;

        $postPaymentId = filter_input(INPUT_POST, 'payment_id', FILTER_VALIDATE_INT);
        $postPaymentId = ($postPaymentId !== false && $postPaymentId !== null && $postPaymentId > 0)
            ? $postPaymentId
            : 0;

        $rawRefundAmount = trim((string) ($_POST['refund_amount'] ?? ''));
        $refundReason    = trim((string) ($_POST['refund_reason'] ?? ''));

        if ($notFound || !$booking || $postBookingId !== $booking_id || $booking_id <= 0 || $postPaymentId <= 0) {
            $formErrors[] = 'Invalid booking or payment target for this refund.';
        } else {
            if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $rawRefundAmount)) {
                $formErrors[] = 'Refund amount must be a valid positive number (up to 2 decimal places).';
            } else {
                $refundCents = (int) round(((float) $rawRefundAmount) * 100);
                if ($refundCents <= 0) {
                    $formErrors[] = 'Refund amount must be greater than Php 0.';
                }
            }

            if (mb_strlen($refundReason, 'UTF-8') > 255) {
                $formErrors[] = 'Refund reason / notes must be 255 characters or fewer.';
            }

            if (empty($formErrors)) {
                $adminId = (int) $_SESSION['admin_id'];

                try {
                    $pdo->beginTransaction();

                    $lockBookingStmt = $pdo->prepare("
                        SELECT booking_id, booking_status
                        FROM bookings
                        WHERE booking_id = :booking_id
                        FOR UPDATE
                    ");
                    $lockBookingStmt->execute([':booking_id' => $booking_id]);
                    $lockedBooking = $lockBookingStmt->fetch();

                    if (!$lockedBooking) {
                        $pdo->rollBack();
                        $formErrors[] = 'Booking not found or already deleted.';
                    } elseif ((string) $lockedBooking['booking_status'] !== 'Cancelled') {
                        $pdo->rollBack();
                        $formErrors[] = 'Cancel the booking first before recording a refund.';
                    } else {
                        $lockPayStmt = $pdo->prepare("
                            SELECT payment_id, payment_option, amount_paid, payment_status
                            FROM payments
                            WHERE payment_id = :payment_id AND booking_id = :booking_id
                            FOR UPDATE
                        ");
                        $lockPayStmt->execute([
                            ':payment_id' => $postPaymentId,
                            ':booking_id' => $booking_id,
                        ]);
                        $lockedPayment = $lockPayStmt->fetch();

                        if (!$lockedPayment) {
                            $pdo->rollBack();
                            $formErrors[] = 'Payment record not found for this booking.';
                        } elseif ((string) $lockedPayment['payment_status'] !== 'Received') {
                            $pdo->rollBack();
                            $payCode = formatPaymentCode($postPaymentId);
                            if (in_array((string) $lockedPayment['payment_status'], ['Partially Refunded', 'Refunded'], true)) {
                                $formErrors[] = "A refund has already been recorded for {$payCode}.";
                            } else {
                                $formErrors[] = "Only Received payments can be refunded ({$payCode} is {$lockedPayment['payment_status']}).";
                            }
                        } else {
                            $amountPaidCents = (int) round(((float) $lockedPayment['amount_paid']) * 100);

                            if ($refundCents > $amountPaidCents) {
                                $pdo->rollBack();
                                $formErrors[] = 'Refund amount cannot exceed the payment amount of ' . formatPhp($lockedPayment['amount_paid']) . '.';
                            } else {
                                $newPayStatus    = ($refundCents === $amountPaidCents) ? 'Refunded' : 'Partially Refunded';
                                $refundFormatted = number_format($refundCents / 100, 2, '.', '');
                                $retainedCents   = max(0, $amountPaidCents - $refundCents);

                                $nowDb         = $pdo->query('SELECT NOW()')->fetchColumn();
                                $refundedAt    = is_string($nowDb) && $nowDb !== ''
                                    ? new DateTimeImmutable($nowDb)
                                    : new DateTimeImmutable('now');
                                $refundRef     = generateRefundReference($postPaymentId, $refundedAt);
                                $refundedAtSql = $refundedAt->format('Y-m-d H:i:s');

                                $updPayStmt = $pdo->prepare("
                                    UPDATE payments
                                    SET
                                        payment_status   = :payment_status,
                                        refund_amount    = :refund_amount,
                                        refund_reference = :refund_reference,
                                        refund_reason    = :refund_reason,
                                        refunded_by      = :admin_id,
                                        refunded_at      = :refunded_at
                                    WHERE payment_id = :payment_id AND booking_id = :booking_id
                                ");
                                $updPayStmt->execute([
                                    ':payment_status'   => $newPayStatus,
                                    ':refund_amount'    => $refundFormatted,
                                    ':refund_reference' => $refundRef,
                                    ':refund_reason'    => ($refundReason !== '') ? $refundReason : null,
                                    ':admin_id'         => $adminId,
                                    ':refunded_at'      => $refundedAtSql,
                                    ':payment_id'       => $postPaymentId,
                                    ':booking_id'       => $booking_id,
                                ]);

                                $pdo->commit();

                                $payCode         = formatPaymentCode($postPaymentId);
                                $bookingCode     = formatBookingCode($booking_id);
                                $refundDisplay   = formatPhp($refundFormatted);
                                $originalDisplay = formatPhp($lockedPayment['amount_paid']);
                                $retainedDisplay = formatPhp($retainedCents / 100);
                                $refundedAtDisp  = formatDateTime($refundedAtSql);
                                $payOption       = trim((string) ($lockedPayment['payment_option'] ?? ''));

                                $clientName      = (string) $booking['full_name'];
                                $clientEmail     = (string) $booking['email'];
                                $packageTitle    = (string) $booking['package_title'];

                                $safeName     = htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8');
                                $safeBooking  = htmlspecialchars($bookingCode, ENT_QUOTES, 'UTF-8');
                                $safePayCode  = htmlspecialchars($payCode, ENT_QUOTES, 'UTF-8');
                                $safePackage  = htmlspecialchars($packageTitle, ENT_QUOTES, 'UTF-8');
                                $safeRef      = htmlspecialchars($refundRef, ENT_QUOTES, 'UTF-8');
                                $safeDate     = htmlspecialchars($refundedAtDisp, ENT_QUOTES, 'UTF-8');
                                $safeStatus   = htmlspecialchars($newPayStatus, ENT_QUOTES, 'UTF-8');
                                $safeOriginal = htmlspecialchars($originalDisplay, ENT_QUOTES, 'UTF-8');
                                $safeRefund   = htmlspecialchars($refundDisplay, ENT_QUOTES, 'UTF-8');
                                $safeRetained = htmlspecialchars($retainedDisplay, ENT_QUOTES, 'UTF-8');
                                $safeOption   = htmlspecialchars($payOption !== '' ? $payOption : '—', ENT_QUOTES, 'UTF-8');

                                $retainedRowHtml = '';
                                $retainedLineTxt = '';
                                if ($newPayStatus === 'Partially Refunded') {
                                    $retainedRowHtml = "<tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Cancellation Fee / Retained</td><td style=\"padding:8px 14px; color:#1E293B; border-top:1px solid #E2E8F0;\">{$safeRetained}</td></tr>";
                                    $retainedLineTxt = "Cancellation Fee / Retained: {$retainedDisplay}\n";
                                }

                                $reasonHtml = $refundReason !== ''
                                    ? '<p style="margin:14px 0 6px; font-size:13px; color:#173B61;"><strong>Notes from our team:</strong></p>'
                                        . '<div style="margin:0 0 14px; padding:12px 14px; background-color:#F8FAFC; border-left:4px solid #173B61; border-radius:4px;">'
                                        . nl2br(htmlspecialchars($refundReason, ENT_QUOTES, 'UTF-8'), false)
                                        . '</div>'
                                    : '';

                                $bodyHtml = "
                                    <p style=\"margin:0 0 14px;\">Hi {$safeName},</p>
                                    <p style=\"margin:0 0 14px;\">A refund has been recorded for payment <strong>{$safePayCode}</strong> on cancelled booking <strong>{$safeBooking}</strong>. Here is your refund summary:</p>
                                    <table role=\"presentation\" width=\"100%\" cellspacing=\"0\" cellpadding=\"0\" style=\"margin:0 0 16px; border:1px solid #E2E8F0; border-radius:6px; background-color:#F8FAFC; font-size:13px;\">
                                        <tr><td style=\"padding:8px 14px; color:#64748B; width:42%;\">Refund Reference No.</td><td style=\"padding:8px 14px; color:#173B61; font-weight:700;\">{$safeRef}</td></tr>
                                        <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Booking ID</td><td style=\"padding:8px 14px; color:#1E293B; border-top:1px solid #E2E8F0;\">{$safeBooking}</td></tr>
                                        <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Payment ID</td><td style=\"padding:8px 14px; color:#1E293B; border-top:1px solid #E2E8F0;\">{$safePayCode} ({$safeOption})</td></tr>
                                        <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Package</td><td style=\"padding:8px 14px; color:#1E293B; border-top:1px solid #E2E8F0;\">{$safePackage}</td></tr>
                                        <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Original Payment</td><td style=\"padding:8px 14px; color:#1E293B; border-top:1px solid #E2E8F0;\">{$safeOriginal}</td></tr>
                                        <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Refund Amount</td><td style=\"padding:8px 14px; color:#16653E; font-weight:700; border-top:1px solid #E2E8F0;\">{$safeRefund}</td></tr>
                                        {$retainedRowHtml}
                                        <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Payment Status</td><td style=\"padding:8px 14px; color:#1E293B; font-weight:700; border-top:1px solid #E2E8F0;\">{$safeStatus}</td></tr>
                                        <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Date Recorded</td><td style=\"padding:8px 14px; color:#1E293B; border-top:1px solid #E2E8F0;\">{$safeDate}</td></tr>
                                    </table>
                                    {$reasonHtml}
                                    <p style=\"margin:0; font-size:13px; color:#475569;\">Please allow <strong>7–14 business days</strong> for the refunded amount to reflect in your account. Reply to this email if you need any assistance.</p>
                                ";

                                $textBody = "Hi {$clientName},\n\n"
                                    . "A refund has been recorded for payment {$payCode} on cancelled booking {$bookingCode}.\n\n"
                                    . "Refund Reference No.: {$refundRef}\n"
                                    . "Booking ID: {$bookingCode}\n"
                                    . "Payment ID: {$payCode} (" . ($payOption !== '' ? $payOption : '—') . ")\n"
                                    . "Package: {$packageTitle}\n"
                                    . "Original Payment: {$originalDisplay}\n"
                                    . "Refund Amount: {$refundDisplay}\n"
                                    . $retainedLineTxt
                                    . "Payment Status: {$newPayStatus}\n"
                                    . "Date Recorded: {$refundedAtDisp}\n"
                                    . ($refundReason !== '' ? "\nNotes from our team:\n{$refundReason}\n" : '')
                                    . "\nPlease allow 7–14 business days for the refunded amount to reflect in your account. Reply to this email if you need any assistance.\n";

                                $htmlBody = buildTeyvatEmailHtml('REFUND RECEIPT', "Refund Recorded ({$refundRef})", $bodyHtml);
                                $mailRes  = sendAgencyEmail(
                                    $clientEmail,
                                    $clientName,
                                    "Refund Receipt: {$refundRef} for Booking {$bookingCode} - Teyvat Travel Services",
                                    $htmlBody,
                                    $textBody
                                );

                                $baseMsg = ($newPayStatus === 'Refunded')
                                    ? "{$payCode} marked as Refunded (Ref: {$refundRef}; {$refundDisplay} refunded in full)."
                                    : "{$payCode} marked as Partially Refunded (Ref: {$refundRef}; {$refundDisplay} refunded, net retained: {$retainedDisplay}).";

                                if ($mailRes['sent'] && $mailRes['mode'] === 'log') {
                                    $_SESSION['booking_flash'] = [
                                        'type'    => 'success',
                                        'message' => "{$baseMsg} (Receipt logged to logs/mail.log.)",
                                    ];
                                } elseif ($mailRes['sent']) {
                                    $_SESSION['booking_flash'] = [
                                        'type'    => 'success',
                                        'message' => "{$baseMsg} Refund receipt emailed to {$clientEmail}.",
                                    ];
                                } else {
                                    $_SESSION['booking_flash'] = [
                                        'type'    => 'warning',
                                        'message' => "{$baseMsg} However, the refund receipt email could not be sent: {$mailRes['error']}",
                                    ];
                                }

                                header("Location: booking-management-view.php?id={$booking_id}");
                                exit;
                            }
                        }
                    }
                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('Record refund failed: ' . $e->getMessage());
                    $formErrors[] = 'Could not record this refund right now. Please try again.';
                }
            }
        }
    }
}

if ($notFound && $loadError === '') {
    http_response_code(404);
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

    <link rel="stylesheet" href="css/admin.css?v=<?= filemtime(__DIR__ . '/css/admin.css') ?>">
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

        .booking-alert {
            padding: 11px 14px;
            border-radius: 8px;
            font-size: 0.83rem;
            font-weight: 600;
            margin-bottom: 18px;
        }
        .booking-alert-success {
            background: #E6F7EE;
            border: 1px solid #B7E4CC;
            color: #16653E;
        }
        .booking-alert-error {
            background: #FDECEA;
            border: 1px solid #F4C7C3;
            color: #7A2323;
        }
        .booking-not-found {
            text-align: center;
            padding: 36px 20px;
        }
        .booking-not-found p {
            color: #475569;
            font-size: 0.9rem;
            margin: 10px 0 20px;
        }
        .btn-back-bookings {
            display: inline-block;
            background-color: #FCE39A;
            border: 1px solid #F3D172;
            color: #173B61;
            font-size: 0.84rem;
            font-weight: 600;
            padding: 9px 22px;
            border-radius: 6px;
            text-decoration: none;
        }
        .status-pill-pending {
            display: inline-block;
            background-color: #FBE5A1;
            color: #1E3A5F;
            font-family: 'Inter', sans-serif;
            font-size: 0.76rem;
            font-weight: 600;
            padding: 7px 22px;
            border-radius: 6px;
            line-height: 1.2;
        }
        .status-pill-confirmed {
            display: inline-block;
            background-color: #D4F1E2;
            color: #16653E;
            font-family: 'Inter', sans-serif;
            font-size: 0.76rem;
            font-weight: 600;
            padding: 7px 24px;
            border-radius: 6px;
            line-height: 1.2;
        }
        .btn-cancelled-solid {
            display: inline-block;
            background-color: #FF4D4F;
            border: 1px solid #FF4D4F;
            color: #FFFFFF;
            font-family: 'Inter', sans-serif;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 8px 34px;
            border-radius: 6px;
            cursor: default;
        }
        .proof-box img {
            max-height: 180px;
            max-width: 100%;
            object-fit: contain;
            border-radius: 4px;
        }
        .proof-empty-text {
            color: #64748B;
            font-size: 0.8rem;
            text-align: center;
            margin: 0;
        }
        .proof-hint {
            display: block;
            margin-top: 5px;
            font-size: 0.72rem;
            color: #64748B;
        }

        .payment-badge-partial-refund {
            display: inline-block;
            background-color: #FFF0CC;
            color: #8A5A00;
            font-weight: 600;
            font-size: 0.72rem;
            padding: 4px 14px;
            border-radius: 5px;
            min-width: 74px;
        }
        .payment-badge-refunded {
            display: inline-block;
            background-color: #E2E8F0;
            color: #334155;
            font-weight: 600;
            font-size: 0.72rem;
            padding: 4px 18px;
            border-radius: 5px;
            min-width: 74px;
        }
        #footerRightActions {
            gap: 10px;
            flex-wrap: wrap;
        }

        .detail-field textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 10px 14px;
            border: 1px solid #C9D8E6;
            border-radius: 7px;
            background-color: #FFFFFF;
            color: #334155;
            font-family: 'Inter', sans-serif;
            font-size: 0.82rem;
            resize: vertical;
        }
        .refund-panel {
            margin-top: 18px;
            padding: 16px 18px 18px;
            border: 1px solid #C9D8E6;
            border-radius: 10px;
            background-color: #F8FAFC;
        }
        .refund-panel-title {
            margin: 0 0 12px;
            font-family: 'Gentium Book Plus', Georgia, serif;
            font-size: 1.05rem;
            font-weight: 700;
            color: #173B61;
        }
        .refund-summary-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px 20px;
        }
        .refund-policy-note {
            margin: 0 0 14px;
            font-size: 0.76rem;
            line-height: 1.45;
            color: #475569;
        }
        .refund-form-actions {
            display: flex;
            justify-content: flex-end;
            margin-top: 14px;
        }
        .btn-record-refund {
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
        .btn-record-refund:hover {
            background-color: #F8D87E;
        }
        .btn-partial-refund-solid {
            display: inline-block;
            background-color: #FFF0CC;
            border: 1px solid #EBC66E;
            color: #8A5A00;
            font-family: 'Inter', sans-serif;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 8px 24px;
            border-radius: 6px;
            cursor: default;
        }
        .btn-refunded-solid {
            display: inline-block;
            background-color: #E2E8F0;
            border: 1px solid #CBD5E1;
            color: #334155;
            font-family: 'Inter', sans-serif;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 8px 34px;
            border-radius: 6px;
            cursor: default;
        }
        .booking-alert-warning {
            background: #FFF6DD;
            border: 1px solid #F3D172;
            color: #7A5200;
        }

        [hidden] {
            display: none !important;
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

            <?php if ($loadError !== ''): ?>
                <div class="booking-not-found">
                    <h1 class="detail-modal-title">Unable to Load Booking</h1>
                    <p><?= htmlspecialchars($loadError, ENT_QUOTES, 'UTF-8') ?></p>
                    <a href="booking-management.php" class="btn-back-bookings">Back to Manage Bookings</a>
                </div>

            <?php elseif ($notFound || !$booking): ?>
                <div class="booking-not-found">
                    <h1 class="detail-modal-title">Booking Not Found</h1>
                    <p>The requested booking does not exist or may have been deleted.</p>
                    <a href="booking-management.php" class="btn-back-bookings">Back to Manage Bookings</a>
                </div>

            <?php else: ?>
                <?php
                    $bookingCode          = formatBookingCode((int) $booking['booking_id']);
                    $statusLabel          = (string) $booking['booking_status'];
                    $isSettledOrCancelled = in_array($statusLabel, ['Completed', 'Cancelled'], true);
                    $departureDisplay     = formatSingleDate($booking['start_date']);
                    $returnDisplay        = computeReturnDate($booking['start_date'], (int) $booking['num_days']);
                    $totalPriceDisplay    = formatPhp($booking['total_price']);
                    $balanceDisplay       = $isSettledOrCancelled ? '—' : formatPhp($booking['remaining_balance']);
                    $deadlineDisplay      = $isSettledOrCancelled ? '—' : formatDateTime($booking['payment_deadline']);

                    $statusPillClass = match ($statusLabel) {
                        'Completed' => 'status-pill-completed',
                        'Confirmed' => 'status-pill-confirmed',
                        'Cancelled' => 'cancelled-pill',
                        default     => 'status-pill-pending',
                    };
                ?>

                <div class="detail-modal-header">
                    <h1 class="detail-modal-title" id="bookingHeading">
                        Booking ID: <?= htmlspecialchars($bookingCode, ENT_QUOTES, 'UTF-8') ?>
                    </h1>
                    <a href="booking-management.php" class="detail-close-btn" aria-label="Back to Manage Bookings">&times;</a>
                </div>

                <?php if ($flash): ?>
                    <?php
                        $flashClass = match ($flash['type'] ?? '') {
                            'error'   => 'booking-alert-error',
                            'warning' => 'booking-alert-warning',
                            default   => 'booking-alert-success',
                        };
                    ?>
                    <div class="booking-alert <?= $flashClass ?>" role="alert">
                        <?= htmlspecialchars((string) ($flash['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($formErrors)): ?>
                    <div class="booking-alert booking-alert-error" role="alert">
                        <ul style="margin:0; padding-left:18px;">
                            <?php foreach ($formErrors as $err): ?>
                                <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Traveler Info -->
                <div class="detail-grid-2">
                    <div class="detail-field">
                        <label for="fullName">Full Name</label>
                        <input type="text" id="fullName" value="<?= htmlspecialchars((string) $booking['full_name'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                    </div>
                    <div class="detail-field">
                        <label for="emailAddress">Email Address</label>
                        <input type="text" id="emailAddress" value="<?= htmlspecialchars((string) $booking['email'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                    </div>
                    <div class="detail-field">
                        <label for="phoneNumber">Phone Number</label>
                        <input type="text" id="phoneNumber" value="<?= htmlspecialchars((string) $booking['phone'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                    </div>
                    <div class="detail-field">
                        <label for="age">Age</label>
                        <input type="text" id="age" value="<?= htmlspecialchars((string) $booking['age'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                    </div>
                </div>

                <!-- Travel Details -->
                <section class="detail-section-box" aria-label="Travel Details">
                    <h2 class="detail-section-title">Travel Details</h2>

                    <div class="detail-field">
                        <label for="travelPackage">Travel Package</label>
                        <input type="text" id="travelPackage" value="<?= htmlspecialchars((string) $booking['package_title'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                    </div>

                    <div class="detail-grid-2" style="margin-bottom:0;">
                        <div class="detail-field" style="margin-bottom:0;">
                            <label for="travelers">Number of Travelers</label>
                            <input type="text" id="travelers" value="<?= (int) $booking['num_travelers'] ?>" readonly>
                        </div>
                        <div class="detail-field" style="margin-bottom:0;">
                            <label for="totalPrice">Total Price</label>
                            <input type="text" id="totalPrice" value="<?= htmlspecialchars($totalPriceDisplay, ENT_QUOTES, 'UTF-8') ?>" readonly>
                        </div>
                        <div class="detail-field" style="margin-bottom:0;">
                            <label for="departureDate">Departure Date</label>
                            <input type="text" id="departureDate" value="<?= htmlspecialchars($departureDisplay, ENT_QUOTES, 'UTF-8') ?>" readonly>
                        </div>
                        <div class="detail-field" style="margin-bottom:0;">
                            <label for="returnDate">Return Date</label>
                            <input type="text" id="returnDate" value="<?= htmlspecialchars($returnDisplay, ENT_QUOTES, 'UTF-8') ?>" readonly>
                        </div>
                        <div class="detail-field" style="margin-bottom:0;">
                            <label for="remainingBalance">Remaining Balance</label>
                            <input type="text" id="remainingBalance" value="<?= htmlspecialchars($balanceDisplay, ENT_QUOTES, 'UTF-8') ?>" readonly>
                        </div>
                        <div class="detail-field" style="margin-bottom:0;">
                            <label for="paymentDeadline">Payment Deadline</label>
                            <input type="text" id="paymentDeadline" value="<?= htmlspecialchars($deadlineDisplay, ENT_QUOTES, 'UTF-8') ?>" readonly>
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
                            <tbody id="paymentsBody">
                                <?php if (empty($payments)): ?>
                                    <tr>
                                        <td colspan="5" style="text-align:center; color:#64748B; padding:20px 16px;">
                                            No payment records submitted yet.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($payments as $p): ?>
                                        <?php
                                            $payId           = (int) $p['payment_id'];
                                            $payCode         = formatPaymentCode($payId);
                                            $payStatus       = (string) $p['payment_status'];
                                            $badgeClass      = paymentStatusBadgeClass($payStatus);
                                            $payOpt          = trim((string) ($p['payment_option'] ?? ''));
                                            $proofPath       = trim((string) ($p['proof_image_path'] ?? ''));
                                            $payAmt          = formatPhp($p['amount_paid']);
                                            $payBal          = formatPhp($p['balance_after']);

                                            $paidCents       = (int) round(((float) $p['amount_paid']) * 100);
                                            $refundCents     = (int) round(((float) ($p['refund_amount'] ?? 0)) * 100);
                                            $netCents        = max(0, $paidCents - $refundCents);
                                            $amountPaidRaw   = number_format($paidCents / 100, 2, '.', '');
                                            $refundAmtDisp   = $refundCents > 0 ? formatPhp($refundCents / 100) : '—';
                                            $netRetainedDisp = formatPhp($netCents / 100);
                                            $refundRef       = trim((string) ($p['refund_reference'] ?? ''));
                                            $refundReason    = trim((string) ($p['refund_reason'] ?? ''));
                                            $refundedAtDisp  = formatDateTime($p['refunded_at'] ?? null);
                                        ?>
                                        <tr>
                                            <td><?= htmlspecialchars($payCode, ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($payAmt, ENT_QUOTES, 'UTF-8') ?></td>
                                            <td><?= htmlspecialchars($payBal, ENT_QUOTES, 'UTF-8') ?></td>
                                            <td class="center-col">
                                                <span class="<?= htmlspecialchars($badgeClass, ENT_QUOTES, 'UTF-8') ?>">
                                                    <?= htmlspecialchars($payStatus, ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                            </td>
                                            <td class="center-col">
                                                <button
                                                    type="button"
                                                    class="btn-pay-view"
                                                    data-payment-id="<?= $payId ?>"
                                                    data-payment-code="<?= htmlspecialchars($payCode, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-booking-code="<?= htmlspecialchars($bookingCode, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-payment-type="<?= htmlspecialchars((string) $p['payment_type'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-payment-option="<?= htmlspecialchars($payOpt !== '' ? $payOpt : '—', ENT_QUOTES, 'UTF-8') ?>"
                                                    data-amount="<?= htmlspecialchars($payAmt, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-amount-raw="<?= htmlspecialchars($amountPaidRaw, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-balance-after="<?= htmlspecialchars($payBal, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-deadline="<?= htmlspecialchars($deadlineDisplay, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-ref-no="<?= htmlspecialchars((string) $p['reference_number'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-proof-path="<?= htmlspecialchars($proofPath, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-status="<?= htmlspecialchars($payStatus, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-booking-status="<?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-refund-amount="<?= htmlspecialchars($refundAmtDisp, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-net-retained="<?= htmlspecialchars($netRetainedDisp, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-refund-ref="<?= htmlspecialchars($refundRef !== '' ? $refundRef : '—', ENT_QUOTES, 'UTF-8') ?>"
                                                    data-refund-reason="<?= htmlspecialchars($refundReason !== '' ? $refundReason : '—', ENT_QUOTES, 'UTF-8') ?>"
                                                    data-refunded-at="<?= htmlspecialchars($refundedAtDisp, ENT_QUOTES, 'UTF-8') ?>"
                                                >View</button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <tr class="payments-filler"><td colspan="5"></td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- Footer Action -->
                <div class="detail-footer-actions">
                    <div id="footerLeftStatus">
                        <span class="<?= htmlspecialchars($statusPillClass, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                    <?php
                        $policy           = describeCancellationPolicy($booking['start_date']);
                        $isUpcoming       = ($policy['days_until'] !== null && $policy['days_until'] >= 0);
                        $canCancelBooking = in_array($statusLabel, ['Pending Payment', 'Confirmed'], true)
                            || ($statusLabel === 'Completed' && $isUpcoming);
                        $canDeleteBooking = $isSettledOrCancelled;

                        $receivedCount      = 0;
                        $receivedTotalCents = 0;
                        foreach ($payments as $p) {
                            if ($p['payment_status'] === 'Received') {
                                $receivedCount++;
                                $receivedTotalCents += (int) round(((float) $p['amount_paid']) * 100);
                            }
                        }
                        $receivedTotalDisplay = formatPhp($receivedTotalCents / 100);
                    ?>
                    <div id="footerRightActions">
                        <?php if ($canCancelBooking): ?>
                            <form
                                method="POST"
                                action=""
                                id="cancelBookingForm"
                                data-received-count="<?= $receivedCount ?>"
                                data-received-total="<?= htmlspecialchars($receivedTotalDisplay, ENT_QUOTES, 'UTF-8') ?>"
                                data-days-until="<?= $policy['days_until'] !== null ? (int) $policy['days_until'] : '' ?>"
                                data-policy-note="<?= htmlspecialchars(ucfirst($policy['note']), ENT_QUOTES, 'UTF-8') ?>"
                                style="margin:0;"
                            >
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="action" value="cancel_booking">
                                <input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>">
                                <button type="submit" class="btn-cancel-booking">Cancel Booking</button>
                            </form>
                        <?php endif; ?>

                        <?php if ($canDeleteBooking): ?>
                            <form method="POST" action="" id="deleteBookingForm" style="margin:0;">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="action" value="delete_booking">
                                <input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>">
                                <button type="submit" class="btn-delete-record">Delete Booking Record</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </main>

    <?php if (!$loadError && !$notFound && $booking): ?>
        <!-- PAYMENT POPUP MODAL -->
        <div id="paymentPopupModal" class="payment-popup-backdrop" role="dialog" aria-modal="true" aria-labelledby="paymentPopupTitle">
            <div class="payment-popup-card">
                <div class="payment-popup-top">
                    <h2 class="payment-popup-code" id="paymentPopupTitle">PAY001</h2>
                    <button type="button" class="detail-close-btn" id="closePaymentPopupBtn" aria-label="Close Payment Popup">&times;</button>
                </div>

                <div class="payment-popup-box">
                    <h3 class="detail-section-title">Payment Details</h3>
                    <div class="payment-popup-grid">
                        <div>
                            <div class="detail-field">
                                <label for="popupBookingId">Booking ID</label>
                                <input type="text" id="popupBookingId" value="" readonly>
                            </div>
                            <div class="detail-field">
                                <label for="popupPaymentType">Payment Type</label>
                                <input type="text" id="popupPaymentType" value="" readonly>
                            </div>
                            <div class="detail-field">
                                <label for="popupPaymentOption">Payment Option</label>
                                <input type="text" id="popupPaymentOption" value="" readonly>
                            </div>
                            <div class="detail-field">
                                <label for="popupPaymentAmount">Payment</label>
                                <input type="text" id="popupPaymentAmount" value="" readonly>
                            </div>
                            <div class="detail-field">
                                <label for="popupRemainingBalance">Balance After Payment</label>
                                <input type="text" id="popupRemainingBalance" value="" readonly>
                            </div>
                            <div class="detail-field">
                                <label for="popupPaymentDeadline">Payment Deadline</label>
                                <input type="text" id="popupPaymentDeadline" value="" readonly>
                            </div>
                        </div>

                        <div>
                            <div class="detail-field">
                                <label for="popupRefNo">Payment Reference No:</label>
                                <input type="text" id="popupRefNo" value="" readonly>
                            </div>
                            <div class="detail-field">
                                <label>Proof of Payment</label>
                                <div class="proof-box">
                                    <a id="popupProofLink" href="#" target="_blank" rel="noopener noreferrer" hidden>
                                        <img id="popupProofImg" src="" alt="Proof of Payment">
                                    </a>
                                    <p id="popupProofEmpty" class="proof-empty-text">No proof of payment uploaded.</p>
                                </div>
                                <span id="popupProofHint" class="proof-hint" hidden>Click image to open full size in a new tab.</span>
                            </div>
                        </div>
                    </div>

                    <div id="refundDetailsSection" class="refund-panel" hidden>
                        <h4 class="refund-panel-title">Refund Details</h4>
                        <div class="refund-summary-grid">
                            <div class="detail-field">
                                <label for="popupRefundAmount">Refund Amount</label>
                                <input type="text" id="popupRefundAmount" value="" readonly>
                            </div>
                            <div class="detail-field">
                                <label for="popupNetRetained">Net Retained</label>
                                <input type="text" id="popupNetRetained" value="" readonly>
                            </div>
                            <div class="detail-field">
                                <label for="popupRefundReference">Refund Reference No.</label>
                                <input type="text" id="popupRefundReference" value="" readonly>
                            </div>
                            <div class="detail-field">
                                <label for="popupRefundedAt">Refunded At</label>
                                <input type="text" id="popupRefundedAt" value="" readonly>
                            </div>
                        </div>
                        <div class="detail-field" style="margin-top:12px; margin-bottom:0;">
                            <label for="popupRefundReason">Refund Reason / Notes</label>
                            <input type="text" id="popupRefundReason" value="" readonly>
                        </div>
                    </div>

                    <form method="POST" action="" id="recordRefundForm" class="refund-panel" hidden>
                        <h4 class="refund-panel-title">Record Refund</h4>
                        <p class="refund-policy-note">
                            This payment is currently <strong>Received</strong> on a cancelled booking. Refunds are processed within
                            7–14 business days after approval (7+ days before departure: partial refund eligible; within 6 days: cancellation fee may apply).
                        </p>

                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="record_refund">
                        <input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>">
                        <input type="hidden" name="payment_id" id="refundPaymentIdInput" value="">

                        <div class="refund-summary-grid">
                            <div class="detail-field">
                                <label for="refundAmountInput">Refund Amount (Php)</label>
                                <input type="number" name="refund_amount" id="refundAmountInput" step="0.01" min="0.01" placeholder="e.g. 9750.00" required>
                                <span class="proof-hint" id="refundMaxHint"></span>
                            </div>
                            <div class="detail-field">
                                <label for="refundReferencePreview">Refund Reference No.</label>
                                <input
                                    type="text"
                                    id="refundReferencePreview"
                                    value="Auto-generated on submit"
                                    style="background-color:#F1F5F9; color:#64748B;"
                                    readonly
                                >
                                <span class="proof-hint">Assigned automatically (format: RF-YYYYMMDD-XXXX).</span>
                            </div>
                        </div>

                        <div class="detail-field" style="margin-top:12px; margin-bottom:0;">
                            <label for="refundReasonInput">Refund Reason / Notes (optional)</label>
                            <textarea name="refund_reason" id="refundReasonInput" rows="2" maxlength="255" placeholder="e.g. Partial refund after cancellation fee"></textarea>
                        </div>

                        <div class="refund-form-actions">
                            <button type="submit" class="btn-record-refund">Record Refund</button>
                        </div>
                    </form>

                    <div class="payment-popup-footer" id="paymentPopupFooter">
                        <form method="POST" action="" id="markReceivedForm" style="margin:0;" hidden>
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="action" value="mark_received">
                            <input type="hidden" name="booking_id" value="<?= (int) $booking['booking_id'] ?>">
                            <input type="hidden" name="payment_id" id="popupPaymentIdInput" value="">
                            <button type="submit" class="btn-mark-received">Mark as Received</button>
                        </form>
                        <button type="button" class="btn-received-solid" id="popupReceivedPill" disabled hidden>Received</button>
                        <button type="button" class="btn-cancelled-solid" id="popupCancelledPill" disabled hidden>Cancelled</button>
                        <button type="button" class="btn-partial-refund-solid" id="popupPartialRefundPill" disabled hidden>Partially Refunded</button>
                        <button type="button" class="btn-refunded-solid" id="popupRefundedPill" disabled hidden>Refunded</button>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script>
    const modal = document.getElementById('paymentPopupModal');
    const closePopupBtn = document.getElementById('closePaymentPopupBtn');
    const paymentsBody = document.getElementById('paymentsBody');

    const popupTitle = document.getElementById('paymentPopupTitle');
    const popupBookingId = document.getElementById('popupBookingId');
    const popupPaymentType = document.getElementById('popupPaymentType');
    const popupPaymentOption = document.getElementById('popupPaymentOption');
    const popupPaymentAmount = document.getElementById('popupPaymentAmount');
    const popupRemainingBalance = document.getElementById('popupRemainingBalance');
    const popupPaymentDeadline = document.getElementById('popupPaymentDeadline');
    const popupRefNo = document.getElementById('popupRefNo');

    const proofLink = document.getElementById('popupProofLink');
    const proofImg = document.getElementById('popupProofImg');
    const proofEmpty = document.getElementById('popupProofEmpty');
    const proofHint = document.getElementById('popupProofHint');

    const markReceivedForm = document.getElementById('markReceivedForm');
    const popupPaymentIdInput = document.getElementById('popupPaymentIdInput');
    const receivedPill = document.getElementById('popupReceivedPill');
    const cancelledPill = document.getElementById('popupCancelledPill');
    const popupFooter = document.getElementById('paymentPopupFooter');
    const partialRefundPill = document.getElementById('popupPartialRefundPill');
    const refundedPill = document.getElementById('popupRefundedPill');

    const refundDetailsSection = document.getElementById('refundDetailsSection');
    const popupRefundAmount = document.getElementById('popupRefundAmount');
    const popupNetRetained = document.getElementById('popupNetRetained');
    const popupRefundReference = document.getElementById('popupRefundReference');
    const popupRefundedAt = document.getElementById('popupRefundedAt');
    const popupRefundReason = document.getElementById('popupRefundReason');

    const recordRefundForm = document.getElementById('recordRefundForm');
    const refundPaymentIdInput = document.getElementById('refundPaymentIdInput');
    const refundAmountInput = document.getElementById('refundAmountInput');
    const refundReasonInput = document.getElementById('refundReasonInput');
    const refundMaxHint = document.getElementById('refundMaxHint');

    function formatPhpFromCents(cents) {
        const isWhole = cents % 100 === 0;
        return 'Php ' + (cents / 100).toLocaleString('en-US', {
            minimumFractionDigits: isWhole ? 0 : 2,
            maximumFractionDigits: isWhole ? 0 : 2
        });
    }

    const cancelBookingForm = document.getElementById('cancelBookingForm');
    const deleteBookingForm = document.getElementById('deleteBookingForm');

    let lastTriggerBtn = null;

    function isSafeProofUrl(url) {
        if (!url) return false;
        return !/^[a-z][a-z0-9+.-]*:/i.test(url) || /^https?:\/\//i.test(url);
    }

    function showProofFallback(message) {
        proofLink.hidden = true;
        proofHint.hidden = true;
        proofLink.removeAttribute('href');
        proofImg.removeAttribute('src');
        proofEmpty.textContent = message;
        proofEmpty.hidden = false;
    }

    function openPaymentPopup(triggerBtn) {
        if (!modal || !triggerBtn) return;

        const d = triggerBtn.dataset;
        lastTriggerBtn = triggerBtn;

        popupTitle.textContent = d.paymentCode || 'Payment Details';
        popupBookingId.value = d.bookingCode || '—';
        popupPaymentType.value = d.paymentType || '—';
        popupPaymentOption.value = d.paymentOption || '—';
        popupPaymentAmount.value = d.amount || '—';
        popupRemainingBalance.value = d.balanceAfter || '—';
        popupPaymentDeadline.value = d.deadline || '—';
        popupRefNo.value = d.refNo || '—';

        const proofPath = (d.proofPath || '').trim();
        if (isSafeProofUrl(proofPath)) {
            proofLink.href = proofPath;
            proofImg.src = proofPath;
            proofImg.alt = `Proof of Payment for ${d.paymentCode || 'payment'}`;
            proofLink.hidden = false;
            proofHint.hidden = false;
            proofEmpty.hidden = true;
        } else {
            showProofFallback('No proof of payment uploaded.');
        }

        const payStatus = (d.status || '').trim();
        const bookingStatus = (d.bookingStatus || '').trim();

        markReceivedForm.hidden = true;
        receivedPill.hidden = true;
        cancelledPill.hidden = true;
        partialRefundPill.hidden = true;
        refundedPill.hidden = true;
        refundDetailsSection.hidden = true;
        recordRefundForm.hidden = true;
        popupFooter.hidden = false;

        popupPaymentIdInput.value = '';
        refundPaymentIdInput.value = '';
        recordRefundForm.reset();

        if (payStatus === 'Partially Refunded' || payStatus === 'Refunded') {
            popupRefundAmount.value = d.refundAmount || '—';
            popupNetRetained.value = d.netRetained || '—';
            popupRefundReference.value = d.refundRef || '—';
            popupRefundedAt.value = d.refundedAt || '—';
            popupRefundReason.value = d.refundReason || '—';
            refundDetailsSection.hidden = false;

            if (payStatus === 'Refunded') {
                refundedPill.hidden = false;
            } else {
                partialRefundPill.hidden = false;
            }
        } else if (payStatus === 'Received' && bookingStatus === 'Cancelled') {
            const maxRaw = (d.amountRaw || '').trim();
            refundPaymentIdInput.value = d.paymentId || '';
            refundAmountInput.max = maxRaw;
            refundAmountInput.dataset.maxRaw = maxRaw;
            refundMaxHint.textContent = maxRaw
                ? `Max refundable: ${d.amount || 'Php ' + maxRaw} (enter less for a partial refund).`
                : '';
            recordRefundForm.hidden = false;
            popupFooter.hidden = true;
        } else if (payStatus === 'Received') {
            receivedPill.hidden = false;
        } else if (payStatus === 'Cancelled' || bookingStatus === 'Cancelled') {
            cancelledPill.hidden = false;
        } else if (bookingStatus !== 'Completed') {
            popupPaymentIdInput.value = d.paymentId || '';
            markReceivedForm.hidden = false;
        } else {
            popupFooter.hidden = true;
        }

        modal.classList.add('is-open');
        closePopupBtn?.focus();
        closePopupBtn?.focus();
    }

    function closePaymentPopup() {
        if (!modal || !modal.classList.contains('is-open')) return;
        modal.classList.remove('is-open');
        proofImg?.removeAttribute('src');
        lastTriggerBtn?.focus();
        lastTriggerBtn = null;
    }

    if (paymentsBody && modal) {
        paymentsBody.addEventListener('click', (e) => {
            const viewBtn = e.target.closest('.btn-pay-view');
            if (viewBtn) {
                openPaymentPopup(viewBtn);
            }
        });
    }

    if (proofImg) {
        proofImg.addEventListener('error', () => {
            if (!proofImg.getAttribute('src')) return;
            showProofFallback('Proof image file could not be loaded.');
        });
    }

    if (closePopupBtn) {
        closePopupBtn.addEventListener('click', closePaymentPopup);
    }

    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) {
                closePaymentPopup();
            }
        });
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closePaymentPopup();
        }
    });

    if (markReceivedForm) {
        markReceivedForm.addEventListener('submit', (e) => {
            const payCode = popupTitle?.textContent?.trim() || 'this payment';
            if (!confirm(`Mark ${payCode} as Received? This will update the booking's remaining balance and status.`)) {
                e.preventDefault();
            }
        });
    }

    if (recordRefundForm) {
        recordRefundForm.addEventListener('submit', (e) => {
            const payCode = popupTitle?.textContent?.trim() || 'this payment';
            const refundVal = Number(refundAmountInput.value);
            const maxVal = Number(refundAmountInput.dataset.maxRaw || refundAmountInput.max || 0);

            if (!Number.isFinite(refundVal) || refundVal <= 0) {
                alert('Please enter a refund amount greater than 0.');
                e.preventDefault();
                return;
            }

            const refundCents = Math.round(refundVal * 100);
            const maxCents = Math.round(maxVal * 100);

            if (maxCents > 0 && refundCents > maxCents) {
                alert(`Refund amount cannot exceed ${formatPhpFromCents(maxCents)}.`);
                e.preventDefault();
                return;
            }

            const isFull = maxCents > 0 && refundCents === maxCents;
            const statusText = isFull
                ? 'Refunded'
                : `Partially Refunded (net retained: ${formatPhpFromCents(Math.max(0, maxCents - refundCents))})`;

            if (!confirm(`Record a refund of ${formatPhpFromCents(refundCents)} for ${payCode}?\n\nThis will mark the payment as ${statusText}.`)) {
                e.preventDefault();
            }
        });
    }

    if (cancelBookingForm) {
        cancelBookingForm.addEventListener('submit', (e) => {
            const receivedCount = Number(cancelBookingForm.dataset.receivedCount || 0);
            const receivedTotal = cancelBookingForm.dataset.receivedTotal || '';
            const daysRaw = cancelBookingForm.dataset.daysUntil ?? '';
            const policyNote = cancelBookingForm.dataset.policyNote || '';

            let message = 'Cancel this booking? Any unverified payments will be marked Cancelled and booked slots will be released.';
            if (receivedCount > 0) {
                const daysNum = daysRaw !== '' ? Number(daysRaw) : NaN;
                const dayInfo = !Number.isNaN(daysNum)
                    ? (daysNum >= 0
                        ? ` (${daysNum} day${daysNum === 1 ? '' : 's'} until departure)`
                        : ` (${Math.abs(daysNum)} day${Math.abs(daysNum) === 1 ? '' : 's'} past departure)`)
                    : '';
                message += `\n\nThis booking has ${receivedTotal} in Received payments${dayInfo}. Policy: ${policyNote}\nReceived payments stay intact so you can record a refund separately.`;
            }

            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    }

    if (deleteBookingForm) {
        deleteBookingForm.addEventListener('submit', (e) => {
            if (!confirm('Permanently delete this booking record and its payment history? This cannot be undone.')) {
                e.preventDefault();
            }
        });
    }
    </script>

</body>
</html>