<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - Mondstadt</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Gentium+Book+Basic:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/homestyle.css?v=2" />
    <link rel="stylesheet" href="css/nation.css?v=2" />
</head>
<body>

        <!-- NAVIGATION BAR -->
    <nav class="navbar" id="navbar">
    <div class="nav-container">
        <a href="home.php" class="brand-logo" aria-label="Teyvat Travel Services Home">
        <img src="assets/images/travel-logo-blue.png" alt="Teyvat Travel Services" class="logo-image" />
        </a>

        <button class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Toggle Navigation" aria-expanded="false">
        <span></span>
        <span></span>
        <span></span>
        </button>

        <ul class="nav-menu" id="navMenu">
        <li><a href="home.php" class="nav-link">Home</a></li>

        <li class="nav-item-dropdown" id="destDropdown">
            <div class="nav-dropdown-control">
            <a href="home.php#destinations" class="nav-link active">Destinations</a>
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

        <li><a href="home.php#packages" class="nav-link">Packages</a></li>
        <li><a href="home.php#about" class="nav-link">About Us</a></li>
        <li><a href="home.php#faq" class="nav-link">FAQs</a></li>
        <li><a href="home.php#other-services" class="nav-link">Others</a></li>

        <li class="nav-auth-item">
            <a href="client/login.php" class="btn-nav-auth">
            <img src="assets/images/login.svg" alt="" class="nav-auth-icon" />
            <span>Log In/ Sign Up</span>
            </a>
        </li>
        </ul>
    </div>
    </nav>

    <header class="hero-container hero-mondstadt">
        <div class="hero-content">
            <span class="hero-tagline">THE CITY OF FREEDOM</span>
            <h1 class="hero-title">MONDSTADT</h1>
            <p class="hero-description">Where the winds tell stories and the skies are within reach.</p>
            <a href="client/inquire.php" class="btn-gold">INQUIRE NOW</a>
        </div>
    </header>

    <section id="overview" class="nation-section section-bg-overview">
        <div class="section-header-strip">
            <h2 class="section-title">OVERVIEW</h2>
        </div>

        <div class="section-container">
            <div class="overview-card-overlay-box">
                <img src="assets/images/mondstadt-overview-card.png" alt="Mondstadt Overview Card" class="overview-base-img">

                <div class="overview-right-content">
                    <p class="overview-desc">
                        Experience the romantic charm of windmills, rolling green hills, and historic stone architecture. Perfect for travelers looking for a relaxing nature getaway.
                    </p>

                    <div class="overview-pricing">
                        <span class="duration-label">STARTING FROM 3 DAYS / 2 NIGHTS</span>
                        <div class="price-amount">Php 11,500</div>
                        <span class="price-subtext">Base price per person</span>
                        <a href="client/package-inquiry.php?package=mondstadt" class="btn-gold overview-inquire-btn">INQUIRE NOW</a>
                    </div>
                </div>

                <div class="overview-bottom-caption">
                    <h3>MONDSTADT</h3>
                    <p>The City of Freedom, nestled in the northeastern lands of Teyvat.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="itinerary" class="nation-section section-bg-itinerary">
        <div class="section-header-strip">
            <h2 class="section-title">FEATURED ITINERARIES</h2>
        </div>

        <div class="section-container">
            <div class="carousel-wrapper" id="itineraryCarousel">
                <div class="carousel-track" id="carouselTrack">
                    <div class="itinerary-slide" data-slide="0">
                        <img src="assets/images/cider-lake-card-v2.png" alt="01 | Your Mondstadt Journey - Cider Lake">
                    </div>
                    <div class="itinerary-slide" data-slide="1">
                        <img src="assets/images/windrise-card-v2.png" alt="02 | Your Mondstadt Journey - Windrise">
                    </div>
                    <div class="itinerary-slide" data-slide="2">
                        <img src="assets/images/cathedral-card-v2.png" alt="03 | Your Mondstadt Journey - Cathedral of Mondstadt">
                    </div>
                </div>

                <div class="carousel-dots" id="carouselDots">
                    <button type="button" class="carousel-dot active" data-target="0" aria-label="Slide 1"></button>
                    <button type="button" class="carousel-dot" data-target="1" aria-label="Slide 2"></button>
                    <button type="button" class="carousel-dot" data-target="2" aria-label="Slide 3"></button>
                </div>
            </div>
        </div>
    </section>

    <section id="packages" class="nation-section section-bg-packages">
        <div class="section-header-strip">
            <h2 class="section-title">PACKAGE DETAILS</h2>
        </div>

        <div class="section-container">
            <div class="full-export-wrapper">
                <img src="assets/images/mondstadt-package-details.png" alt="Package Inclusions and Exclusions" class="full-export-img">
            </div>
        </div>
    </section>

    <section id="guide" class="nation-section section-bg-guide">
        <div class="section-header-strip">
            <h2 class="section-title">TRAVEL GUIDE</h2>
        </div>

        <div class="section-container">
            <div class="travel-guide-grid">
                <div class="guide-card">
                    <h3 class="guide-card-heading">01 - Vibe &amp; Atmosphere</h3>
                    <p>
                        Welcome to Mondstadt, where you will experience breezy days, rolling hills, and a relaxing countryside atmosphere—perfect for leisurely walks and peaceful picnics. Take your time to unwind and admire your surroundings while remaining mindful of your safety. From the gentle breeze to the lush greenery, every little detail can leave a lasting memory and bring comfort and joy to your heart!
                    </p>
                </div>

                <div class="guide-card">
                    <h3 class="guide-card-heading">02 - Wardrobe &amp; Essential Gear</h3>
                    <p>
                        When preparing your wardrobe, we highly recommend packing light layers and a trusty windbreaker to comfortably handle the constant Anemo breezes near Cider Lake and Windrise. You will also want to bring comfortable, flat walking shoes for climbing the endless flights of stairs leading up to the grand Cathedral, along with a picnic blanket, your Wind Glider license, and a reusable water bottle.
                    </p>
                </div>

                <div class="guide-card">
                    <h3 class="guide-card-heading">YOUR DAY-BAG CHECKLIST</h3>
                    <ul class="checklist-columns">
                        <li>Water bottle</li>
                        <li>Walking shoes</li>
                        <li>Personal medications</li>
                        <li>Picnic blanket</li>
                        <li>Light layers</li>
                        <li>Foods and Beverages</li>
                        <li>Windbreaker</li>
                        <li>Wind Glider license</li>
                    </ul>
                </div>

                <div class="guide-card">
                    <h3 class="guide-card-heading">REMINDER</h3>
                    <p>
                        Our travel agency provides essential information on what to bring and what to expect throughout your journey. However, we also encourage travelers to prepare for unexpected situations by taking the necessary precautions and prioritizing their safety. At Teyvat Travel Services, your safety and well-being are just as important to us as they are to you!
                    </p>
                </div>
            </div>
        </div>
    </section>

    <footer id="footer" class="footer-section">
        <div class="footer-img-wrapper">
            <img src="assets/images/site-footer-light.png" alt="Teyvat Travel Services Footer" class="footer-full-img">
        </div>
    </footer>

    <script src="js/homescript.js?v=2" defer></script>
    <script src="js/nation.js?v=2" defer></script>
</body>
</html>