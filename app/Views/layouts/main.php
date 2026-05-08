<!DOCTYPE html>
<html lang="fr" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Wiki INEO') ?></title>
    <meta name="csrf-token" content="<?= e(csrf()) ?>">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= asset('css/wiki.css') ?>">
</head>
<body>
<?php $currentUser = \Core\Auth\Authenticator::user(); ?>

<!-- Topbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top shadow-sm">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="/">
            <i class="bi bi-book-half me-2"></i>Wiki INEO
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMain">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMain">
            <!-- Recherche rapide -->
            <form class="d-flex mx-auto" style="width:400px" action="/search" method="POST">
                <?= csrf_field() ?>
                <div class="input-group">
                    <input class="form-control" type="search" name="q" placeholder="Rechercher..." id="global-search" autocomplete="off">
                    <button class="btn btn-light" type="submit"><i class="bi bi-search"></i></button>
                </div>
                <div id="search-suggestions" class="dropdown-menu show position-absolute" style="display:none!important;top:100%;width:400px"></div>
            </form>
            <!-- Navigation -->
            <ul class="navbar-nav ms-auto align-items-center gap-1">
                <li class="nav-item"><a class="nav-link" href="/"><i class="bi bi-house me-1"></i>Accueil</a></li>
                <li class="nav-item"><a class="nav-link" href="/folders"><i class="bi bi-folder me-1"></i>Dossiers</a></li>
                <li class="nav-item"><a class="nav-link" href="/clients"><i class="bi bi-building me-1"></i>Clients</a></li>
                <?php if ($currentUser && $currentUser['role'] === 'admin'): ?>
                <li class="nav-item"><a class="nav-link" href="/admin"><i class="bi bi-shield-lock me-1"></i>Admin</a></li>
                <?php endif; ?>
                <!-- Notifications -->
                <li class="nav-item dropdown">
                    <a class="nav-link position-relative" href="#" data-bs-toggle="dropdown" id="notif-btn">
                        <i class="bi bi-bell fs-5"></i>
                        <span class="badge bg-danger position-absolute top-0 start-100 translate-middle rounded-pill notif-count" style="display:none"></span>
                    </a>
                    <div class="dropdown-menu dropdown-menu-end shadow" style="width:340px;max-height:400px;overflow-y:auto" id="notif-panel">
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                            <strong>Notifications</strong>
                            <button class="btn btn-sm btn-link p-0 text-decoration-none" id="mark-all-read">Tout lire</button>
                        </div>
                        <div id="notif-list"><div class="text-center py-3 text-muted small">Chargement…</div></div>
                    </div>
                </li>
                <!-- Profil -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
                        <div class="avatar-circle bg-light text-primary fw-bold small">
                            <?= e(mb_strtoupper(mb_substr($currentUser['display_name'] ?? $currentUser['username'] ?? 'U', 0, 1))) ?>
                        </div>
                        <span class="d-none d-lg-inline"><?= e($currentUser['display_name'] ?? $currentUser['username'] ?? '') ?></span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="/profile"><i class="bi bi-person me-2"></i>Mon profil</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item text-danger" href="/logout"><i class="bi bi-box-arrow-right me-2"></i>Déconnexion</a></li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Flash messages -->
<div class="container-fluid px-4 mt-3" id="flash-container">
    <?php foreach (['success','error','info'] as $type): ?>
        <?php $msg = \Core\Session\SessionManager::getFlash($type); ?>
        <?php if ($msg): ?>
        <div class="alert alert-<?= $type === 'error' ? 'danger' : $type ?> alert-dismissible fade show" role="alert">
            <?= e($msg) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

<!-- Contenu principal -->
<main class="container-fluid px-4 py-3">
    <?= $content ?>
</main>

<footer class="border-top mt-auto py-3 bg-light">
    <div class="container-fluid px-4 d-flex justify-content-between align-items-center">
        <small class="text-muted">Wiki INEO &copy; <?= date('Y') ?></small>
        <small class="text-muted"><?= e($currentUser['display_name'] ?? '') ?> &mdash; <?= e($currentUser['role'] ?? '') ?></small>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('js/wiki.js') ?>"></script>
</body>
</html>
