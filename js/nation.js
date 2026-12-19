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
   2. SHARED PACKAGE DETAILS
   ========================================================= */
const COMMON_NOT_INCLUDED = [
    "Round Trip Airfare",
    "Other meals and personal expenses",
    "Hotel security deposits",
    "Optional tours",
    "Other expenses not listed in inclusions"
];

const REMINDER_TEXT = "Our travel agency provides essential information on what to bring and what to expect throughout your journey. However, we also encourage travelers to prepare for unexpected situations by taking the necessary precautions and prioritizing their safety. At Teyvat Travel Services, your safety and well-being are just as important to us as they are to you!";

/* =========================================================
   3. NATION PACKAGE SWITCHER DATA (ALL 21 PACKAGES)
   ========================================================= */
const NATION_PACKAGES = {
    /* ================= MONDSTADT ================= */
    "PKG-MOND-01": {
        id: "PKG-MOND-01",
        nation: "Mondstadt",
        title: "Breezes of Faith and Freedom",
        duration: "3 DAYS / 2 NIGHTS",
        price: "Php 11,500",
        overviewImage: "assets/images/Cider_Lake.png",
        overviewDesc: "Unwind by the gentle shores of Cider Lake before strolling beneath the ancient, rustling branches of Vennessa's tree at Windrise. Conclude your journey in the city center to marvel at the soaring arches and timeless hymns inside the grand Cathedral of Mondstadt.",
        included: [
            "3 Days and 2 Nights Hotel Accommodation",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: COMMON_NOT_INCLUDED,
        itineraries: [
            {
                eyebrow: "01 | YOUR MONDSTADT JOURNEY",
                heading: "Cider Lake",
                desc: "A pristine freshwater lake with a vast, crystal-clear surface that has remained unchanged for countless years. Its waters are so clear that the lakebed can be seen beneath the surface, while its cool and refreshing taste provides the perfect source for Mondstadt's renowned ciders and wines. Today, Cider Lake stands as one of the most recognizable symbols of Mondstadt.",
                image: "assets/images/Cider_Lake.png"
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
                image: "assets/images/Favonius_Cathedral_Exterior.png"
            }
        ],
        guide: {
            vibe: "Welcome to Mondstadt, where you will experience breezy days, rolling hills, and a relaxing countryside atmosphere—perfect for leisurely walks and peaceful picnics. Take your time to unwind and admire your surroundings while remaining mindful of your safety. From the gentle breeze to the lush greenery, every little detail can leave a lasting memory and bring comfort and joy to your heart!",
            wardrobe: "When preparing your wardrobe, we highly recommend packing light layers and a trusty windbreaker to comfortably handle the constant Anemo breezes near Cider Lake and Windrise. You will also want to bring comfortable, flat walking shoes for climbing the endless flights of stairs leading up to the grand Cathedral, along with a picnic blanket, your Wind Glider license, and a reusable water bottle.",
            checklist: [
                "Water bottle", "Walking shoes", "Personal medications", "Picnic blanket",
                "Light layers", "Foods and Beverages", "Windbreaker", "Wind Glider license"
            ],
            reminder: REMINDER_TEXT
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
        notIncluded: COMMON_NOT_INCLUDED,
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
            reminder: REMINDER_TEXT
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
        notIncluded: COMMON_NOT_INCLUDED,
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
                image: "assets/images/Decarabian's_Tower.png"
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
            reminder: REMINDER_TEXT
        }
    },

    /* ================= LIYUE ================= */
    "PKG-LIYU-01": {
        id: "PKG-LIYU-01",
        nation: "Liyue",
        title: "Reeds of Dihua and Subterranean Wonders",
        duration: "3 DAYS / 2 NIGHTS",
        price: "Php 12,800",
        overviewImage: "assets/images/Liyue_Harbor.png",
        overviewDesc: "Discover the trade power and street delicacies nestled within Liyue Harbor before wandering through the silver reeds and tranquil waters of Dihua Marsh. Finish with an escorted descent toward the rugged, mineral-veined depths and luminescent cliffs of The Chasm.",
        included: [
            "3 Days and 2 Nights Hotel Accommodation at Wangshu Inn",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: COMMON_NOT_INCLUDED,
        itineraries: [
            {
                eyebrow: "01 | YOUR LIYUE JOURNEY",
                heading: "Liyue Harbor",
                desc: "Discover the trade power and street delicacies nestled within Liyue Harbor, where merchant ships, lantern-lit streets, and centuries of commerce meet.",
                image: "assets/images/Liyue_Harbor.png"
            },
            {
                eyebrow: "02 | YOUR LIYUE JOURNEY",
                heading: "Dihua Marsh",
                desc: "Wander through the silver reeds and tranquil waters of Dihua Marsh, a quiet wetland stop that balances the bustle of the harbor.",
                image: "assets/images/Dihua_Marsh.png"
            },
            {
                eyebrow: "03 | YOUR LIYUE JOURNEY",
                heading: "The Chasm",
                desc: "Finish with an escorted descent toward the rugged, mineral-veined depths and luminescent cliffs of The Chasm, one of Liyue's most dramatic mining landscapes.",
                image: "assets/images/The_Chasm.png"
            }
        ],
        guide: {
            vibe: "Liyue blends bustling harbor commerce with quiet wetlands and mineral-rich caverns. Expect lively markets, long views across reed beds, and dramatic cliff scenery.",
            wardrobe: "Pack light layers, comfortable walking shoes for harbor streets and marsh paths, sun protection, and a light jacket for the cooler air near The Chasm.",
            checklist: [
                "Water bottle", "Walking shoes", "Sun protection", "Light jacket",
                "Camera", "Personal medications", "Cash for markets", "Reusable bag"
            ],
            reminder: REMINDER_TEXT
        }
    },

    "PKG-LIYU-02": {
        id: "PKG-LIYU-02",
        nation: "Liyue",
        title: "Mist-Veiled Valleys and Celestial Abodes",
        duration: "5 DAYS / 4 NIGHTS",
        price: "Php 22,500",
        overviewImage: "assets/images/Mt._Aocang.png",
        overviewDesc: "Immerse yourself in the bustling docks, glowing street lanterns, and rich history of Liyue Harbor. Journey into the clouds to visit Cloud Retainer's tranquil mountaintop retreat at Mt. Aocang, then traverse the misty, tea-scented hills of Chenyu Vale.",
        included: [
            "5 Days and 4 Nights Hotel Accommodation at Wangshu Inn",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: COMMON_NOT_INCLUDED,
        itineraries: [
            {
                eyebrow: "01 | YOUR LIYUE JOURNEY",
                heading: "Liyue Harbor",
                desc: "Immerse yourself in the bustling docks, glowing street lanterns, and rich history of Liyue Harbor before heading into the mountains.",
                image: "assets/images/Liyue_Harbor.png"
            },
            {
                eyebrow: "02 | YOUR LIYUE JOURNEY",
                heading: "Mt. Aocang",
                desc: "Journey into the clouds to visit Cloud Retainer's tranquil mountaintop retreat at Mt. Aocang, surrounded by still waters and high mountain air.",
                image: "assets/images/Mt._Aocang.png"
            },
            {
                eyebrow: "03 | YOUR LIYUE JOURNEY",
                heading: "Chenyu Vale",
                desc: "Traverse the misty, tea-scented hills of Chenyu Vale, where quiet paths and green terraces offer a slower pace than the harbor.",
                image: "assets/images/Chenyu_Vale.png"
            }
        ],
        guide: {
            vibe: "A balance of harbor energy and misty mountain calm. Expect lantern-lit streets, high mountain views, and tea-scented hills.",
            wardrobe: "Bring light layers for the harbor, a warm outer layer for Mt. Aocang, comfortable walking shoes for mountain paths, and rain protection for Chenyu Vale.",
            checklist: [
                "Water bottle", "Walking shoes", "Warm layer", "Rain jacket",
                "Camera", "Personal medications", "Sun protection", "Reusable bag"
            ],
            reminder: REMINDER_TEXT
        }
    },

    "PKG-LIYU-03": {
        id: "PKG-LIYU-03",
        nation: "Liyue",
        title: "Seals of the Dragon and Sacred Waters",
        duration: "7 DAYS / 6 NIGHTS",
        price: "Php 34,900",
        overviewImage: "assets/images/Carp's_Rest.png",
        overviewDesc: "Begin along the bustling pavilion wharves of Liyue Harbor before venturing out into Nantianmen to behold the towering grandeur of the Dragon-Queller tree. Complete the spiritual circuit within the sacred, ethereal waters and cascading falls of Carp's Rest.",
        included: [
            "7 Days and 6 Nights Hotel Accommodation at Wangshu Inn",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: COMMON_NOT_INCLUDED,
        itineraries: [
            {
                eyebrow: "01 | YOUR LIYUE JOURNEY",
                heading: "Liyue Harbor",
                desc: "Begin along the bustling pavilion wharves of Liyue Harbor, where trade, food, and lantern light set the tone for the journey.",
                image: "assets/images/Liyue_Harbor.png"
            },
            {
                eyebrow: "02 | YOUR LIYUE JOURNEY",
                heading: "Dragon-Queller",
                desc: "Venture into Nantianmen to behold the towering grandeur of the Dragon-Queller tree, a landmark tied to Liyue's oldest legends.",
                image: "assets/images/Dragon-Queller.png"
            },
            {
                eyebrow: "03 | YOUR LIYUE JOURNEY",
                heading: "Carp's Rest",
                desc: "Complete the spiritual circuit within the sacred, ethereal waters and cascading falls of Carp's Rest, a quiet close to a long journey.",
                image: "assets/images/Carp's_Rest.png"
            }
        ],
        guide: {
            vibe: "A longer, more contemplative route through Liyue's harbors, sacred trees, and quiet waters. Best for travelers who enjoy lore, landscapes, and slower days.",
            wardrobe: "Pack comfortable walking shoes, light layers, rain protection for waterfall areas, and a warm outer layer for mountain evenings.",
            checklist: [
                "Water bottle", "Walking shoes", "Light layers", "Rain jacket",
                "Camera", "Personal medications", "Sun protection", "Reusable bag"
            ],
            reminder: REMINDER_TEXT
        }
    },

    /* ================= INAZUMA ================= */
    "PKG-INAZ-01": {
        id: "PKG-INAZ-01",
        nation: "Inazuma",
        title: "Shrine Whispers and Sunlit Shoals",
        duration: "3 DAYS / 2 NIGHTS",
        price: "Php 12,000",
        overviewImage: "assets/images/Narukami_Island.png",
        overviewDesc: "Receive sacred fortune slips at Narukami Island Grand Shrine before stepping into the magical, blue-lit gloom of Chinju Forest alongside playful bake-danuki. Emerge onto the expansive, wave-washed tides of Nazuchi Beach framed by ancient shipwrecks and blooming dendrobiums.",
        included: [
            "3 Days and 2 Nights Hotel Accommodation in Inazuma City",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: COMMON_NOT_INCLUDED,
        itineraries: [
            {
                eyebrow: "01 | YOUR INAZUMA JOURNEY",
                heading: "Narukami Island Grand Shrine",
                desc: "Receive sacred fortune slips at Narukami Island Grand Shrine, surrounded by sakura trees and quiet mountain paths.",
                image: "assets/images/Narukami_Island.png"
            },
            {
                eyebrow: "02 | YOUR INAZUMA JOURNEY",
                heading: "Chinju Forest",
                desc: "Step into the magical, blue-lit gloom of Chinju Forest alongside playful bake-danuki and old stone lanterns.",
                image: "assets/images/Chinju_Forest.png"
            },
            {
                eyebrow: "03 | YOUR INAZUMA JOURNEY",
                heading: "Nazuchi Beach",
                desc: "Emerge onto the expansive, wave-washed tides of Nazuchi Beach, framed by ancient shipwrecks and blooming dendrobiums.",
                image: "assets/images/Nazuchi_Beach.png"
            }
        ],
        guide: {
            vibe: "Inazuma's shrine paths and forest trails are quiet and atmospheric, with a dramatic finish along the coast. Expect sacred sites, shaded woods, and open sea views.",
            wardrobe: "Pack comfortable walking shoes for shrine steps and forest paths, light layers, sun protection for the beach, and a light rain jacket.",
            checklist: [
                "Water bottle", "Walking shoes", "Light layers", "Sun protection",
                "Camera", "Personal medications", "Rain jacket", "Reusable bag"
            ],
            reminder: REMINDER_TEXT
        }
    },

    "PKG-INAZ-02": {
        id: "PKG-INAZ-02",
        nation: "Inazuma",
        title: "Docks of Trade to the Sovereign's Keep",
        duration: "5 DAYS / 4 NIGHTS",
        price: "Php 21,500",
        overviewImage: "assets/images/Ritou_Trading_Port.png",
        overviewDesc: "Ascend the winding stone stairs under falling sakura blossoms toward Narukami Island's Grand Shrine. Explore the vibrant international merchant lanes of Ritou Trading Port before witnessing the imposing, thunder-crested sovereignty of Tenshukaku.",
        included: [
            "5 Days and 4 Nights Hotel Accommodation in Inazuma City",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: COMMON_NOT_INCLUDED,
        itineraries: [
            {
                eyebrow: "01 | YOUR INAZUMA JOURNEY",
                heading: "Narukami Island Grand Shrine",
                desc: "Ascend the winding stone stairs under falling sakura blossoms toward Narukami Island's Grand Shrine.",
                image: "assets/images/Narukami_Island.png"
            },
            {
                eyebrow: "02 | YOUR INAZUMA JOURNEY",
                heading: "Ritou Trading Port",
                desc: "Explore the vibrant international merchant lanes of Ritou Trading Port, where goods and travelers from across Teyvat arrive.",
                image: "assets/images/Ritou_Trading_Port.png"
            },
            {
                eyebrow: "03 | YOUR INAZUMA JOURNEY",
                heading: "Tenshukaku",
                desc: "Witness the imposing, thunder-crested sovereignty of Tenshukaku, the seat of the Shogun and the symbolic heart of Inazuma.",
                image: "assets/images/Tenshukaku.png"
            }
        ],
        guide: {
            vibe: "A route through Inazuma's sacred and political landmarks, from shrine stairs and merchant lanes to the towering seat of the Shogun.",
            wardrobe: "Pack comfortable walking shoes for long stair climbs, light layers, rain protection for sudden Inazuma showers, and a camera for city views.",
            checklist: [
                "Water bottle", "Walking shoes", "Light layers", "Rain jacket",
                "Camera", "Personal medications", "Sun protection", "Reusable bag"
            ],
            reminder: REMINDER_TEXT
        }
    },

    "PKG-INAZ-03": {
        id: "PKG-INAZ-03",
        nation: "Inazuma",
        title: "Stormlit Isle to Coral Abyssal Waters",
        duration: "7 DAYS / 6 NIGHTS",
        price: "Php 37,500",
        overviewImage: "assets/images/Seirai_Island.png",
        overviewDesc: "Explore the storm-torn remnants and floating relics scattered across the crackling expanse of Seirai Island. Journey past the historic, shrine-tended lanes of Konda Village toward the radiant, pastel pearl architecture of Watatsumi's Sangonomiya Shrine.",
        included: [
            "7 Days and 6 Nights Hotel Accommodation in Inazuma City",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: COMMON_NOT_INCLUDED,
        itineraries: [
            {
                eyebrow: "01 | YOUR INAZUMA JOURNEY",
                heading: "Seirai Island",
                desc: "Explore the storm-torn remnants and floating relics scattered across the crackling expanse of Seirai Island.",
                image: "assets/images/Seirai_Island.png"
            },
            {
                eyebrow: "02 | YOUR INAZUMA JOURNEY",
                heading: "Sangonomiya Shrine",
                desc: "Reach the radiant, pastel pearl architecture of Watatsumi's Sangonomiya Shrine, a calm counterpoint to the stormlit isle.",
                image: "assets/images/Sangonomiya_Shrine.png"
            },
            {
                eyebrow: "03 | YOUR INAZUMA JOURNEY",
                heading: "Konda Village",
                desc: "Journey past the historic, shrine-tended lanes of Konda Village, where daily life and old customs still sit side by side.",
                image: "assets/images/Konda_Village.png"
            }
        ],
        guide: {
            vibe: "A longer, more adventurous Inazuma route through storm-battered shores, coral-colored waters, and quiet village lanes.",
            wardrobe: "Pack sturdy walking shoes, rain protection for Seirai's volatile weather, light layers for island evenings, and sun protection for open water views.",
            checklist: [
                "Water bottle", "Sturdy shoes", "Rain jacket", "Light layers",
                "Camera", "Personal medications", "Sun protection", "Reusable bag"
            ],
            reminder: REMINDER_TEXT
        }
    },

    /* ================= SUMERU ================= */
    "PKG-SUME-01": {
        id: "PKG-SUME-01",
        nation: "Sumeru",
        title: "Canopy City to Border Outpost",
        duration: "3 DAYS / 2 NIGHTS",
        price: "Php 11,800",
        overviewImage: "assets/images/Sumeru_City.png",
        overviewDesc: "Navigate the sweeping botanical terraces, lively bazaars, and intellectual halls of Sumeru City. Wander beneath the colossal leaves and tranquil treehouses of Gandharva Ville before arriving at the sturdy desert gateway of Caravan Ribat.",
        included: [
            "3 Days and 2 Nights Hotel Accommodation at Shapur Hotel",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: COMMON_NOT_INCLUDED,
        itineraries: [
            {
                eyebrow: "01 | YOUR SUMERU JOURNEY",
                heading: "Sumeru City",
                desc: "Navigate the sweeping botanical terraces, lively bazaars, and intellectual halls of Sumeru City, where knowledge and greenery grow together.",
                image: "assets/images/Sumeru_City.png"
            },
            {
                eyebrow: "02 | YOUR SUMERU JOURNEY",
                heading: "Gandharva Ville",
                desc: "Wander beneath the colossal leaves and tranquil treehouses of Gandharva Ville, a quieter forest settlement on the edge of the city.",
                image: "assets/images/Gandharva_Ville.png"
            },
            {
                eyebrow: "03 | YOUR SUMERU JOURNEY",
                heading: "Caravan Ribat",
                desc: "Arrive at the sturdy desert gateway of Caravan Ribat, where forest roads meet the edge of the desert.",
                image: "assets/images/Caravan_Ribat.png"
            }
        ],
        guide: {
            vibe: "Sumeru City and Gandharva Ville are lush and lively, while Caravan Ribat marks the transition into drier border country. Expect green terraces, forest paths, and a gateway atmosphere.",
            wardrobe: "Pack light layers, comfortable walking shoes, sun protection for the border, and a light rain jacket for forest areas.",
            checklist: [
                "Water bottle", "Walking shoes", "Light layers", "Sun protection",
                "Camera", "Personal medications", "Rain jacket", "Reusable bag"
            ],
            reminder: REMINDER_TEXT
        }
    },

    "PKG-SUME-02": {
        id: "PKG-SUME-02",
        nation: "Sumeru",
        title: "Scholarly Heights and Varuna's Downpour",
        duration: "5 DAYS / 4 NIGHTS",
        price: "Php 26,000",
        overviewImage: "assets/images/Apam_Woods.png",
        overviewDesc: "Admire the vibrant urban foliage of Sumeru City before ascending to the tranquil, domed heights of the Sanctuary of Surasthana. Venture deep beneath the mist-laden, glowing tree canopies of Apam Woods where ancient rain mechanisms hum with life.",
        included: [
            "5 Days and 4 Nights Hotel Accommodation at Shapur Hotel",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: COMMON_NOT_INCLUDED,
        itineraries: [
            {
                eyebrow: "01 | YOUR SUMERU JOURNEY",
                heading: "Sumeru City",
                desc: "Admire the vibrant urban foliage of Sumeru City before heading toward the city's higher, quieter spaces.",
                image: "assets/images/Sumeru_City.png"
            },
            {
                eyebrow: "02 | YOUR SUMERU JOURNEY",
                heading: "Sanctuary of Surasthana",
                desc: "Ascend to the tranquil, domed heights of the Sanctuary of Surasthana, a calm and elevated stop above the city.",
                image: "assets/images/Sanctuary_of_Surasthana.png"
            },
            {
                eyebrow: "03 | YOUR SUMERU JOURNEY",
                heading: "Apam Woods",
                desc: "Venture deep beneath the mist-laden, glowing tree canopies of Apam Woods, where ancient rain mechanisms hum with life.",
                image: "assets/images/Apam_Woods.png"
            }
        ],
        guide: {
            vibe: "A scholarly and misty route through Sumeru's city heights and rain-fed forest canopies. Expect humid forest air and quiet, contemplative stops.",
            wardrobe: "Pack light, breathable layers, comfortable walking shoes, rain protection for Apam Woods, and a camera for canopy views.",
            checklist: [
                "Water bottle", "Walking shoes", "Light layers", "Rain jacket",
                "Camera", "Personal medications", "Insect repellent", "Reusable bag"
            ],
            reminder: REMINDER_TEXT
        }
    },

    "PKG-SUME-03": {
        id: "PKG-SUME-03",
        nation: "Sumeru",
        title: "Sacred Gardens to the Timeless Sands",
        duration: "7 DAYS / 6 NIGHTS",
        price: "Php 39,500",
        overviewImage: "assets/images/Pardis_Dhyai.png",
        overviewDesc: "Discover the cosmopolitan splendor of Sumeru City before finding quiet contemplation amid the ornate glasshouses of Pardis Dhyai. Journey beyond the shifting golden desert dunes to behold the suspended, crystal-water marvel of the Eternal Oasis.",
        included: [
            "7 Days and 6 Nights Hotel Accommodation at Shapur Hotel",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: COMMON_NOT_INCLUDED,
        itineraries: [
            {
                eyebrow: "01 | YOUR SUMERU JOURNEY",
                heading: "Sumeru City",
                desc: "Discover the cosmopolitan splendor of Sumeru City, where bazaars, terraces, and scholarly halls set the stage for the journey.",
                image: "assets/images/Sumeru_City.png"
            },
            {
                eyebrow: "02 | YOUR SUMERU JOURNEY",
                heading: "Pardis Dhyai",
                desc: "Find quiet contemplation amid the ornate glasshouses and gardens of Pardis Dhyai, a calm green retreat before the desert.",
                image: "assets/images/Pardis_Dhyai.png"
            },
            {
                eyebrow: "03 | YOUR SUMERU JOURNEY",
                heading: "Eternal Oasis",
                desc: "Journey beyond the shifting golden desert dunes to behold the suspended, crystal-water marvel of the Eternal Oasis.",
                image: "assets/images/Eternal_Oasis.png"
            }
        ],
        guide: {
            vibe: "A long route from Sumeru's lush city and glasshouses into deep desert dunes and the surreal calm of the Eternal Oasis.",
            wardrobe: "Pack breathable layers, sun protection and a scarf for desert travel, warm layers for desert nights, and sturdy shoes for sand and stone paths.",
            checklist: [
                "Water bottle", "Sturdy shoes", "Sun protection", "Scarf",
                "Warm layer", "Camera", "Personal medications", "Reusable bag"
            ],
            reminder: REMINDER_TEXT
        }
    },

    /* ================= FONTAINE ================= */
    "PKG-FONT-01": {
        id: "PKG-FONT-01",
        nation: "Fontaine",
        title: "Sunken Castles and Weeping Willows",
        duration: "3 DAYS / 2 NIGHTS",
        price: "Php 11,800",
        overviewImage: "assets/images/Annapausis.png",
        overviewDesc: "Dive into the submerged, dream-like corridors and fairy-tale remnants of Annapausis. Unearth the buried imperial legacy and marble colonnades of Caesareum Palace before roaming the mist-draped shores and weeping willows of Erinnyes Forest.",
        included: [
            "3 Days and 2 Nights Hotel Accommodation at Hotel Bouffes d'ete, Court of Fontaine",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: COMMON_NOT_INCLUDED,
        itineraries: [
            {
                eyebrow: "01 | YOUR FONTAINE JOURNEY",
                heading: "Annapausis",
                desc: "Dive into the submerged, dream-like corridors and fairy-tale remnants of Annapausis, a quiet and otherworldly start to the journey.",
                image: "assets/images/Annapausis.png"
            },
            {
                eyebrow: "02 | YOUR FONTAINE JOURNEY",
                heading: "Caesareum Palace",
                desc: "Unearth the buried imperial legacy and marble colonnades of Caesareum Palace, a monument to Fontaine's older, submerged history.",
                image: "assets/images/Caesareum_Palace.png"
            },
            {
                eyebrow: "03 | YOUR FONTAINE JOURNEY",
                heading: "Erinnyes Forest",
                desc: "Roam the mist-draped shores and weeping willows of Erinnyes Forest, where quiet paths and old legends surround the waters.",
                image: "assets/images/Erinnyes_Forest.png"
            }
        ],
        guide: {
            vibe: "A mysterious, water-focused route through Fontaine's submerged ruins and misty forest shores. Expect dreamlike interiors and quiet waterside paths.",
            wardrobe: "Pack a swimsuit, waterproof outerwear, comfortable walking shoes, and a light jacket for misty evenings.",
            checklist: [
                "Swimsuit", "Waterproof outerwear", "Walking shoes", "Light jacket",
                "Camera", "Personal medications", "Water bottle", "Reusable bag"
            ],
            reminder: REMINDER_TEXT
        }
    },

    "PKG-FONT-02": {
        id: "PKG-FONT-02",
        nation: "Fontaine",
        title: "Subterranean Crystals and Operatic Heights",
        duration: "5 DAYS / 4 NIGHTS",
        price: "Php 24,000",
        overviewImage: "assets/images/Opera_Epiclese.png",
        overviewDesc: "Explore the glowing, cavernous depths and raw industrial wonder of the Geode Mine Shaft. Dress for an evening of unmatched drama, melody, and judgment at the Opera Epiclese, followed by a visit to the ethereal sunlit waters of the Real Annapausis.",
        included: [
            "5 Days and 4 Nights Hotel Accommodation at Hotel Bouffes d'ete, Court of Fontaine",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: COMMON_NOT_INCLUDED,
        itineraries: [
            {
                eyebrow: "01 | YOUR FONTAINE JOURNEY",
                heading: "Geode Mine Shaft",
                desc: "Explore the glowing, cavernous depths and raw industrial wonder of the Geode Mine Shaft, where light and machinery meet underground.",
                image: "assets/images/Geode_Mine_Shaft.png"
            },
            {
                eyebrow: "02 | YOUR FONTAINE JOURNEY",
                heading: "Opera Epiclese",
                desc: "Dress for an evening of unmatched drama, melody, and judgment at the Opera Epiclese, the grand stage at the heart of Fontaine's legal and artistic life.",
                image: "assets/images/Opera_Epiclese.png"
            },
            {
                eyebrow: "03 | YOUR FONTAINE JOURNEY",
                heading: "Real Annapausis",
                desc: "Visit the ethereal sunlit waters of the Real Annapausis, a quieter counterpoint to the submerged ruins that share its name.",
                image: "assets/images/The_Real_Annapausis.png"
            }
        ],
        guide: {
            vibe: "A blend of underground industry and operatic grandeur. Expect dramatic interiors, glowing mineral caverns, and evenings of high-court pageantry.",
            wardrobe: "Bring a smart evening outfit for the Opera Epiclese, warm layers for the Geode Mine Shaft, comfortable shoes for walking between venues, and a camera for cavern views.",
            checklist: [
                "Evening outfit", "Warm layers", "Comfortable shoes", "Camera",
                "Water bottle", "Personal medications", "Light jacket", "Reusable bag"
            ],
            reminder: REMINDER_TEXT
        }
    },

    "PKG-FONT-03": {
        id: "PKG-FONT-03",
        nation: "Fontaine",
        title: "Primordial Vistas and Abyssal Remains",
        duration: "7 DAYS / 6 NIGHTS",
        price: "Php 31,000",
        overviewImage: "assets/images/Merusea_Village.png",
        overviewDesc: "Witness the cosmic, reality-bending marvels sealed within the Genesis of a Certain Micro-Universe. Meet gentle Melusines inside the pastel-hued, subterranean haven of Merusea Village before gazing upon the colossal, fossilized horn-peaks of the Elynas Skull.",
        included: [
            "7 Days and 6 Nights Hotel Accommodation at Hotel Bouffes d'ete, Court of Fontaine",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: COMMON_NOT_INCLUDED,
        itineraries: [
            {
                eyebrow: "01 | YOUR FONTAINE JOURNEY",
                heading: "Genesis of a Certain Micro-Universe",
                desc: "Witness the cosmic, reality-bending marvels sealed within the Genesis of a Certain Micro-Universe, one of Fontaine's most surreal sites.",
                image: "assets/images/Genesis_of_a_Certain_Micro-Universe.png"
            },
            {
                eyebrow: "02 | YOUR FONTAINE JOURNEY",
                heading: "Merusea Village",
                desc: "Meet gentle Melusines inside the pastel-hued, subterranean haven of Merusea Village and see a softer side of Fontaine's underwater world.",
                image: "assets/images/Merusea_Village.png"
            },
            {
                eyebrow: "03 | YOUR FONTAINE JOURNEY",
                heading: "Elynas Skull",
                desc: "Gaze upon the colossal, fossilized horn-peaks of the Elynas Skull, a landmark that reminds travelers of the scale of Fontaine's oldest mysteries.",
                image: "assets/images/Elynas_Skull.png"
            }
        ],
        guide: {
            vibe: "A deeper, stranger journey through Fontaine's underwater and primordial wonders. Best for travelers who enjoy exploration, odd landscapes, and quiet, curious places.",
            wardrobe: "Pack a swimsuit, waterproof outerwear, comfortable walking shoes, and a good camera. Bring layers for subterranean areas and sun protection for surface travel between sites.",
            checklist: [
                "Swimsuit", "Waterproof outerwear", "Comfortable shoes", "Camera",
                "Water bottle", "Personal medications", "Light layers", "Reusable bag"
            ],
            reminder: REMINDER_TEXT
        }
    },

    /* ================= NATLAN ================= */
    "PKG-NATL-01": {
        id: "PKG-NATL-01",
        nation: "Natlan",
        title: "Roaring Arenas and Canyon Echoes",
        duration: "3 DAYS / 2 NIGHTS",
        price: "Php 12,000",
        overviewImage: "assets/images/Tepeacac_Stadium.png",
        overviewDesc: "Feel the pulse of primal combat, cheers, and sacred braziers at the grand Tepeacac Stadium. Trek through the towering, gem-streaked ravines of Children of the Echoes Canyon before relaxing in the soothing, vaporous waters of the People of the Springs basin.",
        included: [
            "3 Days and 2 Nights Hotel Accommodation at Weary Inn, Stadium of Sacred Flame",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: COMMON_NOT_INCLUDED,
        itineraries: [
            {
                eyebrow: "01 | YOUR NATLAN JOURNEY",
                heading: "Tepeacac Stadium",
                desc: "Feel the pulse of primal combat, cheers, and sacred braziers at the grand Tepeacac Stadium, the heart of Natlan's arena culture.",
                image: "assets/images/Tepeacac_Stadium.png"
            },
            {
                eyebrow: "02 | YOUR NATLAN JOURNEY",
                heading: "Children of the Echoes Canyon",
                desc: "Trek through the towering, gem-streaked ravines of Children of the Echoes Canyon, where the landscape echoes with old stories.",
                image: "assets/images/Children_of_the_Echoes_Canyon.png"
            },
            {
                eyebrow: "03 | YOUR NATLAN JOURNEY",
                heading: "People of the Springs Basin",
                desc: "Relax in the soothing, vaporous waters of the People of the Springs basin after a day of canyon trekking.",
                image: "assets/images/People_of_the_Springs_Basin.png"
            }
        ],
        guide: {
            vibe: "Natlan's arenas, canyons, and hot springs create a high-energy route with moments of relaxation. Expect heat, dramatic rock formations, and lively stadium atmosphere.",
            wardrobe: "Pack breathable layers, sturdy walking shoes for canyon trails, swimwear for the springs, sun protection, and a light jacket for evenings.",
            checklist: [
                "Water bottle", "Sturdy shoes", "Swimwear", "Sun protection",
                "Light jacket", "Camera", "Personal medications", "Reusable bag"
            ],
            reminder: REMINDER_TEXT
        }
    },

    "PKG-NATL-02": {
        id: "PKG-NATL-02",
        nation: "Natlan",
        title: "Turquoise Waters and Jagged Ridge Horizons",
        duration: "5 DAYS / 4 NIGHTS",
        price: "Php 22,000",
        overviewImage: "assets/images/Ameyalco_Waters.png",
        overviewDesc: "Soak in the bubbling, restorative leisure pools across the vibrant Ameyalco Waters. Take in breathtaking highland panoramas across the cliffs of Coatepec Mountain before traversing the rugged, canyon-carved trails of the Tezcatepetonco Range.",
        included: [
            "5 Days and 4 Nights Hotel Accommodation at Weary Inn, Stadium of Sacred Flame",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: COMMON_NOT_INCLUDED,
        itineraries: [
            {
                eyebrow: "01 | YOUR NATLAN JOURNEY",
                heading: "Ameyalco Waters",
                desc: "Soak in the bubbling, restorative leisure pools across the vibrant Ameyalco Waters, a bright and relaxing first stop.",
                image: "assets/images/Ameyalco_Waters.png"
            },
            {
                eyebrow: "02 | YOUR NATLAN JOURNEY",
                heading: "Coatepec Mountain",
                desc: "Take in breathtaking highland panoramas across the cliffs of Coatepec Mountain, where open views stretch across Natlan.",
                image: "assets/images/Coatepec_Mountain.png"
            },
            {
                eyebrow: "03 | YOUR NATLAN JOURNEY",
                heading: "Tezcatepetonco Range",
                desc: "Traverse the rugged, canyon-carved trails of the Tezcatepetonco Range, a dramatic finish for travelers who enjoy highland terrain.",
                image: "assets/images/Tezcatepetonco_Range.png"
            }
        ],
        guide: {
            vibe: "A highland route through hot pools, mountain cliffs, and rugged canyons. Best for travelers who want both relaxation and elevated views.",
            wardrobe: "Pack swimwear, sturdy hiking shoes, breathable layers, sun protection, and a warm layer for highland evenings.",
            checklist: [
                "Water bottle", "Hiking shoes", "Swimwear", "Sun protection",
                "Warm layer", "Camera", "Personal medications", "Reusable bag"
            ],
            reminder: REMINDER_TEXT
        }
    },

    "PKG-NATL-03": {
        id: "PKG-NATL-03",
        nation: "Natlan",
        title: "Megalithic Secrets and the Ancient Sacred Spire",
        duration: "7 DAYS / 6 NIGHTS",
        price: "Php 35,500",
        overviewImage: "assets/images/Land_of_Myriad_Megaliths.png",
        overviewDesc: "Traverse the towering volcanic pillars and forgotten earthen statues across the Land of Myriad Megaliths. Pay homage to ancestral legends at the sacred Pyro Archon Temple before ascending the cloud-capped, ceremonial heights of the Ancient Sacred Mountain.",
        included: [
            "7 Days and 6 Nights Hotel Accommodation at Weary Inn, Stadium of Sacred Flame",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: COMMON_NOT_INCLUDED,
        itineraries: [
            {
                eyebrow: "01 | YOUR NATLAN JOURNEY",
                heading: "Land of Myriad Megaliths",
                desc: "Traverse the towering volcanic pillars and forgotten earthen statues across the Land of Myriad Megaliths, a landscape built on ancient stone.",
                image: "assets/images/Land_of_Myriad_Megaliths.png"
            },
            {
                eyebrow: "02 | YOUR NATLAN JOURNEY",
                heading: "Pyro Archon Temple",
                desc: "Pay homage to ancestral legends at the sacred Pyro Archon Temple, a solemn stop tied to Natlan's oldest traditions.",
                image: "assets/images/Pyro_Archon_Temple.png"
            },
            {
                eyebrow: "03 | YOUR NATLAN JOURNEY",
                heading: "Ancient Sacred Mountain",
                desc: "Ascend the cloud-capped, ceremonial heights of the Ancient Sacred Mountain for a dramatic final view over Natlan.",
                image: "assets/images/Ancient_Sacred_Mountain.png"
            }
        ],
        guide: {
            vibe: "A ceremonial and archaeological route through Natlan's megaliths, temples, and sacred heights. Expect long days, strong sun, and highland air.",
            wardrobe: "Pack sturdy hiking shoes, breathable layers, sun protection, a warm layer for mountain heights, and a camera for wide landscapes.",
            checklist: [
                "Water bottle", "Hiking shoes", "Sun protection", "Warm layer",
                "Camera", "Personal medications", "Light jacket", "Reusable bag"
            ],
            reminder: REMINDER_TEXT
        }
    },

    /* ================= SNEZHNAYA ================= */
    "PKG-SNEZ-01": {
        id: "PKG-SNEZ-01",
        nation: "Snezhnaya",
        title: "Imperial Outskirts and Frozen Bastions",
        duration: "3 DAYS / 2 NIGHTS",
        price: "Php 12,500",
        overviewImage: "assets/images/Zapolyarny_Palace_Outskirts.png",
        overviewDesc: "Behold the silver spires and solemn authority lining the outskirts of the majestic Zapolyarny Palace. Brave the winds whistling through pristine Frost-bound Valleys, and meet hardened sentries stationed within rugged Glacial Outposts.",
        included: [
            "3 Days and 2 Nights Hotel Accommodation in Snezhnograd City",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: COMMON_NOT_INCLUDED,
        itineraries: [
            {
                eyebrow: "01 | YOUR SNEZHNAYA JOURNEY",
                heading: "Zapolyarny Palace Outskirts",
                desc: "Behold the silver spires and solemn authority lining the outskirts of the majestic Zapolyarny Palace.",
                image: "assets/images/Zapolyarny_Palace_Outskirts.png"
            },
            {
                eyebrow: "02 | YOUR SNEZHNAYA JOURNEY",
                heading: "Frost-bound Valleys",
                desc: "Brave the winds whistling through pristine Frost-bound Valleys, where snow and silence define the landscape.",
                image: "assets/images/Frost-bound_Valleys.png"
            },
            {
                eyebrow: "03 | YOUR SNEZHNAYA JOURNEY",
                heading: "Glacial Outposts",
                desc: "Meet hardened sentries stationed within rugged Glacial Outposts, a stark and remote final stop.",
                image: "assets/images/Glacial_Outposts.png"
            }
        ],
        guide: {
            vibe: "A cold, formal route through Snezhnaya's imperial outskirts and frozen valleys. Expect snow, wind, and solemn architecture.",
            wardrobe: "Pack thermal layers, an insulated coat, gloves, sturdy snow boots, and windproof outerwear. Hand warmers and a scarf are strongly recommended.",
            checklist: [
                "Thermal layers", "Insulated coat", "Gloves", "Snow boots",
                "Hand warmers", "Scarf", "Water bottle", "Personal medications"
            ],
            reminder: REMINDER_TEXT
        }
    },

    "PKG-SNEZ-02": {
        id: "PKG-SNEZ-02",
        nation: "Snezhnaya",
        title: "Tundra Wilderness and Sovereign Stages",
        duration: "5 DAYS / 4 NIGHTS",
        price: "Php 22,000",
        overviewImage: "assets/images/Volkodlak_Tundra.png",
        overviewDesc: "Traverse the trackless, wolf-haunted wilderness across the windswept Volkodlak Tundra. Stand before the austere grandeur of the Pale Crown Palace, then enjoy an evening of opera and ballet at the prestigious Korolevskiy Theater.",
        included: [
            "5 Days and 4 Nights Hotel Accommodation in Snezhnograd City",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: COMMON_NOT_INCLUDED,
        itineraries: [
            {
                eyebrow: "01 | YOUR SNEZHNAYA JOURNEY",
                heading: "Volkodlak Tundra",
                desc: "Traverse the trackless, wolf-haunted wilderness across the windswept Volkodlak Tundra, a raw and open landscape.",
                image: "assets/images/Volkodlak_Tundra.png"
            },
            {
                eyebrow: "02 | YOUR SNEZHNAYA JOURNEY",
                heading: "Pale Crown Palace",
                desc: "Stand before the austere grandeur of the Pale Crown Palace, a cold and imposing architectural landmark.",
                image: "assets/images/Pale_Crown_Palace.png"
            },
            {
                eyebrow: "03 | YOUR SNEZHNAYA JOURNEY",
                heading: "Korolevskiy Theater",
                desc: "Enjoy an evening of opera and ballet at the prestigious Korolevskiy Theater, a warm cultural close to a cold journey.",
                image: "assets/images/Korolevskiy_Theater.png"
            }
        ],
        guide: {
            vibe: "A contrast between wild tundra and refined theater. Expect long cold stretches, grand palace architecture, and an evening of formal performance.",
            wardrobe: "Bring thermal layers, a warm coat, snow boots, gloves, and a smart outfit for the Korolevskiy Theater.",
            checklist: [
                "Thermal layers", "Warm coat", "Snow boots", "Gloves",
                "Smart outfit", "Hand warmers", "Water bottle", "Personal medications"
            ],
            reminder: REMINDER_TEXT
        }
    },

    "PKG-SNEZ-03": {
        id: "PKG-SNEZ-03",
        nation: "Snezhnaya",
        title: "Thermal Canyons and Celestial Heights",
        duration: "7 DAYS / 6 NIGHTS",
        price: "Php 34,000",
        overviewImage: "assets/images/Flamefeather_Valley.png",
        overviewDesc: "Marvel at the geothermal geysers and fiery mineral rifts running through Flamefeather Valley. Listen to echoing, crystalline ocean winds deep inside Tidesong Cavern before scaling the snowbound peak of Cloudborne Altar.",
        included: [
            "7 Days and 6 Nights Hotel Accommodation in Snezhnograd City",
            "Daily Hotel Breakfasts",
            "Round Trip Airport Transfer"
        ],
        notIncluded: COMMON_NOT_INCLUDED,
        itineraries: [
            {
                eyebrow: "01 | YOUR SNEZHNAYA JOURNEY",
                heading: "Flamefeather Valley",
                desc: "Marvel at the geothermal geysers and fiery mineral rifts running through Flamefeather Valley, a rare warm pocket in the cold.",
                image: "assets/images/Flamefeather_Valley.png"
            },
            {
                eyebrow: "02 | YOUR SNEZHNAYA JOURNEY",
                heading: "Tidesong Cavern",
                desc: "Listen to echoing, crystalline ocean winds deep inside Tidesong Cavern, where water and stone shape the sound.",
                image: "assets/images/Tidesong_Cavern.png"
            },
            {
                eyebrow: "03 | YOUR SNEZHNAYA JOURNEY",
                heading: "Cloudborne Altar",
                desc: "Scale the snowbound peak of Cloudborne Altar for a high, cold, and dramatic final view.",
                image: "assets/images/Cloudborne_Altar.png"
            }
        ],
        guide: {
            vibe: "A varied Snezhnaya route through geothermal valleys, echoing caverns, and a snowbound peak. Best for travelers who want dramatic terrain and changing conditions.",
            wardrobe: "Pack thermal layers, a waterproof outer shell, sturdy snow boots, gloves, and a warm hat. Bring a camera and hand warmers for the summit.",
            checklist: [
                "Thermal layers", "Waterproof shell", "Snow boots", "Gloves",
                "Warm hat", "Hand warmers", "Camera", "Personal medications"
            ],
            reminder: REMINDER_TEXT
        }
    }
};

/* =========================================================
   4. NATION PACKAGE SWITCHER LOGIC
   ========================================================= */
function initNationPackageSwitcher(carouselApi) {
    const grid = document.querySelector(".package-selection-grid");
    const cards = document.querySelectorAll(".selection-card");
    const buttons = document.querySelectorAll(".selection-btn");
    if (!grid || !cards.length || !buttons.length) return;

    const parentContainer = grid.parentElement;
    let shell = parentContainer.querySelector(".package-carousel-shell");
    let prevBtn, nextBtn;

    if (!shell) {
        shell = document.createElement("div");
        shell.className = "package-carousel-shell";
        parentContainer.insertBefore(shell, grid);
        shell.appendChild(grid);

        prevBtn = document.createElement("button");
        prevBtn.type = "button";
        prevBtn.className = "package-carousel-btn package-carousel-prev";
        prevBtn.setAttribute("aria-label", "Previous packages");
        prevBtn.innerHTML = "&#8249;";

        nextBtn = document.createElement("button");
        nextBtn.type = "button";
        nextBtn.className = "package-carousel-btn package-carousel-next";
        nextBtn.setAttribute("aria-label", "Next packages");
        nextBtn.innerHTML = "&#8250;";

        shell.insertBefore(prevBtn, grid);
        shell.appendChild(nextBtn);
    } else {
        prevBtn = shell.querySelector(".package-carousel-prev");
        nextBtn = shell.querySelector(".package-carousel-next");
    }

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

    const originalCards = Array.from(cards);
    let visibleCount = 3;
    let cloneCount = 3;
    let currentIndex = 0;
    let isTransitioning = false;
    let track = null;

    function getVisibleCount() {
        if (window.innerWidth <= 820) return 1;
        if (window.innerWidth <= 1024) return 2;
        return 3;
    }

    function ensureTrack() {
        if (track) return;
        track = document.createElement("div");
        track.className = "package-carousel-track";

        Array.from(grid.querySelectorAll(".selection-card")).forEach((card) => {
            track.appendChild(card);
        });

        grid.appendChild(track);

        track.addEventListener("transitionend", (e) => {
            if (e.target !== track) return;
            if (e.propertyName !== "transform") return;
            if (!grid.classList.contains("is-carousel")) return;
            isTransitioning = false;

            const totalOriginal = originalCards.length;
            if (currentIndex >= totalOriginal) {
                currentIndex = 0;
                updatePosition(false);
            } else if (currentIndex < 0) {
                currentIndex = totalOriginal - 1;
                updatePosition(false);
            }
        });
    }

    function unwrapTrack() {
        if (!track) return;
        Array.from(track.querySelectorAll(".selection-card")).forEach((card) => {
            grid.appendChild(card);
        });
        track.remove();
        track = null;
    }

    function removeClonesOnly() {
        if (track) {
            track.querySelectorAll(".selection-card.is-clone").forEach((el) => el.remove());
            track.style.transition = "none";
            track.style.transform = "none";
        }
        isTransitioning = false;
    }

    function destroyClones() {
        removeClonesOnly();
        unwrapTrack();
        grid.style.transition = "none";
        grid.style.transform = "none";
        currentIndex = 0;
    }

    function setupClones() {
        ensureTrack();
        removeClonesOnly();

        visibleCount = getVisibleCount();
        cloneCount = visibleCount;

        const headClones = originalCards.slice(-cloneCount).map((card) => {
            const clone = card.cloneNode(true);
            clone.classList.add("is-clone");
            clone.setAttribute("aria-hidden", "true");
            return clone;
        });

        const tailClones = originalCards.slice(0, cloneCount).map((card) => {
            const clone = card.cloneNode(true);
            clone.classList.add("is-clone");
            clone.setAttribute("aria-hidden", "true");
            return clone;
        });

        headClones.forEach((c) => track.insertBefore(c, track.firstChild));
        tailClones.forEach((c) => track.appendChild(c));

        currentIndex = 0;
    }

    function updatePosition(animate) {
        if (!grid.classList.contains("is-carousel")) return;
        if (!track) return;
        const firstCard = track.children[0];
        if (!firstCard) return;

        const cardWidth = firstCard.getBoundingClientRect().width;
        if (!cardWidth) return;
        if (!grid.clientWidth) return;

        const gap = parseFloat(getComputedStyle(track).gap) || 24;
        const offset = (currentIndex + cloneCount) * (cardWidth + gap);

        track.style.transition = animate
            ? "transform 0.45s cubic-bezier(0.25, 0.8, 0.25, 1)"
            : "none";
        track.style.transform = `translateX(-${offset}px)`;
    }

    function moveBy(direction) {
        if (isTransitioning) return;
        isTransitioning = true;
        currentIndex += direction;
        updatePosition(true);
    }

    if (prevBtn && !prevBtn.dataset.bound) {
        prevBtn.dataset.bound = "1";
        prevBtn.addEventListener("click", () => moveBy(-1));
    }
    if (nextBtn && !nextBtn.dataset.bound) {
        nextBtn.dataset.bound = "1";
        nextBtn.addEventListener("click", () => moveBy(1));
    }

    window.addEventListener("resize", () => {
        if (!grid.classList.contains("is-carousel")) return;
        const newVisible = getVisibleCount();
        if (newVisible !== visibleCount) {
            setupClones();
            syncActiveClone();
        } else {
            updatePosition(false);
        }
    });

    function syncActiveClone() {
        const container = track || grid;
        const activeId = container.querySelector(".selection-card.active:not(.is-clone)")?.dataset.package;
        if (!activeId) return;
        const idx = originalCards.findIndex((c) => c.dataset.package === activeId);
        if (idx === -1) return;
        currentIndex = idx;
        updatePosition(false);
    }

    function applySelectionLayout(hasSelection) {
        const isCarousel = hasSelection && originalCards.length > 3;
        grid.classList.toggle("is-carousel", isCarousel);
        shell.classList.toggle("carousel-active", isCarousel);

        if (isCarousel) {
            requestAnimationFrame(() => {
                setupClones();
                syncActiveClone();
                requestAnimationFrame(() => updatePosition(false));
            });
        } else {
            destroyClones();
        }
    }

    function clearSelection() {
        document.body.classList.remove("package-selected");
        grid.querySelectorAll(".selection-card").forEach((card) => card.classList.remove("active"));
        applySelectionLayout(false);
    }

    function renderPackage(pkgId, options = {}) {
        const pkg = NATION_PACKAGES[pkgId];
        if (!pkg) {
            clearSelection();
            return;
        }

        document.body.classList.add("package-selected");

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

        grid.querySelectorAll(".selection-card").forEach((card) => {
            card.classList.toggle("active", card.dataset.package === pkgId);
        });

        applySelectionLayout(true);

        if (carouselApi) carouselApi.reset();

        const url = new URL(window.location);
        url.searchParams.set("package", pkgId);
        history.replaceState({}, "", url);

        if (options.scrollToOverview) {
            requestAnimationFrame(() => {
                const overviewSection = document.getElementById("overview");
                if (overviewSection) {
                    overviewSection.scrollIntoView({
                        behavior: "smooth",
                        block: "start"
                    });
                }
            });
        }
    }

    buttons.forEach((btn) => {
        btn.addEventListener("click", (e) => {
            e.preventDefault();
            renderPackage(btn.dataset.package, { scrollToOverview: true });
        });
    });

    const url = new URL(window.location);
    if (url.searchParams.has("package")) {
        url.searchParams.delete("package");
        history.replaceState({}, "", url);
    }
    clearSelection();
}