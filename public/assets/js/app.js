const B = document.body.dataset, $ = s => document.querySelector(s);
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const left = m => m >= 60 ? Math.floor(m / 60) + 'h ' + (m % 60) + 'm' : m + 'm';

function toast(msg, bad) {
  const t = $('#toast'); t.textContent = msg; t.className = 'toast show' + (bad ? ' bad' : '');
  setTimeout(() => t.className = 'toast', 4000);
}
async function post(url, data) {
  const f = new FormData();
  for (const k in data) f.append(k, data[k]);
  f.append('csrf', B.csrf);
  const r = await fetch(url, { method: 'POST', body: f });
  const j = await r.json().catch(() => ({ error: 'Server error' }));
  if (!r.ok) throw new Error(j.error || 'Request failed');
  return j;
}
const run = async (fn, ok) => { try { await fn(); if (ok) toast(ok); setTimeout(() => location.reload(), 700); } catch (e) { toast(e.message, true); } };

/* ---------- Surplus board ---------- */
let seen = null, unread = 0, lastList = [];
const baseTitle = document.title;
const allergenText = l => l.allergens.length ? 'Contains: ' + l.allergens.join(', ') : 'No declared allergens';

function card(l) {
  const label = { safe: 'Safe to eat', soon: 'Eat soon' }[l.safety];
  const btn = l.mine ? '<a class="btn ghost block" href="my-claims.php">Reserved ✓</a>'
                     : `<label>Number of portions<input type="number" data-qty="${l.id}" min="1" max="${l.portions_left}" value="1"></label>
                       <button class="btn block" data-reserve="${l.id}">Reserve</button>`;
  return `<article class="card">
    <div class="row"><span class="badge ${l.safety}">${label} · ${left(l.mins_left)} left</span><span class="portions">${l.portions_left} left</span></div>
    <h3>${esc(l.title)}</h3><p class="muted">${esc(l.description)}</p>
    <p class="allergen ${l.allergens.length ? 'has' : ''}">⚠️ ${esc(allergenText(l))}</p>
    <ul class="meta"><li>🥣 ${esc(l.ingredients)}</li><li>📍 ${esc(l.location)}</li><li>🕒 Pickup ${l.window_label}</li>
    <li>👨‍🍳 Prepared ${l.prepared_label}</li><li>⏳ Eat by ${l.consume_label}</li><li>🏪 ${esc(l.vendor)}</li></ul>${btn}</article>`;
}
async function loadBoard() {
  try {
    const d = await (await fetch('../api/listings.php')).json();
    lastList = d.listings;
    // keep the numbers the user has typed when the board refreshes
    const typed = [...document.querySelectorAll('[data-qty]')].map(i => [i.dataset.qty, i.value, i === document.activeElement]);
    $('#board').innerHTML = d.listings.length ? d.listings.map(card).join('')
      : '<div class="empty">No surplus food right now. Check back soon 🌿</div>';
    for (const [id, v, focused] of typed) {
      const i = $(`[data-qty="${id}"]`);
      if (i) { i.value = v; if (focused) i.focus(); }
    }
    // In-page alert: announce listings that appeared since the last refresh
    if (seen) {
      const fresh = d.listings.filter(l => !seen.has(l.id));
      if (fresh.length) {
        toast('🆕 New surplus: ' + fresh[0].title + (fresh.length > 1 ? ' +' + (fresh.length - 1) + ' more' : ''));
        if (document.hidden) { unread += fresh.length; document.title = '(' + unread + ') ' + baseTitle; }
      }
    }
    seen = new Set(d.listings.map(l => l.id));
  } catch { toast('Could not refresh the board.', true); }
}
function goLive() {
  loadBoard(); setInterval(loadBoard, 30000);          // fallback polling + countdown refresh
  document.addEventListener('visibilitychange', () => { if (!document.hidden) { unread = 0; document.title = baseTitle; } });
  if (!window.EventSource) return;
  const es = new EventSource('../api/stream.php');      // near-real-time push over HTTP
  es.addEventListener('update', loadBoard);
  es.onopen = () => $('#live').classList.remove('off');
  es.onerror = () => $('#live').classList.add('off');
}
if (B.page === 'board') goLive();

/* ---------- Click actions (event delegation) ---------- */
document.addEventListener('click', e => {
  const t = e.target.closest('button'); if (!t) return;
  if (t.dataset.reserve) {
    if (B.auth !== '1') return location.href = 'login.php';
    if (['vendor', 'admin'].includes(B.role)) return toast('Vendor accounts cannot reserve food.', true);
    const l = lastList.find(x => x.id == t.dataset.reserve);
    const qty = Number($(`[data-qty="${t.dataset.reserve}"]`).value);
    if (!Number.isInteger(qty) || qty < 1 || (l && qty > l.portions_left)) return toast('Choose between 1 and ' + (l ? l.portions_left : 1) + ' portions.', true);
    if (l && !confirm('Allergen check\n\n' + l.title + '\n' + allergenText(l) + '\nIngredients: ' + l.ingredients + '\n\nReserve ' + qty + ' portion(s)?')) return;
    post('../api/reserve.php', { listing_id: t.dataset.reserve, quantity: qty })
      .then(r => { toast('Reserved! Your pickup code is ' + r.code + ' (see My claims)'); loadBoard(); })
      .catch(err => { toast(err.message, true); loadBoard(); });
  }
  if (t.dataset.cancel && confirm('Cancel this reservation?')) run(() => post('../api/reserve.php', { action: 'cancel', reservation_id: t.dataset.cancel }), 'Reservation cancelled');
  if (t.dataset.status) run(() => post('../api/listings_status.php', { id: t.dataset.id, status: t.dataset.status }), 'Listing updated');
  if (t.dataset.edit) {
    const d = JSON.parse(t.dataset.edit), f = $('#listingForm');
    for (const k in d) if (k !== 'allergens') f.elements[k].value = d[k];
    const set = d.allergens ? d.allergens.split(',') : [];
    f.querySelectorAll('input[name=allergens]').forEach(c => c.checked = set.includes(c.value));
    f.elements.safety_confirmed.checked = false;        // vendor must re-confirm on every edit
    // posting an ended item again: the new batch needs new times
    const again = !!t.dataset.repost;
    if (again) ['prepared_at', 'consume_by', 'pickup_start', 'pickup_end'].forEach(k => f.elements[k].value = '');
    $('#formTitle').textContent = again ? 'Post again as new food' : 'Edit listing'; f.scrollIntoView({ behavior: 'smooth' });
  }
  if (t.id === 'resetForm') { const f = $('#listingForm'); f.reset(); f.elements.id.value = ''; $('#formTitle').textContent = 'Post surplus food'; }
});

/* ---------- Vendor forms ---------- */
const lf = $('#listingForm');
if (lf) lf.addEventListener('submit', e => {
  e.preventDefault();
  const fd = new FormData(lf), data = Object.fromEntries(fd);
  data.allergens = fd.getAll('allergens').join(',');
  run(() => post('../api/listings_save.php', data), 'Listing saved');
});
const vf = $('#verifyForm');
if (vf) vf.addEventListener('submit', async e => {
  e.preventDefault();
  try { const r = await post('../api/verify.php', { code: vf.elements.code.value }); sessionStorage.setItem('verified', JSON.stringify(r)); location.reload(); }
  catch (err) { toast(err.message, true); }
});

// Show the last verified pickup under the form (survives the page reload)
const done = vf && sessionStorage.getItem('verified');
if (done) {
  const r = JSON.parse(done);
  sessionStorage.removeItem('verified');
  $('#verifyResult').innerHTML = `✓ Verified: ${esc(r.title)} (${esc(r.location)})<br><strong>Portions to hand over: ${r.quantity}</strong>`;
}
