<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>TryOn Support — Sign In</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
  :root {
    --accent:  #facc15;
    --accent2: #ca8a04;
    --bg:      #060608;
    --card:    #0f0f11;
    --border:  rgba(255,255,255,.06);
    --text:    #f4f4f5;
    --muted:   #71717a;
  }

  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

  body {
    font-family: 'Inter','Segoe UI',system-ui,sans-serif;
    background: var(--bg);
    color: var(--text);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
  }

  /* Animated background blobs */
  .bg-blob {
    position: fixed;
    border-radius: 50%;
    filter: blur(80px);
    pointer-events: none;
    animation: float 8s ease-in-out infinite;
  }
  .blob-1 {
    width: 500px; height: 500px;
    background: rgba(250,204,21,.06);
    top: -100px; left: -150px;
    animation-delay: 0s;
  }
  .blob-2 {
    width: 400px; height: 400px;
    background: rgba(202,138,4,.05);
    bottom: -100px; right: -100px;
    animation-delay: -4s;
  }
  .blob-3 {
    width: 300px; height: 300px;
    background: rgba(250,204,21,.03);
    top: 50%; left: 50%;
    transform: translate(-50%,-50%);
    animation-delay: -2s;
  }
  @keyframes float {
    0%,100% { transform: translateY(0) scale(1); }
    50%      { transform: translateY(-20px) scale(1.05); }
  }
  .blob-2 { animation-name: float2; }
  @keyframes float2 {
    0%,100% { transform: translateY(0); }
    50%      { transform: translateY(15px); }
  }
  .blob-3 { animation: float3 10s ease-in-out infinite -2s; }
  @keyframes float3 {
    0%,100% { transform: translate(-50%,-50%) scale(1); }
    50%      { transform: translate(-50%,-50%) scale(1.2); }
  }

  /* Grid dots background */
  body::before {
    content: '';
    position: fixed;
    inset: 0;
    background-image:
      radial-gradient(circle, rgba(255,255,255,.04) 1px, transparent 1px);
    background-size: 32px 32px;
    pointer-events: none;
  }

  /* Login card */
  .login-wrap {
    position: relative;
    z-index: 10;
    width: 100%;
    max-width: 420px;
    padding: 0 20px;
  }

  .login-card {
    background: rgba(15,15,17,.8);
    backdrop-filter: blur(24px);
    border: 1px solid rgba(250,204,21,.12);
    border-radius: 24px;
    padding: 40px 36px;
    box-shadow:
      0 0 0 1px rgba(255,255,255,.03),
      0 40px 80px rgba(0,0,0,.6),
      0 0 60px rgba(250,204,21,.04);
    animation: cardIn .5s cubic-bezier(.2,0,.1,1);
  }
  @keyframes cardIn {
    from { opacity:0; transform:translateY(24px) scale(.97); }
    to   { opacity:1; transform:none; }
  }

  /* Logo */
  .login-logo {
    width: 60px; height: 60px;
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    border-radius: 18px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: #000;
    margin: 0 auto 20px;
    box-shadow: 0 8px 24px rgba(250,204,21,.3);
  }

  .login-title {
    text-align: center;
    font-size: 1.4rem;
    font-weight: 800;
    color: var(--text);
    margin-bottom: 4px;
    letter-spacing: -.3px;
  }
  .login-sub {
    text-align: center;
    font-size: .8rem;
    color: var(--muted);
    margin-bottom: 32px;
  }
  .login-sub span {
    color: var(--accent2);
    font-weight: 600;
  }

  /* Divider */
  .login-divider {
    height: 1px;
    background: var(--border);
    margin: 24px 0;
  }

  /* Form */
  .field-group {
    margin-bottom: 16px;
  }
  .field-label {
    display: block;
    font-size: .72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .7px;
    color: var(--muted);
    margin-bottom: 8px;
  }
  .field-input-wrap {
    position: relative;
  }
  .field-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--muted);
    font-size: .85rem;
    pointer-events: none;
    transition: color .2s;
  }
  .field-input {
    width: 100%;
    background: rgba(255,255,255,.04);
    border: 1px solid rgba(255,255,255,.08);
    color: var(--text);
    border-radius: 12px;
    padding: 12px 14px 12px 40px;
    font-size: .88rem;
    outline: none;
    transition: border-color .2s, box-shadow .2s, background .2s;
    font-family: inherit;
  }
  .field-input::placeholder { color: var(--muted); }
  .field-input:focus {
    border-color: rgba(250,204,21,.5);
    background: rgba(250,204,21,.03);
    box-shadow: 0 0 0 3px rgba(250,204,21,.08);
  }
  .field-input:focus + .field-icon,
  .field-input-wrap:focus-within .field-icon { color: var(--accent2); }
  /* Reorder icon after input in DOM via absolute positioning — already done */

  /* Password toggle */
  .pw-toggle {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: var(--muted);
    cursor: pointer;
    font-size: .82rem;
    padding: 0;
    transition: color .2s;
  }
  .pw-toggle:hover { color: var(--accent2); }

  /* Submit button */
  .btn-login {
    width: 100%;
    background: linear-gradient(135deg, var(--accent), var(--accent2));
    color: #000;
    border: none;
    border-radius: 12px;
    padding: 13px;
    font-size: .9rem;
    font-weight: 800;
    cursor: pointer;
    transition: all .2s;
    letter-spacing: .2px;
    margin-top: 8px;
    box-shadow: 0 4px 20px rgba(250,204,21,.25);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    font-family: inherit;
  }
  .btn-login:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 8px 30px rgba(250,204,21,.4);
  }
  .btn-login:disabled { opacity: .6; cursor: default; transform: none; }

  /* Error message */
  .login-error {
    background: rgba(239,68,68,.1);
    border: 1px solid rgba(239,68,68,.2);
    border-radius: 10px;
    padding: 10px 14px;
    font-size: .8rem;
    color: #fca5a5;
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 16px;
    animation: shake .4s ease;
  }
  @keyframes shake {
    0%,100% { transform: translateX(0); }
    20%,60%  { transform: translateX(-6px); }
    40%,80%  { transform: translateX(6px); }
  }

  /* Footer */
  .login-footer {
    text-align: center;
    font-size: .72rem;
    color: var(--muted);
    margin-top: 24px;
  }
  .login-footer a { color: var(--accent2); text-decoration: none; }
  .login-footer a:hover { text-decoration: underline; }

  /* Spinner */
  @keyframes spin { to { transform: rotate(360deg); } }
  .spin { animation: spin .7s linear infinite; display: inline-block; }
</style>
</head>
<body>

<div class="bg-blob blob-1"></div>
<div class="bg-blob blob-2"></div>
<div class="bg-blob blob-3"></div>

<div class="login-wrap">
  <div class="login-card">

    <div class="login-logo">
      <i class="fas fa-ticket-alt"></i>
    </div>
    <div class="login-title">TryOn Support</div>
    <div class="login-sub">Ticket Handler Dashboard &middot; <span>Admin Access</span></div>

    <div class="login-divider"></div>

    <div id="login-error" style="display:none" class="login-error">
      <i class="fas fa-circle-exclamation"></i>
      <span id="login-error-msg">Invalid credentials</span>
    </div>

    <form id="login-form" autocomplete="off">
      <div class="field-group">
        <label class="field-label" for="email">Email Address</label>
        <div class="field-input-wrap">
          <input type="email" id="email" class="field-input" placeholder="admin@tryon.com" required autocomplete="email">
          <i class="fas fa-envelope field-icon"></i>
        </div>
      </div>

      <div class="field-group">
        <label class="field-label" for="password">Password</label>
        <div class="field-input-wrap">
          <input type="password" id="password" class="field-input" placeholder="Enter your password" required autocomplete="current-password">
          <i class="fas fa-lock field-icon"></i>
          <button type="button" class="pw-toggle" id="pw-toggle" tabindex="-1">
            <i class="fas fa-eye" id="pw-icon"></i>
          </button>
        </div>
      </div>

      <button type="submit" class="btn-login" id="login-btn">
        <i class="fas fa-arrow-right-to-bracket"></i>
        Sign In to Dashboard
      </button>
    </form>

    <div class="login-footer">
      <p>TryOn Ticket Handler &copy; <?= date('Y') ?></p>
      <p class="mt-1">
        <a href="/tryon-dashboard/public/">← Back to LevelUp Dashboard</a>
      </p>
    </div>

  </div>
</div>

<script>
const BASE = '<?= TH_WEB ?>';

// Password visibility toggle
document.getElementById('pw-toggle').addEventListener('click', () => {
  const inp  = document.getElementById('password');
  const icon = document.getElementById('pw-icon');
  const show = inp.type === 'password';
  inp.type        = show ? 'text' : 'password';
  icon.className  = show ? 'fas fa-eye-slash' : 'fas fa-eye';
});

// Login form
document.getElementById('login-form').addEventListener('submit', async e => {
  e.preventDefault();
  const btn = document.getElementById('login-btn');
  const err = document.getElementById('login-error');
  err.style.display = 'none';
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-circle-notch spin"></i> Signing in…';

  try {
    const res = await fetch(BASE + '/api/auth/login', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        email:    document.getElementById('email').value,
        password: document.getElementById('password').value,
      }),
    });
    const data = await res.json();
    if (data.success) {
      btn.innerHTML = '<i class="fas fa-check"></i> Success!';
      setTimeout(() => { window.location.href = BASE + '/'; }, 300);
    } else {
      document.getElementById('login-error-msg').textContent = data.message || 'Invalid credentials.';
      err.style.display = 'flex';
      btn.disabled = false;
      btn.innerHTML = '<i class="fas fa-arrow-right-to-bracket"></i> Sign In to Dashboard';
    }
  } catch {
    document.getElementById('login-error-msg').textContent = 'Connection error. Please try again.';
    err.style.display = 'flex';
    btn.disabled = false;
    btn.innerHTML = '<i class="fas fa-arrow-right-to-bracket"></i> Sign In to Dashboard';
  }
});
</script>
</body>
</html>
