/* SIORMAWA — komponen halaman CRUD generik (tabel + pencarian + filter + paging + form modal) */
function crudPage(cfg) {
  const state = { rows: [], page: 1, size: cfg.pageSize || 10, q: '', filters: {} };
  const root = document.getElementById(cfg.mount || 'crud');
  const canCreate = cfg.canCreate ?? true;

  root.innerHTML = `
    <div class="card">
      <div class="card-head">
        <div class="toolbar">
          <div class="search">${icon('search')}<input class="input" placeholder="${esc(cfg.searchPlaceholder || 'Cari...')}" data-q></div>
          ${(cfg.filters || []).map((f) => `<select class="input" data-filter="${f.name}"><option value="">${esc(f.label)}</option>
            ${f.options.map((o) => `<option value="${esc(o.value)}">${esc(o.label)}</option>`).join('')}</select>`).join('')}
        </div>
        ${canCreate ? `<button class="btn" data-add>${icon('plus')}${esc(cfg.addText || 'Tambah Data')}</button>` : ''}
      </div>
      <div class="table-wrap"><table>
        <thead><tr><th style="width:48px">No</th>${cfg.columns.map((c) => `<th class="${c.cls || ''}">${esc(c.label)}</th>`).join('')}<th class="actions">Aksi</th></tr></thead>
        <tbody data-body><tr><td colspan="99" class="empty">Memuat data...</td></tr></tbody>
      </table></div>
      <div class="pager"><span data-info></span><div class="btns"><button class="btn btn-ghost btn-sm" data-prev>‹ Sebelumnya</button><button class="btn btn-ghost btn-sm" data-next>Berikutnya ›</button></div></div>
    </div>`;

  const $ = (s) => root.querySelector(s);
  let timer;
  $('[data-q]').oninput = (e) => { clearTimeout(timer); timer = setTimeout(() => { state.q = e.target.value; state.page = 1; load(); }, 300); };
  root.querySelectorAll('[data-filter]').forEach((s) => (s.onchange = () => { state.filters[s.dataset.filter] = s.value; state.page = 1; load(); }));
  $('[data-prev]').onclick = () => { if (state.page > 1) { state.page--; render(); } };
  $('[data-next]').onclick = () => { if (state.page * state.size < state.rows.length) { state.page++; render(); } };
  if (canCreate) $('[data-add]').onclick = () => openEditor(null);

  async function load() {
    const p = new URLSearchParams({ ...(cfg.baseQuery || {}), ...state.filters });
    if (state.q) p.set('q', state.q);
    for (const [k, v] of [...p.entries()]) if (v === '') p.delete(k);
    try {
      state.rows = (await api(`${cfg.endpoint}?${p}`)).data;
      render();
      cfg.onLoad?.(state.rows);
    } catch (e) {
      $('[data-body]').innerHTML = `<tr><td colspan="99" class="empty">${esc(e.message)}</td></tr>`;
    }
  }

  function render() {
    const start = (state.page - 1) * state.size;
    const rows = state.rows.slice(start, start + state.size);
    $('[data-body]').innerHTML = rows.length ? rows.map((r, i) => `<tr>
        <td class="dim">${start + i + 1}</td>
        ${cfg.columns.map((c) => `<td class="${c.cls || ''}">${c.render ? c.render(r) : esc(r[c.key])}</td>`).join('')}
        <td class="actions">
          ${cfg.extraActions ? cfg.extraActions(r) : ''}
          ${(cfg.canEdit ? cfg.canEdit(r) : true) ? `<button class="icon-btn" title="Ubah" data-edit="${r[cfg.idKey]}">${icon('edit')}</button>` : ''}
          ${(cfg.canDelete ? cfg.canDelete(r) : true) ? `<button class="icon-btn del" title="Hapus" data-del="${r[cfg.idKey]}">${icon('trash')}</button>` : ''}
        </td></tr>`).join('')
      : `<tr><td colspan="99" class="empty">Belum ada data${state.q ? ' yang cocok dengan pencarian' : ''}.</td></tr>`;
    const total = state.rows.length;
    $('[data-info]').textContent = total ? `Menampilkan ${start + 1}–${Math.min(start + state.size, total)} dari ${total} data` : '0 data';
    $('[data-prev]').disabled = state.page <= 1;
    $('[data-next]').disabled = state.page * state.size >= total;

    root.querySelectorAll('[data-edit]').forEach((b) => (b.onclick = () => openEditor(state.rows.find((r) => String(r[cfg.idKey]) === b.dataset.edit))));
    root.querySelectorAll('[data-del]').forEach((b) => (b.onclick = () => remove(state.rows.find((r) => String(r[cfg.idKey]) === b.dataset.del))));
    cfg.afterRender?.(root, state.rows);
  }

  async function openEditor(row) {
    const fields = await cfg.formFields(row);
    openForm({
      title: (row ? 'Ubah ' : 'Tambah ') + cfg.entity,
      fields,
      values: row ? (cfg.toForm ? cfg.toForm(row) : row) : (cfg.defaults || {}),
      onSubmit: async (data) => {
        if (cfg.beforeSubmit) data = cfg.beforeSubmit(data, row);
        const res = row
          ? await api(`${cfg.endpoint}?id=${row[cfg.idKey]}`, { method: 'PUT', body: data })
          : await api(cfg.endpoint, { method: 'POST', body: data });
        toast(res.message);
        load();
      },
    });
  }

  async function remove(row) {
    if (!(await confirmBox(`Hapus ${cfg.entity.toLowerCase()} "${cfg.labelOf ? cfg.labelOf(row) : row[cfg.idKey]}"? Data yang dihapus tidak bisa dikembalikan.`))) return;
    try {
      const res = await api(`${cfg.endpoint}?id=${row[cfg.idKey]}`, { method: 'DELETE' });
      toast(res.message);
      load();
    } catch (e) { toast(e.message, 'bad'); }
  }

  load();
  return { reload: load, openEditor };
}
