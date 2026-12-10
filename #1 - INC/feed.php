<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT u.user_id, u.full_name, u.role, u.account_status, u.cfo_group, u.purok, u.grupo, l.lokal_name, d.district_name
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

$_SESSION['role'] = $currentUser['role'];
$_SESSION['account_status'] = $currentUser['account_status'];
$isVerified = ($currentUser['account_status'] === 'verified');
$isMod = ($isVerified and in_array($currentUser['role'], ['moderator', 'admin'], true));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Kapatiran Hub — Unified Community Feed</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 pb-24 md:pb-6">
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
      <a href="feed.php" class="flex items-center gap-2.5 bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-xl text-sm">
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
      <?php if ($isMod): ?>
        <a href="moderator.php" class="flex items-center gap-2.5 bg-amber-50 hover:bg-amber-100 border border-amber-200 text-amber-900 font-semibold px-4 py-2.5 rounded-xl text-sm">
          <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v6c0 4.97-3.05 9.16-7 10-3.95-.84-7-5.03-7-10V6l7-3zm-2.5 9.5l2 2 3.5-4" /></svg>
          <span>Moderator Dashboard</span>
        </a>
      <?php endif; ?>
    </aside>

    <main class="md:col-span-6 space-y-4">
      <?php if (!$isVerified): ?>
        <div class="bg-amber-50 border border-amber-200 text-amber-900 rounded-2xl p-4 text-sm">
          <strong>Account Pending Verification:</strong> Your attendance QR passed automated validation. Once a Lokal Moderator approves your profile, you can publish posts and comment.
        </div>
      <?php endif; ?>

      <?php if ($isMod): ?>
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-3.5 space-y-2">
          <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-amber-900">Reported Posts Queue (<span id="postReportCount">0</span>)</span>
            <button type="button" id="togglePostReportsBtn" class="bg-amber-200/80 hover:bg-amber-200 text-amber-950 text-[11px] font-semibold px-2.5 py-1 rounded-lg">Show / Hide</button>
          </div>
          <div id="postReportsPanel" class="hidden space-y-2 pt-1 text-xs"></div>
        </div>
      <?php endif; ?>

      <div id="feedToast" class="hidden text-xs p-3 rounded-xl font-medium"></div>

      <div class="bg-white rounded-xl shadow-sm p-1.5 flex gap-1 text-xs font-semibold">
        <button type="button" data-filter="all" class="filter-btn w-1/3 py-2 rounded-lg bg-emerald-700 text-white">All Posts</button>
        <button type="button" data-filter="announcements" class="filter-btn w-1/3 py-2 rounded-lg text-slate-600">Announcements</button>
        <button type="button" data-filter="media" class="filter-btn w-1/3 py-2 rounded-lg text-slate-600">Photos &amp; Videos</button>
      </div>

      <div id="feedContainer" class="space-y-4"></div>
    </main>

    <aside class="hidden md:block md:col-span-3">
      <div class="bg-white rounded-2xl shadow-sm p-4 space-y-2 text-sm">
        <p class="font-bold text-slate-900"><?= htmlspecialchars($currentUser['full_name']) ?></p>
        <p class="text-xs text-slate-500"><?= htmlspecialchars($currentUser['lokal_name']) ?> &bull; <?= htmlspecialchars($currentUser['district_name']) ?></p>
        <div class="flex flex-wrap gap-1.5 pt-2 text-xs">
          <span class="bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded font-medium"><?= htmlspecialchars($currentUser['cfo_group']) ?></span>
          <span class="bg-slate-100 text-slate-700 px-2 py-0.5 rounded"><?= htmlspecialchars($currentUser['purok']) ?> / <?= htmlspecialchars($currentUser['grupo']) ?></span>
          <span class="bg-amber-100 text-amber-800 px-2 py-0.5 rounded uppercase"><?= htmlspecialchars($currentUser['account_status']) ?></span>
        </div>
      </div>
    </aside>
  </div>

  <?php if ($isVerified): ?>
    <!-- Floating Create Post Button (Bottom Right) -->
    <button type="button" id="openComposerFab" aria-label="Create New Post" title="Create New Post"
      class="fixed bottom-20 right-4 md:bottom-7 md:right-7 z-40 bg-emerald-700 hover:bg-emerald-800 active:scale-95 text-white w-14 h-14 rounded-full shadow-lg flex items-center justify-center transition">
      <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
      </svg>
    </button>

    <!-- Separate Post Composer Modal Window -->
    <div id="composerModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="bg-white rounded-2xl shadow-xl max-w-lg w-full max-h-[90vh] overflow-y-auto p-5 space-y-4 border border-slate-100">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <div>
            <h2 class="text-base font-bold text-slate-900">Create Community Post</h2>
            <p class="text-xs text-slate-500">Posting as <?= htmlspecialchars($currentUser['full_name']) ?> &bull; <?= htmlspecialchars($currentUser['lokal_name']) ?></p>
          </div>
          <button type="button" id="closeComposerX" class="text-slate-400 hover:text-slate-600 text-2xl leading-none px-1">&times;</button>
        </div>

        <form id="postForm" class="space-y-3">
          <textarea id="postContent" rows="4" maxlength="2000" required class="w-full border border-slate-200 rounded-xl p-3 text-sm focus:outline-none focus:border-emerald-600" placeholder="Share fellowship updates, activity photos, or thoughts with the brethren..."></textarea>

          <div class="flex flex-wrap items-center justify-between gap-2">
            <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 px-3 py-2 rounded-xl cursor-pointer">
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
              <span>Add Photos / Videos</span>
              <input type="file" id="postMedia" multiple accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" class="hidden" />
            </label>
            <span id="fileLabel" class="text-xs text-slate-500">No media selected (up to 10)</span>
          </div>

          <!-- Multi-Attachment Live Preview Grid -->
          <div id="mediaPreviewWrap" class="hidden bg-slate-50 border border-slate-200 rounded-xl p-2.5 space-y-2">
            <div class="flex items-center justify-between px-0.5">
              <span id="previewCountLabel" class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Selected Attachments</span>
              <button type="button" id="clearAllMediaBtn" class="bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-[11px] font-semibold px-2 py-0.5 rounded-lg">Remove All</button>
            </div>
            <div id="mediaPreviewGrid" class="grid grid-cols-2 gap-2"></div>
          </div>

          <?php if ($isMod): ?>
            <div class="flex flex-wrap items-center gap-4 pt-2 border-t border-slate-100 text-xs">
              <label class="flex items-center gap-1.5 font-medium text-amber-800 cursor-pointer">
                <input type="checkbox" id="isAnnouncement" /> Post as Lokal Announcement
              </label>
              <label class="flex items-center gap-1.5 font-medium text-slate-700 cursor-pointer">
                <input type="checkbox" id="isPinned" /> Pin to Top
              </label>
            </div>
          <?php endif; ?>

          <div id="composerAlert" class="hidden text-xs p-2.5 rounded-lg"></div>

          <div class="flex justify-end gap-2 pt-2">
            <button type="button" id="cancelComposerBtn" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold px-4 py-2 rounded-xl text-xs">Cancel</button>
            <button type="submit" id="publishBtn" class="bg-emerald-700 hover:bg-emerald-800 text-white font-semibold px-5 py-2 rounded-xl text-xs">Publish Post</button>
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>

  <div class="md:hidden fixed bottom-0 inset-x-0 bg-white border-t border-slate-200 flex justify-around py-1.5 text-[11px] font-semibold z-30">
    <a href="feed.php" class="flex flex-col items-center gap-0.5 text-emerald-700">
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
    <?php if ($isMod): ?>
      <a href="moderator.php" class="flex flex-col items-center gap-0.5 text-amber-700">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v6c0 4.97-3.05 9.16-7 10-3.95-.84-7-5.03-7-10V6l7-3zm-2.5 9.5l2 2 3.5-4" /></svg>
        <span>Mod</span>
      </a>
    <?php endif; ?>
  </div>

  <!-- Custom Post Report & Delete Confirmation Modal -->
  <div id="postActionModal" class="hidden fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-5 space-y-4 border border-slate-100">
      <div class="flex items-start justify-between gap-2">
        <h3 id="modalTitle" class="text-base font-bold text-slate-900">Report Post</h3>
        <button type="button" id="modalCloseX" class="text-slate-400 hover:text-slate-600 text-xl leading-none px-1">&times;</button>
      </div>
      <p id="modalDesc" class="text-sm text-slate-600 leading-relaxed"></p>

      <div id="modalInputWrap" class="hidden space-y-2">
        <div class="flex flex-wrap gap-1.5">
          <button type="button" onclick="setQuickReason('Inappropriate or disrespectful language')" class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] px-2.5 py-1 rounded-lg">Disrespectful language</button>
          <button type="button" onclick="setQuickReason('Spam or unrelated promotion')" class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] px-2.5 py-1 rounded-lg">Spam / promotion</button>
          <button type="button" onclick="setQuickReason('False or unverified announcement')" class="bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] px-2.5 py-1 rounded-lg">False announcement</button>
        </div>
        <label for="modalReasonInput" class="block text-xs font-semibold uppercase text-slate-500">Reason for Report</label>
        <input type="text" id="modalReasonInput" maxlength="255" class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-emerald-600" placeholder="Enter reason for Lokal Moderators..." />
      </div>

      <div class="flex justify-end gap-2 pt-2">
        <button type="button" id="modalCancelBtn" class="bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold px-4 py-2 rounded-xl text-xs">Cancel</button>
        <button type="button" id="modalConfirmBtn" class="bg-amber-600 hover:bg-amber-700 text-white font-semibold px-4 py-2 rounded-xl text-xs">Submit Report</button>
      </div>
    </div>
  </div>

  <script>
    const isVerified = <?= $isVerified ? 'true' : 'false' ?>;
    const isMod = <?= $isMod ? 'true' : 'false' ?>;
    const MAX_MEDIA_FILES = 10;
    let activeFilter = 'all';
    let pendingPostAction = null;
    let selectedMediaItems = []; // [{ file: File, url: string }]

    function escapeHtml(str) {
      const div = document.createElement('div');
      div.textContent = str ?? '';
      return div.innerHTML;
    }

    function showFeedToast(msg, isError = false) {
      const el = document.getElementById('feedToast');
      el.textContent = msg;
      el.className = `text-xs p-3 rounded-xl font-medium ${isError ? 'bg-red-100 text-red-800' : 'bg-emerald-100 text-emerald-800'}`;
      setTimeout(() => { el.className = 'hidden'; }, 4000);
    }

    // Floating Button & Composer Modal Controls
    const composerModal = document.getElementById('composerModal');
    const openComposerFab = document.getElementById('openComposerFab');
    const closeComposerX = document.getElementById('closeComposerX');
    const cancelComposerBtn = document.getElementById('cancelComposerBtn');

    function openComposerModal() {
      if (!composerModal) return;
      const alertEl = document.getElementById('composerAlert');
      if (alertEl) alertEl.className = 'hidden';
      composerModal.classList.remove('hidden');
      const contentBox = document.getElementById('postContent');
      if (contentBox) contentBox.focus();
    }

    function closeComposerModal() {
      if (!composerModal) return;
      composerModal.classList.add('hidden');
    }

    if (openComposerFab) openComposerFab.onclick = openComposerModal;
    if (closeComposerX) closeComposerX.onclick = closeComposerModal;
    if (cancelComposerBtn) cancelComposerBtn.onclick = closeComposerModal;
    if (composerModal) {
      composerModal.onclick = (e) => {
        if (e.target === composerModal) closeComposerModal();
      };
    }

    // Post Report & Delete Modal Controls
    const postActionModal = document.getElementById('postActionModal');
    const modalTitle = document.getElementById('modalTitle');
    const modalDesc = document.getElementById('modalDesc');
    const modalInputWrap = document.getElementById('modalInputWrap');
    const modalReasonInput = document.getElementById('modalReasonInput');
    const modalConfirmBtn = document.getElementById('modalConfirmBtn');

    function setQuickReason(text) {
      modalReasonInput.value = text;
      modalReasonInput.focus();
    }

    function closePostModal() {
      postActionModal.classList.add('hidden');
      pendingPostAction = null;
    }

    function openReportPostModal(postId) {
      pendingPostAction = { action: 'report', post_id: postId };
      modalTitle.textContent = 'Report Post to Lokal Moderators';
      modalDesc.textContent = 'Select a reason or type details below so a Lokal Moderator can review this post.';
      modalReasonInput.value = 'Inappropriate or disrespectful language';
      modalInputWrap.classList.remove('hidden');
      modalConfirmBtn.textContent = 'Submit Report';
      modalConfirmBtn.className = 'bg-amber-600 hover:bg-amber-700 text-white font-semibold px-4 py-2 rounded-xl text-xs';
      postActionModal.classList.remove('hidden');
      modalReasonInput.focus();
    }

    function openDeletePostModal(postId) {
      pendingPostAction = { action: 'delete_post', post_id: postId };
      modalTitle.textContent = 'Remove Post from Feed';
      modalDesc.textContent = 'Are you sure you want to remove this post from the community feed? Any open reports attached to it will be marked resolved.';
      modalInputWrap.classList.add('hidden');
      modalConfirmBtn.textContent = 'Delete Post';
      modalConfirmBtn.className = 'bg-red-600 hover:bg-red-700 text-white font-semibold px-4 py-2 rounded-xl text-xs';
      postActionModal.classList.remove('hidden');
    }

    document.getElementById('modalCloseX').onclick = closePostModal;
    document.getElementById('modalCancelBtn').onclick = closePostModal;
    postActionModal.onclick = (e) => {
      if (e.target === postActionModal) closePostModal();
    };
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        if (composerModal && !composerModal.classList.contains('hidden')) closeComposerModal();
        if (!postActionModal.classList.contains('hidden')) closePostModal();
      }
    });

    modalConfirmBtn.onclick = async () => {
      if (!pendingPostAction) return;
      const current = pendingPostAction;
      const originalLabel = modalConfirmBtn.textContent;
      modalConfirmBtn.disabled = true;
      modalConfirmBtn.textContent = 'Processing...';

      try {
        const payload = current.action === 'report'
          ? {
              action: 'report',
              post_id: current.post_id,
              reason: modalReasonInput.value.trim() ? modalReasonInput.value.trim() : 'Inappropriate content'
            }
          : { action: 'delete_post', post_id: current.post_id };

        const res = await fetch('api/post_reports.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload)
        });
        const data = await res.json();
        closePostModal();
        showFeedToast(data.message, !res.ok);
        if (res.ok) {
          await loadFeed(activeFilter);
          if (isMod) await loadPostReports();
        }
      } finally {
        modalConfirmBtn.disabled = false;
        modalConfirmBtn.textContent = originalLabel;
      }
    };

    const togglePostReportsBtn = document.getElementById('togglePostReportsBtn');
    const postReportsPanel = document.getElementById('postReportsPanel');
    if (togglePostReportsBtn && postReportsPanel) {
      togglePostReportsBtn.onclick = () => postReportsPanel.classList.toggle('hidden');
    }

    async function loadPostReports() {
      if (!isMod) return;
      const res = await fetch(`api/post_reports.php?_t=${Date.now()}`, { cache: 'no-store' });
      if (!res.ok) return;
      const data = await res.json();
      const reports = data.reports ? data.reports : [];

      const countEl = document.getElementById('postReportCount');
      const panelEl = document.getElementById('postReportsPanel');
      if (countEl) countEl.textContent = reports.length;
      if (!panelEl) return;

      if (!reports.length) {
        panelEl.innerHTML = '<p class="text-amber-800/80">No open post reports right now.</p>';
        return;
      }

      panelEl.innerHTML = reports.map(r => `
        <div class="bg-white border border-amber-200 rounded-xl p-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
          <div class="space-y-0.5">
            <p class="font-semibold text-slate-800">${escapeHtml(r.author_name)} (${escapeHtml(r.lokal_name)})</p>
            <p class="text-slate-700 line-clamp-2">"${escapeHtml(r.content)}"</p>
            <p class="text-[11px] text-amber-800">Reason: ${escapeHtml(r.reason)} &bull; Flagged by ${escapeHtml(r.reporter_name)}</p>
          </div>
          <div class="flex gap-1.5 shrink-0">
            <button type="button" onclick="openDeletePostModal(${Number(r.post_id)})" class="bg-red-600 text-white px-2.5 py-1 rounded-lg text-[11px] font-semibold">Delete Post</button>
            <button type="button" onclick="dismissPostReport(${Number(r.report_id)})" class="bg-slate-200 text-slate-700 px-2.5 py-1 rounded-lg text-[11px] font-semibold">Dismiss</button>
          </div>
        </div>
      `).join('');
    }

    async function dismissPostReport(reportId) {
      const res = await fetch('api/post_reports.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'dismiss_report', report_id: reportId })
      });
      const data = await res.json();
      showFeedToast(data.message, !res.ok);
      if (res.ok) await loadPostReports();
    }

    function setActiveTab(filter) {
      document.querySelectorAll('.filter-btn').forEach(btn => {
        const isActive = btn.dataset.filter === filter;
        btn.className = isActive
          ? 'filter-btn w-1/3 py-2 rounded-lg bg-emerald-700 text-white'
          : 'filter-btn w-1/3 py-2 rounded-lg text-slate-600';
      });
    }

    function renderFeedMediaGrid(mediaItems) {
      if (!Array.isArray(mediaItems) || !mediaItems.length) return '';

      if (mediaItems.length === 1) {
        const m = mediaItems[0];
        if (m.media_type === 'video') {
          return `<video src="${escapeHtml(m.media_path)}" controls preload="metadata" class="w-full max-h-96 rounded-xl mt-3 bg-black"></video>`;
        }
        return `<img src="${escapeHtml(m.media_path)}" alt="Post attachment" class="w-full max-h-96 object-cover rounded-xl mt-3" loading="lazy" />`;
      }

      const gridCols = mediaItems.length === 2 ? 'grid-cols-2' : 'grid-cols-2';
      const cells = mediaItems.map((m, idx) => {
        const spanClass = (mediaItems.length % 2 === 1 && idx === 0) ? 'col-span-2' : '';
        const heightClass = (mediaItems.length % 2 === 1 && idx === 0) ? 'max-h-72' : 'h-48';
        if (m.media_type === 'video') {
          return `
            <div class="${spanClass} overflow-hidden rounded-xl bg-black">
              <video src="${escapeHtml(m.media_path)}" controls preload="metadata" class="w-full ${heightClass} object-cover"></video>
            </div>
          `;
        }
        return `
          <a href="${escapeHtml(m.media_path)}" target="_blank" rel="noopener" class="${spanClass} block overflow-hidden rounded-xl bg-slate-100">
            <img src="${escapeHtml(m.media_path)}" alt="Post photo ${idx + 1}" class="w-full ${heightClass} object-cover hover:scale-[1.02] transition" loading="lazy" />
          </a>
        `;
      }).join('');

      return `<div class="grid ${gridCols} gap-2 mt-3">${cells}</div>`;
    }

    async function loadFeed(filter = 'all') {
      activeFilter = filter;
      setActiveTab(filter);

      const res = await fetch(`api/posts.php?filter=${encodeURIComponent(filter)}&_t=${Date.now()}`, {
        cache: 'no-store'
      });
      const data = await res.json();
      const container = document.getElementById('feedContainer');
      const postList = data.posts ? data.posts : [];

      if (!postList.length) {
        container.innerHTML = '<div class="bg-white rounded-2xl p-6 text-center text-sm text-slate-500">No posts in this tab yet.</div>';
        return;
      }

      container.innerHTML = postList.map(p => {
        const badge = p.post_type === 'announcement'
          ? '<span class="bg-amber-100 text-amber-900 text-[11px] font-bold px-2 py-0.5 rounded">ANNOUNCEMENT</span>'
          : `<span class="bg-emerald-50 text-emerald-700 text-[11px] font-semibold px-2 py-0.5 rounded">${escapeHtml(p.cfo_group)}</span>`;
        const pinTag = Number(p.is_pinned) === 1
          ? '<span class="bg-slate-800 text-white text-[10px] font-bold px-2 py-0.5 rounded">PINNED</span>'
          : '';
        const reportBtn = isVerified
          ? `<button type="button" onclick="openReportPostModal(${Number(p.post_id)})" class="bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-[10px] font-semibold px-2 py-0.5 rounded">Report</button>`
          : '';
        const deleteBtn = isMod
          ? `<button type="button" onclick="openDeletePostModal(${Number(p.post_id)})" class="bg-red-50 hover:bg-red-100 text-red-700 border border-red-200 text-[10px] font-semibold px-2 py-0.5 rounded">Delete</button>`
          : '';

        const mediaItems = Array.isArray(p.media_items) && p.media_items.length
          ? p.media_items
          : (p.media_path ? [{ media_type: p.media_type, media_path: p.media_path }] : []);
        const mediaHtml = renderFeedMediaGrid(mediaItems);

        const commentList = p.comments ? p.comments : [];
        const commentsHtml = commentList.map(c => `
          <div class="bg-slate-50 rounded-lg px-3 py-2 text-xs">
            <span class="font-semibold text-slate-800">${escapeHtml(c.full_name)}:</span>
            <span class="text-slate-700">${escapeHtml(c.comment_text)}</span>
          </div>
        `).join('');

        const commentFormHtml = isVerified ? `
          <form onsubmit="submitComment(event, ${Number(p.post_id)})" class="flex gap-2 mt-2">
            <input type="text" maxlength="500" required placeholder="Write a reply..." class="flex-1 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs" />
            <button type="submit" class="bg-emerald-700 text-white text-xs font-semibold px-3 py-1.5 rounded-lg">Send</button>
          </form>
        ` : '';

        return `
          <article class="bg-white rounded-2xl shadow-sm p-4 space-y-2">
            <div class="flex items-start justify-between gap-2">
              <div>
                <p class="text-sm font-bold text-slate-900">${escapeHtml(p.full_name)}</p>
                <p class="text-xs text-slate-500">${escapeHtml(p.lokal_name)} &bull; ${escapeHtml(p.created_at)}</p>
              </div>
              <div class="flex items-center flex-wrap justify-end gap-1">${pinTag}${badge}${reportBtn}${deleteBtn}</div>
            </div>
            <p class="text-sm text-slate-800 whitespace-pre-line pt-1">${escapeHtml(p.content)}</p>
            ${mediaHtml}
            <div class="pt-3 border-t border-slate-100 space-y-1.5">
              ${commentsHtml}
              ${commentFormHtml}
            </div>
          </article>
        `;
      }).join('');
    }

    document.querySelectorAll('.filter-btn').forEach(btn => {
      btn.onclick = () => loadFeed(btn.dataset.filter);
    });

    // Multi-Photo & Video Live Preview Logic
    const mediaInput = document.getElementById('postMedia');
    const previewWrap = document.getElementById('mediaPreviewWrap');
    const previewGrid = document.getElementById('mediaPreviewGrid');
    const previewCountLabel = document.getElementById('previewCountLabel');
    const clearAllMediaBtn = document.getElementById('clearAllMediaBtn');

    function renderComposerMediaPreviews() {
      const fileLabel = document.getElementById('fileLabel');
      if (!selectedMediaItems.length) {
        if (fileLabel) fileLabel.textContent = 'No media selected (up to 10)';
        if (previewWrap) previewWrap.classList.add('hidden');
        if (previewGrid) previewGrid.innerHTML = '';
        return;
      }

      const photoCount = selectedMediaItems.filter(i => i.file.type.startsWith('image/')).length;
      const videoCount = selectedMediaItems.filter(i => i.file.type.startsWith('video/')).length;
      const parts = [];
      if (photoCount) parts.push(`${photoCount} photo${photoCount > 1 ? 's' : ''}`);
      if (videoCount) parts.push(`${videoCount} video${videoCount > 1 ? 's' : ''}`);
      const summary = parts.join(', ');

      if (fileLabel) fileLabel.textContent = `${summary} selected`;
      if (previewCountLabel) previewCountLabel.textContent = `Preview (${summary})`;
      previewWrap.classList.remove('hidden');

      previewGrid.className = selectedMediaItems.length === 1
        ? 'grid grid-cols-1 gap-2'
        : 'grid grid-cols-2 gap-2';

      previewGrid.innerHTML = selectedMediaItems.map((item, idx) => {
        const isVideo = item.file.type.startsWith('video/');
        const heightClass = selectedMediaItems.length === 1 ? 'max-h-64' : 'h-36';
        const mediaTag = isVideo
          ? `<video src="${item.url}" controls class="w-full ${heightClass} object-cover rounded-lg bg-black"></video>`
          : `<img src="${item.url}" alt="${escapeHtml(item.file.name)}" class="w-full ${heightClass} object-cover rounded-lg" />`;

        return `
          <div class="relative group bg-white border border-slate-200 rounded-lg overflow-hidden">
            ${mediaTag}
            <button type="button" onclick="removeSelectedMedia(${idx})" title="Remove file"
              class="absolute top-1.5 right-1.5 bg-slate-900/75 hover:bg-red-600 text-white w-6 h-6 rounded-full text-xs font-bold flex items-center justify-center shadow">
              &times;
            </button>
            <div class="px-2 py-1 text-[10px] text-slate-600 truncate bg-white border-t border-slate-100">
              ${escapeHtml(item.file.name)}
            </div>
          </div>
        `;
      }).join('');
    }

    function removeSelectedMedia(index) {
      const removed = selectedMediaItems.splice(index, 1)[0];
      if (removed && removed.url) {
        URL.revokeObjectURL(removed.url);
      }
      renderComposerMediaPreviews();
    }

    function resetMediaPreview() {
      selectedMediaItems.forEach(item => {
        if (item.url) URL.revokeObjectURL(item.url);
      });
      selectedMediaItems = [];
      if (mediaInput) mediaInput.value = '';
      renderComposerMediaPreviews();
    }

    if (clearAllMediaBtn) {
      clearAllMediaBtn.onclick = resetMediaPreview;
    }

    if (mediaInput) {
      mediaInput.onchange = () => {
        const alertEl = document.getElementById('composerAlert');
        if (alertEl) alertEl.className = 'hidden';

        const incomingFiles = Array.from(mediaInput.files || []);
        if (!incomingFiles.length) return;

        for (const file of incomingFiles) {
          if (selectedMediaItems.length >= MAX_MEDIA_FILES) {
            if (alertEl) {
              alertEl.textContent = `Maximum of ${MAX_MEDIA_FILES} photos/videos per post reached.`;
              alertEl.className = 'text-xs p-2.5 rounded-lg bg-amber-100 text-amber-900';
            }
            break;
          }
          selectedMediaItems.push({
            file,
            url: URL.createObjectURL(file)
          });
        }

        // Reset native input so user can pick more files in another batch if desired
        mediaInput.value = '';
        renderComposerMediaPreviews();
      };
    }

    const postForm = document.getElementById('postForm');
    if (postForm) {
      postForm.onsubmit = async (e) => {
        e.preventDefault();
        const alertEl = document.getElementById('composerAlert');
        const publishBtn = document.getElementById('publishBtn');
        const formData = new FormData();
        formData.append('content', document.getElementById('postContent').value);

        selectedMediaItems.forEach(item => {
          formData.append('media[]', item.file);
        });

        const annEl = document.getElementById('isAnnouncement');
        const pinEl = document.getElementById('isPinned');
        if (annEl && annEl.checked) formData.append('post_type', 'announcement');
        if (pinEl && pinEl.checked) formData.append('is_pinned', '1');

        publishBtn.disabled = true;
        publishBtn.textContent = 'Publishing...';

        try {
          const res = await fetch('api/posts.php', { method: 'POST', body: formData });
          const rawText = await res.text();
          let data;
          try {
            data = JSON.parse(rawText);
          } catch {
            data = { message: 'Server error: ' + rawText.replace(/<[^>]*>/g, '').trim() };
          }
          const msg = data.message ? data.message : 'Unknown response from server.';
          if (res.ok) {
            postForm.reset();
            resetMediaPreview();
            closeComposerModal();
            showFeedToast(msg, false);
            const targetTab = data.post_type === 'announcement' ? 'announcements' : 'all';
            await loadFeed(targetTab);
          } else {
            alertEl.textContent = msg;
            alertEl.className = 'text-xs p-2.5 rounded-lg bg-red-100 text-red-800';
          }
        } finally {
          publishBtn.disabled = false;
          publishBtn.textContent = 'Publish Post';
        }
      };
    }

    async function submitComment(e, postId) {
      e.preventDefault();
      const input = e.target.querySelector('input');
      const res = await fetch('api/comments.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ post_id: postId, comment_text: input.value })
      });
      if (res.ok) await loadFeed(activeFilter);
    }

    loadFeed('all');
    if (isMod) loadPostReports();
  </script>
</body>
</html>
<!-- END OF FILE: feed.php -->