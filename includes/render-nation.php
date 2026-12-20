<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$rootDir = dirname(__DIR__);
require_once $rootDir . '/config/db.php';

/** @var array<string, array<string, mixed>> $nations */
$nations = require __DIR__ . '/nation-data.php';

if (!function_exists('nationEsc')) {
    function nationEsc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }

    function nationFormatPhp(float|int|string $amount): string
    {
        $value    = (float) $amount;
        $decimals = ((int) round($value * 100) % 100 === 0) ? 0 : 2;
        return 'Php ' . number_format($value, $decimals);
    }

    function nationFormatDuration(int $days, int $nights): string
    {
        $d = max(1, $days);
        $n = max(0, $nights);
        return sprintf(
            '%d %s / %d %s',
            $d,
            $d === 1 ? 'Day' : 'Days',
            $n,
            $n === 1 ? 'Night' : 'Nights'
        );
    }

    function nationAssetVersion(string $rootDir, string $relativePath): string
    {
        $fullPath = $rootDir . '/' . ltrim($relativePath, '/');
        return is_file($fullPath) ? (string) filemtime($fullPath) : '1';
    }

    function nationResolveImagePath(string $rootDir, ?string $rawPath, string $fallback): string
    {
        $path = trim((string) $rawPath);
        if ($path === '') {
            return $fallback;
        }
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        if (preg_match('#^[a-z][a-z0-9+.-]*:#i', $path)) {
            return $fallback;
        }

        $normalized = str_replace('\\', '/', $path);
        $normalized = (string) preg_replace('#^(\.\./|\./|/)+#', '', $normalized);
        if ($normalized === '' || str_contains($normalized, '../')) {
            return $fallback;
        }
        if (is_file($rootDir . '/' . $normalized)) {
            return $normalized;
        }
        if (!str_contains($normalized, '/') && is_file($rootDir . '/assets/images/' . $normalized)) {
            return 'assets/images/' . $normalized;
        }

        return $fallback;
    }
}

$scriptSlug = strtolower(pathinfo((string) ($_SERVER['SCRIPT_FILENAME'] ?? ''), PATHINFO_FILENAME));
if (isset($nationSlug) && is_string($nationSlug)) {
    $slug = strtolower(trim($nationSlug));
} elseif ($scriptSlug === 'nation') {
    $slug = strtolower(trim((string) ($_GET['nation'] ?? '')));
} else {
    $slug = $scriptSlug;
}

if (!isset($nations[$slug])) {
    http_response_code(404);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Teyvat Travel Services - Destination Not Found</title>
        <link rel="stylesheet" href="css/homestyle.css?v=<?= nationEsc(nationAssetVersion($rootDir, 'css/homestyle.css')) ?>" />
    </head>
    <body style="padding:80px 20px; text-align:center; font-family:'Inter',sans-serif; color:#173B61;">
        <h1>Destination Not Found</h1>
        <p style="margin:12px 0 24px;">The requested nation page does not exist.</p>
        <a href="home.php" class="btn-gold">Back to Home</a>
    </body>
    </html>
    <?php
    exit;
}

$nation = $nations[$slug];

$destinationId   = null;
$displayName     = (string) $nation['name'];
$displayUpper    = (string) $nation['upper'];
$heroTagline     = (string) $nation['hero_tagline'];
$heroDescription = (string) $nation['hero_description'];
$defaultImage    = (string) $nation['default_image'];

try {
    $destStmt = $pdo->prepare("
        SELECT
            destination_id,
            nation_name,
            nation_title,
            description,
            banner_image
        FROM destinations
        WHERE LOWER(TRIM(nation_name)) = :nation
        LIMIT 1
    ");
    $destStmt->execute([':nation' => $slug]);
    $destRow = $destStmt->fetch(PDO::FETCH_ASSOC);

    if ($destRow !== false) {
        $destinationId = (int) $destRow['destination_id'];

        $dbName = trim((string) ($destRow['nation_name'] ?? ''));
        if ($dbName !== '') {
            $displayName  = $dbName;
            $displayUpper = strtoupper($dbName);
        }

        $dbTitle = trim((string) ($destRow['nation_title'] ?? ''));
        if ($dbTitle !== '') {
            $heroTagline = $dbTitle;
        }

        $dbDesc = trim((string) ($destRow['description'] ?? ''));
        if ($dbDesc !== '') {
            $heroDescription = $dbDesc;
        }

        $defaultImage = nationResolveImagePath($rootDir, $destRow['banner_image'] ?? null, $defaultImage);
    }
} catch (PDOException $e) {
    error_log('Destination lookup failed (' . $slug . '): ' . $e->getMessage());
}

$visiblePackages  = [];
$itinerariesByPkg = [];
$inclusionsByPkg  = [];
$exclusionsByPkg  = [];
$checklistByPkg   = [];
$livePayload      = [];

if ($destinationId !== null) {
    try {
        $pkgStmt = $pdo->prepare("
            SELECT
                package_id,
                destination_id,
                package_title,
                description,
                price,
                num_days,
                num_nights,
                vibe_description,
                essential_description,
                image_path,
                is_featured,
                status,
                created_at
            FROM packages
            WHERE status = 'active'
              AND destination_id = :destination_id
            ORDER BY
                is_featured DESC,
                created_at ASC,
                package_id ASC
        ");
        $pkgStmt->execute([':destination_id' => $destinationId]);
        $pkgRows = $pkgStmt->fetchAll(PDO::FETCH_ASSOC);

        $pkgIds = [];
        foreach ($pkgRows as $row) {
            $pkgId    = (int) $row['package_id'];
            $pkgIds[] = $pkgId;

            $title    = trim((string) ($row['package_title'] ?? ''));
            $desc     = trim((string) ($row['description'] ?? ''));
            $vibe     = trim((string) ($row['vibe_description'] ?? ''));
            $essent   = trim((string) ($row['essential_description'] ?? ''));
            $days     = max(1, (int) $row['num_days']);
            $nights   = max(0, (int) $row['num_nights']);
            $price    = (float) $row['price'];
            $image    = nationResolveImagePath($rootDir, $row['image_path'] ?? null, $defaultImage);
            $duration = nationFormatDuration($days, $nights);

            $visiblePackages[$pkgId] = [
                'package_id'            => $pkgId,
                'package_title'         => $title,
                'description'           => $desc !== '' ? $desc : $title,
                'num_days'              => $days,
                'num_nights'            => $nights,
                'duration'              => $duration,
                'price'                 => $price,
                'image'                 => $image,
                'vibe_description'      => $vibe !== '' ? $vibe : (string) $nation['guide']['vibe'],
                'essential_description' => $essent !== '' ? $essent : (string) $nation['guide']['wardrobe'],
                'itineraries'           => [],
                'included'              => [],
                'not_included'          => [],
                'checklist'             => [],
            ];
        }

        if (!empty($pkgIds)) {
            $placeholders = implode(',', array_fill(0, count($pkgIds), '?'));
            $idParams     = array_values($pkgIds);

            $itStmt = $pdo->prepare("
                SELECT
                    itinerary_id,
                    package_id,
                    location_title,
                    activity_details,
                    image_path
                FROM itineraries
                WHERE package_id IN ($placeholders)
                ORDER BY itinerary_id ASC
            ");
            $itStmt->execute($idParams);
            foreach ($itStmt->fetchAll(PDO::FETCH_ASSOC) as $itRow) {
                $pId = (int) $itRow['package_id'];
                if (!isset($visiblePackages[$pId])) {
                    continue;
                }
                $idx = count($itinerariesByPkg[$pId] ?? []);
                $itinerariesByPkg[$pId][] = [
                    'eyebrow' => sprintf('%02d | YOUR %s JOURNEY', $idx + 1, $displayUpper),
                    'heading' => trim((string) ($itRow['location_title'] ?? '')),
                    'desc'    => trim((string) ($itRow['activity_details'] ?? '')),
                    'image'   => nationResolveImagePath(
                        $rootDir,
                        $itRow['image_path'] ?? null,
                        (string) $visiblePackages[$pId]['image']
                    ),
                ];
            }

            $incStmt = $pdo->prepare("
                SELECT
                    inclusion_id,
                    package_id,
                    item_type,
                    description
                FROM package_inclusions
                WHERE package_id IN ($placeholders)
                ORDER BY inclusion_id ASC
            ");
            $incStmt->execute($idParams);
            foreach ($incStmt->fetchAll(PDO::FETCH_ASSOC) as $incRow) {
                $pId  = (int) $incRow['package_id'];
                $text = trim((string) ($incRow['description'] ?? ''));
                if ($text === '' || !isset($visiblePackages[$pId])) {
                    continue;
                }
                if (($incRow['item_type'] ?? '') === 'inclusion') {
                    $inclusionsByPkg[$pId][] = $text;
                } elseif (($incRow['item_type'] ?? '') === 'exclusion') {
                    $exclusionsByPkg[$pId][] = $text;
                }
            }

            $chkStmt = $pdo->prepare("
                SELECT
                    checklist_id,
                    package_id,
                    item_name
                FROM package_checklist
                WHERE package_id IN ($placeholders)
                ORDER BY checklist_id ASC
            ");
            $chkStmt->execute($idParams);
            foreach ($chkStmt->fetchAll(PDO::FETCH_ASSOC) as $chkRow) {
                $pId  = (int) $chkRow['package_id'];
                $item = trim((string) ($chkRow['item_name'] ?? ''));
                if ($item === '' || !isset($visiblePackages[$pId])) {
                    continue;
                }
                $checklistByPkg[$pId][] = $item;
            }
        }

        foreach ($visiblePackages as $pkgId => &$pkg) {
            $pkg['itineraries']  = $itinerariesByPkg[$pkgId] ?? [];
            $pkg['included']     = $inclusionsByPkg[$pkgId] ?? [];
            $pkg['not_included'] = $exclusionsByPkg[$pkgId] ?? [];
            $pkg['checklist']    = $checklistByPkg[$pkgId] ?? [];

            $livePayload[(string) $pkgId] = [
                'packageId'     => $pkgId,
                'nationUpper'   => $displayUpper,
                'title'         => $pkg['package_title'],
                'duration'      => strtoupper($pkg['duration']),
                'durationLabel' => $pkg['duration'],
                'price'         => $pkg['price'],
                'priceText'     => nationFormatPhp($pkg['price']),
                'overviewImage' => $pkg['image'],
                'overviewDesc'  => $pkg['description'],
                'inquireUrl'    => 'client/package-inquiry.php?package_id=' . $pkgId,
                'itineraries'   => $pkg['itineraries'],
                'included'      => $pkg['included'],
                'notIncluded'   => $pkg['not_included'],
                'guide'         => [
                    'vibe'      => $pkg['vibe_description'],
                    'wardrobe'  => $pkg['essential_description'],
                    'checklist' => $pkg['checklist'],
                    'reminder'  => (string) $nation['guide']['reminder'],
                ],
            ];
        }
        unset($pkg);
    } catch (PDOException $e) {
        error_log('Nation page packages query failed (' . $slug . '): ' . $e->getMessage());
    }
}

$requestedId = (int) ($_GET['package'] ?? $_GET['package_id'] ?? 0);
$selectedPkg = null;
if ($requestedId > 0 && isset($visiblePackages[$requestedId])) {
    $selectedPkg = $visiblePackages[$requestedId];
} elseif (!empty($visiblePackages)) {
    $selectedPkg = reset($visiblePackages);
}

$activeItineraries = $selectedPkg['itineraries'] ?? [];
$activeIncluded    = $selectedPkg['included'] ?? [];
$activeNotIncluded = $selectedPkg['not_included'] ?? [];
$activeChecklist   = $selectedPkg['checklist'] ?? [];

header('Cache-Control: private, no-cache');

$clientId          = (int) ($_SESSION['client_id'] ?? 0);
$isClientLoggedIn  = !empty($_SESSION['is_authenticated']) && $clientId > 0;
$clientDisplayName = '';
$clientInitials    = 'T';

if ($isClientLoggedIn) {
    $clientDisplayName = trim((string) ($_SESSION['full_name'] ?? ''));

    try {
        $clientStmt = $pdo->prepare('
            SELECT full_name
            FROM clients
            WHERE client_id = :client_id
            LIMIT 1
        ');
        $clientStmt->execute([':client_id' => $clientId]);
        $clientRow = $clientStmt->fetch(PDO::FETCH_ASSOC);

        if ($clientRow === false) {
            $isClientLoggedIn = false;
            unset(
                $_SESSION['client_id'],
                $_SESSION['is_authenticated'],
                $_SESSION['full_name'],
                $_SESSION['traveler_name'],
                $_SESSION['name'],
                $_SESSION['client_name'],
                $_SESSION['email']
            );
        } else {
            $dbClientName = trim((string) ($clientRow['full_name'] ?? ''));
            if ($dbClientName !== '') {
                $clientDisplayName         = $dbClientName;
                $_SESSION['full_name']     = $dbClientName;
                $_SESSION['traveler_name'] = $dbClientName;
                $_SESSION['name']          = $dbClientName;
                $_SESSION['client_name']   = $dbClientName;
            }
        }
    } catch (PDOException $e) {
        error_log('Nation page client lookup failed: ' . $e->getMessage());
    }
}

if ($isClientLoggedIn) {
    if ($clientDisplayName === '') {
        $clientDisplayName = 'Traveler';
    }

    $nameParts = preg_split('/\s+/u', $clientDisplayName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $firstChar = static function (string $word): string {
        $ch = function_exists('mb_substr') ? mb_substr($word, 0, 1, 'UTF-8') : substr($word, 0, 1);
        return function_exists('mb_strtoupper') ? mb_strtoupper($ch, 'UTF-8') : strtoupper($ch);
    };

    if (count($nameParts) >= 2) {
        $clientInitials = $firstChar($nameParts[0]) . $firstChar($nameParts[count($nameParts) - 1]);
    } elseif (count($nameParts) === 1) {
        $clientInitials = $firstChar($nameParts[0]);
    }
}

$homeCssV   = nationAssetVersion($rootDir, 'css/homestyle.css');
$nationCssV = nationAssetVersion($rootDir, 'css/nation.css');
$homeJsV    = nationAssetVersion($rootDir, 'js/homescript.js');
$nationJsV  = nationAssetVersion($rootDir, 'js/nation.js');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - <?= nationEsc($displayName) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Gentium+Book+Basic:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/homestyle.css?v=<?= nationEsc($homeCssV) ?>" />
    <link rel="stylesheet" href="css/nation.css?v=<?= nationEsc($nationCssV) ?>" />
</head>
<body data-nation="<?= nationEsc($slug) ?>">

    <!-- NAVIGATION BAR -->
    <nav class="navbar" id="navbar">
        <div class="nav-container">
            <a href="home.php" class="brand-logo" aria-label="Teyvat Travel Services Home">
                <img src="assets/images/travel-logo-blue.png" alt="Teyvat Travel Services" class="logo-image" />
            </a>

            <button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Toggle Navigation" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>

            <ul class="nav-menu" id="navMenu">
                <li><a href="home.php" class="nav-link">Home</a></li>

                <li class="nav-item-dropdown" id="destDropdown">
                    <div class="nav-dropdown-control">
                        <a href="home.php#destinations" class="nav-link active">Destinations</a>
                        <button type="button" class="nav-dropdown-toggle" id="destDropdownBtn"
                            aria-label="Show available nations" aria-expanded="false" aria-controls="destDropdownMenu">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                        </button>
                    </div>

                    <ul class="nav-dropdown-menu" id="destDropdownMenu">
                        <?php foreach ($nations as $navSlug => $navNation): ?>
                            <li>
                                <a href="<?= nationEsc($navSlug) ?>.php" class="nav-dropdown-link"<?= $navSlug === $slug ? ' aria-current="page"' : '' ?>>
                                    <?= nationEsc((string) $navNation['name']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </li>

                <li><a href="home.php#packages" class="nav-link">Packages</a></li>
                <li><a href="home.php#about" class="nav-link">About Us</a></li>
                <li><a href="home.php#faq" class="nav-link">FAQs</a></li>
                <li><a href="home.php#other-services" class="nav-link">Others</a></li>

                <li class="nav-auth-item<?= $isClientLoggedIn ? ' is-logged-in' : '' ?>">
                    <?php if ($isClientLoggedIn): ?>
                        <div class="nav-profile">
                            <span class="nav-profile-avatar" aria-hidden="true"><?= nationEsc($clientInitials) ?></span>
                            <div class="nav-profile-info">
                                <span class="nav-profile-name" title="<?= nationEsc($clientDisplayName) ?>">
                                    <?= nationEsc($clientDisplayName) ?>
                                </span>
                                <div class="nav-profile-actions">
                                    <a href="client/overview.php" class="nav-profile-link">View Dashboard</a>
                                    <span class="nav-profile-sep" aria-hidden="true">&middot;</span>
                                    <a href="client/logout.php" class="nav-profile-link nav-profile-signout">Sign out</a>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="client/login.php" class="btn-nav-auth">
                            <img src="assets/images/login.svg" alt="" class="nav-auth-icon" />
                            <span>Log In/ Sign Up</span>
                        </a>
                    <?php endif; ?>
                </li>
            </ul>
        </div>
    </nav>

    <!-- HERO -->
    <header class="hero-container <?= nationEsc((string) $nation['hero_class']) ?>">
        <div class="hero-content">
            <span class="hero-tagline"><?= nationEsc($heroTagline) ?></span>
            <h1 class="hero-title"><?= nationEsc($displayUpper) ?></h1>
            <p class="hero-description"><?= nationEsc($heroDescription) ?></p>
            <a href="client/inquiry.php" class="btn-gold">INQUIRE NOW</a>
        </div>
    </header>

    <!-- 1. PACKAGE SELECTION -->
    <section id="package-selection" class="nation-section <?= nationEsc((string) $nation['bg_classes']['overview']) ?>">
        <div class="section-header-strip">
            <h2 class="section-title">PACKAGE SELECTION</h2>
        </div>

        <div class="section-container">
            <div class="package-selection-grid">
                <?php if (empty($visiblePackages)): ?>
                    <p class="section-subcopy" style="grid-column: 1 / -1; text-align:center;">
                        No active packages are currently available for <?= nationEsc($displayName) ?>. Please check back soon or submit a general inquiry.
                    </p>
                <?php else: ?>
                    <?php foreach ($visiblePackages as $pkgId => $pkg): ?>
                        <?php
                            $pkgPriceDisp = nationFormatPhp($pkg['price']);
                            $pkgPriceRaw  = number_format((float) $pkg['price'], 2, '.', '');
                            $cardStops    = array_slice($pkg['itineraries'], 0, 3);
                        ?>
                        <article
                            class="selection-card"
                            data-package="<?= (int) $pkgId ?>"
                            data-db-package-id="<?= (int) $pkgId ?>"
                            data-price-raw="<?= nationEsc($pkgPriceRaw) ?>"
                        >
                            <div class="selection-card-img">
                                <img src="<?= nationEsc((string) $pkg['image']) ?>" alt="<?= nationEsc((string) $pkg['package_title']) ?>">
                            </div>
                            <div class="selection-card-body">
                                <span class="selection-duration"><?= nationEsc((string) $pkg['duration']) ?></span>
                                <h3 class="selection-title"><?= nationEsc($displayName) ?></h3>
                                <p class="selection-pkg-name"><?= nationEsc((string) $pkg['package_title']) ?></p>
                                <?php if (!empty($cardStops)): ?>
                                    <ul class="selection-stops">
                                        <?php foreach ($cardStops as $stop): ?>
                                            <li><?= nationEsc((string) $stop['heading']) ?></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                                <div class="selection-footer">
                                    <span class="selection-price"><?= nationEsc($pkgPriceDisp) ?></span>
                                    <a href="?package=<?= (int) $pkgId ?>" class="btn-gold selection-btn" data-package="<?= (int) $pkgId ?>">VIEW PACKAGE</a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- 2. OVERVIEW -->
    <section id="overview" class="nation-section <?= nationEsc((string) $nation['bg_classes']['itinerary']) ?>">
        <div class="section-header-strip">
            <h2 class="section-title">OVERVIEW</h2>
        </div>

        <div class="section-container">
            <?php if ($selectedPkg !== null): ?>
                <?php
                    $selId       = (int) $selectedPkg['package_id'];
                    $selDuration = strtoupper((string) $selectedPkg['duration']);
                    $selPrice    = nationFormatPhp($selectedPkg['price']);
                ?>
                <div class="overview-card">
                    <div class="overview-left">
                        <img id="overviewImage" src="<?= nationEsc((string) $selectedPkg['image']) ?>" alt="<?= nationEsc((string) $selectedPkg['package_title']) ?>" class="overview-photo">
                        <h3 class="overview-caption-title"><?= nationEsc($displayUpper) ?></h3>
                    </div>

                    <div class="overview-right">
                        <p id="overviewDesc" class="overview-desc">
                            <?= nationEsc((string) $selectedPkg['description']) ?>
                        </p>

                        <div class="overview-pricing">
                            <span id="overviewDuration" class="duration-label"><?= nationEsc($selDuration) ?></span>
                            <div id="overviewPrice" class="price-amount"><?= nationEsc($selPrice) ?></div>
                            <span class="price-subtext">Base price per person</span>
                            <a id="overviewInquireBtn" href="client/package-inquiry.php?package_id=<?= $selId ?>" class="btn-gold overview-inquire-btn">INQUIRE NOW</a>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="overview-card">
                    <div class="overview-right" style="grid-column: 1 / -1; text-align:center;">
                        <p class="overview-desc">Custom trips to <?= nationEsc($displayName) ?> can still be arranged upon request.</p>
                        <a href="client/inquiry.php" class="btn-gold">INQUIRE NOW</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- 3. FEATURED ITINERARIES -->
    <section id="itinerary" class="nation-section <?= nationEsc((string) $nation['bg_classes']['itinerary']) ?>">
        <div class="section-header-strip">
            <h2 class="section-title">FEATURED ITINERARIES</h2>
        </div>

        <div class="section-container">
            <p id="itineraryEmpty" class="section-subcopy" style="text-align:center;"<?= !empty($activeItineraries) ? ' hidden' : '' ?>>
                No itinerary stops have been added for this package yet.
            </p>

            <div class="carousel-wrapper" id="itineraryCarousel"<?= empty($activeItineraries) ? ' hidden' : '' ?>>
                <div class="carousel-track" id="carouselTrack">
                    <?php foreach ($activeItineraries as $idx => $slide): ?>
                        <div class="itinerary-slide" data-slide="<?= (int) $idx ?>">
                            <div class="itinerary-text">
                                <span class="itinerary-eyebrow"><?= nationEsc((string) $slide['eyebrow']) ?></span>
                                <h3 class="itinerary-heading"><?= nationEsc((string) $slide['heading']) ?></h3>
                                <p class="itinerary-desc"><?= nationEsc((string) $slide['desc']) ?></p>
                            </div>
                            <div class="itinerary-image">
                                <img src="<?= nationEsc((string) $slide['image']) ?>" alt="<?= nationEsc((string) $slide['heading']) ?>">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="carousel-dots" id="carouselDots">
                    <?php foreach ($activeItineraries as $idx => $_slide): ?>
                        <button type="button" class="carousel-dot<?= $idx === 0 ? ' active' : '' ?>" data-target="<?= (int) $idx ?>" aria-label="Slide <?= (int) ($idx + 1) ?>"></button>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. PACKAGE DETAILS -->
    <section id="packages" class="nation-section <?= nationEsc((string) $nation['bg_classes']['packages']) ?>">
        <div class="section-header-strip">
            <h2 class="section-title">PACKAGE DETAILS</h2>
        </div>

        <div class="section-container">
            <div class="package-details-grid">
                <div class="details-card">
                    <?php $incCount = count($activeIncluded); ?>
                    <div class="details-card-header">
                        <h3 class="details-title">Included</h3>
                        <span id="includedCount" class="details-count"><?= $incCount ?> <?= $incCount === 1 ? 'item' : 'items' ?></span>
                    </div>
                    <ul id="includedList" class="details-list included-list"<?= empty($activeIncluded) ? ' hidden' : '' ?>>
                        <?php foreach ($activeIncluded as $item): ?>
                            <li><?= nationEsc((string) $item) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <p id="includedEmpty" class="section-subcopy"<?= !empty($activeIncluded) ? ' hidden' : '' ?>>
                        No inclusions listed for this package yet.
                    </p>
                </div>

                <div class="details-card">
                    <?php $excCount = count($activeNotIncluded); ?>
                    <div class="details-card-header">
                        <h3 class="details-title">Not included</h3>
                        <span id="notIncludedCount" class="details-count"><?= $excCount ?> <?= $excCount === 1 ? 'item' : 'items' ?></span>
                    </div>
                    <ul id="notIncludedList" class="details-list not-included-list"<?= empty($activeNotIncluded) ? ' hidden' : '' ?>>
                        <?php foreach ($activeNotIncluded as $item): ?>
                            <li><?= nationEsc((string) $item) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <p id="notIncludedEmpty" class="section-subcopy"<?= !empty($activeNotIncluded) ? ' hidden' : '' ?>>
                        No exclusions listed for this package yet.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. TRAVEL GUIDE -->
    <section id="guide" class="nation-section <?= nationEsc((string) $nation['bg_classes']['guide']) ?>">
        <div class="section-header-strip">
            <h2 class="section-title">TRAVEL GUIDE</h2>
        </div>

        <div class="section-container">
            <div class="travel-guide-grid">
                <div class="guide-card">
                    <h3 class="guide-card-heading">01 - Vibe &amp; Atmosphere</h3>
                    <p id="guideVibe">
                        <?= nationEsc((string) ($selectedPkg['vibe_description'] ?? $nation['guide']['vibe'])) ?>
                    </p>
                </div>

                <div class="guide-card">
                    <h3 class="guide-card-heading">02 - Wardrobe &amp; Essential Gear</h3>
                    <p id="guideWardrobe">
                        <?= nationEsc((string) ($selectedPkg['essential_description'] ?? $nation['guide']['wardrobe'])) ?>
                    </p>
                </div>

                <div class="guide-card">
                    <h3 class="guide-card-heading">YOUR DAY-BAG CHECKLIST</h3>
                    <ul id="guideChecklist" class="checklist-columns"<?= empty($activeChecklist) ? ' hidden' : '' ?>>
                        <?php foreach ($activeChecklist as $item): ?>
                            <li><?= nationEsc((string) $item) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <p id="guideChecklistEmpty" class="section-subcopy"<?= !empty($activeChecklist) ? ' hidden' : '' ?>>
                        No checklist items added for this package yet.
                    </p>
                </div>

                <div class="guide-card">
                    <h3 class="guide-card-heading">REMINDER</h3>
                    <p id="guideReminder">
                        <?= nationEsc((string) $nation['guide']['reminder']) ?>
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer id="footer" class="footer-section">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <a href="home.php" class="footer-logo">
                        <img src="assets/images/travel-logo-blue.png" alt="Teyvat Travel Services">
                    </a>
                    <p class="footer-tagline">Travel Services. Your Gateway to Every Journey.</p>
                </div>

                <div>
                    <h4 class="footer-heading">Explore</h4>
                    <div class="footer-two-col-links">
                        <ul>
                            <li><a href="mondstadt.php">Mondstadt</a></li>
                            <li><a href="liyue.php">Liyue</a></li>
                            <li><a href="inazuma.php">Inazuma</a></li>
                            <li><a href="sumeru.php">Sumeru</a></li>
                        </ul>
                        <ul>
                            <li><a href="fontaine.php">Fontaine</a></li>
                            <li><a href="natlan.php">Natlan</a></li>
                            <li><a href="snezhnaya.php">Snezhnaya</a></li>
                        </ul>
                    </div>
                </div>

                <div>
                    <h4 class="footer-heading">Contact Us</h4>
                    <ul class="footer-contact-list">
                        <li>
                            <span class="navy-icon-circle"><img src="assets/images/email-icon.svg" alt="Email"></span>
                            <span>teyvat.travelservices@gmail.com</span>
                        </li>
                        <li>
                            <span class="navy-icon-circle"><img src="assets/images/phone-icon.svg" alt="Phone"></span>
                            <span>+63 9123456789</span>
                        </li>
                        <li>
                            <span class="navy-icon-circle"><img src="assets/images/location-icon.png" alt="Location"></span>
                            <span>Liyue, Teyvat Travel Services</span>
                        </li>
                    </ul>
                </div>

                <div>
                    <h4 class="footer-heading">Connect With Us</h4>
                    <p class="footer-handles">Teyvat Travel Services<br>@teyvat.services</p>
                    <div class="footer-social-row">
                        <a href="#" class="navy-icon-circle" aria-label="Facebook"><img src="assets/images/facebook-icon.svg" alt="Facebook"></a>
                        <a href="#" class="navy-icon-circle" aria-label="Instagram"><img src="assets/images/instagram-icon.svg" alt="Instagram"></a>
                        <a href="#" class="navy-icon-circle" aria-label="X"><img src="assets/images/x-icon.svg" alt="X"></a>
                        <a href="#" class="navy-icon-circle" aria-label="YouTube"><img src="assets/images/youtube-icon.svg" alt="YouTube"></a>
                    </div>
                </div>
            </div>
        </div>
    </footer>

    <script type="application/json" id="nationLivePackages"><?= json_encode((object) $livePayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES) ?></script>
    <script src="js/homescript.js?v=<?= nationEsc($homeJsV) ?>" defer></script>
    <script src="js/nation.js?v=<?= nationEsc($nationJsV) ?>" defer></script>
</body>
</html>