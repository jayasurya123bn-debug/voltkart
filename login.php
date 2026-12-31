<?php
/**
 * VoltKart - Google Sign-In Page (Firebase Authentication + Demo Quick Login)
 */
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';

$next = trim((string)($_GET['next'] ?? ''));
if ($next !== '' && (!str_starts_with($next, '/') || str_starts_with($next, '//'))) {
    $next = '';
}

if (is_logged_in()) {
    $role = current_user()['role'] ?? 'customer';
    $dest = $next ?: match ($role) {
        'admin'    => app_url('admin/index.php'),
        'delivery' => app_url('delivery/index.php'),
        default    => app_url('index.php'),
    };
    header('Location: ' . $dest);
    exit;
}

$pageTitle = 'Sign In with Google';
require __DIR__ . '/includes/header.php';
?>

<section class="auth-wrap">
  <div class="glass-card auth-card">
    <div class="brand-mark" style="margin:0 auto 18px;width:52px;height:52px;border-radius:15px">
      <?= icon_svg('zap', 26) ?>
    </div>
    <h1 style="margin:0 0 8px;font-size:26px;letter-spacing:-0.02em">Welcome to VoltKart</h1>
    <p class="muted" style="margin:0 0 26px;font-size:14.5px">
      Sign in seamlessly with your Google account — no passwords or email OTP delays.
    </p>

    <button type="button" class="google-btn" id="googleSignInBtn">
      <svg width="20" height="20" viewBox="0 0 48 48" aria-hidden="true">
        <path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3C33.6 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 8 3l5.7-5.7C34 6.1 29.3 4 24 4 13 4 4 13 4 24s9 20 20 20 20-9 20-20c0-1.3-.1-2.6-.4-3.9z"/>
        <path fill="#FF3D00" d="M6.3 14.7l6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 8 3l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/>
        <path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/>
        <path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.6-.4-3.9z"/>
      </svg>
      <span>Continue with Google</span>
    </button>

    <div id="authStatus" class="alert alert-info" hidden style="margin-top:16px;margin-bottom:0"></div>

    <?php if (DEMO_MODE): ?>
      <div class="demo-box">
        <h4>Lab Preview / Demo Mode</h4>
        <p class="muted" style="margin:0;font-size:12.5px;line-height:1.5">
          Firebase keys are still placeholders in <code>config/config.php</code>. Use instant 1-click role sign-in to test every portal right away (automatically disables once Firebase keys are pasted):
        </p>
        <div class="demo-btns">
          <button type="button" class="btn btn-outline-cyan btn-sm" data-demo-role="customer">Student</button>
          <button type="button" class="btn btn-secondary btn-sm" data-demo-role="delivery">Delivery</button>
          <button type="button" class="btn btn-secondary btn-sm" data-demo-role="admin">Admin</button>
        </div>
      </div>
    <?php endif; ?>

    <p class="muted" style="font-size:12px;margin:22px 0 0">
      Student, Admin &amp; Delivery Partner roles are securely managed inside MySQL (<code>users.role</code>).
    </p>
  </div>
</section>

<script type="module">
  const statusEl = document.getElementById('authStatus');
  const nextUrl = <?= json_encode($next) ?>;
  const cfg = window.VOLTKART || {};

  function showStatus(msg, isError = false) {
    statusEl.hidden = false;
    statusEl.className = 'alert ' + (isError ? 'alert-danger' : 'alert-info');
    statusEl.textContent = msg;
  }

  async function syncToBackend(payload) {
    payload.guest_cart = window.vkGuestCart ? window.vkGuestCart.get() : [];
    const data = await window.vkFetch('api/auth.php', { method: 'POST', body: payload });
    if (data.ok) {
      window.vkGuestCart?.clear();
      showStatus('Signed in! Redirecting…');
      window.location.href = nextUrl || data.redirect || 'index.php';
    } else {
      showStatus(data.error || 'Authentication sync failed.', true);
    }
  }

  // Demo quick login buttons (active only when Firebase keys are placeholders)
  document.querySelectorAll('[data-demo-role]').forEach((btn) => {
    btn.addEventListener('click', () => {
      showStatus(`Signing in as demo ${btn.dataset.demoRole}…`);
      syncToBackend({ mode: 'demo', role: btn.dataset.demoRole });
    });
  });

  // Live Firebase Google Sign-In
  document.getElementById('googleSignInBtn')?.addEventListener('click', async () => {
    if (cfg.demoMode) {
      showStatus('Paste your Firebase Web App config into config/config.php to activate live Google OAuth popup — or use the Demo buttons below for instant preview.', true);
      return;
    }
    try {
      showStatus('Opening Google Sign-In…');
      const { initializeApp } = await import('https://www.gstatic.com/firebasejs/10.12.2/firebase-app.js');
      const { getAuth, GoogleAuthProvider, signInWithPopup } = await import('https://www.gstatic.com/firebasejs/10.12.2/firebase-auth.js');
      const app = initializeApp(cfg.firebase);
      const auth = getAuth(app);
      const provider = new GoogleAuthProvider();
      provider.setCustomParameters({ prompt: 'select_account' });
      const result = await signInWithPopup(auth, provider);
      const user = result.user;
      const idToken = await user.getIdToken();
      await syncToBackend({
        mode: 'firebase',
        uid: user.uid,
        name: user.displayName || '',
        email: user.email || '',
        photoURL: user.photoURL || '',
        idToken,
      });
    } catch (err) {
      console.error(err);
      showStatus(err?.message || 'Google Sign-In was cancelled or failed.', true);
    }
  });
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
