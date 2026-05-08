<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><title>500 — Erreur serveur</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"></head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
<div class="text-center">
    <div class="display-1 fw-bold text-danger">500</div>
    <h4>Erreur interne du serveur</h4>
    <p class="text-muted">Une erreur inattendue s'est produite. L'équipe technique a été notifiée.</p>
    <?php if ($debug ?? false): ?>
    <pre class="text-start bg-dark text-light p-3 rounded mt-3 text-sm"><?= htmlspecialchars($e->getMessage() . "\n" . $e->getTraceAsString()) ?></pre>
    <?php endif; ?>
    <a href="/" class="btn btn-primary mt-3">Retour à l'accueil</a>
</div></body></html>
