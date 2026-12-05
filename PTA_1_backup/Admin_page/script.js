/* =========================================================
   ALUMNI ADMIN SYSTEM
   Database:
   pta.alumni_info

   API:
   api/get_alumni.php
   api/get_stats.php
   api/add_alumni.php
   api/update_alumni.php
   api/delete_alumni.php
========================================================= */


/* =========================================================
   GLOBAL DATA
========================================================= */

let alumniData = Array.isArray(window.PHP_ALUMNI_DATA)
    ? window.PHP_ALUMNI_DATA
    : [];

let filteredAlumni = [];

let currentPage = 1;

const rowsPerPage = 5;

let editingId = null;

let viewingMode = false;

let alumniChartInstance = null;

let statusChartInstance = null;


/* =========================================================
   DOM ELEMENTS
========================================================= */

const menuItems = document.querySelectorAll(".menu-item");

const sections = document.querySelectorAll(".section");

const pageTitle = document.getElementById("pageTitle");

const pageSubtitle = document.getElementById("pageSubtitle");

const sidebar = document.getElementById("sidebar");

const mobileMenu = document.getElementById("mobileMenu");


/* =========================================================
   PAGE INFORMATION
========================================================= */

const sectionInfo = {

    dashboard: {
        title: "Papan Pemuka",
        subtitle: "Selamat datang kembali, Admin."
    },

    alumni: {
        title: "Pengurusan Alumni",
        subtitle: "Urus semua maklumat alumni."
    },

    career: {
        title: "Maklumat Kerjaya",
        subtitle: "Pantau status pekerjaan alumni."
    },

    education: {
        title: "Sambung Pengajian",
        subtitle: "Pantau rekod pendidikan alumni."
    },

    announcement: {
        title: "Pengumuman",
        subtitle: "Urus pengumuman kepada alumni."
    },

    activity: {
        title: "Aktiviti Alumni",
        subtitle: "Urus aktiviti dan program alumni."
    },

    report: {
        title: "Laporan",
        subtitle: "Jana laporan sistem alumni."
    },

    settings: {
        title: "Tetapan",
        subtitle: "Tetapan sistem pentadbir."
    }

};


/* =========================================================
   SHOW SECTION
========================================================= */

function showSection(sectionId) {

    sections.forEach(section => {

        section.classList.remove("active");

    });


    const targetSection = document.getElementById(sectionId);

    if (targetSection) {

        targetSection.classList.add("active");

    }


    menuItems.forEach(item => {

        item.classList.remove("active");

        if (item.dataset.section === sectionId) {

            item.classList.add("active");

        }

    });


    if (sectionInfo[sectionId]) {

        pageTitle.textContent =
            sectionInfo[sectionId].title;

        pageSubtitle.textContent =
            sectionInfo[sectionId].subtitle;

    }


    /* Tutup sidebar mobile */

    if (window.innerWidth <= 800) {

        sidebar.classList.remove("show");

    }


    /* Refresh data mengikut section */

    if (sectionId === "career") {

        renderCareerTable();

    }


    if (sectionId === "education") {

        renderEducationTable();

    }

}


/* =========================================================
   SIDEBAR MENU
========================================================= */

menuItems.forEach(item => {

    item.addEventListener("click", () => {

        const sectionId = item.dataset.section;

        showSection(sectionId);

    });

});


/* =========================================================
   BUTTON DATA-SECTION
========================================================= */

document.querySelectorAll("[data-section]").forEach(element => {

    if (element.classList.contains("menu-item")) {
        return;
    }

    element.addEventListener("click", () => {

        const sectionId = element.dataset.section;

        showSection(sectionId);

    });

});


/* =========================================================
   MOBILE MENU
========================================================= */

if (mobileMenu) {

    mobileMenu.addEventListener("click", () => {

        sidebar.classList.toggle("show");

    });

}


/* =========================================================
   API - GET ALUMNI
========================================================= */

async function loadAlumni() {

    try {

        const response =
            await fetch("api/get_alumni.php", {
                cache: "no-store"
            });


        if (!response.ok) {

            throw new Error(
                `HTTP error ${response.status}`
            );

        }


        const json = await response.json();


        if (!json.success) {

            throw new Error(
                json.message || "Gagal mendapatkan data alumni."
            );

        }


        alumniData = Array.isArray(json.data)
            ? json.data
            : [];


        /* Set data filter */

        filteredAlumni = [...alumniData];

        currentPage = 1;


        /* Paparkan data */

        renderAlumniTable();

        renderRecentAlumni();

        renderCareerTable();

        renderEducationTable();


        /* Update statistik berdasarkan data */

        updateCareerEducationStats();


    } catch (error) {

        console.error(
            "Gagal muat data alumni:",
            error
        );


        alumniData = [];

        filteredAlumni = [];


        renderAlumniTable();

        renderRecentAlumni();

        renderCareerTable();

        renderEducationTable();


        showToast(
            "Gagal memuatkan data alumni.",
            "error"
        );

    }

}


/* =========================================================
   API - GET STATISTICS
========================================================= */

async function loadStats() {

    try {

        const response =
            await fetch("api/get_stats.php", {
                cache: "no-store"
            });


        if (!response.ok) {

            throw new Error(
                `HTTP error ${response.status}`
            );

        }


        const json = await response.json();


        if (!json.success) {

            throw new Error(
                json.message || "Gagal mendapatkan statistik."
            );

        }


        const stats = json.stats || {};


        /* ===============================
           STAT CARDS
        =============================== */

        const totalEl =
            document.getElementById("totalAlumni");

        const workingEl =
            document.getElementById("workingAlumni");

        const studyEl =
            document.getElementById("studyAlumni");

        const inactiveEl =
            document.getElementById("inactiveAlumni");


        if (totalEl) {

            totalEl.textContent =
                Number(stats.total || 0).toLocaleString();

        }


        if (workingEl) {

            workingEl.textContent =
                Number(stats.working || 0).toLocaleString();

        }


        if (studyEl) {

            studyEl.textContent =
                Number(stats.study || 0).toLocaleString();

        }


        if (inactiveEl) {

            inactiveEl.textContent =
                Number(stats.inactive || 0).toLocaleString();

        }


        /* ===============================
           CAREER
        =============================== */

        const careerWorking =
            document.getElementById("careerWorking");


        if (careerWorking) {

            careerWorking.textContent =
                Number(stats.working || 0).toLocaleString();

        }


        /* ===============================
           EDUCATION
        =============================== */

        const educationTotal =
            document.getElementById("educationTotal");


        if (educationTotal) {

            educationTotal.textContent =
                Number(stats.study || 0).toLocaleString();

        }


        /* ===============================
           YEARLY CHART
        =============================== */

        updateAlumniChart(
            Array.isArray(json.yearly)
                ? json.yearly
                : []
        );


        /* ===============================
           STATUS CHART
        =============================== */

        updateStatusChart(stats);


    } catch (error) {

        console.error(
            "Gagal muat statistik:",
            error
        );


        showToast(
            "Gagal memuatkan statistik.",
            "error"
        );

    }

}


/* =========================================================
   API - ADD ALUMNI
========================================================= */

async function addAlumni(payload) {

    const response =
        await fetch("api/add_alumni.php", {

            method: "POST",

            headers: {
                "Content-Type": "application/json"
            },

            body: JSON.stringify(payload)

        });


    if (!response.ok) {

        throw new Error(
            `HTTP error ${response.status}`
        );

    }


    return response.json();

}


/* =========================================================
   API - UPDATE ALUMNI
========================================================= */

async function updateAlumniRecord(payload) {

    const response =
        await fetch("api/update_alumni.php", {

            method: "POST",

            headers: {
                "Content-Type": "application/json"
            },

            body: JSON.stringify(payload)

        });


    if (!response.ok) {

        throw new Error(
            `HTTP error ${response.status}`
        );

    }


    return response.json();

}


/* =========================================================
   API - DELETE ALUMNI
========================================================= */

async function deleteAlumniRecord(id) {

    const response =
        await fetch("api/delete_alumni.php", {

            method: "POST",

            headers: {
                "Content-Type": "application/json"
            },

            body: JSON.stringify({
                id: id
            })

        });


    if (!response.ok) {

        throw new Error(
            `HTTP error ${response.status}`
        );

    }


    return response.json();

}


/* =========================================================
   GET STATUS BADGE
========================================================= */

function getStatusBadge(status) {

    const cleanStatus =
        String(status || "").trim();


    if (cleanStatus === "Bekerja") {

        return `
            <span class="badge success">
                Bekerja
            </span>
        `;

    }


    if (cleanStatus === "Pengajian") {

        return `
            <span class="badge purple">
                Pengajian
            </span>
        `;

    }


    return `
            <span class="badge warning">
                ${cleanStatus === "Belum Bekerja" ? "Belum Bekerja" : "Belum Dikemaskini"}
        </span>
    `;

}


/* =========================================================
   ESCAPE HTML
   Elak data database masuk sebagai HTML
========================================================= */

function escapeHTML(value) {

    const div = document.createElement("div");

    div.textContent =
        value ?? "";

    return div.innerHTML;

}


/* =========================================================
   RENDER ALUMNI TABLE
========================================================= */

function renderAlumniTable(data = filteredAlumni) {
    const grid = document.getElementById("alumniGrid");
    const empty = document.getElementById("alumniEmpty");
    if (!grid) return;
    if (!Array.isArray(data)) data = [];

    filteredAlumni = data;
    const totalPages = Math.max(1, Math.ceil(data.length / rowsPerPage));
    if (currentPage > totalPages) currentPage = totalPages;
    const pageData = data.slice((currentPage - 1) * rowsPerPage, currentPage * rowsPerPage);

    grid.replaceChildren();
    if (empty) empty.hidden = pageData.length > 0;
    pageData.forEach(alumni => grid.appendChild(createAdminAlumniCard(alumni)));
    updatePagination(data);
}

function createAdminAlumniCard(alumni) {
    const card = document.createElement("article");
    card.className = "admin-record-card";
    const status = String(alumni.status || "Belum Dikemaskini").trim();
    const badgeClass = status === "Bekerja" ? "success" : status === "Pengajian" ? "purple" : "warning";
    const statusDetail = status === "Bekerja"
        ? `${alumni.company || "Tempat kerja belum dikongsi"}${alumni.position ? ` · ${alumni.position}` : ""}`
        : status === "Pengajian"
            ? `${alumni.studyProgram || "Pengajian"}${alumni.institution ? ` · ${alumni.institution}` : ""}`
            : status;
    const mediaGroups = [
        ["OJT", alumni.ojtImagePaths || (alumni.ojtImagePath ? [alumni.ojtImagePath] : [])],
        ["Pengajian", alumni.studyImagePaths || []],
        ["Kerja", alumni.workImagePaths || []]
    ];
    const mediaMarkup = mediaGroups.map(([group, paths]) => {
        if (!Array.isArray(paths)) return "";
        return paths.slice(0, 5).map((path, index) => {
            const url = adminMediaUrl(path);
            if (!url) return "";
            const fileName = String(path).replace(/\\/g, "/").split("/").pop() || `gambar-${index + 1}`;
            const label = `Gambar ${group} ${index + 1}`;
            return `<figure class="admin-record-media-item"><img src="${escapeHTML(url)}" alt="${escapeHTML(label)}" loading="lazy"><figcaption>${escapeHTML(label)}</figcaption><a href="${escapeHTML(url)}" download="${escapeHTML(fileName)}">⬇ Muat turun</a></figure>`;
        }).join("");
    }).join("");

    card.innerHTML = `
        <div class="admin-record-top">
            <div class="admin-record-avatar">${escapeHTML(alumni.initials || getInitials(alumni.name))}</div>
            <span class="badge ${badgeClass}">${escapeHTML(status)}</span>
        </div>
        <h3>${escapeHTML(alumni.name || "Tanpa nama")}</h3>
        <p class="admin-record-program">${escapeHTML(alumni.program || "Program belum dikongsi")}</p>
        <div class="admin-record-info">
            <div><span>Tahun tamat</span><strong>${escapeHTML(alumni.year || "-")}</strong></div>
            <div><span>Asal</span><strong>${escapeHTML([alumni.district, alumni.state].filter(Boolean).join(", ") || "-")}</strong></div>
            <div><span>Status / maklumat</span><strong>${escapeHTML(statusDetail)}</strong></div>
            <div><span>Tempat OJT</span><strong>${escapeHTML(alumni.ojtLocation || "Belum dikongsi")}</strong></div>
            <div><span>Emel</span><strong>${escapeHTML(alumni.email || "-")}</strong></div>
        </div>
        ${mediaMarkup ? `<div class="admin-record-media">${mediaMarkup}</div>` : ""}
        <div class="admin-record-actions">
            <button type="button" class="record-action view" data-action="view">Lihat</button>
            <button type="button" class="record-action edit" data-action="edit">Edit</button>
            <button type="button" class="record-action delete" data-action="delete">Padam</button>
        </div>`;

    card.querySelectorAll("[data-action]").forEach(button => {
        button.addEventListener("click", () => {
            const id = Number(alumni.id);
            if (button.dataset.action === "view") viewAlumni(id);
            if (button.dataset.action === "edit") editAlumni(id);
            if (button.dataset.action === "delete") deleteAlumni(id);
        });
    });
    return card;
}

function adminMediaUrl(path) {
    const cleanPath = String(path || "").replace(/\\/g, "/").replace(/^\/+/, "");
    const segments = cleanPath.split("/");
    if (!cleanPath.startsWith("uploads/") || segments.some(segment => segment === ".." || segment === ".")) return "";
    return `../alumni_page/${segments.map(encodeURIComponent).join("/")}`;
}

function renderAdminRecordCategory(gridId, emptyId, status) {
    const grid = document.getElementById(gridId);
    const empty = document.getElementById(emptyId);
    if (!grid) return;
    const records = alumniData.filter(item => String(item.status || "").trim() === status);
    grid.replaceChildren();
    if (empty) empty.hidden = records.length > 0;
    records.forEach(item => grid.appendChild(createAdminAlumniCard(item)));
}


/* =========================================================
   GET INITIALS
========================================================= */

function getInitials(name) {

    const words =
        String(name || "")
            .trim()
            .split(/\s+/)
            .filter(Boolean);


    if (words.length === 0) {

        return "A";

    }


    if (words.length === 1) {

        return words[0]
            .substring(0, 2)
            .toUpperCase();

    }


    return (
        words[0].charAt(0) +
        words[1].charAt(0)
    ).toUpperCase();

}


/* =========================================================
   RECENT ALUMNI
========================================================= */

function renderRecentAlumni() {

    const table =
        document.getElementById(
            "recentAlumniTable"
        );


    if (!table) {
        return;
    }


    table.innerHTML = "";


    const recent =
        alumniData.slice(0, 5);


    if (recent.length === 0) {

        table.innerHTML = `
            <tr>
                <td colspan="5"
                    style="text-align:center; padding:30px;">
                    Tiada data alumni.
                </td>
            </tr>
        `;

        return;

    }


    recent.forEach(alumni => {

        const row =
            document.createElement("tr");


        row.innerHTML = `

            <td>

                <div class="table-user">

                    <div class="avatar small">
                        ${escapeHTML(alumni.initials || getInitials(alumni.name))}
                    </div>

                    <div>

                        <strong>
                            ${escapeHTML(
            alumni.name
        )}
                        </strong>

                        <span>
                            ${escapeHTML(
            alumni.studentId || "-"
        )}
                        </span>

                    </div>

                </div>

            </td>


            <td>
                ${escapeHTML(
            alumni.year || "-"
        )}
            </td>


            <td>
                ${escapeHTML(
            alumni.program || "-"
        )}
            </td>


            <td>
                ${getStatusBadge(
            alumni.status
        )}
            </td>


            <td>

                <div class="action-buttons">

                    <button
                        class="action-btn view"
                        onclick="viewAlumni(${Number(alumni.id)})"
                        title="Lihat"
                    >
                        👁
                    </button>


                    <button
                        class="action-btn edit"
                        onclick="editAlumni(${Number(alumni.id)})"
                        title="Sunting"
                    >
                        ✏
                    </button>

                </div>

            </td>

        `;


        table.appendChild(row);

    });

}


/* =========================================================
   PAGINATION
========================================================= */

function updatePagination(data) {

    const pagination =
        document.getElementById(
            "pagination"
        );


    if (!pagination) {
        return;
    }


    pagination.innerHTML = "";


    const totalPages =
        Math.ceil(
            data.length / rowsPerPage
        );


    if (totalPages <= 1) {

        return;

    }


    /* PREVIOUS */

    const previousButton =
        document.createElement("button");


    previousButton.textContent = "‹";


    previousButton.disabled =
        currentPage === 1;


    previousButton.addEventListener(
        "click",
        () => {

            if (currentPage > 1) {

                currentPage--;

                renderAlumniTable(
                    filteredAlumni
                );

            }

        }
    );


    pagination.appendChild(
        previousButton
    );


    /* PAGE NUMBER */

    for (
        let page = 1;
        page <= totalPages;
        page++
    ) {

        const button =
            document.createElement("button");


        button.textContent =
            page;


        if (page === currentPage) {

            button.classList.add("active");

        }


        button.addEventListener(
            "click",
            () => {

                currentPage = page;

                renderAlumniTable(
                    filteredAlumni
                );

            }
        );


        pagination.appendChild(
            button
        );

    }


    /* NEXT */

    const nextButton =
        document.createElement("button");


    nextButton.textContent = "›";


    nextButton.disabled =
        currentPage === totalPages;


    nextButton.addEventListener(
        "click",
        () => {

            if (currentPage < totalPages) {

                currentPage++;

                renderAlumniTable(
                    filteredAlumni
                );

            }

        }
    );


    pagination.appendChild(
        nextButton
    );

}


/* =========================================================
   SEARCH + FILTER
========================================================= */

const searchAlumni =
    document.getElementById(
        "searchAlumni"
    );


const yearFilter =
    document.getElementById(
        "yearFilter"
    );


const statusFilter =
    document.getElementById(
        "statusFilter"
    );


function applyAlumniFilters() {

    const search =
        String(
            searchAlumni?.value || ""
        )
            .trim()
            .toLowerCase();


    const year =
        String(
            yearFilter?.value || ""
        )
            .trim();


    const status =
        String(
            statusFilter?.value || ""
        )
            .trim();


    filteredAlumni =
        alumniData.filter(alumni => {


            const name =
                String(
                    alumni.name || ""
                )
                    .toLowerCase();


            const studentId =
                String(
                    alumni.studentId || ""
                )
                    .toLowerCase();


            const program =
                String(
                    alumni.program || ""
                )
                    .toLowerCase();


            const alumniYear =
                String(
                    alumni.year || ""
                );


            const alumniStatus =
                String(
                    alumni.status || ""
                );


            const matchSearch =
                search === "" ||
                name.includes(search) ||
                studentId.includes(search) ||
                program.includes(search);


            const matchYear =
                year === "" ||
                alumniYear === year;


            const matchStatus =
                status === "" ||
                alumniStatus === status;


            return (
                matchSearch &&
                matchYear &&
                matchStatus
            );

        });


    currentPage = 1;


    renderAlumniTable(
        filteredAlumni
    );

}


if (searchAlumni) {

    searchAlumni.addEventListener(
        "input",
        applyAlumniFilters
    );

}


if (yearFilter) {

    yearFilter.addEventListener(
        "change",
        applyAlumniFilters
    );

}


if (statusFilter) {

    statusFilter.addEventListener(
        "change",
        applyAlumniFilters
    );

}


/* =========================================================
   MODAL ELEMENTS
========================================================= */

const alumniModal =
    document.getElementById(
        "alumniModal"
    );


const alumniForm =
    document.getElementById(
        "alumniForm"
    );

const adminProfileDetails = document.getElementById("adminProfileDetails");


const modalTitle =
    document.getElementById(
        "modalTitle"
    );


const closeModalButton =
    document.getElementById(
        "closeModal"
    );


const cancelModalButton =
    document.getElementById(
        "cancelModal"
    );


const formName =
    document.getElementById(
        "formName"
    );


const formId =
    document.getElementById(
        "formId"
    );


const formYear =
    document.getElementById(
        "formYear"
    );


const formProgram =
    document.getElementById(
        "formProgram"
    );


const formEmail =
    document.getElementById(
        "formEmail"
    );


const formPhone =
    document.getElementById(
        "formPhone"
    );


const formStatus =
    document.getElementById(
        "formStatus"
    );

const submitButton =
    alumniForm?.querySelector(
        'button[type="submit"]'
    );


const addAlumniButton =
    document.getElementById(
        "addAlumniBtn"
    );


/* =========================================================
   FORM FIELDS
========================================================= */

const formFields = [

    formName,
    formId,
    formYear,
    formProgram,
    formEmail,
    formPhone,
    formStatus

].filter(Boolean);


/* =========================================================
   ENABLE / DISABLE FORM
========================================================= */

function setFormDisabled(disabled) {

    formFields.forEach(field => {

        field.disabled = disabled;

    });


    if (submitButton) {

        submitButton.style.display =
            disabled
                ? "none"
                : "";

    }

}


/* =========================================================
   OPEN MODAL
========================================================= */

function openAlumniModal() {

    if (!alumniModal) {
        return;
    }


    alumniModal.classList.add("show");

}


/* =========================================================
   CLOSE MODAL
========================================================= */

function closeAlumniModal() {

    if (!alumniModal) {
        return;
    }


    alumniModal.classList.remove("show");


    editingId = null;

    viewingMode = false;


    setFormDisabled(false);
    if (alumniForm) alumniForm.style.display = "";
    if (adminProfileDetails) {
        adminProfileDetails.hidden = true;
        adminProfileDetails.replaceChildren();
    }


    if (alumniForm) {

        alumniForm.reset();

    }


    if (modalTitle) {

        modalTitle.textContent =
            "Tambah Alumni";

    }

}


/* =========================================================
   RESET FORM
========================================================= */

function resetAlumniForm() {

    editingId = null;

    viewingMode = false;


    setFormDisabled(false);
    if (alumniForm) alumniForm.style.display = "";
    if (adminProfileDetails) {
        adminProfileDetails.hidden = true;
        adminProfileDetails.replaceChildren();
    }


    if (alumniForm) {

        alumniForm.reset();

    }


    if (modalTitle) {

        modalTitle.textContent =
            "Tambah Alumni";

    }


    if (submitButton) {

        submitButton.textContent =
            "Simpan Alumni";

    }

}


/* =========================================================
   ADD ALUMNI BUTTON
========================================================= */

if (addAlumniButton) {

    addAlumniButton.addEventListener(
        "click",
        () => {

            resetAlumniForm();

            openAlumniModal();

        }
    );

}


/* =========================================================
   CLOSE BUTTON
========================================================= */

if (closeModalButton) {

    closeModalButton.addEventListener(
        "click",
        closeAlumniModal
    );

}


if (cancelModalButton) {

    cancelModalButton.addEventListener(
        "click",
        closeAlumniModal
    );

}


/* =========================================================
   CLICK OUTSIDE MODAL
========================================================= */

if (alumniModal) {

    alumniModal.addEventListener(
        "click",
        event => {

            if (
                event.target === alumniModal
            ) {

                closeAlumniModal();

            }

        }
    );

}


/* =========================================================
   VIEW ALUMNI
========================================================= */

function viewAlumni(id) {

    const alumni =
        alumniData.find(
            item =>
                Number(item.id) ===
                Number(id)
        );


    if (!alumni) {

        showToast(
            "Data alumni tidak dijumpai.",
            "error"
        );

        return;

    }


    editingId = null;

    viewingMode = true;

    if (adminProfileDetails) {
        const details = [
            ["No. Kad Pengenalan", alumni.studentId],
            ["Emel", alumni.email],
            ["Telefon", alumni.phone],
            ["Tahun Tamat", alumni.year],
            ["Program", alumni.program],
            ["Negeri Asal", alumni.state],
            ["Daerah Asal", alumni.district],
            ["Status", alumni.status],
            ["Syarikat / Organisasi", alumni.company],
            ["Jawatan", alumni.position],
            ["Sektor", alumni.sector],
            ["Lokasi Kerja", alumni.workLocation],
            ["Institusi Pengajian", alumni.institution],
            ["Kos / Program Pengajian", alumni.studyProgram],
            ["Tahap Pengajian", alumni.studyLevel],
            ["Tempat OJT", alumni.ojtLocation],
            ["Pengalaman OJT", alumni.ojtExperience]
        ].filter(([, value]) => String(value || "").trim() !== "");

        adminProfileDetails.innerHTML = details.map(([label, value]) => `
            <div class="admin-profile-detail"><span>${escapeHTML(label)}</span><strong>${escapeHTML(value)}</strong></div>
        `).join("");
        adminProfileDetails.hidden = false;
    }
    if (alumniForm) alumniForm.style.display = "none";


    if (modalTitle) {

        modalTitle.textContent =
            "Maklumat Alumni";

    }


    if (formName) {

        formName.value =
            alumni.name || "";

    }

    if (formId) {

        formId.value =
            alumni.studentId || "";

    }


    if (formYear) {

        formYear.value =
            alumni.year || "";

    }


    if (formProgram) {

        formProgram.value =
            alumni.program || "";

    }


    if (formEmail) {

        formEmail.value =
            alumni.email || "";

    }


    if (formPhone) {

        formPhone.value =
            alumni.phone || "";

    }


    if (formStatus) {

        formStatus.value =
            alumni.status ||
            "Belum Dikemaskini";

    }


    setFormDisabled(true);


    openAlumniModal();

}


/* =========================================================
   EDIT ALUMNI
========================================================= */

function editAlumni(id) {

    const alumni =
        alumniData.find(
            item =>
                Number(item.id) ===
                Number(id)
        );


    if (!alumni) {

        showToast(
            "Data alumni tidak dijumpai.",
            "error"
        );

        return;

    }


    editingId =
        Number(alumni.id);


    viewingMode = false;
    if (alumniForm) alumniForm.style.display = "";
    if (adminProfileDetails) {
        adminProfileDetails.hidden = true;
        adminProfileDetails.replaceChildren();
    }


    if (modalTitle) {

        modalTitle.textContent =
            "Sunting Maklumat Alumni";

    }


    if (formName) {

        formName.value =
            alumni.name || "";

    }


    if (formId) {

        formId.value =
            alumni.studentId || "";

    }


    if (formYear) {

        formYear.value =
            alumni.year || "";

    }


    if (formProgram) {

        formProgram.value =
            alumni.program || "";

    }


    if (formEmail) {

        formEmail.value =
            alumni.email || "";

    }


    if (formPhone) {

        formPhone.value =
            alumni.phone || "";

    }


    if (formStatus) {

        formStatus.value =
            alumni.status ||
            "Belum Dikemaskini";

    }


    setFormDisabled(false);


    if (submitButton) {

        submitButton.textContent =
            "Simpan Perubahan";

    }


    openAlumniModal();

}


/* =========================================================
   SUBMIT FORM
========================================================= */

if (alumniForm) {

    alumniForm.addEventListener(
        "submit",
        async event => {

            event.preventDefault();


            if (viewingMode) {

                return;

            }


            const payload = {

                studentId:
                    formId?.value.trim() || "",

                name:
                    formName?.value.trim() || "",

                year:
                    formYear?.value.trim() || "",

                program:
                    formProgram?.value.trim() || "",

                email:
                    formEmail?.value.trim() || "",

                phone:
                    formPhone?.value.trim() || "",

                status:
                    formStatus?.value ||
                    "Belum Dikemaskini"

            };


            /* Validation */

            if (
                payload.studentId === "" ||
                payload.name === "" ||
                payload.year === "" ||
                payload.program === ""
            ) {

                showToast(
                    "Sila lengkapkan medan wajib.",
                    "error"
                );

                return;

            }


            try {

                let result;


                /* ===============================
                   UPDATE
                =============================== */

                if (editingId !== null) {

                    result =
                        await updateAlumniRecord({

                            id: editingId,

                            ...payload

                        });

                }

                /* ===============================
                   ADD
                =============================== */

                else {

                    result =
                        await addAlumni(
                            payload
                        );

                }


                if (!result.success) {

                    throw new Error(
                        result.message ||
                        "Operasi gagal."
                    );

                }



                /* Tutup modal */

                closeAlumniModal();


                /* Refresh data */

                await loadAlumni();

                await loadStats();


                /* Toast */

                if (editingId !== null) {

                    showToast(
                        "Maklumat alumni berjaya dikemaskini.",
                        "success"
                    );

                }
                else {

                    showToast(
                        "Alumni berjaya ditambah.",
                        "success"
                    );

                }


            } catch (error) {

                console.error(
                    "Ralat simpan alumni:",
                    error
                );


                showToast(
                    error.message ||
                    "Gagal menyimpan data alumni.",
                    "error"
                );

            }

        }
    );

}


/* =========================================================
   DELETE ALUMNI
========================================================= */

async function deleteAlumni(id) {

    const alumni =
        alumniData.find(
            item =>
                Number(item.id) ===
                Number(id)
        );


    if (!alumni) {

        showToast(
            "Data alumni tidak dijumpai.",
            "error"
        );

        return;

    }


    const confirmDelete =
        confirm(
            `Adakah anda pasti mahu memadam data ${alumni.name}?`
        );


    if (!confirmDelete) {

        return;

    }


    try {

        const result =
            await deleteAlumniRecord(
                Number(id)
            );


        if (!result.success) {

            throw new Error(
                result.message ||
                "Gagal memadam alumni."
            );

        }


        await loadAlumni();

        await loadStats();


        showToast(
            "Data alumni berjaya dipadam.",
            "success"
        );


    } catch (error) {

        console.error(
            "Ralat padam alumni:",
            error
        );


        showToast(
            error.message ||
            "Gagal memadam data alumni.",
            "error"
        );

    }

}


/* =========================================================
   CAREER TABLE
   Berdasarkan status Bekerja
========================================================= */

function renderCareerTable() {

    renderAdminRecordCategory("careerGrid", "careerEmpty", "Bekerja");

    const table =
        document.getElementById(
            "careerTable"
        );


    if (!table) {
        return;
    }


    table.innerHTML = "";


    const workingAlumni =
        alumniData.filter(
            alumni =>
                String(
                    alumni.status || ""
                ).trim() === "Bekerja"
        );


    if (workingAlumni.length === 0) {

        table.innerHTML = `
            <tr>
                <td colspan="4"
                    style="text-align:center; padding:30px;">
                    Tiada alumni berstatus bekerja.
                </td>
            </tr>
        `;

        return;

    }


    workingAlumni.forEach(alumni => {

        const row =
            document.createElement("tr");


        row.innerHTML = `

            <td>
                ${escapeHTML(
            alumni.name || "-"
        )}
            </td>

            <td>
                ${escapeHTML(
            alumni.studentId || "-"
        )}
            </td>

            <td>
                ${escapeHTML(
            alumni.program || "-"
        )}
            </td>

            <td>
                ${getStatusBadge(
            alumni.status
        )}
            </td>

        `;


        table.appendChild(row);

    });

}


/* =========================================================
   EDUCATION TABLE
   Berdasarkan status Pengajian
========================================================= */

function renderEducationTable() {

    renderAdminRecordCategory("educationRecordsGrid", "educationEmpty", "Pengajian");

    const table =
        document.getElementById(
            "educationTable"
        );


    if (!table) {
        return;
    }


    table.innerHTML = "";


    const studyAlumni =
        alumniData.filter(
            alumni =>
                String(
                    alumni.status || ""
                ).trim() === "Pengajian"
        );


    if (studyAlumni.length === 0) {

        table.innerHTML = `
            <tr>
                <td colspan="5"
                    style="text-align:center; padding:30px;">
                    Tiada alumni berstatus pengajian.
                </td>
            </tr>
        `;

        return;

    }


    studyAlumni.forEach(alumni => {

        const row =
            document.createElement("tr");


        row.innerHTML = `

            <td>
                ${escapeHTML(
            alumni.name || "-"
        )}
            </td>

            <td>
                ${escapeHTML(
            alumni.studentId || "-"
        )}
            </td>

            <td>
                ${escapeHTML(
            alumni.year || "-"
        )}
            </td>

            <td>
                ${escapeHTML(
            alumni.program || "-"
        )}
            </td>

            <td>
                ${getStatusBadge(
            alumni.status
        )}
            </td>

        `;


        table.appendChild(row);

    });

}


/* =========================================================
   CAREER + EDUCATION STATS
========================================================= */

function updateCareerEducationStats() {

    const working =
        alumniData.filter(
            alumni =>
                String(
                    alumni.status || ""
                ).trim() === "Bekerja"
        ).length;


    const studying =
        alumniData.filter(
            alumni =>
                String(
                    alumni.status || ""
                ).trim() === "Pengajian"
        ).length;


    const careerWorking =
        document.getElementById(
            "careerWorking"
        );


    const educationTotal =
        document.getElementById(
            "educationTotal"
        );


    if (careerWorking) {

        careerWorking.textContent =
            working.toLocaleString();

    }


    if (educationTotal) {

        educationTotal.textContent =
            studying.toLocaleString();

    }

}


/* =========================================================
   ALUMNI YEAR CHART
========================================================= */

function updateAlumniChart(yearlyData) {

    const canvas =
        document.getElementById(
            "alumniChart"
        );


    if (!canvas) {
        return;
    }


    const labels =
        yearlyData.map(
            item =>
                String(item.year)
        );


    const values =
        yearlyData.map(
            item =>
                Number(item.total)
        );


    if (alumniChartInstance) {

        alumniChartInstance.data.labels =
            labels;


        alumniChartInstance.data.datasets[0].data =
            values;


        alumniChartInstance.update();

        return;

    }


    alumniChartInstance =
        new Chart(
            canvas,
            {

                type: "line",

                data: {

                    labels: labels,

                    datasets: [

                        {

                            label:
                                "Jumlah Alumni",

                            data:
                                values,

                            tension:
                                0.4,

                            fill:
                                false

                        }

                    ]

                },


                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    plugins: {

                        legend: {

                            display: false

                        }

                    },

                    scales: {

                        y: {

                            beginAtZero: true,

                            ticks: {

                                precision: 0

                            }

                        }

                    }

                }

            }
        );

}


/* =========================================================
   STATUS CHART
========================================================= */

function updateStatusChart(stats) {

    const canvas =
        document.getElementById(
            "statusChart"
        );


    if (!canvas) {
        return;
    }


    const values = [

        Number(stats.working || 0),

        Number(stats.study || 0),

        Number(stats.inactive || 0)

    ];


    if (statusChartInstance) {

        statusChartInstance.data.datasets[0].data =
            values;


        statusChartInstance.update();

        return;

    }


    statusChartInstance =
        new Chart(
            canvas,
            {

                type: "doughnut",

                data: {

                    labels: [

                        "Bekerja",

                        "Pengajian",

                        "Belum Dikemaskini"

                    ],

                    datasets: [

                        {

                            data: values,

                            borderWidth: 0

                        }

                    ]

                },


                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    cutout: "72%",

                    plugins: {

                        legend: {

                            position: "bottom"

                        }

                    }

                }

            }
        );

}


/* =========================================================
   CHART FILTER
========================================================= */

const chartFilter =
    document.getElementById(
        "chartFilter"
    );


if (chartFilter) {

    chartFilter.addEventListener(
        "change",
        () => {

            updateChartFilter();

        }
    );

}


async function updateChartFilter() {

    /*
       Kita ambil data yearly daripada database
       dan tapis ikut 5 / 10 tahun.
    */

    try {

        const response =
            await fetch(
                "api/get_stats.php",
                {
                    cache: "no-store"
                }
            );


        const json =
            await response.json();


        if (!json.success) {

            return;

        }


        let yearly =
            Array.isArray(json.yearly)
                ? json.yearly
                : [];


        const numberOfYears =
            Number(
                chartFilter?.value || 5
            );


        yearly =
            yearly.slice(
                -numberOfYears
            );


        updateAlumniChart(
            yearly
        );


    } catch (error) {

        console.error(
            "Gagal filter chart:",
            error
        );

    }

}


/* =========================================================
   NOTIFICATION
========================================================= */

const notificationBtn =
    document.getElementById(
        "notificationBtn"
    );


const notificationPanel =
    document.getElementById(
        "notificationPanel"
    );


const closeNotification =
    document.getElementById(
        "closeNotification"
    );


if (notificationBtn) {

    notificationBtn.addEventListener(
        "click",
        event => {

            event.stopPropagation();


            if (notificationPanel) {

                notificationPanel.classList.toggle(
                    "show"
                );

            }

        }
    );

}


if (closeNotification) {

    closeNotification.addEventListener(
        "click",
        () => {

            notificationPanel?.classList.remove(
                "show"
            );

        }
    );

}


document.addEventListener(
    "click",
    event => {

        if (
            notificationPanel &&
            notificationBtn &&
            !notificationPanel.contains(event.target) &&
            !notificationBtn.contains(event.target)
        ) {

            notificationPanel.classList.remove(
                "show"
            );

        }

    }
);


/* =========================================================
   ANNOUNCEMENT
   BELUM DISIMPAN KE DATABASE
========================================================= */

const addAnnouncementBtn =
    document.getElementById(
        "addAnnouncementBtn"
    );


if (addAnnouncementBtn) {

    addAnnouncementBtn.addEventListener(
        "click",
        () => {

            showToast(
                "Fungsi pengumuman belum disambungkan ke database.",
                "warning"
            );

        }
    );

}


/* =========================================================
   ACTIVITY
   BELUM DISIMPAN KE DATABASE
========================================================= */

const addActivityBtn =
    document.getElementById(
        "addActivityBtn"
    );


if (addActivityBtn) {

    addActivityBtn.addEventListener(
        "click",
        () => {

            showToast(
                "Fungsi aktiviti belum disambungkan ke database.",
                "warning"
            );

        }
    );

}


/* =========================================================
   REPORT
========================================================= */

function generateReport(type) {

    if (alumniData.length === 0) {

        showToast(
            "Tiada data alumni untuk dijadikan laporan.",
            "warning"
        );

        return;

    }


    if (type === "Alumni") {

        downloadAlumniReport();

        return;

    }


    if (type === "Kerjaya") {

        const working =
            alumniData.filter(
                alumni =>
                    alumni.status ===
                    "Bekerja"
            );


        downloadWordReport(
            working,
            "laporan_kerjaya.docx"
        );

        return;

    }


    if (type === "Pengajian") {

        const study =
            alumniData.filter(
                alumni =>
                    alumni.status ===
                    "Pengajian"
            );


        downloadWordReport(
            study,
            "laporan_pengajian.docx"
        );

        return;

    }

}


/* =========================================================
   DOWNLOAD WORD REPORT
========================================================= */

function downloadAlumniReport() {
    downloadWordReport(alumniData, "laporan_alumni.docx");
}

async function downloadWordReport(
    data,
    filename
) {

    if (
        !Array.isArray(data) ||
        data.length === 0
    ) {

        showToast(
            "Tiada data untuk laporan.",
            "warning"
        );

        return;

    }


    try {
        const response = await fetch("api/export_report.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                filename,
                data: data.map(alumni => ({
                    studentId: alumni.studentId,
                    name: alumni.name,
                    year: alumni.year,
                    program: alumni.program,
                    email: alumni.email,
                    phone: alumni.phone,
                    status: alumni.status
                }))
            })
        });

        if (!response.ok) {
            const message = await response.text();
            throw new Error(message || "Gagal menjana laporan Word.");
        }

        const contentType = response.headers.get("Content-Type") || "";
        if (!contentType.toLowerCase().includes("application/vnd.openxmlformats-officedocument.wordprocessingml.document")) {
            throw new Error("Pelayan tidak memulangkan fail Word (.docx).");
        }

        const blob = await response.blob();
        const url = URL.createObjectURL(blob);
        const link = document.createElement("a");
        link.href = url;
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(() => URL.revokeObjectURL(url), 1000);

        showToast("Laporan Word berjaya dijana.", "success");
    } catch (error) {
        console.error("Eksport laporan Word gagal:", error);
        showToast("Laporan gagal dijana. Sila cuba lagi.", "error");
    }

}


/* =========================================================
   SETTINGS
   Buat sementara simpan dalam browser sahaja.
   Belum masuk database.
========================================================= */

const saveSystemSettings =
    document.getElementById(
        "saveSystemSettings"
    );


if (saveSystemSettings) {

    saveSystemSettings.addEventListener(
        "click",
        () => {

            showToast(
                "Tetapan berjaya disimpan pada paparan ini.",
                "success"
            );

        }
    );

}


/* =========================================================
   LOGOUT
   Buat sementara UI sahaja.
========================================================= */

const logoutBtn =
    document.getElementById(
        "logoutBtn"
    );


if (logoutBtn) {

    logoutBtn.addEventListener(
        "click",
        () => {

            const confirmLogout =
                confirm(
                    "Adakah anda pasti mahu log keluar?"
                );


            if (!confirmLogout) {

                return;

            }


            window.location.href = "../logout.php";

        }
    );

}


/* =========================================================
   TOAST
========================================================= */

function showToast(
    message,
    type = "success"
) {

    const existingToast =
        document.querySelector(
            ".toast"
        );


    if (existingToast) {

        existingToast.remove();

    }


    const toast =
        document.createElement("div");


    toast.className =
        `toast ${type}`;


    toast.textContent =
        message;


    document.body.appendChild(
        toast
    );


    setTimeout(
        () => {

            toast.classList.add(
                "hide"
            );


            setTimeout(
                () => {

                    toast.remove();

                },
                300
            );

        },
        3000
    );

}


/* =========================================================
   CLOSE MODAL WITH ESC
========================================================= */

document.addEventListener(
    "keydown",
    event => {

        if (
            event.key === "Escape" &&
            alumniModal?.classList.contains("show")
        ) {

            closeAlumniModal();

        }

    }
);


/* =========================================================
   INITIALIZE SYSTEM
========================================================= */

async function initializeSystem() {

    console.log(
        "Memulakan Sistem Admin Alumni..."
    );


    /*
       Load alumni dahulu.
    */

    await loadAlumni();


    /*
       Kemudian load statistics.
    */

    await loadStats();


    /*
       Set chart kepada 5 tahun secara default.
    */

    if (chartFilter) {

        chartFilter.value = "5";

        await updateChartFilter();

    }


    console.log(
        "Sistem Admin Alumni sedia digunakan."
    );

}


/* =========================================================
   START SYSTEM
========================================================= */

initializeSystem();
