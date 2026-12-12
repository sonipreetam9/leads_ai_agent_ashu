<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';
require_login();

$q = trim($_GET['q'] ?? '');
$fs = $_GET['status'] ?? '';

$sql = "SELECT * FROM leads WHERE 1=1";
$args = [];
if ($q !== '') {
    $sql .= " AND (name LIKE ? OR type LIKE ? OR address LIKE ? OR phone LIKE ?)";
    $args = array_merge($args, array_fill(0, 4, "%$q%"));
}
if ($fs !== '' && in_array($fs, STATUSES, true)) {
    $sql .= " AND status = ?";
    $args[] = $fs;
}
$sql .= " ORDER BY reviews DESC, id DESC";
$stmt = db()->prepare($sql);
$stmt->execute($args);
$leads = $stmt->fetchAll();

$counts = db()->query("SELECT status, COUNT(*) c FROM leads GROUP BY status")->fetchAll(PDO::FETCH_KEY_PAIR);
$total = array_sum($counts);
?>
<!doctype html>
<html lang="hi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sirsa Lead Agent</title>
<style>
  *{box-sizing:border-box}
  body{font-family:system-ui,sans-serif;background:#f3f4f6;margin:0;padding:16px;color:#111}
  .top{display:flex;flex-wrap:wrap;gap:10px;align-items:center;justify-content:space-between;margin-bottom:12px}
  h1{font-size:20px;margin:0}
  a.btn,button{padding:8px 12px;border-radius:8px;border:0;background:#2563eb;color:#fff;cursor:pointer;font-size:14px;text-decoration:none;display:inline-block}
  button.sec,a.sec{background:#e5e7eb;color:#111}
  button.red{background:#dc2626}
  button.green,a.green{background:#16a34a}
  .stats{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:12px}
  .stat{background:#fff;padding:6px 12px;border-radius:999px;font-size:13px;text-decoration:none;color:#111;box-shadow:0 1px 4px #0001}
  .stat.active{background:#2563eb;color:#fff}
  .filters{display:flex;gap:8px;margin-bottom:12px;flex-wrap:wrap}
  input[type=text],select,textarea{padding:8px;border:1px solid #ccc;border-radius:8px;font-size:14px;font-family:inherit}
  table{width:100%;border-collapse:collapse;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 2px 12px #0001}
  th,td{padding:10px;text-align:left;vertical-align:top;border-bottom:1px solid #eee;font-size:14px}
  th{background:#f9fafb;font-size:12px;text-transform:uppercase;color:#555}
  .muted{color:#666;font-size:12px}
  .pitchrow td{background:#f9fafb}
  .pitchrow textarea{width:100%;min-height:130px}
  .actions{display:flex;gap:6px;flex-wrap:wrap;margin-top:6px}
  .hidden{display:none}
  button:disabled{opacity:.6;cursor:wait}
  .tag{background:#fef3c7;padding:2px 8px;border-radius:999px;font-size:12px}
  @media(max-width:800px){th:nth-child(3),td:nth-child(3){display:none}}
</style>
</head>
<body>

<div class="top">
  <h1>Sirsa Lead Agent (<?= (int)$total ?> leads)</h1>
  <div>
    <button id="fetchBtn" onclick="fetchData()">&#x21bb; Naya data nikalo</button>
    <button class="sec" onclick="document.getElementById('addbox').classList.toggle('hidden')">+ Lead add</button>
    <a class="btn sec" href="logout.php">Logout</a>
  </div>
</div>

<div id="addbox" class="hidden" style="background:#fff;padding:12px;border-radius:12px;margin-bottom:12px">
  <input type="text" id="a_name" placeholder="Naam *">
  <input type="text" id="a_type" placeholder="Type (hospital/school)">
  <input type="text" id="a_phone" placeholder="Phone">
  <input type="text" id="a_addr" placeholder="Address">
  <button onclick="addLead()">Save</button>
</div>

<div id="fetchMsg" class="muted" style="margin-bottom:10px">
  <?php $lf = meta_get('last_fetch'); echo $lf ? 'Aakhri baar data nikala: ' . e($lf) . ' (' . (GOOGLE_PLACES_API_KEY !== '' ? 'Google Places' : 'OpenStreetMap') . ')' : ''; ?>
</div>

<div class="stats">
  <a class="stat <?= $fs === '' ? 'active' : '' ?>" href="index.php">Sab (<?= (int)$total ?>)</a>
  <?php foreach (STATUSES as $s): ?>
    <a class="stat <?= $fs === $s ? 'active' : '' ?>" href="?status=<?= e($s) ?>"><?= e($s) ?> (<?= (int)($counts[$s] ?? 0) ?>)</a>
  <?php endforeach; ?>
</div>

<form class="filters" method="get">
  <input type="text" name="q" value="<?= e($q) ?>" placeholder="Naam / type / area search">
  <?php if ($fs): ?><input type="hidden" name="status" value="<?= e($fs) ?>"><?php endif; ?>
  <button type="submit">Search</button>
</form>

<table>
  <thead>
    <tr><th>Business</th><th>Phone</th><th>Website / Rating</th><th>Status</th><th>Notes</th></tr>
  </thead>
  <tbody>
  <?php foreach ($leads as $l):
      $wa = wa_number($l['phone']);
  ?>
    <tr data-id="<?= (int)$l['id'] ?>">
      <td>
        <strong><?= e($l['name']) ?></strong><br>
        <span class="muted"><?= e($l['type']) ?><?= $l['address'] ? ' · ' . e($l['address']) : '' ?></span>
        <div class="actions">
          <button onclick="makePitch(<?= (int)$l['id'] ?>)">AI Pitch</button>
          <?php if ($l['phone']): ?><a class="btn sec" href="tel:<?= e(preg_replace('/[^\d+]/', '', $l['phone'])) ?>">Call</a><?php endif; ?>
          <button class="red" onclick="delLead(<?= (int)$l['id'] ?>)">Delete</button>
        </div>
      </td>
      <td><?= e($l['phone']) ?><?= (!$wa && $l['phone']) ? '<br><span class="muted">landline</span>' : '' ?></td>
      <td><span class="tag"><?= e($l['website_status'] ?: '-') ?></span>
        <?php if ((int)$l['reviews'] > 0): ?><br><span class="muted">&#9733; <?= e($l['rating']) ?> (<?= (int)$l['reviews'] ?> reviews)</span><?php endif; ?>
        <?php if (!empty($l['maps_url'])): ?><br><a class="muted" href="<?= e($l['maps_url']) ?>" target="_blank" rel="noopener">Map dekho</a><?php endif; ?></td>
      <td>
        <select onchange="setStatus(<?= (int)$l['id'] ?>, this.value)">
          <?php foreach (STATUSES as $s): ?>
            <option value="<?= e($s) ?>" <?= $l['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
          <?php endforeach; ?>
        </select>
      </td>
      <td><textarea rows="2" style="width:100%" onblur="saveNotes(<?= (int)$l['id'] ?>, this.value)" placeholder="Notes..."><?= e($l['notes']) ?></textarea></td>
    </tr>
    <tr class="pitchrow <?= $l['pitch'] ? '' : 'hidden' ?>" id="pr-<?= (int)$l['id'] ?>" data-wa="<?= e($wa ?? '') ?>">
      <td colspan="5">
        <textarea id="pt-<?= (int)$l['id'] ?>"><?= e($l['pitch']) ?></textarea>
        <div class="actions">
          <button class="sec" onclick="savePitch(<?= (int)$l['id'] ?>)">Edit save karo</button>
          <button class="sec" onclick="copyPitch(<?= (int)$l['id'] ?>)">Copy</button>
          <button onclick="makePitch(<?= (int)$l['id'] ?>)">Dobara banao</button>
          <?php if ($wa): ?>
            <button class="green" onclick="sendWA(<?= (int)$l['id'] ?>)">WhatsApp pe bhejo</button>
          <?php else: ?>
            <span class="muted">Landline hai, WhatsApp nahi. Call karo.</span>
          <?php endif; ?>
        </div>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$leads): ?>
    <tr><td colspan="5">Abhi data nahi hai. Upar "Naya data nikalo" dabao (pehli baar apne aap bhi chalta hai).</td></tr>
  <?php endif; ?>
  </tbody>
</table>

<script>
const CSRF = <?= json_encode(csrf()) ?>;

async function api(data) {
  const body = new URLSearchParams({...data, csrf: CSRF});
  const r = await fetch('api.php', {method: 'POST', body});
  const j = await r.json().catch(() => ({error: 'Server se galat jawab aaya'}));
  if (j.error) alert(j.error);
  return j;
}

async function setStatus(id, status) { await api({action: 'status', id, status}); }
async function saveNotes(id, notes) { await api({action: 'notes', id, notes}); }

async function makePitch(id) {
  const row = document.getElementById('pr-' + id);
  const ta = document.getElementById('pt-' + id);
  row.classList.remove('hidden');
  ta.value = 'AI pitch bana raha hai...';
  const j = await api({action: 'pitch', id});
  ta.value = j.pitch || '';
}

async function savePitch(id) {
  await api({action: 'save_pitch', id, pitch: document.getElementById('pt-' + id).value});
}

function copyPitch(id) {
  const ta = document.getElementById('pt-' + id);
  navigator.clipboard.writeText(ta.value);
}

async function sendWA(id) {
  const row = document.getElementById('pr-' + id);
  const text = document.getElementById('pt-' + id).value.trim();
  if (!text) return alert('Pehle pitch banao');
  await savePitch(id);
  window.open('https://wa.me/' + row.dataset.wa + '?text=' + encodeURIComponent(text), '_blank');
  if (confirm('Message bhej diya? Status "whatsapp_sent" kar du?')) {
    await setStatus(id, 'whatsapp_sent');
    location.reload();
  }
}

async function fetchData(auto) {
  const btn = document.getElementById('fetchBtn');
  const msg = document.getElementById('fetchMsg');
  btn.disabled = true;
  btn.textContent = 'Data nikal raha hai... (1-2 min lag sakte hain)';
  msg.textContent = auto ? 'Pehli baar hai, data apne aap nikal rahe hain...' : '';
  const j = await api({action: 'fetch'});
  btn.disabled = false;
  btn.innerHTML = '&#x21bb; Naya data nikalo';
  if (j.ok) {
    msg.textContent = j.source + ': ' + j.found + ' business mile, ' + j.with_website + ' ki website pehle se hai (skip), '
      + j.added + ' nayi leads add hui.';
    setTimeout(() => location.reload(), 1800);
  } else {
    msg.textContent = 'Error: ' + (j.error || 'pata nahi');
  }
}

<?php if ($total == 0 && meta_get('last_fetch') === ''): ?>
window.addEventListener('load', () => fetchData(true));
<?php endif; ?>

async function delLead(id) {
  if (!confirm('Is lead ko delete karna hai?')) return;
  await api({action: 'delete', id});
  location.reload();
}

async function addLead() {
  const j = await api({
    action: 'add',
    name: document.getElementById('a_name').value,
    type: document.getElementById('a_type').value,
    phone: document.getElementById('a_phone').value,
    address: document.getElementById('a_addr').value,
  });
  if (j.ok) location.reload();
}
</script>
</body>
</html>
