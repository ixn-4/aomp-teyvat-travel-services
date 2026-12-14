<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - Liyue</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Gentium+Book+Basic:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/nation.css">
</head>
<body>

    <nav class="navbar">
        <a href="home.php" class="brand-logo">
            <img src="assets/images/travel-logo-blue.png" alt="Teyvat Travel Services" class="logo-image">
        </a>

        <ul class="nav-menu">
            <li><a href="home.php">Home</a></li>
            <li><a href="home.php#destinations" class="active">Destinations</a></li>
            <li><a href="home.php#packages">Packages</a></li>
            <li><a href="home.php#about">About Us</a></li>
            <li><a href="home.php#faq">FAQs</a></li>
            <li><a href="home.php#other-services">Others</a></li>
        </ul>
    </nav>

    <header class="hero-container hero-liyue">
        <div class="hero-content">
            <span class="hero-tagline">THE HARBOR OF STONE AND COMMERCE</span>
            <h1 class="hero-title">LIYUE</h1>
            <p class="hero-description">The bustling land of commerce, ancient folklore, and breathtaking mountains.</p>
            <a href="client/inquire.html" class="btn-gold">INQUIRE NOW</a>
        </div>
    </header>

    <section id="overview" class="nation-section section-bg-liyue-overview">
        <div class="section-header-strip">
            <h2 class="section-title">OVERVIEW</h2>
        </div>

        <div class="section-container">
            <div class="overview-card-overlay-box">
                <img src="assets/images/liyue-overview-card.png" alt="Liyue Overview Card" class="overview-base-img">

                <div class="overview-right-content">
                    <p class="overview-desc">
                        Experience the bustling port city tour blending breathtaking mountain ranges, ancient folklore, and world-class culinary adventures.
                    </p>

                    <div class="overview-pricing">
                        <span class="duration-label">4 DAYS / 3 NIGHTS</span>
                        <div class="price-amount">Php 15,000</div>
                        <span class="price-subtext">Base price per person</span>
                        <a href="client/package-inquiry.html?package=liyue" class="btn-gold overview-inquire-btn">INQUIRE NOW</a>
                    </div>
                </div>

                <div class="overview-bottom-caption">
                    <h3>LIYUE</h3>
                    <p>The harbor of stone and contracts, resting along eastern cliffs of Teyvat.</p>
                </div>
            </div>
        </div>
    </section>

    <section id="itinerary" class="nation-section section-bg-liyue-itinerary">
        <div class="section-header-strip">
            <h2 class="section-title">FEATURED ITINERARIES</h2>
        </div>

        <div class="section-container">
            <div class="carousel-wrapper" id="itineraryCarousel">
                <div class="carousel-track" id="carouselTrack">
                    <div class="itinerary-slide" data-slide="0">
                        <img src="assets/images/liyue-harbor-card.png" alt="01 | Your Liyue Journey - Liyue Harbor">
                    </div>
                    <div class="itinerary-slide" data-slide="1">
                        <img src="assets/images/mt-acoang-card.png" alt="02 | Your Liyue Journey - Mt. Acoang">
                    </div>
                    <div class="itinerary-slide" data-slide="2">
                        <img src="assets/images/wangshu-inn-card.png" alt="03 | Your Liyue Journey - Wangshu Inn">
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

    <section id="packages" class="nation-section section-bg-liyue-packages">
        <div class="section-header-strip">
            <h2 class="section-title">PACKAGE DETAILS</h2>
        </div>

        <div class="section-container">
            <div class="full-export-wrapper">
                <img src="assets/images/liyue-package-details.png" alt="Liyue Package Inclusions and Exclusions" class="full-export-img">
            </div>
        </div>
    </section>

    <section id="guide" class="nation-section section-bg-liyue-guide">
        <div class="section-header-strip">
            <h2 class="section-title">TRAVEL GUIDE</h2>
        </div>

        <div class="section-container">
            <div class="travel-guide-grid">
                <div class="guide-card">
                    <h3 class="guide-card-heading">01 - Vibe &amp; Atmosphere</h3>
                    <p>
                        Liyue Harbor offers a dynamic mix of bustling city markets and steep mountainous terrain, requiring you to prepare for both business engagements and breathtaking mountain climbs.
                    </p>
                </div>

                <div class="guide-card">
                    <h3 class="guide-card-heading">02 - Wardrobe &amp; Essential Gear</h3>
                    <p>
                        You should bring breathable, flexible clothing, including comfortable streetwear for dining around the lively harbor and a sturdy pair of hiking boots for your journey up to Mt. Aocang. We also suggest packing a light evening jacket for the chilly high altitudes, a secure Mora pouch for world-class shopping, a collapsible walking stick, and a hearty appetite for takeout.
                    </p>
                </div>

                <div class="guide-card">
                    <h3 class="guide-card-heading">YOUR DAY-BAG CHECKLIST</h3>
                    <ul class="checklist-columns">
                        <li>Water bottle</li>
                        <li>Hiking shoes</li>
                        <li>Personal medications</li>
                        <li>Picnic blanket</li>
                        <li>Light layers</li>
                        <li>Foods and Beverages</li>
                        <li>Windbreaker</li>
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

    <script src="js/nation.js" defer></script>
</body>
</html>