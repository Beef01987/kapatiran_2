<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT u.user_id, u.full_name, u.role, u.account_status, u.cfo_group, u.lokal_id, l.district_id, l.lokal_name, d.district_name
     FROM users u
     JOIN lokals l ON u.lokal_id = l.lokal_id
     JOIN districts d ON l.district_id = d.district_id
     WHERE u.user_id = :id LIMIT 1'
);
$stmt->execute([':id' => (int)$_SESSION['user_id']]);
$currentUser = $stmt->fetch();

if (!$currentUser) {
    header('Location: api/logout.php');
    exit;
}

$isVerified = ($currentUser['account_status'] === 'verified');
$isMod = ($isVerified and in_array($currentUser['role'], ['moderator', 'admin'], true));

$rooms = [];
if ($isVerified) {
    if ($currentUser['role'] === 'admin') {
        $rooms = $pdo->query('SELECT * FROM chat_rooms ORDER BY room_type, room_name')->fetchAll();
    } elseif ($isMod) {
        $rStmt = $pdo->prepare(
            "SELECT * FROM chat_rooms
             WHERE (room_type = 'lokal' AND lokal_id = :lokal_id)
                OR (room_type = 'district' AND district_id = :district_id)
                OR room_type = 'cfo'
             ORDER BY FIELD(room_type, 'lokal', 'district', 'cfo'), room_name"
        );
        $rStmt->execute([
            ':lokal_id' => (int)$currentUser['lokal_id'],
            ':district_id' => (int)$currentUser['district_id']
        ]);
        $rooms = $rStmt->fetchAll();
    } else {
        $rStmt = $pdo->prepare(
            "SELECT * FROM chat_rooms
             WHERE (room_type = 'lokal' AND lokal_id = :lokal_id)
                OR (room_type = 'district' AND district_id = :district_id)
                OR (room_type = 'cfo' AND cfo_group = :cfo_group)
             ORDER BY FIELD(room_type, 'lokal', 'district', 'cfo'), room_name"
        );
        $rStmt->execute([
            ':lokal_id' => (int)$currentUser['lokal_id'],
            ':district_id' => (int)$currentUser['district_id'],
            ':cfo_group' => $currentUser['cfo_group']
        ]);
        $rooms = $rStmt->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Kapatiran Hub — Fellowship Chat Rooms</title>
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

  <div class="max-w-6xl mx-auto px-3 sm:px-4 pt-3 md:pt-5 grid grid-cols-1 md:grid-cols-12 gap-5">
    <aside class="hidden md:block md:col-span-3 space-y-2">
      <a href="feed.php" class="flex items-center gap-2.5 bg-white hover:bg-slate-50 text-slate-700 font-medium px-4 py-2.5 rounded-xl text-sm">
        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z" /></svg>
        <span>Unified Home Feed</span>
      </a>
      <a href="chat.php" class="flex items-center gap-2.5 bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-xl text-sm">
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
      <?php if ($isMod): ?>
        <a href="moderator.php" class="flex items-center gap-2.5 bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-900 font-semibold px-4 py-2.5 rounded-xl text-sm">
          <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v6c0 4.97-3.05 9.16-7 10-3.95-.84-7-5.03-7-10V6l7-3zm-2.5 9.5l2 2 3.5-4" /></svg>
          <span>Moderator Dashboard</span>
        </a>
      <?php endif; ?>
    </aside>

    <main class="md:col-span-9 min-w-0">
      <?php if (!$isVerified): ?>
        <div class="bg-amber-50 border border-amber-200 text-amber-900 rounded-2xl p-6 text-sm space-y-2">
          <p class="font-bold">Chat Rooms Locked — Pending Verification</p>
          <p>Your account must be approved by a Lokal Moderator before joining District, Lokal, or CFO fellowship channels.</p>
          <a href="feed.php" class="inline-block mt-2 bg-emerald-700 text-white text-xs font-semibold px-4 py-2 rounded-lg">Return to Feed</a>
        </div>
      <?php else: ?>
        <div class="bg-white rounded-2xl shadow-sm overflow-hidden flex flex-col md:grid md:grid-cols-12 h-[calc(100dvh-8.25rem)] md:h-[calc(100vh-6.5rem)]">
          <div class="shrink-0 md:col-span-4 border-b md:border-b-0 md:border-r border-slate-200 bg-slate-50 p-2.5 md:p-3 overflow-x-auto md:overflow-y-auto flex md:flex-col gap-2">
            <p class="hidden md:block text-[11px] font-bold uppercase tracking-wider text-slate-400 px-2 pt-1">Fellowship Channels</p>
            <?php foreach ($rooms as $idx => $room): ?>
              <button type="button"
                data-room-id="<?= (int)$room['room_id'] ?>"
                data-room-name="<?= htmlspecialchars($room['room_name']) ?>"
                data-room-type="<?= strtoupper(htmlspecialchars($room['room_type'])) ?>"
                class="room-btn shrink-0 max-w-[175px] md:max-w-none md:w-full text-left px-3 py-1.5 md:py-2.5 rounded-xl text-xs transition <?= $idx === 0 ? 'bg-emerald-700 text-white font-semibold' : 'bg-white md:bg-transparent text-slate-700 hover:bg-slate-200/70 border border-slate-200 md:border-0' ?>">
                <span class="block text-[10px] uppercase opacity-75"><?= htmlspecialchars($room['room_type']) ?></span>
                <span class="truncate block"><?= htmlspecialchars($room['room_name']) ?></span>
              </button>
            <?php endforeach; ?>
          </div>

          <div class="flex-1 min-h-0 md:col-span-8 flex flex-col md:h-full">
            <div class="shrink-0 px-3.5 md:px-4 py-2.5 md:py-3 border-b border-slate-200 flex items-center justify-between gap-2 bg-white">
              <div class="min-w-0 flex-1">
                <h2 id="activeRoomTitle" class="text-sm font-bold text-slate-900 truncate"><?= htmlspecialchars($rooms[0]['room_name'] ?? 'Chat Room') ?></h2>
                <p id="activeRoomMeta" class="text-[11px] text-slate-500 truncate"><?= strtoupper(htmlspecialchars($rooms[0]['room_type'] ?? '')) ?> CHANNEL &bull; Auto-syncing</p>
              </div>
              <div class="flex items-center gap-2 shrink-0">
                <span id="chatToast" class="text-xs font-medium text-emerald-700"></span>
                <?php if ($isMod): ?>
                  <button type="button" id="toggleReportsBtn" class="bg-amber-100 hover:bg-amber-200 text-amber-900 text-xs font-semibold px-2.5 py-1.5 rounded-lg">
                    Reports (<span id="reportCount">0</span>)
                  </button>
                <?php endif; ?>
              </div>
            </div>

            <?php if ($isMod): ?>
              <div id="reportsPanel" class="hidden shrink-0 bg-amber-50 border-b border-amber-200 p-3 max-h-44 overflow-y-auto space-y-2">
                <p class="text-xs font-bold text-amber-900">Open Message Reports</p>
                <div id="reportsList" class="space-y-2 text-xs"></div>
              </div>
            <?php endif; ?>

            <div id="chatMessages" class="flex-1 min-h-0 overflow-y-auto p-3.5 md:p-4 space-y-3 bg-slate-50/60"></div>

            <form id="chatForm" class="shrink-0 p-2.5 md:p-3 bg-white border-t border-slate-200 flex items-center gap-2">
              <input type="text" id="chatInput" maxlength="1000" required placeholder="Type a message to the brethren..." class="min-w-0 flex-1 border border-slate-300 rounded-xl px-3 md:px-3.5 py-2 text-sm focus:outline-none focus:border-emerald-600" />
              <button type="submit" id="sendChatBtn" class="shrink-0 bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-3.5 md:px-4 py-2 rounded-xl text-sm">Send</button>
            </form>
          </div>
        </div>
      <?php endif; ?>
    </main>
  </div>

  <div class="md:hidden fixed bottom-0 inset-x-0 bg-white border-t border-slate-200 flex justify-around py-1.5 text-[11px] font-semibold z-30">
    <a href="feed.php" class="flex flex-col items-center gap-0.5 text-slate-600">
      <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5v-6H9v6H4a1 1 0 01-1-1v-9.5z" /></svg>
      <span>Feed</span>
    </a>
    <a href="chat.php" class="flex flex-col items-center gap-0.5 text-emerald-700">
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
    <?php if ($isMod): ?>
      <a href="moderator.php" class="flex flex-col items-center gap-0.5 text-amber-700">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v6c0 4.97-3.05 9.16-7 10-3.95-.84-7-5.03-7-10V6l7-3zm-2.5 9.5l2 2 3.5-4" /></svg>
        <span>Mod</span>
      </a>
    <?php endif; ?>
  </div>

  <!-- Custom Confirmation & Report Modal -->
  <div id="actionModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-5 space-y-4 border border-slate-100">
      <div class="flex items-start justify-between gap-2">
        <h3 id="modalTitle" class="text-base font-bold text-slate-900">Confirm Action</h3>
        <button type="button" id="modalCloseX" class="text-slate-400 hover:text-slate-600 text-xl leading-none px-1">&times;</button>
      </div>
      <p id="modalDesc" class="text-sm text-slate-600 leading-relaxed"></p>
      <div id="modalInputWrap" class="hidden space-y-1.5">
        <label for="modalReasonInput" class="block text-xs font-semibold uppercase text-slate-500">Reason for Report</label>
        <input type="text" id="modalReasonInput" maxlength="255" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-emerald-600" placeholder="Inappropriate or disrespectful language" />
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" id="modalCancelBtn" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold px-4 py-2 rounded-xl text-xs">Cancel</button>
        <button type="button" id="modalConfirmBtn" class="bg-red-600 hover:bg-red-700 text-white font-semibold px-4 py-2 rounded-xl text-xs">Confirm</button>
      </div>
    </div>
  </div>

  <?php if ($isVerified && !empty($rooms)): ?>
  <script>
    const currentUserId = <?= (int)$currentUser['user_id'] ?>;
    const isMod = <?= $isMod ? 'true' : 'false' ?>;
    let activeRoomId = <?= (int)$rooms[0]['room_id'] ?>;
    let lastMessageId = 0;
    let pendingAction = null;

    function escapeHtml(str) {
      const div = document.createElement('div');
      div.textContent = str ?? '';
      return div.innerHTML;
    }

    function showToast(msg, isError = false) {
      const toast = document.getElementById('chatToast');
      toast.textContent = msg;
      toast.className = `text-xs font-medium ${isError ? 'text-red-600' : 'text-emerald-700'}`;
      setTimeout(() => { toast.textContent = ''; }, 3500);
    }

    const actionModal = document.getElementById('actionModal');
    const modalTitle = document.getElementById('modalTitle');
    const modalDesc = document.getElementById('modalDesc');
    const modalInputWrap = document.getElementById('modalInputWrap');
    const modalReasonInput = document.getElementById('modalReasonInput');
    const modalConfirmBtn = document.getElementById('modalConfirmBtn');

    function closeModal() {
      actionModal.classList.add('hidden');
      pendingAction = null;
    }

    function openDeleteModal(messageId) {
      pendingAction = { type: 'delete', id: messageId };
      modalTitle.textContent = 'Remove Chat Message';
      modalDesc.textContent = 'Are you sure you want to remove this message from the fellowship channel? Any open reports attached to it will also be marked resolved.';
      modalInputWrap.classList.add('hidden');
      modalConfirmBtn.textContent = 'Delete Message';
      modalConfirmBtn.className = 'bg-red-600 hover:bg-red-700 text-white font-semibold px-4 py-2 rounded-xl text-xs';
      actionModal.classList.remove('hidden');
    }

    function openReportModal(messageId) {
      pendingAction = { type: 'report', id: messageId };
      modalTitle.textContent = 'Report Message to Moderators';
      modalDesc.textContent = 'Flag this message for review by your Lokal Moderators.';
      modalReasonInput.value = 'Inappropriate or disrespectful language';
      modalInputWrap.classList.remove('hidden');
      modalConfirmBtn.textContent = 'Submit Report';
      modalConfirmBtn.className = 'bg-amber-600 hover:bg-amber-700 text-white font-semibold px-4 py-2 rounded-xl text-xs';
      actionModal.classList.remove('hidden');
      modalReasonInput.focus();
    }

    document.getElementById('modalCloseX').onclick = closeModal;
    document.getElementById('modalCancelBtn').onclick = closeModal;
    actionModal.onclick = (e) => {
      if (e.target === actionModal) closeModal();
    };
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && !actionModal.classList.contains('hidden')) closeModal();
    });

    modalConfirmBtn.onclick = async () => {
      if (!pendingAction) return;
      const current = pendingAction;
      const originalLabel = modalConfirmBtn.textContent;
      modalConfirmBtn.disabled = true;
      modalConfirmBtn.textContent = 'Processing...';

      try {
        let payload;
        if (current.type === 'delete') {
          payload = { action: 'delete', message_id: current.id };
        } else {
          const cleanReason = modalReasonInput.value.trim() ? modalReasonInput.value.trim() : 'Inappropriate content';
          payload = { action: 'report', message_id: current.id, reason: cleanReason };
        }

        const res = await fetch('api/chat.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });
        const data = await res.json();
        closeModal();
        showToast(data.message, !res.ok);
        if (res.ok) await pollMessages(false);
      } finally {
        modalConfirmBtn.disabled = false;
        modalConfirmBtn.textContent = originalLabel;
      }
    };

    const toggleReportsBtn = document.getElementById('toggleReportsBtn');
    const reportsPanel = document.getElementById('reportsPanel');
    if (toggleReportsBtn && reportsPanel) {
      toggleReportsBtn.onclick = () => reportsPanel.classList.toggle('hidden');
    }

    function renderReportsQueue(reports) {
      if (!isMod) return;
      const countEl = document.getElementById('reportCount');
      const listEl = document.getElementById('reportsList');
      if (!countEl) return;
      if (!listEl) return;

      countEl.textContent = reports.length;
      if (!reports.length) {
        listEl.innerHTML = '<p class="text-amber-800/80">No open reports at this time.</p>';
        return;
      }

      listEl.innerHTML = reports.map(r => `
        <div class="bg-white border border-amber-200 rounded-lg p-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <div class="space-y-0.5">
            <p class="font-semibold text-slate-800">${escapeHtml(r.sender_name)} in ${escapeHtml(r.room_name)}</p>
            <p class="text-slate-700">"${escapeHtml(r.message_text)}"</p>
            <p class="text-[11px] text-amber-800">Reason: ${escapeHtml(r.reason)} &bull; Reported by ${escapeHtml(r.reporter_name)}</p>
          </div>
          <div class="flex gap-1.5 shrink-0">
            <button type="button" onclick="openDeleteModal(${Number(r.message_id)})" class="bg-red-600 text-white px-2.5 py-1 rounded text-[11px] font-semibold">Delete Msg</button>
            <button type="button" onclick="dismissReport(${Number(r.report_id)})" class="bg-slate-200 text-slate-700 px-2.5 py-1 rounded text-[11px] font-semibold">Dismiss</button>
          </div>
        </div>
      `).join('');
    }

    function renderMessageNode(m) {
      const isMine = Number(m.user_id) === currentUserId;
      const wrapper = document.createElement('div');
      wrapper.id = `msg-${Number(m.message_id)}`;
      wrapper.className = `flex flex-col ${isMine ? 'items-end' : 'items-start'}`;

      const modAction = isMod
        ? `<button type="button" onclick="openDeleteModal(${Number(m.message_id)})" class="bg-red-50 text-red-700 border border-red-200 px-1.5 py-0.5 rounded text-[10px] font-medium ml-1.5">Delete</button>`
        : '';
      const reportAction = `<button type="button" onclick="openReportModal(${Number(m.message_id)})" class="bg-amber-50 text-amber-800 border border-amber-200 px-1.5 py-0.5 rounded text-[10px] font-medium ml-1.5">Report</button>`;

      wrapper.innerHTML = `
        <div class="text-[11px] text-slate-500 mb-1 px-1 flex items-center flex-wrap">
          <span class="font-semibold text-slate-700 mr-1">${escapeHtml(m.full_name)}</span>
          <span>(${escapeHtml(m.lokal_name)})</span>
          ${reportAction}${modAction}
        </div>
        <div class="max-w-[82%] rounded-2xl px-3.5 py-2 text-sm shadow-sm ${isMine ? 'bg-emerald-700 text-white rounded-br-sm' : 'bg-white text-slate-800 border border-slate-200 rounded-bl-sm'}">
          <p class="whitespace-pre-wrap break-words">${escapeHtml(m.message_text)}</p>
          <span class="block text-[10px] mt-1 ${isMine ? 'text-emerald-200 text-right' : 'text-slate-400'}">${escapeHtml(m.created_at)}</span>
        </div>
      `;
      return wrapper;
    }

    async function pollMessages(reset = false) {
      if (reset) {
        lastMessageId = 0;
        document.getElementById('chatMessages').innerHTML = '';
      }

      const res = await fetch(`api/chat.php?room_id=${activeRoomId}&after_id=${lastMessageId}&_t=${Date.now()}`, {
        cache: 'no-store'
      });
      if (!res.ok) return;
      const data = await res.json();
      const box = document.getElementById('chatMessages');
      const wasNearBottom = box.scrollHeight - box.scrollTop - box.clientHeight < 80;

      const reportList = data.reports ? data.reports : [];
      const deletedList = data.deleted_ids ? data.deleted_ids : [];
      const messageList = data.messages ? data.messages : [];

      renderReportsQueue(reportList);

      deletedList.forEach(id => {
        const el = document.getElementById(`msg-${id}`);
        if (el) el.remove();
      });

      messageList.forEach(m => {
        if (!document.getElementById(`msg-${Number(m.message_id)}`)) {
          box.appendChild(renderMessageNode(m));
          lastMessageId = Math.max(lastMessageId, Number(m.message_id));
        }
      });

      const shouldScroll = reset ? true : wasNearBottom;
      if (shouldScroll && messageList.length) {
        box.scrollTop = box.scrollHeight;
      }
    }

    document.querySelectorAll('.room-btn').forEach(btn => {
      btn.onclick = () => {
        document.querySelectorAll('.room-btn').forEach(b => {
          b.className = 'room-btn shrink-0 max-w-[175px] md:max-w-none md:w-full text-left px-3 py-1.5 md:py-2.5 rounded-xl text-xs transition bg-white md:bg-transparent text-slate-700 hover:bg-slate-200/70 border border-slate-200 md:border-0';
        });
        btn.className = 'room-btn shrink-0 max-w-[175px] md:max-w-none md:w-full text-left px-3 py-1.5 md:py-2.5 rounded-xl text-xs transition bg-emerald-700 text-white font-semibold';
        activeRoomId = Number(btn.dataset.roomId);
        document.getElementById('activeRoomTitle').textContent = btn.dataset.roomName;
        document.getElementById('activeRoomMeta').textContent = `${btn.dataset.roomType} CHANNEL • Auto-syncing`;
        pollMessages(true);
      };
    });

    document.getElementById('chatForm').onsubmit = async (e) => {
      e.preventDefault();
      const input = document.getElementById('chatInput');
      const text = input.value.trim();
      if (!text) return;

      const res = await fetch('api/chat.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'send', room_id: activeRoomId, message_text: text })
      });
      const data = await res.json();
      if (!res.ok) return showToast(data.message, true);
      input.value = '';
      await pollMessages(false);
    };

    async function dismissReport(reportId) {
      const res = await fetch('api/chat.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'dismiss_report', report_id: reportId })
      });
      const data = await res.json();
      showToast(data.message, !res.ok);
      if (res.ok) await pollMessages(false);
    }

    pollMessages(true);
    setInterval(() => pollMessages(false), 3000);
  </script>
  <?php endif; ?>
</body>
</html>
<!-- END OF FILE: chat.php -->