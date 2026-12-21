<?php
declare(strict_types=1);
session_start();

require_once __DIR__ . '/config/db.php';

function formatPhp(float|string $amount): string
{
    $value    = (float) $amount;
    $decimals = ((int) round($value * 100) % 100 === 0) ? 0 : 2;
    return 'Php ' . number_format($value, $decimals);
}

if (!function_exists('nationResolveImagePath')) {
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

function getPackagePresentation(string $packageTitle): array
{
    $catalog = [
        'mondstadt' => [
            'page'       => 'mondstadt.php',
            'banner'     => 'assets/images/mondstadt-packages.svg',
            'tagline'    => 'The City of Freedom Expedition',
            'highlights' => ['Cider Lake', 'Windrise', 'Cathedral of Mondstadt'],
        ],
        'liyue' => [
            'page'       => 'liyue.php',
            'banner'     => 'assets/images/liyue-package.svg',
            'tagline'    => 'The Harbor of Stone and Commerce',
            'highlights' => ['Liyue Harbor', 'Mt. Aocang', 'Wangshu Inn'],
        ],
        'inazuma' => [
            'page'       => 'inazuma.php',
            'banner'     => 'assets/images/inazuma-package.svg',
            'tagline'    => 'The Realm of Eternal Thunder',
            'highlights' => ['Narukami Island Grand Shrine', 'Ritou Trading Port', 'Tenshukaku'],
        ],
        'sumeru' => [
            'page'       => 'sumeru.php',
            'banner'     => 'assets/images/sumeru-destinations.svg',
            'tagline'    => 'Wisdom Amidst Rainforest and Desert',
            'highlights' => ['Sumeru City', 'Akademiya Halls', 'Golden Desert Oases'],
        ],
        'fontaine' => [
            'page'       => 'fontaine.php',
            'banner'     => 'assets/images/fontaine-destination.svg',
            'tagline'    => 'The Nation of Water and Justice',
            'highlights' => ['Court of Fontaine', 'Opera Epiclese', 'Aquabus Lines'],
        ],
        'natlan' => [
            'page'       => 'natlan.php',
            'banner'     => 'assets/images/natlan-destinations.svg',
            'tagline'    => 'Land of Fire and Spirit',
            'highlights' => ['Volcanic Canyons', 'Tribal Arenas', 'Hot-Spring Retreats'],
        ],
        'snezhnaya' => [
            'page'       => 'snezhnaya.php',
            'banner'     => 'assets/images/snezhnaya-destination.svg',
            'tagline'    => 'Horizons of Frost and Aurora',
            'highlights' => ['Glacial Outposts', 'Northern Palaces', 'Aurora Skies'],
        ],
    ];

    $normalized = strtolower(trim($packageTitle));
    foreach ($catalog as $nation => $meta) {
        if ($normalized === $nation || str_contains($normalized, $nation)) {
            return $meta;
        }
    }

    return [
        'page'       => '#packages',
        'banner'     => 'assets/images/mondstadt-packages.svg',
        'tagline'    => 'Curated Teyvat Travel Expedition',
        'highlights' => ['Guided Regional Tour', 'Accommodations Included', 'Local Transfers'],
    ];
}

$popularPackages = [];

try {
    $stmt = $pdo->query("
        SELECT
            p.package_id,
            p.destination_id,
            p.package_title,
            p.description,
            p.price,
            p.num_days,
            p.num_nights,
            p.image_path,
            p.is_featured,
            d.nation_name,
            d.nation_title,
            d.banner_image
        FROM packages p
        LEFT JOIN destinations d
            ON d.destination_id = p.destination_id
        WHERE p.status = 'active'
        ORDER BY
            p.is_featured DESC,
            p.created_at ASC,
            p.package_id ASC
        LIMIT 3
    ");
    $popularPackages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $popularStops = [];
    if (!empty($popularPackages)) {
        $popIds       = array_map(static fn(array $r): int => (int) $r['package_id'], $popularPackages);
        $placeholders = implode(',', array_fill(0, count($popIds), '?'));
        $stopStmt     = $pdo->prepare("
            SELECT package_id, location_title
            FROM itineraries
            WHERE package_id IN ($placeholders)
            ORDER BY itinerary_id ASC
        ");
        $stopStmt->execute($popIds);

        foreach ($stopStmt->fetchAll(PDO::FETCH_ASSOC) as $sRow) {
            $pId   = (int) $sRow['package_id'];
            $title = trim((string) ($sRow['location_title'] ?? ''));
            if ($title !== '' && count($popularStops[$pId] ?? []) < 3) {
                $popularStops[$pId][] = $title;
            }
        }
    }
} catch (PDOException $e) {
    error_log('Homepage popular packages query failed: ' . $e->getMessage());
}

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
            $dbName = trim((string) ($clientRow['full_name'] ?? ''));
            if ($dbName !== '') {
                $clientDisplayName         = $dbName;
                $_SESSION['full_name']     = $dbName;
                $_SESSION['traveler_name'] = $dbName;
                $_SESSION['name']          = $dbName;
                $_SESSION['client_name']   = $dbName;
            }
        }
    } catch (PDOException $e) {
        error_log('Homepage client lookup failed: ' . $e->getMessage());
    }
}

if ($isClientLoggedIn) {
    if ($clientDisplayName === '') {
        $clientDisplayName = 'Traveler';
    }

    $parts = preg_split('/\s+/u', $clientDisplayName, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $firstChar = static function (string $word): string {
        $ch = function_exists('mb_substr') ? mb_substr($word, 0, 1, 'UTF-8') : substr($word, 0, 1);
        return function_exists('mb_strtoupper') ? mb_strtoupper($ch, 'UTF-8') : strtoupper($ch);
    };

    if (count($parts) >= 2) {
        $clientInitials = $firstChar($parts[0]) . $firstChar($parts[count($parts) - 1]);
    } elseif (count($parts) === 1) {
        $clientInitials = $firstChar($parts[0]);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Teyvat Travel Services</title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Gentium+Book+Basic:ital,wght@0,400;0,700;1,400;1,700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
  
  <link rel="stylesheet" href="css/homestyle.css?v=<?= is_file(__DIR__ . '/css/homestyle.css') ? filemtime(__DIR__ . '/css/homestyle.css') : '1' ?>" />
</head>
<body>

  <!-- NAVIGATION BAR -->
  <nav class="navbar" id="navbar">
    <div class="nav-container">
      <a href="#home" class="brand-logo" aria-label="Teyvat Travel Services Home">
        <img src="assets/images/travel-logo-blue.png" alt="Teyvat Travel Services" class="logo-image" />
      </a>

      <button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Toggle Navigation" aria-expanded="false">
        <span></span>
        <span></span>
        <span></span>
      </button>

      <ul class="nav-menu" id="navMenu">
        <li><a href="#home" class="nav-link active">Home</a></li>

        <li class="nav-item-dropdown" id="destDropdown">
          <div class="nav-dropdown-control">
            <a href="#destinations" class="nav-link">Destinations</a>
            <button
              type="button"
              class="nav-dropdown-toggle"
              id="destDropdownBtn"
              aria-label="Show available nations"
              aria-expanded="false"
              aria-controls="destDropdownMenu"
            >
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="6 9 12 15 18 9"></polyline>
              </svg>
            </button>
          </div>

          <ul class="nav-dropdown-menu" id="destDropdownMenu">
            <li><a href="mondstadt.php" class="nav-dropdown-link">Mondstadt</a></li>
            <li><a href="liyue.php" class="nav-dropdown-link">Liyue</a></li>
            <li><a href="inazuma.php" class="nav-dropdown-link">Inazuma</a></li>
            <li><a href="sumeru.php" class="nav-dropdown-link">Sumeru</a></li>
            <li><a href="fontaine.php" class="nav-dropdown-link">Fontaine</a></li>
            <li><a href="natlan.php" class="nav-dropdown-link">Natlan</a></li>
            <li><a href="snezhnaya.php" class="nav-dropdown-link">Snezhnaya</a></li>
          </ul>
        </li>

        <li><a href="#packages" class="nav-link">Packages</a></li>
        <li><a href="#about" class="nav-link">About Us</a></li>
        <li><a href="#faq" class="nav-link">FAQs</a></li>
        <li><a href="#other-services" class="nav-link">Others</a></li>

        <li class="nav-auth-item<?= $isClientLoggedIn ? ' is-logged-in' : '' ?>">
          <?php if ($isClientLoggedIn): ?>
            <div class="nav-profile">
              <span class="nav-profile-avatar" aria-hidden="true"><?= htmlspecialchars($clientInitials, ENT_QUOTES, 'UTF-8') ?></span>
              <div class="nav-profile-info">
                <span class="nav-profile-name" title="<?= htmlspecialchars($clientDisplayName, ENT_QUOTES, 'UTF-8') ?>">
                  <?= htmlspecialchars($clientDisplayName, ENT_QUOTES, 'UTF-8') ?>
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

  <!-- HERO SECTION -->
  <header id="home" class="hero-section">
    <div class="hero-overlay"></div>
    <div class="container hero-content">
      <h1 class="hero-title">Your journey across<br />Teyvat begins here!</h1>
      <p class="hero-subtitle">Seven Nations. One Extraordinary Journey.</p>
      <a href="client/inquiry.php" class="btn-gold hero-cta">INQUIRE NOW</a>
    </div>
  </header>

  <!-- DESTINATIONS SECTION -->
  <section id="destinations" class="destinations-section">
    <div class="section-header-strip">
      <div class="container">
        <h2 class="section-strip-title">DESTINATIONS</h2>
      </div>
    </div>

    <div class="section-bg-wrapper bg-destinations">
      <div class="container">
        <div class="section-centered-heading">
          <h3 class="serif-heading">Explore the beauty of Teyvat’s seven nations!</h3>
          <p class="section-subcopy">From windmills to floating islands, ancient cities to frozen peaks, each nation holds a unique story waiting for you.</p>
        </div>

        <div class="carousel-outer" id="destinationsCarousel">
          <button class="carousel-arrow prev" id="destPrevBtn" aria-label="Previous Destinations">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="15 18 9 12 15 6"></polyline>
            </svg>
          </button>

          <div class="carousel-viewport" id="destViewport">
            <div class="carousel-track" id="destTrack">
              <a href="mondstadt.php" class="nation-card" data-nation="mondstadt">
                <img src="assets/images/mondstadt-destinations.svg" alt="Mondstadt" class="nation-bg" />
                <div class="nation-hover-scrim"></div>
                <p class="nation-hover-desc">
                  Soar across breezy emerald hills, shimmering Cider Lake, and historic wind-blessed squares.
                </p>
                <div class="nation-bottom-bar">
                  <div class="nation-identity">
                    <img src="assets/images/mondstadt-symbol.svg" alt="" class="nation-emblem" />
                    <span class="nation-title">MONDSTADT</span>
                  </div>
                  <span class="nation-view-btn">View Package <span aria-hidden="true">&gt;</span></span>
                </div>
              </a>

              <a href="liyue.php" class="nation-card" data-nation="liyue">
                <img src="assets/images/liyue-destinations.svg" alt="Liyue" class="nation-bg" />
                <div class="nation-hover-scrim"></div>
                <p class="nation-hover-desc">
                  Wander through towering stone forests, lantern-lit harbors, and timeless adepti sanctuaries.
                </p>
                <div class="nation-bottom-bar">
                  <div class="nation-identity">
                    <img src="assets/images/liyue-symbol.svg" alt="" class="nation-emblem" />
                    <span class="nation-title">LIYUE</span>
                  </div>
                  <span class="nation-view-btn">View Package <span aria-hidden="true">&gt;</span></span>
                </div>
              </a>

              <a href="inazuma.php" class="nation-card" data-nation="inazuma">
                <img src="assets/images/inazuma-destinations.svg" alt="Inazuma" class="nation-bg" />
                <div class="nation-hover-scrim"></div>
                <p class="nation-hover-desc">
                  Explore sakura-draped shrines, island trading ports, and the majestic seat of eternal thunder.
                </p>
                <div class="nation-bottom-bar">
                  <div class="nation-identity">
                    <img src="assets/images/inazuma-symbol.svg" alt="" class="nation-emblem" />
                    <span class="nation-title">INAZUMA</span>
                  </div>
                  <span class="nation-view-btn">View Package <span aria-hidden="true">&gt;</span></span>
                </div>
              </a>

              <a href="sumeru.php" class="nation-card" data-nation="sumeru">
                <img src="assets/images/sumeru-destinations.svg" alt="Sumeru" class="nation-bg" />
                <div class="nation-hover-scrim"></div>
                <p class="nation-hover-desc">
                  Journey from lush rainforest canopies and scholarly halls to golden desert oases.
                </p>
                <div class="nation-bottom-bar">
                  <div class="nation-identity">
                    <img src="assets/images/sumeru-symbol.svg" alt="" class="nation-emblem" />
                    <span class="nation-title">SUMERU</span>
                  </div>
                  <span class="nation-view-btn">View Package <span aria-hidden="true">&gt;</span></span>
                </div>
              </a>

              <a href="fontaine.php" class="nation-card" data-nation="fontaine">
                <img src="assets/images/fontaine-destination.svg" alt="Fontaine" class="nation-bg" />
                <div class="nation-hover-scrim"></div>
                <p class="nation-hover-desc">
                  Experience grand opera houses, clockwork boulevards, and crystal-clear waters of justice.
                </p>
                <div class="nation-bottom-bar">
                  <div class="nation-identity">
                    <img src="assets/images/fontaine-symbole.svg" alt="" class="nation-emblem" />
                    <span class="nation-title">FONTAINE</span>
                  </div>
                  <span class="nation-view-btn">View Package <span aria-hidden="true">&gt;</span></span>
                </div>
              </a>

              <a href="natlan.php" class="nation-card" data-nation="natlan">
                <img src="assets/images/natlan-destinations.svg" alt="Natlan" class="nation-bg" />
                <div class="nation-hover-scrim"></div>
                <p class="nation-hover-desc">
                  Discover volcanic canyons, vibrant tribal arenas, and spirited hot-spring retreats.
                </p>
                <div class="nation-bottom-bar">
                  <div class="nation-identity">
                    <img src="assets/images/natlan-symbol.svg" alt="" class="nation-emblem" />
                    <span class="nation-title">NATLAN</span>
                  </div>
                  <span class="nation-view-btn">View Package <span aria-hidden="true">&gt;</span></span>
                </div>
              </a>

              <a href="snezhnaya.php" class="nation-card" data-nation="snezhnaya">
                <img src="assets/images/snezhnaya-destination.svg" alt="Snezhnaya" class="nation-bg" />
                <div class="nation-hover-scrim"></div>
                <p class="nation-hover-desc">
                  Traverse frost-kissed palaces, glacial outposts, and Aurora-lit northern horizons.
                </p>
                <div class="nation-bottom-bar">
                  <div class="nation-identity">
                    <img src="assets/images/snezhnaya-symbol.svg" alt="" class="nation-emblem" />
                    <span class="nation-title">SNEZHNAYA</span>
                  </div>
                  <span class="nation-view-btn">View Package <span aria-hidden="true">&gt;</span></span>
                </div>
              </a>
            </div>
          </div>

          <button class="carousel-arrow next" id="destNextBtn" aria-label="Next Destinations">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="9 18 15 12 9 6"></polyline>
            </svg>
          </button>
        </div>

      </div>
    </div>
  </section>

  <!-- TOUR PACKAGES SECTION -->
  <section id="packages" class="packages-section">
    <div class="section-header-strip">
      <div class="container">
        <h2 class="section-strip-title">TOUR PACKAGES</h2>
      </div>
    </div>

    <div class="section-bg-wrapper bg-packages">
      <div class="container">
        <div class="section-left-heading">
          <h3 class="serif-heading">Popular Packages</h3>
          <p class="section-subcopy">Thoughtfully chosen journeys. Find the one that speaks to you.</p>
        </div>

        <div class="packages-grid">
          <?php if (empty($popularPackages)): ?>
            <p class="section-subcopy" style="grid-column: 1 / -1;">
              No active tour packages are currently available. Please check back soon or submit a general inquiry.
            </p>
          <?php else: ?>
            <?php foreach ($popularPackages as $pkg): ?>
              <?php
                $pkgId          = (int) $pkg['package_id'];
                $pkgTitle       = trim((string) ($pkg['package_title'] ?? ''));
                $nationName     = trim((string) ($pkg['nation_name'] ?? ''));
                $nationSlug     = strtolower($nationName);
                $allowedNations = ['mondstadt', 'liyue', 'inazuma', 'sumeru', 'fontaine', 'natlan', 'snezhnaya'];
                $days           = max(1, (int) $pkg['num_days']);
                $nights         = max(0, (int) $pkg['num_nights']);
                $duration       = sprintf(
                    '%d %s / %d %s',
                    $days,
                    $days === 1 ? 'Day' : 'Days',
                    $nights,
                    $nights === 1 ? 'Night' : 'Nights'
                );
                $meta           = getPackagePresentation($nationName !== '' ? $nationName : $pkgTitle);
                $cardTitle      = $nationName !== '' ? $nationName : $pkgTitle;
                $detailUrl      = in_array($nationSlug, $allowedNations, true)
                    ? $nationSlug . '.php?package=' . $pkgId
                    : $meta['page'];
                $destBanner     = nationResolveImagePath(__DIR__, $pkg['banner_image'] ?? null, $meta['banner']);
                $bannerSrc      = nationResolveImagePath(__DIR__, $pkg['image_path'] ?? null, $destBanner);
                $tagline        = ($nationName !== '' && $pkgTitle !== '')
                    ? $pkgTitle
                    : (trim((string) ($pkg['nation_title'] ?? '')) ?: $meta['tagline']);
                $highlights = $popularStops[$pkgId] ?? [];
                $inquireUrl     = 'client/inquire.php?package_id=' . $pkgId;
                $ariaLabel      = $cardTitle . ' - ' . $tagline;
                $inquireUrl = 'client/package-inquiry.php?package_id=' . $pkgId;
              ?>
              <article class="package-card">
                <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" class="package-banner-link" aria-label="<?= htmlspecialchars($ariaLabel, ENT_QUOTES, 'UTF-8') ?>">
                  <div class="package-banner">
                    <img src="<?= htmlspecialchars($bannerSrc, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($ariaLabel, ENT_QUOTES, 'UTF-8') ?>" />
                  </div>
                </a>
                <div class="package-body">
                  <span class="package-duration"><?= htmlspecialchars($duration, ENT_QUOTES, 'UTF-8') ?></span>
                  <h4 class="package-title"><?= htmlspecialchars($cardTitle, ENT_QUOTES, 'UTF-8') ?></h4>
                  <p class="package-tagline"><?= htmlspecialchars($tagline, ENT_QUOTES, 'UTF-8') ?></p>
                  <?php if (!empty($highlights)): ?>
                    <ul class="package-highlights">
                      <?php foreach ($highlights as $item): ?>
                        <li><?= htmlspecialchars($item, ENT_QUOTES, 'UTF-8') ?></li>
                      <?php endforeach; ?>
                    </ul>
                  <?php endif; ?>
                  <div class="package-footer">
                    <div class="package-price-box">
                      <span class="package-price"><?= htmlspecialchars(formatPhp($pkg['price']), ENT_QUOTES, 'UTF-8') ?></span>
                      <span class="package-per">Per person</span>
                    </div>
                    <a href="<?= htmlspecialchars($inquireUrl, ENT_QUOTES, 'UTF-8') ?>" class="btn-gold btn-sm">INQUIRE NOW</a>
                  </div>
                </div>
              </article>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <!-- ABOUT SECTION -->
  <section id="about" class="about-section">
    <div class="section-header-strip">
      <div class="container">
        <h2 class="section-strip-title">TEYVAT TRAVEL SERVICES</h2>
      </div>
    </div>

    <div class="section-bg-wrapper bg-about">
      <div class="container">
        <div class="section-left-heading">
          <h3 class="serif-heading">A guiding light for your next journey</h3>
        </div>

        <div class="about-asymmetric-grid">
          <div class="director-card-col">
            <div class="director-frame">
              <img src="assets/images/directors-image.svg" alt="Mr. Zhongli - Founder & Travel Director" />
            </div>
            <div class="director-caption">
              <h4 class="director-name">Mr. Zhongli</h4>
              <p class="director-role">Founder &amp; travel director</p>
            </div>
          </div>

          <div class="about-story-card">
            <div class="story-block">
              <h4>Built from a love of discovery</h4>
              <p>
                Teyvat Travel Services was founded by Mr. Zhongli, a former traveler who once wandered through the beauty of the seven nations of Teyvat. Inspired by his experiences, he envisioned himself as a beacon of light for others, allowing them to experience and witness the mesmerizing landscapes, cultures, and sceneries that Teyvat has to offer.
              </p>
            </div>

            <div class="story-block">
              <h4>Our journey, your memories</h4>
              <p>
                Ever since Teyvat Travel Services was established, it has become one of the trusted travel agencies in the land of Teyvat. Although the agency has just started, our mission to provide excellent and accommodating services and our vision to continuously improve our services to meet our clients’ needs are the foundations of a growing legacy that will reach future generations.
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- SPLIT SECTION: WHY TRAVEL & FAQs -->
  <section id="faq" class="split-section">
    <div class="section-header-strip">
      <div class="container split-header-grid">
        <h2 class="section-strip-title">WHY TRAVEL WITH US?</h2>
        <h2 class="section-strip-title">FREQUENTLY ASKED QUESTIONS</h2>
      </div>
    </div>

    <div class="section-bg-wrapper bg-faq">
      <div class="container split-grid">

        <div class="split-column">
          <h3 class="serif-heading">More than just a trip</h3>
          <p class="section-subcopy">A journey you’ll never forget.</p>

          <div class="why-cards-stack">
            <div class="why-horizontal-card">
              <div class="why-thumb">
                <img src="assets/images/local-experience.svg" alt="Local Experience" />
              </div>
              <div class="why-info">
                <h4>LOCAL EXPERIENCE</h4>
                <p>Immerse yourself in the authentic cultures, cuisines, and traditions of each nation. Discover breathtaking landscapes and unique experiences that make every destination worth exploring!</p>
              </div>
            </div>

            <div class="why-horizontal-card">
              <div class="why-thumb">
                <img src="assets/images/easy-inquiry.svg" alt="Easy Inquiry" />
              </div>
              <div class="why-info">
                <h4>EASY INQUIRY</h4>
                <p>Enjoy quick and hassle-free communication with our travel team. Don't hesitate to reach out with any questions about our services and travel packages. We're always happy to assist!</p>
              </div>
            </div>

            <div class="why-horizontal-card">
              <div class="why-thumb">
                <img src="assets/images/curated-tours.svg" alt="Chosen Tours" />
              </div>
              <div class="why-info">
                <h4>CHOSEN TOURS</h4>
                <p>Enjoy carefully planned itineraries designed for a hassle-free and memorable journey. Spend less time planning and more time exploring everything Teyvat has to offer!</p>
              </div>
            </div>

            <div class="why-horizontal-card">
              <div class="why-thumb">
                <img src="assets/images/client-satisfaction.svg" alt="Seamless Hospitality" />
              </div>
              <div class="why-info">
                <h4>SEAMLESS HOSPITALITY</h4>
                <p>Your happiness is our priority. We strive to make every journey worthwhile, ensuring that every package you book and every destination you visit is worth your time and money!</p>
              </div>
            </div>
          </div>
        </div>

        <div class="split-column">
          <h3 class="serif-heading">A little clarity before you go</h3>
          <p class="section-subcopy">Find quick answers to common questions.</p>

          <div class="faq-accordion" id="faqAccordion">
            <div class="faq-item">
              <button class="faq-trigger" type="button" aria-expanded="false">
                <span>What are your tour packages?</span>
                <svg class="faq-chevron" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </button>
              <div class="faq-panel">
                <div class="faq-answer">
                  We offer curated multi-day guided expeditions across all seven nations of Teyvat—including Mondstadt, Liyue, Inazuma, Sumeru, Fontaine, Natlan, and Snezhnaya—tailored for solo travelers, couples, and groups.
                </div>
              </div>
            </div>

            <div class="faq-item">
              <button class="faq-trigger" type="button" aria-expanded="false">
                <span>What’s included in the package?</span>
                <svg class="faq-chevron" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </button>
              <div class="faq-panel">
                <div class="faq-answer">
                  Standard packages cover hotel or inn accommodations, regional waypoint and charter transfers, daily local breakfast, entrance permits to landmarks, and a licensed Teyvat tour guide.
                </div>
              </div>
            </div>

            <div class="faq-item">
              <button class="faq-trigger" type="button" aria-expanded="false">
                <span>Can I customize the itinerary?</span>
                <svg class="faq-chevron" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </button>
              <div class="faq-panel">
                <div class="faq-answer">
                  Yes! You can add extra days, swap landmark stops, upgrade accommodations, or combine neighboring nations into a custom cross-region itinerary during your inquiry.
                </div>
              </div>
            </div>

            <div class="faq-item">
              <button class="faq-trigger" type="button" aria-expanded="false">
                <span>What are the available payment methods?</span>
                <svg class="faq-chevron" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </button>
              <div class="faq-panel">
                <div class="faq-answer">
                  We accept Visa, Mastercard, BDO, Metrobank, BPI bank transfers, as well as GCash and PayMaya e-wallet payments.
                </div>
              </div>
            </div>

            <div class="faq-item">
              <button class="faq-trigger" type="button" aria-expanded="false">
                <span>Do you offer group discounts?</span>
                <svg class="faq-chevron" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </button>
              <div class="faq-panel">
                <div class="faq-answer">
                  Yes, parties of 4 or more travelers receive tiered group discounts of up to 15% off per person, plus complimentary private charter upgrades for groups of 8 or more.
                </div>
              </div>
            </div>

            <div class="faq-item">
              <button class="faq-trigger" type="button" aria-expanded="false">
                <span>How does the cancellation policy work?</span>
                <svg class="faq-chevron" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </button>
              <div class="faq-panel">
                <div class="faq-answer">
                  Cancellations made 7 or more days prior to departure qualify for a partial refund, while cancellations within 6 days of departure incur a standard administrative fee.
                </div>
              </div>
            </div>

            <div class="faq-item">
              <button class="faq-trigger" type="button" aria-expanded="false">
                <span>How quickly can the agency respond to client inquiries?</span>
                <svg class="faq-chevron" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </button>
              <div class="faq-panel">
                <div class="faq-answer">
                  Our travel consultants respond to all online inquiries within 2 to 6 business hours, and within 24 hours on weekends and regional holidays.
                </div>
              </div>
            </div>

            <div class="faq-item">
              <button class="faq-trigger" type="button" aria-expanded="false">
                <span>Does the travel agency offer installment payment options?</span>
                <svg class="faq-chevron" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                  <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
              </button>
              <div class="faq-panel">
                <div class="faq-answer">
                  Yes, we offer flexible 50/50 down payment plans as well as 3- to 6-month installment terms through BDO, BPI, and Metrobank credit cards on select packages.
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>
    </div>
  </section>

  <!-- PAYMENT GUIDELINES & BOOKING POLICIES SECTION -->
  <section id="other-services" class="policies-section">
    <div class="section-header-strip centered-strip">
      <div class="container">
        <h2 class="section-strip-title">PAYMENT GUIDELINES &amp; BOOKING POLICIES</h2>
      </div>
    </div>

    <div class="section-bg-wrapper bg-policies">
      <div class="container">
        <p class="policies-lead">
          Choose your preferred payment method and enjoy secure transactions. Plan your journey with confidence with our clear payment, refund, and cancellation policies for a hassle-free experience!
        </p>

        <div class="policies-asymmetric-grid">
          <div class="policies-left-stack">
            <div class="policy-white-card">
              <h3 class="policy-card-heading">ACCEPTED PAYMENT METHODS</h3>
              <div class="payment-logos-wrap">
                <div class="pay-badge"><img src="assets/images/VISA.svg" alt="Visa" /></div>
                <div class="pay-badge"><img src="assets/images/bdo.svg" alt="BDO" /></div>
                <div class="pay-badge"><img src="assets/images/metrobank.svg" alt="Metrobank" /></div>
                <div class="pay-badge"><img src="assets/images/bpi.svg" alt="BPI" /></div>
                <div class="pay-badge"><img src="assets/images/mastercard.svg" alt="Mastercard" /></div>
                <div class="pay-badge"><img src="assets/images/gcash.svg" alt="GCash" /></div>
                <div class="pay-badge"><img src="assets/images/paymaya.svg" alt="PayMaya" /></div>
              </div>
              <p class="payment-footnote">You may choose from the following secure and trusted payment options.</p>
            </div>

            <div class="policy-white-card">
              <h3 class="policy-card-heading">REFUND AND CANCELLATION POLICY</h3>

              <div class="accent-item">
                <h4>CANCELLATION</h4>
                <p>Cancellations made 7 or more days before the scheduled departure are eligible for a partial refund. Cancellations made within 6 days of departure may be subject to a cancellation fee.</p>
              </div>

              <div class="accent-divider"></div>

              <div class="accent-item">
                <h4>RESCHEDULING</h4>
                <p>Rescheduling requests made 5 or more days before the scheduled departure are allowed, subject to availability and possible fare adjustments.</p>
              </div>

              <div class="accent-divider"></div>

              <div class="accent-item">
                <h4>REFUND</h4>
                <p>Refunds are processed within 7–14 business days after approval. The refund amount may vary depending on the package and cancellation terms.</p>
              </div>
            </div>
          </div>

          <div class="policy-white-card tall-guidelines-card">
            <h3 class="policy-card-heading">PAYMENT GUIDELINES</h3>

            <div class="accent-item">
              <h4>FULL PAYMENT</h4>
              <p>Pay the total amount at once via your preferred payment method. This option is quick, secure and bookings will be confirmed once payment is verified.</p>
            </div>

            <div class="accent-divider"></div>

            <div class="accent-item">
              <h4>DOWN PAYMENT</h4>
              <p>Pay 50% of the total amount now, and the remaining 50% before your travel date. A great option for a balanced payment plan.</p>
            </div>

            <div class="accent-divider"></div>

            <div class="accent-item">
              <h4>HALF PAYMENT</h4>
              <p>Pay a portion of the total amount (usually 30-50%) to reserve your slot. The remaining balance can be paid before your travel date.</p>
            </div>

            <div class="accent-divider"></div>

            <div class="accent-item">
              <h4>INSTALLMENT PAYMENT</h4>
              <p>For selected packages, we offer installment options through partner banks and payment gateways. Terms may vary depending on the package and provider.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- FOOTER SECTION -->
  <footer class="footer-section">
    <div class="container footer-grid">
      <div class="footer-brand-col">
        <a href="#home" class="footer-logo">
          <img src="assets/images/travel-logo-blue.png" alt="Teyvat Travel Services" />
        </a>
        <p class="footer-tagline">Seven Nations. One Extraordinary Journey.</p>
      </div>

      <div class="footer-col">
        <h4 class="footer-heading">EXPLORE</h4>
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

      <div class="footer-col">
        <h4 class="footer-heading">CONTACT US</h4>
        <ul class="footer-contact-list">
          <li>
            <span class="navy-icon-circle">
              <img src="assets/images/email-icon.svg" alt="Email" />
            </span>
            <span>teyvatservicestravel@gmail.com</span>
          </li>
          <li>
            <span class="navy-icon-circle">
              <img src="assets/images/phone-icon.svg" alt="Phone" />
            </span>
            <span>(+63) 912 345 6789</span>
          </li>
          <li>
            <span class="navy-icon-circle">
              <img src="assets/images/location-icon.png" alt="Address" />
            </span>
            <span>Liyue, Teyvat Travel Services</span>
          </li>
        </ul>
      </div>

      <div class="footer-col">
        <h4 class="footer-heading">CONNECT WITH US</h4>
        <p class="footer-handles">
          Teyvat Travel Services<br />
          @teyvattravelservices
        </p>
        <div class="footer-social-row">
          <a href="#" class="navy-icon-circle" aria-label="Facebook">
            <img src="assets/images/facebook-icon.svg" alt="Facebook" />
          </a>
          <a href="#" class="navy-icon-circle" aria-label="Instagram">
            <img src="assets/images/instagram-icon.svg" alt="Instagram" />
          </a>
          <a href="#" class="navy-icon-circle" aria-label="X">
            <img src="assets/images/x-icon.svg" alt="X" />
          </a>
          <a href="#" class="navy-icon-circle" aria-label="YouTube">
            <img src="assets/images/youtube-icon.svg" alt="YouTube" />
          </a>
        </div>
      </div>
    </div>
  </footer>

  <script src="js/homescript.js?v=<?= is_file(__DIR__ . '/js/homescript.js') ? filemtime(__DIR__ . '/js/homescript.js') : '1' ?>" defer></script>
</body>
</html>