document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.getElementById('togglePassword');
  const pass = document.getElementById('password');
  if (toggle && pass) {
    toggle.addEventListener('click', () => {
      const show = pass.type === 'password';
      pass.type = show ? 'text' : 'password';
      toggle.textContent = show ? 'Hide' : 'Show';
      toggle.setAttribute('aria-pressed', String(show));
    });
  }

  const menu = document.getElementById('menuToggle');
  const sidebar = document.getElementById('sidebar');
  const backdrop = document.getElementById('sidebarBackdrop');
  const setDrawer = (open) => {
    if (!sidebar || !menu) return;
    sidebar.classList.toggle('open', open);
    backdrop?.classList.toggle('open', open);
    menu.setAttribute('aria-expanded', String(open));
  };
  if (menu && sidebar) {
    menu.addEventListener('click', () => setDrawer(!sidebar.classList.contains('open')));
    backdrop?.addEventListener('click', () => setDrawer(false));
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && sidebar.classList.contains('open')) setDrawer(false);
    });
  }

  const themeBtn = document.getElementById('themeToggle');
  if (themeBtn) {
    themeBtn.addEventListener('click', () => {
      const root = document.documentElement;
      const isDark = root.getAttribute('data-theme') === 'dark' ||
        (!root.hasAttribute('data-theme') && window.matchMedia('(prefers-color-scheme: dark)').matches);
      const next = isDark ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      localStorage.setItem('cdas_theme', next);
    });
  }

  const shop = document.getElementById('shop');
  const eq = document.getElementById('equipment');
  const sub = document.getElementById('sub_equipment');
  if (shop && eq && sub) {
    shop.addEventListener('change', async () => {
      eq.innerHTML = '<option value="">Loading…</option>';
      eq.disabled = true;
      sub.innerHTML = '<option value="">Select equipment first</option>';
      sub.disabled = true;
      if (!shop.value) {
        eq.innerHTML = '<option value="">Select shop first</option>';
        return;
      }
      try {
        const r = await fetch(`equipment_api.php?action=equipment&shop_code=${encodeURIComponent(shop.value)}`);
        const rows = await r.json();
        eq.innerHTML = '<option value="">Select equipment</option>' +
          rows.map(x => `<option value="${escapeHtml(x.eqpt_code)}">${escapeHtml(x.eqpt_name)}</option>`).join('');
        eq.disabled = false;
      } catch {
        eq.innerHTML = '<option value="">Unable to load equipment</option>';
      }
    });

    eq.addEventListener('change', async () => {
      sub.innerHTML = '<option value="">Loading…</option>';
      sub.disabled = true;
      if (!eq.value) {
        sub.innerHTML = '<option value="">Select equipment first</option>';
        return;
      }
      try {
        const r = await fetch(`equipment_api.php?action=sub_equipment&shop_code=${encodeURIComponent(shop.value)}&eqpt_code=${encodeURIComponent(eq.value)}`);
        const rows = await r.json();
        sub.innerHTML = '<option value="">Select sub-equipment</option>' +
          rows.map(x => `<option value="${escapeHtml(x.id)}">${escapeHtml(x.label)}</option>`).join('');
        sub.disabled = false;
      } catch {
        sub.innerHTML = '<option value="">Unable to load sub-equipment</option>';
      }
    });
  }

  const from = document.getElementById('delay_from');
  const to = document.getElementById('delay_upto');
  const ft = document.getElementById('delay_from_time');
  const tt = document.getElementById('delay_upto_time');
  const preview = document.getElementById('durationPreview');

  const updatePreview = () => {
    if (!preview || !from?.value || !to?.value || !ft?.value || !tt?.value) return;
    const start = new Date(`${from.value}T${ft.value}`);
    const end = new Date(`${to.value}T${tt.value}`);
    const mins = Math.round((end - start) / 60000);
    if (Number.isNaN(mins) || mins <= 0) {
      preview.textContent = 'End must be after start';
      return;
    }
    const h = Math.floor(mins / 60);
    const m = mins % 60;
    preview.innerHTML = `Calculated duration: <strong>${h ? `${h}h ${m}m` : `${m}m`}</strong>`;
  };

  if (from && to) {
    const now = new Date();
    const today = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
    const time = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
    from.value = today;
    to.value = today;
    if (ft) ft.value = time;
    if (tt) tt.value = time;
    [from, to, ft, tt].forEach(el => el?.addEventListener('change', updatePreview));
    updatePreview();
  }

  const chartContainer = document.getElementById('agencyChart');
  if (chartContainer && window.cdasChart) {
    renderBarChart(chartContainer, window.cdasChart.labels || [], window.cdasChart.values || []);
  }
});

function escapeHtml(v) {
  return String(v).replace(/[&<>"']/g, c => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[c]));
}

function renderBarChart(container, labels, values) {
  if (!labels.length) {
    container.innerHTML = '<p class="empty">No downtime recorded for this period.</p>';
    return;
  }

  const width = 460;
  const height = 220;
  const pad = { top: 22, right: 16, bottom: 32, left: 42 };
  const plotW = width - pad.left - pad.right;
  const plotH = height - pad.top - pad.bottom;
  const maxVal = Math.max(...values, 1);
  const ticks = 4;

  let svg = `<svg class="bar-chart" viewBox="0 0 ${width} ${height}" role="img" aria-label="Downtime by agency in hours">`;

  for (let i = 0; i <= ticks; i++) {
    const y = pad.top + (plotH * i) / ticks;
    const tickVal = ((maxVal * (ticks - i)) / ticks).toFixed(maxVal < 10 ? 1 : 0);
    svg += `<line class="bar-chart-grid" x1="${pad.left}" y1="${y}" x2="${width - pad.right}" y2="${y}"/>`;
    svg += `<text class="bar-chart-label" x="${pad.left - 8}" y="${y + 4}" text-anchor="end">${tickVal}</text>`;
  }

  const slotW = plotW / labels.length;
  const barW = Math.min(46, slotW * 0.56);

  labels.forEach((label, idx) => {
    const val = Number(values[idx]) || 0;
    const barH = (val / maxVal) * plotH;
    const x = pad.left + idx * slotW + (slotW - barW) / 2;
    const y = pad.top + plotH - barH;
    const cx = x + barW / 2;

    svg += `<rect class="bar-chart-rect" x="${x.toFixed(1)}" y="${y.toFixed(1)}" width="${barW.toFixed(1)}" height="${barH.toFixed(1)}" rx="3"><title>${escapeHtml(label)}: ${val} hrs</title></rect>`;
    svg += `<text class="bar-chart-value" x="${cx.toFixed(1)}" y="${Math.max(12, y - 6).toFixed(1)}" text-anchor="middle">${val}h</text>`;
    svg += `<text class="bar-chart-label" x="${cx.toFixed(1)}" y="${height - 10}" text-anchor="middle">${escapeHtml(label)}</text>`;
  });

  svg += '</svg>';
  container.innerHTML = svg;
}
