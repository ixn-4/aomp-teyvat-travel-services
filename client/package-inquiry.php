<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teyvat Travel Services - Package Inquiry</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700;800&family=Gentium+Book+Plus:ital,wght@0,400;0,700;1,400&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="css/client.css">
</head>
<body>

    <!-- CLIENT TOP NAVIGATION -->
    <header class="client-navbar">
        <a href="../home.php#home" class="client-logo">
            <img src="../assets/images/travel-logo-blue.png" alt="Teyvat Travel Services">
        </a>

        <nav class="client-nav-links" aria-label="Primary Navigation">
            <a href="../home.php#home">Home</a>
            <a href="../home.php#destinations">Destinations</a>
            <a href="../home.php#packages">Packages</a>
            <a href="../home.php#about">About Us</a>
            <a href="../home.php#faq">FAQs</a>
            <a href="../home.php#other-services">Others</a>
        </nav>
    </header>

    <!-- HERO BANNER -->
    <section class="client-hero">
        <span class="client-hero-eyebrow">YOUR NEXT JOURNEY STARTS WITH A CONVERSATION</span>
        <h1 class="client-hero-title">Make Time for Your Teyvat Travel</h1>
        <p class="client-hero-subtitle">Choose a package, pick your dates, and let our travel team take it from here.</p>
    </section>

    <!-- PACKAGE INQUIRY MAIN LAYOUT -->
    <main class="pkg-inquiry-main">
        <div class="pkg-inquiry-grid">

            <!-- LEFT COLUMN: INQUIRY FORM -->
            <section class="pkg-form-card">
                <h2 class="client-form-title" id="pkgFormHeading">Package Inquiry Form</h2>

                <form id="packageInquiryForm" class="client-form" novalidate>
                    <div class="client-form-row">
                        <div class="client-form-group">
                            <label for="pkgFullName">Full Name <span class="required-star">*</span></label>
                            <input type="text" id="pkgFullName" name="fullName" class="client-input" placeholder="Your full name" required>
                            <small class="client-error-msg" id="pkgFullNameError"></small>
                        </div>

                        <div class="client-form-group">
                            <label for="pkgEmail">Email Address <span class="required-star">*</span></label>
                            <input type="email" id="pkgEmail" name="emailAddress" class="client-input" placeholder="you@example.com" required>
                            <small class="client-error-msg" id="pkgEmailError"></small>
                        </div>
                    </div>

                    <div class="client-form-row">
                        <div class="client-form-group">
                            <label for="pkgPhone">Phone Number <span class="required-star">*</span></label>
                            <input type="tel" id="pkgPhone" name="phoneNumber" class="client-input" placeholder="Country code and phone number" required>
                            <small class="client-error-msg" id="pkgPhoneError"></small>
                        </div>

                        <div class="client-form-group">
                            <label for="pkgAge">Age <span class="required-star">*</span></label>
                            <input type="number" id="pkgAge" name="age" class="client-input" placeholder="Your age" min="1" max="120" required>
                            <small class="client-error-msg" id="pkgAgeError"></small>
                        </div>
                    </div>

                    <div class="client-form-group">
                        <label for="pkgSelect">Travel Package <span class="required-star">*</span></label>
                        <select id="pkgSelect" name="travelPackage" class="client-input pkg-select" required>
                            <option value="">Choose a travel package</option>

                            <!-- Mondstadt -->
                            <option value="PKG-MOND-01">Mondstadt — Breezes of Faith and Freedom (3D/2N)</option>
                            <option value="PKG-MOND-02">Mondstadt — Windswept Lakeshore to Harbor Gateway (5D/4N)</option>
                            <option value="PKG-MOND-03">Mondstadt — Winds of the Past and Frost of the Summit (7D/6N)</option>

                            <!-- Liyue -->
                            <option value="PKG-LIYU-01">Liyue — Reeds of Dihua and Subterranean Wonders (3D/2N)</option>
                            <option value="PKG-LIYU-02">Liyue — Mist-Veiled Valleys and Celestial Abodes (5D/4N)</option>
                            <option value="PKG-LIYU-03">Liyue — Seals of the Dragon and Sacred Waters (7D/6N)</option>

                            <!-- Inazuma -->
                            <option value="PKG-INAZ-01">Inazuma — Shrine Whispers and Sunlit Shoals (3D/2N)</option>
                            <option value="PKG-INAZ-02">Inazuma — Docks of Trade to the Sovereign's Keep (5D/4N)</option>
                            <option value="PKG-INAZ-03">Inazuma — Stormlit Isle to Coral Abyssal Waters (7D/6N)</option>

                            <!-- Sumeru -->
                            <option value="PKG-SUME-01">Sumeru — Canopy City to Border Outpost (3D/2N)</option>
                            <option value="PKG-SUME-02">Sumeru — Scholarly Heights and Varuna's Downpour (5D/4N)</option>
                            <option value="PKG-SUME-03">Sumeru — Sacred Gardens to the Timeless Sands (7D/6N)</option>

                            <!-- Fontaine -->
                            <option value="PKG-FONT-01">Fontaine — Sunken Castles and Weeping Willows (3D/2N)</option>
                            <option value="PKG-FONT-02">Fontaine — Subterranean Crystals and Operatic Heights (5D/4N)</option>
                            <option value="PKG-FONT-03">Fontaine — Primordial Vistas and Abyssal Remains (7D/6N)</option>

                            <!-- Natlan -->
                            <option value="PKG-NATL-01">Natlan — Roaring Arenas and Canyon Echoes (3D/2N)</option>
                            <option value="PKG-NATL-02">Natlan — Turquoise Waters and Jagged Ridge Horizons (5D/4N)</option>
                            <option value="PKG-NATL-03">Natlan — Megalithic Secrets and the Ancient Sacred Spire (7D/6N)</option>

                            <!-- Snezhnaya -->
                            <option value="PKG-SNEZ-01">Snezhnaya — Imperial Outskirts and Frozen Bastions (3D/2N)</option>
                            <option value="PKG-SNEZ-02">Snezhnaya — Tundra Wilderness and Sovereign Stages (5D/4N)</option>
                            <option value="PKG-SNEZ-03">Snezhnaya — Thermal Canyons and Celestial Heights (7D/6N)</option>
                        </select>
                        <small class="client-error-msg" id="pkgSelectError"></small>
                    </div>

                    <div class="client-form-group">
                        <label for="travelerCountDisplay">Number of Travelers <span class="required-star">*</span></label>
                        <div class="traveler-stepper">
                            <button type="button" class="stepper-btn" id="decrementTravelers" aria-label="Decrease number of travelers">&minus;</button>
                            <span class="stepper-value" id="travelerCountDisplay">1</span>
                            <button type="button" class="stepper-btn" id="incrementTravelers" aria-label="Increase number of travelers">+</button>
                        </div>
                        <input type="hidden" id="numTravelers" name="numTravelers" value="1">
                    </div>

                    <div class="pkg-total-block">
                        <div class="pkg-total-label">Total Price</div>
                        <div class="pkg-total-value pkg-total-placeholder" id="pkgTotalDisplay">Select a package</div>
                    </div>

                    <div class="client-form-row">
                        <div class="client-form-group">
                            <label for="departureDate">Departure Date <span class="required-star">*</span></label>
                            <input type="date" id="departureDate" name="departureDate" class="client-input" required>
                            <small class="client-error-msg" id="departureDateError"></small>
                        </div>

                        <div class="client-form-group">
                            <label for="returnDate">Return Date <span class="required-star">*</span></label>
                            <input type="date" id="returnDate" name="returnDate" class="client-input" required>
                            <small class="client-error-msg" id="returnDateError"></small>
                        </div>
                    </div>

                    <div class="client-form-group">
                        <label for="pkgMessage">Message/Request</label>
                        <textarea id="pkgMessage" name="message" class="client-textarea pkg-textarea" placeholder="Accessibility needs, preferred activities, or anything we should know..."></textarea>
                    </div>

                    <p class="client-consent-text">
                        By submitting, you agree that our travel team may contact you about this inquiry.
                    </p>

                    <button type="submit" class="btn-pkg-submit">Inquire</button>
                </form>
            </section>

            <!-- RIGHT COLUMN: STATE 1 (W/O PACKAGE) & STATE 2 (W PACKAGE) -->
            <aside class="pkg-sidebar-card">

                <!-- STATE 1: W/O PACKAGE -->
                <div id="withoutPackageState">
                    <h2 class="client-form-title pkg-sidebar-title">Travel Packages</h2>
                    <div class="pkg-sidebar-subhead">No package selected</div>
                    <p class="pkg-sidebar-hint">Find your next journey below. Choose a package to complete your travel details.</p>

                    <div class="pkg-options-list">
                        <article class="pkg-option-card-img">
                            <img src="../assets/images/mondstadt-package-option.png" alt="Mondstadt Package" class="pkg-option-card-graphic" data-package="PKG-MOND-01">
                            <button type="button" class="btn-choose-pkg" data-package="PKG-MOND-01">Choose Mondstadt</button>
                        </article>

                        <article class="pkg-option-card-img">
                            <img src="../assets/images/liyue-package-option.png" alt="Liyue Package" class="pkg-option-card-graphic" data-package="PKG-LIYU-01">
                            <button type="button" class="btn-choose-pkg" data-package="PKG-LIYU-01">Choose Liyue</button>
                        </article>

                        <article class="pkg-option-card-img">
                            <img src="../assets/images/inazuma-package-option.png" alt="Inazuma Package" class="pkg-option-card-graphic" data-package="PKG-INAZ-01">
                            <button type="button" class="btn-choose-pkg" data-package="PKG-INAZ-01">Choose Inazuma</button>
                        </article>

                        <article class="pkg-option-card-img">
                            <img src="../assets/images/sumeru-package-option.png" alt="Sumeru Package" class="pkg-option-card-graphic" data-package="PKG-SUME-01">
                            <button type="button" class="btn-choose-pkg" data-package="PKG-SUME-01">Choose Sumeru</button>
                        </article>

                        <article class="pkg-option-card-img">
                            <img src="../assets/images/fontaine-package-option.png" alt="Fontaine Package" class="pkg-option-card-graphic" data-package="PKG-FONT-01">
                            <button type="button" class="btn-choose-pkg" data-package="PKG-FONT-01">Choose Fontaine</button>
                        </article>

                        <article class="pkg-option-card-img">
                            <img src="../assets/images/natlan-package-option.png" alt="Natlan Package" class="pkg-option-card-graphic" data-package="PKG-NATL-01">
                            <button type="button" class="btn-choose-pkg" data-package="PKG-NATL-01">Choose Natlan</button>
                        </article>

                        <article class="pkg-option-card-img">
                            <img src="../assets/images/snezhnaya-package-option.png" alt="Snezhnaya Package" class="pkg-option-card-graphic" data-package="PKG-SNEZ-01">
                            <button type="button" class="btn-choose-pkg" data-package="PKG-SNEZ-01">Choose Snezhnaya</button>
                        </article>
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
                    <h3 class="chosen-pkg-name" id="chosenPkgName">Mondstadt — Breezes of Faith and Freedom</h3>
                    <div class="chosen-pkg-duration" id="chosenPkgDuration">3 Days / 2 Nights</div>

                    <div class="chosen-pkg-eyebrow">YOUR ITINERARY</div>
                    <ul class="chosen-pkg-itinerary" id="chosenPkgItinerary">
                        <li>Cider Lake</li>
                        <li>Windrise</li>
                        <li>Cathedral of Mondstadt</li>
                    </ul>

                    <div class="chosen-pkg-unit-price" id="chosenPkgUnitPrice">Php 11,500 per person</div>

                    <p class="pkg-estimate-note">
                        Package price &times; number of travelers.<br>
                        Exclusions are not included in this estimate.
                    </p>
                </div>

            </aside>
        </div>
    </main>

    <!-- FOOTER -->
    <div class="client-footer-strip"></div>
    <footer class="client-footer">
        <div class="footer-brand-col">
            <img src="../assets/images/travel-logo-blue.png" alt="Teyvat Travel Services">
            <span class="footer-tagline">Seven Nations. One Extraordinary Journey.</span>
        </div>

        <div>
            <div class="footer-col-title">EXPLORE</div>
            <div class="footer-explore-links">
                <a href="../mondstadt.php">Mondstadt</a>
                <a href="../fontaine.php">Fontaine</a>
                <a href="../liyue.php">Liyue</a>
                <a href="../natlan.php">Natlan</a>
                <a href="../inazuma.php">Inazuma</a>
                <a href="../snezhnaya.php">Snezhnaya</a>
                <a href="../sumeru.php">Sumeru</a>
            </div>
        </div>

        <div>
            <div class="footer-col-title">CONTACT US</div>
            <div class="footer-contact-list">
                <div class="footer-contact-item">
                    <span class="social-circle-btn">@</span>
                    <span>teyvattravelservices@gmail.com</span>
                </div>
                <div class="footer-contact-item">
                    <span class="social-circle-btn">#</span>
                    <span>(+63) 91234567910</span>
                </div>
                <div class="footer-contact-item">
                    <span class="social-circle-btn">^</span>
                    <span>Liyue, Teyvat Travel Services</span>
                </div>
            </div>
        </div>

        <div class="footer-social-col">
            <div class="footer-col-title">CONNECT WITH US</div>
            <span>Teyvat Travel Services</span>
            <span>@teyvattravelservices</span>
            <div class="footer-social-icons">
                <a href="#" class="social-circle-btn" aria-label="Facebook">f</a>
                <a href="#" class="social-circle-btn" aria-label="Instagram">ig</a>
                <a href="#" class="social-circle-btn" aria-label="X">x</a>
                <a href="#" class="social-circle-btn" aria-label="YouTube">yt</a>
            </div>
        </div>
    </footer>

    <script src="../js/script.js?v=6"></script>
</body>
</html>
