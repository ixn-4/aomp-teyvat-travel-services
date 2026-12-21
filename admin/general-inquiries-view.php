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
if (isset($_SESSION['gen_inquiry_flash']) && is_array($_SESSION['gen_inquiry_flash'])) {
    $flash = $_SESSION['gen_inquiry_flash'];
    unset($_SESSION['gen_inquiry_flash']);
}

function formatInquiryCode(int $inquiryId): string
{
    return 'INQ' . str_pad((string) $inquiryId, 3, '0', STR_PAD_LEFT);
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

$rawId      = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$inquiry_id = ($rawId !== false && $rawId !== null && $rawId > 0) ? $rawId : 0;
$notFound   = ($inquiry_id === 0);

$inquiry    = null;
$loadError  = '';
$formErrors = [];

try {
    if (!$notFound) {
        $stmt = $pdo->prepare("
            SELECT
                gi.general_inquiry_id,
                gi.client_id,
                gi.admin_id,
                gi.message,
                gi.admin_reply,
                gi.status,
                gi.created_at,
                c.full_name,
                c.email,
                c.phone,
                a.display_name AS replied_by_name
            FROM general_inquiries gi
            JOIN clients c     ON c.client_id = gi.client_id
            LEFT JOIN admins a ON a.admin_id  = gi.admin_id
            WHERE gi.general_inquiry_id = :id
            LIMIT 1
        ");
        $stmt->execute([':id' => $inquiry_id]);
        $row = $stmt->fetch();

        if (!$row) {
            $notFound = true;
        } else {
            $inquiry = $row;
        }
    }
} catch (PDOException $e) {
    error_log('General inquiry view query failed: ' . $e->getMessage());
    $loadError = 'Could not load general inquiry details right now. Please try again.';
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
        $formErrors[] = 'Invalid general inquiry target for this request.';
    } elseif ($postAction === 'send_reply') {
        $adminId    = (int) $_SESSION['admin_id'];
        $adminReply = trim((string) ($_POST['admin_reply'] ?? ''));

        if ($adminReply === '') {
            $formErrors[] = 'Please write a reply before sending.';
        } elseif (mb_strlen($adminReply, 'UTF-8') > 5000) {
            $formErrors[] = 'Reply must be 5,000 characters or fewer.';
        } else {
            try {
                $pdo->beginTransaction();

                $lockStmt = $pdo->prepare("
                    SELECT general_inquiry_id, status
                    FROM general_inquiries
                    WHERE general_inquiry_id = :inquiry_id
                    FOR UPDATE
                ");
                $lockStmt->execute([':inquiry_id' => $inquiry_id]);
                $locked = $lockStmt->fetch();

                if (!$locked) {
                    $pdo->rollBack();
                    $formErrors[] = 'General inquiry not found or already deleted.';
                } elseif ((string) $locked['status'] !== 'Pending') {
                    $pdo->rollBack();
                    $formErrors[] = 'This inquiry has already been processed (status: ' . $locked['status'] . ').';
                } else {
                    $updStmt = $pdo->prepare("
                        UPDATE general_inquiries
                        SET
                            admin_reply = :admin_reply,
                            admin_id    = :admin_id,
                            status      = 'Answered'
                        WHERE general_inquiry_id = :inquiry_id
                    ");
                    $updStmt->execute([
                        ':admin_reply' => $adminReply,
                        ':admin_id'    => $adminId,
                        ':inquiry_id'  => $inquiry_id,
                    ]);

                    $pdo->commit();

                    $inqCode     = formatInquiryCode($inquiry_id);
                    $clientName  = (string) $inquiry['full_name'];
                    $clientEmail = (string) $inquiry['email'];
                    $origMessage = (string) ($inquiry['message'] ?? '');

                    $safeName    = htmlspecialchars($clientName, ENT_QUOTES, 'UTF-8');
                    $safeReply   = nl2br(htmlspecialchars($adminReply, ENT_QUOTES, 'UTF-8'), false);
                    $safeOrig    = nl2br(htmlspecialchars($origMessage, ENT_QUOTES, 'UTF-8'), false);

                    $bodyHtml = "
                        <p style=\"margin:0 0 14px;\">Hi {$safeName},</p>
                        <p style=\"margin:0 0 14px;\">Thank you for reaching out to Teyvat Travel Services. Here is our reply to your inquiry (<strong>{$inqCode}</strong>):</p>
                        <div style=\"margin:0 0 18px; padding:14px 16px; background-color:#F8FAFC; border-left:4px solid #173B61; border-radius:4px;\">
                            {$safeReply}
                        </div>
                        <p style=\"margin:0 0 6px; font-size:12px; color:#64748B;\"><strong>Your original message:</strong></p>
                        <p style=\"margin:0; font-size:12px; color:#64748B;\">{$safeOrig}</p>
                    ";

                    $textBody = "Hi {$clientName},\n\n"
                        . "Thank you for reaching out to Teyvat Travel Services. Here is our reply to your inquiry ({$inqCode}):\n\n"
                        . "{$adminReply}\n\n"
                        . "--- Your original message ---\n"
                        . "{$origMessage}\n";

                    $htmlBody = buildTeyvatEmailHtml('GENERAL INQUIRY REPLY', "Re: Inquiry {$inqCode}", $bodyHtml);
                    $mailRes  = sendAgencyEmail($clientEmail, $clientName, "Re: Your Inquiry ({$inqCode}) - Teyvat Travel Services", $htmlBody, $textBody);

                    if ($mailRes['sent'] && $mailRes['mode'] === 'log') {
                        $_SESSION['gen_inquiry_flash'] = [
                            'type'    => 'success',
                            'message' => "Reply saved for {$inqCode}. Status is now Answered (email preview logged to logs/mail.log).",
                        ];
                    } elseif ($mailRes['sent']) {
                        $_SESSION['gen_inquiry_flash'] = [
                            'type'    => 'success',
                            'message' => "Reply saved and emailed to {$clientEmail} for {$inqCode}. Status is now Answered.",
                        ];
                    } else {
                        $_SESSION['gen_inquiry_flash'] = [
                            'type'    => 'warning',
                            'message' => "Reply saved for {$inqCode} (status is Answered), but the email could not be sent: {$mailRes['error']}",
                        ];
                    }

                    header("Location: general-inquiries-view.php?id={$inquiry_id}");
                    exit;
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log('Send general inquiry reply failed: ' . $e->getMessage());
                $formErrors[] = 'Could not save your reply right now. Please try again.';
            }
        }
    } elseif ($postAction === 'close_inquiry') {
        $adminId = (int) $_SESSION['admin_id'];

        try {
            $pdo->beginTransaction();

            $lockStmt = $pdo->prepare("
                SELECT general_inquiry_id, status
                FROM general_inquiries
                WHERE general_inquiry_id = :inquiry_id
                FOR UPDATE
            ");
            $lockStmt->execute([':inquiry_id' => $inquiry_id]);
            $locked = $lockStmt->fetch();

            if (!$locked) {
                $pdo->rollBack();
                $formErrors[] = 'General inquiry not found or already deleted.';
            } elseif ((string) $locked['status'] === 'Closed') {
                $pdo->rollBack();
                $formErrors[] = 'This inquiry is already closed.';
            } elseif ((string) $locked['status'] !== 'Answered') {
                $pdo->rollBack();
                $formErrors[] = 'Reply to this inquiry first before closing it.';
            } else {
                $updStmt = $pdo->prepare("
                    UPDATE general_inquiries
                    SET
                        status   = 'Closed',
                        admin_id = COALESCE(admin_id, :admin_id)
                    WHERE general_inquiry_id = :inquiry_id
                ");
                $updStmt->execute([
                    ':admin_id'   => $adminId,
                    ':inquiry_id' => $inquiry_id,
                ]);

                $pdo->commit();

                $inqCode = formatInquiryCode($inquiry_id);
                $_SESSION['gen_inquiry_flash'] = [
                    'type'    => 'success',
                    'message' => "Inquiry {$inqCode} closed and archived.",
                ];

                header('Location: general-inquiries.php');
                exit;
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if (isset($e->errorInfo[1]) && (int) $e->errorInfo[1] === 1265) {
                $formErrors[] = "Database ENUM update needed: add 'Closed' to general_inquiries.status first.";
            } else {
                error_log('Close general inquiry failed: ' . $e->getMessage());
                $formErrors[] = 'Could not close this inquiry right now. Please try again.';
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
    <title>Teyvat Travel Services - General Inquiry</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/admin.css?v=<?= filemtime(__DIR__ . '/css/admin.css') ?>">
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

        .inquiry-header-meta {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .inquiry-sub-meta {
            margin: -10px 0 0;
            font-size: 0.78rem;
            color: #64748B;
        }
        .inquiry-alert {
            padding: 11px 14px;
            border-radius: 8px;
            font-size: 0.83rem;
            font-weight: 600;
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
        .status-closed {
            background-color: #E2E8F0;
            color: #334155;
        }
        .inquiry-not-found {
            text-align: center;
            padding: 32px 18px;
        }
        .inquiry-not-found p {
            color: #475569;
            font-size: 0.9rem;
            margin: 10px 0 20px;
        }
        .btn-back-inquiries {
            display: inline-block;
            background-color: #F8DF94;
            color: #173B61;
            font-family: 'Inter', sans-serif;
            font-size: 0.82rem;
            font-weight: 700;
            padding: 10px 22px;
            border-radius: 6px;
            text-decoration: none;
        }
        .btn-back-inquiries:hover {
            background-color: #F2D275;
        }
        .detail-closed-note {
            margin-right: auto;
            font-size: 0.8rem;
            color: #64748B;
        }
        .detail-footer-actions {
            flex-wrap: wrap;
        }
        .inquiry-alert-warning {
            background: #FFF6DD;
            border: 1px solid #F3D172;
            color: #7A5200;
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
            <?php if ($loadError !== ''): ?>
                <div class="inquiry-not-found">
                    <h1 class="detail-card-heading">Unable to Load Inquiry</h1>
                    <p><?= htmlspecialchars($loadError, ENT_QUOTES, 'UTF-8') ?></p>
                    <a href="general-inquiries.php" class="btn-back-inquiries">Back to General Inquiries</a>
                </div>

            <?php elseif ($notFound || !$inquiry): ?>
                <div class="inquiry-not-found">
                    <h1 class="detail-card-heading">General Inquiry Not Found</h1>
                    <p>The requested inquiry does not exist or may have been removed.</p>
                    <a href="general-inquiries.php" class="btn-back-inquiries">Back to General Inquiries</a>
                </div>

            <?php else: ?>
                <?php
                    $inquiryCode    = formatInquiryCode((int) $inquiry['general_inquiry_id']);
                    $statusLabel    = (string) $inquiry['status'];
                    $phoneDisplay   = trim((string) ($inquiry['phone'] ?? '')) !== '' ? (string) $inquiry['phone'] : '—';
                    $createdDisplay = formatDateTime($inquiry['created_at'] ?? null);
                    $reviewerName   = trim((string) ($inquiry['replied_by_name'] ?? ''));

                    $statusBadgeClass = match ($statusLabel) {
                        'Answered' => 'status-confirmed',
                        'Closed'   => 'status-closed',
                        default    => 'status-pending',
                    };

                    $isPending  = ($statusLabel === 'Pending');
                    $isAnswered = ($statusLabel === 'Answered');
                    $isPost     = ($_SERVER['REQUEST_METHOD'] === 'POST');

                    $replyValue = ($isPost && array_key_exists('admin_reply', $_POST))
                        ? (string) $_POST['admin_reply']
                        : (string) ($inquiry['admin_reply'] ?? '');

                    $replyLabelText = $isPending ? 'Reply to Inquiry' : 'Replied Message';
                    if (!$isPending && $reviewerName !== '') {
                        $replyLabelText .= " (Replied by {$reviewerName})";
                    }
                ?>

                <div class="detail-card-top">
                    <div class="inquiry-header-meta">
                        <h1 class="detail-card-heading">General Inquiry: <?= htmlspecialchars($inquiryCode, ENT_QUOTES, 'UTF-8') ?></h1>
                        <span class="status-badge <?= htmlspecialchars($statusBadgeClass, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                    <a href="general-inquiries.php" class="detail-close-x" title="Close" aria-label="Back to General Inquiries">&times;</a>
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

                <div class="detail-grid-two">
                    <div class="detail-field">
                        <label for="fullName">Full Name</label>
                        <input type="text" id="fullName" class="detail-input" value="<?= htmlspecialchars((string) $inquiry['full_name'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                    </div>

                    <div class="detail-field">
                        <label for="emailAddress">Email Address</label>
                        <input type="text" id="emailAddress" class="detail-input" value="<?= htmlspecialchars((string) $inquiry['email'], ENT_QUOTES, 'UTF-8') ?>" readonly>
                    </div>
                </div>

                <div class="detail-grid-two">
                    <div class="detail-field">
                        <label for="phoneNumber">Phone Number</label>
                        <input type="text" id="phoneNumber" class="detail-input" value="<?= htmlspecialchars($phoneDisplay, ENT_QUOTES, 'UTF-8') ?>" readonly>
                    </div>
                    <div></div>
                </div>

                <div class="detail-field">
                    <label for="inquiryText">Inquiry</label>
                    <textarea id="inquiryText" class="detail-textarea inquiry-box-area" readonly><?= htmlspecialchars((string) ($inquiry['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <?php if ($isPending): ?>
                    <form method="POST" action="" id="sendReplyForm" style="display:flex; flex-direction:column; gap:18px; margin:0;">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="send_reply">
                        <input type="hidden" name="inquiry_id" value="<?= (int) $inquiry['general_inquiry_id'] ?>">

                        <div class="detail-field">
                            <label id="replyFieldLabel" for="replyText"><?= htmlspecialchars($replyLabelText, ENT_QUOTES, 'UTF-8') ?></label>
                            <textarea id="replyText" name="admin_reply" class="detail-textarea reply-box-area" maxlength="5000" placeholder="Write a reply..." required><?= htmlspecialchars($replyValue, ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <div class="detail-footer-actions">
                            <span class="detail-status-msg" id="detailStatusMsg" style="color:#7A2323;" aria-live="polite"></span>
                            <button type="submit" id="primaryActionBtn" class="btn-gold-action">Send Reply</button>
                        </div>
                    </form>

                <?php else: ?>
                    <div class="detail-field">
                        <label id="replyFieldLabel" for="replyText"><?= htmlspecialchars($replyLabelText, ENT_QUOTES, 'UTF-8') ?></label>
                        <textarea id="replyText" class="detail-textarea reply-box-area" readonly><?= htmlspecialchars(trim((string) ($inquiry['admin_reply'] ?? '')) !== '' ? (string) $inquiry['admin_reply'] : 'No reply recorded.', ENT_QUOTES, 'UTF-8') ?></textarea>
                    </div>

                    <div class="detail-footer-actions">
                        <?php if ($isAnswered): ?>
                            <span class="detail-closed-note">Closing archives this inquiry and hides it from the active list.</span>
                            <form
                                method="POST"
                                action=""
                                id="closeInquiryForm"
                                data-inquiry-code="<?= htmlspecialchars($inquiryCode, ENT_QUOTES, 'UTF-8') ?>"
                                style="margin:0;"
                            >
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="action" value="close_inquiry">
                                <input type="hidden" name="inquiry_id" value="<?= (int) $inquiry['general_inquiry_id'] ?>">
                                <button type="submit" id="primaryActionBtn" class="btn-gold-action">Close this Inquiry</button>
                            </form>
                        <?php else: ?>
                            <span class="detail-closed-note">This inquiry is closed and archived.</span>
                            <a href="general-inquiries.php" class="btn-back-inquiries">Back to General Inquiries</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>

    </main>

    <script>
    const sendReplyForm = document.getElementById('sendReplyForm');
    const replyTextarea = document.getElementById('replyText');
    const statusMsg = document.getElementById('detailStatusMsg');
    const closeInquiryForm = document.getElementById('closeInquiryForm');

    if (sendReplyForm && replyTextarea) {
        sendReplyForm.addEventListener('submit', (e) => {
            if (replyTextarea.value.trim() === '') {
                e.preventDefault();
                if (statusMsg) {
                    statusMsg.textContent = 'Please write a reply before sending.';
                }
                replyTextarea.focus();
            } else if (statusMsg) {
                statusMsg.textContent = '';
            }
        });
    }

    if (closeInquiryForm) {
        closeInquiryForm.addEventListener('submit', (e) => {
            const code = closeInquiryForm.dataset.inquiryCode || 'this inquiry';
            if (!confirm(`Close and archive ${code}? It will be hidden from the General Inquiries list while staying saved in the database.`)) {
                e.preventDefault();
            }
        });
    }
    </script>

</body>
</html>