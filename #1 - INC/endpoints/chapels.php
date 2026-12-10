<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT u.user_id, u.full_name, u.role, u.account_status, l.lokal_name
     FROM users u
     JOIN lokals l ON u.lokal_id = l.lokal_id
     WHERE u.user_id = :id LIMIT 1'
);
$stmt->execute([':id' => (int)$_SESSION['user_id']]);
$currentUser = $stmt->fetch();

if (!$currentUser) {
    header('Location: api/logout.php');
    exit;
}

$isMod = ($currentUser['account_status'] === 'verified' and in_array($currentUser['role'], ['moderator', 'admin'], true));
$districts = $pdo->query('SELECT district_id, district_name FROM districts ORDER BY district_name')->fetchAll();
$allLokals = $pdo->query('SELECT lokal_id, lokal_name FROM lokals ORDER BY lokal_name')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Kapatiran Hub — Chapel Map &amp; Worship Schedules</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
</head>
<body class="bg-slate-100 text-slate-800 pb-20 md:pb-6">
  <nav class="bg-emerald-800 text-white sticky top-0 z-30 shadow">
    <div class="max-w-6xl mx-auto px-4 h-14 flex items-center justify-between">
      <span class="font-bold tracking-tight text-lg">Kapatiran Hub</span>
      <div class="flex items-center gap-3 text-xs">
        <span class="hidden sm:inline bg-emerald-900 px-2.5 py-1 rounded-full"><?= htmlspecialchars($currentUser['lokal_name']) ?></span>
        <a href="api/logout.php" class="bg-white/15 hover:bg-white/25 px-3 py-1.5 rounded-lg font-medium">Sign Out</a>
      </div>
    </div>
  </nav>

  <div class="max-w-6xl mx-auto px-4 pt-5 grid grid-cols-1 md:grid-cols-12 gap-5">
    <aside class="hidden md:block md:col-span-3 space-y-2">
      <a href="feed.php" class="flex items-center gap-2.5 bg-white hover:bg-slate-50 text-slate-700 font-medium px-4 py-2.5 rounded-xl text-sm">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z" /></svg>
        <span>Unified Home Feed</span>
      </a>
      <a href="chat.php" class="flex items-center gap-2.5 bg-white hover:bg-slate-50 text-slate-700 font-medium px-4 py-2.5 rounded-xl text-sm">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-9 6l2.5-3H19a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v9a2 2 0 002 2h1v3z" /></svg>
        <span>Chat Rooms</span>
      </a>
      <a href="chapels.php" class="flex items-center gap-2.5 bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-xl text-sm">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.33-6-10a6 6 0 1112 0c0 4.67-6 10-6 10zm0-7a3 3 0 100-6 3 3 0 000 6z" /></svg>
        <span>Chapel Map &amp; Schedules</span>
      </a>
      <a href="account.php" class="flex items-center gap-2.5 bg-white hover:bg-slate-50 text-slate-700 font-medium px-4 py-2.5 rounded-xl text-sm">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM4 20a8 8 0 0116 0" /></svg>
        <span>My Account</span>
      </a>
      <?php if ($isMod): ?>
        <a href="moderator.php" class="flex items-center gap-2.5 bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-900 font-semibold px-4 py-2.5 rounded-xl text-sm">
          <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v6c0 4.97-3.05 9.16-7 10-3.95-.84-7-5.03-7-10V6l7-3zm-2.5 9.5l2 2 3.5-4" /></svg>
          <span>Moderator Dashboard</span>
        </a>
      <?php endif; ?>
    </aside>

    <main class="md:col-span-9 space-y-4">
      <div class="bg-white rounded-2xl shadow-sm p-4 space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h1 class="text-base font-bold text-slate-900">INC Chapel Map &amp; Worship Service Directory</h1>
            <p class="text-xs text-slate-500">Filter by district, worship day, or service language. Officer rosters remain private for member safety.</p>
          </div>
          <?php if ($isMod): ?>
            <button type="button" id="openAddSchedBtn" class="bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold px-3.5 py-2 rounded-xl">+ Add Worship Schedule</button>
          <?php endif; ?>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5 pt-1">
          <select id="filterDistrict" class="border border-slate-300 rounded-xl px-3 py-2 text-xs bg-white">
            <option value="0">All Districts</option>
            <?php foreach ($districts as $d): ?>
              <option value="<?= (int)$d['district_id'] ?>"><?= htmlspecialchars($d['district_name']) ?></option>
            <?php endforeach; ?>
          </select>

          <select id="filterDay" class="border border-slate-300 rounded-xl px-3 py-2 text-xs bg-white">
            <option value="">All Worship Days</option>
            <option value="Thursday">Thursday (Huwebes)</option>
            <option value="Sunday">Sunday (Linggo)</option>
            <option value="Monday">Monday</option>
            <option value="Tuesday">Tuesday</option>
            <option value="Wednesday">Wednesday</option>
            <option value="Friday">Friday</option>
            <option value="Saturday">Saturday</option>
          </select>

          <select id="filterType" class="border border-slate-300 rounded-xl px-3 py-2 text-xs bg-white">
            <option value="">All Service Types</option>
            <option value="Tagalog">Tagalog</option>
            <option value="English">English</option>
            <option value="CWS (PNK)">CWS (PNK)</option>
          </select>

          <input type="text" id="filterSearch" placeholder="Search Lokal or landmark..." class="border border-slate-300 rounded-xl px-3 py-2 text-xs" />
        </div>
      </div>

      <div class="bg-white rounded-2xl shadow-sm overflow-hidden border border-slate-200">
        <div id="chapelMap" class="w-full h-72 sm:h-80 z-10"></div>
      </div>

      <div id="chapelToast" class="hidden text-xs p-3 rounded-xl font-medium"></div>
      <div id="chapelList" class="grid grid-cols-1 md:grid-cols-2 gap-4"></div>
    </main>
  </div>

  <div class="md:hidden fixed bottom-0 inset-x-0 bg-white border-t border-slate-200 flex justify-around py-1.5 text-[11px] font-semibold z-30">
    <a href="feed.php" class="flex flex-col items-center gap-0.5 text-slate-600">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z" /></svg>
      <span>Feed</span>
    </a>
    <a href="chat.php" class="flex flex-col items-center gap-0.5 text-slate-600">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5m-9 6l2.5-3H19a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v9a2 2 0 002 2h1v3z" /></svg>
      <span>Chat</span>
    </a>
    <a href="chapels.php" class="flex flex-col items-center gap-0.5 text-emerald-700">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.33-6-10a6 6 0 1112 0c0 4.67-6 10-6 10zm0-7a3 3 0 100-6 3 3 0 000 6z" /></svg>
      <span>Map</span>
    </a>
    <a href="account.php" class="flex flex-col items-center gap-0.5 text-slate-600">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM4 20a8 8 0 0116 0" /></svg>
      <span>Account</span>
    </a>
    <?php if ($isMod): ?>
      <a href="moderator.php" class="flex flex-col items-center gap-0.5 text-amber-700">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v6c0 4.97-3.05 9.16-7 10-3.95-.84-7-5.03-7-10V6l7-3zm-2.5 9.5l2 2 3.5-4" /></svg>
        <span>Mod</span>
      </a>
    <?php endif; ?>
  </div>

  <?php if ($isMod): ?>
  <div id="scheduleModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <form id="scheduleForm" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-5 space-y-3.5">
      <div class="flex items-center justify-between">
        <h2 class="text-base font-bold text-slate-900">Add Worship Service Schedule</h2>
        <button type="button" id="closeSchedModal" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
      </div>
      <div>
        <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Lokal Congregation</label>
        <select id="schedLokal" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm">
          <?php foreach ($allLokals as $l): ?>
            <option value="<?= (int)$l['lokal_id'] ?>"><?= htmlspecialchars($l['lokal_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Day of Week</label>
          <select id="schedDay" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm">
            <option value="Thursday">Thursday</option>
            <option value="Sunday">Sunday</option>
            <option value="Wednesday">Wednesday</option>
            <option value="Saturday">Saturday</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Time</label>
          <input type="time" id="schedTime" required value="06:00" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm" />
        </div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Service Type</label>
          <select id="schedType" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm">
            <option value="Tagalog">Tagalog</option>
            <option value="English">English</option>
            <option value="CWS (PNK)">CWS (PNK)</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold uppercase text-slate-600 mb-1">Notes (Optional)</label>
          <input type="text" id="schedNotes" maxlength="150" placeholder="e.g., Main Sanctuary" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm" />
        </div>
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" id="cancelSchedBtn" class="bg-slate-100 text-slate-700 font-semibold px-4 py-2 rounded-xl text-xs">Cancel</button>
        <button type="submit" class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-4 py-2 rounded-xl text-xs">Save Schedule</button>
      </div>
    </form>
  </div>
  <?php endif; ?>

  <script>
    const isMod = <?= $isMod ? 'true' : 'false' ?>;
    const map = L.map('chapelMap').setView([15.35, 120.95], 9);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    let markerLayer = L.layerGroup().addTo(map);
    let markerIndex = {};

    function escapeHtml(str) {
      const div = document.createElement('div');
      div.textContent = str ?? '';
      return div.innerHTML;
    }

    function showChapelToast(msg, isError = false) {
      const el = document.getElementById('chapelToast');
      el.textContent = msg;
      el.className = `text-xs p-3 rounded-xl font-medium ${isError ? 'bg-red-100 text-red-800' : 'bg-emerald-100 text-emerald-800'}`;
      setTimeout(() => { el.className = 'hidden'; }, 4000);
    }

    function focusChapel(lokalId) {
      const marker = markerIndex[lokalId];
      if (!marker) return;
      map.setView(marker.getLatLng(), 15, { animate: true });
      marker.openPopup();
      document.getElementById('chapelMap').scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    async function loadChapels() {
      const districtId = document.getElementById('filterDistrict').value;
      const day = document.getElementById('filterDay').value;
      const serviceType = document.getElementById('filterType').value;
      const search = document.getElementById('filterSearch').value.trim();

      const params = new URLSearchParams({
        district_id: districtId,
        day: day,
        service_type: serviceType,
        search: search,
        _t: Date.now()
      });

      const res = await fetch(`api/chapels.php?${params.toString()}`, { cache: 'no-store' });
      const data = await res.json();
      const chapels = data.chapels ? data.chapels : [];

      markerLayer.clearLayers();
      markerIndex = {};
      const bounds = [];

      const listEl = document.getElementById('chapelList');
      if (!chapels.length) {
        listEl.innerHTML = '<div class="md:col-span-2 bg-white rounded-2xl p-6 text-center text-sm text-slate-500">No chapels matched your filter selection.</div>';
        return;
      }

      listEl.innerHTML = chapels.map(c => {
        const lat = parseFloat(c.latitude);
        const lng = parseFloat(c.longitude);
        const hasCoords = !Number.isNaN(lat) && !Number.isNaN(lng);

        if (hasCoords) {
          const popupHtml = `<strong>${escapeHtml(c.lokal_name)}</strong><br><span style="font-size:11px">${escapeHtml(c.address)}</span>`;
          const marker = L.marker([lat, lng]).bindPopup(popupHtml);
          marker.addTo(markerLayer);
          markerIndex[Number(c.lokal_id)] = marker;
          bounds.push([lat, lng]);
        }

        const schedRows = (c.schedules ? c.schedules : []).map(s => {
          const delBtn = isMod
            ? `<button type="button" onclick="removeSchedule(${Number(s.schedule_id)})" class="text-red-600 hover:underline text-[10px] ml-2">Remove</button>`
            : '';
          const noteSpan = s.notes ? `<span class="text-slate-400"> &bull; ${escapeHtml(s.notes)}</span>` : '';
          return `
            <div class="flex items-center justify-between bg-slate-50 rounded-lg px-2.5 py-1.5 text-xs">
              <div>
                <span class="font-semibold text-slate-800">${escapeHtml(s.day_of_week)}</span>
                <span class="text-emerald-700 font-medium ml-1">${escapeHtml(s.formatted_time)}</span>
                ${noteSpan}
              </div>
              <div class="flex items-center">
                <span class="bg-emerald-100 text-emerald-800 text-[10px] font-semibold px-2 py-0.5 rounded">${escapeHtml(s.service_type)}</span>
                ${delBtn}
              </div>
            </div>
          `;
        }).join('');

        const directionsUrl = hasCoords
          ? `https://www.google.com/maps/dir/?api=1&destination=${lat},${lng}`
          : `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(c.lokal_name + ' ' + c.address)}`;

        return `
          <article class="bg-white rounded-2xl shadow-sm p-4 flex flex-col justify-between space-y-3 border border-slate-100">
            <div class="space-y-1.5">
              <div class="flex items-start justify-between gap-2">
                <h2 class="text-sm font-bold text-slate-900">${escapeHtml(c.lokal_name)}</h2>
                <span class="bg-slate-100 text-slate-600 text-[10px] font-semibold px-2 py-0.5 rounded shrink-0">${escapeHtml(c.district_name)}</span>
              </div>
              <p class="text-xs text-slate-600">${escapeHtml(c.address)}</p>
              ${c.landmarks ? `<p class="text-[11px] text-amber-800 bg-amber-50 px-2.5 py-1 rounded-lg"><strong>Landmark:</strong> ${escapeHtml(c.landmarks)}</p>` : ''}
              <div class="pt-2 space-y-1.5">
                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Worship Service Schedule</p>
                ${schedRows ? schedRows : '<p class="text-xs text-slate-400">No schedules posted yet.</p>'}
              </div>
            </div>

            <div class="flex gap-2 pt-2 border-t border-slate-100 text-xs font-semibold">
              ${hasCoords ? `<button type="button" onclick="focusChapel(${Number(c.lokal_id)})" class="flex-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 py-2 rounded-xl">Focus on Map</button>` : ''}
              <a href="${directionsUrl}" target="_blank" rel="noopener noreferrer" class="flex-1 text-center bg-slate-800 hover:bg-slate-900 text-white py-2 rounded-xl">Directions</a>
            </div>
          </article>
        `;
      }).join('');

      if (bounds.length === 1) {
        map.setView(bounds[0], 14);
      } else if (bounds.length > 1) {
        map.fitBounds(bounds, { padding: [30, 30] });
      }
    }

    document.getElementById('filterDistrict').onchange = loadChapels;
    document.getElementById('filterDay').onchange = loadChapels;
    document.getElementById('filterType').onchange = loadChapels;
    document.getElementById('filterSearch').oninput = loadChapels;

    if (isMod) {
      const schedModal = document.getElementById('scheduleModal');
      document.getElementById('openAddSchedBtn').onclick = () => schedModal.classList.remove('hidden');
      document.getElementById('closeSchedModal').onclick = () => schedModal.classList.add('hidden');
      document.getElementById('cancelSchedBtn').onclick = () => schedModal.classList.add('hidden');

      document.getElementById('scheduleForm').onsubmit = async (e) => {
        e.preventDefault();
        const res = await fetch('api/chapels.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            action: 'add_schedule',
            lokal_id: document.getElementById('schedLokal').value,
            day_of_week: document.getElementById('schedDay').value,
            service_time: document.getElementById('schedTime').value,
            service_type: document.getElementById('schedType').value,
            notes: document.getElementById('schedNotes').value
          })
        });
        const data = await res.json();
        schedModal.classList.add('hidden');
        showChapelToast(data.message, !res.ok);
        if (res.ok) {
          document.getElementById('scheduleForm').reset();
          loadChapels();
        }
      };
    }

    async function removeSchedule(scheduleId) {
      const res = await fetch('api/chapels.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'delete_schedule', schedule_id: scheduleId })
      });
      const data = await res.json();
      showChapelToast(data.message, !res.ok);
      if (res.ok) loadChapels();
    }

    loadChapels();
  </script>
</body>
</html>
<!-- END OF FILE: chapels.php -->