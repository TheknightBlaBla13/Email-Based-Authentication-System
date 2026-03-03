<?php require __DIR__ . '/partials.php'; ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h4 mb-3">Create account</h1>
                    <?= view_flash($flash ?? null) ?>

                    <form method="post" action="register" id="registerForm" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= view_e($csrf_token ?? '') ?>">

                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input name="fullname" class="form-control" required minlength="3" autocomplete="name">
                            <div class="form-text">Use your real name.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input name="email" type="email" class="form-control" required autocomplete="email">
                        </div>

                        <div class="mb-2">
                            <label class="form-label">Password</label>
                            <input name="password" type="password" class="form-control" required minlength="8" autocomplete="new-password" id="passwordInput">
                        </div>

                        <div class="mb-3">
                            <div class="small text-muted">Password strength: <span id="pwStrength">—</span></div>
                        </div>

                        <button class="btn btn-primary w-100" type="submit">Register</button>
                    </form>

                    <div class="mt-3 small">
                        Already have an account? <a href="login">Login</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
const pw = document.getElementById('passwordInput');
const out = document.getElementById('pwStrength');
function strength(v){
  let s = 0;
  if(v.length >= 8) s++;
  if(/[A-Z]/.test(v)) s++;
  if(/[0-9]/.test(v)) s++;
  if(/[^A-Za-z0-9]/.test(v)) s++;
  if(s <= 1) return ['Weak','text-danger'];
  if(s === 2) return ['Fair','text-warning'];
  if(s === 3) return ['Good','text-success'];
  return ['Strong','text-success'];
}
pw.addEventListener('input', () => {
  const [label, cls] = strength(pw.value);
  out.textContent = label;
  out.className = cls;
});
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

