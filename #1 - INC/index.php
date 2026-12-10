<?php
declare(strict_types=1);
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/auth_session.php';

$existingUser = getAuthenticatedUser($pdo);
if ($existingUser) {
    header('Location: feed.php');
    exit;
}

$lokals = [];
try {
    $lokals = $pdo->query(
        'SELECT l.lokal_id, l.lokal_name, d.district_name
         FROM lokals l
         JOIN districts d ON l.district_id = d.district_id
         ORDER BY d.district_name ASC, l.lokal_name ASC'
    )->fetchAll();
} catch (Throwable $e) {
    $lokals = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Kapatiran Hub — Member Portal</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col justify-center py-8 px-4">
  <div class="max-w-md w-full mx-auto space-y-5">
    <div class="text-center space-y-1">
      <div class="inline-flex items-center justify-center w-12 h-12 rounded-2xl bg-emerald-800 text-white font-bold text-xl shadow">KH</div>
      <h1 class="text-2xl font-bold tracking-tight text-slate-900">Kapatiran Hub</h1>
      <p class="text-xs text-slate-500">Fellowship, Announcements &amp; Worship Service Directory</p>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 overflow-hidden">
      <div class="grid grid-cols-2 border-b border-slate-200 bg-slate-50 text-xs font-bold">
        <button type="button" id="tabLoginBtn" class="py-3.5 text-emerald-800 bg-white border-b-2 border-emerald-700">Sign In</button>
        <button type="button" id="tabRegisterBtn" class="py-3.5 text-slate-500 hover:text-slate-700">Register Account</button>
      </div>

      <div class="p-5">
        <div id="authAlert" class="hidden text-xs p-3 rounded-xl font-medium mb-4"></div>

        <!-- Sign In Form (Supports Username or Email) -->
        <form id="loginForm" class="space-y-3.5">
          <div>
            <label for="loginId" class="block text-xs font-semibold uppercase text-slate-600 mb-1">Username or Email Address</label>
            <input type="text" id="loginId" required class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-emerald-600" placeholder="juan.delacruz or brethren@example.com" />
          </div>
          <div>
            <label for="loginPassword" class="block text-xs font-semibold uppercase text-slate-600 mb-1">Password</label>
            <input type="password" id="loginPassword" required class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:border-emerald-600" placeholder="••••••••" />
          </div>
          <button type="submit" id="loginSubmitBtn" class="w-full bg-emerald-700 hover:bg-emerald-800 text-white font-semibold py-2.5 rounded-xl text-sm transition">
            Sign In to Kapatiran Hub
          </button>
        </form>

        <!-- Member Registration Form -->
        <form id="registerForm" class="hidden space-y-3">
          <div>
            <label for="regName" class="block text-xs font-semibold uppercase text-slate-600 mb-1">Full Name</label>
            <input type="text" id="regName" maxlength="120" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-emerald-600" placeholder="Juan Dela Cruz" />
          </div>

          <!-- Unique Username + Available Suggestions -->
          <div>
            <label for="regUsername" class="block text-xs font-semibold uppercase text-slate-600 mb-1">Username</label>
            <input type="text" id="regUsername" maxlength="30" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-emerald-600" placeholder="e.g., juan.delacruz" />
            <p id="usernameFeedback" class="mt-1 text-xs font-semibold"></p>
            <div id="usernameSuggestions" class="mt-1.5 flex flex-wrap gap-1.5"></div>
          </div>

          <div>
            <label for="regEmail" class="block text-xs font-semibold uppercase text-slate-600 mb-1">Email Address</label>
            <input type="email" id="regEmail" maxlength="150" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-emerald-600" placeholder="juan@example.com" />
          </div>

          <!-- Strong Password + Live Strength Bar -->
          <div>
            <label for="regPassword" class="block text-xs font-semibold uppercase text-slate-600 mb-1">Strong Password</label>
            <input type="password" id="regPassword" minlength="8" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-emerald-600" placeholder="8+ chars: A-Z, a-z, 0-9, and symbol" />
            <div class="mt-1.5 h-1.5 w-full rounded-full bg-slate-200 overflow-hidden">
              <div id="pwStrengthBar" class="h-full w-0 bg-red-500 transition-all duration-200"></div>
            </div>
            <p id="pwStrengthText" class="mt-1 text-[11px] font-medium text-slate-500">
              Use a strong password with uppercase, lowercase, numbers, and a symbol (@#$!).
            </p>
          </div>

          <div>
            <label for="regLokal" class="block text-xs font-semibold uppercase text-slate-600 mb-1">Lokal Congregation</label>
            <select id="regLokal" required class="w-full border border-slate-300 rounded-xl px-3 py-2 text-sm bg-white focus:outline-none focus:border-emerald-600">
              <option value="">Select your Lokal...</option>
              <?php foreach ($lokals as $l): ?>
                <option value="<?= (int)$l['lokal_id'] ?>">
                  <?= htmlspecialchars($l['lokal_name']) ?> (<?= htmlspecialchars($l['district_name']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="grid grid-cols-3 gap-2">
            <div>
              <label for="regCfo" class="block text-xs font-semibold uppercase text-slate-600 mb-1">CFO Group</label>
              <select id="regCfo" required class="w-full border border-slate-300 rounded-xl px-2.5 py-2 text-xs bg-white focus:outline-none focus:border-emerald-600">
                <option value="Kadiwa">Kadiwa</option>
                <option value="Binhi">Binhi</option>
                <option value="Buklod">Buklod</option>
              </select>
            </div>
            <div>
              <label for="regPurok" class="block text-xs font-semibold uppercase text-slate-600 mb-1">Purok</label>
              <input type="text" id="regPurok" maxlength="30" required class="w-full border border-slate-300 rounded-xl px-2.5 py-2 text-xs focus:outline-none focus:border-emerald-600" placeholder="Purok 1" />
            </div>
            <div>
              <label for="regGrupo" class="block text-xs font-semibold uppercase text-slate-600 mb-1">Grupo</label>
              <input type="text" id="regGrupo" maxlength="30" required class="w-full border border-slate-300 rounded-xl px-2.5 py-2 text-xs focus:outline-none focus:border-emerald-600" placeholder="Grupo 1" />
            </div>
          </div>

          <div class="space-y-2 pt-1">
            <label class="block text-xs font-semibold uppercase text-slate-600">Attendance QR Photo</label>
            <div class="flex items-center justify-between gap-2">
              <label class="inline-flex items-center gap-1.5 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 font-semibold text-xs px-3 py-2 rounded-xl cursor-pointer">
                <span>Upload QR Photo</span>
                <input type="file" id="regQrPhoto" accept="image/jpeg,image/png,image/webp" required class="hidden" />
              </label>
              <span id="qrFileLabel" class="text-xs text-slate-500 truncate max-w-[180px]">No QR photo selected</span>
            </div>

            <div id="qrPreviewWrap" class="hidden bg-slate-50 border border-slate-200 rounded-xl p-2 space-y-1.5">
              <div class="flex items-center justify-between px-1">
                <span class="text-[11px] font-semibold uppercase text-slate-400">QR Photo Preview</span>
                <button type="button" id="clearQrBtn" class="text-red-600 hover:underline text-[11px] font-semibold">Remove</button>
              </div>
              <img id="qrPreviewImg" src="" alt="QR Code Preview" class="w-full max-h-44 object-contain rounded-lg bg-white" />
            </div>
          </div>

          <button type="submit" id="registerSubmitBtn" class="w-full bg-emerald-700 hover:bg-emerald-800 text-white font-semibold py-2.5 rounded-xl text-sm transition">
            Submit for Office Verification
          </button>
        </form>
      </div>
    </div>
  </div>

  <script>
    const tabLoginBtn = document.getElementById('tabLoginBtn');
    const tabRegisterBtn = document.getElementById('tabRegisterBtn');
    const loginForm = document.getElementById('loginForm');
    const registerForm = document.getElementById('registerForm');
    const authAlert = document.getElementById('authAlert');

    const regUsername = document.getElementById('regUsername');
    const usernameFeedback = document.getElementById('usernameFeedback');
    const usernameSuggestions = document.getElementById('usernameSuggestions');

    const regPassword = document.getElementById('regPassword');
    const pwStrengthBar = document.getElementById('pwStrengthBar');
    const pwStrengthText = document.getElementById('pwStrengthText');

    const regQrPhoto = document.getElementById('regQrPhoto');
    const qrFileLabel = document.getElementById('qrFileLabel');
    const qrPreviewWrap = document.getElementById('qrPreviewWrap');
    const qrPreviewImg = document.getElementById('qrPreviewImg');
    const clearQrBtn = document.getElementById('clearQrBtn');
    let qrBlobUrl = null;
    let usernameTimer = null;
    let isUsernameAvailable = false;

    function showAuthAlert(msg, isError = false) {
      authAlert.textContent = msg;
      authAlert.className = `text-xs p-3 rounded-xl font-medium mb-4 ${isError ? 'bg-red-100 text-red-800' : 'bg-emerald-100 text-emerald-800'}`;
    }

    function clearQrPreview() {
      if (qrBlobUrl) {
        URL.revokeObjectURL(qrBlobUrl);
        qrBlobUrl = null;
      }
      regQrPhoto.value = '';
      qrFileLabel.textContent = 'No QR photo selected';
      qrPreviewImg.src = '';
      qrPreviewWrap.classList.add('hidden');
    }

    function resetRegistrationForm() {
      registerForm.reset();
      clearQrPreview();
      isUsernameAvailable = false;
      usernameFeedback.textContent = '';
      usernameSuggestions.innerHTML = '';
      pwStrengthBar.style.width = '0%';
      pwStrengthBar.className = 'h-full w-0 bg-red-500 transition-all duration-200';
      pwStrengthText.textContent = 'Use a strong password with uppercase, lowercase, numbers, and a symbol (@#$!).';
    }

    function switchAuthTab(mode, keepAlert = false) {
      if (!keepAlert) {
        authAlert.className = 'hidden';
      }

      if (mode === 'login') {
        resetRegistrationForm();
        tabLoginBtn.className = 'py-3.5 text-emerald-800 bg-white border-b-2 border-emerald-700';
        tabRegisterBtn.className = 'py-3.5 text-slate-500 hover:text-slate-700';
        loginForm.classList.remove('hidden');
        registerForm.classList.add('hidden');
      } else {
        tabRegisterBtn.className = 'py-3.5 text-emerald-800 bg-white border-b-2 border-emerald-700';
        tabLoginBtn.className = 'py-3.5 text-slate-500 hover:text-slate-700';
        registerForm.classList.remove('hidden');
        loginForm.classList.add('hidden');
      }
    }

    tabLoginBtn.onclick = () => switchAuthTab('login', false);
    tabRegisterBtn.onclick = () => switchAuthTab('register', false);
    clearQrBtn.onclick = clearQrPreview;

    // Live Username Check + Available Suggestions
    regUsername.addEventListener('input', () => {
      clearTimeout(usernameTimer);
      isUsernameAvailable = false;
      const val = regUsername.value.trim();
      usernameSuggestions.innerHTML = '';

      if (val.length < 3) {
        usernameFeedback.textContent = val.length > 0 ? 'Username must be at least 3 characters.' : '';
        usernameFeedback.className = 'mt-1 text-xs font-semibold text-slate-500';
        return;
      }

      usernameTimer = setTimeout(async () => {
        try {
          const res = await fetch(`api/check_username.php?username=${encodeURIComponent(val)}`);
          const data = await res.json();
          isUsernameAvailable = Boolean(data.available);
          usernameFeedback.textContent = data.message || '';
          usernameFeedback.className = data.available
            ? 'mt-1 text-xs font-bold text-emerald-700'
            : 'mt-1 text-xs font-bold text-amber-700';

          if (!data.available && Array.isArray(data.suggestions)) {
            usernameSuggestions.innerHTML = data.suggestions.map(s => `
              <button type="button" onclick="pickSuggestedUsername('${s}')"
                class="rounded-lg bg-emerald-50 border border-emerald-300 px-2.5 py-1 text-[11px] font-bold text-emerald-900 hover:bg-emerald-100">
                Use @${s}
              </button>
            `).join('');
          }
        } catch {
          usernameFeedback.textContent = '';
        }
      }, 300);
    });

    function pickSuggestedUsername(name) {
      regUsername.value = name;
      regUsername.dispatchEvent(new Event('input'));
    }

    // Live Password Strength Meter
    function evaluatePasswordScore(pw) {
      let score = 0;
      if (pw.length >= 8) score++;
      if (/[A-Z]/.test(pw)) score++;
      if (/[a-z]/.test(pw)) score++;
      if (/[0-9]/.test(pw)) score++;
      if (/[^a-zA-Z0-9]/.test(pw)) score++;
      return score;
    }

    regPassword.addEventListener('input', () => {
      const score = evaluatePasswordScore(regPassword.value);
      const widths = ['0%', '20%', '40%', '60%', '80%', '100%'];
      const colors = ['bg-red-500', 'bg-red-500', 'bg-orange-500', 'bg-amber-500', 'bg-teal-600', 'bg-emerald-600'];
      const labels = [
        'Use a strong password with uppercase, lowercase, numbers, and a symbol (@#$!).',
        'Weak — add uppercase letters, numbers, and a symbol.',
        'Fair — keep adding different character types.',
        'Good — almost strong enough.',
        'Strong — meets security requirements.',
        'Very Strong — excellent password!'
      ];

      pwStrengthBar.style.width = widths[score];
      pwStrengthBar.className = `h-full transition-all duration-200 ${colors[score]}`;
      pwStrengthText.textContent = labels[score];
    });

    regQrPhoto.onchange = () => {
      if (qrBlobUrl) {
        URL.revokeObjectURL(qrBlobUrl);
        qrBlobUrl = null;
      }
      if (!regQrPhoto.files.length) {
        clearQrPreview();
        return;
      }
      const file = regQrPhoto.files[0];
      qrFileLabel.textContent = file.name;
      qrBlobUrl = URL.createObjectURL(file);
      qrPreviewImg.src = qrBlobUrl;
      qrPreviewWrap.classList.remove('hidden');
    };

    loginForm.onsubmit = async (e) => {
      e.preventDefault();
      const btn = document.getElementById('loginSubmitBtn');
      btn.disabled = true;
      btn.textContent = 'Signing in...';

      try {
        const res = await fetch('api/login.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            login_id: document.getElementById('loginId').value.trim(),
            password: document.getElementById('loginPassword').value
          })
        });
        const data = await res.json();
        if (res.ok) {
          window.location.href = 'feed.php';
        } else {
          showAuthAlert(data.message || 'Sign in failed.', true);
        }
      } finally {
        btn.disabled = false;
        btn.textContent = 'Sign In to Kapatiran Hub';
      }
    };

    registerForm.onsubmit = async (e) => {
      e.preventDefault();

      if (evaluatePasswordScore(regPassword.value) < 5) {
        showAuthAlert('Please create a strong password with at least 8 characters, uppercase, lowercase, a number, and a symbol.', true);
        regPassword.focus();
        return;
      }

      const btn = document.getElementById('registerSubmitBtn');
      btn.disabled = true;
      btn.textContent = 'Submitting...';

      try {
        const formData = new FormData();
        formData.append('full_name', document.getElementById('regName').value.trim());
        formData.append('username', regUsername.value.trim().toLowerCase());
        formData.append('email', document.getElementById('regEmail').value.trim());
        formData.append('password', regPassword.value);
        formData.append('lokal_id', document.getElementById('regLokal').value);
        formData.append('cfo_group', document.getElementById('regCfo').value);
        formData.append('purok', document.getElementById('regPurok').value.trim());
        formData.append('grupo', document.getElementById('regGrupo').value.trim());
        if (regQrPhoto.files.length) {
          formData.append('qr_photo', regQrPhoto.files[0]);
        }

        const res = await fetch('api/register.php', {
          method: 'POST',
          body: formData
        });
        const data = await res.json();

        if (res.ok) {
          if (data.status === 'active') {
            window.location.href = 'feed.php';
            return;
          }
          resetRegistrationForm();
          switchAuthTab('login', true);
          showAuthAlert(data.message || 'Account submitted! Awaiting office Admin verification.', false);
        } else {
          showAuthAlert(data.message || 'Registration failed.', true);
        }
      } finally {
        btn.disabled = false;
        btn.textContent = 'Submit for Office Verification';
      }
    };
  </script>
</body>
</html>
<!-- END OF FILE: index.php -->