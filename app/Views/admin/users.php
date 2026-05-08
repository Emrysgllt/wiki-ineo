<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0"><i class="bi bi-people me-2 text-primary"></i>Gestion des utilisateurs</h4>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newUserModal">
        <i class="bi bi-person-plus me-1"></i>Nouvel utilisateur
    </button>
</div>

<!-- Filtre -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex gap-2">
            <input type="search" class="form-control form-control-sm" name="q" value="<?= e($q) ?>" placeholder="Nom, login, email…" style="max-width:300px">
            <button class="btn btn-primary btn-sm">Rechercher</button>
        </form>
    </div>
</div>

<!-- Tableau -->
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Utilisateur</th>
                    <th>Email</th>
                    <th class="d-none d-md-table-cell">Auth</th>
                    <th class="d-none d-md-table-cell">Rôle</th>
                    <th class="d-none d-lg-table-cell">Groupes</th>
                    <th class="d-none d-md-table-cell">2FA</th>
                    <th class="d-none d-lg-table-cell">Dernière connexion</th>
                    <th>Statut</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td>
                        <div class="fw-semibold"><?= e($u['display_name'] ?? $u['username']) ?></div>
                        <small class="text-muted"><?= e($u['username']) ?></small>
                    </td>
                    <td class="small"><?= e($u['email']) ?></td>
                    <td class="d-none d-md-table-cell">
                        <span class="badge bg-<?= $u['auth_type']==='ldap' ? 'info' : 'secondary' ?>">
                            <?= strtoupper($u['auth_type']) ?>
                        </span>
                    </td>
                    <td class="d-none d-md-table-cell">
                        <span class="badge bg-<?= ['admin'=>'danger','editor'=>'warning text-dark','viewer'=>'light text-dark border'][$u['role']] ?? 'secondary' ?>">
                            <?= ucfirst($u['role']) ?>
                        </span>
                    </td>
                    <td class="d-none d-lg-table-cell small text-muted"><?= e($u['group_names'] ?? '—') ?></td>
                    <td class="d-none d-md-table-cell">
                        <?php if ($u['totp_enabled']): ?>
                        <i class="bi bi-shield-check text-success" title="2FA activé"></i>
                        <?php else: ?>
                        <i class="bi bi-shield text-muted" title="2FA inactif"></i>
                        <?php endif; ?>
                    </td>
                    <td class="d-none d-lg-table-cell text-muted small">
                        <?= $u['last_login'] ? timeAgo($u['last_login']) : 'Jamais' ?>
                    </td>
                    <td>
                        <span class="badge bg-<?= $u['is_active'] ? 'success':'secondary' ?>">
                            <?= $u['is_active'] ? 'Actif':'Inactif' ?>
                        </span>
                    </td>
                    <td>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="dropdown">
                                <i class="bi bi-three-dots"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><button class="dropdown-item edit-user-btn" data-user='<?= htmlspecialchars(json_encode($u), ENT_QUOTES) ?>'>
                                    <i class="bi bi-pencil me-2"></i>Modifier
                                </button></li>
                                <li><button class="dropdown-item text-danger delete-user-btn" data-id="<?= $u['id'] ?>" data-name="<?= e($u['username']) ?>">
                                    <i class="bi bi-trash me-2"></i>Désactiver
                                </button></li>
                            </ul>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal nouvel utilisateur -->
<div class="modal fade" id="newUserModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Nouvel utilisateur</h5></div>
            <form id="new-user-form">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Login *</label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email *</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Prénom</label>
                            <input type="text" class="form-control" name="firstname">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nom</label>
                            <input type="text" class="form-control" name="lastname">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Mot de passe *</label>
                            <input type="password" class="form-control" name="password" required minlength="8">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Type d'authentification</label>
                            <select class="form-select" name="auth_type">
                                <option value="local">Local</option>
                                <option value="ldap">LDAP/AD</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Rôle</label>
                            <select class="form-select" name="role">
                                <option value="viewer">Lecteur</option>
                                <option value="editor">Éditeur</option>
                                <option value="admin">Administrateur</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Groupes</label>
                            <div class="d-flex flex-column gap-1">
                                <?php foreach ($groups as $g): ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="group_ids[]"
                                           value="<?= $g['id'] ?>" id="grp-new-<?= $g['id'] ?>">
                                    <label class="form-check-label" for="grp-new-<?= $g['id'] ?>"><?= e($g['name']) ?></label>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button class="btn btn-primary">Créer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.getElementById('new-user-form')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const res = await fetch('/admin/users', { method:'POST', body: new FormData(this), headers:{'X-Requested-With':'XMLHttpRequest'} });
    const data = await res.json();
    if (data.success) location.reload();
    else alert(data.error || 'Erreur');
});
document.querySelectorAll('.delete-user-btn').forEach(btn => {
    btn.addEventListener('click', async function() {
        if (!confirm('Désactiver ' + this.dataset.name + ' ?')) return;
        const fd = new FormData(); fd.append('_csrf', document.querySelector('[name=_csrf]').value);
        const res = await fetch('/admin/users/' + this.dataset.id + '/delete', { method:'POST', body: fd, headers:{'X-Requested-With':'XMLHttpRequest'} });
        const data = await res.json();
        if (data.success) location.reload(); else alert(data.error);
    });
});
</script>
