document.addEventListener("DOMContentLoaded", () => {
    const carouselApi = initFeaturedItinerariesCarousel();
    initNationPackageSwitcher(carouselApi);
});

/* =========================================================
   1. FEATURED ITINERARIES CAROUSEL
   ========================================================= */
function initFeaturedItinerariesCarousel() {
    const carousel = document.getElementById("itineraryCarousel");
    const track = document.getElementById("carouselTrack");
    const slides = document.querySelectorAll(".itinerary-slide");
    const dots = document.querySelectorAll(".carousel-dot");

    if (!track || !slides.length || !dots.length) return null;

    let currentIndex = 0;
    let autoPlayTimer = null;
    const AUTO_PLAY_MS = 4000;

    function setActiveDot(idx) {
        currentIndex = idx;
        dots.forEach((dot, i) => dot.classList.toggle("active", i === idx));
    }

    function goToSlide(idx, behavior = "smooth") {
        const wrappedIndex = ((idx % slides.length) + slides.length) % slides.length;
        setActiveDot(wrappedIndex);
        track.scrollTo({
            left: slides[wrappedIndex].offsetLeft,
            behavior
        });
    }

    function startAutoPlay() {
        stopAutoPlay();
        autoPlayTimer = setInterval(() => {
            if (!document.hidden) goToSlide(currentIndex + 1);
        }, AUTO_PLAY_MS);
    }

    function stopAutoPlay() {
        if (autoPlayTimer) {
            clearInterval(autoPlayTimer);
            autoPlayTimer = null;
        }
    }

    dots.forEach((dot) => {
        dot.addEventListener("click", () => {
            const idx = Number(dot.dataset.target);
            if (!Number.isNaN(idx)) {
                goToSlide(idx);
                startAutoPlay();
            }
        });
    });

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    setActiveDot(Number(entry.target.dataset.slide));
                }
            });
        },
        { root: track, threshold: 0.6 }
    );

    slides.forEach((slide) => observer.observe(slide));

    if (carousel) {
        carousel.addEventListener("mouseenter", stopAutoPlay);
        carousel.addEventListener("mouseleave", startAutoPlay);
    }

    startAutoPlay();

    return {
        reset() {
            stopAutoPlay();
            track.scrollTo({ left: 0, behavior: "auto" });
            setActiveDot(0);
            startAutoPlay();
        }
    };
}

/* =========================================================
   2. NATION PACKAGE SWITCHER DATA
   ========================================================= */
const NATION_PACKAGES = {
    "PKG-MOND-01": {
        id: "PKG-MOND-01",
        nation: "Mondstadt",
        title: "Breezes of Faith and Freedom",
        duration: "3 DAYS / 2 NIGHTS",
        price: "Php 11,500",
        overviewImage: "assets/images/Cider_Lake.jpg",
        overviewDesc: "Unwind by the gentle shores of Cider Lake before strolling beneath the ancient, rustling branches of Vennessa's tree at Windrise. Conclude your journey in the city center to marvel at the soaring arches and timeless hymns inside the grand Cathedral of Mondstadt.",
        included: [
            "3 Days and 2 Nights Hotel Accommodation",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: [
            "Round Trip Airfare",
            "Other meals and personal expenses",
            "Hotel security deposits",
            "Optional tours",
            "Other expenses not listed in inclusions"
        ],
        itineraries: [
            {
                eyebrow: "01 | YOUR MONDSTADT JOURNEY",
                heading: "Cider Lake",
                desc: "A pristine freshwater lake with a vast, crystal-clear surface that has remained unchanged for countless years. Its waters are so clear that the lakebed can be seen beneath the surface, while its cool and refreshing taste provides the perfect source for Mondstadt's renowned ciders and wines. Today, Cider Lake stands as one of the most recognizable symbols of Mondstadt.",
                image: "assets/images/Cider_Lake.jpg"
            },
            {
                eyebrow: "02 | YOUR MONDSTADT JOURNEY",
                heading: "Windrise",
                desc: "Windrise is a scenic destination in the Galesong Hill area of Mondstadt, known for its peaceful surroundings and magnificent oak tree. According to local legends, the site is closely associated with Vennessa, a celebrated figure in Mondstadt's history who is believed to have ascended to Celestia. Today, the towering oak tree and its surrounding landscape make Windrise a memorable destination, offering travelers a peaceful retreat surrounded by nature.",
                image: "assets/images/Windrise.png"
            },
            {
                eyebrow: "03 | YOUR MONDSTADT JOURNEY",
                heading: "Cathedral of Mondstadt",
                desc: "The Favonius Cathedral, also known as the Mondstadt Cathedral, is a prominent landmark located in the heart of Mondstadt City. It is maintained by the Church of Favonius and serves as a place of worship dedicated to Barbatos, the Anemo Archon and God of Freedom. With its grand architecture and peaceful surroundings, the cathedral is an important part of Mondstadt's cultural and spiritual heritage. Visitors can admire its impressive structure while experiencing a quieter side of the lively City of Freedom.",
                image: "assets/images/Favonius_Cathedral.png"
            }
        ],
        guide: {
            vibe: "Welcome to Mondstadt, where you will experience breezy days, rolling hills, and a relaxing countryside atmosphere—perfect for leisurely walks and peaceful picnics. Take your time to unwind and admire your surroundings while remaining mindful of your safety. From the gentle breeze to the lush greenery, every little detail can leave a lasting memory and bring comfort and joy to your heart!",
            wardrobe: "When preparing your wardrobe, we highly recommend packing light layers and a trusty windbreaker to comfortably handle the constant Anemo breezes near Cider Lake and Windrise. You will also want to bring comfortable, flat walking shoes for climbing the endless flights of stairs leading up to the grand Cathedral, along with a picnic blanket, your Wind Glider license, and a reusable water bottle.",
            checklist: [
                "Water bottle", "Walking shoes", "Personal medications", "Picnic blanket",
                "Light layers", "Foods and Beverages", "Windbreaker", "Wind Glider license"
            ],
            reminder: "Our travel agency provides essential information on what to bring and what to expect throughout your journey. However, we also encourage travelers to prepare for unexpected situations by taking the necessary precautions and prioritizing their safety. At Teyvat Travel Services, your safety and well-being are just as important to us as they are to you!"
        }
    },

    "PKG-MOND-02": {
        id: "PKG-MOND-02",
        nation: "Mondstadt",
        title: "Windswept Lakeshore to Harbor Gateway",
        duration: "5 DAYS / 4 NIGHTS",
        price: "Php 19,500",
        overviewDesc: "Trace the origin of early legends at the serene Starfell Lake before taking in the sacred, rolling meadows surrounding Windrise. Venture onward across the northern trade routes to witness the maritime hustle and breezy docks of Dornman Port.",
        overviewImage: "assets/images/Starfell_Lake.png",
        included: [
            "5 Days and 4 Nights Hotel Accommodation",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: [
            "Round Trip Airfare",
            "Other meals and personal expenses",
            "Hotel security deposits",
            "Optional tours",
            "Other expenses not listed in inclusions"
        ],
        itineraries: [
            {
                eyebrow: "01 | YOUR MONDSTADT JOURNEY",
                heading: "Starfell Lake",
                desc: "A quiet, legend-filled lake where a star is said to have fallen to the earth. Its clear waters and surrounding greenery make it a peaceful first stop for travelers seeking the origins of Mondstadt's oldest stories.",
                image: "assets/images/Starfell_Lake.png"
            },
            {
                eyebrow: "02 | YOUR MONDSTADT JOURNEY",
                heading: "Windrise",
                desc: "Windrise is a scenic destination in the Galesong Hill area of Mondstadt, known for its peaceful surroundings and magnificent oak tree. According to local legends, the site is closely associated with Vennessa, a celebrated figure in Mondstadt's history who is believed to have ascended to Celestia. Today, the towering oak tree and its surrounding landscape make Windrise a memorable destination, offering travelers a peaceful retreat surrounded by nature.",
                image: "assets/images/Windrise.png"
            },
            {
                eyebrow: "03 | YOUR MONDSTADT JOURNEY",
                heading: "Dornman Port",
                desc: "A lively northern harbor gateway where trade ships dock and sea breezes carry the smell of salt and cargo. Travelers can explore the docks, watch maritime traffic, and enjoy the port's brisk coastal atmosphere before returning to Mondstadt City.",
                image: "assets/images/Dornman_Port.png"
            }
        ],
        guide: {
            vibe: "This journey blends lakeside serenity with the brisk energy of a working harbor. Expect open skies, breezy docks, and a mix of quiet nature stops and lively trade-route scenery.",
            wardrobe: "Pack light layers, a windbreaker for the harbor and lakeshore breezes, comfortable walking shoes for dock pathways, and sun protection for open stretches near Starfell Lake and Dornman Port.",
            checklist: [
                "Water bottle", "Walking shoes", "Personal medications", "Light layers",
                "Windbreaker", "Sun hat", "Camera", "Reusable water bottle"
            ],
            reminder: "Our travel agency provides essential information on what to bring and what to expect throughout your journey. However, we also encourage travelers to prepare for unexpected situations by taking the necessary precautions and prioritizing their safety. At Teyvat Travel Services, your safety and well-being are just as important to us as they are to you!"
        }
    },

    "PKG-MOND-03": {
        id: "PKG-MOND-03",
        nation: "Mondstadt",
        title: "Winds of the Past and Frost of the Summit",
        duration: "7 DAYS / 6 NIGHTS",
        price: "Php 30,000",
        overviewImage: "assets/images/Dragonspine.png",
        overviewDesc: "Brave the biting blizzards and ancient subterranean mysteries hidden beneath the jagged peak of Dragonspine. Stand among the wind-carved ruins of Decarabian's Tower in Old Mondstadt before taking in panoramic highland vistas from Windrest Peak.",
        included: [
            "7 Days and 6 Nights Hotel Accommodation",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: [
            "Round Trip Airfare",
            "Other meals and personal expenses",
            "Hotel security deposits",
            "Optional tours",
            "Other expenses not listed in inclusions"
        ],
        itineraries: [
            {
                eyebrow: "01 | YOUR MONDSTADT JOURNEY",
                heading: "Dragonspine",
                desc: "A frozen mountain range where ancient ruins, snowbound paths, and the remains of Durin lie buried beneath ice. Travelers should prepare for cold winds and rugged terrain while exploring one of Mondstadt's most dramatic landscapes.",
                image: "assets/images/Dragonspine.png"
            },
            {
                eyebrow: "02 | YOUR MONDSTADT JOURNEY",
                heading: "Decarabian Tower",
                desc: "The ruins of the Tower of Decarabian in Old Mondstadt, once the seat of the ancient god who ruled over the storm-walled city. Today, its wind-carved stones and broken arches stand as a reminder of Mondstadt's oldest history.",
                image: "assets/images/Decarabian_Tower.png"
            },
            {
                eyebrow: "03 | YOUR MONDSTADT JOURNEY",
                heading: "Windrest Peak",
                desc: "A high peak offering sweeping views of Mondstadt's plains, distant coast, and surrounding highlands. It is a rewarding final stop for travelers who want panoramic scenery after the colder, more rugged earlier legs of the journey.",
                image: "assets/images/Windrest_Peak.png"
            }
        ],
        guide: {
            vibe: "An adventurous route through frozen peaks and ancient ruins. This package is best for travelers who enjoy cold-weather scenery, historical sites, and highland vistas rather than purely relaxed lakeside sightseeing.",
            wardrobe: "Pack thermal layers, an insulated jacket, gloves, sturdy snow boots, windproof outerwear, and hand warmers. For Dragonspine especially, prepare for sub-zero conditions and changing mountain weather.",
            checklist: [
                "Thermal layers", "Insulated jacket", "Gloves", "Snow boots",
                "Hand warmers", "Water bottle", "Personal medications", "High-energy snacks"
            ],
            reminder: "Our travel agency provides essential information on what to bring and what to expect throughout your journey. However, we also encourage travelers to prepare for unexpected situations by taking the necessary precautions and prioritizing their safety. At Teyvat Travel Services, your safety and well-being are just as important to us as they are to you!"
        }
    }
};

/* =========================================================
   3. NATION PACKAGE SWITCHER LOGIC
   ========================================================= */
function initNationPackageSwitcher(carouselApi) {
    const cards = document.querySelectorAll(".selection-card");
    const buttons = document.querySelectorAll(".selection-btn");
    if (!buttons.length) return;

    const overviewDesc = document.getElementById("overviewDesc");
    const overviewDuration = document.getElementById("overviewDuration");
    const overviewPrice = document.getElementById("overviewPrice");
    const overviewImage = document.getElementById("overviewImage");
    const overviewInquireBtn = document.getElementById("overviewInquireBtn");

    const itinerarySlides = document.querySelectorAll(".itinerary-slide");
    const includedList = document.getElementById("includedList");
    const includedCount = document.getElementById("includedCount");
    const notIncludedList = document.getElementById("notIncludedList");
    const notIncludedCount = document.getElementById("notIncludedCount");

    const guideVibe = document.getElementById("guideVibe");
    const guideWardrobe = document.getElementById("guideWardrobe");
    const guideChecklist = document.getElementById("guideChecklist");
    const guideReminder = document.getElementById("guideReminder");

    function renderPackage(pkgId) {
        const pkg = NATION_PACKAGES[pkgId];
        if (!pkg) return;

        if (overviewDesc) overviewDesc.textContent = pkg.overviewDesc;
        if (overviewDuration) overviewDuration.textContent = pkg.duration;
        if (overviewPrice) overviewPrice.textContent = pkg.price;
        if (overviewImage) {
            overviewImage.src = pkg.overviewImage;
            overviewImage.alt = pkg.title + " Overview";
        }
        if (overviewInquireBtn) {
            overviewInquireBtn.href = "client/package-inquiry.php?package=" + pkgId;
        }

        itinerarySlides.forEach((slide, index) => {
            const item = pkg.itineraries[index];
            if (!item) return;
            const eyebrow = slide.querySelector(".itinerary-eyebrow");
            const heading = slide.querySelector(".itinerary-heading");
            const desc = slide.querySelector(".itinerary-desc");
            const img = slide.querySelector("img");
            if (eyebrow) eyebrow.textContent = item.eyebrow;
            if (heading) heading.textContent = item.heading;
            if (desc) desc.textContent = item.desc;
            if (img) {
                img.src = item.image;
                img.alt = item.heading;
            }
        });

        if (includedList) {
            includedList.innerHTML = pkg.included.map((item) => `<li>${item}</li>`).join("");
        }
        if (includedCount) includedCount.textContent = pkg.included.length + " items";

        if (notIncludedList) {
            notIncludedList.innerHTML = pkg.notIncluded.map((item) => `<li>${item}</li>`).join("");
        }
        if (notIncludedCount) notIncludedCount.textContent = pkg.notIncluded.length + " items";

        if (guideVibe) guideVibe.textContent = pkg.guide.vibe;
        if (guideWardrobe) guideWardrobe.textContent = pkg.guide.wardrobe;
        if (guideChecklist) {
            guideChecklist.innerHTML = pkg.guide.checklist.map((item) => `<li>${item}</li>`).join("");
        }
        if (guideReminder) guideReminder.textContent = pkg.guide.reminder;

        cards.forEach((card) => {
            card.classList.toggle("active", card.dataset.package === pkgId);
        });

        if (carouselApi) carouselApi.reset();

        const url = new URL(window.location);
        url.searchParams.set("package", pkgId);
        history.replaceState({}, "", url);
    }

    buttons.forEach((btn) => {
        btn.addEventListener("click", (e) => {
            e.preventDefault();
            renderPackage(btn.dataset.package);
        });
    });

    const params = new URLSearchParams(window.location.search);
    const initialPkg = params.get("package") || "PKG-MOND-01";
    renderPackage(initialPkg);
}