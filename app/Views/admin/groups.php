<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0"><i class="bi bi-diagram-3 me-2 text-primary"></i>Groupes</h4>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newGroupModal">
        <i class="bi bi-plus-lg me-1"></i>Nouveau groupe
    </button>
</div>

<div class="row g-3">
    <?php foreach ($groups as $g): ?>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <h6 class="fw-bold mb-1">
                            <?= e($g['name']) ?>
                            <?php if ($g['is_system']): ?>
                            <span class="badge bg-secondary ms-1 small">Système</span>
                            <?php endif; ?>
                        </h6>
                        <p class="text-muted small mb-1"><?= e($g['description'] ?? '') ?></p>
                        <span class="badge bg-light text-dark border"><?= $g['member_count'] ?> membre(s)</span>
                        <?php if ($g['ldap_dn']): ?>
                        <small class="text-muted ms-2"><i class="bi bi-diagram-2"></i> LDAP</small>
                        <?php endif; ?>
                    </div>
                    <?php if (!$g['is_system']): ?>
                    <button class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Modal nouveau groupe -->
<div class="modal fade" id="newGroupModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Nouveau groupe</h5></div>
            <form id="new-group-form">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nom *</label>
                        <input type="text" class="form-control" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <input type="text" class="form-control" name="description">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">DN LDAP (optionnel)</label>
                        <input type="text" class="form-control" name="ldap_dn" placeholder="CN=Groupe,ou=Groups,dc=ineo,dc=local">
                    </div>
                    <div class="border rounded p-3">
                        <label class="form-label fw-semibold">Permissions globales</label>
                        <?php foreach ([
                            ['can_upload','Peut uploader des documents'],
                            ['can_create_folder','Peut créer des dossiers'],
                            ['can_manage_clients','Peut gérer les clients'],
                            ['can_view_audit','Peut voir le journal d\'audit'],
                        ] as [$name, $label]): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="<?= $name ?>" value="1" id="perm_<?= $name ?>">
                            <label class="form-check-label" for="perm_<?= $name ?>"><?= $label ?></label>
                        </div>
                        <?php endforeach; ?>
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
document.getElementById('new-group-form')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const res = await fetch('/admin/groups', { method:'POST', body: new FormData(this), headers:{'X-Requested-With':'XMLHttpRequest'} });
    const data = await res.json();
    if (data.success) location.reload(); else alert(data.error || 'Erreur');
});
</script>
