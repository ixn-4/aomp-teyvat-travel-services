<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - Mondstadt</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Gentium+Book+Basic:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/homestyle.css?v=5" />
    <link rel="stylesheet" href="css/nation.css?v=8" />
</head>
<body data-nation="mondstadt">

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

    <!-- HERO -->
    <header class="hero-container hero-mondstadt">
        <div class="hero-content">
            <span class="hero-tagline">THE CITY OF FREEDOM</span>
            <h1 class="hero-title">MONDSTADT</h1>
            <p class="hero-description">Where the winds tell stories and the skies are within reach.</p>
            <a href="client/inquire.php" class="btn-gold">INQUIRE NOW</a>
        </div>
    </header>

    <!-- 1. PACKAGE SELECTION -->
    <section id="package-selection" class="nation-section section-bg-overview">
        <div class="section-header-strip">
            <h2 class="section-title">PACKAGE SELECTION</h2>
        </div>

        <div class="section-container">
            <div class="package-selection-grid">

                <!-- PKG-MOND-01 -->
                <article class="selection-card" data-package="PKG-MOND-01">
                    <div class="selection-card-img">
                        <img src="assets/images/Cider_Lake.png" alt="Breezes of Faith and Freedom - Cider Lake">
                    </div>
                    <div class="selection-card-body">
                        <span class="selection-duration">3 Days / 2 Nights</span>
                        <h3 class="selection-title">Mondstadt</h3>
                        <p class="selection-pkg-name">Breezes of Faith and Freedom</p>
                        <ul class="selection-stops">
                            <li>Cider Lake</li>
                            <li>Windrise</li>
                            <li>Cathedral of Mondstadt</li>
                        </ul>
                        <div class="selection-footer">
                            <span class="selection-price">Php 11,500</span>
                            <a href="?package=PKG-MOND-01" class="btn-gold selection-btn" data-package="PKG-MOND-01">VIEW PACKAGE</a>
                        </div>
                    </div>
                </article>

                <!-- PKG-MOND-01 -->
                <article class="selection-card" data-package="PKG-MOND-01">
                    <div class="selection-card-img">
                        <img src="assets/images/Cider_Lake.png" alt="Breezes of Faith and Freedom - Cider Lake">
                    </div>
                    <div class="selection-card-body">
                        <span class="selection-duration">3 Days / 2 Nights</span>
                        <h3 class="selection-title">Mondstadt</h3>
                        <p class="selection-pkg-name">Breezes of Faith and Freedom</p>
                        <ul class="selection-stops">
                            <li>Cider Lake</li>
                            <li>Windrise</li>
                            <li>Cathedral of Mondstadt</li>
                        </ul>
                        <div class="selection-footer">
                            <span class="selection-price">Php 11,500</span>
                            <a href="?package=PKG-MOND-01" class="btn-gold selection-btn" data-package="PKG-MOND-01">VIEW PACKAGE</a>
                        </div>
                    </div>
                </article>

                <!-- PKG-MOND-02 -->
                <article class="selection-card" data-package="PKG-MOND-02">
                    <div class="selection-card-img">
                        <img src="assets/images/Starfell_Lake.png" alt="Windswept Lakeshore to Harbor Gateway - Starfell Lake">
                    </div>
                    <div class="selection-card-body">
                        <span class="selection-duration">5 Days / 4 Nights</span>
                        <h3 class="selection-title">Mondstadt</h3>
                        <p class="selection-pkg-name">Windswept Lakeshore to Harbor Gateway</p>
                        <ul class="selection-stops">
                            <li>Starfell Lake</li>
                            <li>Windrise</li>
                            <li>Dornman Port</li>
                        </ul>
                        <div class="selection-footer">
                            <span class="selection-price">Php 19,500</span>
                            <a href="?package=PKG-MOND-02" class="btn-gold selection-btn" data-package="PKG-MOND-02">VIEW PACKAGE</a>
                        </div>
                    </div>
                </article>

                <!-- PKG-MOND-02 -->
                <article class="selection-card" data-package="PKG-MOND-02">
                    <div class="selection-card-img">
                        <img src="assets/images/Starfell_Lake.png" alt="Windswept Lakeshore to Harbor Gateway - Starfell Lake">
                    </div>
                    <div class="selection-card-body">
                        <span class="selection-duration">5 Days / 4 Nights</span>
                        <h3 class="selection-title">Mondstadt</h3>
                        <p class="selection-pkg-name">Windswept Lakeshore to Harbor Gateway</p>
                        <ul class="selection-stops">
                            <li>Starfell Lake</li>
                            <li>Windrise</li>
                            <li>Dornman Port</li>
                        </ul>
                        <div class="selection-footer">
                            <span class="selection-price">Php 19,500</span>
                            <a href="?package=PKG-MOND-02" class="btn-gold selection-btn" data-package="PKG-MOND-02">VIEW PACKAGE</a>
                        </div>
                    </div>
                </article>

                <!-- PKG-MOND-03 -->
                <article class="selection-card" data-package="PKG-MOND-03">
                    <div class="selection-card-img">
                        <img src="assets/images/Dragonspine.png" alt="Winds of the Past and Frost of the Summit - Dragonspine">
                    </div>
                    <div class="selection-card-body">
                        <span class="selection-duration">7 Days / 6 Nights</span>
                        <h3 class="selection-title">Mondstadt</h3>
                        <p class="selection-pkg-name">Winds of the Past and Frost of the Summit</p>
                        <ul class="selection-stops">
                            <li>Dragonspine</li>
                            <li>Decarabian Tower</li>
                            <li>Windrest Peak</li>
                        </ul>
                        <div class="selection-footer">
                            <span class="selection-price">Php 30,000</span>
                            <a href="?package=PKG-MOND-03" class="btn-gold selection-btn" data-package="PKG-MOND-03">VIEW PACKAGE</a>
                        </div>
                    </div>
                </article>

                <!-- PKG-MOND-03 -->
                <article class="selection-card" data-package="PKG-MOND-03">
                    <div class="selection-card-img">
                        <img src="assets/images/Dragonspine.png" alt="Winds of the Past and Frost of the Summit - Dragonspine">
                    </div>
                    <div class="selection-card-body">
                        <span class="selection-duration">7 Days / 6 Nights</span>
                        <h3 class="selection-title">Mondstadt</h3>
                        <p class="selection-pkg-name">Winds of the Past and Frost of the Summit</p>
                        <ul class="selection-stops">
                            <li>Dragonspine</li>
                            <li>Decarabian Tower</li>
                            <li>Windrest Peak</li>
                        </ul>
                        <div class="selection-footer">
                            <span class="selection-price">Php 30,000</span>
                            <a href="?package=PKG-MOND-03" class="btn-gold selection-btn" data-package="PKG-MOND-03">VIEW PACKAGE</a>
                        </div>
                    </div>
                </article>
                
            </div>
        </div>
    </section>

    <!-- 2. OVERVIEW -->
    <section id="overview" class="nation-section section-bg-itinerary">
        <div class="section-header-strip">
            <h2 class="section-title">OVERVIEW</h2>
        </div>

        <div class="section-container">
            <div class="overview-card">
                <div class="overview-left">
                    <img id="overviewImage" src="assets/images/Cider_Lake.png" alt="Mondstadt Overview" class="overview-photo">
                    <h3 class="overview-caption-title">MONDSTADT</h3>
                </div>

                <div class="overview-right">
                    <p id="overviewDesc" class="overview-desc">
                        Unwind by the gentle shores of Cider Lake before strolling beneath the ancient, rustling branches of Vennessa's tree at Windrise. Conclude your journey in the city center to marvel at the soaring arches and timeless hymns inside the grand Cathedral of Mondstadt.
                    </p>

                    <div class="overview-pricing">
                        <span id="overviewDuration" class="duration-label">3 DAYS / 2 NIGHTS</span>
                        <div id="overviewPrice" class="price-amount">Php 11,500</div>
                        <span class="price-subtext">Base price per person</span>
                        <a id="overviewInquireBtn" href="client/package-inquiry.php?package=PKG-MOND-01" class="btn-gold overview-inquire-btn">INQUIRE NOW</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. FEATURED ITINERARIES -->
    <section id="itinerary" class="nation-section section-bg-itinerary">
        <div class="section-header-strip">
            <h2 class="section-title">FEATURED ITINERARIES</h2>
        </div>

        <div class="section-container">
            <div class="carousel-wrapper" id="itineraryCarousel">
                <div class="carousel-track" id="carouselTrack">

                    <div class="itinerary-slide" data-slide="0">
                        <div class="itinerary-text">
                            <span class="itinerary-eyebrow">01 | YOUR MONDSTADT JOURNEY</span>
                            <h3 class="itinerary-heading">Cider Lake</h3>
                            <p class="itinerary-desc">
                                A pristine freshwater lake with a vast, crystal-clear surface that has remained unchanged for countless years. Its waters are so clear that the lakebed can be seen beneath the surface, while its cool and refreshing taste provides the perfect source for Mondstadt's renowned ciders and wines. Today, Cider Lake stands as one of the most recognizable symbols of Mondstadt.
                            </p>
                        </div>
                        <div class="itinerary-image">
                            <img src="assets/images/Cider_Lake.png" alt="Cider Lake">
                        </div>
                    </div>

                    <div class="itinerary-slide" data-slide="1">
                        <div class="itinerary-text">
                            <span class="itinerary-eyebrow">02 | YOUR MONDSTADT JOURNEY</span>
                            <h3 class="itinerary-heading">Windrise</h3>
                            <p class="itinerary-desc">
                                Windrise is a scenic destination in the Galesong Hill area of Mondstadt, known for its peaceful surroundings and magnificent oak tree. According to local legends, the site is closely associated with Vennessa, a celebrated figure in Mondstadt's history who is believed to have ascended to Celestia. Today, the towering oak tree and its surrounding landscape make Windrise a memorable destination, offering travelers a peaceful retreat surrounded by nature.
                            </p>
                        </div>
                        <div class="itinerary-image">
                            <img src="assets/images/Windrise.png" alt="Windrise">
                        </div>
                    </div>

                    <div class="itinerary-slide" data-slide="2">
                        <div class="itinerary-text">
                            <span class="itinerary-eyebrow">03 | YOUR MONDSTADT JOURNEY</span>
                            <h3 class="itinerary-heading">Cathedral of Mondstadt</h3>
                            <p class="itinerary-desc">
                                The Favonius Cathedral, also known as the Mondstadt Cathedral, is a prominent landmark located in the heart of Mondstadt City. It is maintained by the Church of Favonius and serves as a place of worship dedicated to Barbatos, the Anemo Archon and God of Freedom. With its grand architecture and peaceful surroundings, the cathedral is an important part of Mondstadt's cultural and spiritual heritage. Visitors can admire its impressive structure while experiencing a quieter side of the lively City of Freedom.
                            </p>
                        </div>
                        <div class="itinerary-image">
                            <img src="assets/images/Favonius_Cathedral_Exterior.png" alt="Cathedral of Mondstadt">
                        </div>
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

    <!-- 4. PACKAGE DETAILS -->
    <section id="packages" class="nation-section section-bg-packages">
        <div class="section-header-strip">
            <h2 class="section-title">PACKAGE DETAILS</h2>
        </div>

        <div class="section-container">
            <div class="package-details-grid">

                <div class="details-card">
                    <div class="details-card-header">
                        <h3 class="details-title">Included</h3>
                        <span id="includedCount" class="details-count">3 items</span>
                    </div>
                    <ul id="includedList" class="details-list included-list">
                        <li>3 Days and 2 Nights Hotel Accommodation</li>
                        <li>Daily Hotel Breakfasts</li>
                        <li>Round Trip Airport Transfer</li>
                    </ul>
                </div>

                <div class="details-card">
                    <div class="details-card-header">
                        <h3 class="details-title">Not included</h3>
                        <span id="notIncludedCount" class="details-count">5 items</span>
                    </div>
                    <ul id="notIncludedList" class="details-list not-included-list">
                        <li>Round Trip Airfare</li>
                        <li>Other meals and personal expenses</li>
                        <li>Hotel security deposits</li>
                        <li>Optional tours</li>
                        <li>Other expenses not listed in inclusions</li>
                    </ul>
                </div>

            </div>
        </div>
    </section>

    <!-- 5. TRAVEL GUIDE -->
    <section id="guide" class="nation-section section-bg-guide">
        <div class="section-header-strip">
            <h2 class="section-title">TRAVEL GUIDE</h2>
        </div>

        <div class="section-container">
            <div class="travel-guide-grid">

                <div class="guide-card">
                    <h3 class="guide-card-heading">01 - Vibe &amp; Atmosphere</h3>
                    <p id="guideVibe">
                        Welcome to Mondstadt, where you will experience breezy days, rolling hills, and a relaxing countryside atmosphere—perfect for leisurely walks and peaceful picnics. Take your time to unwind and admire your surroundings while remaining mindful of your safety. From the gentle breeze to the lush greenery, every little detail can leave a lasting memory and bring comfort and joy to your heart!
                    </p>
                </div>

                <div class="guide-card">
                    <h3 class="guide-card-heading">02 - Wardrobe &amp; Essential Gear</h3>
                    <p id="guideWardrobe">
                        When preparing your wardrobe, we highly recommend packing light layers and a trusty windbreaker to comfortably handle the constant Anemo breezes near Cider Lake and Windrise. You will also want to bring comfortable, flat walking shoes for climbing the endless flights of stairs leading up to the grand Cathedral, along with a picnic blanket, your Wind Glider license, and a reusable water bottle.
                    </p>
                </div>

                <div class="guide-card">
                    <h3 class="guide-card-heading">YOUR DAY-BAG CHECKLIST</h3>
                    <ul id="guideChecklist" class="checklist-columns">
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
                    <p id="guideReminder">
                        Our travel agency provides essential information on what to bring and what to expect throughout your journey. However, we also encourage travelers to prepare for unexpected situations by taking the necessary precautions and prioritizing their safety. At Teyvat Travel Services, your safety and well-being are just as important to us as they are to you!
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

    <script src="js/homescript.js?v=5" defer></script>
    <script src="js/nation.js?v=8" defer></script>
</body>
</html>