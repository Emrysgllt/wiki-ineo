<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Vérification 2FA') ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= asset('css/wiki.css') ?>">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
<div class="card shadow-lg border-0" style="width:400px;max-width:95vw">
    <div class="card-header bg-primary text-white text-center py-4">
        <i class="bi bi-shield-lock display-4 d-block mb-2"></i>
        <h5 class="mb-0">Vérification en deux étapes</h5>
    </div>
    <div class="card-body p-4">
        <?php $err = \Core\Session\SessionManager::getFlash('error'); ?>
        <?php if ($err): ?>
        <div class="alert alert-danger"><?= e($err) ?></div>
        <?php endif; ?>
        <p class="text-muted text-center mb-4">
            Ouvrez votre application d'authentification et saisissez le code à 6 chiffres.
        </p>
        <form method="POST" action="/login/2fa">
            <?= csrf_field() ?>
            <div class="mb-3">
                <input type="text" class="form-control form-control-lg text-center letter-spacing-3 fw-bold"
                       name="code" id="totp-code" maxlength="8" pattern="[0-9A-Z\-]+"
                       autocomplete="one-time-code" autofocus placeholder="000000" required>
                <div class="form-text text-center">Code TOTP (6 chiffres) ou code de récupération</div>
            </div>
            <div class="d-grid">
                <button type="submit" class="btn btn-primary btn-lg">
                    <i class="bi bi-check-circle me-2"></i>Vérifier
                </button>
            </div>
        </form>
        <div class="text-center mt-3">
            <a href="/logout" class="text-muted small">Annuler et se déconnecter</a>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Auto-format code TOTP (suppression espaces)
document.getElementById('totp-code')?.addEventListener('input', function() {
    this.value = this.value.replace(/[^0-9A-Z\-]/gi, '').toUpperCase();
});
</script>
</body>
</html>
