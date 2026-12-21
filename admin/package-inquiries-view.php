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
if (isset($_SESSION['pkg_inquiry_flash']) && is_array($_SESSION['pkg_inquiry_flash'])) {
    $flash = $_SESSION['pkg_inquiry_flash'];
    unset($_SESSION['pkg_inquiry_flash']);
}

function formatPhp(float|string $amount): string
{
    $value    = (float) $amount;
    $decimals = ((int) round($value * 100) % 100 === 0) ? 0 : 2;
    return 'Php ' . number_format($value, $decimals);
}

function formatInquiryCode(int $inquiryId): string
{
    return 'INQ' . str_pad((string) $inquiryId, 3, '0', STR_PAD_LEFT);
}

function formatBookingCode(int $bookingId): string
{
    return 'BKN' . str_pad((string) $bookingId, 3, '0', STR_PAD_LEFT);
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

function computeDepositDeadline(?string $startDate, ?DateTimeImmutable $now = null): ?string
{
    $trimmed = trim((string) $startDate);
    if ($trimmed === '') {
        return null;
    }

    $start = DateTimeImmutable::createFromFormat('!Y-m-d', $trimmed);
    if ($start === false) {
        return null;
    }

    $refNow       = $now ?? new DateTimeImmutable('now');
    $today        = $refNow->setTime(0, 0, 0);
    $departureEnd = $start->setTime(23, 59, 59);

    if ($departureEnd <= $refNow) {
        return null;
    }

    $ideal = $today->modify('+7 days')->setTime(23, 59, 59);
    $cap   = $start->modify('-3 days')->setTime(23, 59, 59);

    if ($ideal <= $cap) {
        return $ideal->format('Y-m-d H:i:s');
    }

    if ($cap > $refNow) {
        return $cap->format('Y-m-d H:i:s');
    }

    $eve = $start->modify('-1 day')->setTime(23, 59, 59);
    if ($eve > $refNow) {
        return $eve->format('Y-m-d H:i:s');
    }

    return $departureEnd->format('Y-m-d H:i:s');
}

function toDateTimeLocalValue(?string $mysqlDateTime): string
{
    $trimmed = trim((string) $mysqlDateTime);
    if ($trimmed === '') {
        return '';
    }

    try {
        return (new DateTimeImmutable($trimmed))->format('Y-m-d\TH:i');
    } catch (Exception) {
        return '';
    }
}

function parseDateTimeLocalInput(string $raw): ?DateTimeImmutable
{
    $trimmed = trim($raw);
    if ($trimmed === '') {
        return null;
    }

    if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $trimmed) === 1) {
        $dt     = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $trimmed);
        $errors = DateTimeImmutable::getLastErrors();
        if (
            $dt === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $dt->format('Y-m-d\TH:i') !== $trimmed
        ) {
            return null;
        }

        return $dt->setTime((int) $dt->format('H'), (int) $dt->format('i'), 59);
    }

    if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}$/', $trimmed) === 1) {
        $dt     = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s', $trimmed);
        $errors = DateTimeImmutable::getLastErrors();
        if (
            $dt === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $dt->format('Y-m-d\TH:i:s') !== $trimmed
        ) {
            return null;
        }

        return $dt;
    }

    return null;
}

$rawId      = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$inquiry_id = ($rawId !== false && $rawId !== null && $rawId > 0) ? $rawId : 0;
$notFound   = ($inquiry_id === 0);

$inquiry              = null;
$availableSlots       = 0;
$defaultDeadlineSql   = null;
$defaultDeadlineInput = '';
$loadError            = '';
$formErrors           = [];

try {
    if (!$notFound) {
        $stmt = $pdo->prepare("
            SELECT
                pi.package_inquiry_id,
                pi.client_id,
                pi.package_id,
                pi.schedule_id,
                pi.admin_id,
                pi.num_travelers,
                pi.total_price,
                pi.message,
                pi.admin_remarks,
                pi.status,
                pi.created_at,
                c.full_name,
                c.email,
                c.phone,
                c.age,
                p.package_title,
                p.num_days,
                p.num_nights,
                p.status AS package_status,
                ps.start_date,
                ps.max_slots,
                ps.booked_slots,
                ps.status AS schedule_status,
                a.display_name AS reviewed_by_name,
                b.booking_id,
                b.booking_status
            FROM package_inquiries pi
            JOIN clients c            ON c.client_id           = pi.client_id
            JOIN packages p           ON p.package_id          = pi.package_id
            JOIN package_schedules ps ON ps.schedule_id        = pi.schedule_id
            LEFT JOIN admins a        ON a.admin_id            = pi.admin_id
            LEFT JOIN bookings b      ON b.package_inquiry_id  = pi.package_inquiry_id
            WHERE pi.package_inquiry_id = :id
            ORDER BY b.booking_id DESC
            LIMIT 1
        ");
        $stmt->execute([':id' => $inquiry_id]);
        $row = $stmt->fetch();

        if (!$row) {
            $notFound = true;
        } else {
            $inquiry              = $row;
            $availableSlots       = max(0, (int) $row['max_slots'] - (int) $row['booked_slots']);
            $defaultDeadlineSql   = computeDepositDeadline($row['start_date'] ?? null);
            $defaultDeadlineInput = toDateTimeLocalValue($defaultDeadlineSql);
        }
    }
} catch (PDOException $e) {
    error_log('Package inquiry view query failed: ' . $e->getMessage());
    $loadError = 'Could not load package inquiry details right now. Please try again.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = (string) ($_POST['csrf_token'] ?? '');
    $postAction  = trim((string) ($_POST['action'] ?? ''));

    $postInquiryId = filter_input(INPUT_POST, 'inquiry_id', FILTER_VALIDATE_INT);
    $postInquiryId = ($postInquiryId !== false && $postInquiryId !== null && $postInquiryId > 0)
        ? $postInquiryId
        : 0;

    if (!hash_equals($csrfToken, $postedToken)) {
        http_response_code(403);
        $formErrors[] = 'Invalid or expired form token. Please refresh the page and try again.';
    } elseif ($loadError !== '') {
        $formErrors[] = 'Cannot process this request right now because the inquiry could not be loaded.';
    } elseif ($notFound || !$inquiry || $postInquiryId !== $inquiry_id || $inquiry_id <= 0) {
        $formErrors[] = 'Invalid package inquiry target for this request.';
    } elseif ($postAction === 'accept_inquiry') {
        $adminId      = (int) $_SESSION['admin_id'];
        $adminRemarks = trim((string) ($_POST['admin_remarks'] ?? ''));
        $rawDeadline  = (string) ($_POST['payment_deadline'] ?? '');
        $deadlineDt   = parseDateTimeLocalInput($rawDeadline);

        if ($deadlineDt === null) {
            $formErrors[] = 'Please enter a valid deposit payment deadline.';
        } else {
            try {
                $pdo->beginTransaction();

                $nowDbRaw = $pdo->query('SELECT NOW()')->fetchColumn();
                $nowDb    = is_string($nowDbRaw) && $nowDbRaw !== ''
                    ? new DateTimeImmutable($nowDbRaw)
                    : new DateTimeImmutable('now');

                $lockInqStmt = $pdo->prepare("
                    SELECT
                        package_inquiry_id,
                        package_id,
                        schedule_id,
                        num_travelers,
                        total_price,
                        status
                    FROM package_inquiries
                    WHERE package_inquiry_id = :inquiry_id
                    FOR UPDATE
                ");
                $lockInqStmt->execute([':inquiry_id' => $inquiry_id]);
                $lockedInq = $lockInqStmt->fetch();

                if (!$lockedInq) {
                    $pdo->rollBack();
                    $formErrors[] = 'Package inquiry not found or already deleted.';
                } elseif ((string) $lockedInq['status'] !== 'Pending') {
                    $pdo->rollBack();
                    $formErrors[] = 'This inquiry has already been processed (status: ' . $lockedInq['status'] . ').';
                } else {
                    $dupStmt = $pdo->prepare("
                        SELECT booking_id
                        FROM bookings
                        WHERE package_inquiry_id = :inquiry_id
                        LIMIT 1
                        FOR UPDATE
                    ");
                    $dupStmt->execute([':inquiry_id' => $inquiry_id]);
                    $existingBookingId = $dupStmt->fetchColumn();

                    if ($existingBookingId !== false) {
                        $pdo->rollBack();
                        $formErrors[] = 'A booking (' . formatBookingCode((int) $existingBookingId) . ') already exists for this inquiry.';
                    } else {
                        $pkgStmt = $pdo->prepare("
                            SELECT status
                            FROM packages
                            WHERE package_id = :package_id
                            FOR UPDATE
                        ");
                        $pkgStmt->execute([':package_id' => (int) $lockedInq['package_id']]);
                        $pkgRow = $pkgStmt->fetch();

                        if (!$pkgRow || (string) $pkgRow['status'] !== 'active') {
                            $pdo->rollBack();
                            $formErrors[] = 'Cannot accept this inquiry because its travel package is archived or unavailable.';
                        } else {
                            $schedId = (int) $lockedInq['schedule_id'];
                            $schedStmt = $pdo->prepare("
                                SELECT start_date, max_slots, booked_slots
                                FROM package_schedules
                                WHERE schedule_id = :schedule_id
                                FOR UPDATE
                            ");
                            $schedStmt->execute([':schedule_id' => $schedId]);
                            $lockedSched = $schedStmt->fetch();

                            $startDate    = $lockedSched ? DateTimeImmutable::createFromFormat('!Y-m-d', trim((string) $lockedSched['start_date'])) : false;
                            $departureEnd = ($startDate !== false) ? $startDate->setTime(23, 59, 59) : null;
                            $numTravelers = (int) $lockedInq['num_travelers'];

                            if (!$lockedSched || $departureEnd === null) {
                                $pdo->rollBack();
                                $formErrors[] = 'The selected travel schedule could not be found.';
                            } elseif ($departureEnd <= $nowDb) {
                                $pdo->rollBack();
                                $formErrors[] = 'Cannot accept this inquiry because the scheduled departure date has already passed.';
                            } elseif ($deadlineDt <= $nowDb) {
                                $pdo->rollBack();
                                $formErrors[] = 'Deposit payment deadline must be in the future.';
                            } elseif ($deadlineDt > $departureEnd) {
                                $pdo->rollBack();
                                $formErrors[] = 'Deposit payment deadline cannot be after the departure date (' . formatSingleDate($lockedSched['start_date']) . ').';
                            } elseif ($numTravelers <= 0) {
                                $pdo->rollBack();
                                $formErrors[] = 'Number of travelers must be at least 1.';
                            } else {
                                $maxSlots       = max(0, (int) $lockedSched['max_slots']);
                                $oldBooked      = max(0, (int) $lockedSched['booked_slots']);
                                $availableNow   = max(0, $maxSlots - $oldBooked);

                                if ($oldBooked + $numTravelers > $maxSlots) {
                                    $pdo->rollBack();
                                    $formErrors[] = "Cannot accept: only {$availableNow} slot(s) remain, but this inquiry requests {$numTravelers}.";
                                } else {
                                    $newBooked      = $oldBooked + $numTravelers;
                                    $newSchedStatus = ($newBooked >= $maxSlots) ? 'Full' : 'Open';
                                    $deadlineSql    = $deadlineDt->format('Y-m-d H:i:s');
                                    $nowSql         = $nowDb->format('Y-m-d H:i:s');
                                    $balanceCents   = max(0, (int) round(((float) $lockedInq['total_price']) * 100));
                                    $balanceSql     = number_format($balanceCents / 100, 2, '.', '');

                                    $updSchedStmt = $pdo->prepare("
                                        UPDATE package_schedules
                                        SET booked_slots = :booked_slots, status = :status
                                        WHERE schedule_id = :schedule_id
                                    ");
                                    $updSchedStmt->execute([
                                        ':booked_slots' => $newBooked,
                                        ':status'       => $newSchedStatus,
                                        ':schedule_id'  => $schedId,
                                    ]);

                                    $updInqStmt = $pdo->prepare("
                                        UPDATE package_inquiries
                                        SET
                                            status        = 'Accepted',
                                            admin_id      = :admin_id,
                                            admin_remarks = :admin_remarks
                                        WHERE package_inquiry_id = :inquiry_id
                                    ");
                                    $updInqStmt->execute([
                                        ':admin_id'      => $adminId,
                                        ':admin_remarks' => ($adminRemarks !== '') ? $adminRemarks : null,
                                        ':inquiry_id'    => $inquiry_id,
                                    ]);

                                    $insBookingStmt = $pdo->prepare("
                                        INSERT INTO bookings (
                                            package_inquiry_id,
                                            admin_id,
                                            remaining_balance,
                                            payment_deadline,
                                            booking_status,
                                            booking_date
                                        ) VALUES (
                                            :package_inquiry_id,
                                            :admin_id,
                                            :remaining_balance,
                                            :payment_deadline,
                                            'Pending Payment',
                                            :booking_date
                                        )
                                    ");
                                    $insBookingStmt->execute([
                                        ':package_inquiry_id' => $inquiry_id,
                                        ':admin_id'           => $adminId,
                                        ':remaining_balance'  => $balanceSql,
                                        ':payment_deadline'   => $deadlineSql,
                                        ':booking_date'       => $nowSql,
                                    ]);
                                    $newBookingId = (int) $pdo->lastInsertId();

                                    $pdo->commit();

                                    $inqCode          = formatInquiryCode($inquiry_id);
                                    $bookingCode      = formatBookingCode($newBookingId);
                                    $slotNoun         = $numTravelers === 1 ? 'slot' : 'slots';
                                    $fullNote         = ($newSchedStatus === 'Full') ? ' Schedule is now Full.' : '';

                                    $clientName       = (string) $inquiry['full_name'];
                                    $clientEmail      = (string) $inquiry['email'];
                                    $packageTitle     = (string) $inquiry['package_title'];
                                    $departureDisplay = formatSingleDate($lockedSched['start_date'] ?? null);
                                    $returnDisplay    = computeReturnDate($lockedSched['start_date'] ?? null, (int) $inquiry['num_days']);
                                    $totalDisplay     = formatPhp($lockedInq['total_price']);
                                    $deadlineDisplay  = formatDateTime($deadlineSql);

                                    $safeName     = htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8');
                                    $safePackage  = htmlspecialchars($packageTitle, ENT_QUOTES, 'UTF-8');
                                    $safeDates    = htmlspecialchars("{$departureDisplay} to {$returnDisplay}", ENT_QUOTES, 'UTF-8');
                                    $safeTotal    = htmlspecialchars($totalDisplay, ENT_QUOTES, 'UTF-8');
                                    $safeDeadline = htmlspecialchars($deadlineDisplay, ENT_QUOTES, 'UTF-8');
                                    $safeRemarks  = $adminRemarks !== ''
                                        ? '<p style="margin:14px 0 6px; font-size:13px; color:#173B61;"><strong>Remarks from our team:</strong></p>'
                                            . '<div style="margin:0 0 14px; padding:12px 14px; background-color:#F8FAFC; border-left:4px solid #173B61; border-radius:4px;">'
                                            . nl2br(htmlspecialchars($adminRemarks, ENT_QUOTES, 'UTF-8'), false)
                                            . '</div>'
                                        : '';

                                    $bodyHtml = "
                                        <p style=\"margin:0 0 14px;\">Hi {$safeName},</p>
                                        <p style=\"margin:0 0 14px;\"> Your package inquiry (<strong>{$inqCode}</strong>) has been <strong>accepted</strong>. We have reserved <strong>{$numTravelers} {$slotNoun}</strong> and created your booking.</p>
                                        <table role=\"presentation\" width=\"100%\" cellspacing=\"0\" cellpadding=\"0\" style=\"margin:0 0 16px; border:1px solid #E2E8F0; border-radius:6px; background-color:#F8FAFC; font-size:13px;\">
                                            <tr><td style=\"padding:8px 14px; color:#64748B; width:40%;\">Booking ID</td><td style=\"padding:8px 14px; color:#173B61; font-weight:700;\">{$bookingCode}</td></tr>
                                            <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Package</td><td style=\"padding:8px 14px; color:#1E293B; border-top:1px solid #E2E8F0;\">{$safePackage}</td></tr>
                                            <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Travel Dates</td><td style=\"padding:8px 14px; color:#1E293B; border-top:1px solid #E2E8F0;\">{$safeDates}</td></tr>
                                            <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Travelers</td><td style=\"padding:8px 14px; color:#1E293B; border-top:1px solid #E2E8F0;\">{$numTravelers}</td></tr>
                                            <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Total Price</td><td style=\"padding:8px 14px; color:#173B61; font-weight:700; border-top:1px solid #E2E8F0;\">{$safeTotal}</td></tr>
                                            <tr><td style=\"padding:8px 14px; color:#64748B; border-top:1px solid #E2E8F0;\">Deposit Deadline</td><td style=\"padding:8px 14px; color:#B42318; font-weight:700; border-top:1px solid #E2E8F0;\">{$safeDeadline}</td></tr>
                                        </table>
                                        {$safeRemarks}
                                        <p style=\"margin:0; font-size:13px; color:#475569;\">Please settle your deposit on or before <strong>{$safeDeadline}</strong> to keep your reservation confirmed.</p>
                                    ";

                                    $textBody = "Hi {$clientName},\n\n"
                                        . "Your package inquiry ({$inqCode}) has been accepted. We have reserved {$numTravelers} {$slotNoun} and created your booking.\n\n"
                                        . "Booking ID: {$bookingCode}\n"
                                        . "Package: {$packageTitle}\n"
                                        . "Travel Dates: {$departureDisplay} to {$returnDisplay}\n"
                                        . "Travelers: {$numTravelers}\n"
                                        . "Total Price: {$totalDisplay}\n"
                                        . "Deposit Deadline: {$deadlineDisplay}\n"
                                        . ($adminRemarks !== '' ? "\nRemarks from our team:\n{$adminRemarks}\n" : '')
                                        . "\nPlease settle your deposit on or before {$deadlineDisplay} to keep your reservation confirmed.\n";

                                    $htmlBody = buildTeyvatEmailHtml('BOOKING CONFIRMATION', "Booking {$bookingCode} Created", $bodyHtml);
                                    $mailRes  = sendAgencyEmail(
                                        $clientEmail,
                                        $clientName,
                                        "Inquiry Accepted: Booking {$bookingCode} ({$packageTitle}) - Teyvat Travel Services",
                                        $htmlBody,
                                        $textBody
                                    );

                                    if ($mailRes['sent'] && $mailRes['mode'] === 'log') {
                                        $_SESSION['pkg_inquiry_flash'] = [
                                            'type'    => 'success',
                                            'message' => "Inquiry {$inqCode} accepted. Booking {$bookingCode} created (email preview logged to logs/mail.log). {$numTravelers} {$slotNoun} reserved.{$fullNote}",
                                        ];
                                    } elseif ($mailRes['sent']) {
                                        $_SESSION['pkg_inquiry_flash'] = [
                                            'type'    => 'success',
                                            'message' => "Inquiry {$inqCode} accepted and emailed to {$clientEmail}. Booking {$bookingCode} created. {$numTravelers} {$slotNoun} reserved.{$fullNote}",
                                        ];
                                    } else {
                                        $_SESSION['pkg_inquiry_flash'] = [
                                            'type'    => 'warning',
                                            'message' => "Inquiry {$inqCode} accepted and Booking {$bookingCode} created, but the email could not be sent: {$mailRes['error']}",
                                        ];
                                    }

                                    header("Location: package-inquiries-view.php?id={$inquiry_id}");
                                    exit;
                                }
                            }
                        }
                    }
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Accept package inquiry failed: ' . $e->getMessage());
                $formErrors[] = 'Could not accept this inquiry right now. Please try again.';
            }
        }
    } elseif ($postAction === 'decline_inquiry') {
        $adminId      = (int) $_SESSION['admin_id'];
        $adminRemarks = trim((string) ($_POST['admin_remarks'] ?? ''));

        try {
            $pdo->beginTransaction();

            $lockInqStmt = $pdo->prepare("
                SELECT package_inquiry_id, status
                FROM package_inquiries
                WHERE package_inquiry_id = :inquiry_id
                FOR UPDATE
            ");
            $lockInqStmt->execute([':inquiry_id' => $inquiry_id]);
            $lockedInq = $lockInqStmt->fetch();

            if (!$lockedInq) {
                $pdo->rollBack();
                $formErrors[] = 'Package inquiry not found or already deleted.';
            } elseif ((string) $lockedInq['status'] !== 'Pending') {
                $pdo->rollBack();
                $formErrors[] = 'Only Pending inquiries can be declined (current status: ' . $lockedInq['status'] . ').';
            } else {
                $updInqStmt = $pdo->prepare("
                    UPDATE package_inquiries
                    SET
                        status        = 'Declined',
                        admin_id      = :admin_id,
                        admin_remarks = :admin_remarks
                    WHERE package_inquiry_id = :inquiry_id
                ");
                $updInqStmt->execute([
                    ':admin_id'      => $adminId,
                    ':admin_remarks' => ($adminRemarks !== '') ? $adminRemarks : null,
                    ':inquiry_id'    => $inquiry_id,
                ]);

                $pdo->commit();

                $inqCode = formatInquiryCode($inquiry_id);
                $_SESSION['pkg_inquiry_flash'] = [
                    'type'    => 'success',
                    'message' => "Inquiry {$inqCode} declined. No booking was created and no slots were deducted.",
                ];

                header("Location: package-inquiries-view.php?id={$inquiry_id}");
                exit;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Decline package inquiry failed: ' . $e->getMessage());
            $formErrors[] = 'Could not decline this inquiry right now. Please try again.';
        }
    } elseif ($postAction === 'delete_inquiry') {
        try {
            $pdo->beginTransaction();

            $lockInqStmt = $pdo->prepare("
                SELECT package_inquiry_id, status
                FROM package_inquiries
                WHERE package_inquiry_id = :inquiry_id
                FOR UPDATE
            ");
            $lockInqStmt->execute([':inquiry_id' => $inquiry_id]);
            $lockedInq = $lockInqStmt->fetch();

            if (!$lockedInq) {
                $pdo->rollBack();
                $formErrors[] = 'Package inquiry not found or already deleted.';
            } elseif ((string) $lockedInq['status'] !== 'Declined') {
                $pdo->rollBack();
                $formErrors[] = 'Only Declined inquiries can be deleted.';
            } else {
                $chkBookingStmt = $pdo->prepare("
                    SELECT booking_id
                    FROM bookings
                    WHERE package_inquiry_id = :inquiry_id
                    LIMIT 1
                    FOR UPDATE
                ");
                $chkBookingStmt->execute([':inquiry_id' => $inquiry_id]);

                if ($chkBookingStmt->fetchColumn() !== false) {
                    $pdo->rollBack();
                    $formErrors[] = 'Cannot delete this inquiry because a booking is still linked to it.';
                } else {
                    $delStmt = $pdo->prepare("
                        DELETE FROM package_inquiries
                        WHERE package_inquiry_id = :inquiry_id
                    ");
                    $delStmt->execute([':inquiry_id' => $inquiry_id]);

                    $pdo->commit();

                    $inqCode = formatInquiryCode($inquiry_id);
                    $_SESSION['pkg_inquiry_flash'] = [
                        'type'    => 'success',
                        'message' => "Declined inquiry {$inqCode} deleted.",
                    ];

                    header('Location: package-inquiries.php');
                    exit;
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if (isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1451) {
                $formErrors[] = 'Cannot delete this inquiry because it is still referenced by another record.';
            } else {
                error_log('Delete package inquiry failed: ' . $e->getMessage());
                $formErrors[] = 'Could not delete this inquiry right now. Please try again.';
            }
        }
    } else {
        $formErrors[] = 'Unsupported action requested.';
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
    <title>Teyvat Travel Services - Package Inquiry Details</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/admin.css?v=<?= filemtime(__DIR__ . '/css/admin.css') ?>">
    <style>
        .inquiry-alert {
            padding: 11px 14px;
            border-radius: 8px;
            font-size: 0.83rem;
            font-weight: 600;
            margin-bottom: 18px;
        }
        .inquiry-alert-success {
            background: #E6F7EE;
            border: 1px solid #B7E4CC;
            color: #16653E;
        }
        .inquiry-alert-error {
            background: #FDECEA;
            border: 1px solid #F4C7C3;
            color: #7A2323;
        }
        .inquiry-header-meta {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .inquiry-sub-meta {
            margin: -6px 0 18px;
            font-size: 0.8rem;
            color: #64748B;
        }
        .inquiry-not-found {
            text-align: center;
            padding: 36px 20px;
        }
        .inquiry-not-found p {
            color: #475569;
            font-size: 0.9rem;
            margin: 10px 0 20px;
        }
        .btn-back-inquiries {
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
        .slots-count-red {
            color: #B42318;
            font-weight: 700;
        }
        .slots-required-note {
            margin: -6px 0 10px;
            font-size: 0.76rem;
            color: #64748B;
        }
        .deadline-field {
            margin-top: 12px;
            margin-bottom: 0;
        }
        .field-hint {
            display: block;
            margin-top: 5px;
            font-size: 0.73rem;
            line-height: 1.4;
            color: #64748B;
        }
        .accept-warning-box {
            margin: 0 0 14px;
            padding: 10px 12px;
            border-radius: 6px;
            background-color: #FFF6DD;
            border: 1px solid #F3D172;
            color: #7A5200;
            font-size: 0.79rem;
            font-weight: 600;
            line-height: 1.45;
        }
        .btn-action-gold:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }
        .btn-decline-outline {
            display: inline-block;
            width: 100%;
            background-color: #FFFFFF;
            border: 1px solid #F0B4AE;
            color: #B42318;
            font-family: 'Inter', sans-serif;
            font-size: 0.84rem;
            font-weight: 600;
            padding: 9px 18px;
            border-radius: 6px;
            cursor: pointer;
        }
        .btn-decline-outline:hover {
            background-color: #FDECEA;
        }
        .inquiry-outcome-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 14px;
        }
        .btn-view-booking {
            display: inline-block;
            background-color: #FCE39A;
            border: 1px solid #F3D172;
            color: #173B61;
            font-family: 'Inter', sans-serif;
            font-size: 0.82rem;
            font-weight: 600;
            padding: 8px 20px;
            border-radius: 6px;
            text-decoration: none;
        }
        .btn-view-booking:hover {
            background-color: #F8D87E;
        }
        .btn-delete-record {
            display: inline-block;
            background-color: #FF4D4F;
            border: 1px solid #FF4D4F;
            color: #FFFFFF;
            font-family: 'Inter', sans-serif;
            font-size: 0.82rem;
            font-weight: 600;
            padding: 8px 20px;
            border-radius: 6px;
            cursor: pointer;
        }
        .btn-delete-record:hover {
            background-color: #E03E40;
        }
        .inquiry-alert-warning {
            background: #FFF6DD;
            border: 1px solid #F3D172;
            color: #7A5200;
        }
        [hidden] {
            display: none !important;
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
    <main class="review-main">
        <div class="inquiry-form-card package-review-modal-card">

            <?php if ($loadError !== ''): ?>
                <div class="inquiry-not-found">
                    <h1 class="form-card-title">Unable to Load Inquiry</h1>
                    <p><?= htmlspecialchars($loadError, ENT_QUOTES, 'UTF-8') ?></p>
                    <a href="package-inquiries.php" class="btn-back-inquiries">Back to Package Inquiries</a>
                </div>

            <?php elseif ($notFound || !$inquiry): ?>
                <div class="inquiry-not-found">
                    <h1 class="form-card-title">Package Inquiry Not Found</h1>
                    <p>The requested package inquiry does not exist or may have been deleted.</p>
                    <a href="package-inquiries.php" class="btn-back-inquiries">Back to Package Inquiries</a>
                </div>

            <?php else: ?>
                <?php
                    $inquiryCode       = formatInquiryCode((int) $inquiry['package_inquiry_id']);
                    $statusLabel       = (string) $inquiry['status'];
                    $numTravelers      = max(0, (int) $inquiry['num_travelers']);
                    $maxSlots          = max(0, (int) $inquiry['max_slots']);
                    $departureDisplay  = formatSingleDate($inquiry['start_date'] ?? null);
                    $returnDisplay     = computeReturnDate($inquiry['start_date'] ?? null, (int) $inquiry['num_days']);
                    $totalPriceDisplay = formatPhp($inquiry['total_price']);
                    $createdDisplay    = formatDateTime($inquiry['created_at'] ?? null);
                    $phoneDisplay      = trim((string) ($inquiry['phone'] ?? '')) !== '' ? (string) $inquiry['phone'] : '—';
                    $ageDisplay        = ($inquiry['age'] !== null && trim((string) $inquiry['age']) !== '') ? (string) $inquiry['age'] : '—';
                    $messageText       = (string) ($inquiry['message'] ?? '');
                    $reviewerName      = trim((string) ($inquiry['reviewed_by_name'] ?? ''));
                    $linkedBookingId   = (int) ($inquiry['booking_id'] ?? 0);
                    $linkedBookingStat = trim((string) ($inquiry['booking_status'] ?? ''));
                    $packageStatus     = (string) ($inquiry['package_status'] ?? '');

                    $statusBadgeClass = match ($statusLabel) {
                        'Accepted' => 'status-confirmed',
                        'Declined' => 'status-declined',
                        default    => 'status-pending',
                    };

                    $isPost = ($_SERVER['REQUEST_METHOD'] === 'POST');
                    $remarksValue = ($isPost && array_key_exists('admin_remarks', $_POST))
                        ? (string) $_POST['admin_remarks']
                        : (string) ($inquiry['admin_remarks'] ?? '');
                    $deadlineValue = ($isPost && array_key_exists('payment_deadline', $_POST))
                        ? (string) $_POST['payment_deadline']
                        : $defaultDeadlineInput;

                    $isPastDeparture   = ($defaultDeadlineSql === null);
                    $hasEnoughSlots    = ($availableSlots >= $numTravelers);
                    $isArchivedPackage = ($packageStatus !== 'active');
                    $acceptReasons     = [];

                    if ($isPastDeparture) {
                        $acceptReasons[] = 'The scheduled departure date has already passed.';
                    }
                    if ($isArchivedPackage) {
                        $acceptReasons[] = 'This package is currently archived.';
                    }
                    if (!$hasEnoughSlots) {
                        $acceptReasons[] = "Only {$availableSlots} slot(s) remain, but this inquiry requests {$numTravelers}.";
                    }
                    $canAccept = empty($acceptReasons);
                ?>

                <div class="form-card-header">
                    <div class="inquiry-header-meta">
                        <h1 class="form-card-title">Package Inquiry: <?= htmlspecialchars($inquiryCode, ENT_QUOTES, 'UTF-8') ?></h1>
                        <span class="status-badge <?= htmlspecialchars($statusBadgeClass, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                    <a href="package-inquiries.php" class="close-card-btn" title="Back to Package Inquiries" aria-label="Back to Package Inquiries">&times;</a>
                </div>
                <p class="inquiry-sub-meta">Submitted: <?= htmlspecialchars($createdDisplay, ENT_QUOTES, 'UTF-8') ?></p>

                <?php if ($flash): ?>
                    <?php
                        $flashClass = match ($flash['type'] ?? '') {
                            'error'   => 'inquiry-alert-error',
                            'warning' => 'inquiry-alert-warning',
                            default   => 'inquiry-alert-success',
                        };
                    ?>
                    <div class="inquiry-alert <?= $flashClass ?>" role="alert">
                        <?= htmlspecialchars((string) ($flash['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($formErrors)): ?>
                    <div class="inquiry-alert inquiry-alert-error" role="alert">
                        <ul style="margin:0; padding-left:18px;">
                            <?php foreach ($formErrors as $err): ?>
                                <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Client Details -->
                <div class="form-row-two">
                    <div class="form-group">
                        <label for="fullName">Full Name</label>
                        <input type="text" id="fullName" class="form-control" value="<?= htmlspecialchars((string) $inquiry['full_name'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label for="emailAddress">Email Address</label>
                        <input type="email" id="emailAddress" class="form-control" value="<?= htmlspecialchars((string) $inquiry['email'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                    </div>
                </div>

                <div class="form-row-two">
                    <div class="form-group">
                        <label for="phoneNumber">Phone Number</label>
                        <input type="text" id="phoneNumber" class="form-control" value="<?= htmlspecialchars($phoneDisplay, ENT_QUOTES, 'UTF-8') ?>" readonly>
                    </div>

                    <div class="form-group">
                        <label for="age">Age</label>
                        <input type="text" id="age" class="form-control" value="<?= htmlspecialchars($ageDisplay, ENT_QUOTES, 'UTF-8') ?>" readonly>
                    </div>
                </div>

                <!-- Travel Details -->
                <div class="inner-section-box">
                    <h2 class="inner-section-title">Travel Details</h2>

                    <div class="form-group">
                        <label for="travelPackage">Travel Package</label>
                        <input
                            type="text"
                            id="travelPackage"
                            class="form-control"
                            value="<?= htmlspecialchars((string) $inquiry['package_title'] . ($isArchivedPackage ? ' (Archived)' : ''), ENT_QUOTES, 'UTF-8') ?>"
                            readonly
                        >
                    </div>

                    <div class="form-row-two">
                        <div class="form-group">
                            <label for="numTravelers">Number of Travelers</label>
                            <input type="text" id="numTravelers" class="form-control" value="<?= $numTravelers ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label for="totalPrice">Total Price</label>
                            <input type="text" id="totalPrice" class="form-control" value="<?= htmlspecialchars($totalPriceDisplay, ENT_QUOTES, 'UTF-8') ?>" readonly>
                        </div>
                    </div>

                    <div class="form-row-two">
                        <div class="form-group">
                            <label for="departureDate">Departure Date</label>
                            <input type="text" id="departureDate" class="form-control" value="<?= htmlspecialchars($departureDisplay, ENT_QUOTES, 'UTF-8') ?>" readonly>
                        </div>

                        <div class="form-group">
                            <label for="returnDate">Return Date</label>
                            <input type="text" id="returnDate" class="form-control" value="<?= htmlspecialchars($returnDisplay, ENT_QUOTES, 'UTF-8') ?>" readonly>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label for="messageRequest">Message/Request</label>
                    <textarea id="messageRequest" class="form-control" placeholder="No message provided." readonly><?= htmlspecialchars($messageText, ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <!-- Admin Actions (varies by status) -->
                <div class="form-group" id="adminActionsGroup">
                    <label class="section-outer-label">Admin Actions</label>

                    <?php if ($statusLabel === 'Pending'): ?>
                        <?php if (!$canAccept): ?>
                            <div class="accept-warning-box" role="note">
                                Cannot accept this inquiry right now:
                                <?= htmlspecialchars(implode(' ', $acceptReasons), ENT_QUOTES, 'UTF-8') ?>
                                You may still decline it below.
                            </div>
                        <?php endif; ?>

                        <form
                            method="POST"
                            action=""
                            id="packageInquiryActionForm"
                            data-inquiry-code="<?= htmlspecialchars($inquiryCode, ENT_QUOTES, 'UTF-8') ?>"
                            data-travelers="<?= $numTravelers ?>"
                            data-total-price="<?= htmlspecialchars($totalPriceDisplay, ENT_QUOTES, 'UTF-8') ?>"
                            style="margin:0;"
                        >
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="inquiry_id" value="<?= (int) $inquiry['package_inquiry_id'] ?>">

                            <div class="inner-section-box admin-actions-box">
                                <div class="admin-actions-left">
                                    <label for="replyToInquiry">Admin Remarks / Reply to Inquiry</label>
                                    <textarea
                                        id="replyToInquiry"
                                        name="admin_remarks"
                                        class="form-control"
                                        placeholder="Write remarks or a reply..."
                                    ><?= htmlspecialchars($remarksValue, ENT_QUOTES, 'UTF-8') ?></textarea>

                                    <div class="form-group deadline-field">
                                        <label for="paymentDeadlineInput">Deposit Payment Deadline (on Accept)</label>
                                        <input
                                            type="datetime-local"
                                            id="paymentDeadlineInput"
                                            name="payment_deadline"
                                            class="form-control"
                                            value="<?= htmlspecialchars($deadlineValue, ENT_QUOTES, 'UTF-8') ?>"
                                            <?= $canAccept ? 'required' : 'disabled' ?>
                                        >
                                        <span class="field-hint">
                                            Default: 7 days from today at 11:59 PM (capped at 3 days before departure). Optional override for Accept; ignored if declining.
                                        </span>
                                    </div>
                                </div>

                                <div class="admin-actions-right">
                                    <p class="available-slots-text">
                                        Available Slots:
                                        <span class="<?= $hasEnoughSlots ? 'slots-count-green' : 'slots-count-red' ?>" id="availableSlotsCount">
                                            <?= $availableSlots ?>
                                        </span>
                                    </p>
                                    <p class="slots-required-note">
                                        <?= $numTravelers ?> required of <?= $maxSlots ?> total
                                    </p>

                                    <button
                                        type="submit"
                                        name="action"
                                        value="accept_inquiry"
                                        id="acceptInquiryBtn"
                                        class="btn-action-gold"
                                        <?= $canAccept ? '' : 'disabled' ?>
                                    >Accept</button>

                                    <button
                                        type="submit"
                                        name="action"
                                        value="decline_inquiry"
                                        id="declineInquiryBtn"
                                        class="btn-decline-outline"
                                        formnovalidate
                                    >Decline</button>
                                </div>
                            </div>
                        </form>

                    <?php elseif ($statusLabel === 'Accepted'): ?>
                        <div class="inner-section-box">
                            <div class="form-group" style="margin-bottom:0;">
                                <label for="acceptedRemarks">Admin Remarks<?= $reviewerName !== '' ? ' (Reviewed by ' . htmlspecialchars($reviewerName, ENT_QUOTES, 'UTF-8') . ')' : '' ?></label>
                                <textarea id="acceptedRemarks" class="form-control" readonly><?= htmlspecialchars(trim((string) ($inquiry['admin_remarks'] ?? '')) !== '' ? (string) $inquiry['admin_remarks'] : 'No remarks recorded.', ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>

                            <div class="inquiry-outcome-footer">
                                <span style="font-size:0.82rem; color:#475569;">
                                    <?php if ($linkedBookingId > 0): ?>
                                        Linked booking: <strong><?= htmlspecialchars(formatBookingCode($linkedBookingId), ENT_QUOTES, 'UTF-8') ?></strong>
                                        (<?= htmlspecialchars($linkedBookingStat !== '' ? $linkedBookingStat : 'Pending Payment', ENT_QUOTES, 'UTF-8') ?>)
                                    <?php else: ?>
                                        The linked booking record is no longer present.
                                    <?php endif; ?>
                                </span>

                                <?php if ($linkedBookingId > 0): ?>
                                    <a href="booking-management-view.php?id=<?= $linkedBookingId ?>" class="btn-view-booking">View Booking</a>
                                <?php endif; ?>
                            </div>
                        </div>

                    <?php else: ?>
                        <div class="inner-section-box">
                            <div class="form-group" style="margin-bottom:0;">
                                <label for="declinedRemarks">Admin Remarks<?= $reviewerName !== '' ? ' (Reviewed by ' . htmlspecialchars($reviewerName, ENT_QUOTES, 'UTF-8') . ')' : '' ?></label>
                                <textarea id="declinedRemarks" class="form-control" readonly><?= htmlspecialchars(trim((string) ($inquiry['admin_remarks'] ?? '')) !== '' ? (string) $inquiry['admin_remarks'] : 'No remarks recorded.', ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>

                            <div class="inquiry-outcome-footer">
                                <span style="font-size:0.82rem; color:#64748B;">
                                    This inquiry was declined. No booking was created and no slots were deducted.
                                </span>

                                <form
                                    method="POST"
                                    action=""
                                    id="deleteInquiryForm"
                                    data-inquiry-code="<?= htmlspecialchars($inquiryCode, ENT_QUOTES, 'UTF-8') ?>"
                                    style="margin:0;"
                                >
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="delete_inquiry">
                                    <input type="hidden" name="inquiry_id" value="<?= (int) $inquiry['package_inquiry_id'] ?>">
                                    <button type="submit" class="btn-delete-record">Delete Inquiry</button>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        </div>
    </main>

    <script>
    const actionForm = document.getElementById('packageInquiryActionForm');
    const acceptBtn = document.getElementById('acceptInquiryBtn');
    const declineBtn = document.getElementById('declineInquiryBtn');
    const deadlineInput = document.getElementById('paymentDeadlineInput');
    const deleteForm = document.getElementById('deleteInquiryForm');

    let lastClickedAction = '';

    if (acceptBtn) {
        acceptBtn.addEventListener('click', () => {
            lastClickedAction = 'accept_inquiry';
        });
    }

    if (declineBtn) {
        declineBtn.addEventListener('click', () => {
            lastClickedAction = 'decline_inquiry';
        });
    }

    function formatReadableLocalDateTime(value) {
        if (!value) return 'not set';
        const dt = new Date(value);
        if (Number.isNaN(dt.getTime())) return value;
        return dt.toLocaleString('en-US', {
            month: 'short',
            day: '2-digit',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    if (actionForm) {
        actionForm.addEventListener('submit', (e) => {
            const action = (e.submitter && e.submitter.value) || lastClickedAction;
            const code = actionForm.dataset.inquiryCode || 'this inquiry';

            if (action === 'accept_inquiry') {
                const rawDeadline = deadlineInput ? deadlineInput.value.trim() : '';
                if (!rawDeadline) {
                    alert('Please set a deposit payment deadline before accepting this inquiry.');
                    deadlineInput?.focus();
                    e.preventDefault();
                    return;
                }

                const travelers = actionForm.dataset.travelers || '0';
                const totalPrice = actionForm.dataset.totalPrice || '';
                const readableDue = formatReadableLocalDateTime(rawDeadline);

                const ok = confirm(
                    `Accept ${code}?\n\n` +
                    `• Reserves ${travelers} schedule slot(s)\n` +
                    `• Creates a Pending Payment booking (${totalPrice})\n` +
                    `• Deposit deadline: ${readableDue}`
                );
                if (!ok) {
                    e.preventDefault();
                }
            } else if (action === 'decline_inquiry') {
                const ok = confirm(
                    `Decline ${code}?\n\nNo booking will be created and no schedule slots will be deducted.`
                );
                if (!ok) {
                    e.preventDefault();
                }
            }
        });
    }

    if (deleteForm) {
        deleteForm.addEventListener('submit', (e) => {
            const code = deleteForm.dataset.inquiryCode || 'this inquiry';
            if (!confirm(`Permanently delete declined inquiry ${code}? This cannot be undone.`)) {
                e.preventDefault();
            }
        });
    }
    </script>

</body>
</html>