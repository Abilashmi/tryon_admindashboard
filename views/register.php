<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register — Gamified Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="/tryon-dashboard/public/assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-body d-flex align-items-center justify-content-center min-vh-100">

<div class="auth-card p-5" style="width:100%;max-width:440px;">
  <div class="text-center mb-4">
    <div class="auth-logo mb-3"><i class="fas fa-rocket fa-2x"></i></div>
    <h2 class="fw-bold">Start Your Journey</h2>
    <p class="text-muted small">Create your account and begin earning XP</p>
  </div>

  <div id="error-msg" class="alert alert-danger d-none"></div>

  <form id="register-form">
    <div class="mb-3">
      <label class="form-label small fw-semibold">Username</label>
      <input type="text" id="username" class="form-control form-control-lg" placeholder="HeroName" required minlength="3">
    </div>
    <div class="mb-3">
      <label class="form-label small fw-semibold">Email</label>
      <input type="email" id="email" class="form-control form-control-lg" placeholder="you@example.com" required>
    </div>
    <div class="mb-4">
      <label class="form-label small fw-semibold">Password</label>
      <input type="password" id="password" class="form-control form-control-lg" placeholder="Min. 8 characters" required minlength="8">
    </div>
    <button type="submit" class="btn btn-primary-gd w-100 btn-lg fw-bold">
      <span id="btn-text">Create Account</span>
      <span id="btn-spinner" class="spinner-border spinner-border-sm d-none ms-2"></span>
    </button>
  </form>

  <p class="text-center mt-4 text-muted small">
    Already have an account? <a href="/tryon-dashboard/public/" class="text-accent fw-semibold">Sign In</a>
  </p>
</div>

<script>
document.getElementById('register-form').addEventListener('submit', async e => {
  e.preventDefault();
  const btn = document.getElementById('btn-text');
  const spin = document.getElementById('btn-spinner');
  const err = document.getElementById('error-msg');
  btn.textContent = 'Creating…';
  spin.classList.remove('d-none');
  err.classList.add('d-none');

  const res = await fetch('/tryon-dashboard/public/api/auth/register', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({
      username: document.getElementById('username').value,
      email: document.getElementById('email').value,
      password: document.getElementById('password').value
    })
  });
  const data = await res.json();
  if (data.success) {
    window.location.href = '/tryon-dashboard/public/';
  } else {
    err.textContent = data.message || 'Registration failed.';
    err.classList.remove('d-none');
    btn.textContent = 'Create Account';
    spin.classList.add('d-none');
  }
});
</script>
</body>
</html>
