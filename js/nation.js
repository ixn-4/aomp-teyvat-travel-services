document.addEventListener("DOMContentLoaded", () => {
    const livePackages = readLivePackages();
    const carouselApi = initFeaturedItinerariesCarousel();
    initNationPackageSwitcher(livePackages, carouselApi);
});

function readLivePackages() {
    const dataEl = document.getElementById("nationLivePackages");
    if (!dataEl) return {};

    try {
        const parsed = JSON.parse(dataEl.textContent || "{}");
        if (parsed && typeof parsed === "object" && !Array.isArray(parsed)) {
            return parsed;
        }
    } catch (err) {
        console.error("Failed to parse #nationLivePackages JSON:", err);
    }

    return {};
}

/* =========================================================
   1. FEATURED ITINERARIES CAROUSEL (DYNAMIC SLIDE COUNT)
   ========================================================= */
function initFeaturedItinerariesCarousel() {
    const carousel = document.getElementById("itineraryCarousel");
    const emptyEl = document.getElementById("itineraryEmpty");
    const track = document.getElementById("carouselTrack");
    const dotsContainer = document.getElementById("carouselDots");

    if (!carousel || !track || !dotsContainer) return null;

    let currentIndex = 0;
    let autoPlayTimer = null;
    let observer = null;
    const AUTO_PLAY_MS = 4000;

    function getSlides() {
        return Array.from(track.querySelectorAll(".itinerary-slide"));
    }

    function getDots() {
        return Array.from(dotsContainer.querySelectorAll(".carousel-dot"));
    }

    function setActiveDot(idx) {
        const dots = getDots();
        if (!dots.length) {
            currentIndex = 0;
            return;
        }
        const safeIdx = Math.max(0, Math.min(idx, dots.length - 1));
        currentIndex = safeIdx;
        dots.forEach((dot, i) => dot.classList.toggle("active", i === safeIdx));
    }

    function goToSlide(idx, behavior = "smooth") {
        const slides = getSlides();
        if (!slides.length) return;
        const wrappedIndex = ((idx % slides.length) + slides.length) % slides.length;
        setActiveDot(wrappedIndex);
        track.scrollTo({
            left: slides[wrappedIndex].offsetLeft,
            behavior
        });
    }

    function stopAutoPlay() {
        if (autoPlayTimer) {
            clearInterval(autoPlayTimer);
            autoPlayTimer = null;
        }
    }

    function startAutoPlay() {
        stopAutoPlay();
        if (getSlides().length <= 1) return;
        autoPlayTimer = setInterval(() => {
            if (!document.hidden) goToSlide(currentIndex + 1);
        }, AUTO_PLAY_MS);
    }

    function attachObserver() {
        if (observer) {
            observer.disconnect();
            observer = null;
        }
        const slides = getSlides();
        if (!slides.length) return;

        observer = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        const idx = Number(entry.target.dataset.slide);
                        if (!Number.isNaN(idx)) setActiveDot(idx);
                    }
                });
            },
            { root: track, threshold: 0.6 }
        );

        slides.forEach((slide) => observer.observe(slide));
    }

    dotsContainer.addEventListener("click", (e) => {
        const dot = e.target.closest(".carousel-dot");
        if (!dot) return;
        const idx = Number(dot.dataset.target);
        if (!Number.isNaN(idx)) {
            goToSlide(idx);
            startAutoPlay();
        }
    });

    carousel.addEventListener("mouseenter", stopAutoPlay);
    carousel.addEventListener("mouseleave", startAutoPlay);

    attachObserver();
    if (!carousel.hidden) {
        startAutoPlay();
    }

    return {
        setSlides(items, nationUpper) {
            stopAutoPlay();
            if (observer) {
                observer.disconnect();
                observer = null;
            }

            const list = Array.isArray(items) ? items : [];
            if (!list.length) {
                track.replaceChildren();
                dotsContainer.replaceChildren();
                carousel.hidden = true;
                if (emptyEl) emptyEl.hidden = false;
                currentIndex = 0;
                return;
            }

            carousel.hidden = false;
            if (emptyEl) emptyEl.hidden = true;

            const slideFrag = document.createDocumentFragment();
            const dotFrag = document.createDocumentFragment();

            list.forEach((item, idx) => {
                const slide = document.createElement("div");
                slide.className = "itinerary-slide";
                slide.dataset.slide = String(idx);

                const textWrap = document.createElement("div");
                textWrap.className = "itinerary-text";

                const eyebrow = document.createElement("span");
                eyebrow.className = "itinerary-eyebrow";
                const padded = String(idx + 1).padStart(2, "0");
                eyebrow.textContent = item.eyebrow || `${padded} | YOUR ${nationUpper || ""} JOURNEY`;

                const heading = document.createElement("h3");
                heading.className = "itinerary-heading";
                heading.textContent = item.heading || "";

                const desc = document.createElement("p");
                desc.className = "itinerary-desc";
                desc.textContent = item.desc || "";

                textWrap.append(eyebrow, heading, desc);

                const imgWrap = document.createElement("div");
                imgWrap.className = "itinerary-image";

                const img = document.createElement("img");
                img.src = item.image || "";
                img.alt = item.heading || "";
                imgWrap.appendChild(img);

                slide.append(textWrap, imgWrap);
                slideFrag.appendChild(slide);

                const dot = document.createElement("button");
                dot.type = "button";
                dot.className = idx === 0 ? "carousel-dot active" : "carousel-dot";
                dot.dataset.target = String(idx);
                dot.setAttribute("aria-label", `Slide ${idx + 1}`);
                dotFrag.appendChild(dot);
            });

            track.replaceChildren(slideFrag);
            dotsContainer.replaceChildren(dotFrag);

            track.scrollTo({ left: 0, behavior: "auto" });
            setActiveDot(0);
            attachObserver();
            startAutoPlay();
        }
    };
}

/* =========================================================
   2. NATION PACKAGE SWITCHER LOGIC (DB-DRIVEN)
   ========================================================= */
function renderListWithEmpty(listEl, emptyEl, countEl, items) {
    const list = Array.isArray(items) ? items : [];

    if (countEl) {
        countEl.textContent = list.length + (list.length === 1 ? " item" : " items");
    }

    if (!listEl) return;

    if (!list.length) {
        listEl.replaceChildren();
        listEl.hidden = true;
        if (emptyEl) emptyEl.hidden = false;
        return;
    }

    const fragment = document.createDocumentFragment();
    list.forEach((item) => {
        const li = document.createElement("li");
        li.textContent = String(item);
        fragment.appendChild(li);
    });

    listEl.replaceChildren(fragment);
    listEl.hidden = false;
    if (emptyEl) emptyEl.hidden = true;
}

function initNationPackageSwitcher(livePackages, carouselApi) {
    const grid = document.querySelector(".package-selection-grid");
    const cards = document.querySelectorAll(".selection-card");
    if (!grid || !cards.length) return;

    const parentContainer = grid.parentElement;
    let shell = parentContainer.querySelector(".package-carousel-shell");
    let prevBtn;
    let nextBtn;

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

    const includedList = document.getElementById("includedList");
    const includedEmpty = document.getElementById("includedEmpty");
    const includedCount = document.getElementById("includedCount");
    const notIncludedList = document.getElementById("notIncludedList");
    const notIncludedEmpty = document.getElementById("notIncludedEmpty");
    const notIncludedCount = document.getElementById("notIncludedCount");

    const guideVibe = document.getElementById("guideVibe");
    const guideWardrobe = document.getElementById("guideWardrobe");
    const guideChecklist = document.getElementById("guideChecklist");
    const guideChecklistEmpty = document.getElementById("guideChecklistEmpty");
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
        if (!cardWidth || !grid.clientWidth) return;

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

    function renderPackage(rawPkgId, options = {}) {
        const pkgId = String(rawPkgId ?? "").trim();
        if (!pkgId || !Object.prototype.hasOwnProperty.call(livePackages, pkgId)) {
            clearSelection();
            return;
        }

        const pkg = livePackages[pkgId];
        document.body.classList.add("package-selected");

        if (overviewDesc) overviewDesc.textContent = pkg.overviewDesc || pkg.title || "";
        if (overviewDuration) overviewDuration.textContent = pkg.duration || "";
        if (overviewPrice) overviewPrice.textContent = pkg.priceText || "";
        if (overviewImage) {
            overviewImage.src = pkg.overviewImage || "";
            overviewImage.alt = (pkg.title || "Package") + " Overview";
        }
        if (overviewInquireBtn) {
            overviewInquireBtn.href = pkg.inquireUrl || ("client/package-inquiry.php?package_id=" + encodeURIComponent(pkgId));
        }

        if (carouselApi) {
            carouselApi.setSlides(pkg.itineraries || [], pkg.nationUpper || "");
        }

        renderListWithEmpty(includedList, includedEmpty, includedCount, pkg.included);
        renderListWithEmpty(notIncludedList, notIncludedEmpty, notIncludedCount, pkg.notIncluded);

        if (pkg.guide) {
            if (guideVibe && pkg.guide.vibe) guideVibe.textContent = pkg.guide.vibe;
            if (guideWardrobe && pkg.guide.wardrobe) guideWardrobe.textContent = pkg.guide.wardrobe;
            renderListWithEmpty(guideChecklist, guideChecklistEmpty, null, pkg.guide.checklist);
            if (guideReminder && pkg.guide.reminder) guideReminder.textContent = pkg.guide.reminder;
        }

        grid.querySelectorAll(".selection-card").forEach((card) => {
            card.classList.toggle("active", card.dataset.package === pkgId);
        });

        applySelectionLayout(true);

        const url = new URL(window.location);
        url.searchParams.delete("package_id");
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

    grid.addEventListener("click", (e) => {
        const btn = e.target.closest(".selection-btn");
        if (!btn) return;
        e.preventDefault();
        renderPackage(btn.dataset.package, { scrollToOverview: true });
    });

    const url = new URL(window.location);
    const initialPkgId = url.searchParams.get("package") || url.searchParams.get("package_id");
    if (initialPkgId && Object.prototype.hasOwnProperty.call(livePackages, initialPkgId)) {
        renderPackage(initialPkgId, { scrollToOverview: false });
    } else {
        if (url.searchParams.has("package") || url.searchParams.has("package_id")) {
            url.searchParams.delete("package");
            url.searchParams.delete("package_id");
            history.replaceState({}, "", url);
        }
        clearSelection();
    }
}