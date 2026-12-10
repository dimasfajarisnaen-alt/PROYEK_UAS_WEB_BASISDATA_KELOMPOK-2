/* SIORMAWA — fungsi bersama frontend: API, layout, modal, toast, format */
const API = '../backend/api/';

const ICON = {
  home: '<path d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
  cal: '<rect x="3" y="4.5" width="18" height="16.5" rx="2"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/>',
  org: '<path d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-5h6v5M9 11h.01M15 11h.01"/>',
  users: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.6-3.6 3.3-5.5 6.5-5.5s5.9 1.9 6.5 5.5M16 4.5a3.5 3.5 0 0 1 0 7M18 14.6c2 .6 3.2 2.5 3.5 5.4"/>',
  student: '<path d="m2 9 10-5 10 5-10 5z"/><path d="M6 11v5c2 2 10 2 12 0v-5M22 9v6"/>',
  tag: '<path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9z"/><circle cx="7.5" cy="7.5" r="1.5"/>',
  key: '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M17 6l3 3M15 8l2 2"/>',
  chart: '<path d="M3 3v18h18"/><path d="M7 15l4-5 4 3 5-7"/>',
  logout: '<path d="M15 17l5-5-5-5M20 12H9M12 21H5a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1h7"/>',
  plus: '<path d="M12 5v14M5 12h14"/>',
  edit: '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
  trash: '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
  search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
  eye: '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
  x: '<path d="M6 6l12 12M18 6 6 18"/>',
  menu: '<path d="M4 6h16M4 12h16M4 18h16"/>',
  check: '<path d="m5 12 5 5 9-10"/>',
  money: '<rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/><path d="M6 9.5v5M18 9.5v5"/>',
  clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
  download: '<path d="M12 3v12M7 10l5 5 5-5M4 20h16"/>',
};
const icon = (n) => `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">${ICON[n] || ''}</svg>`;

/* ---------- Pemanggilan API ---------- */
async function api(path, { method = 'GET', body } = {}) {
  const res = await fetch(API + path, {
    method,
    credentials: 'same-origin',
    headers: body ? { 'Content-Type': 'application/json' } : {},
    body: body ? JSON.stringify(body) : undefined,
  });
  let json;
  try { json = await res.json(); } catch { json = { success: false, message: 'Respons server tidak valid (cek koneksi database / PHP).' }; }
  if (res.status === 401 && !location.pathname.endsWith('index.html') && !path.startsWith('auth.php?action=login')) {
    location.href = 'index.html';
    throw new Error('Belum login');
  }
  if (!res.ok || json.success === false) {
    const err = new Error(json.message || 'Terjadi kesalahan');
    err.errors = json.errors || {};
    throw err;
  }
  return json;
}

/* ---------- Format ---------- */
const rupiah = (n) => 'Rp' + Number(n || 0).toLocaleString('id-ID', { maximumFractionDigits: 0 });
const rupiahShort = (n) => {
  n = Number(n || 0);
  if (n >= 1e9) return 'Rp' + (n / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M';
  if (n >= 1e6) return 'Rp' + (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
  return rupiah(n);
};
const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const tgl = (s) => { if (!s) return '-'; const [y, m, d] = s.slice(0, 10).split('-'); return `${+d} ${BULAN[+m - 1]} ${y}`; };
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
const badge = (s) => `<span class="badge b-${String(s || 'default').replace(/\s+/g, '-')}">${esc(s)}</span>`;
const qs = (k) => new URLSearchParams(location.search).get(k);

/* ---------- Toast ---------- */
function toast(msg, type = 'ok') {
  let wrap = document.querySelector('.toast-wrap');
  if (!wrap) { wrap = document.createElement('div'); wrap.className = 'toast-wrap'; document.body.appendChild(wrap); }
  const t = document.createElement('div');
  t.className = 'toast ' + type;
  t.textContent = msg;
  wrap.appendChild(t);
  setTimeout(() => t.remove(), 3500);
}

/* ---------- Layout (sidebar + topbar) ---------- */
let USER = null;
const MENU = [
  { label: 'Utama' },
  { href: 'dashboard.html', text: 'Dashboard', ic: 'home' },
  { href: 'kegiatan.html', text: 'Kegiatan', ic: 'cal' },
  { label: 'Master Data' },
  { href: 'organisasi.html', text: 'Organisasi', ic: 'org' },
  { href: 'anggota.html', text: 'Keanggotaan', ic: 'users' },
  { href: 'mahasiswa.html', text: 'Mahasiswa', ic: 'student' },
  { href: 'kategori.html', text: 'Kategori Kegiatan', ic: 'tag' },
  { label: 'Laporan' },
  { href: 'laporan.html', text: 'Laporan & Data Studio', ic: 'chart' },
  { href: 'users.html', text: 'Pengguna', ic: 'key', admin: true },
];

async function initLayout(title, subtitle = '') {
  try { USER = (await api('auth.php?action=me')).data; } catch { return null; }
  const page = location.pathname.split('/').pop() || 'dashboard.html';
  const nav = MENU.filter((m) => !m.admin || USER.role === 'admin').map((m) => m.label
    ? `<div class="nav-label">${m.label}</div>`
    : `<a href="${m.href}" class="${page === m.href || (m.href === 'kegiatan.html' && page === 'kegiatan-detail.html') ? 'active' : ''}">${icon(m.ic)}${m.text}</a>`).join('');

  const content = document.getElementById('content');
  const shell = document.createElement('div');
  shell.className = 'layout';
  shell.innerHTML = `
    <aside class="sidebar" id="sidebar">
      <div class="brand"><div class="brand-mark">S</div><div><b>SIORMAWA</b><small>Manajemen Kegiatan Ormawa</small></div></div>
      <nav class="nav">${nav}<a href="#" id="logoutBtn">${icon('logout')}Keluar</a></nav>
      <div class="side-foot">© ${new Date().getFullYear()} SIORMAWA</div>
    </aside>
    <div class="main">
      <header class="topbar">
        <div style="display:flex;align-items:center;gap:10px">
          <button class="icon-btn menu-btn" id="menuBtn" aria-label="Menu">${icon('menu')}</button>
          <div><h1>${esc(title)}</h1>${subtitle ? `<div class="sub">${esc(subtitle)}</div>` : ''}</div>
        </div>
        <div class="user-chip">
          <div class="who"><b>${esc(USER.nama)}</b><small>${USER.role === 'admin' ? 'Admin Kemahasiswaan' : 'Pengurus ' + esc(USER.organisasi || '')}</small></div>
          <div class="avatar">${esc(USER.nama.charAt(0))}</div>
        </div>
      </header>
      <main class="content" id="contentSlot"></main>
    </div>`;
  document.body.prepend(shell);
  shell.querySelector('#contentSlot').appendChild(content);
  content.hidden = false;

  shell.querySelector('#menuBtn').onclick = () => shell.querySelector('#sidebar').classList.toggle('open');
  shell.querySelector('#logoutBtn').onclick = async (e) => {
    e.preventDefault();
    await api('auth.php?action=logout', { method: 'POST' });
    location.href = 'index.html';
  };
  return USER;
}

/* ---------- Modal formulir generik ----------
   fields: [{ name, label, type: text|number|date|email|password|select|textarea, options:[{value,label}], required, full, help }]
*/
function openForm({ title, fields, values = {}, submitText = 'Simpan', onSubmit }) {
  let bg = document.getElementById('modalBg');
  if (!bg) { bg = document.createElement('div'); bg.id = 'modalBg'; bg.className = 'modal-bg'; document.body.appendChild(bg); }
  const inputHtml = (f) => {
    const v = values[f.name] ?? f.default ?? '';
    const req = f.required ? 'required' : '';
    if (f.type === 'select') {
      return `<select class="input" name="${f.name}" ${req}><option value="">— Pilih —</option>${(f.options || []).map((o) =>
        `<option value="${esc(o.value)}" ${String(o.value) === String(v) ? 'selected' : ''}>${esc(o.label)}</option>`).join('')}</select>`;
    }
    if (f.type === 'textarea') return `<textarea class="input" name="${f.name}" rows="3" ${req}>${esc(v)}</textarea>`;
    return `<input class="input" type="${f.type || 'text'}" name="${f.name}" value="${esc(v)}" ${req} ${f.type === 'number' ? 'step="any" min="0"' : ''} ${f.placeholder ? `placeholder="${esc(f.placeholder)}"` : ''}>`;
  };
  bg.innerHTML = `
    <form class="modal" novalidate>
      <div class="modal-head"><h3>${esc(title)}</h3><button type="button" class="icon-btn" data-close>${icon('x')}</button></div>
      <div class="modal-body"><div class="form-grid">
        ${fields.map((f) => `<div class="field ${f.full ? 'full' : ''}" data-f="${f.name}">
          <label>${esc(f.label)} ${f.required ? '<span class="req">*</span>' : ''}</label>
          ${inputHtml(f)}${f.help ? `<span class="help">${esc(f.help)}</span>` : ''}<span class="err"></span></div>`).join('')}
      </div></div>
      <div class="modal-foot"><button type="button" class="btn btn-ghost" data-close>Batal</button><button class="btn" type="submit">${esc(submitText)}</button></div>
    </form>`;
  bg.classList.add('show');
  const form = bg.querySelector('form');
  const close = () => bg.classList.remove('show');
  bg.querySelectorAll('[data-close]').forEach((b) => (b.onclick = close));
  bg.onclick = (e) => { if (e.target === bg) close(); };
  form.querySelector('.input')?.focus();

  form.onsubmit = async (e) => {
    e.preventDefault();
    form.querySelectorAll('.field').forEach((f) => { f.classList.remove('has-err'); f.querySelector('.err').textContent = ''; });
    const data = {};
    let bad = false;
    fields.forEach((f) => {
      const v = form.elements[f.name].value.trim();
      data[f.name] = v === '' ? null : v;
      if (f.required && v === '') { markErr(form, f.name, 'wajib diisi'); bad = true; }
    });
    if (bad) return;
    const btn = form.querySelector('[type=submit]');
    btn.disabled = true;
    try {
      await onSubmit(data);
      close();
    } catch (err) {
      Object.entries(err.errors || {}).forEach(([k, m]) => markErr(form, k, m));
      toast(err.message, 'bad');
    } finally { btn.disabled = false; }
  };
}
function markErr(form, name, msg) {
  const f = form.querySelector(`[data-f="${name}"]`);
  if (f) { f.classList.add('has-err'); f.querySelector('.err').textContent = msg; }
}

function confirmBox(message, { okText = 'Hapus', danger = true } = {}) {
  return new Promise((resolve) => {
    let bg = document.getElementById('modalBg');
    if (!bg) { bg = document.createElement('div'); bg.id = 'modalBg'; bg.className = 'modal-bg'; document.body.appendChild(bg); }
    bg.innerHTML = `<div class="modal" style="max-width:420px">
      <div class="modal-head"><h3>Konfirmasi</h3></div>
      <div class="modal-body">${esc(message)}</div>
      <div class="modal-foot"><button class="btn btn-ghost" data-no>Batal</button><button class="btn ${danger ? 'btn-danger' : ''}" data-yes>${esc(okText)}</button></div></div>`;
    bg.classList.add('show');
    const done = (v) => { bg.classList.remove('show'); resolve(v); };
    bg.querySelector('[data-no]').onclick = () => done(false);
    bg.querySelector('[data-yes]').onclick = () => done(true);
  });
}

/* Ambil daftar pilihan (select) dari API */
async function options(endpoint, valueKey, labelFn) {
  const rows = (await api(endpoint)).data;
  return rows.map((r) => ({ value: r[valueKey], label: labelFn(r) }));
}
