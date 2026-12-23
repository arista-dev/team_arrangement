@extends('layouts.base')

@section('title', 'Live Arrangement Teknisi Kaca Film')

@push('styles')
<style>
  .tech-card.has-draft { border-color: var(--tblr-primary); box-shadow: 0 0 0 1px var(--tblr-primary-lt); }
  .loc-card { cursor: pointer; transition: border-color .15s; }
  .loc-card:hover { border-color: var(--tblr-primary); }
  .loc-card.active { border-color: var(--tblr-primary); box-shadow: 0 0 0 2px var(--tblr-primary-lt); }
</style>
@endpush

@section('body')
<div class="page">

  {{-- ========== NAVBAR ========== --}}
  <header class="navbar navbar-expand-md d-print-none">
    <div class="container-xl">
      <h1 class="navbar-brand navbar-brand-autodark pe-0 pe-md-3 d-flex align-items-center gap-2 mb-0">
        <span class="avatar avatar-sm bg-primary text-white"><i class="ti ti-layout-grid"></i></span>
        <span>Live Arrangement <span class="text-secondary fw-normal">Kaca Film</span></span>
      </h1>
      <div class="navbar-nav flex-row ms-auto align-items-center gap-3">
        <div class="text-end lh-1">
          <div class="fw-bold" id="meName">{{ auth()->user()->username }}</div>
          <div class="mt-1 small text-secondary text-uppercase" id="meRole">{{ auth()->user()->roleLabel() }}</div>
        </div>
        <form method="POST" action="{{ route('logout') }}" class="m-0">
          @csrf
          <button class="btn btn-sm btn-outline-secondary"><i class="ti ti-logout me-1"></i>Keluar</button>
        </form>
      </div>
    </div>
  </header>

  {{-- ========== TAB NAV ========== --}}
  <header class="navbar-expand-md">
    <div class="navbar">
      <div class="container-xl">
        <ul class="navbar-nav flex-row gap-1 overflow-auto" id="mainTabs">
          <li class="nav-item"><a href="#" class="nav-link" data-tab="live" onclick="switchTab('live');return false;"><span class="nav-link-icon"><i class="ti ti-users-group"></i></span><span class="nav-link-title">Live Sebaran</span></a></li>
          <li class="nav-item"><a href="#" class="nav-link" data-tab="review" onclick="switchTab('review');return false;"><span class="nav-link-icon"><i class="ti ti-checklist"></i></span><span class="nav-link-title">Review &amp; Apply</span><span id="badge-review" class="badge bg-primary text-white ms-2 d-none">0</span></a></li>
          <li class="nav-item"><a href="#" class="nav-link" data-tab="log" onclick="switchTab('log');return false;"><span class="nav-link-icon"><i class="ti ti-history"></i></span><span class="nav-link-title">Log Riwayat</span><span id="badge-log" class="badge bg-secondary-lt ms-2">0</span></a></li>
          @can('master.manage')
          <li class="nav-item"><a href="{{ route('master.index') }}" class="nav-link"><span class="nav-link-icon"><i class="ti ti-database"></i></span><span class="nav-link-title">Master Data</span></a></li>
          @endcan
        </ul>
      </div>
    </div>
  </header>

  <div class="page-wrapper">
    <div class="page-body mt-3">
      <div class="container-xl">

        {{-- Banner global lock --}}
        <div id="lockBanner" class="mb-3"></div>

        {{-- ===== TAB: LIVE ===== --}}
        <section id="section-live">
          <div id="summaryCards" class="row row-cards mb-3"></div>

          <div class="card mb-3">
            <div class="card-body">
              <div class="row g-2">
                <div class="col-md">
                  <div class="input-icon">
                    <span class="input-icon-addon"><i class="ti ti-search"></i></span>
                    <input id="searchInput" type="text" class="form-control" placeholder="Cari nama atau kode teknisi..." oninput="renderLiveTab()" />
                  </div>
                </div>
                <div class="col-md-4 col-lg-3">
                  <select id="locationFilter" class="form-select" onchange="renderLiveTab()"><option value="ALL">Semua Lokasi</option></select>
                </div>
              </div>
              <div class="d-flex justify-content-between align-items-center mt-2 small text-secondary">
                <span id="liveCountLabel">Memuat…</span>
                <span><span class="status-dot status-dot-animated bg-green me-1"></span>Sumber: <code>current_assignment</code></span>
              </div>
            </div>
          </div>

          <div id="technicianList" class="row row-cards"></div>
        </section>

        {{-- ===== TAB: REVIEW ===== --}}
        <section id="section-review" class="d-none"><div id="reviewContent"></div></section>

        {{-- ===== TAB: LOG ===== --}}
        <section id="section-log" class="d-none">
          <div class="card mb-3">
            <div class="card-body d-flex flex-column flex-sm-row justify-content-between gap-2">
              <div>
                <h3 class="card-title mb-1">Log Riwayat (Pre-Update Snapshot)</h3>
                <div class="text-secondary small">Menyimpan kondisi lama sebelum perubahan diterapkan ke tabel live, termasuk event pelepasan paksa lock.</div>
              </div>
              <div><span class="badge bg-secondary-lt font-monospace">log_assignment</span></div>
            </div>
          </div>
          <div id="logContainer" class="row row-cards"></div>
        </section>

      </div>
    </div>
  </div>
</div>

{{-- ========== MODAL EDIT ========== --}}
<div class="modal modal-blur fade" id="editModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" id="editForm" onsubmit="saveDraftChange(event)">
      <div class="modal-header">
        <div>
          <span class="badge bg-primary-lt mb-1">STAGING DRAFT</span>
          <h5 class="modal-title" id="modalTechName"></h5>
          <div class="text-secondary small" id="modalTechMeta"></div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="editTechId" />
        <div class="alert alert-secondary py-2 d-flex justify-content-between mb-3">
          <span>Baseline live saat ini:</span><strong id="modalCurrentBaseline"></strong>
        </div>
        <div class="mb-3">
          <label class="form-label">Lokasi Baru (Master Data)</label>
          <select id="editLocation" class="form-select" required></select>
        </div>
        <div class="mb-3">
          <label class="form-label">Status Kehadiran (Master Data)</label>
          <select id="editStatus" class="form-select" required></select>
        </div>
        <div class="mb-3">
          <label class="form-label">Alasan Mutasi / Perubahan <span class="text-danger">*</span></label>
          <select id="editReason" class="form-select" required></select>
        </div>
        <div id="modalNoChangeHint" class="alert alert-warning py-2 mb-0 d-none">
          Nilai sama dengan baseline saat ini. Jika disimpan, draft untuk teknisi ini akan dibatalkan.
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn me-auto" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan ke Draft</button>
      </div>
    </form>
  </div>
</div>

{{-- ========== TOAST ========== --}}
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index:2000">
  <div id="appToast" class="toast align-items-center border-0" role="alert" aria-live="assertive" aria-atomic="true">
    <div class="d-flex">
      <div class="toast-body" id="toastMessage"></div>
      <button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
  // ---------- STATE (diisi dari server) ----------
  const CSRF = document.querySelector('meta[name="csrf-token"]').content;
  let S = { me: {}, lock: null, technicians: [], drafts: {}, logs: [], meta: { locations: [], statuses: {}, reasons: {}, poll_seconds: 5 } };
  // URL dari server, supaya tetap benar bila aplikasi berada di subfolder
  const BASE = @json(url('/arrangement'));
  const LOGIN_URL = @json(route('login'));
  let busy = false;
  let actionSeq = 0;      // naik setiap ada aksi; hasil polling yang lebih lama diabaikan
  let stateEtag = null;
  let pollTimer = null;
  let modal, toast;

  const STATUS_BADGE = {
    PRESENT: 'bg-green-lt', SICK: 'bg-red-lt', LEAVE: 'bg-yellow-lt', PERMIT: 'bg-azure-lt', OFF: 'bg-secondary-lt',
  };
  const TIER_BADGE = { LEADER: 'bg-indigo-lt', SENIOR: 'bg-blue-lt', JUNIOR: 'bg-secondary-lt' };

  // ---------- HELPERS ----------
  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const isLockOwner = () => !!(S.lock && S.lock.mine);
  const draftIds = () => Object.keys(S.drafts || {});
  const draftCount = () => draftIds().length;
  const canForceRelease = () => !!S.me.can_force_release;
  const effLoc = (t) => S.drafts[t.id] ? S.drafts[t.id].location : t.location;

  function showToast(msg, variant = 'success') {
    const el = document.getElementById('appToast');
    const bg = { success: 'bg-green', warning: 'bg-yellow', error: 'bg-red' }[variant] || 'bg-green';
    el.className = `toast align-items-center border-0 text-white ${bg}`;
    document.getElementById('toastMessage').textContent = msg;
    toast.show();
  }

  async function api(method, path, body, extraHeaders = {}) {
    const res = await fetch(BASE + path, {
      method,
      headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest', ...extraHeaders },
      body: body ? JSON.stringify(body) : undefined,
      credentials: 'same-origin',
    });
    if (res.status === 401 || res.status === 419) { location.href = LOGIN_URL; throw new Error('Sesi berakhir'); }
    if (res.status === 304) return null;   // tidak ada perubahan
    const data = await res.json().catch(() => ({}));
    if (!res.ok) {
      const msg = data.message || (data.errors && Object.values(data.errors)[0][0]) || 'Terjadi kesalahan.';
      const err = new Error(msg); err.status = res.status; throw err;
    }
    stateEtag = method === 'GET' ? res.headers.get('ETag') : null;
    return data;
  }

  function setState(data) { S = { ...S, ...data }; renderAll(); }

  // Jalankan aksi; jika gagal, tampilkan pesan lalu sinkronkan ulang dari server.
  async function act(fn, okMsg, okVariant = 'success') {
    if (busy) return;
    busy = true;
    actionSeq++;
    try {
      const data = await fn();
      setState(data);
      if (okMsg) showToast(typeof okMsg === 'function' ? okMsg(data) : okMsg, okVariant);
      return data;
    } catch (e) {
      showToast(e.message, 'error');
      await refresh();
    } finally { busy = false; }
  }

  async function refresh() {
    const seq = actionSeq;
    try {
      const data = await api('GET', '/state', undefined, stateEtag ? { 'If-None-Match': stateEtag } : {});
      if (seq !== actionSeq) { stateEtag = null; return; }
      if (data) setState(data);
    } catch (e) { /* polling berikutnya mencoba lagi */ }
  }

  // ---------- AKSI ----------
  const startLockSession = () => {
    if (S.lock && !S.lock.mine && !confirm(`Ambil alih sesi ${S.lock.owner}? Draft miliknya akan dibuang.`)) return;
    return act(() => api('POST', '/lock'), 'Sesi Arrangement dimulai. Global lock aktif.');
  };
  const discardBatch = () => {
    const n = draftCount();
    if (n > 0 && !confirm(`Buang ${n} perubahan di draft dan lepas kunci? Tindakan ini tidak bisa dibatalkan.`)) return;
    return act(() => api('DELETE', '/lock'),
      n > 0 ? `Batch dibatalkan (${n} draft dihapus) & kunci dilepas.` : 'Sesi Arrangement ditutup & kunci dilepas.', 'warning');
  };
  const forceReleaseLock = () => {
    if (!confirm('Cabut paksa lock yang sedang dipegang? Draft milik pemegang lock akan dibuang.')) return;
    return act(() => api('POST', '/lock/force-release'), d => `Force Release berhasil! Lock milik ${d.released_owner} telah dicabut.`, 'warning');
  };
  const removeDraft = (id) => act(() => api('DELETE', `/drafts/${encodeURIComponent(id)}`));
  const applyBatchAtomic = async () => {
    if (!confirm(`Terapkan ${draftCount()} perubahan ke data live?`)) return;
    const data = await act(() => api('POST', '/apply'),
      d => `${d.applied.count} perubahan berhasil diterapkan (${d.applied.batch}) & disimpan ke Log Riwayat.`);
    if (data) switchTab('live');
  };

  // ---------- TAB ----------
  function switchTab(tab) {
    ['live', 'review', 'log'].forEach(t => document.getElementById(`section-${t}`).classList.toggle('d-none', t !== tab));
    document.querySelectorAll('#mainTabs .nav-link').forEach(a => a.classList.toggle('active', a.dataset.tab === tab));
    document.querySelectorAll('#mainTabs .nav-item').forEach(li => li.classList.toggle('active', li.firstElementChild.dataset.tab === tab));
  }

  // ---------- LOCK BANNER ----------
  function renderLockBanner() {
    const c = document.getElementById('lockBanner');
    if (!S.lock) {
      c.innerHTML = `
        <div class="card"><div class="card-body d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
          <div class="d-flex align-items-center gap-3">
            <span class="avatar bg-secondary-lt"><i class="ti ti-lock-open"></i></span>
            <div>
              <div class="fw-bold">Status Kunci: Terbuka (Tidak Ada Sesi Aktif)</div>
              <div class="text-secondary small">Mulai sesi arrangement untuk mengunci tabel secara eksklusif (Single-Writer) sebelum mengubah komposisi.</div>
            </div>
          </div>
          ${S.me.can_lock ? `<button class="btn btn-primary" onclick="startLockSession()"><i class="ti ti-lock me-1"></i>Mulai Sesi Arrangement (Lock)</button>` : ''}
        </div></div>`;
    } else if (isLockOwner()) {
      const n = draftCount();
      c.innerHTML = `
        <div class="card bg-primary text-primary-fg"><div class="card-body d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
          <div class="d-flex align-items-center gap-3">
            <span class="avatar bg-white text-primary"><i class="ti ti-lock"></i></span>
            <div>
              <div class="fw-bold">Sesi Arrangement Aktif — Anda memegang kunci (Single-Writer)</div>
              <div class="small opacity-75">Sejak ${esc(S.lock.since)} ${esc(S.meta.timezone_label)} • ${n} perubahan di draft belum di-apply ke live table.</div>
            </div>
          </div>
          <div class="btn-list">
            ${n > 0 ? `<button class="btn btn-white" onclick="switchTab('review')">Review (${n})</button>` : ''}
            <button class="btn btn-outline-light" onclick="discardBatch()">Discard Batch</button>
          </div>
        </div></div>`;
    } else {
      const mgr = canForceRelease();
      const expired = S.lock.expired && S.me.can_lock;
      c.innerHTML = `
        <div class="alert alert-warning mb-0"><div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
          <div class="d-flex align-items-center gap-3">
            <i class="ti ti-alert-triangle fs-1"></i>
            <div>
              <div class="fw-bold">Mode Read-Only: sedang dikunci oleh ${esc(S.lock.owner)} sejak ${esc(S.lock.since)} ${esc(S.meta.timezone_label)}</div>
              <div class="small">${expired ? 'Sesi ini sudah lama tidak aktif, sehingga boleh diambil alih.' : mgr ? 'Anda berwenang mencabut paksa lock jika sesi tertahan.' : 'Tidak dapat memulai sesi baru atau mengubah data hingga kunci dilepaskan.'}</div>
            </div>
          </div>
          ${expired ? `<button class="btn btn-warning" onclick="startLockSession()"><i class="ti ti-lock me-1"></i>Ambil Alih Sesi</button>`
                : mgr ? `<button class="btn btn-danger" onclick="forceReleaseLock()"><i class="ti ti-lock-off me-1"></i>Force Release Lock</button>`
                : `<span class="badge bg-yellow-lt">Terkunci</span>`}
        </div></div>`;
    }
  }

  // ---------- TAB LIVE ----------
  function renderFilterOptions() {
    const sel = document.getElementById('locationFilter');
    const cur = sel.value || 'ALL';
    sel.innerHTML = `<option value="ALL">Semua Lokasi (${S.technicians.length})</option>` +
      S.meta.locations.map(l => `<option value="${esc(l)}">${esc(l)}</option>`).join('');
    sel.value = S.meta.locations.includes(cur) ? cur : 'ALL';
  }

  function renderSummaryCards() {
    const selected = document.getElementById('locationFilter').value;
    document.getElementById('summaryCards').innerHTML = S.meta.locations.map(loc => {
      const live = S.technicians.filter(t => t.location === loc).length;
      const after = S.technicians.filter(t => effLoc(t) === loc).length;
      const delta = after - live;
      return `
        <div class="col-6 col-lg-3">
          <div class="card card-sm loc-card ${selected === loc ? 'active' : ''}" data-loc="${esc(loc)}" onclick="quickFilterLocation(this.dataset.loc)">
            <div class="card-body">
              <div class="subheader text-truncate">${esc(loc)}</div>
              <div class="d-flex align-items-baseline gap-2 mt-1">
                <div class="h1 mb-0">${live}</div><span class="text-secondary small">org</span>
                ${delta !== 0 ? `<span class="badge ms-auto ${delta > 0 ? 'bg-green-lt' : 'bg-red-lt'}">→ ${after} (${delta > 0 ? '+' : ''}${delta})</span>` : ''}
              </div>
            </div>
          </div>
        </div>`;
    }).join('');
  }

  function quickFilterLocation(loc) {
    const sel = document.getElementById('locationFilter');
    sel.value = sel.value === loc ? 'ALL' : loc;
    renderLiveTab();
  }

  function renderLiveTab() {
    renderSummaryCards();
    const q = document.getElementById('searchInput').value.trim().toLowerCase();
    const lf = document.getElementById('locationFilter').value;
    const canEdit = isLockOwner();

    const rows = S.technicians.filter(t =>
      (!q || t.name.toLowerCase().includes(q) || t.id.toLowerCase().includes(q)) && (lf === 'ALL' || t.location === lf));

    document.getElementById('liveCountLabel').textContent = `Menampilkan ${rows.length} dari ${S.technicians.length} teknisi`;
    const list = document.getElementById('technicianList');
    if (!rows.length) {
      list.innerHTML = `<div class="col-12"><div class="card card-body text-center text-secondary py-5">Tidak ada teknisi yang sesuai filter.</div></div>`;
      return;
    }

    list.innerHTML = rows.map(t => {
      const d = S.drafts[t.id];
      let diff = '';
      if (d) {
        const lc = d.location !== t.location, sc = d.status !== t.status;
        diff = `
          <div class="mt-3 pt-3 border-top d-flex flex-wrap align-items-center gap-2 small">
            <span class="badge bg-primary text-white">DRAFT</span>
            ${lc ? `<span class="text-secondary text-decoration-line-through">${esc(t.location)}</span><span class="text-primary fw-bold">→ ${esc(d.location)}</span>` : ''}
            ${sc ? `<span class="text-secondary text-decoration-line-through">${esc(t.status)}</span><span class="text-primary fw-bold">→ ${esc(d.status)}</span>` : ''}
            <span class="badge bg-primary-lt ms-auto">${esc(d.reason)}</span>
          </div>`;
      }
      return `
        <div class="col-md-6">
          <div class="card tech-card ${d ? 'has-draft' : ''}">
            <div class="card-body">
              <div class="d-flex align-items-start justify-content-between gap-3">
                <div class="min-w-0">
                  <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="fw-bold">${esc(t.name)}</span>
                    <span class="badge ${TIER_BADGE[t.role] || TIER_BADGE.JUNIOR}">${esc(t.role)}</span>
                  </div>
                  <div class="mt-2 d-flex align-items-center gap-2 flex-wrap small">
                    <span class="font-monospace text-secondary">${esc(t.id)}</span><span class="text-secondary">•</span>
                    <span>${esc(t.location)}</span>
                    <span class="badge ${STATUS_BADGE[t.status] || STATUS_BADGE.OFF}">${esc(t.status)}</span>
                  </div>
                </div>
                <button class="btn btn-sm ${canEdit ? 'btn-outline-primary' : 'btn-outline-secondary'}" data-id="${esc(t.id)}"
                        onclick="openEditModal(this.dataset.id)" ${canEdit ? '' : 'disabled'}>
                  <i class="ti ti-edit me-1"></i>Ubah
                </button>
              </div>
              ${diff}
            </div>
          </div>
        </div>`;
    }).join('');
  }

  // ---------- MODAL ----------
  function fillSelect(id, options, withKeyLabel) {
    document.getElementById(id).innerHTML = options.map(([k, label]) =>
      `<option value="${esc(k)}">${esc(withKeyLabel ? `${k} — ${label}` : label)}</option>`).join('');
  }

  function openEditModal(techId) {
    if (!isLockOwner()) { showToast('Mulai sesi arrangement terlebih dahulu untuk mengubah data.', 'warning'); return; }
    const t = S.technicians.find(x => x.id === techId);
    if (!t) return;
    const d = S.drafts[techId];

    fillSelect('editLocation', S.meta.locations.map(l => [l, l]), false);
    fillSelect('editStatus', Object.entries(S.meta.statuses), true);
    fillSelect('editReason', Object.entries(S.meta.reasons), true);

    document.getElementById('editTechId').value = t.id;
    document.getElementById('modalTechName').textContent = t.name;
    document.getElementById('modalTechMeta').textContent = `${t.id} • ${t.role}`;
    document.getElementById('modalCurrentBaseline').textContent = `${t.location} • ${t.status}`;
    document.getElementById('editLocation').value = d ? d.location : t.location;
    document.getElementById('editStatus').value = d ? d.status : t.status;
    document.getElementById('editReason').value = d ? d.reason : 'TRANSFER';
    syncReasonOptions();
    updateNoChangeHint();
    modal.show();
  }

  // Alasan Sakit/Cuti/Izin hanya bisa dipilih bila status barunya sama
  function syncReasonOptions() {
    const status = document.getElementById('editStatus').value;
    const sel = document.getElementById('editReason');
    const req = S.meta.reason_requires_status || {};
    [...sel.options].forEach(o => { o.disabled = !!req[o.value] && req[o.value] !== status; });
    if (!sel.selectedOptions[0] || sel.selectedOptions[0].disabled) {
      sel.value = [...sel.options].find(o => !o.disabled).value;
    }
  }
  function onStatusChange() {
    const status = document.getElementById('editStatus').value;
    const match = Object.entries(S.meta.reason_requires_status || {}).find(([, st]) => st === status);
    if (match) document.getElementById('editReason').value = match[0];
    syncReasonOptions();
  }

  function updateNoChangeHint() {
    const t = S.technicians.find(x => x.id === document.getElementById('editTechId').value);
    if (!t) return;
    const same = document.getElementById('editLocation').value === t.location && document.getElementById('editStatus').value === t.status;
    document.getElementById('modalNoChangeHint').classList.toggle('d-none', !same);
  }

  async function saveDraftChange(e) {
    e.preventDefault();
    const id = document.getElementById('editTechId').value;
    const t = S.technicians.find(x => x.id === id);
    const body = {
      location: document.getElementById('editLocation').value,
      status: document.getElementById('editStatus').value,
      reason: document.getElementById('editReason').value,
    };
    const reverted = body.location === t.location && body.status === t.status;
    modal.hide();
    await act(() => api('PUT', `/drafts/${encodeURIComponent(id)}`, body),
      reverted ? `Draft untuk ${t.name} dikembalikan ke baseline.` : `Perubahan ${t.name} disimpan ke draft (belum live).`,
      reverted ? 'warning' : 'success');
  }

  // ---------- TAB REVIEW ----------
  function renderReviewTab() {
    const c = document.getElementById('reviewContent');
    const ids = draftIds();
    if (!ids.length) {
      c.innerHTML = `
        <div class="card"><div class="card-body empty">
          <div class="empty-icon"><i class="ti ti-clipboard-list fs-1"></i></div>
          <p class="empty-title">Belum ada perubahan di batch draft</p>
          <p class="empty-subtitle text-secondary">${isLockOwner()
            ? 'Buka tab Live Sebaran lalu klik tombol Ubah pada teknisi yang perlu disesuaikan.'
            : 'Aktifkan sesi arrangement (Lock) untuk mulai menyusun perubahan dalam batch.'}</p>
          <div class="empty-action"><button class="btn btn-primary" onclick="switchTab('live')">Ke Live Sebaran</button></div>
        </div></div>`;
      return;
    }

    const impact = S.meta.locations.map(loc => {
      const before = S.technicians.filter(t => t.location === loc).length;
      const after = S.technicians.filter(t => effLoc(t) === loc).length;
      const delta = after - before;
      const cls = delta > 0 ? 'bg-green-lt' : delta < 0 ? 'bg-red-lt' : 'bg-secondary-lt';
      return `
        <div class="col-sm-6">
          <div class="d-flex align-items-center justify-content-between border rounded p-2 px-3 ${delta !== 0 ? 'border-primary' : ''}">
            <span class="fw-medium">${esc(loc)}</span>
            <span class="d-flex align-items-center gap-2">
              <span class="text-secondary">${before} → <strong class="text-body">${after}</strong></span>
              <span class="badge ${cls}">${delta > 0 ? '+' + delta : delta}</span>
            </span>
          </div>
        </div>`;
    }).join('');

    const rows = ids.map(id => {
      const t = S.technicians.find(x => x.id === id); const d = S.drafts[id];
      if (!t) return '';
      return `
        <div class="col-12"><div class="card"><div class="card-body d-flex flex-column flex-sm-row justify-content-between gap-2">
          <div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <span class="fw-bold">${esc(t.name)}</span>
              <span class="font-monospace text-secondary small">${esc(t.id)}</span>
              <span class="badge bg-primary-lt">${esc(d.reason)}</span>
            </div>
            <div class="mt-2 d-flex flex-wrap align-items-center gap-2 small">
              <span class="badge bg-red-lt text-decoration-line-through">${esc(t.location)} • ${esc(t.status)}</span>
              <i class="ti ti-arrow-right text-secondary"></i>
              <span class="badge bg-green-lt">${esc(d.location)} • ${esc(d.status)}</span>
            </div>
          </div>
          ${isLockOwner() ? `<div><button class="btn btn-sm btn-ghost-danger" data-id="${esc(id)}" onclick="removeDraft(this.dataset.id)"><i class="ti ti-trash me-1"></i>Hapus</button></div>` : ''}
        </div></div></div>`;
    }).join('');

    c.innerHTML = `
      <div class="card mb-3"><div class="card-header"><div>
        <h3 class="card-title">Ringkasan Dampak per Lokasi (Before vs After)</h3>
        <div class="text-secondary small">Periksa keseimbangan jumlah kepala sebelum menekan Apply Changes.</div>
      </div></div><div class="card-body"><div class="row g-2">${impact}</div></div></div>

      <h3 class="mb-2">Detail Perubahan Batch (${ids.length} Teknisi)</h3>
      <div class="row row-cards mb-3">${rows}</div>

      ${isLockOwner() ? `
      <div class="card"><div class="card-body d-flex flex-column flex-sm-row justify-content-sm-end gap-2">
        <button class="btn" onclick="discardBatch()">Discard Batch</button>
        <button class="btn btn-primary" onclick="applyBatchAtomic()"><i class="ti ti-check me-1"></i>Apply Changes (Atomic)</button>
      </div></div>` : ''}`;
  }

  // ---------- TAB LOG ----------
  function renderLogTab() {
    document.getElementById('logContainer').innerHTML = S.logs.map(l => {
      const f = l.type !== 'CHANGE';
      return `
        <div class="col-12"><div class="card ${f ? 'border-danger' : ''}"><div class="card-body">
          <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <div class="d-flex align-items-center gap-2 flex-wrap">
              <span class="badge font-monospace ${f ? 'bg-red-lt' : 'bg-secondary-lt'}">${esc(l.batchId)}</span>
              <span class="text-secondary small">${esc(l.timestamp)}</span>
            </div>
            <span class="badge ${f ? 'bg-red text-white' : 'bg-primary-lt'}">${esc(l.reason)}</span>
          </div>
          <div class="fw-bold mb-2">${esc(l.techName)}</div>
          <div class="row g-2">
            <div class="col-sm-6"><div class="bg-body-secondary rounded p-2 px-3">
              <div class="subheader">Sebelum (Pre-Update)</div><div>${esc(l.before)}</div></div></div>
            <div class="col-sm-6"><div class="bg-body-secondary rounded p-2 px-3">
              <div class="subheader">Sesudah</div><div class="fw-bold">${esc(l.after)}</div></div></div>
          </div>
          <div class="text-secondary small mt-2">Oleh: <strong class="text-body">${esc(l.actor)}</strong></div>
        </div></div></div>`;
    }).join('');
  }

  function renderBadges() {
    const n = draftCount();
    const b = document.getElementById('badge-review');
    b.textContent = n; b.classList.toggle('d-none', n === 0);
    document.getElementById('badge-log').textContent = S.logs.length;
  }

  function renderAll() {
    renderFilterOptions();
    renderLockBanner();
    renderBadges();
    renderLiveTab();
    renderReviewTab();
    renderLogTab();
  }

  // ---------- INIT + POLLING ----------
  document.addEventListener('DOMContentLoaded', () => {
    modal = new bootstrap.Modal(document.getElementById('editModal'));
    toast = new bootstrap.Toast(document.getElementById('appToast'), { delay: 3500 });
    ['editLocation', 'editStatus'].forEach(id => document.getElementById(id).addEventListener('change', updateNoChangeHint));

    document.getElementById('editStatus').addEventListener('change', onStatusChange);

    switchTab('live');
    refresh().then(() => {
      const modalEl = document.getElementById('editModal');
      pollTimer = setInterval(() => {
        // jangan menimpa tampilan saat modal edit terbuka / ada aksi berjalan
        if (busy || document.hidden || modalEl.classList.contains('show')) return;
        refresh();
      }, (S.meta.poll_seconds || 5) * 1000);
    });
  });
</script>
@endpush
