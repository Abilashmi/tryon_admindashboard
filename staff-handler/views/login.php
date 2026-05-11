<?php
declare(strict_types=1);
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Staff Handler Sign In</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<style>
  :root {
    --brand: #f7c948;
    --brand-2: #c98b00;
    --bg: #f3f0e8;
    --card: #fffdf8;
    --line: rgba(31,27,22,.1);
    --text: #1f1b16;
    --muted: #776c5d;
  }
  * { box-sizing: border-box; }
  body {
    margin: 0;
    min-height: 100vh;
    display: grid;
    place-items: center;
    font-family: 'Manrope', sans-serif;
    background: linear-gradient(180deg, #f7f3ec, var(--bg));
    color: var(--text);
    padding: 24px;
  }
  .card {
    width: 100%;
    max-width: 420px;
    background: rgba(255,253,248,.9);
    border: 1px solid var(--line);
    border-radius: 22px;
    box-shadow: 0 24px 60px rgba(31,27,22,.08);
    padding: 28px;
  }
  .brand {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 22px;
  }
  .brand-icon {
    width: 44px;
    height: 44px;
    border-radius: 14px;
    background: linear-gradient(135deg, var(--brand), var(--brand-2));
    display: grid;
    place-items: center;
    color: #111;
  }
  .brand h1 {
    margin: 0;
    font-size: 1.4rem;
    line-height: 1;
  }
  .brand p {
    margin: 4px 0 0;
    color: var(--muted);
    font-size: .8rem;
  }
  .title { font-size: 1.7rem; margin: 0 0 6px; }
  .subtitle { margin: 0 0 20px; color: var(--muted); font-size: .9rem; }
  .error {
    display: none;
    align-items: center;
    gap: 8px;
    background: rgba(239,68,68,.1);
    color: #b91c1c;
    border: 1px solid rgba(239,68,68,.14);
    border-radius: 14px;
    padding: 12px 14px;
    margin-bottom: 16px;
    font-size: .82rem;
  }
  .field { margin-bottom: 14px; }
  .field label {
    display: block;
    font-size: .7rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: .8px;
    color: var(--muted);
    margin-bottom: 8px;
  }
  .input-wrap { position: relative; }
  .input-wrap i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--muted);
  }
  .input-wrap input {
    width: 100%;
    border: 1px solid var(--line);
    background: #faf8f2;
    border-radius: 14px;
    padding: 13px 14px 13px 40px;
    font-size: .92rem;
    color: var(--text);
  }
  .pw-toggle {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    border: 0;
    background: none;
    color: var(--muted);
    cursor: pointer;
  }
  .btn {
    width: 100%;
    border: 0;
    border-radius: 14px;
    padding: 13px 14px;
    background: linear-gradient(135deg, var(--brand), var(--brand-2));
    color: #111;
    font-weight: 800;
    font-size: .92rem;
    cursor: pointer;
    margin-top: 6px;
  }
  .footer {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 18px;
    font-size: .78rem;
    color: var(--muted);
  }
  .footer a { color: #8c6500; text-decoration: none; font-weight: 700; }
</style>
</head>
<body>
  <div class="card">
    <div class="brand">
      <div class="brand-icon"><i class="fas fa-people-roof"></i></div>
      <div>
        <h1>Staff Handler</h1>
        <p>Staff operations login</p>
      </div>
    </div>

    <h2 class="title">Sign in</h2>
    <p class="subtitle">Use your shared workspace credentials.</p>

    <div id="login-error" class="error"><i class="fas fa-circle-exclamation"></i><span id="login-error-msg">Invalid credentials</span></div>

    <form id="login-form" autocomplete="off">
      <div class="field">
        <label for="email">Username or Email</label>
        <div class="input-wrap">
          <i class="fas fa-user"></i>
          <input type="text" id="email" placeholder="tryon or tryon@tryon.com" required>
        </div>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <div class="input-wrap">
          <i class="fas fa-lock"></i>
          <input type="password" id="password" placeholder="Enter your password" required>
          <button type="button" id="pw-toggle" class="pw-toggle" aria-label="Toggle password visibility" tabindex="-1">
            <i class="fas fa-eye" id="pw-icon"></i>
          </button>
        </div>
      </div>
      <button type="submit" class="btn" id="login-btn">Sign In</button>
    </form>

    <div class="footer">
      <span>TryOn Staff Handler</span>
      <a href="/tryon-dashboard/public/">Main dashboard</a>
    </div>
  </div>

<script>
const BASE = '<?= SH_WEB ?>';

document.getElementById('pw-toggle').addEventListener('click', () => {
  const input = document.getElementById('password');
  const icon = document.getElementById('pw-icon');
  const visible = input.type === 'password';
  input.type = visible ? 'text' : 'password';
  icon.className = visible ? 'fas fa-eye-slash' : 'fas fa-eye';
});

document.getElementById('login-form').addEventListener('submit', async e => {
  e.preventDefault();
  const btn = document.getElementById('login-btn');
  const err = document.getElementById('login-error');
  err.style.display = 'none';
  btn.disabled = true;
  btn.textContent = 'Signing in…';

  try {
    const res = await fetch(BASE + '/api/auth/login', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        email: document.getElementById('email').value,
        password: document.getElementById('password').value,
      }),
    });
    const data = await res.json();
    if (data.success) {
      window.location.href = BASE + '/';
      return;
    }
    document.getElementById('login-error-msg').textContent = data.message || 'Invalid credentials.';
    err.style.display = 'flex';
  } catch {
    document.getElementById('login-error-msg').textContent = 'Connection error. Please try again.';
    err.style.display = 'flex';
  }

  btn.disabled = false;
  btn.textContent = 'Sign In';
});
</script>
</body>
</html>
