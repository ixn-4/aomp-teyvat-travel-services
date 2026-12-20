<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: 0');

$requestedPkgId = (int) ($_GET['package_id'] ?? 0);
$nextPage = $requestedPkgId > 0
    ? 'package-inquiry.php?package_id=' . $requestedPkgId
    : 'package-inquiry.php';

$clientId = (int) ($_SESSION['client_id'] ?? 0);
if (empty($_SESSION['is_authenticated']) || $clientId <= 0) {
    header('Location: login.php?next=' . rawurlencode($nextPage));
    exit;
}

$rootDir = dirname(__DIR__);
require_once $rootDir . '/config/db.php';

if (empty($_SESSION['package_inquiry_csrf'])) {
    $_SESSION['package_inquiry_csrf'] = bin2hex(random_bytes(32));
}

$esc = static function (string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
};

$textLength = static function (string $value): int {
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
};

$formatPhp = static function (float|int|string $amount): string {
    $value    = (float) $amount;
    $decimals = ((int) round($value * 100) % 100 === 0) ? 0 : 2;
    return 'Php ' . number_format($value, $decimals);
};

$formatDuration = static function (int $days, int $nights): string {
    $d = max(1, $days);
    $n = max(0, $nights);
    return sprintf('%d %s / %d %s', $d, $d === 1 ? 'Day' : 'Days', $n, $n === 1 ? 'Night' : 'Nights');
};

$formatDisplayTitle = static function (string $nationName, string $pkgTitle): string {
    $n = trim($nationName);
    $t = trim($pkgTitle);
    if ($n === '') {
        return $t !== '' ? $t : 'Travel Package';
    }
    if ($t === '' || stripos($t, $n) !== false) {
        return $t !== '' ? $t : $n;
    }
    return $n . ' — ' . $t;
};

$resolveClientImage = static function (string $root, ?string $rawPath, string $fallback): string {
    $path = trim((string) $rawPath);
    if ($path === '' || preg_match('#^[a-z][a-z0-9+.-]*:#i', $path) && !preg_match('#^https?://#i', $path)) {
        return $fallback;
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    $normalized = (string) preg_replace('#^(\.\./|\./|/)+#', '', str_replace('\\', '/', $path));
    if ($normalized === '' || str_contains($normalized, '../')) {
        return $fallback;
    }
    if (is_file($root . '/' . $normalized)) {
        return '../' . $normalized;
    }
    if (!str_contains($normalized, '/') && is_file($root . '/assets/images/' . $normalized)) {
        return '../assets/images/' . $normalized;
    }
    return $fallback;
};

$computeReturnDate = static function (string $startYmd, int $numDays): array {
    $start = DateTimeImmutable::createFromFormat('Y-m-d', $startYmd);
    if ($start === false) {
        return ['start_label' => $startYmd, 'return_label' => '—'];
    }
    $end = $start->modify('+' . (max(1, $numDays) - 1) . ' days');
    return [
        'start_label'  => $start->format('M j, Y'),
        'return_label' => $end->format('M j, Y'),
    ];
};

$travelerName   = trim((string) ($_SESSION['full_name'] ?? 'Traveler'));
$prefillEmail   = trim((string) ($_SESSION['email'] ?? ''));
$prefillPhone   = trim((string) ($_SESSION['phone_number'] ?? ''));
$prefillAge     = '';
$clientInitials = 'T';

try {
    $clientStmt = $pdo->prepare('
        SELECT client_id, full_name, email, phone, age
        FROM clients
        WHERE client_id = :client_id
        LIMIT 1
    ');
    $clientStmt->execute([':client_id' => $clientId]);
    $clientRow = $clientStmt->fetch(PDO::FETCH_ASSOC);

    if ($clientRow === false) {
        $_SESSION = [];
        session_destroy();
        header('Location: login.php?next=' . rawurlencode($nextPage));
        exit;
    }

    $travelerName = trim((string) ($clientRow['full_name'] ?? '')) ?: 'Traveler';
    $prefillEmail = trim((string) ($clientRow['email'] ?? ''));
    $prefillPhone = trim((string) ($clientRow['phone'] ?? ''));
    $prefillAge   = (string) ((int) ($clientRow['age'] ?? 0) ?: '');

    $_SESSION['full_name']     = $travelerName;
    $_SESSION['traveler_name'] = $travelerName;
    $_SESSION['name']          = $travelerName;
    $_SESSION['client_name']   = $travelerName;
    $_SESSION['email']         = $prefillEmail;
    $_SESSION['phone_number']  = $prefillPhone;
} catch (PDOException $e) {
    error_log('Package inquiry client lookup failed (client_id=' . $clientId . '): ' . $e->getMessage());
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

$packagesById = [];
$jsPayload    = [];
$dbLoadError  = '';

try {
    $pkgStmt = $pdo->query("
        SELECT
            p.package_id,
            p.destination_id,
            p.package_title,
            p.price,
            p.num_days,
            p.num_nights,
            p.image_path,
            d.nation_name,
            d.banner_image
        FROM packages p
        LEFT JOIN destinations d ON d.destination_id = p.destination_id
        WHERE p.status = 'active'
        ORDER BY p.is_featured DESC, d.nation_name ASC, p.package_id ASC
    ");

    foreach ($pkgStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $pkgId      = (int) $row['package_id'];
        $nationName = trim((string) ($row['nation_name'] ?? ''));
        $pkgTitle   = trim((string) ($row['package_title'] ?? ''));
        $days       = max(1, (int) $row['num_days']);
        $nights     = max(0, (int) $row['num_nights']);
        $price      = (float) $row['price'];
        $fallback   = '../assets/images/mondstadt-packages.svg';
        $destImg    = $resolveClientImage($rootDir, $row['banner_image'] ?? null, $fallback);
        $img        = $resolveClientImage($rootDir, $row['image_path'] ?? null, $destImg);

        $packagesById[$pkgId] = [
            'package_id'    => $pkgId,
            'nation_name'   => $nationName,
            'package_title' => $pkgTitle,
            'display_title' => $formatDisplayTitle($nationName, $pkgTitle),
            'num_days'      => $days,
            'num_nights'    => $nights,
            'duration'      => $formatDuration($days, $nights),
            'price'         => $price,
            'price_text'    => $formatPhp($price),
            'image'         => $img,
            'itineraries'   => [],
            'schedules'     => [],
        ];
    }

    $itStmt = $pdo->query("
        SELECT i.package_id, i.location_title
        FROM itineraries i
        INNER JOIN packages p ON p.package_id = i.package_id
        WHERE p.status = 'active'
        ORDER BY i.itinerary_id ASC
    ");
    foreach ($itStmt->fetchAll(PDO::FETCH_ASSOC) as $itRow) {
        $pId   = (int) $itRow['package_id'];
        $title = trim((string) ($itRow['location_title'] ?? ''));
        if ($title !== '' && isset($packagesById[$pId])) {
            $packagesById[$pId]['itineraries'][] = $title;
        }
    }

    $schStmt = $pdo->query("
        SELECT
            ps.schedule_id,
            ps.package_id,
            ps.start_date,
            ps.max_slots,
            ps.booked_slots
        FROM package_schedules ps
        INNER JOIN packages p ON p.package_id = ps.package_id
        WHERE p.status = 'active'
          AND ps.status = 'Open'
          AND ps.start_date >= CURDATE()
          AND ps.booked_slots < ps.max_slots
        ORDER BY ps.start_date ASC, ps.schedule_id ASC
    ");
    foreach ($schStmt->fetchAll(PDO::FETCH_ASSOC) as $sRow) {
        $pId       = (int) $sRow['package_id'];
        $remaining = (int) $sRow['max_slots'] - (int) $sRow['booked_slots'];
        if ($remaining <= 0 || !isset($packagesById[$pId])) {
            continue;
        }
        $dates = $computeReturnDate((string) $sRow['start_date'], $packagesById[$pId]['num_days']);
        $packagesById[$pId]['schedules'][] = [
            'schedule_id'     => (int) $sRow['schedule_id'],
            'start_date'      => (string) $sRow['start_date'],
            'start_label'     => $dates['start_label'],
            'return_label'    => $dates['return_label'],
            'remaining_slots' => $remaining,
        ];
    }

    foreach ($packagesById as $pkgId => $pkg) {
        $jsPayload[(string) $pkgId] = [
            'packageId'    => $pkgId,
            'displayTitle' => $pkg['display_title'],
            'duration'     => $pkg['duration'],
            'price'        => $pkg['price'],
            'priceText'    => $pkg['price_text'],
            'image'        => $pkg['image'],
            'itineraries'  => $pkg['itineraries'],
            'schedules'    => $pkg['schedules'],
        ];
    }
} catch (PDOException $e) {
    error_log('Package inquiry catalog query failed: ' . $e->getMessage());
    $dbLoadError = 'Unable to load available packages right now. Please refresh shortly.';
}

$formErrors  = [];
$fieldErrors = [];
$formValues  = [
    'package_id'    => ($requestedPkgId > 0 && isset($packagesById[$requestedPkgId])) ? $requestedPkgId : 0,
    'schedule_id'   => 0,
    'num_travelers' => 1,
    'message'       => '',
];

$submittedReceipt = null;
if (isset($_GET['submitted']) && is_array($_SESSION['pkg_inquiry_success'] ?? null)) {
    $submittedReceipt = $_SESSION['pkg_inquiry_success'];
    unset($_SESSION['pkg_inquiry_success']);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $postedToken   = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
    $rawPkgId      = is_string($_POST['package_id'] ?? null) ? trim($_POST['package_id']) : '';
    $rawScheduleId = is_string($_POST['schedule_id'] ?? null) ? trim($_POST['schedule_id']) : '';
    $rawTravelers  = is_string($_POST['num_travelers'] ?? null) ? trim($_POST['num_travelers']) : '';
    $message       = is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '';

    $pkgId      = preg_match('/^[1-9]\d*$/', $rawPkgId) ? (int) $rawPkgId : 0;
    $scheduleId = preg_match('/^[1-9]\d*$/', $rawScheduleId) ? (int) $rawScheduleId : 0;
    $travelers  = preg_match('/^[1-9]\d*$/', $rawTravelers) ? (int) $rawTravelers : 0;

    $formValues = [
        'package_id'    => $pkgId,
        'schedule_id'   => $scheduleId,
        'num_travelers' => max(1, $travelers),
        'message'       => $message,
    ];

    if (!hash_equals((string) $_SESSION['package_inquiry_csrf'], $postedToken)) {
        $formErrors[] = 'Your session expired. Please refresh the page and try again.';
    }

    if ($pkgId <= 0) {
        $fieldErrors['package_id'] = 'Please select a travel package.';
    }

    if ($scheduleId <= 0) {
        $fieldErrors['schedule_id'] = 'Please select an available departure date.';
    }

    if ($travelers < 1) {
        $fieldErrors['num_travelers'] = 'Please enter at least 1 traveler.';
    }

    if ($textLength($message) > 2000) {
        $fieldErrors['message'] = 'Message must be 2,000 characters or fewer.';
    }

    if (!$formErrors && !$fieldErrors) {
        try {
            $verifyPkg = $pdo->prepare("
                SELECT p.package_id, p.package_title, p.price, p.num_days, p.num_nights, d.nation_name
                FROM packages p
                LEFT JOIN destinations d ON d.destination_id = p.destination_id
                WHERE p.package_id = :pkg_id AND p.status = 'active'
                LIMIT 1
            ");
            $verifyPkg->execute([':pkg_id' => $pkgId]);
            $pkgRow = $verifyPkg->fetch(PDO::FETCH_ASSOC);

            if ($pkgRow === false) {
                $fieldErrors['package_id'] = 'The selected package is no longer available.';
            } else {
                $verifySch = $pdo->prepare("
                    SELECT schedule_id, start_date, max_slots, booked_slots
                    FROM package_schedules
                    WHERE schedule_id = :schedule_id
                      AND package_id = :package_id
                      AND status = 'Open'
                      AND start_date >= CURDATE()
                    LIMIT 1
                ");
                $verifySch->execute([
                    ':schedule_id' => $scheduleId,
                    ':package_id'  => $pkgId,
                ]);
                $schRow = $verifySch->fetch(PDO::FETCH_ASSOC);

                if ($schRow === false) {
                    $fieldErrors['schedule_id'] = 'The selected departure date is no longer open.';
                } else {
                    $remainingSlots = (int) $schRow['max_slots'] - (int) $schRow['booked_slots'];
                    if ($remainingSlots <= 0) {
                        $fieldErrors['schedule_id'] = 'This departure date is already full.';
                    } elseif ($travelers > $remainingSlots) {
                        $fieldErrors['num_travelers'] = sprintf(
                            'Only %d %s remaining for this departure date.',
                            $remainingSlots,
                            $remainingSlots === 1 ? 'slot is' : 'slots are'
                        );
                    }
                }
            }

            if (!$fieldErrors) {
                $unitPrice  = (float) $pkgRow['price'];
                $totalPrice = round($unitPrice * $travelers, 2);

                $insertStmt = $pdo->prepare("
                    INSERT INTO package_inquiries (
                        client_id,
                        package_id,
                        schedule_id,
                        num_travelers,
                        total_price,
                        message,
                        status
                    ) VALUES (
                        :client_id,
                        :package_id,
                        :schedule_id,
                        :num_travelers,
                        :total_price,
                        :message,
                        'Pending'
                    )
                ");
                $insertStmt->execute([
                    ':client_id'     => $clientId,
                    ':package_id'    => $pkgId,
                    ':schedule_id'   => $scheduleId,
                    ':num_travelers' => $travelers,
                    ':total_price'   => number_format($totalPrice, 2, '.', ''),
                    ':message'       => $message !== '' ? $message : null,
                ]);

                $newInquiryId = (int) $pdo->lastInsertId();
                $dates        = $computeReturnDate((string) $schRow['start_date'], (int) $pkgRow['num_days']);

                $_SESSION['package_inquiry_csrf'] = bin2hex(random_bytes(32));
                $_SESSION['pkg_inquiry_success']  = [
                    'reference'    => 'TTS-PI-' . str_pad((string) $newInquiryId, 4, '0', STR_PAD_LEFT),
                    'package_name' => $formatDisplayTitle((string) ($pkgRow['nation_name'] ?? ''), (string) $pkgRow['package_title']),
                    'duration'     => $formatDuration((int) $pkgRow['num_days'], (int) $pkgRow['num_nights']),
                    'travelers'    => $travelers,
                    'unit_price'   => $formatPhp($unitPrice),
                    'total_price'  => $formatPhp($totalPrice),
                    'departure'    => $dates['start_label'],
                    'return_date'  => $dates['return_label'],
                    'name'         => $travelerName,
                    'email'        => $prefillEmail,
                    'phone'        => $prefillPhone !== '' ? $prefillPhone : '—',
                ];

                header('Location: package-inquiry.php?submitted=' . $newInquiryId);
                exit;
            }
        } catch (PDOException $e) {
            error_log('Package inquiry insert failed (client_id=' . $clientId . '): ' . $e->getMessage());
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
    <title>Teyvat Travel Services - Package Inquiry</title>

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
        </section>

        <!-- ==================== PACKAGE INQUIRY LAYOUT ==================== -->
        <section class="pkg-inquiry-section">
            <div class="pkg-inquiry-grid">

                <!-- LEFT COLUMN: INQUIRY FORM -->
                <section class="pkg-form-card">
                    <h2 class="client-form-title<?= $submittedReceipt !== null ? ' pkg-hidden' : '' ?>" id="pkgFormHeading">Package Inquiry Form</h2>

                    <?php if ($dbLoadError !== '' || !empty($formErrors)): ?>
                        <div class="auth-error" id="serverPkgError" role="alert">
                            <?php if ($dbLoadError !== ''): ?>
                                <p><?= $esc($dbLoadError) ?></p>
                            <?php endif; ?>
                            <?php foreach ($formErrors as $err): ?>
                                <p><?= $esc($err) ?></p>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="auth-error" id="clientPkgError" role="alert" hidden></div>

                    <form id="packageInquiryForm" class="client-form<?= $submittedReceipt !== null ? ' pkg-hidden' : '' ?>" method="post" action="package-inquiry.php" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= $esc((string) $_SESSION['package_inquiry_csrf']) ?>">

                        <!-- TRAVEL DETAILS -->
                        <div class="pkg-travel-details">
                            <h3 class="pkg-section-heading">Travel Details</h3>

                            <div class="client-form-group">
                                <label for="pkgSelect">Travel Package <span class="required-star">*</span></label>
                                <select id="pkgSelect" name="package_id" class="client-input pkg-select<?= isset($fieldErrors['package_id']) ? ' invalid' : '' ?>" required>
                                    <option value="">Choose a travel package</option>
                                    <?php foreach ($packagesById as $pkgId => $pkg): ?>
                                        <option value="<?= (int) $pkgId ?>"<?= $formValues['package_id'] === $pkgId ? ' selected' : '' ?>>
                                            <?= $esc($pkg['display_title'] . ' — ' . $pkg['duration'] . ' (' . $pkg['price_text'] . ' per person)') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="client-error-msg" id="pkgSelectError"><?= $esc($fieldErrors['package_id'] ?? '') ?></small>
                            </div>

                            <div class="client-form-row">
                                <div class="client-form-group">
                                    <label for="scheduleSelect">Departure Date <span class="required-star">*</span></label>
                                    <select id="scheduleSelect" name="schedule_id" class="client-input pkg-select<?= isset($fieldErrors['schedule_id']) ? ' invalid' : '' ?>" disabled required>
                                        <option value="">Choose a package first</option>
                                    </select>
                                    <small class="client-error-msg" id="scheduleSelectError"><?= $esc($fieldErrors['schedule_id'] ?? '') ?></small>
                                </div>

                                <div class="client-form-group">
                                    <label for="returnDateDisplay">Return Date</label>
                                    <input type="text" id="returnDateDisplay" class="client-input" value="—" readonly>
                                </div>
                            </div>

                            <div class="client-form-group pkg-slots-group">
                                <label>Available Slots</label>
                                <span id="pkgAvailableSlots" class="pkg-slots-value">—</span>
                                <small class="client-error-msg" id="pkgSlotsError"></small>
                            </div>

                            <div class="client-form-row pkg-travelers-total-row">
                                <div class="pkg-travelers-col">
                                    <label for="numTravelers">Number of Travelers <span class="required-star">*</span></label>
                                    <div class="traveler-stepper">
                                        <button type="button" class="stepper-btn" id="decrementTravelers" aria-label="Decrease number of travelers">&minus;</button>
                                        <span class="stepper-value" id="travelerCountDisplay"><?= (int) $formValues['num_travelers'] ?></span>
                                        <button type="button" class="stepper-btn" id="incrementTravelers" aria-label="Increase number of travelers">+</button>
                                    </div>
                                    <input type="hidden" id="numTravelers" name="num_travelers" value="<?= (int) $formValues['num_travelers'] ?>">
                                    <small class="client-error-msg" id="numTravelersError"><?= $esc($fieldErrors['num_travelers'] ?? '') ?></small>
                                </div>
                                <div class="pkg-total-col">
                                    <div class="pkg-total-label">Total Price</div>
                                    <div class="pkg-total-value pkg-total-placeholder" id="pkgTotalDisplay">Select a package</div>
                                </div>
                            </div>
                        </div>

                        <!-- TRAVELER DETAILS (FROM ACCOUNT PROFILE) -->
                        <div class="pkg-traveler-details">
                            <h3 class="pkg-section-heading">Traveler Details</h3>

                            <div class="client-form-row pkg-name-email-row">
                                <div class="client-form-group">
                                    <label for="pkgFullName">Full Name</label>
                                    <input type="text" id="pkgFullName" class="client-input" value="<?= $esc($travelerName) ?>" readonly>
                                </div>

                                <div class="client-form-group">
                                    <label for="pkgEmail">Email Address</label>
                                    <input type="email" id="pkgEmail" class="client-input" value="<?= $esc($prefillEmail) ?>" readonly>
                                </div>
                            </div>

                            <div class="client-form-row pkg-phone-age-row">
                                <div class="client-form-group">
                                    <label for="pkgPhone">Phone Number</label>
                                    <input type="tel" id="pkgPhone" class="client-input" value="<?= $esc($prefillPhone) ?>" readonly>
                                </div>

                                <div class="client-form-group">
                                    <label for="pkgAge">Age</label>
                                    <input type="text" id="pkgAge" class="client-input" value="<?= $esc($prefillAge) ?>" readonly>
                                </div>
                            </div>

                            <div class="client-form-group">
                                <label for="pkgMessage">Message / Request</label>
                                <textarea id="pkgMessage" name="message" class="client-textarea pkg-textarea<?= isset($fieldErrors['message']) ? ' invalid' : '' ?>" maxlength="2000" placeholder="Accessibility needs, preferred activities, or anything we should know..."><?= $esc($formValues['message']) ?></textarea>
                                <small class="client-error-msg" id="pkgMessageError"><?= $esc($fieldErrors['message'] ?? '') ?></small>
                            </div>
                        </div>

                        <p class="client-consent-text">
                            By submitting, you agree that our travel team may contact you about this inquiry.
                        </p>

                        <div class="client-form-actions">
                            <button type="submit" class="btn-pkg-submit">Inquire</button>
                        </div>
                    </form>

                    <!-- POST-SUBMIT INVOICE / ITEMIZED SUMMARY -->
                    <div id="pkgConfirm" class="pkg-confirm<?= $submittedReceipt === null ? ' pkg-hidden' : '' ?>">
                        <h2 class="client-form-title">Inquiry Submitted</h2>
                        <p class="pkg-invoice-ref"><strong>Inquiry Reference:</strong> <?= $esc((string) ($submittedReceipt['reference'] ?? '—')) ?></p>

                        <div class="pkg-invoice-grid">
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Package</span>
                                <span class="pkg-invoice-value"><?= $esc((string) ($submittedReceipt['package_name'] ?? '—')) ?></span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Duration</span>
                                <span class="pkg-invoice-value"><?= $esc((string) ($submittedReceipt['duration'] ?? '—')) ?></span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Travelers</span>
                                <span class="pkg-invoice-value"><?= $esc((string) ($submittedReceipt['travelers'] ?? '—')) ?></span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Unit Price</span>
                                <span class="pkg-invoice-value"><?= $esc((string) ($submittedReceipt['unit_price'] ?? '—')) ?></span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Estimated Total</span>
                                <span class="pkg-invoice-value"><?= $esc((string) ($submittedReceipt['total_price'] ?? '—')) ?></span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Departure Date</span>
                                <span class="pkg-invoice-value"><?= $esc((string) ($submittedReceipt['departure'] ?? '—')) ?></span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Return Date</span>
                                <span class="pkg-invoice-value"><?= $esc((string) ($submittedReceipt['return_date'] ?? '—')) ?></span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Status</span>
                                <span class="pkg-invoice-value pkg-status">Pending</span>
                            </div>
                        </div>

                        <div class="pkg-invoice-contact">
                            <p><strong>Contact:</strong> <?= $esc((string) ($submittedReceipt['name'] ?? '—')) ?> &middot; <?= $esc((string) ($submittedReceipt['email'] ?? '—')) ?> &middot; <?= $esc((string) ($submittedReceipt['phone'] ?? '—')) ?></p>
                        </div>

                        <a href="package-inquiry.php" class="btn-reset-inquiry" style="display:inline-flex; align-items:center; justify-content:center;">Send Another Inquiry</a>
                    </div>
                </section>

                <!-- RIGHT COLUMN: STATE 1 (W/O PACKAGE) & STATE 2 (W PACKAGE) -->
            <aside class="pkg-sidebar-card">

                <!-- STATE 1: W/O PACKAGE (USING EXPORTED PACKAGE OPTION CARDS) -->
                <div id="withoutPackageState">
                    <h2 class="client-form-title pkg-sidebar-title">Travel Packages</h2>
                    <div class="pkg-sidebar-subhead">No package selected</div>
                    <p class="pkg-sidebar-hint">Find your next journey below. Choose a package to complete your travel details.</p>

                    <div class="pkg-options-list">
                    <?php if (empty($packagesById)): ?>
                        <p class="pkg-sidebar-hint" style="margin-bottom:0;">No active packages are available right now.</p>
                    <?php else: ?>
                        <?php foreach ($packagesById as $pkgId => $pkg): ?>
                            <?php $openCount = count($pkg['schedules']); ?>
                            <article class="pkg-db-option-card" data-package="<?= (int) $pkgId ?>">
                                <img src="<?= $esc($pkg['image']) ?>" alt="<?= $esc($pkg['display_title']) ?>" class="pkg-db-option-img">
                                <div class="pkg-db-option-body">
                                    <div class="pkg-db-option-title"><?= $esc($pkg['display_title']) ?></div>
                                    <div class="pkg-db-option-meta">
                                        <?= $esc($pkg['duration']) ?> &middot; <?= $esc($pkg['price_text']) ?>
                                    </div>
                                    <div class="pkg-db-option-meta">
                                        <?= $openCount === 0 ? 'No open schedules yet' : $openCount . ($openCount === 1 ? ' open date' : ' open dates') ?>
                                    </div>
                                    <button type="button" class="pkg-db-choose-btn" data-package="<?= (int) $pkgId ?>">
                                        Choose Package
                                    </button>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                    <p class="pkg-estimate-note">
                        Your estimate will appear after you choose a package and number of travelers.
                    </p>
                </div>

                <!-- STATE 2: W PACKAGE -->
                <div id="withPackageState" class="pkg-hidden">
                    <div class="chosen-pkg-header-row">
                        <h2 class="client-form-title pkg-sidebar-title">Chosen Package</h2>
                        <button type="button" class="btn-change-pkg" id="changePackageBtn">Change</button>
                    </div>

                    <img src="../assets/images/mondstadt-package-option.png" alt="Selected Package" class="chosen-pkg-banner" id="chosenPkgImage">

                    <div class="chosen-pkg-eyebrow">YOUR SELECTED PACKAGE</div>
                    <h3 class="chosen-pkg-name" id="chosenPkgName">Mondstadt</h3>
                    <div class="chosen-pkg-duration" id="chosenPkgDuration">3 Days / 2 Nights</div>

                    <div class="chosen-pkg-eyebrow">YOUR ITINERARY</div>
                    <ul class="chosen-pkg-itinerary" id="chosenPkgItinerary">
                        <li>Cider Lake</li>
                        <li>Windrise</li>
                        <li>Cathedral of Mondstadt</li>
                    </ul>

                    <div class="chosen-pkg-unit-price" id="chosenPkgUnitPrice">Php 12,500 per person</div>

                    <p class="pkg-estimate-note">
                        Package price &times; number of travelers.<br>
                        Exclusions are not included in this estimate.
                    </p>
                </div>

            </aside>
        </div>
    </main>


    <script type="application/json" id="pkgInquiryData"><?= json_encode([
        'packages'           => (object) $jsPayload,
        'initialPackageId'   => $formValues['package_id'] > 0 ? (string) $formValues['package_id'] : '',
        'initialScheduleId'  => $formValues['schedule_id'] > 0 ? (string) $formValues['schedule_id'] : '',
        'initialTravelers'   => (int) $formValues['num_travelers'],
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?>
    </script>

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

        const dataEl = document.getElementById("pkgInquiryData");
        const form = document.getElementById("packageInquiryForm");
        if (!dataEl || !form) return;

        let payload = { packages: {}, initialPackageId: "", initialScheduleId: "", initialTravelers: 1 };
        try { payload = JSON.parse(dataEl.textContent || "{}"); } catch (e) { console.error(e); }

        const packages = payload.packages || {};
        const pkgSelect = document.getElementById("pkgSelect");
        const scheduleSelect = document.getElementById("scheduleSelect");
        const returnDateDisplay = document.getElementById("returnDateDisplay");
        const slotsEl = document.getElementById("pkgAvailableSlots");
        const decBtn = document.getElementById("decrementTravelers");
        const incBtn = document.getElementById("incrementTravelers");
        const countDisplay = document.getElementById("travelerCountDisplay");
        const numTravelersInput = document.getElementById("numTravelers");
        const totalDisplay = document.getElementById("pkgTotalDisplay");
        const messageInput = document.getElementById("pkgMessage");

        const withoutState = document.getElementById("withoutPackageState");
        const withState = document.getElementById("withPackageState");
        const changeBtn = document.getElementById("changePackageBtn");
        const chosenImg = document.getElementById("chosenPkgImage");
        const chosenName = document.getElementById("chosenPkgName");
        const chosenDuration = document.getElementById("chosenPkgDuration");
        const chosenItinerary = document.getElementById("chosenPkgItinerary");
        const chosenPrice = document.getElementById("chosenPkgUnitPrice");

        const clientErrorBox = document.getElementById("clientPkgError");
        const serverErrorBox = document.getElementById("serverPkgError");
        const pkgError = document.getElementById("pkgSelectError");
        const schError = document.getElementById("scheduleSelectError");
        const slotsError = document.getElementById("pkgSlotsError");
        const travError = document.getElementById("numTravelersError");
        const msgError = document.getElementById("pkgMessageError");

        let currentPkg = null;
        let currentSchedule = null;
        let travelers = Math.max(1, Number(payload.initialTravelers) || 1);

        function formatPhp(amount) {
            const value = Number(amount) || 0;
            const hasCents = Math.round(value * 100) % 100 !== 0;
            return "Php " + value.toLocaleString("en-PH", {
                minimumFractionDigits: hasCents ? 2 : 0,
                maximumFractionDigits: hasCents ? 2 : 0
            });
        }

        function updateTotal() {
            countDisplay.textContent = String(travelers);
            numTravelersInput.value = String(travelers);

            if (!currentPkg) {
                totalDisplay.textContent = "Select a package";
                totalDisplay.classList.add("pkg-total-placeholder");
                return;
            }
            totalDisplay.textContent = formatPhp(currentPkg.price * travelers);
            totalDisplay.classList.remove("pkg-total-placeholder");
        }

        function applySchedule(scheduleId) {
            currentSchedule = null;
            if (currentPkg && scheduleId) {
                currentSchedule = currentPkg.schedules.find((s) => String(s.schedule_id) === String(scheduleId)) || null;
            }

            if (!currentSchedule) {
                returnDateDisplay.value = "—";
                slotsEl.textContent = currentPkg && currentPkg.schedules.length === 0 ? "0" : "—";
                travelers = 1;
                updateTotal();
                return;
            }

            returnDateDisplay.value = currentSchedule.return_label;
            slotsEl.textContent = String(currentSchedule.remaining_slots);
            slotsError.textContent = "";
            if (travelers > currentSchedule.remaining_slots) {
                travelers = currentSchedule.remaining_slots;
            }
            if (travelers < 1) travelers = 1;
            updateTotal();
        }

        function populateSchedules(pkg, preferredId) {
            scheduleSelect.replaceChildren();
            slotsError.textContent = "";

            if (!pkg) {
                const opt = new Option("Choose a package first", "");
                scheduleSelect.appendChild(opt);
                scheduleSelect.disabled = true;
                applySchedule("");
                return;
            }

            if (!pkg.schedules.length) {
                scheduleSelect.appendChild(new Option("No open departure dates available", ""));
                scheduleSelect.disabled = true;
                slotsError.textContent = "Please choose another package or submit a general inquiry.";
                applySchedule("");
                return;
            }

            scheduleSelect.disabled = false;
            scheduleSelect.appendChild(new Option("Select a departure date", ""));
            pkg.schedules.forEach((s) => {
                const label = `${s.start_label} (${s.remaining_slots} ${s.remaining_slots === 1 ? "slot" : "slots"} left)`;
                scheduleSelect.appendChild(new Option(label, String(s.schedule_id)));
            });

            const match = preferredId && pkg.schedules.some((s) => String(s.schedule_id) === String(preferredId));
            scheduleSelect.value = match ? String(preferredId) : "";
            applySchedule(scheduleSelect.value);
        }

        function applyPackage(pkgId, opts = {}) {
            const key = String(pkgId || "");
            currentPkg = Object.prototype.hasOwnProperty.call(packages, key) ? packages[key] : null;
            pkgSelect.value = currentPkg ? key : "";
            travelers = Math.max(1, Number(opts.travelers) || 1);

            if (!currentPkg) {
                withoutState.classList.remove("pkg-hidden");
                withState.classList.add("pkg-hidden");
                populateSchedules(null, "");
                return;
            }

            withoutState.classList.add("pkg-hidden");
            withState.classList.remove("pkg-hidden");

            chosenImg.src = currentPkg.image || "";
            chosenImg.alt = currentPkg.displayTitle;
            chosenName.textContent = currentPkg.displayTitle;
            chosenDuration.textContent = currentPkg.duration;
            chosenPrice.textContent = currentPkg.priceText + " per person";

            chosenItinerary.replaceChildren();
            if (currentPkg.itineraries.length) {
                currentPkg.itineraries.forEach((stop) => {
                    const li = document.createElement("li");
                    li.textContent = stop;
                    chosenItinerary.appendChild(li);
                });
            } else {
                const li = document.createElement("li");
                li.textContent = "Detailed itinerary will be shared upon inquiry.";
                chosenItinerary.appendChild(li);
            }

            populateSchedules(currentPkg, opts.scheduleId || "");
        }

        pkgSelect.addEventListener("change", () => {
            applyPackage(pkgSelect.value, { scheduleId: "", travelers: 1 });
        });

        scheduleSelect.addEventListener("change", () => {
            schError.textContent = "";
            travError.textContent = "";
            applySchedule(scheduleSelect.value);
        });

        document.querySelectorAll(".pkg-db-choose-btn").forEach((btn) => {
            btn.addEventListener("click", () => {
                applyPackage(btn.dataset.package, { scheduleId: "", travelers: 1 });
            });
        });

        if (changeBtn) {
            changeBtn.addEventListener("click", () => {
                applyPackage("", { scheduleId: "", travelers: 1 });
            });
        }

        decBtn.addEventListener("click", () => {
            travError.textContent = "";
            if (travelers > 1) {
                travelers -= 1;
                updateTotal();
            }
        });

        incBtn.addEventListener("click", () => {
            travError.textContent = "";
            if (!currentPkg) {
                travError.textContent = "Please choose a package first.";
                return;
            }
            if (!currentSchedule) {
                travError.textContent = "Please select a departure date first.";
                return;
            }
            if (travelers >= currentSchedule.remaining_slots) {
                travError.textContent = `Maximum ${currentSchedule.remaining_slots} ${currentSchedule.remaining_slots === 1 ? "slot" : "slots"} available for this date.`;
                return;
            }
            travelers += 1;
            updateTotal();
        });

        form.addEventListener("submit", (e) => {
            [pkgError, schError, travError, msgError].forEach((el) => { el.textContent = ""; });
            [pkgSelect, scheduleSelect, messageInput].forEach((el) => el.classList.remove("invalid"));
            clientErrorBox.hidden = true;
            if (serverErrorBox) serverErrorBox.hidden = true;

            const errors = [];
            if (!currentPkg) {
                pkgError.textContent = "Please select a travel package.";
                pkgSelect.classList.add("invalid");
                errors.push(pkgError.textContent);
            }
            if (currentPkg && !currentSchedule) {
                schError.textContent = "Please select an available departure date.";
                scheduleSelect.classList.add("invalid");
                errors.push(schError.textContent);
            }
            if (currentSchedule && (travelers < 1 || travelers > currentSchedule.remaining_slots)) {
                travError.textContent = `Enter between 1 and ${currentSchedule.remaining_slots} travelers.`;
                errors.push(travError.textContent);
            }
            if (messageInput.value.length > 2000) {
                msgError.textContent = "Message must be 2,000 characters or fewer.";
                messageInput.classList.add("invalid");
                errors.push(msgError.textContent);
            }

            if (errors.length) {
                e.preventDefault();
                clientErrorBox.textContent = errors[0];
                clientErrorBox.hidden = false;
            }
        });

        if (payload.initialPackageId) {
            applyPackage(payload.initialPackageId, {
                scheduleId: payload.initialScheduleId,
                travelers: payload.initialTravelers
            });
        } else {
            applyPackage("", { scheduleId: "", travelers: 1 });
        }
    });
    </script>
</body>
</html>