let activeToken = null;
let activeUser = null;

// Data simulasi lokal (sinkron dengan DatabaseSeeder Laravel)
const simDb = {
  users: {
    "staf.keuangan@umbp.test": { name: "Rina Kartika (Staf Keuangan)", role: "staf_keuangan", nim: null },
    "siakad.service@umbp.test": { name: "Service Account SIAKAD", role: "admin_siakad", nim: null },
    "ahmad.fauzi@mhs.umbp.test": { name: "Ahmad Fauzi", role: "mahasiswa", nim: "IK2399001" },
    "siti.aminah@mhs.umbp.test": { name: "Siti Aminah", role: "mahasiswa", nim: "IK2399002" },
  },
  tagihan: {
    IK2399001: {
      id_tagihan: "INV-20261-IK0042",
      nim: "IK2399001",
      nama_mahasiswa: "Ahmad Fauzi",
      kode_semester: "20261",
      nomor_va: "8881020261001",
      nominal_tagihan: 2750000,
      jumlah_terbayar: 2750000,
      sisa_tagihan: 0,
      status_pembayaran: "LUNAS",
      batas_dispensasi: null,
      keterangan: "Tagihan UKT semester aktif telah lunas. Akses pengisian KRS dibuka.",
      riwayat: [
        { tipe_peristiwa: "PELUNASAN", status_sebelum: "BELUM_LUNAS", status_sesudah: "LUNAS", nominal_perubahan: 2750000, aktor: "Rina Kartika", waktu_kejadian: "2026-12-16T19:00:00+08:00", keterangan: "Pembayaran lunas via VIRTUAL_ACCOUNT_BRI." }
      ]
    },
    IK2399002: {
      id_tagihan: "INV-20261-IK0043",
      nim: "IK2399002",
      nama_mahasiswa: "Siti Aminah",
      kode_semester: "20261",
      nomor_va: "8881020261002",
      nominal_tagihan: 2750000,
      jumlah_terbayar: 0,
      sisa_tagihan: 2750000,
      status_pembayaran: "BELUM_LUNAS",
      batas_dispensasi: null,
      keterangan: "Terdapat tunggakan UKT sebesar Rp 2.750.000. Silakan selesaikan pembayaran atau ajukan dispensasi ke Bagian Keuangan.",
      riwayat: [
        { tipe_peristiwa: "PENERBITAN_TAGIHAN", status_sebelum: null, status_sesudah: "BELUM_LUNAS", nominal_perubahan: 2750000, aktor: "Rina Kartika", waktu_kejadian: "2026-12-01T08:00:00+08:00", keterangan: "Tagihan UKT semester 20261 diterbitkan." }
      ]
    },
    IK2399003: {
      id_tagihan: "INV-20261-IK0044",
      nim: "IK2399003",
      nama_mahasiswa: "Budi Santoso",
      kode_semester: "20261",
      nomor_va: "8881020261003",
      nominal_tagihan: 2750000,
      jumlah_terbayar: 0,
      sisa_tagihan: 2750000,
      status_pembayaran: "DISPENSASI",
      batas_dispensasi: "2027-01-21",
      keterangan: "Mahasiswa memiliki dispensasi aktif (SK-DSP/KEU/2026/015). Akses KRS dibuka sementara.",
      riwayat: [
        { tipe_peristiwa: "PERSETUJUAN_DISPENSASI", status_sebelum: "BELUM_LUNAS", status_sesudah: "DISPENSASI", nominal_perubahan: 0, aktor: "Rina Kartika", waktu_kejadian: "2026-12-10T10:30:00+08:00", keterangan: "Dispensasi disetujui (Surat: SK-DSP/KEU/2026/015)." }
      ]
    }
  },
  idem: {}
};

const viewMeta = {
  home: ["Menu Utama", "Sistem Integrasi Akademik & Keuangan Mahasiswa"],
  krs: ["Cek Kelayakan KRS", "Verifikasi status pembayaran UKT & riwayat tagihan mahasiswa"],
  pembayaran: ["Konfirmasi Pembayaran", "Pencatatan pembayaran atomik dengan proteksi X-Idempotency-Key"],
  dispensasi: ["Dispensasi UKT", "Halaman khusus staf keuangan untuk persetujuan penundaan pembayaran"],
  inspector: ["Koneksi & Log API", "Monitor request dan response JSON secara real-time"],
};

function switchView(viewId) {
  document.querySelectorAll(".view-page").forEach((p) => p.classList.remove("active"));
  document.querySelectorAll(".nav-btn").forEach((b) => b.classList.remove("active"));
  const target = document.getElementById(`view-${viewId}`);
  const btn = document.querySelector(`.nav-btn[data-view="${viewId}"]`);
  if (target) target.classList.add("active");
  if (btn) btn.classList.add("active");
  if (viewMeta[viewId]) {
    document.getElementById("pageTitle").textContent = viewMeta[viewId][0];
    document.getElementById("pageSub").textContent = viewMeta[viewId][1];
  }
}

document.querySelectorAll(".nav-btn").forEach((btn) => {
  btn.addEventListener("click", () => switchView(btn.dataset.view));
});
document.querySelectorAll("[data-goto]").forEach((el) => {
  el.addEventListener("click", () => switchView(el.dataset.goto));
});
document.querySelectorAll("[data-nim]").forEach((btn) => {
  btn.addEventListener("click", () => {
    document.getElementById("cekNim").value = btn.dataset.nim;
  });
});

function formatRp(num) {
  return "Rp " + Number(num || 0).toLocaleString("id-ID");
}

function logInspector(method, url, status, body, replayHeader = null) {
  const el = document.getElementById("inspector");
  const headerInfo = replayHeader !== null ? `\nX-Idempotent-Replay: ${replayHeader}` : "";
  el.textContent = `${method} ${url}\nHTTP ${status}${headerInfo}\n\n${JSON.stringify(body, null, 2)}`;
}

async function apiRequest(method, path, body = null, extraHeaders = {}) {
  const baseUrl = document.getElementById("baseUrl").value.replace(/\/$/, "");
  const isSim = document.getElementById("simMode").checked;
  const fullUrl = `${baseUrl}${path}`;

  if (!isSim) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 4000);
    try {
      const headers = {
        Accept: "application/json",
        "Content-Type": "application/json",
        ...extraHeaders,
      };
      if (activeToken) headers.Authorization = `Bearer ${activeToken}`;
      const res = await fetch(fullUrl, {
        method,
        headers,
        body: body ? JSON.stringify(body) : undefined,
        signal: controller.signal,
      });
      const replay = res.headers.get("X-Idempotent-Replay");
      const data = await res.json();
      logInspector(method, fullUrl, res.status, data, replay);
      return { status: res.status, data, replay };
    } catch (err) {
      const msg = {
        status: "error",
        code: 503,
        error_code: "NETWORK_OR_TIMEOUT",
        message: "Layanan SIMKEU tidak dapat dijangkau. Pastikan php artisan serve berjalan di http://127.0.0.1:8000.",
      };
      logInspector(method, fullUrl, 503, msg);
      return { status: 503, data: msg, replay: null };
    } finally {
      clearTimeout(timer);
    }
  }

  // Simulasi lokal
  if (path === "/auth/login") {
    const u = simDb.users[body.email];
    const resp = { status: "success", code: 200, data: { token: `sim-token-${u.role}`, user: u } };
    logInspector(method, fullUrl, 200, resp);
    return { status: 200, data: resp, replay: null };
  }
  if (!activeUser) {
    const err = { status: "error", code: 401, error_code: "UNAUTHENTICATED", message: "Silakan login terlebih dahulu di Menu Utama." };
    logInspector(method, fullUrl, 401, err);
    return { status: 401, data: err, replay: null };
  }
  if (path.startsWith("/keuangan/kelayakan-krs/")) {
    const nim = path.split("/")[3].split("?")[0];
    const t = simDb.tagihan[nim];
    if (!t) {
      const err = { status: "error", code: 404, error_code: "STUDENT_BILL_NOT_FOUND", message: `Tagihan untuk NIM '${nim}' tidak ditemukan.` };
      logInspector(method, fullUrl, 404, err);
      return { status: 404, data: err, replay: null };
    }
    if (activeUser.role === "mahasiswa" && activeUser.nim !== nim) {
      const err = { status: "error", code: 403, error_code: "FORBIDDEN", message: "Akses ditolak (Anti-IDOR). Mahasiswa hanya dapat membaca tagihan miliknya sendiri." };
      logInspector(method, fullUrl, 403, err);
      return { status: 403, data: err, replay: null };
    }
    const layak = t.status_pembayaran === "LUNAS" || t.status_pembayaran === "DISPENSASI";
    const resp = { status: "success", code: 200, data: { ...t, layak_krs: layak } };
    logInspector(method, fullUrl, 200, resp);
    return { status: 200, data: resp, replay: null };
  }
  if (path.includes("/riwayat")) {
    const id = path.split("/")[3];
    const t = Object.values(simDb.tagihan).find((x) => x.id_tagihan === id);
    if (!t) {
      const err = { status: "error", code: 404, error_code: "STUDENT_BILL_NOT_FOUND", message: "ID tagihan tidak ditemukan." };
      logInspector(method, fullUrl, 404, err);
      return { status: 404, data: err, replay: null };
    }
    if (activeUser.role === "mahasiswa" && activeUser.nim !== t.nim) {
      const err = { status: "error", code: 403, error_code: "FORBIDDEN", message: "Akses ditolak (Anti-IDOR)." };
      logInspector(method, fullUrl, 403, err);
      return { status: 403, data: err, replay: null };
    }
    const resp = { status: "success", code: 200, data: { id_tagihan: t.id_tagihan, nim: t.nim, status_pembayaran: t.status_pembayaran, riwayat: t.riwayat } };
    logInspector(method, fullUrl, 200, resp);
    return { status: 200, data: resp, replay: null };
  }
  if (path === "/keuangan/pembayaran/konfirmasi") {
    if (!["staf_keuangan", "admin_siakad"].includes(activeUser.role)) {
      const err = { status: "error", code: 403, error_code: "FORBIDDEN", message: "Hanya staf keuangan atau service account SIAKAD." };
      logInspector(method, fullUrl, 403, err);
      return { status: 403, data: err, replay: null };
    }
    const key = extraHeaders["X-Idempotency-Key"];
    if (simDb.idem[key]) {
      logInspector(method, fullUrl, 201, simDb.idem[key], "true");
      return { status: 201, data: simDb.idem[key], replay: "true" };
    }
    const t = simDb.tagihan[body.nim];
    if (!t || t.sisa_tagihan === 0) {
      const err = { status: "error", code: 409, error_code: "CONFLICT", message: "Tagihan tidak ditemukan atau sudah LUNAS." };
      logInspector(method, fullUrl, 409, err);
      return { status: 409, data: err, replay: null };
    }
    t.jumlah_terbayar += Number(body.jumlah_bayar);
    t.sisa_tagihan = Math.max(0, t.nominal_tagihan - t.jumlah_terbayar);
    if (t.sisa_tagihan === 0) t.status_pembayaran = "LUNAS";
    t.riwayat.unshift({
      tipe_peristiwa: t.status_pembayaran === "LUNAS" ? "PELUNASAN" : "PEMBAYARAN_SEBAGIAN",
      status_sebelum: "BELUM_LUNAS",
      status_sesudah: t.status_pembayaran,
      nominal_perubahan: Number(body.jumlah_bayar),
      aktor: activeUser.name,
      waktu_kejadian: new Date().toISOString(),
      keterangan: `Konfirmasi pembayaran (key: ${key}).`,
    });
    const resp = {
      status: "success",
      code: 201,
      message: t.status_pembayaran === "LUNAS" ? "Pembayaran lunas." : "Pembayaran sebagian tercatat.",
      data: { id_transaksi: `TRX-SIM-${Date.now()}`, id_tagihan: t.id_tagihan, status_pembayaran: t.status_pembayaran, jumlah_terbayar: t.jumlah_terbayar, sisa_tagihan: t.sisa_tagihan },
    };
    simDb.idem[key] = resp;
    logInspector(method, fullUrl, 201, resp, "false");
    return { status: 201, data: resp, replay: "false" };
  }
  if (path === "/keuangan/dispensasi") {
    if (!["staf_keuangan", "kepala_bagian_keuangan"].includes(activeUser.role)) {
      const err = { status: "error", code: 403, error_code: "FORBIDDEN", message: "Hanya staf keuangan yang dapat menyetujui dispensasi." };
      logInspector(method, fullUrl, 403, err);
      return { status: 403, data: err, replay: null };
    }
    const t = simDb.tagihan[body.nim];
    if (!t || t.status_pembayaran === "LUNAS") {
      const err = { status: "error", code: 409, error_code: "CONFLICT", message: "Tagihan sudah LUNAS atau tidak ditemukan." };
      logInspector(method, fullUrl, 409, err);
      return { status: 409, data: err, replay: null };
    }
    t.status_pembayaran = "DISPENSASI";
    t.batas_dispensasi = body.batas_berlaku;
    t.riwayat.unshift({
      tipe_peristiwa: "PERSETUJUAN_DISPENSASI",
      status_sebelum: "BELUM_LUNAS",
      status_sesudah: "DISPENSASI",
      nominal_perubahan: 0,
      aktor: activeUser.name,
      waktu_kejadian: new Date().toISOString(),
      keterangan: `Surat: ${body.nomor_surat_dispensasi}`,
    });
    const resp = { status: "success", code: 201, message: "Dispensasi berhasil disetujui.", data: { id_dispensasi: `DSP-SIM-${Date.now()}`, nim: t.nim, status_dispensasi: "AKTIF", batas_berlaku: body.batas_berlaku, layak_krs: true } };
    logInspector(method, fullUrl, 201, resp);
    return { status: 201, data: resp, replay: null };
  }
}

// LOGIN & LOGOUT
document.getElementById("btnLogin").onclick = async () => {
  const res = await apiRequest("POST", "/auth/login", {
    email: document.getElementById("loginEmail").value,
    password: document.getElementById("loginPassword").value,
  });
  const box = document.getElementById("authStatus");
  if (res.status === 200) {
    activeToken = res.data.data.token;
    activeUser = res.data.data.user;
    box.className = "alert ok";
    box.innerHTML = `<span class="badge ok">AKTIF</span> Login berhasil sebagai <strong>${activeUser.name}</strong> (<code>${activeUser.role}</code>).`;
    document.getElementById("statusDot").classList.add("online");
    document.getElementById("topUserText").textContent = `${activeUser.name} (${activeUser.role})`;
    document.getElementById("btnLogout").style.display = "inline-block";
  } else {
    box.className = "alert danger";
    box.innerHTML = `<span class="badge danger">${res.status}</span> ${res.data.message}`;
  }
};

document.getElementById("btnLogout").onclick = async () => {
  if (activeToken && !document.getElementById("simMode").checked) {
    await apiRequest("POST", "/auth/logout");
  }
  activeToken = null;
  activeUser = null;
  document.getElementById("statusDot").classList.remove("online");
  document.getElementById("topUserText").textContent = "Belum Login";
  document.getElementById("btnLogout").style.display = "none";
  const box = document.getElementById("authStatus");
  box.className = "alert";
  box.textContent = "Anda telah logout.";
};

// CEK KELAYAKAN KRS
document.getElementById("btnCekKrs").onclick = async () => {
  const nim = document.getElementById("cekNim").value.trim();
  const sem = document.getElementById("cekSemester").value.trim();
  const res = await apiRequest("GET", `/keuangan/kelayakan-krs/${encodeURIComponent(nim)}?kode_semester=${encodeURIComponent(sem)}`);
  const area = document.getElementById("krsDetailArea");

  if (res.status === 200) {
    const d = res.data.data;
    const cls = d.layak_krs ? (d.status_pembayaran === "LUNAS" ? "ok" : "warn") : "danger";
    area.innerHTML = `
      <div class="krs-banner ${cls}">
        <div>
          <span class="badge ${cls}">${d.status_pembayaran}</span>
          <h3 style="margin:6px 0 2px;border:none;padding:0;color:inherit;">${d.nama_mahasiswa || d.nim} (${d.nim})</h3>
          <div style="font-size:12.5px;">${d.keterangan || ""}</div>
        </div>
        <div style="text-align:right;">
          <div style="font-size:11px;text-transform:uppercase;font-weight:700;">Kelayakan KRS</div>
          <div style="font-size:22px;font-weight:800;">${d.layak_krs ? "LAYAK" : "BELUM LAYAK"}</div>
        </div>
      </div>
      <div class="stat-grid">
        <div class="stat-item"><span>ID Tagihan</span><strong>${d.id_tagihan || "-"}</strong></div>
        <div class="stat-item"><span>Nomor VA</span><strong>${d.nomor_va || "-"}</strong></div>
        <div class="stat-item"><span>Nominal Tagihan</span><strong>${formatRp(d.nominal_tagihan)}</strong></div>
        <div class="stat-item"><span>Sudah Terbayar</span><strong>${formatRp(d.jumlah_terbayar)}</strong></div>
        <div class="stat-item"><span>Sisa Tagihan</span><strong>${formatRp(d.sisa_tagihan)}</strong></div>
        <div class="stat-item"><span>Batas Dispensasi</span><strong>${d.batas_dispensasi || "-"}</strong></div>
      </div>
    `;
  } else {
    area.innerHTML = `<div class="alert danger"><span class="badge danger">${res.status}</span> ${res.data.message}</div>`;
  }
};

// RIWAYAT TAGIHAN (LANGSUNG JADI TABEL RAPI!)
document.getElementById("btnRiwayat").onclick = async () => {
  const nim = document.getElementById("cekNim").value.trim();
  const sem = document.getElementById("cekSemester").value.trim();
  const area = document.getElementById("riwayatArea");

  const cek = await apiRequest("GET", `/keuangan/kelayakan-krs/${encodeURIComponent(nim)}?kode_semester=${encodeURIComponent(sem)}`);
  if (cek.status !== 200) {
    area.innerHTML = `<div class="alert danger"><span class="badge danger">${cek.status}</span> ${cek.data.message}</div>`;
    return;
  }
  const idTagihan = cek.data.data.id_tagihan;
  const res = await apiRequest("GET", `/keuangan/tagihan/${encodeURIComponent(idTagihan)}/riwayat`);
  if (res.status !== 200) {
    area.innerHTML = `<div class="alert danger"><span class="badge danger">${res.status}</span> ${res.data.message}</div>`;
    return;
  }
  const list = res.data.data.riwayat || [];
  if (!list.length) {
    area.innerHTML = `<div class="alert">Belum ada riwayat perubahan untuk tagihan <code>${idTagihan}</code>.</div>`;
    return;
  }
  const rows = list.map((r) => `
    <tr>
      <td><strong>${r.tipe_peristiwa}</strong></td>
      <td>${r.status_sebelum || "-"} → <strong>${r.status_sesudah}</strong></td>
      <td>${formatRp(r.nominal_perubahan)}</td>
      <td>${r.aktor || "-"}</td>
      <td>${r.keterangan || "-"}</td>
    </tr>
  `).join("");
  area.innerHTML = `
    <p style="font-size:12.5px;color:var(--muted);margin:0;">Tagihan: <code>${idTagihan}</code> · Status saat ini: <strong>${res.data.data.status_pembayaran}</strong></p>
    <table>
      <thead><tr><th>Peristiwa</th><th>Perubahan Status</th><th>Nominal</th><th>Aktor</th><th>Keterangan</th></tr></thead>
      <tbody>${rows}</tbody>
    </table>
  `;
};

// PEMBAYARAN IDEMPOTEN
document.getElementById("btnGenKey").onclick = () => {
  document.getElementById("payIdemKey").value = `idem-${Date.now()}`;
};

document.getElementById("btnPay").onclick = async () => {
  const box = document.getElementById("payResult");
  const res = await apiRequest("POST", "/keuangan/pembayaran/konfirmasi", {
    id_tagihan: document.getElementById("payTagihan").value.trim(),
    nim: document.getElementById("payNim").value.trim(),
    kode_semester: "20261",
    jumlah_bayar: Number(document.getElementById("payJumlah").value),
    kanal_pembayaran: document.getElementById("payKanal").value,
    nomor_referensi_bank: `BRIVA-${Date.now()}`,
  }, { "X-Idempotency-Key": document.getElementById("payIdemKey").value.trim() });

  box.style.display = "block";
  if (res.status === 201) {
    const d = res.data.data;
    const isReplay = res.replay === "true";
    box.className = isReplay ? "alert warn" : "alert ok";
    box.innerHTML = `
      <span class="badge ${isReplay ? "warn" : "ok"}">${isReplay ? "REPLAY IDEMPOTEN" : "201 CREATED"}</span>
      ${isReplay ? "Request dengan key sama terdeteksi — saldo <strong>tidak terpotong dua kali</strong>." : (res.data.message || "Pembayaran berhasil dikonfirmasi.")}
      <br />ID Transaksi: <code>${d.id_transaksi || "-"}</code> · Status: <strong>${d.status_pembayaran}</strong> · Sisa Tagihan: <strong>${formatRp(d.sisa_tagihan)}</strong>
    `;
  } else {
    box.className = "alert danger";
    box.innerHTML = `<span class="badge danger">${res.status}</span> ${res.data.message}`;
  }
};

// DISPENSASI
document.getElementById("btnDsp").onclick = async () => {
  const box = document.getElementById("dspResult");
  const res = await apiRequest("POST", "/keuangan/dispensasi", {
    nim: document.getElementById("dspNim").value.trim(),
    kode_semester: document.getElementById("dspSemester").value.trim(),
    nomor_surat_dispensasi: document.getElementById("dspSurat").value.trim(),
    alasan_dispensasi: document.getElementById("dspAlasan").value.trim(),
    batas_berlaku: document.getElementById("dspBatas").value,
  });

  box.style.display = "block";
  if (res.status === 201) {
    const d = res.data.data;
    box.className = "alert ok";
    box.innerHTML = `<span class="badge ok">201 CREATED</span> Dispensasi aktif untuk <strong>${d.nim}</strong> hingga <strong>${d.batas_berlaku}</strong> (Layak KRS: <strong>YA</strong>).`;
  } else {
    box.className = "alert danger";
    box.innerHTML = `<span class="badge danger">${res.status}</span> ${res.data.message}`;
  }
};
