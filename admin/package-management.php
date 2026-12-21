<?php
declare(strict_types=1);
session_start();

if (empty($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

$admin_name = $_SESSION['display_name'] ?? 'Travel team';
require_once __DIR__ . '/../config/db.php';
$flash = null;
if (isset($_SESSION['pkg_flash']) && is_array($_SESSION['pkg_flash'])) {
    $flash = $_SESSION['pkg_flash'];
    unset($_SESSION['pkg_flash']);
}

function formatPhp(float|string $amount): string
{
    $value    = (float) $amount;
    $decimals = ((int) round($value * 100) % 100 === 0) ? 0 : 2;
    return 'Php ' . number_format($value, $decimals);
}

function formatDuration(int $days, int $nights): string
{
    return sprintf(
        '%d %s / %d %s',
        $days,
        $days === 1 ? 'Day' : 'Days',
        $nights,
        $nights === 1 ? 'Night' : 'Nights'
    );
}

function resolveImagePath(?string $path): string
{
    $trimmed = trim((string) $path);
    return $trimmed !== '' ? $trimmed : '../assets/images/travel-logo-blue.png';
}

$packages        = [];
$highlightsByPkg = [];
$loadError       = '';

try {
    $packages = $pdo->query("
        SELECT
            p.package_id,
            p.package_title,
            p.price,
            p.num_days,
            p.num_nights,
            p.image_path,
            p.is_featured,
            p.status,
            d.nation_name,
            d.nation_title
        FROM Packages p
        JOIN Destinations d ON d.destination_id = p.destination_id
        ORDER BY
            (p.status = 'active') DESC,
            p.is_featured DESC,
            p.created_at DESC,
            p.package_id DESC
    ")->fetchAll();

    $itinRows = $pdo->query("
        SELECT package_id, location_title
        FROM Itineraries
        ORDER BY package_id ASC, itinerary_id ASC
    ")->fetchAll();

    foreach ($itinRows as $row) {
        $pkgId = (int) $row['package_id'];
        if (!isset($highlightsByPkg[$pkgId])) {
            $highlightsByPkg[$pkgId] = [];
        }
        if (count($highlightsByPkg[$pkgId]) < 3) {
            $highlightsByPkg[$pkgId][] = $row['location_title'];
        }
    }
} catch (PDOException $e) {
    error_log('Package list query failed: ' . $e->getMessage());
    $loadError = 'Could not load packages right now. Please try again.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - Manage Packages</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/admin.css?v=<?= filemtime(__DIR__ . '/css/admin.css') ?>">
    <style>
        .pkg-mgmt-page .admin-module-tabs {
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
            flex-wrap: wrap !important;
        }
        .pkg-mgmt-page .packages-toolbar {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 12px !important;
            flex-wrap: wrap !important;
        }
        .pkg-mgmt-page .packages-toolbar-left {
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
            flex-wrap: wrap !important;
        }
        .pkg-mgmt-page .packages-grid {
            display: grid !important;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)) !important;
            gap: 20px !important;
            align-items: start !important;
        }
        .pkg-mgmt-page .package-admin-card {
            display: flex !important;
            flex-direction: column !important;
            height: 100% !important;
        }
        .pkg-mgmt-page .package-card-body {
            display: flex !important;
            flex-direction: column !important;
            flex: 1 1 auto !important;
        }
        .pkg-mgmt-page .package-card-top {
            display: flex !important;
            align-items: flex-start !important;
            justify-content: space-between !important;
            gap: 12px !important;
        }
        .pkg-mgmt-page .package-badges-col {
            display: flex !important;
            flex-direction: column !important;
            align-items: flex-end !important;
            gap: 6px !important;
            flex-shrink: 0 !important;
        }
        .pkg-mgmt-page .package-subtitle-text {
            margin: 4px 0 0;
            font-size: 0.85rem;
            color: #4A77A8;
            font-weight: 500;
        }
        .pkg-mgmt-page .package-price-block {
            margin-top: auto !important;
        }
        .pkg-mgmt-page .package-card-actions {
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
        }
        .pkg-mgmt-page .package-card-banner img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .pkg-mgmt-page input[type="number"]::-webkit-outer-spin-button,
        .pkg-mgmt-page input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        .pkg-mgmt-page input[type="number"] {
            -moz-appearance: textfield;
        }
        .pkg-mgmt-page .pkg-alert {
            padding: 11px 14px;
            border-radius: 8px;
            font-size: 0.84rem;
            font-weight: 600;
            margin-bottom: 18px;
        }
        .pkg-mgmt-page .pkg-alert-success {
            background: #E6F7EE;
            border: 1px solid #B7E4CC;
            color: #16653E;
        }
        .pkg-mgmt-page .pkg-alert-error {
            background: #FDECEA;
            border: 1px solid #F4C7C3;
            color: #7A2323;
        }
        .pkg-mgmt-page .empty-packages-msg {
            color: #3E5A78;
            font-size: 0.9rem;
            margin: 8px 0;
        }
    </style>
</head>
<body class="pkg-mgmt-page">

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

    <main class="admin-main">

        <nav class="admin-module-tabs" aria-label="Admin Modules">
            <a href="overview.php" class="admin-tab-pill">Overview</a>

            <div class="admin-tab-dropdown-wrap" id="inquiryNavDropdown">
                <button type="button" class="admin-tab-pill admin-tab-dropdown-btn" id="inquiryNavBtn" aria-expanded="false">
                    <span>Inquiry Management</span>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9"></polyline>
                    </svg>
                </button>
                <div class="admin-tab-dropdown-menu" id="inquiryNavMenu">
                    <a href="general-inquiries.php">General Inquiries</a>
                    <a href="package-inquiries.php">Package Inquiries</a>
                </div>
            </div>

            <a href="booking-management.php" class="admin-tab-pill">Booking Management</a>
            <a href="package-management.php" class="admin-tab-pill active">Package Management</a>
        </nav>

        <div class="admin-page-header">
            <span class="admin-eyebrow">PACKAGE MANAGEMENT</span>
            <h1 class="admin-page-title">Manage Packages</h1>
            <p class="admin-page-subtitle">Create, edit, and organize packages, pricing tiers, and inclusions.</p>
        </div>

        <?php if ($flash): ?>
            <?php $flashClass = ($flash['type'] ?? '') === 'error' ? 'pkg-alert-error' : 'pkg-alert-success'; ?>
            <div class="pkg-alert <?= $flashClass ?>" role="alert">
                <?= htmlspecialchars((string) ($flash['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <div class="packages-toolbar">
            <div class="packages-toolbar-left">
                <input type="text" id="packageSearchInput" class="search-input" placeholder="Search by package name">

                <div class="pkg-filter-wrap" id="pkgFilterWrap">
                    <button type="button" id="pkgFilterBtn" class="filter-btn" aria-expanded="false">
                        <span id="pkgFilterLabel">Filter</span>
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="6 9 12 15 18 9"></polyline>
                        </svg>
                    </button>
                    <div class="admin-tab-dropdown-menu" id="pkgFilterMenu">
                        <button type="button" class="pkg-filter-opt active" data-filter="all">All Packages</button>
                        <button type="button" class="pkg-filter-opt" data-filter="active">Active Only</button>
                        <button type="button" class="pkg-filter-opt" data-filter="archived">Archived Only</button>
                        <button type="button" class="pkg-filter-opt" data-filter="pinned">Pinned Only</button>
                    </div>
                </div>
            </div>

            <a href="package-management-view.php?mode=add" class="btn-add-package">Add Package +</a>
        </div>

        <hr class="packages-divider">

        <section class="packages-grid" id="packagesGrid">
            <?php if ($loadError !== ''): ?>
                <p class="empty-packages-msg" style="grid-column: 1 / -1;">
                    <?= htmlspecialchars($loadError, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php elseif (empty($packages)): ?>
                <p class="empty-packages-msg" id="emptyPackagesMsg" style="grid-column: 1 / -1;">
                    No travel packages have been added yet.
                </p>
            <?php else: ?>
                <?php foreach ($packages as $pkg): ?>
                    <?php
                        $pkgId      = (int) $pkg['package_id'];
                        $isActive   = ($pkg['status'] === 'active');
                        $isPinned   = ((int) $pkg['is_featured'] === 1);
                        $highlights = $highlightsByPkg[$pkgId] ?? [];
                        $searchKey  = mb_strtolower($pkg['package_title'] . ' ' . $pkg['nation_name'], 'UTF-8');
                        $imageSrc   = resolveImagePath($pkg['image_path']);
                        $duration   = formatDuration((int) $pkg['num_days'], (int) $pkg['num_nights']);
                    ?>
                    <article
                        class="package-admin-card"
                        data-search="<?= htmlspecialchars($searchKey, ENT_QUOTES, 'UTF-8') ?>"
                        data-status="<?= $isActive ? 'active' : 'archived' ?>"
                        data-pinned="<?= $isPinned ? '1' : '0' ?>"
                    >
                        <div class="package-card-banner">
                            <img
                                src="<?= htmlspecialchars($imageSrc, ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= htmlspecialchars($pkg['package_title'], ENT_QUOTES, 'UTF-8') ?>"
                                onerror="this.onerror=null;this.src='../assets/images/travel-logo-blue.png';"
                            >
                        </div>

                        <div class="package-card-body">
                            <div class="package-card-top">
                                <div>
                                    <span class="package-duration-text"><?= htmlspecialchars($duration, ENT_QUOTES, 'UTF-8') ?></span>
                                    <h2 class="package-card-title"><?= htmlspecialchars($pkg['package_title'], ENT_QUOTES, 'UTF-8') ?></h2>
                                    <?php if (trim((string) $pkg['nation_title']) !== ''): ?>
                                        <p class="package-subtitle-text"><?= htmlspecialchars($pkg['nation_title'], ENT_QUOTES, 'UTF-8') ?></p>
                                    <?php endif; ?>
                                </div>

                                <div class="package-badges-col">
                                    <?php if ($isActive): ?>
                                        <span class="pkg-pill-navy">Active</span>
                                    <?php else: ?>
                                        <span class="pkg-pill-muted">Archived</span>
                                    <?php endif; ?>
                                    <?php if ($isPinned): ?>
                                        <span class="pkg-pill-navy">Pinned</span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <ul class="package-highlights-list">
                                <?php if (!empty($highlights)): ?>
                                    <?php foreach ($highlights as $landmark): ?>
                                        <li><?= htmlspecialchars($landmark, ENT_QUOTES, 'UTF-8') ?></li>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li style="list-style: none; margin-left: -16px; color: #64748B;">No itinerary stops yet.</li>
                                <?php endif; ?>
                            </ul>

                            <div class="package-price-block">
                                <span class="package-price-amount"><?= htmlspecialchars(formatPhp($pkg['price']), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="package-price-sub">Per person</span>
                            </div>

                            <div class="package-card-actions">
                                <a href="package-management-view.php?id=<?= $pkgId ?>&amp;mode=view" class="btn-pkg-card">View</a>
                                <a href="package-management-view.php?id=<?= $pkgId ?>&amp;mode=edit" class="btn-pkg-card">Edit</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>

                <p class="empty-packages-msg" id="emptyPackagesMsg" style="grid-column: 1 / -1;" hidden>
                    No travel packages match your search.
                </p>
            <?php endif; ?>
        </section>

    </main>

    <script>
    const inquiryNavWrap = document.getElementById('inquiryNavDropdown');
    const inquiryNavBtn = document.getElementById('inquiryNavBtn');

    inquiryNavBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = inquiryNavWrap.classList.toggle('open');
        inquiryNavBtn.setAttribute('aria-expanded', String(isOpen));
    });

    const pkgFilterWrap = document.getElementById('pkgFilterWrap');
    const pkgFilterBtn = document.getElementById('pkgFilterBtn');
    const pkgFilterLabel = document.getElementById('pkgFilterLabel');

    pkgFilterBtn.addEventListener('click', (e) => {
        e.stopPropagation();
        const isOpen = pkgFilterWrap.classList.toggle('open');
        pkgFilterBtn.setAttribute('aria-expanded', String(isOpen));
    });

    document.addEventListener('click', () => {
        inquiryNavWrap.classList.remove('open');
        inquiryNavBtn.setAttribute('aria-expanded', 'false');
        pkgFilterWrap.classList.remove('open');
        pkgFilterBtn.setAttribute('aria-expanded', 'false');
    });

    let currentFilter = 'all';
    const searchInput = document.getElementById('packageSearchInput');
    const cards = Array.from(document.querySelectorAll('#packagesGrid .package-admin-card'));
    const emptyMsg = document.getElementById('emptyPackagesMsg');

    function applyFilters() {
        const query = searchInput.value.trim().toLowerCase();
        let visibleCount = 0;

        cards.forEach((card) => {
            const searchText = card.dataset.search || '';
            const status = card.dataset.status || '';
            const isPinned = card.dataset.pinned === '1';

            const matchesSearch = !query || searchText.includes(query);
            let matchesFilter = true;

            if (currentFilter === 'active') {
                matchesFilter = status === 'active';
            } else if (currentFilter === 'archived') {
                matchesFilter = status === 'archived';
            } else if (currentFilter === 'pinned') {
                matchesFilter = isPinned;
            }

            const show = matchesSearch && matchesFilter;
            card.hidden = !show;
            if (show) {
                card.style.removeProperty('display');
                visibleCount++;
            } else {
                card.style.setProperty('display', 'none', 'important');
            }
        });

        if (emptyMsg && cards.length > 0) {
            emptyMsg.hidden = visibleCount > 0;
        }
    }

    document.querySelectorAll('.pkg-filter-opt').forEach((btn) => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.pkg-filter-opt').forEach((b) => b.classList.remove('active'));
            btn.classList.add('active');
            currentFilter = btn.dataset.filter;
            pkgFilterLabel.textContent = currentFilter === 'all' ? 'Filter' : btn.textContent;
            pkgFilterWrap.classList.remove('open');
            pkgFilterBtn.setAttribute('aria-expanded', 'false');
            applyFilters();
        });
    });

    searchInput.addEventListener('input', applyFilters);
    </script>

</body>
</html>