<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="/">Accueil</a></li>
        <li class="breadcrumb-item"><a href="/folders">Dossiers</a></li>
        <?php foreach ($breadcrumb as $crumb): ?>
            <?php if ($crumb['id'] === $folder['id']): ?>
            <li class="breadcrumb-item active"><?= e($crumb['name']) ?></li>
            <?php else: ?>
            <li class="breadcrumb-item"><a href="/folders/<?= $crumb['id'] ?>"><?= e($crumb['name']) ?></a></li>
            <?php endif; ?>
        <?php endforeach; ?>
    </ol>
</nav>

<div class="d-flex align-items-center gap-3 mb-4">
    <div class="rounded-3 p-3 d-flex" style="background:<?= e($folder['color']) ?>22">
        <i class="bi bi-<?= e($folder['icon']) ?> fs-2" style="color:<?= e($folder['color']) ?>"></i>
    </div>
    <div class="flex-grow-1">
        <h3 class="mb-0 fw-bold"><?= e($folder['name']) ?></h3>
        <?php if ($folder['description']): ?>
        <p class="text-muted mb-0"><?= e($folder['description']) ?></p>
        <?php endif; ?>
    </div>
    <?php if ($client): ?>
    <a href="/clients/<?= $client['id'] ?>" class="btn btn-outline-primary btn-sm">
        <i class="bi bi-building me-1"></i>Fiche client
    </a>
    <?php endif; ?>
    <?php if ($canWrite): ?>
    <div class="dropdown">
        <button class="btn btn-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown">
            <i class="bi bi-plus-lg me-1"></i>Nouveau
        </button>
        <ul class="dropdown-menu">
            <li>
                <button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#uploadModal">
                    <i class="bi bi-upload me-2"></i>Déposer un document
                </button>
            </li>
            <li>
                <button class="dropdown-item" data-bs-toggle="modal" data-bs-target="#newFolderModal">
                    <i class="bi bi-folder-plus me-2"></i>Créer un sous-dossier
                </button>
            </li>
        </ul>
    </div>
    <?php endif; ?>
</div>

<!-- Sous-dossiers -->
<?php if ($children): ?>
<div class="mb-4">
    <h6 class="text-muted fw-semibold mb-2 small text-uppercase">Sous-dossiers (<?= count($children) ?>)</h6>
    <div class="row g-2">
        <?php foreach ($children as $child): ?>
        <div class="col-6 col-md-4 col-lg-3">
            <a href="/folders/<?= $child['id'] ?>" class="text-decoration-none">
                <div class="card border-0 shadow-sm hover-lift h-100">
                    <div class="card-body d-flex align-items-center gap-2 py-2">
                        <i class="bi bi-<?= e($child['icon']) ?> fs-5 flex-shrink-0" style="color:<?= e($child['color']) ?>"></i>
                        <div class="min-width-0">
                            <div class="fw-semibold text-truncate"><?= e($child['name']) ?></div>
                            <small class="text-muted">
                                <?php if ($child['child_count']): ?><?= $child['child_count'] ?> dossier(s) &bull; <?php endif; ?>
                                <?= $child['doc_count'] ?> doc(s)
                            </small>
                        </div>
                    </div>
                </div>
            </a>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Documents -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-semibold">Documents (<?= count($documents) ?>)</h6>
        <div class="d-flex gap-2 align-items-center">
            <input type="search" class="form-control form-control-sm" id="doc-filter" placeholder="Filtrer..." style="width:180px">
            <div class="btn-group btn-group-sm">
                <button class="btn btn-outline-secondary active" id="view-list" title="Liste"><i class="bi bi-list-ul"></i></button>
                <button class="btn btn-outline-secondary" id="view-grid" title="Grille"><i class="bi bi-grid"></i></button>
            </div>
        </div>
    </div>
    <div class="card-body p-0" id="doc-container">
        <?php if (empty($documents)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-folder2-open fs-1 d-block mb-2"></i>
            Aucun document dans ce dossier
        </div>
        <?php else: ?>
        <div class="table-responsive" id="doc-list-view">
            <table class="table table-hover mb-0" id="docs-table">
                <thead class="table-light">
                    <tr>
                        <th>Document</th>
                        <th class="d-none d-md-table-cell">Taille</th>
                        <th class="d-none d-lg-table-cell">Auteur</th>
                        <th class="d-none d-md-table-cell">Modifié</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($documents as $doc): ?>
                    <tr class="doc-row">
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <?php if ($doc['is_pinned']): ?>
                                <i class="bi bi-pin-fill text-warning flex-shrink-0" title="Épinglé"></i>
                                <?php endif; ?>
                                <i class="bi <?= iconForExt($doc['file_ext'] ?? '') ?> flex-shrink-0"
                                   style="color:<?= colorForExt($doc['file_ext'] ?? '') ?>"></i>
                                <a href="/documents/<?= $doc['id'] ?>" class="text-decoration-none fw-semibold doc-title">
                                    <?= e($doc['title']) ?>
                                </a>
                            </div>
                            <?php if ($doc['description']): ?>
                            <div class="small text-muted ms-4"><?= e(mb_substr($doc['description'], 0, 80)) ?>…</div>
                            <?php endif; ?>
                        </td>
                        <td class="d-none d-md-table-cell text-muted small align-middle">
                            <?= $doc['file_size'] ? formatFileSize($doc['file_size']) : '—' ?>
                        </td>
                        <td class="d-none d-lg-table-cell text-muted small align-middle"><?= e($doc['author'] ?? '') ?></td>
                        <td class="d-none d-md-table-cell text-muted small align-middle" title="<?= formatDate($doc['updated_at']) ?>">
                            <?= timeAgo($doc['updated_at']) ?>
                        </td>
                        <td class="align-middle">
                            <div class="d-flex gap-1">
                                <a href="/documents/<?= $doc['id'] ?>/download" class="btn btn-sm btn-outline-primary py-0 px-1" title="Télécharger">
                                    <i class="bi bi-download"></i>
                                </a>
                                <button class="btn btn-sm btn-outline-warning py-0 px-1 favorite-btn"
                                        data-doc-id="<?= $doc['id'] ?>" title="Favori">
                                    <i class="bi bi-star"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal nouveau dossier -->
<?php if ($canWrite): ?>
<div class="modal fade" id="newFolderModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Nouveau sous-dossier</h5></div>
            <form id="new-folder-form">
                <?= csrf_field() ?>
                <input type="hidden" name="parent_id" value="<?= $folder['id'] ?>">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Nom du dossier *</label>
                        <input type="text" class="form-control" name="name" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <input type="text" class="form-control" name="description">
                    </div>
                    <div class="row g-2">
                        <div class="col-8">
                            <label class="form-label">Icône Bootstrap</label>
                            <input type="text" class="form-control" name="icon" value="folder" placeholder="folder">
                        </div>
                        <div class="col-4">
                            <label class="form-label">Couleur</label>
                            <input type="color" class="form-control form-control-color" name="color" value="#4A90D9">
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
<?php endif; ?>

<!-- Modal upload -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Déposer un document</h5></div>
            <form id="upload-form" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="folder_id" value="<?= $folder['id'] ?>">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Titre</label>
                        <input type="text" class="form-control" name="title" placeholder="Nom affiché">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fichier *</label>
                        <input type="file" class="form-control" name="file" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tags (séparés par virgule)</label>
                        <input type="text" class="form-control" name="tags" placeholder="tag1, tag2">
                    </div>
                    <div class="progress d-none" id="upload-progress">
                        <div class="progress-bar progress-bar-striped progress-bar-animated" style="width:0%"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button class="btn btn-primary" id="upload-btn"><i class="bi bi-upload me-1"></i>Déposer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Filtre local sur les documents
document.getElementById('doc-filter')?.addEventListener('input', function() {
    const q = this.value.toLowerCase();
    document.querySelectorAll('.doc-row').forEach(row => {
        const title = row.querySelector('.doc-title')?.textContent.toLowerCase() || '';
        row.style.display = title.includes(q) ? '' : 'none';
    });
});
// Soumission nouveau dossier
document.getElementById('new-folder-form')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const res = await fetch('/folders', { method: 'POST', body: new FormData(this), headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    const data = await res.json();
    if (data.redirect) window.location.href = data.redirect;
    else alert(data.error || 'Erreur');
});
</script>
