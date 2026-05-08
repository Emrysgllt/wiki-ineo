<?php $v = $currentVersion; ?>
<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="/">Accueil</a></li>
        <?php if ($doc['folder_id']): ?>
        <li class="breadcrumb-item"><a href="/folders/<?= $doc['folder_id'] ?>"><?= e($doc['folder_name'] ?? 'Dossier') ?></a></li>
        <?php endif; ?>
        <li class="breadcrumb-item active"><?= e($doc['title']) ?></li>
    </ol>
</nav>

<div class="row g-4">
    <!-- Colonne principale -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent d-flex align-items-center gap-3 py-3">
                <?php if ($v): ?>
                <i class="bi <?= iconForExt($v['file_ext'] ?? '') ?> fs-2 flex-shrink-0"
                   style="color:<?= colorForExt($v['file_ext'] ?? '') ?>"></i>
                <?php endif; ?>
                <div class="flex-grow-1">
                    <h4 class="mb-0 fw-bold"><?= e($doc['title']) ?></h4>
                    <?php if ($doc['description']): ?>
                    <p class="text-muted mb-0 mt-1"><?= e($doc['description']) ?></p>
                    <?php endif; ?>
                </div>
                <!-- Bouton favori -->
                <button class="btn <?= $isFavorite ? 'btn-warning' : 'btn-outline-warning' ?> btn-sm favorite-btn"
                        data-doc-id="<?= $doc['id'] ?>" title="<?= $isFavorite ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>">
                    <i class="bi <?= $isFavorite ? 'bi-star-fill' : 'bi-star' ?>"></i>
                </button>
            </div>

            <?php if ($v && in_array($v['file_ext'], ['pdf'])): ?>
            <!-- Prévisualisation PDF -->
            <div class="ratio" style="--bs-aspect-ratio:75%">
                <iframe src="/documents/<?= $doc['id'] ?>/preview" class="w-100 border-0" title="Prévisualisation PDF"></iframe>
            </div>
            <?php elseif ($v && in_array($v['file_ext'], ['png','jpg','jpeg','gif','svg','webp'])): ?>
            <div class="card-img-bottom p-3 text-center bg-light">
                <img src="/documents/<?= $doc['id'] ?>/preview" class="img-fluid rounded" style="max-height:500px"
                     alt="<?= e($doc['title']) ?>">
            </div>
            <?php elseif ($v && in_array($v['file_ext'], ['mp4','webm'])): ?>
            <div class="p-3">
                <video controls class="w-100 rounded">
                    <source src="/documents/<?= $doc['id'] ?>/preview" type="<?= e($v['mime_type']) ?>">
                </video>
            </div>
            <?php endif; ?>

            <div class="card-footer bg-transparent d-flex flex-wrap gap-2 align-items-center">
                <?php if ($v): ?>
                <a href="/documents/<?= $doc['id'] ?>/download" class="btn btn-primary btn-sm">
                    <i class="bi bi-download me-1"></i>Télécharger
                    <span class="badge bg-white text-primary ms-1"><?= formatFileSize($v['file_size']) ?></span>
                </a>
                <?php endif; ?>
                <?php if ($canWrite): ?>
                <button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#updateModal">
                    <i class="bi bi-pencil me-1"></i>Modifier
                </button>
                <?php endif; ?>
                <?php if ($canDelete): ?>
                <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteModal">
                    <i class="bi bi-trash me-1"></i>Supprimer
                </button>
                <?php endif; ?>
                <span class="ms-auto text-muted small">
                    <i class="bi bi-eye me-1"></i><?= number_format($doc['views']) ?> vue(s) &bull;
                    <i class="bi bi-download me-1"></i><?= number_format($doc['downloads']) ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Panneau latéral -->
    <div class="col-lg-4 d-flex flex-column gap-3">
        <!-- Informations -->
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h6 class="fw-semibold mb-3">Informations</h6>
                <dl class="row mb-0 small">
                    <dt class="col-5 text-muted">Version</dt>
                    <dd class="col-7">v<?= $doc['current_version'] ?></dd>
                    <?php if ($v): ?>
                    <dt class="col-5 text-muted">Format</dt>
                    <dd class="col-7"><?= strtoupper($v['file_ext']) ?></dd>
                    <dt class="col-5 text-muted">Taille</dt>
                    <dd class="col-7"><?= formatFileSize($v['file_size']) ?></dd>
                    <?php endif; ?>
                    <dt class="col-5 text-muted">Modifié</dt>
                    <dd class="col-7"><?= formatDate($doc['updated_at']) ?></dd>
                    <?php if ($doc['expires_at']): ?>
                    <dt class="col-5 text-muted">Expire</dt>
                    <dd class="col-7 <?= strtotime($doc['expires_at']) < time() ? 'text-danger fw-bold' : '' ?>">
                        <?= formatDate($doc['expires_at'], 'd/m/Y') ?>
                    </dd>
                    <?php endif; ?>
                    <?php if ($doc['tags']): ?>
                    <dt class="col-5 text-muted">Tags</dt>
                    <dd class="col-7">
                        <?php foreach (json_decode($doc['tags'], true) ?? [] as $tag): ?>
                        <span class="badge bg-secondary me-1"><?= e(trim($tag)) ?></span>
                        <?php endforeach; ?>
                    </dd>
                    <?php endif; ?>
                </dl>
            </div>
        </div>

        <!-- Historique des versions -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent border-0 py-2">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-clock-history me-2"></i>Versions</h6>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php foreach ($versions as $ver): ?>
                    <div class="list-group-item py-2">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <span class="badge <?= $ver['version'] == $doc['current_version'] ? 'bg-primary' : 'bg-secondary' ?> me-2">v<?= $ver['version'] ?></span>
                                <small class="text-muted"><?= e($ver['author'] ?? 'Inconnu') ?></small>
                            </div>
                            <div class="d-flex gap-1">
                                <a href="/documents/<?= $doc['id'] ?>/download?version=<?= $ver['version'] ?>"
                                   class="btn btn-sm btn-outline-secondary py-0 px-1" title="Télécharger v<?= $ver['version'] ?>">
                                    <i class="bi bi-download"></i>
                                </a>
                            </div>
                        </div>
                        <?php if ($ver['changelog']): ?>
                        <div class="small text-muted mt-1"><?= e($ver['changelog']) ?></div>
                        <?php endif; ?>
                        <div class="text-muted" style="font-size:0.7rem"><?= formatDate($ver['created_at']) ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal suppression -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header"><h6 class="modal-title text-danger">Supprimer le document</h6></div>
            <div class="modal-body">Confirmer la suppression de <strong><?= e($doc['title']) ?></strong> ?</div>
            <div class="modal-footer">
                <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Annuler</button>
                <form method="POST" action="/documents/<?= $doc['id'] ?>/delete">
                    <?= csrf_field() ?>
                    <button class="btn btn-danger btn-sm">Supprimer</button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal mise à jour -->
<?php if ($canWrite): ?>
<div class="modal fade" id="updateModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Mettre à jour le document</h5></div>
            <form method="POST" action="/documents/<?= $doc['id'] ?>" enctype="multipart/form-data" id="update-doc-form">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Titre</label>
                        <input type="text" class="form-control" name="title" value="<?= e($doc['title']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="description" rows="2"><?= e($doc['description'] ?? '') ?></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nouveau fichier (optionnel)</label>
                        <input type="file" class="form-control" name="file">
                    </div>
                    <div class="mb-3" id="changelog-field" style="display:none">
                        <label class="form-label">Note de version</label>
                        <input type="text" class="form-control" name="changelog" placeholder="Résumé des changements">
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.querySelector('[name="file"]')?.addEventListener('change', function() {
    document.getElementById('changelog-field').style.display = this.files.length ? 'block' : 'none';
});
</script>
<?php endif; ?>
