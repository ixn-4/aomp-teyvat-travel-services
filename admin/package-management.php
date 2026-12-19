<?php
session_start();
$admin_name =$_SESSION['user_name'] ?? 'Travel team';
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

    <link rel="stylesheet" href="css/admin.css">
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
        .pkg-mgmt-page .package-nation-text {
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
                        <button type="button" class="pkg-filter-opt" data-filter="inactive">Inactive Only</button>
                        <button type="button" class="pkg-filter-opt" data-filter="pinned">Pinned Only</button>
                    </div>
                </div>
            </div>

            <a href="package-management-view.php?mode=add" class="btn-add-package">Add Package +</a>
        </div>

        <hr class="packages-divider">

        <section class="packages-grid" id="packagesGrid"></section>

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

    function escapeHTML(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function forcePng(src) {
        const s = String(src || '').trim();
        if (!s) return '../assets/images/travel-logo-blue.png';
        if (s.startsWith('data:image/')) return s;
        return s.replace(/\.(jpe?g|webp)$/i, '.png');
    }

    const ASSET_MAP = {
        inazuma: {
            package: '../assets/images/inazuma_package.png',
            itineraries: [
                '../assets/images/Narukami_Island.png',
                '../assets/images/Ritou_Trading_Port.png',
                '../assets/images/Tenshukaku.png'
            ]
        },
        mondstadt: {
            package: '../assets/images/mondstadt_package.png',
            itineraries: [
                '../assets/images/Starfell_Lake.png',
                '../assets/images/Windrise.png',
                '../assets/images/Dornman_Port.png'
            ]
        }
    };

    const defaultPackages = [
        {
            id: 1,
            name: 'Inazuma',
            nation: 'Inazuma',
            description: 'Discover the eternal land of lightning, sacred cherry blossoms, and historic island citadels across the Inazuma archipelago.',
            image: '../assets/images/inazuma_package.png',
            price: 'Php 18,000',
            days: 4,
            nights: 3,
            duration: '4 Days / 3 Nights',
            isActive: true,
            isPinned: true,
            availability: [
                { travelDate: 'December 22, 2026', slots: 30, remainingSlots: 28 }
            ],
            itineraries: [
                {
                    name: 'Narukami Island Grand Shrine',
                    description: 'Ascend Mt. Yougou through vibrant vermilion torii gates to visit the sacred Grand Narukami Shrine and Sacred Sakura.',
                    image: '../assets/images/Narukami_Island.png'
                },
                {
                    name: 'Ritou Trading Port',
                    description: 'Explore the bustling merchant docks, autumn maple avenues, and international trade district of Ritou.',
                    image: '../assets/images/Ritou_Trading_Port.png'
                },
                {
                    name: 'Tenshukaku',
                    description: 'Walk along the grand avenues of Inazuma City leading up to the majestic seat of the Raiden Shogun.',
                    image: '../assets/images/Tenshukaku.png'
                }
            ],
            inclusions: [
                '4 Days and 3 Nights Hotel Accommodation',
                'Daily Hotel Breakfast',
                'Inter-island Ferry & Port Transfers'
            ],
            exclusions: [
                'Round Trip Airfare',
                'Other meals and personal expenses',
                'Hotel security deposits'
            ],
            vibe: 'Serene island temples, dramatic coastal cliffs, and vibrant festival evenings.',
            wardrobe: 'Pack breathable layers, comfortable walking shoes for shrine steps, and a light rain jacket.',
            bagChecklist: [
                'Water bottle',
                'Comfortable walking shoes',
                'Light rain jacket',
                'Camera'
            ]
        },
        {
            id: 2,
            name: 'Mondstadt',
            nation: 'Mondstadt',
            description: 'Experience the romantic charm of windmills, rolling green hills, and historic stone architecture from Starfell Lake to Dornman Port.',
            image: '../assets/images/mondstadt_package.png',
            price: 'Php 19,500',
            days: 5,
            nights: 4,
            duration: '5 Days / 4 Nights',
            isActive: true,
            isPinned: false,
            availability: [
                { travelDate: 'December 04, 2026', slots: 35, remainingSlots: 35 }
            ],
            itineraries: [
                {
                    name: 'Starfell Lake',
                    description: 'A serene freshwater lake surrounded by golden cliffs, clear waters, and scenic lakeside paths in Starfell Valley.',
                    image: '../assets/images/Starfell_Lake.png'
                },
                {
                    name: 'Windrise',
                    description: 'Visit the iconic giant ancient tree overlooking rolling plains, drifting dandelion seeds, and open Anemo breezes.',
                    image: '../assets/images/Windrise.png'
                },
                {
                    name: 'Dornman Port',
                    description: 'Explore Mondstadt’s northern harbor gateway lined with coastal piers, windmills, and trade routes.',
                    image: '../assets/images/Dornman_Port.png'
                }
            ],
            inclusions: [
                '5 Days and 4 Nights Hotel Accommodation',
                'Daily Hotel Breakfast',
                'Round trip airport & port transfers'
            ],
            exclusions: [
                'Round Trip Airfare',
                'Other meals and personal expenses',
                'Hotel security deposits'
            ],
            vibe: 'Welcome to Mondstadt, where you will experience breezy days, rolling hills, and a relaxing countryside atmosphere—perfect for leisurely walks and peaceful picnics.',
            wardrobe: 'Pack light layers, a sturdy windbreaker for the Anemo breezes near Starfell Lake and Windrise, and comfortable walking shoes.',
            bagChecklist: [
                'Water bottle',
                'Personal medications',
                'Walking shoes',
                'Windbreaker',
                'Light layers'
            ]
        }
    ];

    function normalizePackageImage(pkg) {
        if (pkg?.image && String(pkg.image).startsWith('data:image/')) {
            return pkg.image;
        }
        const key = String(pkg?.name || '').toLowerCase();
        const preset = ASSET_MAP[key];
        if (preset) return preset.package;
        return forcePng(pkg?.image);
    }

    function ensureThreeItineraries(pkgName, rawList, fallbackList) {
        const key = String(pkgName || '').toLowerCase();
        const preset = ASSET_MAP[key];
        const base = Array.isArray(rawList) ? [...rawList] : [];
        const fb = Array.isArray(fallbackList) ? fallbackList : defaultPackages[0].itineraries;

        while (base.length < 3) {
            const fill = fb[base.length] || fb[0];
            base.push({ ...fill });
        }

        return base.slice(0, 3).map((item, idx) => {
            const fallbackItem = fb[idx] || fb[0];
            const isStaleCider = String(item?.name || '').trim().toLowerCase() === 'cider lake';
            const customImg = (item?.image && String(item.image).startsWith('data:image/')) ? item.image : null;
            return {
                ...fallbackItem,
                ...item,
                name: isStaleCider ? fallbackItem.name : (item?.name || fallbackItem.name),
                description: isStaleCider ? fallbackItem.description : (item?.description || fallbackItem.description),
                image: customImg || (preset ? preset.itineraries[idx] : forcePng(item?.image || fallbackItem.image))
            };
        });
    }

    function getManagedPackages() {
        let saved = null;
        try {
            saved = JSON.parse(localStorage.getItem('managedPackages'));
        } catch (err) {
            saved = null;
        }

        const sourceList = (Array.isArray(saved) && saved.length > 0) ? saved : defaultPackages;

        const list = sourceList.map(pkg => {
            const fallback = defaultPackages.find(d => Number(d.id) === Number(pkg.id)) || defaultPackages[0];
            const pkgName = pkg.name || fallback.name;

            return {
                ...fallback,
                ...pkg,
                name: pkgName,
                nation: (pkg.nation !== undefined && String(pkg.nation).trim() !== '') ? pkg.nation : (fallback.nation || ''),
                duration: pkg.duration || fallback.duration,
                price: pkg.price || fallback.price,
                isActive: pkg.isActive !== undefined ? Boolean(pkg.isActive) : Boolean(fallback.isActive),
                isPinned: pkg.isPinned !== undefined ? Boolean(pkg.isPinned) : Boolean(fallback.isPinned),
                image: normalizePackageImage({ ...fallback, ...pkg }),
                itineraries: ensureThreeItineraries(pkgName, pkg.itineraries, fallback.itineraries)
            };
        });

        return [...list].sort((a, b) => {
            const pinDiff = Number(Boolean(b.isPinned)) - Number(Boolean(a.isPinned));
            if (pinDiff !== 0) return pinDiff;
            return Number(a.id || 0) - Number(b.id || 0);
        });
    }

    let currentFilter = 'all';
    const searchInput = document.getElementById('packageSearchInput');
    const gridEl = document.getElementById('packagesGrid');

    function renderPackages() {
        const packages = getManagedPackages();
        const query = searchInput.value.trim().toLowerCase();

        const filtered = packages.filter(pkg => {
            const matchesName = !query ||
                (pkg.name || '').toLowerCase().includes(query) ||
                (pkg.nation || '').toLowerCase().includes(query);
            if (!matchesName) return false;
            if (currentFilter === 'active') return Boolean(pkg.isActive);
            if (currentFilter === 'inactive') return !Boolean(pkg.isActive);
            if (currentFilter === 'pinned') return Boolean(pkg.isPinned);
            return true;
        });

        gridEl.innerHTML = '';

        if (filtered.length === 0) {
            gridEl.innerHTML = `<p class="empty-packages-msg">No travel packages match your search.</p>`;
            return;
        }

        filtered.forEach(pkg => {
            const durationText = pkg.duration || `${pkg.days || 3} Days / ${pkg.nights || 2} Nights`;
            const highlights = (pkg.itineraries || []).slice(0, 3);
            const highlightsHTML = highlights.map(it => `<li>${escapeHTML(it.name)}</li>`).join('');
            const imageSrc = normalizePackageImage(pkg);

            const card = document.createElement('article');
            card.className = 'package-admin-card';

            card.innerHTML = `
                <div class="package-card-banner">
                    <img src="${escapeHTML(imageSrc)}" alt="${escapeHTML(pkg.name)}" onerror="this.onerror=null;this.src='../assets/images/travel-logo-blue.png'">
                </div>

                <div class="package-card-body">
                    <div class="package-card-top">
                        <div>
                            <span class="package-duration-text">${escapeHTML(durationText)}</span>
                            <h2 class="package-card-title">${escapeHTML(pkg.name)}</h2>
                            ${pkg.nation ? `<p class="package-nation-text">${escapeHTML(pkg.nation)}</p>` : ''}
                        </div>

                        <div class="package-badges-col">
                            ${pkg.isActive ? '<span class="pkg-pill-navy">Active</span>' : '<span class="pkg-pill-muted">Inactive</span>'}
                            ${pkg.isPinned ? '<span class="pkg-pill-navy">Pinned</span>' : ''}
                        </div>
                    </div>

                    <ul class="package-highlights-list">
                        ${highlightsHTML}
                    </ul>

                    <div class="package-price-block">
                        <span class="package-price-amount">${escapeHTML(pkg.price)}</span>
                        <span class="package-price-sub">Per person</span>
                    </div>

                    <div class="package-card-actions">
                        <a href="package-management-view.php?id=${encodeURIComponent(pkg.id)}&mode=view" class="btn-pkg-card">View</a>
                        <a href="package-management-view.php?id=${encodeURIComponent(pkg.id)}&mode=edit" class="btn-pkg-card">Edit</a>
                    </div>
                </div>
            `;
            gridEl.appendChild(card);
        });
    }

    document.querySelectorAll('.pkg-filter-opt').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.pkg-filter-opt').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            currentFilter = btn.dataset.filter;
            pkgFilterLabel.textContent = btn.dataset.filter === 'all' ? 'Filter' : btn.textContent;
            pkgFilterWrap.classList.remove('open');
            renderPackages();
        });
    });

    searchInput.addEventListener('input', renderPackages);
    document.addEventListener('DOMContentLoaded', renderPackages);
    </script>

</body>
</html>