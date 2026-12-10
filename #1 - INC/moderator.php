<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT u.user_id, u.full_name, u.role, u.account_status, l.lokal_name, d.district_name
     FROM users u
     JOIN lokals l ON u.lokal_id = l.lokal_id
     JOIN districts d ON l.district_id = d.district_id
     WHERE u.user_id = :id LIMIT 1'
);
$stmt->execute([':id' => (int)$_SESSION['user_id']]);
$currentUser = $stmt->fetch();

if (!$currentUser or $currentUser['account_status'] !== 'verified' or !in_array($currentUser['role'], ['moderator', 'admin'], true)) {
    header('Location: feed.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Kapatiran Hub — Lokal Moderator Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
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
      <a href="chapels.php" class="flex items-center gap-2.5 bg-white hover:bg-slate-50 text-slate-700 font-medium px-4 py-2.5 rounded-xl text-sm">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.33-6-10a6 6 0 1112 0c0 4.67-6 10-6 10zm0-7a3 3 0 100-6 3 3 0 000 6z" /></svg>
        <span>Chapel Map &amp; Schedules</span>
      </a>
      <a href="account.php" class="flex items-center gap-2.5 bg-white hover:bg-slate-50 text-slate-700 font-medium px-4 py-2.5 rounded-xl text-sm">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM4 20a8 8 0 0116 0" /></svg>
        <span>My Account</span>
      </a>
      <a href="moderator.php" class="flex items-center gap-2.5 bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-xl text-sm">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v6c0 4.97-3.05 9.16-7 10-3.95-.84-7-5.03-7-10V6l7-3zm-2.5 9.5l2 2 3.5-4" /></svg>
        <span>Moderator Dashboard</span>
      </a>
    </aside>

    <main class="md:col-span-9 space-y-4">
      <div class="bg-white rounded-2xl shadow-sm p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="space-y-1">
          <h1 class="text-base font-bold text-slate-900">Lokal Member Verification &amp; Roster</h1>
          <p class="text-xs text-slate-500">Approve QR-verified applicants from <strong><?= htmlspecialchars($currentUser['lokal_name']) ?></strong> to grant posting and chat access.</p>
        </div>
        <div class="inline-flex bg-slate-100 p-1 rounded-xl text-xs font-semibold shrink-0 self-start sm:self-center">
          <button type="button" id="scopeLokalBtn" class="px-3 py-1.5 rounded-lg bg-emerald-700 text-white">My Lokal</button>
          <button type="button" id="scopeAllBtn" class="px-3 py-1.5 rounded-lg text-slate-600">All Lokals</button>
        </div>
      </div>

      <div class="grid grid-cols-3 gap-3 text-center">
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-3">
          <p id="countPending" class="text-xl font-bold text-amber-900">0</p>
          <p class="text-[11px] font-semibold uppercase text-amber-800">Pending Review</p>
        </div>
        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-3">
          <p id="countVerified" class="text-xl font-bold text-emerald-900">0</p>
          <p class="text-[11px] font-semibold uppercase text-emerald-800">Verified Members</p>
        </div>
        <div class="bg-red-50 border border-red-200 rounded-2xl p-3">
          <p id="countSuspended" class="text-xl font-bold text-red-900">0</p>
          <p class="text-[11px] font-semibold uppercase text-red-800">Suspended</p>
        </div>
      </div>

      <div id="modToast" class="hidden text-xs p-3 rounded-xl font-medium"></div>
      <div id="memberList" class="space-y-3"></div>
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
    <a href="chapels.php" class="flex flex-col items-center gap-0.5 text-slate-600">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.33-6-10a6 6 0 1112 0c0 4.67-6 10-6 10zm0-7a3 3 0 100-6 3 3 0 000 6z" /></svg>
      <span>Map</span>
    </a>
    <a href="account.php" class="flex flex-col items-center gap-0.5 text-slate-600">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM4 20a8 8 0 0116 0" /></svg>
      <span>Account</span>
    </a>
    <a href="moderator.php" class="flex flex-col items-center gap-0.5 text-emerald-700">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v6c0 4.97-3.05 9.16-7 10-3.95-.84-7-5.03-7-10V6l7-3zm-2.5 9.5l2 2 3.5-4" /></svg>
      <span>Mod</span>
    </a>
  </div>

  <!-- Custom Member Action Modal -->
  <div id="modModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-5 space-y-4">
      <h2 id="modModalTitle" class="text-base font-bold text-slate-900">Confirm Member Update</h2>
      <p id="modModalDesc" class="text-sm text-slate-600"></p>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" id="modModalCancel" class="bg-slate-100 text-slate-700 font-semibold px-4 py-2 rounded-xl text-xs">Cancel</button>
        <button type="button" id="modModalConfirm" class="bg-emerald-700 text-white font-semibold px-4 py-2 rounded-xl text-xs">Confirm</button>
      </div>
    </div>
  </div>

  <script>
    const myUserId = <?= (int)$currentUser['user_id'] ?>;
    let queuedModAction = null;
    let activeScope = 'lokal';

    function escapeHtml(str) {
      const div = document.createElement('div');
      div.textContent = str ?? '';
      return div.innerHTML;
    }

    function showModToast(msg, isError = false) {
      const el = document.getElementById('modToast');
      el.textContent = msg;
      el.className = `text-xs p-3 rounded-xl font-medium ${isError ? 'bg-red-100 text-red-800' : 'bg-emerald-100 text-emerald-800'}`;
      setTimeout(() => { el.className = 'hidden'; }, 4000);
    }

    const scopeLokalBtn = document.getElementById('scopeLokalBtn');
    const scopeAllBtn = document.getElementById('scopeAllBtn');

    function setScope(scope) {
      activeScope = scope;
      if (scope === 'lokal') {
        scopeLokalBtn.className = 'px-3 py-1.5 rounded-lg bg-emerald-700 text-white';
        scopeAllBtn.className = 'px-3 py-1.5 rounded-lg text-slate-600';
      } else {
        scopeAllBtn.className = 'px-3 py-1.5 rounded-lg bg-emerald-700 text-white';
        scopeLokalBtn.className = 'px-3 py-1.5 rounded-lg text-slate-600';
      }
      loadMembers();
    }

    scopeLokalBtn.onclick = () => setScope('lokal');
    scopeAllBtn.onclick = () => setScope('all');

    const modModal = document.getElementById('modModal');
    const modModalConfirm = document.getElementById('modModalConfirm');

    function openModModal(userId, fullName, action) {
      queuedModAction = { user_id: userId, action: action };
      const isApprove = action === 'approve';
      document.getElementById('modModalTitle').textContent = isApprove ? 'Approve Member Account' : 'Suspend Member Account';
      document.getElementById('modModalDesc').textContent = isApprove
        ? `Confirm that ${fullName} is a legitimate member and grant full posting and chat privileges?`
        : `Suspend ${fullName}? They will no longer be able to sign in, post, or join chat rooms.`;
      modModalConfirm.textContent = isApprove ? 'Approve Member' : 'Suspend Account';
      modModalConfirm.className = isApprove
        ? 'bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-4 py-2 rounded-xl text-xs'
        : 'bg-red-600 hover:bg-red-700 text-white font-semibold px-4 py-2 rounded-xl text-xs';
      modModal.classList.remove('hidden');
    }

    document.getElementById('modModalCancel').onclick = () => {
      modModal.classList.add('hidden');
      queuedModAction = null;
    };

    modModalConfirm.onclick = async () => {
      if (!queuedModAction) return;
      const res = await fetch('api/moderator.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(queuedModAction)
      });
      const data = await res.json();
      modModal.classList.add('hidden');
      queuedModAction = null;
      showModToast(data.message, !res.ok);
      if (res.ok) loadMembers();
    };

    async function loadMembers() {
      const res = await fetch(`api/moderator.php?scope=${encodeURIComponent(activeScope)}&_t=${Date.now()}`, { cache: 'no-store' });
      const data = await res.json();
      const members = data.members ? data.members : [];

      let pending = 0;
      let verified = 0;
      let suspended = 0;

      const listEl = document.getElementById('memberList');
      listEl.innerHTML = members.map(m => {
        if (m.account_status === 'pending') pending++;
        else if (m.account_status === 'verified') verified++;
        else if (m.account_status === 'suspended') suspended++;

        const statusBadge = m.account_status === 'pending'
          ? '<span class="bg-amber-100 text-amber-900 text-[10px] font-bold px-2 py-0.5 rounded uppercase">Pending</span>'
          : (m.account_status === 'verified'
              ? '<span class="bg-emerald-100 text-emerald-800 text-[10px] font-bold px-2 py-0.5 rounded uppercase">Verified</span>'
              : '<span class="bg-red-100 text-red-800 text-[10px] font-bold px-2 py-0.5 rounded uppercase">Suspended</span>');

        const isSelf = Number(m.user_id) === myUserId;
        let actionBtns = '<span class="text-[11px] text-slate-400">Your Account</span>';
        if (!isSelf) {
          if (m.account_status === 'pending' || m.account_status === 'suspended') {
            actionBtns = `<button type="button" onclick="openModModal(${Number(m.user_id)}, '${escapeHtml(m.full_name).replace(/'/g, "\\'")}', 'approve')" class="bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-semibold px-3 py-1.5 rounded-xl">Approve</button>`;
          } else {
            actionBtns = `<button type="button" onclick="openModModal(${Number(m.user_id)}, '${escapeHtml(m.full_name).replace(/'/g, "\\'")}', 'suspend')" class="bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-xs font-semibold px-3 py-1.5 rounded-xl">Suspend</button>`;
          }
        }

        return `
          <div class="bg-white rounded-2xl shadow-sm p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border border-slate-100">
            <div class="space-y-1">
              <div class="flex flex-wrap items-center gap-2">
                <p class="text-sm font-bold text-slate-900">${escapeHtml(m.full_name)}</p>
                ${statusBadge}
                <span class="bg-slate-100 text-slate-700 text-[10px] font-semibold px-2 py-0.5 rounded">SHA-256 QR Checked</span>
              </div>
              <p class="text-xs text-slate-600">${escapeHtml(m.lokal_name)} &bull; ${escapeHtml(m.cfo_group)} &bull; ${escapeHtml(m.purok)} / ${escapeHtml(m.grupo)}</p>
              <p class="text-[11px] text-slate-400">${escapeHtml(m.email)} &bull; Registered ${escapeHtml(m.created_at)}</p>
            </div>
            <div class="shrink-0">${actionBtns}</div>
          </div>
        `;
      }).join('');

      document.getElementById('countPending').textContent = pending;
      document.getElementById('countVerified').textContent = verified;
      document.getElementById('countSuspended').textContent = suspended;
    }

    loadMembers();
  </script>
</body>
</html>
<!-- END OF FILE: moderator.php -->