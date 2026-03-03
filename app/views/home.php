<?php require __DIR__ . '/partials.php'; ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Home</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary">
    <div class="container">
        <a class="navbar-brand" href="home">Web App</a>
        <div class="ms-auto d-flex align-items-center gap-3">
            <span class="navbar-text text-white">
                <?= view_e($fullname ?? 'User') ?>
            </span>
            <form method="post" action="logout" class="m-0">
                <input type="hidden" name="csrf_token" value="<?= view_e($csrf_token ?? '') ?>">
                <button class="btn btn-outline-light btn-sm" type="submit">Logout</button>
            </form>
        </div>
    </div>
</nav>

<div class="container py-5">
    <div class="card shadow-sm">
        <div class="card-body p-4">
            <h1 class="h4 mb-2">Welcome <?= view_e($fullname ?? 'User') ?></h1>
            <p class="text-muted mb-0">You are successfully logged in.</p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

