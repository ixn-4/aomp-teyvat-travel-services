const PACKAGE_DATA = {
    mondstadt: {
        name: "Mondstadt",
        duration: "3 Days / 2 Nights",
        nights: 2,
        slots: 25,
        pricePerPerson: 12500,
        bannerImage: "../assets/images/mondstadt-trip-image.png",
        itinerary: ["Cider Lake", "Windrise", "Cathedral of Mondstadt"]
    },
    liyue: {
        name: "Liyue",
        duration: "4 Days / 3 Nights",
        nights: 3,
        slots: 20,
        pricePerPerson: 15000,
        bannerImage: "../assets/images/liyue-trip-image.png",
        itinerary: ["Liyue Harbor", "Jueyun Karst", "Guili Plains"]
    },
    inazuma: {
        name: "Inazuma",
        duration: "4 Days / 3 Nights",
        nights: 3,
        slots: 15,
        pricePerPerson: 18000,
        bannerImage: "../assets/images/inazuma-trip-image.png",
        itinerary: ["Inazuma City", "Grand Narukami Shrine", "Ritou"]
    },
    sumeru: {
        name: "Sumeru",
        duration: "3 Days / 2 Nights",
        nights: 2,
        slots: 25,
        pricePerPerson: 12500,
        bannerImage: "../assets/images/sumeru-trip-image.png",
        itinerary: ["Sumeru City", "Gandharva Ville", "Devantaka Mountain"]
    },
    fontaine: {
        name: "Fontaine",
        duration: "3 Days / 2 Nights",
        nights: 2,
        slots: 20,
        pricePerPerson: 12500,
        bannerImage: "../assets/images/fontaine-trip-image.png",
        itinerary: ["Court of Fontaine", "Poisson", "Beryl Region"]
    },
    natlan: {
        name: "Natlan",
        duration: "3 Days / 2 Nights",
        nights: 2,
        slots: 25,
        pricePerPerson: 12500,
        bannerImage: "../assets/images/natlan-trip-image.png",
        itinerary: ["Stadium of the Sacred Flame", "Scions of the Canopy", "People of the Springs"]
    },
    snezhnaya: {
        name: "Snezhnaya",
        duration: "3 Days / 2 Nights",
        nights: 2,
        slots: 20,
        pricePerPerson: 12500,
        bannerImage: "../assets/images/snezhnaya-trip-image.png",
        itinerary: ["Zapolyarny Palace", "Morepesok", "Snezhnaya Winter Promenade"]
    }
};

function formatPhp(amount) {
    return "Php " + Number(amount).toLocaleString("en-US");
}

function shiftDate(dateStr, days) {
    if (!dateStr) return "";
    const [year, month, day] = dateStr.split("-").map(Number);
    const date = new Date(year, month - 1, day);
    date.setDate(date.getDate() + days);

    const yyyy = date.getFullYear();
    const mm = String(date.getMonth() + 1).padStart(2, "0");
    const dd = String(date.getDate()).padStart(2, "0");
    return `${yyyy}-${mm}-${dd}`;
}

function setFieldError(inputId, errorId, message) {
    const inputEl = document.getElementById(inputId);
    const errorEl = document.getElementById(errorId);
    if (!inputEl || !errorEl) return true;

    if (message) {
        inputEl.classList.add("invalid");
        errorEl.textContent = message;
        return false;
    }

    inputEl.classList.remove("invalid");
    errorEl.textContent = "";
    return true;
}

document.addEventListener("DOMContentLoaded", () => {
    // -------------------- 1. GENERAL INQUIRY FORM --------------------
    const generalInquiryForm = document.getElementById("generalInquiryForm");
    if (generalInquiryForm) {
        generalInquiryForm.addEventListener("submit", (e) => {
            e.preventDefault();

            const inquiries = JSON.parse(localStorage.getItem("inquiries")) || [];

            const nextId = inquiries.length > 0
                ? Math.max(...inquiries.map(item => item.id)) + 1
                : 3;

            const fullName = document.getElementById("fullName").value.trim();
            const emailAddress = document.getElementById("emailAddress").value.trim();
            const phoneNumber = document.getElementById("phoneNumber").value.trim();
            const inquiryMessage = document.getElementById("inquiryMessage").value.trim();

            const isNameValid = setFieldError(
                "fullName",
                "fullNameError",
                fullName ? "" : "Full name is required."
            );

            const isEmailValid = setFieldError(
                "emailAddress",
                "emailAddressError",
                !emailAddress
                    ? "Email address is required."
                    : (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailAddress) ? "Enter a valid email address." : "")
            );

            const isPhoneValid = setFieldError(
                "phoneNumber",
                "phoneNumberError",
                phoneNumber && !/^[+\d\s()-]{7,20}$/.test(phoneNumber)
                    ? "Enter a valid phone number."
                    : ""
            );

            const newInquiry = {
                id: nextId,
                name: fullName,
                email: emailAddress,
                phoneNumber: phoneNumber || "",
                message: inquiryMessage,
                status: "pending"
            };

            if (isNameValid && isEmailValid && isPhoneValid) {
                inquiries.push(newInquiry);
                localStorage.setItem("inquiries", JSON.stringify(inquiries));

                alert("Your general inquiry has been submitted. Our travel team will get back to you soon.");
                generalInquiryForm.reset();
            }
        });
    }

    // -------------------- 2. PACKAGE INQUIRY FORM (W/O & W PACKAGE) --------------------
    const pkgForm = document.getElementById("packageInquiryForm");
    if (pkgForm) {
        const pkgSelect = document.getElementById("pkgSelect");
        const travelerCountDisplay = document.getElementById("travelerCountDisplay");
        const numTravelersInput = document.getElementById("numTravelers");
        const decrementBtn = document.getElementById("decrementTravelers");
        const incrementBtn = document.getElementById("incrementTravelers");
        const totalDisplay = document.getElementById("pkgTotalDisplay");
        const pkgAvailableSlots = document.getElementById("pkgAvailableSlots");
        const formHeading = document.getElementById("pkgFormHeading");

        const departureInput = document.getElementById("departureDate");
        const returnInput = document.getElementById("returnDate");

        const withoutPkgState = document.getElementById("withoutPackageState");
        const withPkgState = document.getElementById("withPackageState");
        const changePkgBtn = document.getElementById("changePackageBtn");

        const chosenPkgImage = document.getElementById("chosenPkgImage");
        const chosenPkgName = document.getElementById("chosenPkgName");
        const chosenPkgDuration = document.getElementById("chosenPkgDuration");
        const chosenPkgItinerary = document.getElementById("chosenPkgItinerary");
        const chosenPkgUnitPrice = document.getElementById("chosenPkgUnitPrice");

        const pkgConfirm = document.getElementById("pkgConfirm");
        const btnResetInquiry = document.getElementById("btnResetInquiry");

        const confirmPkg = document.getElementById("confirmPkg");
        const confirmDuration = document.getElementById("confirmDuration");
        const confirmTravelers = document.getElementById("confirmTravelers");
        const confirmUnitPrice = document.getElementById("confirmUnitPrice");
        const confirmTotal = document.getElementById("confirmTotal");
        const confirmDeparture = document.getElementById("confirmDeparture");
        const confirmReturn = document.getElementById("confirmReturn");
        const invoiceRefDisplay = document.getElementById("invoiceRefDisplay");
        const confirmName = document.getElementById("confirmName");
        const confirmEmail = document.getElementById("confirmEmail");
        const confirmPhone = document.getElementById("confirmPhone");

        let selectedKey = "";
        let travelers = 1;

        function recalculateDates(changedField) {
            const pkg = PACKAGE_DATA[selectedKey];
            if (!pkg) return;

            if (changedField === "departure" && departureInput.value) {
                returnInput.value = shiftDate(departureInput.value, pkg.nights);
            } else if (changedField === "return" && returnInput.value) {
                departureInput.value = shiftDate(returnInput.value, -pkg.nights);
            } else if (changedField === "package") {
                if (departureInput.value) {
                    returnInput.value = shiftDate(departureInput.value, pkg.nights);
                } else if (returnInput.value) {
                    departureInput.value = shiftDate(returnInput.value, -pkg.nights);
                }
            }
        }

        function syncPackageUI() {
            const pkg = PACKAGE_DATA[selectedKey] || null;
            travelerCountDisplay.textContent = travelers;
            numTravelersInput.value = travelers;

            if (!pkg) {
                formHeading.textContent = "Package Inquiry Form";
                totalDisplay.textContent = "Select a package";
                totalDisplay.classList.add("pkg-total-placeholder");
                pkgAvailableSlots.textContent = "—";
                withoutPkgState.classList.remove("pkg-hidden");
                withPkgState.classList.add("pkg-hidden");
                return;
            }

            formHeading.textContent = "Inquiry Form";
            const totalAmount = pkg.pricePerPerson * travelers;
            totalDisplay.textContent = formatPhp(totalAmount);
            totalDisplay.classList.remove("pkg-total-placeholder");

            pkgAvailableSlots.textContent = pkg.slots + " available";

            chosenPkgImage.src = pkg.bannerImage;
            chosenPkgImage.alt = pkg.name;
            chosenPkgName.textContent = pkg.name;
            chosenPkgDuration.textContent = pkg.duration;
            chosenPkgUnitPrice.textContent = `${formatPhp(pkg.pricePerPerson)} per person`;
            chosenPkgItinerary.innerHTML = pkg.itinerary.map((stop) => `<li>${stop}</li>`).join("");

            withoutPkgState.classList.add("pkg-hidden");
            withPkgState.classList.remove("pkg-hidden");

            recalculateDates("package");
        }

        departureInput.addEventListener("change", () => recalculateDates("departure"));
        returnInput.addEventListener("change", () => recalculateDates("return"));

        document.querySelectorAll(".btn-choose-pkg, .pkg-option-card-graphic").forEach((el) => {
            el.addEventListener("click", () => {
                selectedKey = el.dataset.package || "";
                pkgSelect.value = selectedKey;
                syncPackageUI();
            });
        });

        pkgSelect.addEventListener("change", () => {
            selectedKey = pkgSelect.value;
            syncPackageUI();
        });

        if (changePkgBtn) {
            changePkgBtn.addEventListener("click", () => {
                selectedKey = "";
                pkgSelect.value = "";
                syncPackageUI();
            });
        }

        if (btnResetInquiry) {
            btnResetInquiry.addEventListener("click", () => {
                pkgConfirm.classList.add("pkg-hidden");
                pkgForm.classList.remove("pkg-hidden");
                pkgForm.reset();
                selectedKey = "";
                travelers = 1;
                syncPackageUI();
            });
        }

        decrementBtn.addEventListener("click", () => {
            if (travelers > 1) {
                travelers -= 1;
                syncPackageUI();
            }
        });

        incrementBtn.addEventListener("click", () => {
            if (travelers < 20) {
                travelers += 1;
                syncPackageUI();
            }
        });

        const params = new URLSearchParams(window.location.search);
        const initialPkg = (params.get("package") || "").toLowerCase();
        if (PACKAGE_DATA[initialPkg]) {
            selectedKey = initialPkg;
            pkgSelect.value = initialPkg;
        }
        syncPackageUI();

        pkgForm.addEventListener("submit", (e) => {
            e.preventDefault();

            const fullName = document.getElementById("pkgFullName").value.trim();
            const email = document.getElementById("pkgEmail").value.trim();
            const phone = document.getElementById("pkgPhone").value.trim();
            const age = Number(document.getElementById("pkgAge").value);
            const startDate = departureInput.value;
            const endDate = returnInput.value;
            const messageEl = document.getElementById("pkgMessage") || pkgForm.querySelector("textarea");
            const message = messageEl ? messageEl.value.trim() : "";

            const vName = setFieldError("pkgFullName", "pkgFullNameError", fullName ? "" : "Full name is required.");
            const vEmail = setFieldError(
                "pkgEmail",
                "pkgEmailError",
                !email
                    ? "Email address is required."
                    : (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) ? "Enter a valid email address." : "")
            );
            const vPhone = setFieldError("pkgPhone", "pkgPhoneError", phone ? "" : "Phone number is required.");
            const vAge = setFieldError("pkgAge", "pkgAgeError", (!age || age < 1 || age > 120) ? "Enter a valid age." : "");
            const vPkg = setFieldError("pkgSelect", "pkgSelectError", selectedKey ? "" : "Please choose a travel package.");
            const vStart = setFieldError("departureDate", "departureDateError", startDate ? "" : "Departure date is required.");
            const vEnd = setFieldError(
                "returnDate",
                "returnDateError",
                !endDate
                    ? "Return date is required."
                    : ((startDate && endDate < startDate) ? "Return date must be on or after departure date." : "")
            );

            if (vName && vEmail && vPhone && vAge && vPkg && vStart && vEnd) {
                const pkg = PACKAGE_DATA[selectedKey];
                const total = formatPhp(pkg.pricePerPerson * travelers);

                const existingInquiries = JSON.parse(localStorage.getItem("packageInquiries")) || [];
                const nextId = existingInquiries.length > 0
                    ? Math.max(...existingInquiries.map(item => Number(item.id))) + 1
                    : 3;
                const invoiceRef = "TTS-" + nextId;

                existingInquiries.push({
                    id: nextId,
                    invoiceRef: invoiceRef,
                    name: fullName,
                    email: email,
                    phone: phone,
                    age: age,
                    packageKey: selectedKey,
                    packageFull: pkg.name,
                    packageShort: pkg.name,
                    travelers: travelers,
                    totalPrice: total,
                    departureDate: startDate,
                    returnDate: endDate,
                    message: message,
                    status: "pending",
                    reply: ""
                });

                localStorage.setItem("packageInquiries", JSON.stringify(existingInquiries));

                invoiceRefDisplay.textContent = invoiceRef;
                confirmPkg.textContent = pkg.name;
                confirmDuration.textContent = pkg.duration;
                confirmTravelers.textContent = travelers;
                confirmUnitPrice.textContent = formatPhp(pkg.pricePerPerson) + " per person";
                confirmTotal.textContent = total;
                confirmDeparture.textContent = startDate || "—";
                confirmReturn.textContent = endDate || "—";
                confirmName.textContent = fullName || "—";
                confirmEmail.textContent = email || "—";
                confirmPhone.textContent = phone || "—";

                pkgForm.classList.add("pkg-hidden");
                pkgConfirm.classList.remove("pkg-hidden");
            }
        });
    }

    // -------------------- 3. INQUIRY STATUS PAGE (DYNAMIC TABLE) --------------------
    const statusTableBody = document.getElementById("statusTableBody");
    const statusEmptyState = document.getElementById("statusEmptyState");
    const statusPaginationSummary = document.getElementById("statusPaginationSummary");
    const statusPaginationPrev = document.getElementById("statusPaginationPrev");
    const statusPaginationPage = document.getElementById("statusPaginationPage");
    const statusPaginationNext = document.getElementById("statusPaginationNext");

    const statusTabButtons = document.querySelectorAll(".status-tab");
    const statusSearchInput = document.getElementById("statusSearchInput");
    const statusFilterSelect = document.getElementById("statusFilterSelect");

    if (statusTableBody) {
        // State
        let allInquiries = [];
        let filteredInquiries = [];
        let currentCategory = "all";
        let currentStatus = "all";
        let currentSearch = "";
        let currentPage = 1;
        const pageSize = 5;

        // Load inquiries from localStorage (no backend yet; ready for DB swap)
        function loadInquiries() {
            const general = JSON.parse(localStorage.getItem("inquiries")) || [];
            const packageList = JSON.parse(localStorage.getItem("packageInquiries")) || [];

            const normalized = [];

            general.forEach((item) => {
                normalized.push({
                    id: item.id || item.invoiceRef || "—",
                    category: "General Inquiry",
                    status: item.status || "pending",
                    source: "general",
                    raw: item,
                });
            });

            packageList.forEach((item) => {
                normalized.push({
                    id: item.invoiceRef || item.id || "—",
                    category: "Package Inquiry",
                    status: item.status || "pending",
                    source: "package",
                    raw: item,
                });
            });

            // Newest first
            normalized.sort((a, b) => {
                const da = a.raw.createdAt || a.raw.id || 0;
                const db = b.raw.createdAt || b.raw.id || 0;
                return Number(db) - Number(da);
            });

            allInquiries = normalized;
        }

        function applyFilters() {
            let result = allInquiries.filter((item) => {
                const matchCategory =
                    currentCategory === "all" || item.category === currentCategory;
                const matchStatus =
                    currentStatus === "all" || item.status === currentStatus;
                const matchSearch =
                    !currentSearch ||
                    String(item.id).toLowerCase().includes(currentSearch) ||
                    item.category.toLowerCase().includes(currentSearch);
                return matchCategory && matchStatus && matchSearch;
            });

            filteredInquiries = result;
            currentPage = 1;
            render();
        }

        function render() {
            const total = filteredInquiries.length;
            const totalPages = Math.max(1, Math.ceil(total / pageSize));
            if (currentPage > totalPages) currentPage = totalPages;

            const start = (currentPage - 1) * pageSize;
            const pageItems = filteredInquiries.slice(start, start + pageSize);

            statusTableBody.innerHTML = "";

            if (total === 0) {
                statusEmptyState.classList.remove("pkg-hidden");
                statusTableBody.parentElement.parentElement.classList.add("pkg-hidden");
                statusPaginationSummary.classList.add("pkg-hidden");
                statusPaginationControls.classList.add("pkg-hidden");
                return;
            }

            statusEmptyState.classList.add("pkg-hidden");
            statusTableBody.parentElement.parentElement.classList.remove("pkg-hidden");
            statusPaginationSummary.classList.remove("pkg-hidden");
            statusPaginationControls.classList.remove("pkg-hidden");

                pageItems.forEach((item) => {
                    const rawMessage = item.raw.message || "";
                    const rawReply = item.raw.reply || "";
                    const pkgName = item.raw.packageFull || item.raw.packageShort || "";
                    const pkgTravelers = item.raw.travelers || "";
                    const pkgTotalPrice = item.raw.totalPrice || "";
                    const pkgDeparture = item.raw.departureDate || "";
                    const pkgReturn = item.raw.returnDate || "";
                    const pkgStatus = item.raw.status || "pending";
                    const row = document.createElement("tr");
                    row.innerHTML = `
                        <td class="status-col-id">${escapeHtml(String(item.id))}</td>
                        <td class="status-col-category">${escapeHtml(item.category)}</td>
                        <td class="status-col-status"><span class="status-badge status-badge-${item.status}">${escapeHtml(item.status)}</span></td>
                        <td class="status-col-action"><button type="button" class="btn-status-view" data-category="${item.source}" data-id="${escapeHtml(String(item.id))}" data-message="${escapeHtml(rawMessage)}" data-reply="${escapeHtml(rawReply)}" data-package="${escapeHtml(pkgName)}" data-travelers="${escapeHtml(String(pkgTravelers))}" data-totalprice="${escapeHtml(String(pkgTotalPrice))}" data-departure="${escapeHtml(String(pkgDeparture))}" data-return="${escapeHtml(String(pkgReturn))}" data-status="${escapeHtml(String(pkgStatus))}">View</button></td>
                    `;
                    statusTableBody.appendChild(row);
                });

            statusPaginationSummary.textContent = `Showing ${start + 1}–${Math.min(start + pageSize, total)} of ${total} inquiries`;
            statusPaginationPage.textContent = currentPage;
            statusPaginationPrev.disabled = currentPage === 1;
            statusPaginationNext.disabled = currentPage >= totalPages;
        }

        const statusPaginationControls = document.querySelector(".status-pagination-controls");

        // Category tab clicks
        statusTabButtons.forEach((btn) => {
            btn.addEventListener("click", () => {
                statusTabButtons.forEach((b) => {
                    b.classList.remove("status-tab-active");
                    b.setAttribute("aria-selected", "false");
                });
                btn.classList.add("status-tab-active");
                btn.setAttribute("aria-selected", "true");
                currentCategory = btn.dataset.category;
                applyFilters();
            });
        });

        // Search input
        statusSearchInput.addEventListener("input", (e) => {
            currentSearch = e.target.value.trim().toLowerCase();
            applyFilters();
        });

        // Status filter
        statusFilterSelect.addEventListener("change", (e) => {
            currentStatus = e.target.value;
            applyFilters();
        });

        // Pagination
        statusPaginationPrev.addEventListener("click", () => {
            if (currentPage > 1) {
                currentPage--;
                render();
            }
        });

        statusPaginationNext.addEventListener("click", () => {
            const totalPages = Math.max(1, Math.ceil(filteredInquiries.length / pageSize));
            if (currentPage < totalPages) {
                currentPage++;
                render();
            }
        });

        const packageInquiryModal = document.getElementById("packageInquiryModal");
        const pkgDetailPkgName = document.getElementById("pkgDetailPkgName");
        const pkgDetailTravelers = document.getElementById("pkgDetailTravelers");
        const pkgDetailTotalPrice = document.getElementById("pkgDetailTotalPrice");
        const pkgDetailDeparture = document.getElementById("pkgDetailDeparture");
        const pkgDetailReturn = document.getElementById("pkgDetailReturn");
        const pkgDetailMessage = document.getElementById("pkgDetailMessage");
        const btnClosePackageInquiryModal = document.getElementById("btnClosePackageInquiryModal");

        const generalInquiryMessageText = document.getElementById("generalInquiryMessageText");
        const generalInquiryReplySection = document.getElementById("generalInquiryReplySection");
        const generalInquiryReplyText = document.getElementById("generalInquiryReplyText");
        const btnCloseGeneralInquiryModal = document.getElementById("btnCloseGeneralInquiryModal");

        function openGeneralInquiryModal(message, reply) {
            if (!generalInquiryModal) return;
            generalInquiryMessageText.textContent = message;

            // Show/hide reply section conditionally
            const hasReply = reply && String(reply).trim() !== "";
            if (hasReply) {
                generalInquiryReplyText.textContent = reply;
                generalInquiryReplySection.classList.remove("pkg-hidden");
            } else {
                generalInquiryReplySection.classList.add("pkg-hidden");
            }

            generalInquiryModal.classList.remove("pkg-hidden");
            document.body.style.overflow = "hidden";
        }

        function closeGeneralInquiryModal() {
            if (!generalInquiryModal) return;
            generalInquiryModal.classList.add("pkg-hidden");
            generalInquiryMessageText.textContent = "";
            generalInquiryReplyText.textContent = "";
            generalInquiryReplySection.classList.add("pkg-hidden");
            document.body.style.overflow = "";
        }

        function openPackageInquiryModal(pkgName, travelers, totalPrice, departure, returnDate, message, reply, status) {
            if (!packageInquiryModal) return;
            pkgDetailPkgName.textContent = pkgName || "—";
            pkgDetailTravelers.textContent = travelers || "—";
            pkgDetailTotalPrice.textContent = totalPrice || "—";
            pkgDetailDeparture.textContent = departure || "—";
            pkgDetailReturn.textContent = returnDate || "—";
            pkgDetailMessage.textContent = message || "—";

            const pkgDetailAdminSection = document.getElementById("pkgDetailAdminSection");
            const pkgDetailAdminResponse = document.getElementById("pkgDetailAdminResponse");
            const pkgDetailAdminBadge = document.getElementById("pkgDetailAdminBadge");

            // Determine response state dynamically
            const hasReply = reply && String(reply).trim() !== "";
            const statusLower = status ? String(status).trim().toLowerCase() : "";
            const isAccepted = statusLower === "accepted" || statusLower === "approved";
            const isDeclined = statusLower === "declined" || statusLower === "rejected";
            const hasResponse = hasReply || isAccepted || isDeclined;

            if (hasResponse) {
                pkgDetailAdminResponse.textContent = reply || "—";

                // Set badge label and color dynamically
                if (isAccepted) {
                    pkgDetailAdminBadge.textContent = "Accepted";
                    pkgDetailAdminBadge.className = "package-inquiry-admin-badge accepted";
                } else if (isDeclined) {
                    pkgDetailAdminBadge.textContent = "Declined";
                    pkgDetailAdminBadge.className = "package-inquiry-admin-badge declined";
                } else {
                    // Fallback: use the raw status label with neutral styling
                    pkgDetailAdminBadge.textContent = statusLower.charAt(0).toUpperCase() + statusLower.slice(1);
                    pkgDetailAdminBadge.className = "package-inquiry-admin-badge";
                }

                pkgDetailAdminSection.classList.remove("pkg-hidden");
            } else {
                pkgDetailAdminSection.classList.add("pkg-hidden");
            }

            packageInquiryModal.classList.remove("pkg-hidden");
            document.body.style.overflow = "hidden";
        }

        function closePackageInquiryModal() {
            if (!packageInquiryModal) return;
            packageInquiryModal.classList.add("pkg-hidden");
            pkgDetailPkgName.textContent = "—";
            pkgDetailTravelers.textContent = "—";
            pkgDetailTotalPrice.textContent = "—";
            pkgDetailDeparture.textContent = "—";
            pkgDetailReturn.textContent = "—";
            pkgDetailMessage.textContent = "—";
            const pkgDetailAdminSection = document.getElementById("pkgDetailAdminSection");
            const pkgDetailAdminResponse = document.getElementById("pkgDetailAdminResponse");
            if (pkgDetailAdminSection) pkgDetailAdminSection.classList.add("pkg-hidden");
            if (pkgDetailAdminResponse) pkgDetailAdminResponse.textContent = "";
            document.body.style.overflow = "";
        }

        statusTableBody.addEventListener("click", (e) => {
            const btn = e.target.closest(".btn-status-view");
            if (!btn) return;
            const category = btn.dataset.category;
            const message = btn.dataset.message || "";
            const reply = btn.dataset.reply || "";
            const pkgName = btn.dataset.package || "";
            const pkgTravelers = btn.dataset.travelers || "";
            const pkgTotalPrice = btn.dataset.totalprice || "";
            const pkgDeparture = btn.dataset.departure || "";
            const pkgReturn = btn.dataset.return || "";
            const pkgStatus = btn.dataset.status || "";
            if (category === "package") {
                openPackageInquiryModal(pkgName, pkgTravelers, pkgTotalPrice, pkgDeparture, pkgReturn, message, reply, pkgStatus);
            } else {
                openGeneralInquiryModal(message, reply);
            }
        });

        // Close General Inquiry modal on X button
        if (btnCloseGeneralInquiryModal) {
            btnCloseGeneralInquiryModal.addEventListener("click", closeGeneralInquiryModal);
        }

        // Close Package Inquiry modal on X button
        if (btnClosePackageInquiryModal) {
            btnClosePackageInquiryModal.addEventListener("click", closePackageInquiryModal);
        }

        // Close modals on backdrop click
        if (generalInquiryModal) {
            generalInquiryModal.addEventListener("click", (e) => {
                if (e.target === generalInquiryModal.querySelector(".general-inquiry-modal-overlay")) {
                    closeGeneralInquiryModal();
                }
            });
        }

        if (packageInquiryModal) {
            packageInquiryModal.addEventListener("click", (e) => {
                if (e.target === packageInquiryModal.querySelector(".package-inquiry-modal-overlay")) {
                    closePackageInquiryModal();
                }
            });
        }

        // Close modals on Escape key
        document.addEventListener("keydown", (e) => {
            if (e.key === "Escape") {
                if (generalInquiryModal && !generalInquiryModal.classList.contains("pkg-hidden")) {
                    closeGeneralInquiryModal();
                }
                if (packageInquiryModal && !packageInquiryModal.classList.contains("pkg-hidden")) {
                    closePackageInquiryModal();
                }
            }
        });

        // Initial load
        loadInquiries();
        applyFilters();
    }

    // -------------------- 4. BOOKING UPDATES PAGE (DYNAMIC TABLE) --------------------
    const bookingTableBody = document.getElementById("bookingTableBody");
    const bookingEmptyState = document.getElementById("bookingEmptyState");
    const bookingPaginationSummary = document.getElementById("bookingPaginationSummary");
    const bookingPaginationPrev = document.getElementById("bookingPaginationPrev");
    const bookingPaginationPage = document.getElementById("bookingPaginationPage");
    const bookingPaginationNext = document.getElementById("bookingPaginationNext");

    const bookingTabButtons = document.querySelectorAll(".status-tab[data-category]");
    const bookingSearchInput = document.getElementById("bookingSearchInput");

    const bookingInvoiceModal = document.getElementById("bookingInvoiceModal");
    const btnCloseBookingInvoiceModal = document.getElementById("btnCloseBookingInvoiceModal");

    if (bookingTableBody) {
        // State
        let allBookings = [];
        let filteredBookings = [];
        let currentBookingStatus = "all";
        let currentBookingSearch = "";
        let currentBookingPage = 1;
        const bookingPageSize = 5;

        const bookingStatusLabel = {
            all: "All Bookings",
            pending: "Pending Payment",
            confirmed: "Confirmed",
            completed: "Completed",
            canceled: "Canceled",
        };

        const bookingStatusBadge = {
            pending: "booking-badge-pending-payment",
            confirmed: "booking-badge-confirmed",
            completed: "booking-badge-completed",
            canceled: "booking-badge-canceled",
        };

        // Load bookings from localStorage (no backend yet; ready for DB swap)
        function loadBookings() {
            const stored = JSON.parse(localStorage.getItem("bookings")) || [];

            allBookings = stored.map((item) => ({
                id: item.bookingId || item.id || "—",
                package: item.package || item.selectedPackage || item.packageName || "—",
                travelDates: item.travelDates || item.travelDateRange || item.dates || "—",
                travelers: item.travelers || item.noOfTravelers || item.travelerCount || "—",
                status: item.status || "pending",
                balance: item.balance || null,
                paymentDeadline: item.paymentDeadline || item.deadline || null,
                raw: item,
            }));

            allBookings.sort((a, b) => {
                const da = Number(b.raw.id || b.raw.bookingId || 0);
                const db = Number(a.raw.id || a.raw.bookingId || 0);
                return db - da;
            });
        }

        function formatBalance(value) {
            if (value === null || value === undefined || value === "" || String(value).trim() === "-----") {
                return "-----";
            }
            return String(value);
        }

        function formatDeadline(value) {
            if (value === null || value === undefined || value === "" || String(value).trim() === "-----") {
                return "-----";
            }
            return String(value);
        }

        function formatCurrency(value) {
            if (value === null || value === undefined || value === "" || String(value).trim() === "-----") {
                return "-----";
            }
            return "Php " + String(value).replace(/\B(?=(\d{3})+(?!\d))/g, ",");
        }

        function parseBalance(value) {
            if (value === null || value === undefined || value === "" || String(value).trim() === "-----") {
                return 0;
            }
            const num = Number(String(value).replace(/[^0-9.-]+/g, ""));
            return Number.isFinite(num) ? num : 0;
        }

        // Data adapter: safe field access so missing columns / null values /
        // not-yet-finalized database fields render graceful fallbacks.
        function getBookingField(item, ...candidates) {
            for (const key of candidates) {
                let value = undefined;
                if (item && item.raw && item.raw[key] !== undefined && item.raw[key] !== null) {
                    value = item.raw[key];
                } else if (item[key] !== undefined && item[key] !== null) {
                    value = item[key];
                }
                if (value !== null && value !== undefined && String(value).trim() !== "") {
                    return value;
                }
            }
            return "—";
        }

        // Normalizes database status values so both "canceled" and "cancelled"
        // resolve to the same canonical key used by the modal state rendering.
        function normalizeBookingStatus(status) {
            return String(status || "").trim().toLowerCase().replace(/cancelled/, "canceled");
        }

        function applyBookingFilters() {
            let result = allBookings.filter((item) => {
                const matchStatus =
                    currentBookingStatus === "all" || item.status === currentBookingStatus;
                const matchSearch =
                    !currentBookingSearch ||
                    String(item.id).toLowerCase().includes(currentBookingSearch) ||
                    String(item.package).toLowerCase().includes(currentBookingSearch);
                return matchStatus && matchSearch;
            });

            filteredBookings = result;
            currentBookingPage = 1;
            renderBookings();
        }

        function renderBookings() {
            const total = filteredBookings.length;
            const totalPages = Math.max(1, Math.ceil(total / bookingPageSize));
            if (currentBookingPage > totalPages) currentBookingPage = totalPages;

            const start = (currentBookingPage - 1) * bookingPageSize;
            const pageItems = filteredBookings.slice(start, start + bookingPageSize);

            const bookingPaginationControls = document.querySelector(".status-pagination-controls");

            bookingTableBody.innerHTML = "";

            if (total === 0) {
                bookingEmptyState.classList.remove("pkg-hidden");
                bookingTableBody.parentElement.parentElement.classList.add("pkg-hidden");
                bookingPaginationSummary.classList.add("pkg-hidden");
                bookingPaginationControls.classList.add("pkg-hidden");
                return;
            }

            bookingEmptyState.classList.add("pkg-hidden");
            bookingTableBody.parentElement.parentElement.classList.remove("pkg-hidden");
            bookingPaginationSummary.classList.remove("pkg-hidden");
            bookingPaginationControls.classList.remove("pkg-hidden");

            pageItems.forEach((item) => {
                const badgeClass = bookingStatusBadge[item.status] || "booking-badge-pending-payment";
                const statusLabel = bookingStatusLabel[item.status] || item.status;
                const row = document.createElement("tr");
                row.innerHTML = `
                    <td class="booking-col-id">${escapeHtml(String(item.id))}</td>
                    <td class="booking-col-package">${escapeHtml(String(item.package))}</td>
                    <td class="booking-col-dates">${escapeHtml(String(item.travelDates))}</td>
                    <td class="booking-col-travelers">${escapeHtml(String(item.travelers))}</td>
                    <td class="booking-col-status"><span class="booking-badge ${badgeClass}">${escapeHtml(statusLabel)}</span></td>
                    <td class="booking-col-balance">${escapeHtml(formatBalance(item.balance))}</td>
                    <td class="booking-col-deadline">${escapeHtml(formatDeadline(item.paymentDeadline))}</td>
                    <td class="booking-col-action"><button type="button" class="btn-status-view" data-id="${escapeHtml(String(item.id))}">View</button></td>
                `;
                bookingTableBody.appendChild(row);
            });

            bookingPaginationSummary.textContent = `Showing ${start + 1}–${Math.min(start + bookingPageSize, total)} of ${total} bookings`;
            bookingPaginationPage.textContent = currentBookingPage;
            bookingPaginationPrev.disabled = currentBookingPage === 1;
            bookingPaginationNext.disabled = currentBookingPage >= totalPages;
        }

        // Filter tab clicks (status tabs)
        bookingTabButtons.forEach((btn) => {
            btn.addEventListener("click", () => {
                bookingTabButtons.forEach((b) => {
                    b.classList.remove("status-tab-active");
                    b.setAttribute("aria-selected", "false");
                });
                btn.classList.add("status-tab-active");
                btn.setAttribute("aria-selected", "true");
                currentBookingStatus = btn.dataset.category;
                applyBookingFilters();
            });
        });

        // Search input
        bookingSearchInput.addEventListener("input", (e) => {
            currentBookingSearch = e.target.value.trim().toLowerCase();
            applyBookingFilters();
        });

        // Pagination
        bookingPaginationPrev.addEventListener("click", () => {
            if (currentBookingPage > 1) {
                currentBookingPage--;
                renderBookings();
            }
        });

        bookingPaginationNext.addEventListener("click", () => {
            const totalPages = Math.max(1, Math.ceil(filteredBookings.length / bookingPageSize));
            if (currentBookingPage < totalPages) {
                currentBookingPage++;
                renderBookings();
            }
        });

        // View booking → open Booking Invoice modal
        bookingTableBody.addEventListener("click", (e) => {
            const btn = e.target.closest(".btn-status-view");
            if (!btn) return;
            const id = btn.dataset.id;
            const item = filteredBookings.find((it) => String(it.id) === id);
            if (!item) return;

            const status = normalizeBookingStatus(item.status);
            const isPending = status === "pending";
            const isConfirmed = status === "confirmed";
            const isCompleted = status === "completed";
            const isCanceled = status === "canceled";

            const rawBalance = item.balance != null
                ? item.balance
                : (item.raw.remainingBalance ?? item.raw.balance ?? null);
            const balanceNum = parseBalance(rawBalance);
            const hasRemaining = balanceNum > 0;

            // Common travel details (all states) — populated via data adapter
            // with graceful fallbacks for missing or null database fields.
            document.getElementById("biModalTitle").textContent = "Booking Invoice: " + escapeHtml(String(item.id));
            document.getElementById("biPackage").textContent = getBookingField(item, "package");
            document.getElementById("biTravelers").textContent = getBookingField(item, "travelers");
            const totalPrice = getBookingField(item, "totalPrice", "price", "total", "amount");
            document.getElementById("biTotalPrice").textContent = totalPrice === "—" ? "—" : formatCurrency(totalPrice);
            document.getElementById("biDeparture").textContent = getBookingField(item, "departureDate", "departure", "startDate");
            document.getElementById("biReturn").textContent = getBookingField(item, "returnDate", "return", "endDate");

            // Section containers
            const summaryPending = document.querySelector(".invoice-summary-pending");
            const summaryConfirmed = document.querySelector(".invoice-summary-confirmed");
            const statusSection = document.querySelector(".invoice-status-section");
            const statusBadge = document.getElementById("biStatusBadge");
            const stateCompleted = document.querySelector(".invoice-state-completed");
            const stateCanceled = document.querySelector(".invoice-state-canceled");
            const badgeCompleted = document.getElementById("biStatusBadgeCompleted");
            const badgeCanceled = document.getElementById("biStatusBadgeCanceled");
            const msgCompleted = document.getElementById("biCompletedMessage");
            const msgCanceled = document.getElementById("biCanceledMessage");

            // Reset all state-aware sections to hidden first
            if (summaryPending) summaryPending.classList.add("pkg-hidden");
            if (summaryConfirmed) summaryConfirmed.classList.add("pkg-hidden");
            if (statusSection) statusSection.classList.add("pkg-hidden");
            if (statusBadge) statusBadge.classList.add("pkg-hidden");
            if (stateCompleted) stateCompleted.classList.add("pkg-hidden");
            if (stateCanceled) stateCanceled.classList.add("pkg-hidden");
            if (badgeCompleted) badgeCompleted.classList.add("pkg-hidden");
            if (badgeCanceled) badgeCanceled.classList.add("pkg-hidden");

            // Hide both proceed buttons by default
            const btnPending = document.getElementById("btnProceedToPaymentPending");
            const btnConfirmed = document.getElementById("btnProceedToPaymentConfirmed");
            if (btnPending) btnPending.classList.add("pkg-hidden");
            if (btnConfirmed) btnConfirmed.classList.add("pkg-hidden");

            if (isConfirmed) {
                // ---- Confirmed layout ----
                if (summaryConfirmed) summaryConfirmed.classList.remove("pkg-hidden");
                if (statusSection) statusSection.classList.remove("pkg-hidden");
                if (statusBadge) statusBadge.classList.remove("pkg-hidden");

                document.getElementById("biConfirmedBalance").textContent = formatCurrency(rawBalance);
                document.getElementById("biConfirmedMethod").textContent = item.raw.paymentMethod
                    || item.raw.paymentOption
                    || item.raw.method
                    || item.raw.paymentType
                    || "—";
                document.getElementById("biConfirmedDeadline").textContent = formatDeadline(item.paymentDeadline);

                if (btnConfirmed && hasRemaining) {
                    btnConfirmed.classList.remove("pkg-hidden");
                    btnConfirmed.dataset.bookingId = String(item.id);
                    btnConfirmed.dataset.balance = String(rawBalance);
                }
            } else if (isCompleted) {
                // ---- Completed layout (badge + closing message; no payment actions) ----
                if (stateCompleted) stateCompleted.classList.remove("pkg-hidden");
                if (badgeCompleted) {
                    badgeCompleted.classList.remove("pkg-hidden");
                    badgeCompleted.textContent = "Completed";
                }
                if (msgCompleted) {
                    msgCompleted.innerHTML = "Hope you have amazing journey with Teyvat Travel Services!<br>See you on Your Next Journey.";
                }
            } else if (isCanceled) {
                // ---- Canceled layout (badge + refund notice; no payment actions) ----
                if (stateCanceled) stateCanceled.classList.remove("pkg-hidden");
                if (badgeCanceled) {
                    badgeCanceled.classList.remove("pkg-hidden");
                    badgeCanceled.textContent = "Cancelled";
                }
                if (msgCanceled) {
                    msgCanceled.innerHTML = "This journey have been canceled!<br>Our customer service would process your refund";
                }
            } else {
                // ---- Pending Payment (default) layout ----
                if (summaryPending) summaryPending.classList.remove("pkg-hidden");

                document.getElementById("biDeadline").textContent = formatDeadline(item.paymentDeadline);
                document.getElementById("biBalance").textContent = formatCurrency(rawBalance);

                if (btnPending && hasRemaining) {
                    btnPending.classList.remove("pkg-hidden");
                    btnPending.dataset.bookingId = String(item.id);
                    btnPending.dataset.balance = String(rawBalance);
                }
            }

            if (bookingInvoiceModal) {
                bookingInvoiceModal.classList.remove("pkg-hidden");
                document.body.style.overflow = "hidden";
            }
        });

        function closeBookingInvoiceModal() {
            if (!bookingInvoiceModal) return;
            bookingInvoiceModal.classList.add("pkg-hidden");
            document.body.style.overflow = "";
        }

        if (btnCloseBookingInvoiceModal) {
            btnCloseBookingInvoiceModal.addEventListener("click", closeBookingInvoiceModal);
        }

        if (bookingInvoiceModal) {
            bookingInvoiceModal.addEventListener("click", (e) => {
                if (e.target === bookingInvoiceModal.querySelector(".booking-invoice-modal-overlay")) {
                    closeBookingInvoiceModal();
                }
            });
        }

        // Proceed to Payment → route to payment flow with booking context
        function setupProceedButton(btn) {
            if (!btn) return;
            btn.addEventListener("click", () => {
                const bookingId = btn.dataset.bookingId || "";
                if (!bookingId || bookingId === "—") return;
                closeBookingInvoiceModal();
                const balance = btn.dataset.balance || "";
                // No payment.php page exists yet; navigate to it passing the booking id
                // and remaining balance so it can be wired once the payment route/pages are finalized.
                let href = "payment.php?bookingId=" + encodeURIComponent(bookingId);
                if (balance !== "") {
                    href += "&balance=" + encodeURIComponent(balance);
                }
                window.location.href = href;
            });
        }

        setupProceedButton(document.getElementById("btnProceedToPaymentPending"));
        setupProceedButton(document.getElementById("btnProceedToPaymentConfirmed"));

        // Close booking invoice modal on Escape key
        document.addEventListener("keydown", (e) => {
            if (e.key === "Escape") {
                if (bookingInvoiceModal && !bookingInvoiceModal.classList.contains("pkg-hidden")) {
                    closeBookingInvoiceModal();
                }
            }
        });

        // Initial load
        loadBookings();
        applyBookingFilters();
    }

    // HTML escape helper
    function escapeHtml(text) {
        const div = document.createElement("div");
        div.textContent = text;
        return div.innerHTML;
    }
});