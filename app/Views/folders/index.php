<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0"><i class="bi bi-folder me-2 text-warning"></i>Dossiers</h4>
    <?php if (\Core\Auth\Authenticator::isAdmin()): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newRootFolderModal">
        <i class="bi bi-folder-plus me-1"></i>Nouveau dossier racine
    </button>
    <?php endif; ?>
</div>
<div class="row g-3">
    <?php foreach ($folders as $folder): ?>
    <div class="col-sm-6 col-md-4 col-lg-3">
        <a href="/folders/<?= $folder['id'] ?>" class="text-decoration-none">
            <div class="card border-0 shadow-sm hover-lift h-100">
                <div class="card-body d-flex align-items-center gap-3">
                    <div class="rounded-3 p-3" style="background:<?= e($folder['color']) ?>22">
                        <i class="bi bi-<?= e($folder['icon']) ?> fs-3" style="color:<?= e($folder['color']) ?>"></i>
                    </div>
                    <div>
                        <div class="fw-semibold"><?= e($folder['name']) ?></div>
                        <small class="text-muted">
                            <?php if ($folder['child_count']): ?><?= $folder['child_count'] ?> dossier(s) &bull; <?php endif; ?>
                            <?= $folder['doc_count'] ?> doc(s)
                        </small>
                    </div>
                </div>
            </div>
        </a>
    </div>
    <?php endforeach; ?>
    <?php if (empty($folders)): ?>
    <div class="col-12 text-center py-5 text-muted">
        <i class="bi bi-folder2-open fs-1 d-block mb-2"></i>Aucun dossier créé
    </div>
    <?php endif; ?>
</div>

<?php if (\Core\Auth\Authenticator::isAdmin()): ?>
<div class="modal fade" id="newRootFolderModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Nouveau dossier racine</h5></div>
            <form id="root-folder-form">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label">Nom *</label>
                        <input type="text" class="form-control" name="name" required></div>
                    <div class="row g-2">
                        <div class="col-8"><label class="form-label">Icône Bootstrap</label>
                            <input type="text" class="form-control" name="icon" value="folder"></div>
                        <div class="col-4"><label class="form-label">Couleur</label>
                            <input type="color" class="form-control form-control-color" name="color" value="#4A90D9"></div>
                    </div>
                    <div class="mb-3 mt-3"><label class="form-label">Template</label>
                        <select class="form-select" name="template_id">
                            <option value="">Aucun</option>
                            <option value="1">Dossier Client Standard</option>
                        </select>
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
document.getElementById('root-folder-form')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const res = await fetch('/folders', { method:'POST', body: new FormData(this), headers:{'X-Requested-With':'XMLHttpRequest'} });
    const data = await res.json();
    if (data.redirect) location.href = data.redirect; else alert(data.error || 'Erreur');
});
</script>
<?php endif; ?>
