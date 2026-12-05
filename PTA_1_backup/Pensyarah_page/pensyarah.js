/* ==========================================
   ALUMNI DIRECTORY — DATA DARIPADA DATABASE
========================================== */

const API_URL = "get_alumni.php";
let alumniData = [];
let selectedStatus = "all";

const grid = document.getElementById("alumniGrid");
const ojtGrid = document.getElementById("ojtGrid");
const ojtEmpty = document.getElementById("ojtEmpty");
const ojtResultCount = document.getElementById("ojtResultCount");
const ojtSearch = document.getElementById("ojtSearch");
const stateFilter = document.getElementById("stateFilter");
const districtFilter = document.getElementById("districtFilter");
const MALAYSIA_STATES = [
    "Johor", "Kedah", "Kelantan", "Melaka", "Negeri Sembilan", "Pahang",
    "Perak", "Perlis", "Pulau Pinang", "Sabah", "Sarawak", "Selangor",
    "Terengganu", "Kuala Lumpur"
];
const MALAYSIA_DISTRICTS = {
    "Johor": ["Batu Pahat", "Johor Bahru", "Kluang", "Kota Tinggi", "Kulai", "Mersing", "Muar", "Pontian", "Segamat", "Tangkak"],
    "Kedah": ["Baling", "Bandar Baharu", "Kota Setar", "Kuala Muda", "Kubang Pasu", "Kulim", "Langkawi", "Padang Terap", "Pendang", "Pokok Sena", "Sik", "Yan"],
    "Kelantan": ["Bachok", "Gua Musang", "Jeli", "Kota Bharu", "Kuala Krai", "Machang", "Pasir Mas", "Pasir Puteh", "Tanah Merah", "Tumpat"],
    "Melaka": ["Alor Gajah", "Jasin", "Melaka Tengah"],
    "Negeri Sembilan": ["Jelebu", "Jempol", "Kuala Pilah", "Port Dickson", "Rembau", "Seremban", "Tampin"],
    "Pahang": ["Bentong", "Bera", "Cameron Highlands", "Jerantut", "Kuantan", "Lipis", "Maran", "Pekan", "Raub", "Rompin", "Temerloh"],
    "Perak": ["Bagan Datuk", "Batang Padang", "Hilir Perak", "Hulu Perak", "Kampar", "Kerian", "Kinta", "Kuala Kangsar", "Larut, Matang dan Selama", "Manjung", "Muallim", "Perak Tengah"],
    "Perlis": ["Perlis"],
    "Pulau Pinang": ["Barat Daya", "Seberang Perai Selatan", "Seberang Perai Tengah", "Seberang Perai Utara", "Timur Laut"],
    "Sabah": ["Beaufort", "Beluran", "Kalabakan", "Keningau", "Kinabatangan", "Kota Belud", "Kota Kinabalu", "Kota Marudu", "Kuala Penyu", "Kunak", "Lahad Datu", "Membakut", "Nabawan", "Papar", "Penampang", "Pitas", "Putatan", "Ranau", "Sandakan", "Semporna", "Sipitang", "Tambunan", "Tawau", "Telupid", "Tenom", "Tongod", "Tuaran"],
    "Sarawak": ["Asajaya", "Bau", "Belaga", "Beluru", "Betong", "Bintulu", "Bukit Mabong", "Dalat", "Daro", "Julau", "Kabong", "Kanowit", "Kapit", "Kuching", "Lawas", "Limbang", "Lubok Antu", "Lundu", "Maradong", "Marudi", "Matu", "Miri", "Mukah", "Pakan", "Pusa", "Samarahan", "Saratok", "Sarikei", "Sebauh", "Selangau", "Serian", "Simunjan", "Sibu", "Song", "Sri Aman", "Subis", "Tanjung Manis", "Tatau", "Tebedu", "Telang Usan"],
    "Selangor": ["Gombak", "Hulu Langat", "Hulu Selangor", "Klang", "Kuala Langat", "Kuala Selangor", "Petaling", "Sabak Bernam", "Sepang"],
    "Terengganu": ["Besut", "Dungun", "Hulu Terengganu", "Kemaman", "Kuala Nerus", "Kuala Terengganu", "Marang", "Setiu"],
    "Kuala Lumpur": ["Kuala Lumpur"]
};

function canonicalState(value) {
    const normalized = String(value || "").trim().toLocaleLowerCase("ms-MY").replace(/^w\.?\s*p\.?\s*/i, "");
    return MALAYSIA_STATES.find(state => state.toLocaleLowerCase("ms-MY") === normalized) || String(value || "").trim();
}

function normalizeDistrict(value) {
    return String(value || "").toLocaleLowerCase("ms-MY").replace(/[^a-z0-9]/g, "");
}
const search = document.getElementById("searchInput");
const programFilter = document.getElementById("programFilter");
const yearFilter = document.getElementById("yearFilter");
const emptyState = document.getElementById("emptyState");
const resultCount = document.getElementById("resultCount");
const totalCount = document.getElementById("totalCount");
const clearFilter = document.getElementById("clearFilter");
const statusButtons = document.querySelectorAll(".status-btn");
const overlay = document.getElementById("profileOverlay");
const profileContent = document.getElementById("profileContent");
const closeProfile = document.getElementById("closeProfile");

const buttonPressTimers = new WeakMap();
function animateButtonPress(button) {
    if (!(button instanceof HTMLButtonElement)) return;
    clearTimeout(buttonPressTimers.get(button));
    button.classList.remove("button-pressing");
    void button.offsetWidth;
    button.classList.add("button-pressing");
    buttonPressTimers.set(button, setTimeout(() => button.classList.remove("button-pressing"), 840));
}
document.addEventListener("click", event => {
    if (event.target instanceof Element) animateButtonPress(event.target.closest("button"));
});

function escapeHTML(value) {
    return String(value ?? "-").replace(/[&<>"']/g, character => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;"
    })[character]);
}

function normalizeAlumni(item) {
    const employment = String(item.employmentStatus || "").trim().toLowerCase();
    const furtherStudy = String(item.furtherStudy || "").trim().toLowerCase();
    let status = "not-working";

    if (["ya", "yes", "sedang belajar"].includes(furtherStudy) || ["studying", "pengajian"].includes(employment)) {
        status = "studying";
    } else if (["bekerja", "working", "bekerja sepenuh masa", "bekerja sendiri"].includes(employment)) {
        status = "working";
    }

    return {
        ...item,
        id: Number(item.id) || 0,
        name: item.name || "Tanpa nama",
        email: item.email || "-",
        program: item.program || "-",
        year: item.year || "-",
        state: item.state || "-",
        district: item.district || "-",
        company: item.company || "-",
        position: item.position || "-",
        status
    };
}

function statusLabel(status) {
    if (status === "working") return "Bekerja";
    if (status === "studying") return "Sambung Pengajian";
    return "Belum Bekerja";
}

function renderAlumni(data) {
    grid.replaceChildren();
    resultCount.textContent = `${data.length} alumni`;
    grid.style.display = data.length ? "grid" : "none";
    emptyState.style.display = data.length ? "none" : "block";

    data.forEach((alumni, index) => {
        const card = document.createElement("article");
        card.className = "alumni-card";
        card.style.setProperty("--card-index", Math.min(index, 8));
        const statusClass = alumni.status;
        const career = alumni.status === "working"
            ? `${alumni.company} · ${alumni.position}`
            : alumni.status === "studying"
                ? `${alumni.studyProgram || "Pengajian"} · ${alumni.institution || "Institusi belum dinyatakan"}`
                : statusLabel(alumni.status);

        card.innerHTML = `
            <div class="card-top">
                <div class="card-avatar">${escapeHTML((alumni.name || "?").charAt(0).toUpperCase())}</div>
                <span class="card-status ${statusClass}">${escapeHTML(statusLabel(alumni.status))}</span>
            </div>
            <h3 class="card-name">${escapeHTML(alumni.name)}</h3>
            <div class="card-program">${escapeHTML(alumni.program)}</div>
            <div class="card-info">
                <div class="info-line"><span>Tahun Tamat</span><span>${escapeHTML(alumni.year)}</span></div>
                <div class="info-line"><span>Asal</span><span>${escapeHTML(alumni.district)}, ${escapeHTML(alumni.state)}</span></div>
                <div class="info-line"><span>Tempat OJT</span><span>${escapeHTML(alumni.ojtLocation || "Belum dikongsi")}</span></div>
                <div class="info-line"><span>Status Kerjaya</span><span>${escapeHTML(career)}</span></div>
            </div>
            <div class="view-profile">Lihat Profil Alumni →</div>`;
        card.addEventListener("click", () => openProfile(alumni));
        grid.appendChild(card);
    });
}

function renderOjtRecords() {
    if (!ojtGrid) return;
    const keyword = (ojtSearch?.value || "").toLocaleLowerCase("ms-MY").trim();
    const state = stateFilter?.value || "all";
    const district = districtFilter?.value || "all";
    const records = alumniData.filter(item => {
        const hasOjt = [item.ojtLocation, item.ojtExperience, item.ojtImagePath, item.ojtVideoPath, item.ojtMediaPath]
            .some(value => String(value || "").trim() !== "");
        const matchesState = state === "all" || canonicalState(item.state) === state;
        const matchesDistrict = district === "all" || normalizeDistrict(item.district) === normalizeDistrict(district);
        const matchesKeyword = [item.name, item.district, item.state, item.ojtLocation, item.ojtExperience]
            .join(" ").toLocaleLowerCase("ms-MY").includes(keyword);
        return hasOjt && matchesState && matchesDistrict && matchesKeyword;
    });
    ojtGrid.replaceChildren();
    ojtResultCount.textContent = `${records.length} rekod OJT`;
    ojtEmpty.hidden = records.length > 0;
    records.forEach((item, index) => {
        const card = document.createElement("article");
        card.className = "ojt-card";
        card.style.setProperty("--card-index", Math.min(index, 8));
        card.innerHTML = `<div class="ojt-card-top"><span class="ojt-tag">PENGALAMAN OJT</span><span class="ojt-year">${escapeHTML(item.year)}</span></div>
            <h3>${escapeHTML(item.name)}</h3><p class="ojt-place">⌖ ${escapeHTML(item.ojtLocation || "Tempat OJT tidak dinyatakan")}</p>
            <div class="ojt-location">${escapeHTML(item.district)}, ${escapeHTML(item.state)}</div>
            <p class="ojt-experience">${escapeHTML(item.ojtExperience || "Tiada catatan pengalaman dikongsi.")}</p>`;
        ojtGrid.appendChild(card);
    });
}

function updateCareerSummary() {
    const total = alumniData.length;
    const working = alumniData.filter(item => item.status === "working").length;
    const studying = alumniData.filter(item => item.status === "studying").length;
    const notWorking = total - working;
    const percent = total ? Math.round((working / total) * 100) : 0;
    const percentElement = document.getElementById("workingPercent");
    const workingElement = document.getElementById("workingCount");
    const notWorkingElement = document.getElementById("notWorkingCount");
    const workingBar = document.getElementById("workingBar");
    const notWorkingBar = document.getElementById("notWorkingBar");
    const workingMetric = document.getElementById("workingMetric");
    const studyMetric = document.getElementById("studyMetric");

    if (totalCount) totalCount.textContent = total.toLocaleString("ms-MY");
    if (workingMetric) workingMetric.textContent = working.toLocaleString("ms-MY");
    if (studyMetric) studyMetric.textContent = studying.toLocaleString("ms-MY");
    if (percentElement) percentElement.textContent = `${percent}%`;
    if (workingElement) workingElement.textContent = `${working} alumni`;
    if (notWorkingElement) notWorkingElement.textContent = `${notWorking} alumni`;
    if (workingBar) workingBar.style.width = `${percent}%`;
    if (notWorkingBar) notWorkingBar.style.width = `${100 - percent}%`;
    const circle = document.querySelector(".circle-chart");
    if (circle) circle.style.background = `conic-gradient(var(--green) 0 ${percent}%, #edf0f4 ${percent}% 100%)`;
}

function filterData() {
    const keyword = search.value.toLocaleLowerCase("ms-MY").trim();
    const program = programFilter ? programFilter.value : "all";
    const year = yearFilter.value;
    const filtered = alumniData.filter(alumni => {
        const searchable = [alumni.name, alumni.company, alumni.position, alumni.email, alumni.program, alumni.ojtLocation, alumni.ojtExperience]
            .join(" ").toLocaleLowerCase("ms-MY");
        const matchesStatus = selectedStatus === "all"
            || alumni.status === selectedStatus;
        return searchable.includes(keyword)
            && matchesStatus
            && (program === "all" || alumni.program === program)
            && (year === "all" || String(alumni.year) === year);
    });
    renderAlumni(filtered);
}

function populateFilters() {
    if (stateFilter) {
        const preserveState = stateFilter.value;
        stateFilter.replaceChildren(new Option("Semua Negeri", "all"));
        MALAYSIA_STATES.forEach(value => stateFilter.add(new Option(value, value)));
        if ([...stateFilter.options].some(option => option.value === preserveState)) stateFilter.value = preserveState;
    }
    populateDistrictFilter();
    if (!yearFilter) return;
    const preserveYear = yearFilter.value;
    const years = [...new Set(alumniData.map(item => String(item.year)).filter(value => value && value !== "-"))].sort((a, b) => b.localeCompare(a));
    yearFilter.replaceChildren(new Option("Semua Tahun", "all"));
    years.forEach(value => yearFilter.add(new Option(value, value)));
    if ([...yearFilter.options].some(option => option.value === preserveYear)) yearFilter.value = preserveYear;
}

function populateDistrictFilter() {
    if (districtFilter) {
        const preserveDistrict = districtFilter.value;
        const selectedState = stateFilter?.value || "all";
        const districts = selectedState === "all"
            ? []
            : (MALAYSIA_DISTRICTS[selectedState] || []);
        districtFilter.replaceChildren(new Option("Semua Daerah", "all"));
        districts.forEach(value => districtFilter.add(new Option(value, value)));
        if ([...districtFilter.options].some(option => option.value === preserveDistrict)) districtFilter.value = preserveDistrict;
        districtFilter.disabled = selectedState === "all";
    }
}

function openProfile(alumni) {
    const fields = [
        ["Email", alumni.email], ["Tahun Tamat", alumni.year],
        ["Program", alumni.program], ["Status", statusLabel(alumni.status)],
        ["Negeri Asal", alumni.state], ["Daerah Asal", alumni.district],
        ["Syarikat / Organisasi", alumni.company], ["Jawatan", alumni.position],
        ["Sektor", alumni.sector || "-"], ["Lokasi Kerja", alumni.workLocation || "-"],
        ["Institusi Pengajian", alumni.institution || "-"], ["Kos / Program Pengajian", alumni.studyProgram || "-"],
        ["Tempat OJT", alumni.ojtLocation || "Belum dikongsi"],
        ["Pengalaman OJT", alumni.ojtExperience || "Belum dikongsi"]
    ];
    const statusClass = alumni.status;
    const toOjtMediaUrl = path => {
        const cleanPath = String(path || "").replace(/\\/g, "/").replace(/^\/+/, "");
        const segments = cleanPath.split("/");
        if (!cleanPath.startsWith("uploads/") || segments.some(segment => segment === ".." || segment === ".")) return "";
        return `../alumni_page/${segments.map(encodeURIComponent).join("/")}`;
    };
    const downloadLink = (url, path) => {
        const fileName = String(path || "").replace(/\\/g, "/").split("/").pop() || "gambar-alumni";
        return `<a class="media-download" href="${escapeHTML(url)}" download="${escapeHTML(fileName)}">⬇ Muat turun gambar</a>`;
    };
    const ojtImagePaths = Array.isArray(alumni.ojtImagePaths)
        ? alumni.ojtImagePaths
        : (alumni.ojtImagePath ? [alumni.ojtImagePath] : []);
    const studyImagePaths = Array.isArray(alumni.studyImagePaths) ? alumni.studyImagePaths : [];
    const workImagePaths = Array.isArray(alumni.workImagePaths) ? alumni.workImagePaths : [];
    const videoUrl = toOjtMediaUrl(alumni.ojtVideoPath);
    const legacyUrl = toOjtMediaUrl(alumni.ojtMediaPath);
    const imageMarkup = ojtImagePaths.map((path, index) => {
        const url = toOjtMediaUrl(path);
        return url ? `<figure><figcaption>Gambar OJT ${index + 1}</figcaption><img src="${escapeHTML(url)}" alt="Gambar pengalaman OJT ${index + 1}">${downloadLink(url, path)}</figure>` : "";
    }).join("");
    const studyImageMarkup = studyImagePaths.map((path, index) => {
        const url = toOjtMediaUrl(path);
        return url ? `<figure><figcaption>Gambar Pengajian ${index + 1}</figcaption><img src="${escapeHTML(url)}" alt="Gambar pengajian ${index + 1}">${downloadLink(url, path)}</figure>` : "";
    }).join("");
    const workImageMarkup = workImagePaths.map((path, index) => {
        const url = toOjtMediaUrl(path);
        return url ? `<figure><figcaption>Gambar Kerja ${index + 1}</figcaption><img src="${escapeHTML(url)}" alt="Gambar kerja ${index + 1}">${downloadLink(url, path)}</figure>` : "";
    }).join("");
    const videoMarkup = videoUrl ? `<figure><figcaption>Video OJT</figcaption><video controls preload="metadata"><source src="${escapeHTML(videoUrl)}"></video></figure>` : "";
    const legacyExtension = String(alumni.ojtMediaPath || "").split(".").pop().toLowerCase();
    const legacyMarkup = legacyUrl && !imageMarkup && !videoUrl
        ? (["jpg", "jpeg", "png", "webp"].includes(legacyExtension)
            ? `<figure><figcaption>Gambar OJT</figcaption><img src="${escapeHTML(legacyUrl)}" alt="Gambar pengalaman OJT">${downloadLink(legacyUrl, alumni.ojtMediaPath)}</figure>`
            : `<figure><figcaption>Video OJT</figcaption><video controls preload="metadata"><source src="${escapeHTML(legacyUrl)}"></video></figure>`)
        : "";
    const ojtMediaMarkup = imageMarkup || videoMarkup || legacyMarkup
        ? `<div class="profile-shared-media"><label>Perkongsian Visual OJT</label><div class="profile-shared-media-grid">${imageMarkup}${videoMarkup}${legacyMarkup}</div></div>`
        : "";
    const studyMediaMarkup = studyImageMarkup
        ? `<div class="profile-shared-media"><label>Gambar Semasa Pengajian</label><div class="profile-shared-media-grid">${studyImageMarkup}</div></div>`
        : "";
    const workMediaMarkup = workImageMarkup
        ? `<div class="profile-shared-media"><label>Gambar Semasa Bekerja</label><div class="profile-shared-media-grid">${workImageMarkup}</div></div>`
        : "";
    profileContent.innerHTML = `
        <div class="profile-header">
            <div class="profile-big-avatar">${escapeHTML((alumni.name || "?").charAt(0).toUpperCase())}</div>
            <div><h2>${escapeHTML(alumni.name)}</h2><p>${escapeHTML(alumni.program)}</p>
                <span class="profile-status card-status ${statusClass}">${escapeHTML(statusLabel(alumni.status))}</span></div>
        </div>
        <div class="profile-details">${fields.map(([label, value]) => `
            <div class="detail-box"><label>${escapeHTML(label)}</label><strong>${escapeHTML(value)}</strong></div>`).join("")}</div>
        ${workMediaMarkup}${studyMediaMarkup}${ojtMediaMarkup}`;
    if (overlay) overlay.classList.add("show");
}

function closeProfileModal() {
    if (overlay) overlay.classList.remove("show");
}

statusButtons.forEach(button => button.addEventListener("click", () => {
    statusButtons.forEach(item => item.classList.remove("active"));
    button.classList.add("active");
    selectedStatus = button.dataset.status;
    filterData();
}));
if (search) search.addEventListener("input", filterData);
if (ojtSearch) ojtSearch.addEventListener("input", renderOjtRecords);
if (stateFilter) stateFilter.addEventListener("change", () => {
    if (districtFilter) districtFilter.value = "all";
    populateDistrictFilter();
    renderOjtRecords();
});
if (districtFilter) districtFilter.addEventListener("change", renderOjtRecords);
const ojtReset = document.getElementById("ojtReset");
if (ojtReset) ojtReset.addEventListener("click", () => {
    if (ojtSearch) ojtSearch.value = "";
    if (stateFilter) stateFilter.value = "all";
    if (districtFilter) districtFilter.value = "all";
    populateDistrictFilter();
    renderOjtRecords();
});
if (programFilter) programFilter.addEventListener("change", filterData);
if (yearFilter) yearFilter.addEventListener("change", filterData);
if (clearFilter) clearFilter.addEventListener("click", () => {
    search.value = "";
    if (programFilter) programFilter.value = "all";
    yearFilter.value = "all";
    selectedStatus = "all";
    statusButtons.forEach(button => button.classList.toggle("active", button.dataset.status === "all"));
    filterData();
});
if (closeProfile) closeProfile.addEventListener("click", closeProfileModal);
if (overlay) overlay.addEventListener("click", event => {
    if (event.target === overlay) closeProfileModal();
});
document.addEventListener("keydown", event => {
    if (event.key === "Escape") closeProfileModal();
});

const sidebar = document.getElementById("sidebar");
const mobileMenu = document.getElementById("mobileMenu");
const menuItems = document.querySelectorAll(".sidebar-menu .menu-item");
if (mobileMenu) mobileMenu.addEventListener("click", () => sidebar.classList.toggle("open"));
menuItems.forEach(item => item.addEventListener("click", () => {
    menuItems.forEach(link => link.classList.remove("active"));
    item.classList.add("active");
    sidebar.classList.remove("open");
}));

async function loadAlumni() {
    if (grid) grid.innerHTML = '<p class="loading-state">Memuatkan data alumni...</p>';
    if (ojtGrid) ojtGrid.innerHTML = '<p class="loading-state">Memuatkan maklumat OJT...</p>';
    try {
        const response = await fetch(API_URL, { cache: "no-store", headers: { Accept: "application/json" } });
        const result = await response.json();
        if (!response.ok || !result.success || !Array.isArray(result.data)) {
            throw new Error(result.message || "Respons daripada server tidak sah.");
        }
        alumniData = result.data.map(normalizeAlumni);
        populateFilters();
        updateCareerSummary();
        if (grid) filterData();
        if (ojtGrid) renderOjtRecords();
    } catch (error) {
        console.error("Gagal memuatkan alumni:", error);
        if (!grid && !ojtGrid) return;
        if (ojtGrid) {
            ojtGrid.replaceChildren();
            ojtResultCount.textContent = "Ralat memuatkan rekod";
            ojtEmpty.hidden = false;
            ojtEmpty.querySelector("strong").textContent = "Maklumat OJT tidak dapat dimuatkan";
            ojtEmpty.querySelector("span").textContent = "Semak sambungan server dan database, kemudian cuba muat semula.";
        }
        if (!grid) return;
        grid.style.display = "none";
        emptyState.style.display = "block";
        emptyState.querySelector("h3").textContent = "Data alumni tidak dapat dimuatkan";
        emptyState.querySelector("p").textContent = "Semak sambungan server dan database, kemudian cuba muat semula halaman.";
        resultCount.textContent = "Ralat sambungan";
        totalCount.textContent = "—";
    }
}

loadAlumni();
