<?php require __DIR__ . '/partials.php'; ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>OTP Verification</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .otp-input { letter-spacing: .5rem; text-align: center; font-size: 1.5rem; }
    </style>
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h1 class="h4 mb-2">Verify OTP</h1>
                    <div class="text-muted small mb-3">
                        Enter the 6-digit code sent to your email.
                    </div>

                    <?= view_flash($flash ?? null) ?>

                    <form method="post" action="otp" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= view_e($csrf_token ?? '') ?>">
                        <div class="mb-3">
                            <input name="otp_code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" class="form-control otp-input" required placeholder="______" autofocus>
                        </div>
                        <button class="btn btn-primary w-100" type="submit">Verify</button>
                    </form>

                    <div class="mt-3 small d-flex justify-content-between align-items-center">
                        <div>
                            Expires in <span id="timer">05:00</span>
                        </div>
                        <form method="post" action="resend-otp" class="m-0">
                            <input type="hidden" name="csrf_token" value="<?= view_e($csrf_token ?? '') ?>">
                            <button class="btn btn-link p-0" type="submit" id="resendBtn" disabled>Resend OTP</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let remaining = <?= (int)($remaining_seconds ?? 0) ?>;
const timerEl = document.getElementById('timer');
const resendBtn = document.getElementById('resendBtn');

function fmt(s){
  const m = Math.floor(s/60);
  const r = s % 60;
  return String(m).padStart(2,'0') + ':' + String(r).padStart(2,'0');
}

function tick(){
  if(remaining <= 0){
    timerEl.textContent = '00:00';
    resendBtn.disabled = false;
    return;
  }
  timerEl.textContent = fmt(remaining);
  remaining -= 1;
  setTimeout(tick, 1000);
}

timerEl.textContent = fmt(remaining);
if(remaining <= 0) resendBtn.disabled = false;
tick();
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

