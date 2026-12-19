<?php
session_start();
$admin_name = $_SESSION['user_name'] ?? 'Travel team';
$package_id = isset($_GET['id']) ? (int)$_GET['id'] : 1;
if ($package_id < 1) {
    $package_id = 1;
}
$raw_mode = isset($_GET['mode']) ? strtolower(trim($_GET['mode'])) : 'view';
if (!in_array($raw_mode, ['view', 'edit', 'add'], true)) {
    $raw_mode = 'view';
}
$mode = $raw_mode;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - Package Details</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/admin.css">
    <style>
        body {
            margin: 0;
            font-family: 'Inter', sans-serif;
            color: #173B61;
            background-color: #F6F8FA;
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
        .pkg-view-canvas {
            min-height: calc(100vh - 71px);
            padding: 28px 16px 52px;
            background:
                linear-gradient(rgba(255, 255, 255, 0.45), rgba(255, 255, 255, 0.55)),
                url('../assets/images/home-bg.png') center/cover no-repeat fixed;
        }
        .pkg-detail-card {
            max-width: 860px;
            margin: 0 auto;
            background: #FFFFFF;
            border-radius: 12px;
            border: 1px solid #DCE6F0;
            box-shadow: 0 10px 28px rgba(23, 59, 97, 0.08);
            padding: 28px 34px;
            box-sizing: border-box;
        }
        .pkg-detail-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        .pkg-detail-title {
            margin: 0;
            font-family: 'Gentium Book Plus', Georgia, serif;
            font-size: 1.55rem;
            font-weight: 700;
            color: #173B61;
        }
        .pkg-header-actions {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-pin-header {
            background: #F4F7FA;
            border: 1px solid #C9D8E6;
            color: #173B61;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 5px 12px;
            border-radius: 6px;
            cursor: pointer;
        }
        .btn-pin-header.is-pinned {
            background: #FCE39A;
            border-color: #F3D172;
        }
        .pkg-close-btn {
            text-decoration: none;
            color: #173B61;
            font-size: 1.35rem;
            font-weight: 600;
            padding: 4px 10px;
            border-radius: 6px;
        }
        .pkg-close-btn:hover {
            background: #F3F6FA;
        }
        .pkg-section-box {
            border: 1px solid #C9D8E6;
            border-radius: 10px;
            padding: 18px 22px;
            margin-bottom: 18px;
            background: #FFFFFF;
        }
        .pkg-section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
        }
        .pkg-section-title {
            margin: 0;
            font-family: 'Gentium Book Plus', Georgia, serif;
            font-size: 1.15rem;
            font-weight: 700;
            color: #173B61;
        }
        .pkg-grid-2 {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 18px 24px;
            align-items: start;
        }
        .pkg-duration-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }
        .pkg-status-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-top: 12px;
            padding: 8px 12px;
            border: 1px solid #DCE6F0;
            border-radius: 8px;
            background: #F8FAFC;
        }
        .pkg-status-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: #173B61;
        }
        .btn-status-toggle {
            border: 1px solid #C9D8E6;
            border-radius: 6px;
            padding: 5px 14px;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            background: #E2E8F0;
            color: #475569;
        }
        .btn-status-toggle.is-active {
            background: #173B61;
            border-color: #173B61;
            color: #FFFFFF;
        }
        .btn-status-toggle:disabled {
            cursor: default;
            opacity: 0.9;
        }
        .pkg-field {
            margin-bottom: 12px;
        }
        .pkg-field:last-child {
            margin-bottom: 0;
        }
        .pkg-field label {
            display: block;
            font-size: 0.78rem;
            font-weight: 600;
            color: #173B61;
            margin-bottom: 5px;
        }
        .pkg-field input,
        .pkg-field select,
        .pkg-field textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 9px 12px;
            border: 1px solid #C9D8E6;
            border-radius: 7px;
            font-family: 'Inter', sans-serif;
            font-size: 0.82rem;
            color: #334155;
            background: #FFFFFF;
        }
        .pkg-field select {
            cursor: pointer;
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%234A77A8' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            padding-right: 34px;
        }
        .pkg-field select:disabled {
            background-color: #F8FAFC;
            color: #475569;
            cursor: default;
            opacity: 1;
        }
        .pkg-field input::placeholder,
        .pkg-field textarea::placeholder,
        .cell-input::placeholder {
            color: #94A3B8;
        }
        .pkg-field input[readonly],
        .pkg-field textarea[readonly] {
            background: #F8FAFC;
            color: #475569;
            resize: none;
        }
        .pkg-field textarea:not([readonly]) {
            min-height: 112px;
            resize: vertical;
        }
        .pkg-field input[type="number"]::-webkit-outer-spin-button,
        .pkg-field input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        .pkg-field input[type="number"] {
            -moz-appearance: textfield;
        }
        .pkg-preview-box {
            border: 1px solid #C9D8E6;
            border-radius: 8px;
            height: 256px;
            overflow: hidden;
            background: #FFFFFF;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .pkg-preview-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .pkg-preview-box img.is-placeholder-logo {
            width: 55%;
            height: auto;
            max-height: 60%;
            object-fit: contain;
        }
        .pkg-img-btn-wrap {
            display: flex;
            justify-content: center;
        }
        .btn-change-img {
            margin-top: 12px;
            min-width: 150px;
            background: #FCE39A;
            border: 1px solid #F3D172;
            color: #173B61;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 8px 18px;
            border-radius: 6px;
            cursor: pointer;
        }
        .btn-add-row {
            background: #FCE39A;
            border: 1px solid #F3D172;
            color: #173B61;
            font-size: 0.78rem;
            font-weight: 700;
            padding: 4px 10px;
            border-radius: 6px;
            cursor: pointer;
            line-height: 1.2;
        }
        .btn-del-row {
            background: transparent;
            border: none;
            color: #B45309;
            font-size: 0.95rem;
            cursor: pointer;
            padding: 2px 6px;
            border-radius: 4px;
        }
        .btn-del-row:hover {
            background: #FEF3C7;
        }
        .avail-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.82rem;
            border: 1px solid #DCE6F0;
            border-radius: 8px;
            overflow: hidden;
        }
        .avail-table th {
            background: #EBF2F7;
            color: #1E4E79;
            text-align: left;
            padding: 10px 14px;
            font-weight: 700;
        }
        .avail-table td {
            padding: 8px 12px;
            border-bottom: 1px solid #EDF2F7;
            color: #334155;
            background: #FFFFFF;
        }
        .avail-table tr:last-child td {
            border-bottom: none;
        }
        .cell-input {
            width: 100%;
            box-sizing: border-box;
            padding: 6px 8px;
            border: 1px solid #C9D8E6;
            border-radius: 6px;
            font-family: 'Inter', sans-serif;
            font-size: 0.82rem;
            color: #334155;
            background: #FFFFFF;
        }
        .cell-input[readonly] {
            border-color: transparent;
            background: transparent;
            padding-left: 0;
        }
        .itin-card {
            border: 1px solid #DCE6F0;
            border-radius: 8px;
            padding: 16px;
            margin-bottom: 14px;
            background: #FAFCFE;
        }
        .itin-card:last-child {
            margin-bottom: 0;
        }
        .itin-card-top {
            display: flex;
            justify-content: flex-end;
            margin-bottom: 6px;
            min-height: 20px;
        }
        .itin-grid {
            display: grid;
            grid-template-columns: 1.25fr 1fr;
            gap: 16px 20px;
            align-items: start;
        }
        .itin-preview-box {
            border: 1px solid #C9D8E6;
            border-radius: 8px;
            height: 170px;
            overflow: hidden;
            background: #EBF2F7;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .itin-preview-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .pkg-footer-bar {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 18px;
        }
        .pkg-footer-bar:empty {
            display: none;
            margin-top: 0;
        }
        .btn-pkg-primary {
            background: #FCE39A;
            border: 1px solid #F3D172;
            color: #173B61;
            font-size: 0.84rem;
            font-weight: 600;
            padding: 9px 22px;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-pkg-secondary {
            background: #FFFFFF;
            border: 1px solid #C9D8E6;
            color: #173B61;
            font-size: 0.84rem;
            font-weight: 600;
            padding: 9px 20px;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
        }
        .hidden-file-input {
            display: none;
        }
        @media (max-width: 760px) {
            .pkg-detail-card {
                padding: 20px 16px;
            }
            .pkg-grid-2,
            .pkg-duration-grid,
            .itin-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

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

    <main class="pkg-view-canvas">
        <div class="pkg-detail-card">
            <div class="pkg-detail-header">
                <h1 class="pkg-detail-title" id="pkgHeading">Package Details</h1>
                <div class="pkg-header-actions">
                    <button type="button" class="btn-pin-header" id="pkgPinBtn" onclick="toggleDraftPin()" style="display:none;">Pin</button>
                    <a href="package-management.php" class="pkg-close-btn" aria-label="Back to Manage Packages">&times;</a>
                </div>
            </div>

            <input type="file" id="pkgImageFile" class="hidden-file-input" accept="image/png,image/jpeg,image/webp">

            <section class="pkg-section-box">
                <!-- Full-width Package Name* matching layout -->
                <div class="pkg-field">
                    <label for="pkgName">Package Name*</label>
                    <input type="text" id="pkgName">
                </div>

                <div class="pkg-grid-2">
                    <div>
                        <div class="pkg-field">
                            <label for="pkgNation">Nation *</label>
                            <select id="pkgNation">
                                <option value="">Nation</option>
                                <option value="Mondstadt">Mondstadt</option>
                                <option value="Liyue">Liyue</option>
                                <option value="Inazuma">Inazuma</option>
                                <option value="Sumeru">Sumeru</option>
                                <option value="Fontaine">Fontaine</option>
                                <option value="Natlan">Natlan</option>
                                <option value="Snezhnaya">Snezhnaya</option>
                            </select>
                        </div>
                        <div class="pkg-field">
                            <label for="pkgDesc">Description*</label>
                            <textarea id="pkgDesc"></textarea>
                        </div>
                        <div class="pkg-field">
                            <label for="pkgPrice">Price*</label>
                            <input type="text" id="pkgPrice">
                        </div>
                        <div class="pkg-duration-grid">
                            <div class="pkg-field">
                                <label for="pkgDays">Number of Days*</label>
                                <input type="number" id="pkgDays" min="1" placeholder="Days">
                            </div>
                            <div class="pkg-field">
                                <label for="pkgNights">Number of Nights*</label>
                                <input type="number" id="pkgNights" min="0" placeholder="Nights">
                            </div>
                        </div>
                        <div class="pkg-status-row">
                            <span class="pkg-status-label">Package Status</span>
                            <button type="button" class="btn-status-toggle" id="pkgStatusBtn" onclick="toggleDraftActive()">Active</button>
                        </div>
                    </div>

                    <div>
                        <div class="pkg-field">
                            <label>Package Display Image*</label>
                            <div class="pkg-preview-box">
                                <img id="pkgPreviewImg" src="../assets/images/travel-logo-blue.png" alt="Package Display Preview" onerror="this.onerror=null;this.src='../assets/images/travel-logo-blue.png';this.classList.add('is-placeholder-logo');">
                            </div>
                            <div class="pkg-img-btn-wrap" id="pkgImageActionWrap"></div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="pkg-section-box">
                <div class="pkg-section-header">
                    <h2 class="pkg-section-title">Booking Availability</h2>
                    <div id="availHeaderAction"></div>
                </div>
                <table class="avail-table">
                    <thead>
                        <tr>
                            <th>Package Travel Date</th>
                            <th>Slots</th>
                            <th>Remaining Slots</th>
                            <th id="availActionTh" style="width:44px;"></th>
                        </tr>
                    </thead>
                    <tbody id="availBody"></tbody>
                </table>
            </section>

            <section class="pkg-section-box">
                <div class="pkg-section-header">
                    <h2 class="pkg-section-title">Itineraries</h2>
                    <div id="itinHeaderAction"></div>
                </div>
                <div id="itinerariesList"></div>
            </section>

            <section class="pkg-section-box">
                <div class="pkg-section-header">
                    <h2 class="pkg-section-title">Inclusions and Exclusions</h2>
                </div>
                <div class="pkg-grid-2">
                    <table class="avail-table">
                        <thead>
                            <tr>
                                <th>Inclusions</th>
                                <th id="incActionTh" style="width:52px;text-align:right;"></th>
                            </tr>
                        </thead>
                        <tbody id="inclusionsBody"></tbody>
                    </table>
                    <table class="avail-table">
                        <thead>
                            <tr>
                                <th>Exclusions</th>
                                <th id="excActionTh" style="width:52px;text-align:right;"></th>
                            </tr>
                        </thead>
                        <tbody id="exclusionsBody"></tbody>
                    </table>
                </div>
            </section>

            <section class="pkg-section-box">
                <div class="pkg-section-header">
                    <h2 class="pkg-section-title">Travel Guide</h2>
                </div>
                <div class="pkg-grid-2">
                    <div>
                        <div class="pkg-field">
                            <label for="pkgVibe">Vibe and Atmosphere*</label>
                            <textarea id="pkgVibe"></textarea>
                        </div>
                        <div class="pkg-field">
                            <label for="pkgWardrobe">Wardrobe and Essential Gear*</label>
                            <textarea id="pkgWardrobe"></textarea>
                        </div>
                    </div>
                    <div>
                        <table class="avail-table">
                            <thead>
                                <tr>
                                    <th>Bag Check List</th>
                                    <th id="chkActionTh" style="width:52px;text-align:right;"></th>
                                </tr>
                            </thead>
                            <tbody id="checklistBody"></tbody>
                        </table>
                    </div>
                </div>
            </section>

            <div class="pkg-footer-bar" id="pkgFooterBar"></div>
        </div>
    </main>

    <script>
    const packageId = <?= json_encode($package_id) ?>;
    const pageMode = <?= json_encode($mode) ?>;
    const isEditable = pageMode === 'edit' || pageMode === 'add';

    function forcePng(src) {
        const s = String(src || '').trim();
        if (!s) return '../assets/images/travel-logo-blue.png';
        if (s.startsWith('data:image/')) return s;
        return s.replace(/\.(jpe?g|webp)$/i, '.png');
    }

    function parseDurationParts(pkg) {
        let days = pkg?.days !== undefined && pkg?.days !== '' ? Number(pkg.days) : NaN;
        let nights = pkg?.nights !== undefined && pkg?.nights !== '' ? Number(pkg.nights) : NaN;

        const durStr = String(pkg?.duration || '');
        if (!Number.isFinite(days)) {
            const mDays = durStr.match(/(\d+)\s*Days?/i);
            if (mDays) days = Number(mDays[1]);
        }
        if (!Number.isFinite(nights)) {
            const mNights = durStr.match(/(\d+)\s*Nights?/i);
            if (mNights) nights = Number(mNights[1]);
        }

        return {
            days: Number.isFinite(days) ? days : '',
            nights: Number.isFinite(nights) ? nights : ''
        };
    }

    function toIsoDate(val) {
        const s = String(val || '').trim();
        if (!s) return '';
        if (/^\d{4}-\d{2}-\d{2}$/.test(s)) return s;
        const parsed = new Date(s);
        if (Number.isNaN(parsed.getTime())) return '';
        const y = parsed.getFullYear();
        const m = String(parsed.getMonth() + 1).padStart(2, '0');
        const d = String(parsed.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function formatDisplayDate(val) {
        const s = String(val || '').trim();
        if (!s) return '';
        if (/^\d{4}-\d{2}-\d{2}$/.test(s)) {
            const [y, m, d] = s.split('-').map(Number);
            const dt = new Date(y, m - 1, d);
            if (!Number.isNaN(dt.getTime())) {
                return dt.toLocaleDateString('en-US', { month: 'long', day: '2-digit', year: 'numeric' });
            }
        }
        return s;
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
            bagChecklist: ['Water bottle', 'Comfortable walking shoes', 'Light rain jacket', 'Camera']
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
            bagChecklist: ['Water bottle', 'Personal medications', 'Walking shoes', 'Windbreaker', 'Light layers']
        }
    ];

    function escapeHTML(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function scrubStaleCiderText(text) {
        return String(text ?? '').replace(/\bCider Lake\b/gi, 'Starfell Lake');
    }

    function hydratePackage(rawPkg) {
        const fallbackPkg = defaultPackages.find(d => Number(d.id) === Number(packageId)) || defaultPackages[0];
        const merged = {
            ...fallbackPkg,
            ...(rawPkg || {}),
            name: (rawPkg && rawPkg.name) ? rawPkg.name : fallbackPkg.name,
            nation: (rawPkg && rawPkg.nation !== undefined && String(rawPkg.nation).trim() !== '')
                ? rawPkg.nation
                : (fallbackPkg.nation || ''),
            isActive: rawPkg?.isActive !== undefined ? Boolean(rawPkg.isActive) : Boolean(fallbackPkg.isActive),
            isPinned: rawPkg?.isPinned !== undefined ? Boolean(rawPkg.isPinned) : Boolean(fallbackPkg.isPinned),
            wardrobe: scrubStaleCiderText((rawPkg && rawPkg.wardrobe) ? rawPkg.wardrobe : fallbackPkg.wardrobe),
            availability: (Array.isArray(rawPkg?.availability) && rawPkg.availability.length > 0)
                ? rawPkg.availability
                : fallbackPkg.availability,
            inclusions: (Array.isArray(rawPkg?.inclusions) && rawPkg.inclusions.length > 0)
                ? rawPkg.inclusions
                : fallbackPkg.inclusions,
            exclusions: (Array.isArray(rawPkg?.exclusions) && rawPkg.exclusions.length > 0)
                ? rawPkg.exclusions
                : fallbackPkg.exclusions,
            bagChecklist: (Array.isArray(rawPkg?.bagChecklist) && rawPkg.bagChecklist.length > 0)
                ? rawPkg.bagChecklist
                : fallbackPkg.bagChecklist
        };

        const key = String(merged.name || fallbackPkg.name || '').toLowerCase();
        const preset = ASSET_MAP[key];
        const baseItineraries = Array.isArray(rawPkg?.itineraries) ? [...rawPkg.itineraries] : [...fallbackPkg.itineraries];

        while (baseItineraries.length < 3) {
            const fill = fallbackPkg.itineraries[baseItineraries.length] || fallbackPkg.itineraries[0];
            baseItineraries.push({ ...fill });
        }

        const itineraries = baseItineraries.slice(0, 3).map((item, idx) => {
            const fb = fallbackPkg.itineraries[idx] || fallbackPkg.itineraries[0];
            const isStaleCider = String(item?.name || '').trim().toLowerCase() === 'cider lake';
            const customImg = (item?.image && String(item.image).startsWith('data:image/')) ? item.image : null;
            return {
                ...fb,
                ...item,
                name: isStaleCider ? fb.name : (item?.name || fb.name),
                description: isStaleCider ? fb.description : scrubStaleCiderText(item?.description || fb.description),
                image: customImg || (preset ? preset.itineraries[idx] : forcePng(item?.image || fb.image))
            };
        });

        const customPkgImg = (rawPkg?.image && String(rawPkg.image).startsWith('data:image/')) ? rawPkg.image : null;
        const parts = parseDurationParts(merged);
        return {
            ...merged,
            days: parts.days,
            nights: parts.nights,
            duration: merged.duration || (parts.days !== '' ? `${parts.days} Days / ${parts.nights || 0} Nights` : ''),
            image: customPkgImg || (preset ? preset.package : forcePng(merged.image)),
            itineraries
        };
    }

    let draftPkg = null;
    let activeItinUploadIdx = null;
    const fileInput = document.getElementById('pkgImageFile');

    function loadInitialPackage() {
        if (pageMode === 'add') {
            return {
                id: Date.now(),
                name: '',
                nation: '',
                description: '',
                image: '../assets/images/travel-logo-blue.png',
                price: '',
                days: '',
                nights: '',
                duration: '',
                isActive: true,
                isPinned: false,
                availability: [{ travelDate: '', slots: '', remainingSlots: '' }],
                itineraries: [{ name: '', description: '', image: '../assets/images/travel-logo-blue.png' }],
                inclusions: [''],
                exclusions: [''],
                vibe: '',
                wardrobe: '',
                bagChecklist: ['']
            };
        }

        let saved = [];
        try {
            const parsed = JSON.parse(localStorage.getItem('managedPackages'));
            if (Array.isArray(parsed)) saved = parsed;
        } catch (err) {}

        const found = saved.find(p => Number(p.id) === Number(packageId));
        return hydratePackage(found);
    }

    function updatePinButtonUI() {
        const pinBtn = document.getElementById('pkgPinBtn');
        if (!pinBtn) return;
        if (pageMode !== 'edit') {
            pinBtn.style.display = 'none';
            return;
        }
        const pinned = Boolean(draftPkg?.isPinned);
        pinBtn.style.display = '';
        pinBtn.textContent = pinned ? 'Pinned' : 'Pin';
        pinBtn.classList.toggle('is-pinned', pinned);
    }

    function toggleDraftPin() {
        if (!draftPkg || pageMode !== 'edit') return;
        draftPkg.isPinned = !Boolean(draftPkg.isPinned);
        updatePinButtonUI();

        const saved = readSavedPackages();
        const idx = saved.findIndex(p => Number(p.id) === Number(packageId));
        if (idx >= 0) {
            saved[idx] = { ...saved[idx], isPinned: draftPkg.isPinned };
            localStorage.setItem('managedPackages', JSON.stringify(saved));
        }
    }

    function updateStatusButtonUI() {
        const statusBtn = document.getElementById('pkgStatusBtn');
        if (!statusBtn) return;
        const active = draftPkg?.isActive !== undefined ? Boolean(draftPkg.isActive) : true;
        statusBtn.textContent = active ? 'Active' : 'Inactive';
        statusBtn.classList.toggle('is-active', active);
        statusBtn.disabled = !isEditable;
    }

    function toggleDraftActive() {
        if (!draftPkg || !isEditable) return;
        draftPkg.isActive = !Boolean(draftPkg.isActive);
        updateStatusButtonUI();
    }

    function syncFormToDraft() {
        if (!draftPkg) return;
        draftPkg.name = document.getElementById('pkgName').value;
        draftPkg.nation = document.getElementById('pkgNation').value;
        draftPkg.description = document.getElementById('pkgDesc').value;
        draftPkg.price = document.getElementById('pkgPrice').value;

        const daysVal = document.getElementById('pkgDays').value.trim();
        const nightsVal = document.getElementById('pkgNights').value.trim();
        draftPkg.days = daysVal === '' ? '' : Number(daysVal);
        draftPkg.nights = nightsVal === '' ? '' : Number(nightsVal);
        draftPkg.duration = (daysVal !== '' || nightsVal !== '')
            ? `${daysVal || 0} Days / ${nightsVal || 0} Nights`
            : '';

        draftPkg.vibe = document.getElementById('pkgVibe').value;
        draftPkg.wardrobe = document.getElementById('pkgWardrobe').value;

        draftPkg.availability = [...document.querySelectorAll('#availBody tr')].map(tr => ({
            travelDate: tr.querySelector('.avail-date')?.value ?? '',
            slots: tr.querySelector('.avail-slots')?.value ?? '',
            remainingSlots: tr.querySelector('.avail-rem')?.value ?? ''
        }));

        draftPkg.inclusions = [...document.querySelectorAll('#inclusionsBody .list-item-input')].map(el => el.value);
        draftPkg.exclusions = [...document.querySelectorAll('#exclusionsBody .list-item-input')].map(el => el.value);
        draftPkg.bagChecklist = [...document.querySelectorAll('#checklistBody .list-item-input')].map(el => el.value);

        const cards = [...document.querySelectorAll('#itinerariesList .itin-card')];
        draftPkg.itineraries = cards.map((card, i) => ({
            name: card.querySelector('.itin-name-input')?.value ?? '',
            description: card.querySelector('.itin-desc-input')?.value ?? '',
            image: draftPkg.itineraries[i]?.image || '../assets/images/travel-logo-blue.png'
        }));
    }

    function renderListRows(tbodyId, placeholderText, items) {
        const tbody = document.getElementById(tbodyId);
        const list = Array.isArray(items) ? items : [];
        if (!isEditable) {
            tbody.innerHTML = list.length
                ? list.map(item => `<tr><td colspan="2">${escapeHTML(item)}</td></tr>`).join('')
                : `<tr><td colspan="2">—</td></tr>`;
            return;
        }
        tbody.innerHTML = list.map((item, idx) => `
            <tr>
                <td><input type="text" class="cell-input list-item-input" value="${escapeHTML(item)}" placeholder="${escapeHTML(placeholderText)}"></td>
                <td style="text-align:right;">
                    <button type="button" class="btn-del-row" title="Remove" onclick="removeListRow('${tbodyId}', ${idx})">&#128465;</button>
                </td>
            </tr>
        `).join('');
    }

    function addListRow(target) {
        syncFormToDraft();
        draftPkg[target].push('');
        renderPackageView();
    }

    function removeListRow(tbodyId, idx) {
        syncFormToDraft();
        const map = {
            inclusionsBody: 'inclusions',
            exclusionsBody: 'exclusions',
            checklistBody: 'bagChecklist'
        };
        const key = map[tbodyId];
        if (!key) return;
        draftPkg[key].splice(idx, 1);
        renderPackageView();
    }

    function addAvailabilityRow() {
        syncFormToDraft();
        draftPkg.availability.push({ travelDate: '', slots: '', remainingSlots: '' });
        renderPackageView();
    }

    function removeAvailabilityRow(idx) {
        syncFormToDraft();
        draftPkg.availability.splice(idx, 1);
        renderPackageView();
    }

    function addItineraryCard() {
        syncFormToDraft();
        draftPkg.itineraries.push({ name: '', description: '', image: '../assets/images/travel-logo-blue.png' });
        renderPackageView();
    }

    function removeItineraryCard(idx) {
        syncFormToDraft();
        draftPkg.itineraries.splice(idx, 1);
        renderPackageView();
    }

    function triggerImagePicker(itinIndex) {
        if (!isEditable) return;
        syncFormToDraft();
        activeItinUploadIdx = (typeof itinIndex === 'number') ? itinIndex : null;
        fileInput.value = '';
        fileInput.click();
    }

    fileInput.addEventListener('change', () => {
        const file = fileInput.files && fileInput.files[0];
        if (!file || !draftPkg) return;
        const reader = new FileReader();
        reader.onload = () => {
            const dataUrl = String(reader.result || '');
            if (activeItinUploadIdx === null) {
                draftPkg.image = dataUrl;
            } else if (draftPkg.itineraries[activeItinUploadIdx]) {
                draftPkg.itineraries[activeItinUploadIdx].image = dataUrl;
            }
            activeItinUploadIdx = null;
            renderPackageView();
        };
        reader.readAsDataURL(file);
    });

    function renderPackageView() {
        const pkg = draftPkg;
        const parts = parseDurationParts(pkg);

        document.getElementById('pkgHeading').textContent =
            pageMode === 'add' ? 'Add Package' : 'Package Details';

        updatePinButtonUI();
        updateStatusButtonUI();

        const nameEl = document.getElementById('pkgName');
        const nationEl = document.getElementById('pkgNation');
        const descEl = document.getElementById('pkgDesc');
        const priceEl = document.getElementById('pkgPrice');
        const daysEl = document.getElementById('pkgDays');
        const nightsEl = document.getElementById('pkgNights');
        const vibeEl = document.getElementById('pkgVibe');
        const wardEl = document.getElementById('pkgWardrobe');

        nameEl.value = pkg.name || '';
        nationEl.value = pkg.nation || '';
        descEl.value = pkg.description || '';
        priceEl.value = pkg.price || '';
        daysEl.value = parts.days;
        nightsEl.value = parts.nights;
        vibeEl.value = pkg.vibe || '';
        wardEl.value = pkg.wardrobe || '';

        nameEl.placeholder = 'Name package';
        descEl.placeholder = 'Describe package';
        priceEl.placeholder = 'Price';
        daysEl.placeholder = 'Days';
        nightsEl.placeholder = 'Nights';
        vibeEl.placeholder = 'Describe the vibe and atmosphere of the package destination';
        wardEl.placeholder = 'Include recommended wardrobe and essential gear for travelers';

        [nameEl, descEl, priceEl, daysEl, nightsEl, vibeEl, wardEl].forEach(el => {
            el.readOnly = !isEditable;
        });
        nationEl.disabled = !isEditable;

        const imgSrc = forcePng(pkg.image || '../assets/images/travel-logo-blue.png');
        const previewImg = document.getElementById('pkgPreviewImg');
        previewImg.src = imgSrc;
        previewImg.alt = `${pkg.name || 'Package'} Display Preview`;
        previewImg.classList.toggle('is-placeholder-logo', imgSrc.includes('travel-logo-blue.png'));

        document.getElementById('pkgImageActionWrap').innerHTML = isEditable
            ? `<button type="button" class="btn-change-img" onclick="triggerImagePicker(null)">Change Image</button>`
            : '';

        document.getElementById('availHeaderAction').innerHTML = isEditable
            ? `<button type="button" class="btn-add-row" onclick="addAvailabilityRow()">+</button>`
            : '';
        document.getElementById('availActionTh').style.display = isEditable ? '' : 'none';

        const availBody = document.getElementById('availBody');
        const avail = Array.isArray(pkg.availability) ? pkg.availability : [];
        if (!isEditable) {
            availBody.innerHTML = avail.length
                ? avail.map(a => `
                    <tr>
                        <td>${escapeHTML(formatDisplayDate(a.travelDate || ''))}</td>
                        <td>${escapeHTML(a.slots ?? '')}</td>
                        <td>${escapeHTML(a.remainingSlots ?? '')}</td>
                    </tr>
                `).join('')
                : `<tr><td colspan="3">No availability records.</td></tr>`;
        } else {
            availBody.innerHTML = avail.map((a, idx) => {
                const isoDate = toIsoDate(a.travelDate || '');
                const dateInputHtml = isoDate || !a.travelDate
                    ? `<input type="date" class="cell-input avail-date" value="${escapeHTML(isoDate)}">`
                    : `<input type="text" class="cell-input avail-date" value="${escapeHTML(a.travelDate)}" placeholder="mm/dd/yyyy">`;
                return `
                    <tr>
                        <td>${dateInputHtml}</td>
                        <td><input type="number" class="cell-input avail-slots" value="${escapeHTML(a.slots ?? '')}" placeholder="Slots"></td>
                        <td><input type="number" class="cell-input avail-rem" value="${escapeHTML(a.remainingSlots ?? '')}" placeholder="Available Slots"></td>
                        <td style="text-align:right;"><button type="button" class="btn-del-row" title="Remove" onclick="removeAvailabilityRow(${idx})">&#128465;</button></td>
                    </tr>
                `;
            }).join('');
        }

        document.getElementById('itinHeaderAction').innerHTML = isEditable
            ? `<button type="button" class="btn-add-row" onclick="addItineraryCard()">+</button>`
            : '';

        const itinContainer = document.getElementById('itinerariesList');
        const itineraries = Array.isArray(pkg.itineraries) ? pkg.itineraries : [];
        itinContainer.innerHTML = itineraries.map((it, idx) => `
            <div class="itin-card">
                <div class="itin-card-top">
                    ${isEditable ? `<button type="button" class="btn-del-row" title="Remove itinerary" onclick="removeItineraryCard(${idx})">&#128465;</button>` : ''}
                </div>
                <div class="itin-grid">
                    <div>
                        <div class="pkg-field">
                            <label>Itinerary Name*</label>
                            <input type="text" class="itin-name-input" value="${escapeHTML(it.name || '')}" placeholder="Name itinerary" ${isEditable ? '' : 'readonly'}>
                        </div>
                        <div class="pkg-field">
                            <label>Description*</label>
                            <textarea class="itin-desc-input" placeholder="Describe itinerary" ${isEditable ? '' : 'readonly'}>${escapeHTML(it.description || '')}</textarea>
                        </div>
                    </div>
                    <div>
                        <div class="pkg-field">
                            <label>Itinerary Preview</label>
                            <div class="itin-preview-box">
                                <img
                                    src="${escapeHTML(forcePng(it.image || pkg.image))}"
                                    alt="${escapeHTML(it.name || `Itinerary ${idx + 1}`)}"
                                    onerror="this.onerror=null;this.src='../assets/images/travel-logo-blue.png';"
                                >
                            </div>
                            ${isEditable ? `<button type="button" class="btn-change-img" onclick="triggerImagePicker(${idx})">Change Image</button>` : ''}
                        </div>
                    </div>
                </div>
            </div>
        `).join('');

        document.getElementById('incActionTh').innerHTML = isEditable
            ? `<button type="button" class="btn-add-row" onclick="addListRow('inclusions')">+</button>`
            : '';
        document.getElementById('excActionTh').innerHTML = isEditable
            ? `<button type="button" class="btn-add-row" onclick="addListRow('exclusions')">+</button>`
            : '';
        document.getElementById('chkActionTh').innerHTML = isEditable
            ? `<button type="button" class="btn-add-row" onclick="addListRow('bagChecklist')">+</button>`
            : '';

        renderListRows('inclusionsBody', 'Add inclusion', pkg.inclusions);
        renderListRows('exclusionsBody', 'Add Exclusion', pkg.exclusions);
        renderListRows('checklistBody', 'Add item', pkg.bagChecklist);

        const footerBar = document.getElementById('pkgFooterBar');
        footerBar.style.justifyContent = pageMode === 'edit' ? 'space-between' : 'flex-end';

        if (pageMode === 'add') {
            footerBar.innerHTML = `
                <a href="package-management.php" class="btn-pkg-secondary">Cancel</a>
                <button type="button" class="btn-pkg-primary" onclick="saveNewPackage()">Add Package</button>
            `;
        } else if (pageMode === 'edit') {
            footerBar.innerHTML = `
                <button type="button" class="btn-pkg-primary" onclick="deletePackage()">Delete Package</button>
                <button type="button" class="btn-pkg-primary" onclick="savePackageChanges()">Save Changes</button>
            `;
        } else {
            footerBar.innerHTML = '';
        }
    }

    function readSavedPackages() {
        try {
            const parsed = JSON.parse(localStorage.getItem('managedPackages'));
            if (Array.isArray(parsed) && parsed.length > 0) return parsed;
        } catch (err) {}
        return [...defaultPackages];
    }

    function deletePackage() {
        if (!confirm('Delete this package?')) return;
        const saved = readSavedPackages().filter(p => Number(p.id) !== Number(packageId));
        localStorage.setItem('managedPackages', JSON.stringify(saved));
        window.location.href = 'package-management.php';
    }

    function savePackageChanges() {
        syncFormToDraft();
        const saved = readSavedPackages();
        const idx = saved.findIndex(p => Number(p.id) === Number(packageId));
        if (idx >= 0) saved[idx] = { ...saved[idx], ...draftPkg, id: packageId };
        else saved.push({ ...draftPkg, id: packageId });

        localStorage.setItem('managedPackages', JSON.stringify(saved));
        window.location.href = `package-management-view.php?id=${encodeURIComponent(packageId)}&mode=view`;
    }

    function saveNewPackage() {
        syncFormToDraft();
        const saved = readSavedPackages();
        const maxId = saved.reduce((m, p) => Math.max(m, Number(p.id) || 0), 0);
        const newId = maxId + 1;
        const created = {
            ...draftPkg,
            id: newId,
            name: (draftPkg.name || '').trim() || 'Untitled Package',
            inclusions: draftPkg.inclusions.map(s => s.trim()).filter(Boolean),
            exclusions: draftPkg.exclusions.map(s => s.trim()).filter(Boolean),
            bagChecklist: draftPkg.bagChecklist.map(s => s.trim()).filter(Boolean)
        };
        saved.push(created);
        localStorage.setItem('managedPackages', JSON.stringify(saved));
        window.location.href = `package-management-view.php?id=${encodeURIComponent(newId)}&mode=view`;
    }

    document.addEventListener('DOMContentLoaded', () => {
        draftPkg = loadInitialPackage();
        renderPackageView();
    });
    </script>
</body>
</html>