<?php
require_once 'auth.php';
$pageTitle = 'Attendance Monitoring';

// Initial data for first render
$walkinAttend = $conn->query("
    SELECT a.*, m.status as mem_status
    FROM attendance_logs a
    LEFT JOIN members m ON a.member_id = m.member_id
    WHERE a.member_type = 'walkin' AND DATE(a.time_in) = CURDATE()
    ORDER BY a.time_in DESC
");
$subAttend = $conn->query("
    SELECT a.*, m.status as mem_status
    FROM attendance_logs a
    LEFT JOIN members m ON a.member_id = m.member_id
    WHERE a.member_type = 'subscription' AND DATE(a.time_in) = CURDATE()
    ORDER BY a.time_in DESC
");

$totalToday = $walkinAttend->num_rows + $subAttend->num_rows;
include 'header.php';
?>

<style>
/* ── Toast Notifications ────────────────────────────────── */
#toastWrap {
  position: fixed; top: 20px; right: 20px; z-index: 9999;
  display: flex; flex-direction: column; gap: 10px; pointer-events: none;
}
.toast-item {
  padding: 13px 18px; border-radius: 12px; font-size: 13px; font-weight: 600;
  max-width: 360px; display: flex; align-items: center; gap: 10px;
  pointer-events: auto; box-shadow: 0 8px 24px rgba(0,0,0,0.12);
  animation: tIn .35s cubic-bezier(.34,1.56,.64,1) both;
}
.toast-success { background:#f0fff8; border:1px solid #a7f3d0; color:#065f46; }
.toast-error   { background:#fff0f0; border:1px solid #fca5a5; color:#991b1b; }
@keyframes tIn  { from{transform:translateX(40px);opacity:0} to{transform:translateX(0);opacity:1} }
@keyframes tOut { from{transform:translateX(0);opacity:1}   to{transform:translateX(40px);opacity:0} }

/* ── Live badge ─────────────────────────────────────────── */
.live-pill {
  display:inline-flex; align-items:center; gap:5px;
  background:rgba(16,185,129,.10); border:1px solid rgba(16,185,129,.30);
  color:#10b981; font-size:11px; font-weight:700;
  padding:3px 11px; border-radius:20px; letter-spacing:1px; text-transform:uppercase;
}
.live-dot {
  width:6px; height:6px; background:#10b981; border-radius:50%;
  animation: ldot 1.5s ease-in-out infinite;
}
@keyframes ldot { 0%,100%{opacity:1} 50%{opacity:.3} }

/* ── Row highlight on new entry ─────────────────────────── */
@keyframes rowPop {
  0%   { background:rgba(30,120,255,.18); transform:scale(1.005); }
  100% { background:transparent; transform:scale(1); }
}
.row-new td { animation: rowPop 2s ease forwards; }

/* ── Display-screen link card ───────────────────────────── */
.display-card {
  display:flex; align-items:center; gap:14px;
  background:linear-gradient(135deg,rgba(30,120,255,.08),rgba(30,120,255,.03));
  border:1px solid rgba(30,120,255,.20); border-radius:14px;
  padding:13px 18px; margin-bottom:20px; cursor:pointer;
  transition:all .2s; text-decoration:none; color:inherit;
}
.display-card:hover {
  border-color:var(--primary); transform:translateY(-1px);
  box-shadow:0 4px 16px rgba(30,120,255,.15); color:inherit;
}
.display-card-icon {
  width:40px; height:40px; border-radius:10px;
  background:var(--primary); color:#fff;
  display:flex; align-items:center; justify-content:center; font-size:17px; flex-shrink:0;
}

/* ── Smart Search Autocomplete ──────────────────────────── */
.search-wrap {
  position: relative;
}
.search-input-group {
  display: flex; align-items: center; gap: 0;
  border: 2px solid var(--border); border-radius: 12px;
  background: #fff; transition: border-color .2s, box-shadow .2s;
  overflow: hidden;
}
.search-input-group:focus-within {
  border-color: var(--primary);
  box-shadow: 0 0 0 4px rgba(30,120,255,.10);
}
.search-icon {
  padding: 0 14px; color: var(--text-muted); font-size: 15px; flex-shrink: 0;
}
#subSearchInput {
  flex: 1; border: none; outline: none; padding: 12px 0;
  font-size: 14px; font-family: inherit; background: transparent;
  color: var(--text-main);
}
#subSearchInput::placeholder { color: #adb5bd; }
.search-clear {
  padding: 0 14px; color: var(--text-muted); cursor: pointer;
  font-size: 14px; display: none; background: none; border: none;
  transition: color .15s;
}
.search-clear:hover { color: var(--danger); }

/* ── Dropdown ───────────────────────────────────────────── */
#searchDropdown {
  position: absolute; top: calc(100% + 6px); left: 0; right: 0;
  background: var(--card-bg, #fff); border: 1.5px solid var(--border);
  border-radius: 14px; box-shadow: 0 12px 40px rgba(0,0,0,.15);
  z-index: 9990; max-height: 420px; overflow-y: auto;
  display: none;
}
#searchDropdown.open { display: block; }
#searchDropdown::-webkit-scrollbar { width: 4px; }
#searchDropdown::-webkit-scrollbar-thumb { background: #dee2e6; border-radius: 4px; }

.dd-header {
  padding: 10px 16px 6px;
  font-size: 10px; font-weight: 700; color: var(--text-muted);
  text-transform: uppercase; letter-spacing: 1.2px;
  border-bottom: 1px solid var(--border);
}
.dd-item {
  display: flex; align-items: center; gap: 12px;
  padding: 11px 16px; border-bottom: 1px solid #f0f4fb;
  transition: background .15s; cursor: default;
}
.dd-item:last-child { border-bottom: none; }
.dd-item:hover { background: var(--body-bg, #f8faff); }

.dd-avatar {
  width: 38px; height: 38px; border-radius: 50%; flex-shrink: 0;
  display: flex; align-items: center; justify-content: center;
  font-weight: 700; font-size: 14px; color: #fff;
}
.dd-avatar.active   { background: linear-gradient(135deg,#10b981,#059669); }
.dd-avatar.frozen   { background: linear-gradient(135deg,#f59e0b,#d97706); }
.dd-avatar.expired  { background: linear-gradient(135deg,#6b7a99,#4b5563); }
.dd-avatar.inactive { background: linear-gradient(135deg,#ef4444,#dc2626); }

.dd-info { flex: 1; min-width: 0; }
.dd-name {
  font-size: 13px; font-weight: 700; color: var(--text-main);
  white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
}
.dd-meta {
  display: flex; align-items: center; gap: 6px; margin-top: 2px; flex-wrap: wrap;
}
.dd-id {
  font-size: 10px; background: #f0f4fb;
  padding: 1px 7px; border-radius: 6px;
  color: var(--text-muted); font-family: monospace;
}
.dd-sub-date {
  font-size: 10px; color: var(--text-muted);
}
.dd-status-badge {
  font-size: 10px; font-weight: 700; padding: 1px 8px; border-radius: 20px;
}
.dd-status-badge.active   { background:rgba(16,185,129,.12); color:#059669; }
.dd-status-badge.frozen   { background:rgba(245,158,11,.12);  color:#d97706; }
.dd-status-badge.expired  { background:rgba(107,122,153,.12); color:#6b7a99; }
.dd-status-badge.inactive { background:rgba(239,68,68,.12);   color:#dc2626; }

.dd-btn-wrap { flex-shrink: 0; }

.btn-checkin {
  display: inline-flex; align-items: center; gap: 6px;
  background: linear-gradient(135deg,#10b981,#059669);
  color: #fff; border: none; border-radius: 9px;
  padding: 7px 14px; font-size: 12px; font-weight: 700;
  cursor: pointer; transition: all .2s; white-space: nowrap;
  box-shadow: 0 2px 8px rgba(16,185,129,.30);
}
.btn-checkin:hover:not(:disabled) {
  transform: translateY(-1px); box-shadow: 0 4px 14px rgba(16,185,129,.40);
}
.btn-checkin:disabled {
  background: linear-gradient(135deg,#d1fae5,#a7f3d0);
  color: #059669; cursor: not-allowed;
  box-shadow: none; transform: none;
}
.btn-checkin.loading {
  opacity: .75; cursor: wait;
}

.dd-empty {
  padding: 28px 16px; text-align: center;
  color: var(--text-muted); font-size: 13px;
}
.dd-loading {
  padding: 20px 16px; text-align: center;
  color: var(--text-muted); font-size: 13px;
}

/* ── Search hint chips ──────────────────────────────────── */
.search-hint {
  display: flex; gap: 6px; flex-wrap: wrap; margin-top: 8px;
}
.hint-chip {
  font-size: 11px; color: var(--text-muted);
  background: var(--body-bg); border: 1px solid var(--border);
  border-radius: 20px; padding: 2px 10px; display: inline-flex; align-items: center; gap: 4px;
}
</style>

<!-- Toast container -->
<div id="toastWrap"></div>

<!-- Page Header -->
<div class="page-header mb-4">
  <div>
    <h4 class="fw-800 mb-1" style="font-family:'Barlow Condensed',sans-serif;font-size:26px;font-weight:800;">
      Attendance Monitoring
    </h4>
    <p class="text-muted mb-0" style="font-size:13px;">
      Real-time check-in — <?= date('l, F d, Y') ?>
    </p>
  </div>
  <div class="d-flex flex-wrap gap-2 align-items-center">
    <span class="live-pill"><span class="live-dot"></span>Live</span>
    <div class="stat-card py-2 px-3" style="min-width:0;text-align:center;">
      <div class="card-label" style="font-size:11px;">Today's Check-ins</div>
      <div class="card-value" style="font-size:20px;" id="totalBadge"><?= $totalToday ?></div>
    </div>
  </div>
</div>

<!-- Display Screen Banner -->
<a href="attendance_display.php" target="_blank" class="display-card">
  <div class="display-card-icon"><i class="fas fa-display"></i></div>
  <div style="flex:1;">
    <div style="font-weight:700;font-size:14px;">Open Member Display Screen</div>
    <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">
      Open on the front-desk PC. It shows live check-ins automatically.
    </div>
  </div>
  <i class="fas fa-external-link-alt" style="color:var(--text-muted);font-size:12px;flex-shrink:0;"></i>
</a>

<!-- ── Check-in Section ──────────────────────────────────── -->
<div class="section-card mb-4" style="overflow:visible;">
  <div class="section-card-header">
    <span class="section-card-title">
      <i class="fas fa-user-check me-2" style="color:var(--primary)"></i>Check-in Subscriber
    </span>
    <span style="font-size:12px;color:var(--text-muted);">Walk-in members are checked in automatically upon registration</span>
  </div>
  <div class="section-card-body" style="overflow:visible;">

    <div id="formSub">
      <div class="search-wrap">

        <!-- Search Input -->
        <div class="search-input-group">
          <span class="search-icon"><i class="fas fa-search"></i></span>
          <input type="text" id="subSearchInput" autocomplete="off"
            placeholder="Search by name or User ID (e.g. Juan, AB-12345)…">
          <button class="search-clear" id="btnClearSearch" title="Clear search">
            <i class="fas fa-times"></i>
          </button>
        </div>

        <!-- Hint chips -->
        <div class="search-hint">
          <span class="hint-chip"><i class="fas fa-keyboard" style="font-size:9px;"></i> Type to search</span>
          <span class="hint-chip"><i class="fas fa-id-badge" style="font-size:9px;"></i> User ID or name</span>
          <span class="hint-chip"><i class="fas fa-bolt" style="font-size:9px;"></i> Live results</span>
        </div>

        <!-- Autocomplete Dropdown -->
        <div id="searchDropdown">
          <div class="dd-header">Matching Subscribers</div>
          <div id="ddBody"></div>
        </div>

      </div>
    </div>

  </div>
</div>

<!-- ── Attendance Tables ──────────────────────────────────── -->
<div class="row g-3">

  <!-- Walk-in Attendance -->
  <div class="col-12 col-lg-6">
    <div class="section-card">
      <div class="section-card-header" style="background:rgba(30,120,255,.04);">
        <span class="section-card-title">
          <i class="fas fa-person-walking me-2" style="color:var(--primary)"></i>Walk-in Attendance
        </span>
        <span class="badge-walkin" id="walkinCountBadge"><?= $walkinAttend->num_rows ?> today</span>
      </div>
      <div class="section-card-body p-0">
        <div class="table-responsive">
          <table class="table mb-0">
            <thead>
              <tr>
                <th style="width:50px;">No.</th><th>Name</th><th>Time In</th><th>Status</th>
              </tr>
            </thead>
            <tbody id="walkinTbody">
              <?php if ($walkinAttend->num_rows > 0):
                $wno = 1;
                while ($row = $walkinAttend->fetch_assoc()): ?>
              <tr data-id="<?= htmlspecialchars($row['member_id']) ?>">
                <td style="color:var(--text-muted);font-weight:600;font-size:13px;"><?= $wno++ ?></td>
                <td style="font-size:13px;font-weight:600;"><?= htmlspecialchars($row['member_name']) ?></td>
                <td style="font-size:12px;"><?= date('h:i A', strtotime($row['time_in'])) ?></td>
                <td><span class="badge-<?= $row['status'] ?? 'active' ?>">
                  <?= ucfirst($row['status'] ?? 'Active') ?></span></td>
              </tr>
              <?php endwhile; else: ?>
              <tr id="walkinEmpty">
                <td colspan="4" class="text-center text-muted py-4" style="font-size:13px;">
                  <i class="fas fa-inbox me-2"></i>No walk-in check-ins today
                </td>
              </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- Subscriber Attendance -->
  <div class="col-12 col-lg-6">
    <div class="section-card">
      <div class="section-card-header" style="background:rgba(139,92,246,.04);">
        <span class="section-card-title">
          <i class="fas fa-id-card me-2" style="color:#8b5cf6"></i>Subscriber Attendance
        </span>
        <span class="badge-subscription" id="subCountBadge"><?= $subAttend->num_rows ?> today</span>
      </div>
      <div class="section-card-body p-0">
        <div class="table-responsive">
          <table class="table mb-0">
            <thead>
              <tr>
                <th>User ID</th><th>Name</th><th>Time In</th><th>Status</th>
              </tr>
            </thead>
            <tbody id="subTbody">
              <?php if ($subAttend->num_rows > 0):
                while ($row = $subAttend->fetch_assoc()): ?>
              <tr data-id="<?= htmlspecialchars($row['member_id']) ?>">
                <td><code style="background:#f0f4fb;padding:3px 8px;border-radius:6px;font-size:11px;">
                  <?= htmlspecialchars($row['member_id']) ?></code></td>
                <td style="font-size:13px;font-weight:600;"><?= htmlspecialchars($row['member_name']) ?></td>
                <td style="font-size:12px;"><?= date('h:i A', strtotime($row['time_in'])) ?></td>
                <td><span class="badge-<?= $row['status'] ?? 'active' ?>">
                  <?= ucfirst($row['status'] ?? 'Active') ?></span></td>
              </tr>
              <?php endwhile; else: ?>
              <tr id="subEmpty">
                <td colspan="4" class="text-center text-muted py-4" style="font-size:13px;">
                  <i class="fas fa-inbox me-2"></i>No subscriber check-ins today
                </td>
              </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

</div>

<?php
$extraScripts = <<<'JS'
<script>
// ── Known IDs (to detect new entries from polling) ──────────
const knownIds = new Set();
document.querySelectorAll('#walkinTbody tr[data-id], #subTbody tr[data-id]').forEach(r => knownIds.add(r.dataset.id));

// ── Toast helper ─────────────────────────────────────────────
function toast(msg, type='success') {
  const wrap = document.getElementById('toastWrap');
  const el = document.createElement('div');
  el.className = `toast-item toast-${type}`;
  el.innerHTML = `<i class="fas fa-${type==='success'?'check-circle':'exclamation-circle'}"></i> ${msg}`;
  wrap.appendChild(el);
  setTimeout(() => {
    el.style.animation = 'tOut .35s ease forwards';
    setTimeout(() => el.remove(), 370);
  }, 4000);
}

// ── Escape HTML ───────────────────────────────────────────────
function esc(s) {
  return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

// ── Renumber walk-in No. column ───────────────────────────────
function renumberWalkin() {
  document.querySelectorAll('#walkinTbody tr[data-id]').forEach((tr, i) => {
    const td = tr.cells[0];
    if (td) { td.textContent = i + 1; td.style.cssText = 'color:var(--text-muted);font-weight:600;font-size:13px;'; }
  });
}

// ── Build a table row ─────────────────────────────────────────
function buildRow(entry, isNew) {
  const tr = document.createElement('tr');
  tr.dataset.id = entry.id;
  if (isNew) tr.className = 'row-new';
  const isWalkin = entry.type === 'walkin';
  tr.innerHTML = `
    <td style="color:var(--text-muted);font-weight:600;font-size:13px;">${isWalkin ? '' : '<code style="background:#f0f4fb;padding:3px 8px;border-radius:6px;font-size:11px;">' + esc(entry.id) + '</code>'}</td>
    <td style="font-size:13px;font-weight:600;">${esc(entry.name)}</td>
    <td style="font-size:12px;">${esc(entry.time)}</td>
    <td><span class="badge-${esc(entry.status||'active')}">${esc((entry.status||'active').charAt(0).toUpperCase()+(entry.status||'active').slice(1))}</span></td>
  `;
  return tr;
}

// ── Update count badges ───────────────────────────────────────
function updateCounts() {
  const wCount = document.querySelectorAll('#walkinTbody tr[data-id]').length;
  const sCount = document.querySelectorAll('#subTbody tr[data-id]').length;
  document.getElementById('walkinCountBadge').textContent = wCount + ' today';
  document.getElementById('subCountBadge').textContent    = sCount + ' today';
  document.getElementById('totalBadge').textContent       = wCount + sCount;
}

// ════════════════════════════════════════════════════════════
// SMART SEARCH AUTOCOMPLETE
// ════════════════════════════════════════════════════════════
const searchInput  = document.getElementById('subSearchInput');
const dropdown     = document.getElementById('searchDropdown');
const ddBody       = document.getElementById('ddBody');
const btnClear     = document.getElementById('btnClearSearch');
let searchTimer    = null;
let lastQuery      = '';

// Open / close helpers
function openDD()  { dropdown.classList.add('open'); }
function closeDD() { dropdown.classList.remove('open'); }

// Highlight matching text
function highlight(text, query) {
  if (!query) return esc(text);
  const re = new RegExp('(' + query.replace(/[.*+?^${}()|[\]\\]/g,'\\$&') + ')', 'gi');
  return esc(text).replace(re, '<mark style="background:rgba(30,120,255,.15);color:var(--primary);border-radius:3px;padding:0 2px;">$1</mark>');
}

// Render one dropdown item — full member card
function renderItem(sub, query) {
  const initials  = sub.name.split(' ').map(w => w[0]||'').join('').slice(0,2).toUpperCase();
  const st        = sub.status || 'expired';
  const alreadyIn = sub.checked_in_today;

  // ── Check-in button ──
  let btnHtml;
  if (alreadyIn) {
    btnHtml = `<button class="btn-checkin" disabled style="background:linear-gradient(135deg,#d1fae5,#a7f3d0);color:#059669;cursor:not-allowed;">
      <i class="fas fa-check-circle"></i> Checked In Today
    </button>`;
  } else if (st === 'frozen') {
    btnHtml = `<button class="btn-checkin" disabled style="background:linear-gradient(135deg,#fef3c7,#fde68a);color:#92400e;">
      <i class="fas fa-snowflake"></i> Frozen
    </button>`;
  } else if (st === 'expired' || st === 'inactive') {
    btnHtml = `<button class="btn-checkin" disabled style="background:linear-gradient(135deg,#fee2e2,#fca5a5);color:#991b1b;">
      <i class="fas fa-ban"></i> ${st === 'expired' ? 'Expired' : 'Inactive'}
    </button>`;
  } else {
    btnHtml = `<button class="btn-checkin" data-id="${esc(sub.member_id)}" data-name="${esc(sub.name)}"
      onclick="doCheckin(this, '${esc(sub.member_id)}')">
      <i class="fas fa-sign-in-alt"></i> Check In
    </button>`;
  }

  // ── Expiry badge ──
  const expiryHtml = sub.end_date
    ? `<span class="dd-sub-date"><i class="fas fa-calendar-check" style="font-size:9px;color:#10b981;"></i> Expires: <strong>${esc(sub.end_date)}</strong></span>`
    : '<span class="dd-sub-date" style="color:#ef4444;"><i class="fas fa-calendar-times" style="font-size:9px;"></i> No active subscription</span>';

  // ── Phone ──
  const phoneHtml = sub.phone
    ? `<span class="dd-sub-date"><i class="fas fa-phone" style="font-size:9px;"></i> ${esc(sub.phone)}</span>`
    : '';

  // ── Payment ──
  const payHtml = sub.payment_amount
    ? `<span class="dd-sub-date"><i class="fas fa-peso-sign" style="font-size:9px;"></i> ₱${parseFloat(sub.payment_amount).toLocaleString('en-PH', {minimumFractionDigits:2})}</span>`
    : '';

  // ── Status color map ──
  const statusColors = {
    active:   { bg:'rgba(16,185,129,0.12)',  color:'#059669' },
    frozen:   { bg:'rgba(245,158,11,0.12)',   color:'#d97706' },
    expired:  { bg:'rgba(107,122,153,0.12)',  color:'#6b7a99' },
    inactive: { bg:'rgba(239,68,68,0.12)',    color:'#dc2626' },
  };
  const sc = statusColors[st] || statusColors.expired;
  const statusLabel = st.charAt(0).toUpperCase() + st.slice(1);

  return `
    <div class="dd-item" style="padding:14px 16px;align-items:flex-start;gap:14px;">
      <div class="dd-avatar ${esc(st)}" style="margin-top:2px;width:42px;height:42px;font-size:15px;flex-shrink:0;">${initials}</div>
      <div class="dd-info" style="flex:1;min-width:0;">
        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:5px;">
          <div class="dd-name" style="font-size:14px;">${highlight(sub.name, query)}</div>
          <span style="background:${sc.bg};color:${sc.color};font-size:10px;font-weight:700;padding:2px 9px;border-radius:20px;">${statusLabel}</span>
          ${alreadyIn ? '<span style="background:rgba(16,185,129,0.12);color:#059669;font-size:10px;font-weight:700;padding:2px 9px;border-radius:20px;"><i class="fas fa-check" style="font-size:9px;"></i> In Today</span>' : ''}
        </div>
        <div class="dd-meta" style="gap:8px;">
          <span class="dd-id" style="font-size:11px;">${highlight(sub.member_id, query)}</span>
          ${expiryHtml}
          ${payHtml}
          ${phoneHtml}
        </div>
      </div>
      <div class="dd-btn-wrap" style="flex-shrink:0;margin-top:2px;">${btnHtml}</div>
    </div>`;
}

// Fetch and render search results
async function runSearch(q) {
  if (q === lastQuery) return;
  lastQuery = q;

  if (q.length < 1) { closeDD(); return; }

  // Show loading state
  ddBody.innerHTML = '<div class="dd-loading"><i class="fas fa-spinner fa-spin me-2"></i>Searching…</div>';
  openDD();

  try {
    const res  = await fetch('attendance_api.php?action=search&q=' + encodeURIComponent(q) + '&_=' + Date.now(), {
      credentials: 'same-origin'
    });
    const text = await res.text();
    let data;
    try {
      data = JSON.parse(text);
    } catch(parseErr) {
      ddBody.innerHTML = '<div class="dd-empty"><i class="fas fa-exclamation-circle me-2"></i>Server error. Check PHP logs.<br><small style="font-size:10px;color:#aaa;">' + esc(text.substring(0,200)) + '</small></div>';
      return;
    }

    if (!data.success) {
      ddBody.innerHTML = '<div class="dd-empty"><i class="fas fa-exclamation-circle me-2"></i>' + esc(data.message || 'Search error.') + '</div>';
      return;
    }

    if (!data.results || data.results.length === 0) {
      ddBody.innerHTML = `<div class="dd-empty">
        <i class="fas fa-user-slash" style="font-size:20px;margin-bottom:6px;display:block;"></i>
        No subscribers found matching "<strong>${esc(q)}</strong>"
      </div>`;
      return;
    }

    ddBody.innerHTML = data.results.map(s => renderItem(s, q)).join('');
  } catch(e) {
    ddBody.innerHTML = '<div class="dd-empty"><i class="fas fa-wifi me-2"></i>Connection error: ' + esc(e.message) + '</div>';
  }
}

// Input events — debounce 220ms
searchInput.addEventListener('input', function() {
  const q = this.value.trim();
  btnClear.style.display = q ? 'block' : 'none';
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => runSearch(q), 220);
});

searchInput.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') { closeDD(); this.blur(); }
});

// Clear button
btnClear.addEventListener('click', function() {
  searchInput.value = '';
  lastQuery = '';
  btnClear.style.display = 'none';
  closeDD();
  searchInput.focus();
});

// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
  if (!document.getElementById('formSub').contains(e.target)) closeDD();
});

// Re-open when clicking back in the input
searchInput.addEventListener('focus', function() {
  if (this.value.trim().length > 0 && ddBody.children.length > 0) openDD();
});

// ── AJAX Check-in (called from dropdown button) ──────────────
function doCheckin(btn, memberId) {
  btn.classList.add('loading');
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Checking in…';
  btn.disabled  = true;

  const fd = new FormData();
  fd.append('member_id',   memberId);
  fd.append('member_type', 'subscription');

  fetch('attendance_api.php?action=checkin', { method:'POST', body: fd, credentials:'same-origin' })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        // Mark button as done
        btn.classList.remove('loading');
        btn.innerHTML = '<i class="fas fa-check"></i> Checked In';
        btn.style.cssText = 'background:linear-gradient(135deg,#d1fae5,#a7f3d0);color:#059669;cursor:not-allowed;box-shadow:none;';

        toast(`<strong>${esc(data.entry.name)}</strong> checked in at ${esc(data.entry.time)} ✓`, 'success');

        // Add row to subscriber attendance table
        const tbody = document.getElementById('subTbody');
        const empty = document.getElementById('subEmpty');
        if (empty) empty.remove();

        if (!knownIds.has(data.entry.id)) {
          knownIds.add(data.entry.id);
          tbody.insertBefore(buildRow(data.entry, true), tbody.firstChild);
          updateCounts();
        }

        // Clear search after short delay for feedback
        setTimeout(() => {
          searchInput.value = '';
          lastQuery = '';
          btnClear.style.display = 'none';
          closeDD();
        }, 1200);

      } else {
        btn.classList.remove('loading');
        btn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Check In';
        btn.disabled  = false;
        toast(data.message || 'Check-in failed.', 'error');
      }
    })
    .catch(() => {
      btn.classList.remove('loading');
      btn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Check In';
      btn.disabled  = false;
      toast('Network error. Please try again.', 'error');
    });
}

// ── Background polling (adds rows from other devices) ─────────
let lastTs = null;

async function pollAttendance() {
  try {
    const res  = await fetch('attendance_api.php?action=list&_=' + Date.now(), {credentials:'same-origin'});
    const data = await res.json();
    if (!data.success) return;

    if (data.latest_ts === lastTs && lastTs !== null) return;
    lastTs = data.latest_ts;

    const allEntries = [...(data.walkins||[]), ...(data.subscribers||[])];
    let addedAny = false;

    allEntries.forEach(entry => {
      if (knownIds.has(entry.id)) return;
      knownIds.add(entry.id);
      addedAny = true;

      const isWalkin = entry.type === 'walkin';
      const tbody    = isWalkin ? document.getElementById('walkinTbody') : document.getElementById('subTbody');
      const empty    = document.getElementById(isWalkin ? 'walkinEmpty' : 'subEmpty');
      if (empty) empty.remove();

      tbody.insertBefore(buildRow(entry, true), tbody.firstChild);
      if (isWalkin) renumberWalkin();
      toast(`<strong>${esc(entry.name)}</strong> checked in at ${esc(entry.time)} ✓`, 'success');
    });

    if (addedAny) updateCounts();
  } catch(e) { /* silent fail */ }
}

// Poll every 6 seconds — safe for 2-3 concurrent staff users on InfinityFree.
setInterval(pollAttendance, 6000);
</script>
JS;
include 'footer.php';
?>
