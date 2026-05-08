<div class="row justify-content-center">
<div class="col-lg-8">
<h4 class="fw-bold mb-4"><i class="bi bi-person-circle me-2 text-primary"></i>Mon profil</h4>

<div class="row g-4">
    <!-- Infos personnelles -->
    <div class="col-md-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent fw-semibold">Informations personnelles</div>
            <div class="card-body">
                <form id="profile-form">
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label">Prénom</label>
                            <input type="text" class="form-control" name="firstname" value="<?= e($user['firstname'] ?? '') ?>">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Nom</label>
                            <input type="text" class="form-control" name="lastname" value="<?= e($user['lastname'] ?? '') ?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Nom d'affichage</label>
                            <input type="text" class="form-control" name="display_name" value="<?= e($user['display_name'] ?? '') ?>">
                        </div>
                    </div>
                    <?php if ($user['auth_type'] === 'local'): ?>
                    <hr>
                    <h6 class="fw-semibold">Changer le mot de passe</h6>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Mot de passe actuel</label>
                            <input type="password" class="form-control" name="current_password" autocomplete="current-password">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Nouveau mot de passe</label>
                            <input type="password" class="form-control" name="new_password" minlength="8" autocomplete="new-password">
                            <div class="form-text">Minimum 8 caractères</div>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="mt-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>Enregistrer
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 2FA -->
    <div class="col-md-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent fw-semibold">
                <i class="bi bi-shield-lock me-2"></i>Authentification 2FA
            </div>
            <div class="card-body">
                <?php if ($user['totp_enabled']): ?>
                <div class="alert alert-success d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-shield-check fs-5"></i>
                    <div>2FA activé et opérationnel</div>
                </div>
                <form id="disable-2fa-form">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Confirmer avec votre mot de passe</label>
                        <input type="password" class="form-control" name="password" required>
                    </div>
                    <button type="submit" class="btn btn-outline-danger btn-sm">
                        <i class="bi bi-shield-x me-1"></i>Désactiver le 2FA
                    </button>
                </form>
                <?php else: ?>
                <p class="text-muted small">
                    Activez l'authentification à deux facteurs pour renforcer la sécurité de votre compte.
                </p>
                <button class="btn btn-success btn-sm mb-3" id="setup-2fa-btn">
                    <i class="bi bi-shield-plus me-1"></i>Activer le 2FA
                </button>
                <div id="qr-container" class="d-none">
                    <div class="mb-2">
                        <canvas id="qr-canvas" class="d-block mx-auto border p-2 rounded"></canvas>
                    </div>
                    <div class="mb-2">
                        <small class="text-muted">Secret : </small>
                        <code id="totp-secret-display" class="small"></code>
                    </div>
                    <form id="enable-2fa-form">
                        <?= csrf_field() ?>
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" name="code" placeholder="Code à 6 chiffres" maxlength="6" pattern="[0-9]{6}" required>
                            <button type="submit" class="btn btn-primary">Confirmer</button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Infos compte -->
        <div class="card border-0 shadow-sm mt-3">
            <div class="card-body">
                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted">Login</dt>
                    <dd class="col-7"><?= e($user['username']) ?></dd>
                    <dt class="col-5 text-muted">Email</dt>
                    <dd class="col-7"><?= e($user['email']) ?></dd>
                    <dt class="col-5 text-muted">Rôle</dt>
                    <dd class="col-7"><span class="badge bg-<?= ['admin'=>'danger','editor'=>'warning','viewer'=>'secondary'][$user['role']] ?>"><?= ucfirst($user['role']) ?></span></dd>
                    <dt class="col-5 text-muted">Auth</dt>
                    <dd class="col-7"><?= strtoupper($user['auth_type']) ?></dd>
                    <dt class="col-5 text-muted">Dernière connexion</dt>
                    <dd class="col-7"><?= $user['last_login'] ? formatDate($user['last_login']) : 'Jamais' ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>
</div>
</div>

<script>
document.getElementById('profile-form')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = await fetch('/profile', { method:'POST', body: new FormData(this), headers:{'X-Requested-With':'XMLHttpRequest'} }).then(r => r.json());
    if (data.success) { showToast('Profil mis à jour', 'success'); }
    else { showToast(data.error || 'Erreur', 'error'); }
});

document.getElementById('setup-2fa-btn')?.addEventListener('click', async function() {
    const data = await fetch('/profile/2fa/setup', { method:'POST', body: new FormData(document.querySelector('#profile-form')), headers:{'X-Requested-With':'XMLHttpRequest'} }).then(r => r.json());
    if (data.secret) {
        document.getElementById('totp-secret-display').textContent = data.secret;
        document.getElementById('qr-container').classList.remove('d-none');
        // QR code minimal via API externe (optionnel — remplacer par lib locale)
        const img = document.createElement('img');
        img.src = `https://api.qrserver.com/v1/create-qr-code/?size=180x180&data=${encodeURIComponent(data.uri)}`;
        img.className = 'd-block mx-auto border p-2 rounded mb-2';
        document.getElementById('qr-container').prepend(img);
        this.style.display = 'none';
    }
});

document.getElementById('enable-2fa-form')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = await fetch('/profile/2fa/enable', { method:'POST', body: new FormData(this), headers:{'X-Requested-With':'XMLHttpRequest'} }).then(r => r.json());
    if (data.success) {
        alert('2FA activé !\n\nCodes de récupération (conservez-les) :\n' + (data.recovery_codes || []).join('\n'));
        location.reload();
    } else { showToast(data.error || 'Code incorrect', 'error'); }
});

document.getElementById('disable-2fa-form')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    if (!confirm('Désactiver le 2FA ?')) return;
    const data = await fetch('/profile/2fa/disable', { method:'POST', body: new FormData(this), headers:{'X-Requested-With':'XMLHttpRequest'} }).then(r => r.json());
    if (data.success) location.reload(); else showToast(data.error || 'Erreur', 'error');
});
</script>
