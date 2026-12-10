<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT u.user_id, u.full_name, u.email, u.role, u.account_status, u.cfo_group, u.purok, u.grupo, u.created_at,
            l.lokal_name, d.district_name, d.region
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Kapatiran Hub — My Account</title>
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
      <a href="account.php" class="flex items-center gap-2.5 bg-emerald-700 text-white font-semibold px-4 py-2.5 rounded-xl text-sm">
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
      <div class="bg-white rounded-2xl shadow-sm p-5 space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4">
          <div class="flex items-center gap-3">
            <div class="w-12 h-12 rounded-2xl bg-emerald-100 text-emerald-800 flex items-center justify-center font-bold text-lg shrink-0">
              <?= strtoupper(htmlspecialchars(mb_substr($currentUser['full_name'], 0, 1))) ?>
            </div>
            <div>
              <h1 class="text-base font-bold text-slate-900"><?= htmlspecialchars($currentUser['full_name']) ?></h1>
              <p class="text-xs text-slate-500"><?= htmlspecialchars($currentUser['email']) ?></p>
            </div>
          </div>
          <div class="flex items-center gap-2">
            <span class="bg-slate-100 text-slate-700 text-[11px] font-bold px-2.5 py-1 rounded-lg uppercase"><?= htmlspecialchars($currentUser['role']) ?></span>
            <?php if ($currentUser['account_status'] === 'verified'): ?>
              <span class="bg-emerald-100 text-emerald-800 text-[11px] font-bold px-2.5 py-1 rounded-lg uppercase">Verified</span>
            <?php elseif ($currentUser['account_status'] === 'pending'): ?>
              <span class="bg-amber-100 text-amber-900 text-[11px] font-bold px-2.5 py-1 rounded-lg uppercase">Pending Approval</span>
            <?php else: ?>
              <span class="bg-red-100 text-red-800 text-[11px] font-bold px-2.5 py-1 rounded-lg uppercase">Suspended</span>
            <?php endif; ?>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
          <div class="bg-slate-50 rounded-xl p-3.5 space-y-1">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Congregation (Lokal)</p>
            <p class="text-sm font-semibold text-slate-900"><?= htmlspecialchars($currentUser['lokal_name']) ?></p>
            <p class="text-slate-500"><?= htmlspecialchars($currentUser['district_name']) ?> (<?= htmlspecialchars($currentUser['region']) ?>)</p>
          </div>

          <div class="bg-slate-50 rounded-xl p-3.5 space-y-1">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">CFO &amp; Area Assignment</p>
            <p class="text-sm font-semibold text-emerald-800"><?= htmlspecialchars($currentUser['cfo_group']) ?></p>
            <p class="text-slate-500"><?= htmlspecialchars($currentUser['purok']) ?> &bull; <?= htmlspecialchars($currentUser['grupo']) ?></p>
          </div>
        </div>

        <div class="bg-emerald-50/70 border border-emerald-200 rounded-xl p-4 space-y-2 text-xs">
          <p class="font-bold text-emerald-950">Membership Verification Status</p>
          <p class="text-emerald-900">&#10003; Attendance QR Code validated and stored using one-way SHA-256 hashing.</p>
          <p class="text-emerald-900">
            <?= $isVerified
              ? '&#10003; Approved by Lokal Moderator — Home Feed posting and Fellowship Chat Rooms are unlocked.'
              : '&#9203; Awaiting Lokal Moderator approval before posting or joining Fellowship Chat Rooms.' ?>
          </p>
          <p class="text-[11px] text-slate-500 pt-1">Registered on <?= htmlspecialchars($currentUser['created_at']) ?></p>
        </div>

        <div class="pt-2 flex justify-end">
          <a href="api/logout.php" class="bg-red-600 hover:bg-red-700 text-white font-semibold px-4 py-2 rounded-xl text-xs">Sign Out of Kapatiran Hub</a>
        </div>
      </div>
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
    <a href="account.php" class="flex flex-col items-center gap-0.5 text-emerald-700">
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
</body>
</html>
<!-- END OF FILE: account.php -->