<?php
session_start();

// ==================== CACHE-CONTROL HEADERS ====================
// Prevent browser back-button caching of authenticated pages
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

// ==================== TRAVELER NAME RESOLUTION ====================
// Resolve the logged-in user's actual name from query/POST/session.
// Email addresses are never treated as a name: candidates containing
// "@" (e.g. an email stored as the login identifier by older sessions)
// are skipped so the Full Name field never shows an address such as
// madlee@gmail.com. The email itself still auto-fills Email Address
// separately below.
$nameSources = [
    $_GET['full_name'] ?? null,
    $_GET['traveler_name'] ?? null,
    $_GET['name'] ?? null,
    $_POST['full_name'] ?? null,
    $_POST['traveler_name'] ?? null,
    $_POST['name'] ?? null,
];

$sessionFirstName = trim((string)($_SESSION['first_name'] ?? ''));
$sessionLastName = trim((string)($_SESSION['last_name'] ?? ''));
$combinedSessionName = trim($sessionFirstName . ' ' . $sessionLastName);
if ($combinedSessionName !== '') {
    $nameSources[] = $combinedSessionName;
}

foreach (['full_name', 'traveler_name', 'name', 'client_name', 'username'] as $nameKey) {
    $nameSources[] = $_SESSION[$nameKey] ?? null;
}

$travelerName = '';
foreach ($nameSources as $nameSource) {
    if (!is_string($nameSource)) {
        continue;
    }
    $nameSource = trim($nameSource);
    if ($nameSource !== '' && strpos($nameSource, '@') === false) {
        $travelerName = $nameSource;
        break;
    }
}

$nameFromServer = $travelerName !== '';

if (!$nameFromServer) {
    $travelerName = 'Traveler Name';
}

// ==================== SESSION AUTO-FILL ====================
// Full Name: same filtered session sources (combined first/last name
// first, then the name aliases). Falls back to empty (placeholder)
// when no real name is stored yet — never to the email address.
$prefillFullName = '';
$sessionNameSources = [];
if ($combinedSessionName !== '') {
    $sessionNameSources[] = $combinedSessionName;
}
foreach (['full_name', 'traveler_name', 'name', 'client_name', 'username'] as $nameKey) {
    $sessionNameSources[] = $_SESSION[$nameKey] ?? null;
}
foreach ($sessionNameSources as $sessionNameSource) {
    if (!is_string($sessionNameSource)) {
        continue;
    }
    $sessionNameSource = trim($sessionNameSource);
    if ($sessionNameSource !== '' && strpos($sessionNameSource, '@') === false) {
        $prefillFullName = $sessionNameSource;
        break;
    }
}

$prefillEmail = trim((string)($_SESSION['email'] ?? ''));
if ($prefillEmail === '') {
    $sessionUsername = $_SESSION['username'] ?? '';
    if (is_string($sessionUsername) && strpos($sessionUsername, '@') !== false) {
        $prefillEmail = trim($sessionUsername);
    }
}

$prefillPhone = trim((string)(
    $_SESSION['phone_number']
    ?? $_SESSION['phoneNumber']
    ?? $_SESSION['phone']
    ?? ''
));
?>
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

    <!-- ==================== TOP HEADER ==================== -->
    <header class="client-navbar overview-header">
        <a href="../home.html" class="client-logo">
            <img src="../assets/images/travel-logo-blue.png" alt="Teyvat Travel Services">
        </a>

        <div class="client-nav-right overview-header-actions">
            <a href="../home.html" class="overview-view-website">View website</a>

            <div class="overview-user-box">
                <span class="overview-traveler-name traveler-name" data-name-from-server="<?php echo $nameFromServer ? '1' : '0'; ?>"><?php echo htmlspecialchars($travelerName, ENT_QUOTES, 'UTF-8'); ?></span>
                <a href="logout.php" class="overview-signout" id="signOutLink">Sign out</a>
            </div>
        </div>
    </header>

    <main class="overview-main">

        <!-- ==================== SUB-NAVIGATION TABS ==================== -->
        <nav class="overview-tabs" aria-label="Client Portal Navigation">
            <a href="overview.php" class="overview-tab">Overview</a>
            <a href="inquiry.php" class="overview-tab active" aria-current="page">Inquiry Management</a>
            <a href="booking.php" class="overview-tab">Booking Updates</a>
        </nav>

        <!-- ==================== HERO SECTION ==================== -->
        <section class="overview-hero">
            <span class="overview-eyebrow">YOUR NEXT JOURNEY STARTS WITH A CONVERSATION</span>
            <h1 class="overview-title">Make Time for Your Teyvat Travel</h1>
            <p class="overview-subtitle">Choose a package, pick your dates, and let our travel team take it from here.</p>
        </section>

        <!-- ==================== PACKAGE INQUIRY LAYOUT ==================== -->
        <section class="pkg-inquiry-section">
            <div class="pkg-inquiry-grid">

                <!-- LEFT COLUMN: INQUIRY FORM -->
                <section class="pkg-form-card">
                    <h2 class="client-form-title" id="pkgFormHeading">Package Inquiry Form</h2>

                    <form id="packageInquiryForm" class="client-form" novalidate>

                        <!-- TRAVEL DETAILS -->
                        <div class="pkg-travel-details">
                            <h3 class="pkg-section-heading">Travel Details</h3>

                            <div class="client-form-group">
                                <label for="pkgSelect">Travel Package <span class="required-star">*</span></label>
                                <select id="pkgSelect" name="travelPackage" class="client-input pkg-select" required>
                                    <option value="">Choose a travel package</option>
                                    <option value="mondstadt">Mondstadt — 3 Days / 2 Nights (Php 12,500 per person)</option>
                                    <option value="liyue">Liyue — 4 Days / 3 Nights (Php 15,000 per person)</option>
                                    <option value="inazuma">Inazuma — 4 Days / 3 Nights (Php 18,000 per person)</option>
                                    <option value="sumeru">Sumeru — 3 Days / 2 Nights (Php 12,500 per person)</option>
                                    <option value="fontaine">Fontaine — 3 Days / 2 Nights (Php 12,500 per person)</option>
                                    <option value="natlan">Natlan — 3 Days / 2 Nights (Php 12,500 per person)</option>
                                    <option value="snezhnaya">Snezhnaya — 3 Days / 2 Nights (Php 12,500 per person)</option>
                                </select>
                                <small class="client-error-msg" id="pkgSelectError"></small>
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

                            <div class="client-form-group pkg-slots-group">
                                <label for="pkgAvailableSlots">Available Slots</label>
                                <span id="pkgAvailableSlots" class="pkg-slots-value">—</span>
                                <small class="client-error-msg" id="pkgSlotsError"></small>
                            </div>

                            <div class="client-form-row pkg-travelers-total-row">
                                <div class="pkg-travelers-col">
                                    <label for="numTravelers">Number of Travelers <span class="required-star">*</span></label>
                                    <div class="traveler-stepper">
                                        <button type="button" class="stepper-btn" id="decrementTravelers" aria-label="Decrease number of travelers">&minus;</button>
                                        <span class="stepper-value" id="travelerCountDisplay">1</span>
                                        <button type="button" class="stepper-btn" id="incrementTravelers" aria-label="Increase number of travelers">+</button>
                                    </div>
                                    <input type="hidden" id="numTravelers" name="numTravelers" value="1">
                                    <small class="client-error-msg" id="numTravelersError"></small>
                                </div>
                                <div class="pkg-total-col">
                                    <div class="pkg-total-label">Total Price</div>
                                    <div class="pkg-total-value pkg-total-placeholder" id="pkgTotalDisplay">Select a package</div>
                                </div>
                            </div>
                        </div>

                        <!-- TRAVELER DETAILS -->
                        <div class="pkg-traveler-details">
                            <h3 class="pkg-section-heading">Traveler Details</h3>

                            <div class="client-form-row pkg-name-email-row">
                                <div class="client-form-group">
                                    <label for="pkgFullName">Full Name <span class="required-star">*</span></label>
                                    <input type="text" id="pkgFullName" name="fullName" class="client-input" placeholder="Your full name" value="<?php echo htmlspecialchars($prefillFullName, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="name" required>
                                    <small class="client-error-msg" id="pkgFullNameError"></small>
                                </div>

                                <div class="client-form-group">
                                    <label for="pkgEmail">Email Address <span class="required-star">*</span></label>
                                    <input type="email" id="pkgEmail" name="emailAddress" class="client-input" placeholder="you@example.com" value="<?php echo htmlspecialchars($prefillEmail, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="email" required>
                                    <small class="client-error-msg" id="pkgEmailError"></small>
                                </div>
                            </div>

                            <div class="client-form-row pkg-phone-age-row">
                                <div class="client-form-group">
                                    <label for="pkgPhone">Phone Number</label>
                                    <input type="tel" id="pkgPhone" name="phoneNumber" class="client-input" placeholder="Country code and phone number" value="<?php echo htmlspecialchars($prefillPhone, ENT_QUOTES, 'UTF-8'); ?>" autocomplete="tel">
                                    <small class="client-error-msg" id="pkgPhoneError"></small>
                                </div>

                                <div class="client-form-group">
                                    <label for="pkgAge">Age</label>
                                    <input type="number" id="pkgAge" name="age" class="client-input" placeholder="Your age" min="1" max="120">
                                    <small class="client-error-msg" id="pkgAgeError"></small>
                                </div>
                            </div>

                            <div class="client-form-group">
                                <label for="pkgMessage">Message/Request</label>
                                <textarea id="pkgMessage" name="message" class="client-textarea pkg-textarea" placeholder="Accessibility needs, preferred activities, or anything we should know.."></textarea>
                                <small class="client-error-msg" id="pkgMessageError"></small>
                            </div>
                        </div>

                        <p class="client-consent-text">
                            By submitting, you agree that our travel team may contact you about this inquiry.
                        </p>

                        <div class="client-form-actions">
                            <button type="submit" class="btn-pkg-submit">Inquire</button>
                        </div>
                    </form>

                    <!-- POST-SUBMIT INVOICE / ITEMIZED SUMMARY -->
                    <div id="pkgConfirm" class="pkg-confirm pkg-hidden">
                        <h2 class="client-form-title">Inquiry Submitted</h2>
                        <p class="pkg-invoice-ref"><strong>Invoice Reference:</strong> <span id="invoiceRefDisplay">TTS-0</span></p>

                        <div class="pkg-invoice-grid">
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Package</span>
                                <span class="pkg-invoice-value" id="confirmPkg">—</span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Duration</span>
                                <span class="pkg-invoice-value" id="confirmDuration">—</span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Travelers</span>
                                <span class="pkg-invoice-value" id="confirmTravelers">—</span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Unit Price</span>
                                <span class="pkg-invoice-value" id="confirmUnitPrice">—</span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Itemized Total</span>
                                <span class="pkg-invoice-value" id="confirmTotal">—</span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Departure Date</span>
                                <span class="pkg-invoice-value" id="confirmDeparture">—</span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Return Date</span>
                                <span class="pkg-invoice-value" id="confirmReturn">—</span>
                            </div>
                            <div class="pkg-invoice-row">
                                <span class="pkg-invoice-label">Status</span>
                                <span class="pkg-invoice-value pkg-status">Pending</span>
                            </div>
                        </div>

                        <div class="pkg-invoice-contact">
                            <p><strong>Contact:</strong> <span id="confirmName">—</span> · <span id="confirmEmail">—</span> · <span id="confirmPhone">—</span></p>
                        </div>

                        <button type="button" class="btn-reset-inquiry" id="btnResetInquiry">Send Another Inquiry</button>
                    </div>
                </section>

                <!-- RIGHT COLUMN: STATE 1 (W/O PACKAGE) & STATE 2 (W PACKAGE) -->
            <aside class="pkg-sidebar-card">

                <!-- STATE 1: W/O PACKAGE (USING EXPORTED PACKAGE OPTION CARDS) -->
                <div id="withoutPackageState">
                    <h2 class="client-form-title pkg-sidebar-title">Travel Packages</h2>
                    <div class="pkg-sidebar-subhead">No package selected</div>
                    <p class="pkg-sidebar-hint">Find your next journey below. Choose a package to complete your travel details.</p>

                    <div class="pkg-options-list">
                        <article class="pkg-option-card-img" data-package="mondstadt">
                            <img src="../assets/images/mondstadt-package-option.png" alt="Mondstadt Package" class="pkg-option-card-graphic" data-package="mondstadt">
                            <button type="button" class="btn-choose-pkg" data-package="mondstadt">Choose Mondstadt</button>
                        </article>

                        <article class="pkg-option-card-img" data-package="liyue">
                            <img src="../assets/images/liyue-package-option.png" alt="Liyue Package" class="pkg-option-card-graphic" data-package="liyue">
                            <button type="button" class="btn-choose-pkg" data-package="liyue">Choose Liyue</button>
                        </article>

                        <article class="pkg-option-card-img" data-package="inazuma">
                            <img src="../assets/images/inazuma-package-option.png" alt="Inazuma Package" class="pkg-option-card-graphic" data-package="inazuma">
                            <button type="button" class="btn-choose-pkg" data-package="inazuma">Choose Inazuma</button>
                        </article>

                        <article class="pkg-option-card-img" data-package="sumeru">
                            <img src="../assets/images/sumeru-package-option.png" alt="Sumeru Package" class="pkg-option-card-graphic" data-package="sumeru">
                            <button type="button" class="btn-choose-pkg" data-package="sumeru">Choose Sumeru</button>
                        </article>

                        <article class="pkg-option-card-img" data-package="fontaine">
                            <img src="../assets/images/fontaine-package-option.png" alt="Fontaine Package" class="pkg-option-card-graphic" data-package="fontaine">
                            <button type="button" class="btn-choose-pkg" data-package="fontaine">Choose Fontaine</button>
                        </article>

                        <article class="pkg-option-card-img" data-package="natlan">
                            <img src="../assets/images/natlan-package-option.png" alt="Natlan Package" class="pkg-option-card-graphic" data-package="natlan">
                            <button type="button" class="btn-choose-pkg" data-package="natlan">Choose Natlan</button>
                        </article>

                        <article class="pkg-option-card-img" data-package="snezhnaya">
                            <img src="../assets/images/snezhnaya-package-option.png" alt="Snezhnaya Package" class="pkg-option-card-graphic" data-package="snezhnaya">
                            <button type="button" class="btn-choose-pkg" data-package="snezhnaya">Choose Snezhnaya</button>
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
                    <h3 class="chosen-pkg-name" id="chosenPkgName">Mondstadt</h3>
                    <div class="chosen-pkg-duration" id="chosenPkgDuration">3 Days / 2 Nights</div>

                    <div class="chosen-pkg-eyebrow">YOUR ITINERARY</div>
                    <ul class="chosen-pkg-itinerary" id="chosenPkgItinerary">
                        <li>Cider Lake</li>
                        <li>Windrise</li>
                        <li>Cathedral of Mondstadt</li>
                    </ul>

                    <div class="chosen-pkg-unit-price" id="chosenPkgUnitPrice">Php 12,500 per person</div>

                    <p class="pkg-estimate-note">
                        Package price &times; number of travelers.<br>
                        Exclusions are not included in this estimate.
                    </p>
                </div>

            </aside>
        </div>
    </main>


    <script>
        /* ==================== TRAVELER NAME (STORAGE FALLBACK & AUTO-FILL) ==================== */
        // Fall back to a traveler name stored by the sign up / login flow
        // when PHP did not already supply one via query, POST, or session,
        // and use it to auto-fill the (still editable) Full Name input.
        (function () {
            var nameSpot = document.querySelector('.traveler-name');
            if (!nameSpot) {
                return;
            }

            var nameFromServer = nameSpot.getAttribute('data-name-from-server') === '1';

            function storedValue(keys, skipAtSign) {
                var stores = [];
                try { stores.push(window.localStorage); } catch (e) {}
                try { stores.push(window.sessionStorage); } catch (e) {}

                for (var s = 0; s < stores.length; s++) {
                    for (var k = 0; k < keys.length; k++) {
                        var value = stores[s].getItem(keys[k]);
                        if (value && value.trim() !== '') {
                            // Names never contain "@": skip email-like
                            // stored values so Full Name is never filled
                            // with an address (emails are read separately
                            // via the email keys, without this filter).
                            if (skipAtSign && value.indexOf('@') !== -1) {
                                continue;
                            }
                            return value.trim();
                        }
                    }
                }
                return '';
            }

            function storedTravelerName() {
                return storedValue(['travelerName', 'traveler_name', 'fullName', 'full_name', 'clientName', 'client_name', 'name', 'username'], true);
            }

            // ==================== AUTO-FILL CONTACT DETAILS ====================
            // Fill any still-empty Email/Full Name/Phone inputs from the
            // values saved at sign up / login, exactly like the name.
            function autofillContactDetails() {
                var emailInput = document.getElementById('emailAddress');
                if (emailInput && emailInput.value.trim() === '') {
                    var storedEmail = storedValue(['emailAddress', 'email_address', 'email']);
                    if (storedEmail) {
                        emailInput.value = storedEmail;
                    }
                }

                var emailInput = document.getElementById('pkgEmail');
                if (emailInput && emailInput.value.trim() === '') {
                    var storedEmail = storedValue(['emailAddress', 'email_address', 'email']);
                    if (storedEmail) {
                        emailInput.value = storedEmail;
                    }
                }

                var phoneInput = document.getElementById('phoneNumber');
                if (phoneInput && phoneInput.value.trim() === '') {
                    var storedPhone = storedValue(['phoneNumber', 'phone_number', 'phone']);
                    if (storedPhone) {
                        phoneInput.value = storedPhone;
                    }
                }

                var phoneInput = document.getElementById('pkgPhone');
                if (phoneInput && phoneInput.value.trim() === '') {
                    var storedPhone = storedValue(['phoneNumber', 'phone_number', 'phone']);
                    if (storedPhone) {
                        phoneInput.value = storedPhone;
                    }
                }
            }

            // ==================== AUTHENTICATED VIEW WEBSITE STATE ====================
            function markAuthenticated(name) {
                try {
                    window.localStorage.setItem('travelerName', name);
                    window.localStorage.setItem('fullName', name);
                    window.localStorage.setItem('isAuthenticated', 'true');
                    window.sessionStorage.setItem('travelerName', name);
                    window.sessionStorage.setItem('fullName', name);
                    window.sessionStorage.setItem('isAuthenticated', 'true');
                } catch (e) {}
            }

            if (nameFromServer) {
                markAuthenticated(nameSpot.textContent.trim());
                autofillContactDetails();

                var pkgFullNameInput = document.getElementById('pkgFullName');
                if (pkgFullNameInput && pkgFullNameInput.value.trim() === '') {
                    pkgFullNameInput.value = nameSpot.textContent.trim();
                }
                return;
            }

            var storedName = storedTravelerName();
            if (storedName) {
                nameSpot.textContent = storedName;
                markAuthenticated(storedName);

                var fullNameInput = document.getElementById('fullName');
                if (fullNameInput && fullNameInput.value.trim() === '') {
                    fullNameInput.value = storedName;
                }

                var pkgFullNameInput = document.getElementById('pkgFullName');
                if (pkgFullNameInput && pkgFullNameInput.value.trim() === '') {
                    pkgFullNameInput.value = storedName;
                }
            }

            autofillContactDetails();
        })();

        /* ==================== SIGN OUT ==================== */
        // Clear any stored client/session state, then follow the link
        // to ../home.html as normal.
        (function () {
            var signOutLink = document.getElementById('signOutLink');
            if (!signOutLink) {
                return;
            }

            signOutLink.addEventListener('click', function (e) {
                e.preventDefault();
                var keys = [
                    'travelerName', 'traveler_name', 'fullName', 'full_name',
                    'clientName', 'client_name', 'name', 'username',
                    'email', 'emailAddress', 'email_address',
                    'phoneNumber', 'phone_number', 'phone',
                    'isAuthenticated', 'is_authenticated', 'authenticated', 'isLoggedIn',
                    'user', 'currentUser', 'client', 'authToken', 'token'
                ];

                [window.localStorage, window.sessionStorage].forEach(function (store) {
                    try {
                        keys.forEach(function (key) { store.removeItem(key); });
                    } catch (e) {}
                });

                window.location.href = 'logout.php';
            });
        })();
    </script>

    <!-- Form validation, inquiry storage, and submission feedback:
         reused from inquiry.html via the shared client script. -->
    <script src="../js/script.js"></script>
</body>
</html>
