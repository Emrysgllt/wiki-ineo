<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Connexion') ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= asset('css/wiki.css') ?>">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
<div class="card shadow-lg border-0" style="width:420px;max-width:95vw">
    <div class="card-header bg-primary text-white text-center py-4">
        <i class="bi bi-book-half display-4 d-block mb-2"></i>
        <h4 class="mb-0 fw-bold">Wiki INEO</h4>
        <small class="opacity-75">Documentation interne</small>
    </div>
    <div class="card-body p-4">
        <?php if ($expired ?? false): ?>
        <div class="alert alert-warning"><i class="bi bi-clock me-2"></i>Votre session a expiré. Reconnectez-vous.</div>
        <?php endif; ?>
        <?php $err = \Core\Session\SessionManager::getFlash('error'); ?>
        <?php if ($err): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i><?= e($err) ?></div>
        <?php endif; ?>

        <form method="POST" action="/login" id="login-form">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="username">Identifiant</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" class="form-control" id="username" name="username"
                           required autofocus autocomplete="username" placeholder="login ou email">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold" for="password">Mot de passe</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" class="form-control" id="password" name="password"
                           required autocomplete="current-password" placeholder="••••••••">
                    <button class="btn btn-outline-secondary" type="button" id="toggle-pass">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>
            <div class="d-grid mt-4">
                <button type="submit" class="btn btn-primary btn-lg" id="login-btn">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Se connecter
                </button>
            </div>
        </form>
    </div>
    <div class="card-footer text-center text-muted small py-3">
        INEO — Accès restreint aux personnels autorisés
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.getElementById('toggle-pass')?.addEventListener('click', function() {
    const p = document.getElementById('password');
    p.type = p.type === 'password' ? 'text' : 'password';
    this.querySelector('i').className = p.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
});
document.getElementById('login-form')?.addEventListener('submit', function() {
    document.getElementById('login-btn').disabled = true;
    document.getElementById('login-btn').innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Connexion…';
});
</script>
</body>
</html>
