/**
 * Ruang Warga 021 - Application Scripts (versi perbaikan)
 * Catatan: semua data dari server dimasukkan lewat textContent / dataset, bukan innerHTML.
 */

/* ==========================================================================
   1. DATA MAPPING
   ========================================================================== */

// Harus identik dengan ENUM pengurus.jabatan & App\Models\Pengurus::JABATAN
const jabatanPengurusMapping = {
    penasehat: ["Penasehat"],
    ketua: ["Ketua RW 021"],
    sekretaris: ["Sekretaris"],
    bendahara: ["Bendahara"],
    seksi: ["Pembangunan & Infrastruktur", "Keamanan & Ketertiban", "Pemberdayaan Masyarakat", "Kepemudaan, Olah Raga & Seni", "Humas"],
    tim_pendukung: ["Team Kebersihan", "Hansip", "Karang Taruna", "PKK", "Posyandu"],
    ketua_rt: ["Ketua RT 001", "Ketua RT 002", "Ketua RT 003", "Ketua RT 004", "Ketua RT 005", "Ketua RT 006", "Ketua RT 007", "Ketua RT 008", "Ketua RT 009", "Ketua RT 010"],
};

// Harus identik dengan ENUM warga.pekerjaan & App\Models\Warga::PEKERJAAN
const pekerjaanMapping = {
    status_kondisi: ["Belum/Tidak Bekerja", "Mengurus Rumah Tangga", "Pelajar/Mahasiswa", "Pensiunan"],
    profesional: ["Karyawan Swasta", "Wiraswasta", "Pedagang", "Karyawan BUMN", "Karyawan BUMD", "Karyawan Honorer", "Perdagangan", "Pialang", "Manajer", "Konsultan", "Pengacara", "Notaris", "Akuntan", "Penterjemah", "Tenaga Tata Usaha"],
    aparatur: ["Pegawai Negeri Sipil (PNS)", "Tentara Nasional Indonesia (TNI)", "Kepolisian RI (POLRI)", "Perangkat Desa", "Kepala Desa", "Anggota DPR-RI", "Anggota DPD", "Anggota BPK", "Presiden", "Wakil Presiden", "Anggota Mahkamah Konstitusi", "Anggota Kabinet / Kementerian", "Duta Besar / Kepala Perwakilan", "Gubernur", "Wakil Gubernur", "Bupati", "Wakil Bupati", "Walikota", "Wakil Walikota", "Anggota DPRD Propinsi", "Anggota DPRD Kabupaten / Kota", "Anggota Lembaga Tinggi Lainnya"],
    industri: ["Industri", "Konstruksi", "Buruh Harian Lepas", "Pekerja Pengolahan, Kerajinan", "Mekanik", "Teknisi", "Operator", "Pilot", "Pelaut", "Sopir", "Transportasi"],
    pendidikan: ["Guru", "Dosen", "Peneliti", "Asisten Ahli"],
    kesehatan: ["Dokter", "Perawat", "Bidan", "Apoteker", "Psikiater / Psikolog", "Tabib", "Paraji"],
    jasa_perorangan: ["Pembantu Rumah Tangga", "Tukang Cukur", "Tukang Listrik", "Tukang Batu", "Tukang Kayu", "Tukang Sol Sepatu", "Tukang Las / Pandai Besi", "Tukang Jahit", "Tukang Gigi", "Penata Rias", "Penata Busana", "Penata Rambut", "Juru Masak", "Cheff"],
    media_seni: ["Arsitek", "Wartawan", "Seniman", "Artis", "Perancang Busana", "Penyiar Televisi", "Penyiar Radio", "Promotor Acara"],
    spiritual: ["Ustadz / Mubaligh", "Imam Masjid", "Pendeta", "Pastor", "Biarawati", "Paranormal"],
    pertanian: ["Petani / Pekebun", "Peternak", "Nelayan / Perikanan", "Buruh Tani / Perkebunan", "Buruh Nelayan / Perikanan", "Buruh Peternakan"],
    olahraga: ["Atlet"],
    lainnya: ["Lainnya"],
};

// Modal statis fasilitas (datanya dari kode sendiri, bukan input pengguna)
const modalData = {
    "peminjaman-balai": {
        category: "Balai RW 021 & Fasilitas",
        title: "Peminjaman & Sewa Gedung Balai RW 021",
        headerBg: "bg-purple-700",
        description: "Prosedur izin penggunaan dan peminjaman fasilitas Balai RW 021 Bojong Nangka untuk syukuran keluarga, rapat organisasi, sosialisasi dinas, dan kegiatan warga.",
        subitems: ["Penggunaan untuk Acara Syukuran / Pernikahan Warga", "Rapat RT, Karang Taruna, & Keagamaan", "Kegiatan Sosialisasi Pemerintah & Puskesmas"],
        requirements: ["Warga RW 021 / Penyewa Berizin Pengurus RT", "Menghubungi Sekretaris RW lebih dulu via WhatsApp", "Mematuhi Jam Operasional & Ketertiban Lingkungan"],
        schedule: "Balai Warga RW 021 RT 05 - Sesuai Pengajuan Jadwal Peminjaman",
        coordinator: "Galih Wirapati (Sekretaris RW - 087888872828)",
        wa: "https://wa.me/6287888872828",
    },
    "posyandu-info": {
        category: "Balai RW 021 & Fasilitas",
        title: "Layanan Posyandu Bunga Tanjung RW 021",
        headerBg: "bg-purple-700",
        description: "Pusat pelayanan kesehatan ibu, balita, dan lansia rutin yang diselenggarakan oleh kader Posyandu Bunga Tanjung RW 021.",
        subitems: ["Penimbangan & Pengukuran Tumbuh Kembang Balita", "Pemberian Makanan Tambahan (PMT) & Vitamin A", "Pemeriksaan Kesehatan Lansia & Cek Gula Darah/Tensi"],
        requirements: ["Membawa Buku KIA (Kartu Menuju Sehat / KMS)", "Warga RW 021 RT 01 - RT 10"],
        schedule: "Balai RW 021 Posyandu Bunga Tanjung - Setiap Minggu Ke-4 (08.00 - 11.30 WIB)",
        coordinator: "Pengurus Kader Posyandu Bunga Tanjung",
        wa: "https://wa.me/6282299007700",
    },
    "badminton-info": {
        category: "Balai RW 021 & Fasilitas",
        title: "Jadwal Olahraga & Badminton Indoor",
        headerBg: "bg-purple-700",
        description: "Penggunaan lapangan bulu tangkis indoor Balai RW 021 bagi perkumpulan PB warga, latihan Karate anak, dan Senam Jasmani.",
        subitems: ["PB DABO (Senin & Rabu 19.30 WIB)", "PB SELSAB (Selasa & Sabtu 19.30 WIB)", "Karang Taruna RW 021 (Jumat 19.30 WIB)", "Senam Sehat Jasmani (Rabu & Sabtu 07.00 WIB)", "Latihan Karate (Minggu 15.30 WIB)"],
        requirements: ["Wajib Menggunakan Sepatu Olahraga Indoor", "Menjaga Kebersihan & Mematikan Lampu Usai Pakai"],
        schedule: "Balai RW 021 Dasana Indah - Sesuai Pembagian Jadwal Klub",
        coordinator: "Khusairi (Humas & Keamanan RW - 081511322022)",
        wa: "https://wa.me/6281511322022",
    },
};

/* ==========================================================================
   2. HELPER
   ========================================================================== */

const $id = (id) => document.getElementById(id);

function setText(id, value, fallback = "-") {
    const el = $id(id);
    if (el) el.textContent = value !== undefined && value !== null && value !== "" ? value : fallback;
}

function showModal(id) {
    const m = $id(id);
    if (m) {
        m.classList.remove("hidden");
        document.body.style.overflow = "hidden";
    }
}

function hideModal(id) {
    const m = $id(id);
    if (m) m.classList.add("hidden");
    // kembalikan scroll hanya jika tidak ada modal lain yang masih terbuka
    const anyOpen = ["postModal", "detail-modal", "jadwal-modal", "detailModal", "importModal"]
        .some((x) => $id(x) && !$id(x).classList.contains("hidden"));
    if (!anyOpen) document.body.style.overflow = "";
}

function fillList(container, items, bullet = false) {
    if (!container) return;
    container.replaceChildren();
    items.forEach((t) => {
        const li = document.createElement("li");
        li.textContent = bullet ? `\u2022 ${t}` : t;
        container.appendChild(li);
    });
}

/* ==========================================================================
   3. MODAL
   ========================================================================== */

// --- A. Galeri foto (dipanggil dari klik kartu .galeri-card) ---
function openModal(imageSrc, title, date, description, categoryLabel) {
    const img = $id("modalImage");
    if (img) img.src = imageSrc;
    setText("modalTitle", title);
    setText("modalDate", date);
    setText("modalDescription", description, "Tidak ada deskripsi tambahan.");
    setText("modalCategory", categoryLabel, "Kegiatan");
    showModal("postModal");
}
function closeModal() { hideModal("postModal"); }

// --- B. Fasilitas statis ---
function openFacilityModal(key) {
    const d = modalData[key];
    if (!d) return;

    setText("modal-category", d.category);
    setText("modal-title", d.title);
    const header = $id("modal-header-bg");
    if (header) header.className = `px-6 py-5 ${d.headerBg} text-white flex justify-between items-center`;
    setText("modal-description", d.description);
    fillList($id("modal-subitems"), d.subitems);
    fillList($id("modal-requirements"), d.requirements, true);
    setText("modal-schedule", d.schedule);
    setText("modal-coordinator", d.coordinator);
    const wa = $id("modal-wa-btn");
    if (wa) wa.href = d.wa;

    showModal("detail-modal");
}
function closeFacilityModal() { hideModal("detail-modal"); }

// --- C. Jadwal kegiatan rutin (data dari DB -> aman: textContent) ---
function openDynamicJadwalModal(data) {
    if (!data) return;

    const category = (data.kategori || "administrasi").toLowerCase();
    const bg = {
        administrasi: "bg-purple-700", kebersihan: "bg-emerald-700", keamanan: "bg-amber-700",
        sosial: "bg-rose-700", keagamaan: "bg-blue-700",
    }[category] || "bg-purple-700";

    setText("jmodal-category", `Kategori: ${category.toUpperCase()}`);
    setText("jmodal-title", data.nama_kegiatan, "Detail Kegiatan");
    const header = $id("jmodal-header-bg");
    if (header) header.className = `px-6 py-5 ${bg} text-white flex justify-between items-center transition-colors`;
    setText("jmodal-description", data.deskripsi_singkat, "Tidak ada catatan deskripsi tambahan untuk kegiatan ini.");

    const frekBox = $id("jmodal-frekuensi-box");
    if (frekBox) {
        const frek = (data.keterangan_frekuensi || "").trim();
        if (frek) { setText("jmodal-frekuensi", frek); frekBox.classList.remove("hidden"); }
        else frekBox.classList.add("hidden");
    }

    setText("jmodal-requirements", (data.persyaratan_ketentuan || "").trim(), "Terbuka untuk seluruh warga RW 021. Berpakaian sopan dan rapi.");

    const sched = $id("jmodal-schedule");
    if (sched) {
        const hari = data.hari ? data.hari.charAt(0).toUpperCase() + data.hari.slice(1) : "-";
        sched.replaceChildren();
        [["Hari", hari], ["Waktu", data.waktu_pelaksanaan || "-"], ["Lokasi", data.lokasi || "Wilayah RW 021"]].forEach(([k, v]) => {
            const b = document.createElement("strong");
            b.textContent = `${k}: `;
            sched.append(b, v, document.createElement("br"));
        });
    }

    showModal("jadwal-modal");
}
function closeJadwalModal() { hideModal("jadwal-modal"); }

// --- D. Detail penduduk (admin) ---
function showDetailModal(data) {
    if (!data) return;

    setText("m-nama", data.nama);
    setText("m-status-verifikasi", (data.status_verifikasi || "verified").toUpperCase());
    setText("m-nik", data.nik_readable);
    setText("m-nik-kk", data.nik_kk_readable);

    const statusMap = { kepala_keluarga: "Kepala Keluarga", istri: "Istri", anak: "Anak", orang_tua: "Orang Tua / Mertua", famili_lain: "Famili Lain / Lainnya" };
    setText("m-status-keluarga", statusMap[(data.status_keluarga || "").toLowerCase()] || "Famili Lain");

    const tempat = data.tempat_lahir && data.tempat_lahir !== "-" ? data.tempat_lahir : "";
    const tgl = data.tanggal_lahir && data.tanggal_lahir !== "-" ? data.tanggal_lahir : "";
    setText("m-ttl", [tempat, tgl].filter(Boolean).join(", "));

    setText("m-jk", data.jenis_kelamin === "L" ? "Laki-laki" : data.jenis_kelamin === "P" ? "Perempuan" : "-");
    setText("m-alamat", data.alamat_formatted || `${data.blok || "-"} No. ${data.nomor || "-"}`);
    setText("m-rt", `RT ${String(parseInt(data.rt, 10) || 1).padStart(2, "0")}`);
    setText("m-agama-pekerjaan", `${data.agama && data.agama !== "-" ? data.agama.toUpperCase() : "-"} / ${data.pekerjaan || "-"}`);

    showModal("detailModal");
}
function closeDetailModal() { hideModal("detailModal"); }

// --- E. Import CSV ---
function openImportModal() { showModal("importModal"); }
function closeImportModal() { hideModal("importModal"); }

/* ==========================================================================
   4. TAB & FILTER REALTIME
   ========================================================================== */

function toggleVisiMisi(tab) {
    const visiBtn = $id("tab-visi-btn"), misiBtn = $id("tab-misi-btn");
    const visi = $id("content-visi"), misi = $id("content-misi");
    if (!visiBtn || !misiBtn || !visi || !misi) return;

    const on = "px-6 py-3 font-bold text-sm rounded-t-xl transition-all shadow-sm bg-purple-600 text-white border-t border-x border-purple-600";
    const off = "px-6 py-3 font-bold text-sm rounded-t-xl transition-all shadow-sm bg-gray-100 text-gray-600 hover:bg-gray-200 border-t border-x border-gray-200";

    visiBtn.className = tab === "visi" ? on : off;
    misiBtn.className = tab === "visi" ? off : on;
    visi.classList.toggle("hidden", tab !== "visi");
    misi.classList.toggle("hidden", tab === "visi");
}

function switchTab(type) {
    const vBtn = $id("tab-verified-btn"), pBtn = $id("tab-pending-btn");
    const vContent = $id("tab-verified-content"), pContent = $id("tab-pending-content");
    if (!vBtn || !pBtn || !vContent || !pContent) return;

    const on = "px-5 py-3 text-sm font-bold border-b-2 border-purple-600 text-purple-600 flex items-center gap-2 transition";
    const off = "px-5 py-3 text-sm font-bold border-b-2 border-transparent text-gray-500 hover:text-purple-600 flex items-center gap-2 transition";

    vBtn.className = type === "verified" ? on : off;
    pBtn.className = type === "verified" ? off : on;
    vContent.classList.toggle("hidden", type !== "verified");
    pContent.classList.toggle("hidden", type === "verified");

    filterWargaRealtime();
}

function applyRowFilter({ rowSelector, scope = document, query = "", checks = [], emptyId }) {
    const rows = scope.querySelectorAll(rowSelector);
    let visible = 0;
    rows.forEach((row) => {
        const ok = (!query || row.textContent.toLowerCase().includes(query)) && checks.every((fn) => fn(row));
        row.style.display = ok ? "" : "none";
        if (ok) visible++;
    });
    const empty = typeof emptyId === "string" ? scope.querySelector("#" + emptyId) || $id(emptyId) : null;
    if (empty) empty.classList.toggle("hidden", !(visible === 0 && rows.length > 0));
}

function filterWargaRealtime() {
    const search = $id("searchInput"), rtSel = $id("rtFilterSelect");
    if (!search || !rtSel) return;

    const scope = document.querySelector("#tab-verified-content:not(.hidden), #tab-pending-content:not(.hidden)");
    if (!scope) return;

    const rt = rtSel.value;
    applyRowFilter({
        rowSelector: "tbody tr.warga-row",
        scope,
        query: search.value.toLowerCase().trim(),
        checks: [(row) => rt === "" || String(row.dataset.rt) === String(rt)],
        emptyId: scope.id === "tab-verified-content" ? "emptyVerifiedState" : "emptyPendingState",
    });
}

function filterGaleriRealtime() {
    const s = $id("searchGaleri"), k = $id("filterKategoriGaleri");
    if (!s || !k) return;
    applyRowFilter({
        rowSelector: ".galeri-row", query: s.value.toLowerCase().trim(),
        checks: [(r) => !k.value || r.dataset.kategori === k.value.toLowerCase()],
        emptyId: "emptyGaleriSearchState",
    });
}

function filterPengumumanRealtime() {
    const s = $id("searchPengumuman"), k = $id("filterKategoriPengumuman"), st = $id("filterStatusPengumuman");
    if (!s || !k || !st) return;
    applyRowFilter({
        rowSelector: ".pengumuman-row", query: s.value.toLowerCase().trim(),
        checks: [(r) => !k.value || (r.dataset.kategori || "").toLowerCase() === k.value.toLowerCase(),
                 (r) => !st.value || (r.dataset.status || "").toLowerCase() === st.value.toLowerCase()],
        emptyId: "emptyPengumumanSearchState",
    });
}

// DIPERBAIKI: sebelumnya dipanggil view tapi tidak ada
function filterKegiatanRealtime() {
    const s = $id("searchKegiatan"), h = $id("filterHariKegiatan"), k = $id("filterKategoriKegiatan");
    if (!s || !h || !k) return;
    applyRowFilter({
        rowSelector: ".kegiatan-row", query: s.value.toLowerCase().trim(),
        checks: [(r) => !h.value || r.dataset.hari === h.value, (r) => !k.value || r.dataset.kategori === k.value],
        emptyId: "emptyKegiatanSearchState",
    });
}

function filterNotulensiRealtime() {
    const s = $id("searchNotulensi"), k = $id("filterKategoriNotulensi");
    if (!s || !k) return;
    applyRowFilter({
        rowSelector: ".notulensi-row", query: s.value.toLowerCase().trim(),
        checks: [(r) => !k.value || r.dataset.kategori === k.value.toLowerCase()],
        emptyId: "emptyNotulensiSearchState",
    });
}

/* ==========================================================================
   5. DROPDOWN BERTINGKAT
   ========================================================================== */

function populatePekerjaan(category, selected = "") {
    const sel = $id("selectPekerjaan");
    if (!sel) return;
    sel.replaceChildren();
    (pekerjaanMapping[category] || []).forEach((p) => {
        const opt = new Option(p, p);
        if (p.toLowerCase() === selected.toLowerCase()) opt.selected = true;
        sel.appendChild(opt);
    });
}

function findCategoryByPekerjaan(target) {
    if (!target) return "profesional";
    for (const [cat, list] of Object.entries(pekerjaanMapping)) {
        if (list.some((i) => i.toLowerCase() === target.toLowerCase())) return cat;
    }
    return null; // tidak ditemukan -> jangan menimpa data diam-diam
}

function initDependentPekerjaan() {
    const kat = $id("selectKategoriPekerjaan"), pek = $id("selectPekerjaan");
    if (!kat || !pek) return;

    kat.onchange = function () { populatePekerjaan(this.value); };

    const target = window.currentPekerjaan || "Karyawan Swasta";
    const found = findCategoryByPekerjaan(target);
    const cat = found || "lainnya";

    kat.value = cat;
    populatePekerjaan(cat, target);

    // Nilai lama tidak ada di daftar: tampilkan apa adanya supaya tidak tertimpa saat disimpan
    if (!found && target) {
        const opt = new Option(`${target} (nilai tersimpan)`, target, true, true);
        pek.insertBefore(opt, pek.firstChild);
        pek.value = target;
    }
}

function populateJabatan(category, selected = "") {
    const sel = $id("selectJabatan");
    if (!sel) return;
    sel.replaceChildren();
    (jabatanPengurusMapping[category] || []).forEach((j) => {
        const opt = new Option(j, j);
        if (j === selected) opt.selected = true;
        sel.appendChild(opt);
    });
}

/* ==========================================================================
   6. HALAMAN KHUSUS (pilih warga untuk pengurus, dropzone foto)
   ========================================================================== */

// DIPERBAIKI: sebelumnya selectWarga() tidak ada, jadi warga_id tidak pernah terisi
function initPilihWarga() {
    const list = $id("wargaListContainer");
    if (!list) return;

    const input = $id("searchWargaInput"), rtSel = $id("filterRt");
    const cards = list.querySelectorAll(".warga-card");
    const noMsg = $id("noWargaMsg"), hidden = $id("selectedWargaId");

    const apply = () => {
        const q = (input?.value || "").toLowerCase().trim(), rt = rtSel?.value || "";
        let n = 0;
        cards.forEach((c) => {
            const ok = (!q || (c.dataset.search || "").includes(q)) && (!rt || c.dataset.rt === rt);
            c.style.display = ok ? "" : "none";
            if (ok) n++;
        });
        noMsg?.classList.toggle("hidden", n > 0);
    };
    input?.addEventListener("input", apply);
    rtSel?.addEventListener("change", apply);

    cards.forEach((c) => c.addEventListener("click", () => {
        hidden.value = c.dataset.id;
        cards.forEach((x) => x.querySelector(".check-icon")?.classList.add("hidden"));
        c.querySelector(".check-icon")?.classList.remove("hidden");
        setText("selectedWargaText", "Warga Terpilih: " + c.dataset.nama);
        $id("selectedWargaBadge")?.classList.remove("hidden");
    }));

    hidden?.form?.addEventListener("submit", (e) => {
        if (!hidden.value) { e.preventDefault(); alert("Pilih warga terlebih dahulu."); }
    });
}

// DIPERBAIKI: handleFileSelect / removeFile sebelumnya tidak ada
function initDropzone() {
    const input = $id("file-input"), zone = $id("dropzone");
    if (!input || !zone) return;

    const MAX = 10 * 1024 * 1024, OK = ["image/jpeg", "image/png", "image/webp"];

    window.handleFileSelect = (e) => {
        const f = e.target.files[0];
        if (!f) return;
        if (!OK.includes(f.type) || f.size > MAX) {
            alert("Gunakan JPG/PNG/WEBP, maksimal 10 MB.");
            input.value = "";
            return;
        }
        $id("preview-image").src = URL.createObjectURL(f);
        setText("file-name", f.name);
        $id("dropzone-empty").classList.add("hidden");
        $id("dropzone-preview").classList.remove("hidden");
    };

    window.removeFile = () => {
        input.value = "";
        $id("dropzone-preview").classList.add("hidden");
        $id("dropzone-empty").classList.remove("hidden");
    };

    ["dragover", "drop"].forEach((ev) => zone.addEventListener(ev, (e) => e.preventDefault()));
    zone.addEventListener("drop", (e) => {
        if (e.dataTransfer.files.length) {
            input.files = e.dataTransfer.files;
            window.handleFileSelect({ target: input });
        }
    });
}

/* ==========================================================================
   7. CHART.JS
   ========================================================================== */

function initDemographicCharts() {
    if (typeof Chart === "undefined") return;

    const font = { family: "Plus Jakarta Sans" };
    const num = (arr) => (Array.isArray(arr) ? arr.map(Number) : []);

    const bar = $id("barChartRt");
    if (bar && window.chartBarLabels) {
        new Chart(bar.getContext("2d"), {
            type: "bar",
            data: {
                labels: window.chartBarLabels,
                datasets: [
                    { label: "Jumlah KK", data: num(window.chartBarKk), backgroundColor: "#9333ea", borderRadius: 6 },
                    { label: "Jumlah Jiwa", data: num(window.chartBarJiwa), backgroundColor: "#059669", borderRadius: 6 },
                ],
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: "top", labels: { font: { ...font, weight: "bold" } } }, tooltip: { backgroundColor: "#1e1b4b" } },
                scales: { y: { beginAtZero: true, grid: { color: "#f3f4f6" }, ticks: { precision: 0, font } }, x: { grid: { display: false }, ticks: { font: { ...font, weight: "bold" } } } },
            },
        });
    }

    const pie = $id("pieChartUsia");
    if (pie && window.chartUsiaData) {
        new Chart(pie.getContext("2d"), {
            type: "pie",
            data: {
                // sama dengan batas di StatistikController
                labels: ["Anak (<12 thn)", "Remaja (12-25 thn)", "Dewasa (26-59 thn)", "Lansia (60+ thn)"],
                datasets: [{ data: num(window.chartUsiaData), backgroundColor: ["#c084fc", "#38bdf8", "#7e22ce", "#f59e0b"], borderWidth: 2, borderColor: "#ffffff" }],
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: {
                    legend: { position: "bottom", labels: { font: { ...font, weight: "600" }, padding: 15 } },
                    tooltip: {
                        backgroundColor: "#1e1b4b",
                        callbacks: {
                            label(ctx) {
                                const total = ctx.dataset.data.reduce((a, b) => a + b, 0) || 1;
                                return ` ${ctx.label}: ${ctx.raw} Jiwa (${((ctx.raw / total) * 100).toFixed(1)}%)`;
                            },
                        },
                    },
                },
            },
        });
    }

    const gender = $id("pieChartGender");
    if (gender && window.chartGenderData) {
        new Chart(gender.getContext("2d"), {
            type: "doughnut",
            data: { labels: ["Laki-laki", "Perempuan"], datasets: [{ data: num(window.chartGenderData), backgroundColor: ["#2563eb", "#ec4899"], borderWidth: 3, borderColor: "#ffffff" }] },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: "bottom", labels: { font: { ...font, weight: "600" }, padding: 12 } } } },
        });
    }
}

/* ==========================================================================
   8. INISIALISASI
   ========================================================================== */

document.addEventListener("DOMContentLoaded", function () {
    // ESC menutup semua modal
    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape") { closeModal(); closeFacilityModal(); closeJadwalModal(); closeDetailModal(); closeImportModal(); }
    });

    // Klik backdrop menutup modal
    [["postModal", closeModal], ["detail-modal", closeFacilityModal], ["jadwal-modal", closeJadwalModal],
     ["detailModal", closeDetailModal], ["importModal", closeImportModal]].forEach(([id, fn]) => {
        const el = $id(id);
        if (el) el.addEventListener("click", (e) => { if (e.target === el) fn(); });
    });

    // Delegasi klik untuk elemen yang membawa data lewat atribut data-* (tanpa onclick inline)
    document.addEventListener("click", (e) => {
        const detail = e.target.closest("[data-detail-warga]");
        if (detail) {
            try { showDetailModal(JSON.parse(detail.dataset.detailWarga)); } catch (_) { /* abaikan */ }
            return;
        }
        const card = e.target.closest(".galeri-card");
        if (card) {
            const d = card.dataset;
            openModal(d.img, d.judul, d.tanggal, d.deskripsi, d.kategori);
        }
    });

    // Buka modal fasilitas lewat ?detail=
    const detailKey = new URLSearchParams(window.location.search).get("detail");
    if (detailKey && modalData[detailKey]) openFacilityModal(detailKey);

    initDependentPekerjaan();

    const kategoriPengurus = $id("selectKategori");
    if (kategoriPengurus) {
        kategoriPengurus.addEventListener("change", function () { populateJabatan(this.value); });
        populateJabatan(kategoriPengurus.value, window.currentJabatan || "");
    }

    initPilihWarga();
    initDropzone();
    initDemographicCharts();
});
