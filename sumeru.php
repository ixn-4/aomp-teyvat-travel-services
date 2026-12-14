<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - Sumeru</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Gentium+Book+Basic:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/homestyle.css?v=5" />
    <link rel="stylesheet" href="css/nation.css?v=5" />
</head>
<body data-nation="sumeru">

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

    <header class="hero-container hero-sumeru">
        <div class="hero-content">
            <span class="hero-tagline">THE CITY OF WISDOM &amp; RAINFOREST RETREAT</span>
            <h1 class="hero-title">SUMERU</h1>
            <p class="hero-description">Where knowledge blooms and the rainforest whispers ancient secrets.</p>
            <a href="client/inquire.php" class="btn-gold">INQUIRE NOW</a>
        </div>
    </header>

    <!-- 1. PACKAGE SELECTION -->
    <section id="package-selection" class="nation-section section-bg-sumeru-overview">
        <div class="section-header-strip">
            <h2 class="section-title">PACKAGE SELECTION</h2>
        </div>

        <div class="section-container">
            <div class="package-selection-grid">

                <article class="selection-card active" data-package="PKG-SUME-01">
                    <div class="selection-card-img">
                        <img src="assets/images/sumeru-city-academy-card.png" alt="Canopy City to Border Outpost">
                    </div>
                    <div class="selection-card-body">
                        <span class="selection-duration">3 Days / 2 Nights</span>
                        <h3 class="selection-title">Sumeru</h3>
                        <p class="selection-pkg-name">Canopy City to Border Outpost</p>
                        <ul class="selection-stops">
                            <li>Sumeru City</li>
                            <li>Gandharva Ville</li>
                            <li>Caravan Ribat</li>
                        </ul>
                        <div class="selection-footer">
                            <span class="selection-price">Php 11,800</span>
                            <a href="?package=PKG-SUME-01" class="btn-gold selection-btn" data-package="PKG-SUME-01">VIEW PACKAGE</a>
                        </div>
                    </div>
                </article>

                <article class="selection-card" data-package="PKG-SUME-02">
                    <div class="selection-card-img">
                        <img src="assets/images/sumeru-city-academy-card.png" alt="Scholarly Heights and Varuna's Downpour">
                    </div>
                    <div class="selection-card-body">
                        <span class="selection-duration">5 Days / 4 Nights</span>
                        <h3 class="selection-title">Sumeru</h3>
                        <p class="selection-pkg-name">Scholarly Heights and Varuna's Downpour</p>
                        <ul class="selection-stops">
                            <li>Sumeru City</li>
                            <li>Sanctuary of Surasthana</li>
                            <li>Apam Woods</li>
                        </ul>
                        <div class="selection-footer">
                            <span class="selection-price">Php 26,000</span>
                            <a href="?package=PKG-SUME-02" class="btn-gold selection-btn" data-package="PKG-SUME-02">VIEW PACKAGE</a>
                        </div>
                    </div>
                </article>

                <article class="selection-card" data-package="PKG-SUME-03">
                    <div class="selection-card-img">
                        <img src="assets/images/sumeru-city-academy-card.png" alt="Sacred Gardens to the Timeless Sands">
                    </div>
                    <div class="selection-card-body">
                        <span class="selection-duration">7 Days / 6 Nights</span>
                        <h3 class="selection-title">Sumeru</h3>
                        <p class="selection-pkg-name">Sacred Gardens to the Timeless Sands</p>
                        <ul class="selection-stops">
                            <li>Sumeru City</li>
                            <li>Pardis Dhyai</li>
                            <li>Eternal Oasis</li>
                        </ul>
                        <div class="selection-footer">
                            <span class="selection-price">Php 39,500</span>
                            <a href="?package=PKG-SUME-03" class="btn-gold selection-btn" data-package="PKG-SUME-03">VIEW PACKAGE</a>
                        </div>
                    </div>
                </article>

            </div>
        </div>
    </section>

    <!-- 2. OVERVIEW -->
    <section id="overview" class="nation-section section-bg-sumeru-itinerary">
        <div class="section-header-strip">
            <h2 class="section-title">OVERVIEW</h2>
        </div>

        <div class="section-container">
            <div class="overview-card">
                <div class="overview-left">
                    <img id="overviewImage" src="assets/images/sumeru-city-academy-card.png" alt="Sumeru Overview" class="overview-photo">
                    <h3 class="overview-caption-title">SUMERU</h3>
                </div>

                <div class="overview-right">
                    <p id="overviewDesc" class="overview-desc">
                        Navigate the sweeping botanical terraces, lively bazaars, and intellectual halls of Sumeru City. Wander beneath the colossal leaves and tranquil treehouses of Gandharva Ville before arriving at the sturdy desert gateway of Caravan Ribat.
                    </p>

                    <div class="overview-pricing">
                        <span id="overviewDuration" class="duration-label">3 DAYS / 2 NIGHTS</span>
                        <div id="overviewPrice" class="price-amount">Php 11,800</div>
                        <span class="price-subtext">Base price per person</span>
                        <a id="overviewInquireBtn" href="client/package-inquiry.php?package=PKG-SUME-01" class="btn-gold overview-inquire-btn">INQUIRE NOW</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. FEATURED ITINERARIES -->
    <section id="itinerary" class="nation-section section-bg-sumeru-itinerary">
        <div class="section-header-strip">
            <h2 class="section-title">FEATURED ITINERARIES</h2>
        </div>

        <div class="section-container">
            <div class="carousel-wrapper" id="itineraryCarousel">
                <div class="carousel-track" id="carouselTrack">

                    <div class="itinerary-slide" data-slide="0">
                        <div class="itinerary-text">
                            <span class="itinerary-eyebrow">01 | YOUR SUMERU JOURNEY</span>
                            <h3 class="itinerary-heading">Sumeru City</h3>
                            <p class="itinerary-desc">
                                Navigate the sweeping botanical terraces, lively bazaars, and intellectual halls of Sumeru City, where knowledge and greenery grow together.
                            </p>
                        </div>
                        <div class="itinerary-image">
                            <img src="assets/images/sumeru-city-academy-card.png" alt="Sumeru City">
                        </div>
                    </div>

                    <div class="itinerary-slide" data-slide="1">
                        <div class="itinerary-text">
                            <span class="itinerary-eyebrow">02 | YOUR SUMERU JOURNEY</span>
                            <h3 class="itinerary-heading">Gandharva Ville</h3>
                            <p class="itinerary-desc">
                                Wander beneath the colossal leaves and tranquil treehouses of Gandharva Ville, a quieter forest settlement on the edge of the city.
                            </p>
                        </div>
                        <div class="itinerary-image">
                            <img src="assets/images/gandharva-ville-card.png" alt="Gandharva Ville">
                        </div>
                    </div>

                    <div class="itinerary-slide" data-slide="2">
                        <div class="itinerary-text">
                            <span class="itinerary-eyebrow">03 | YOUR SUMERU JOURNEY</span>
                            <h3 class="itinerary-heading">Caravan Ribat</h3>
                            <p class="itinerary-desc">
                                Arrive at the sturdy desert gateway of Caravan Ribat, where forest roads meet the edge of the desert.
                            </p>
                        </div>
                        <div class="itinerary-image">
                            <img src="assets/images/caravan-ribat-card.png" alt="Caravan Ribat">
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
    <section id="packages" class="nation-section section-bg-sumeru-packages">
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
                        <li>3 Days and 2 Nights Hotel Accommodation at Shapur Hotel</li>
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
    <section id="guide" class="nation-section section-bg-sumeru-guide">
        <div class="section-header-strip">
            <h2 class="section-title">TRAVEL GUIDE</h2>
        </div>

        <div class="section-container">
            <div class="travel-guide-grid">
                <div class="guide-card">
                    <h3 class="guide-card-heading">01 - Vibe &amp; Atmosphere</h3>
                    <p id="guideVibe">
                        Sumeru City and Gandharva Ville are lush and lively, while Caravan Ribat marks the transition into drier border country. Expect green terraces, forest paths, and a gateway atmosphere.
                    </p>
                </div>

                <div class="guide-card">
                    <h3 class="guide-card-heading">02 - Wardrobe &amp; Essential Gear</h3>
                    <p id="guideWardrobe">
                        Pack light layers, comfortable walking shoes, sun protection for the border, and a light rain jacket for forest areas.
                    </p>
                </div>

                <div class="guide-card">
                    <h3 class="guide-card-heading">YOUR DAY-BAG CHECKLIST</h3>
                    <ul id="guideChecklist" class="checklist-columns">
                        <li>Water bottle</li>
                        <li>Walking shoes</li>
                        <li>Light layers</li>
                        <li>Sun protection</li>
                        <li>Camera</li>
                        <li>Personal medications</li>
                        <li>Rain jacket</li>
                        <li>Reusable bag</li>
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
                        <li><span class="navy-icon-circle"><img src="assets/images/email-icon.svg" alt="Email"></span><span>teyvat.travelservices@gmail.com</span></li>
                        <li><span class="navy-icon-circle"><img src="assets/images/phone-icon.svg" alt="Phone"></span><span>+63 9123456789</span></li>
                        <li><span class="navy-icon-circle"><img src="assets/images/location-icon.png" alt="Location"></span><span>Liyue, Teyvat Travel Services</span></li>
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
    <script src="js/nation.js?v=5" defer></script>
</body>
</html>