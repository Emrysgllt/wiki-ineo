<div class="row g-4">

    <!-- Statistiques rapides -->
    <div class="col-12">
        <div class="row g-3">
            <?php $statCards = [
                ['label'=>'Documents', 'value'=>$stats['total_docs'], 'icon'=>'bi-file-earmark', 'color'=>'primary'],
                ['label'=>'Dossiers',  'value'=>$stats['total_folders'], 'icon'=>'bi-folder', 'color'=>'warning'],
                ['label'=>'Clients',   'value'=>$stats['total_clients'], 'icon'=>'bi-building', 'color'=>'success'],
                ['label'=>'Utilisateurs','value'=>$stats['total_users'], 'icon'=>'bi-people', 'color'=>'info'],
            ]; ?>
            <?php foreach ($statCards as $c): ?>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm">
                    <div class="card-body d-flex align-items-center gap-3">
                        <div class="rounded-3 p-3 bg-<?= $c['color'] ?> bg-opacity-10 text-<?= $c['color'] ?>">
                            <i class="bi <?= $c['icon'] ?> fs-3"></i>
                        </div>
                        <div>
                            <div class="fs-4 fw-bold"><?= number_format($c['value']) ?></div>
                            <div class="text-muted small"><?= $c['label'] ?></div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Favoris -->
    <?php if ($favorites): ?>
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent border-0 pb-0 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-star-fill text-warning me-2"></i>Mes favoris</h6>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    <?php foreach ($favorites as $fav): ?>
                    <div class="col-6 col-md-4 col-lg-2">
                        <a href="/documents/<?= $fav['id'] ?>" class="text-decoration-none">
                            <div class="p-2 border rounded-2 text-center h-100 hover-shadow transition">
                                <i class="bi <?= iconForExt($fav['file_ext'] ?? '') ?> fs-3 d-block mb-1"
                                   style="color:<?= colorForExt($fav['file_ext'] ?? '') ?>"></i>
                                <div class="small fw-semibold text-truncate" title="<?= e($fav['title']) ?>"><?= e($fav['title']) ?></div>
                                <div class="text-muted" style="font-size:0.7rem"><?= e($fav['folder_name'] ?? '') ?></div>
                            </div>
                        </a>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Documents récents -->
    <div class="col-md-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent border-0 pb-0">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-clock-history me-2 text-primary"></i>Récemment modifiés</h6>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php foreach ($recent as $doc): ?>
                    <a href="/documents/<?= $doc['id'] ?>" class="list-group-item list-group-item-action py-2">
                        <div class="d-flex align-items-center gap-3">
                            <i class="bi <?= iconForExt($doc['file_ext'] ?? '') ?> fs-5 flex-shrink-0"
                               style="color:<?= colorForExt($doc['file_ext'] ?? '') ?>"></i>
                            <div class="flex-grow-1 min-width-0">
                                <div class="fw-semibold text-truncate"><?= e($doc['title']) ?></div>
                                <div class="text-muted small"><?= e($doc['folder_name'] ?? 'Racine') ?> &bull; <?= e($doc['author'] ?? '') ?></div>
                            </div>
                            <small class="text-muted flex-shrink-0"><?= timeAgo($doc['updated_at']) ?></small>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Colonne droite -->
    <div class="col-md-4 d-flex flex-column gap-3">

        <!-- Plus consultés -->
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent border-0 pb-0">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-fire me-2 text-danger"></i>Plus consultés</h6>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php foreach (array_slice($popular, 0, 5) as $i => $doc): ?>
                    <a href="/documents/<?= $doc['id'] ?>" class="list-group-item list-group-item-action py-2 d-flex align-items-center gap-2">
                        <span class="badge bg-secondary rounded-pill"><?= $i + 1 ?></span>
                        <span class="flex-grow-1 text-truncate small"><?= e($doc['title']) ?></span>
                        <small class="text-muted"><?= number_format($doc['views']) ?></small>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Widget obsolètes (admin) -->
        <?php if ($obsolete): ?>
        <div class="card border-0 shadow-sm border-start border-warning border-3">
            <div class="card-header bg-transparent border-0 pb-0 d-flex justify-content-between">
                <h6 class="mb-0 fw-semibold text-warning"><i class="bi bi-exclamation-triangle me-2"></i>À mettre à jour</h6>
                <a href="/admin/obsolete" class="small text-decoration-none">Voir tout</a>
            </div>
            <div class="card-body p-0">
                <div class="list-group list-group-flush">
                    <?php foreach (array_slice($obsolete, 0, 5) as $doc): ?>
                    <a href="/documents/<?= $doc['id'] ?>" class="list-group-item list-group-item-action py-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="small text-truncate"><?= e($doc['title']) ?></span>
                            <span class="badge bg-warning text-dark ms-2 flex-shrink-0"><?= $doc['days_old'] ?>j</span>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

    </div><!-- /col-md-4 -->

</div>

<!-- Modal upload rapide -->
<div class="modal fade" id="uploadModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-upload me-2"></i>Déposer un document</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="upload-form" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Titre</label>
                        <input type="text" class="form-control" name="title" placeholder="Nom du document">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Dossier</label>
                        <select class="form-select" name="folder_id">
                            <option value="">— Aucun dossier —</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fichier</label>
                        <div class="drop-zone border-2 border-dashed rounded-3 p-4 text-center" id="drop-zone">
                            <i class="bi bi-cloud-upload fs-1 text-muted d-block mb-2"></i>
                            <p class="mb-2">Glissez-déposez votre fichier ici</p>
                            <input type="file" name="file" id="file-input" class="d-none">
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="document.getElementById('file-input').click()">
                                Choisir un fichier
                            </button>
                        </div>
                        <div id="file-preview" class="mt-2 d-none">
                            <div class="alert alert-info mb-0 d-flex align-items-center gap-2">
                                <i class="bi bi-file-earmark" id="file-icon"></i>
                                <span id="file-name"></span>
                                <small class="ms-auto text-muted" id="file-size"></small>
                            </div>
                        </div>
                    </div>
                    <div class="progress d-none" id="upload-progress">
                        <div class="progress-bar progress-bar-striped progress-bar-animated" style="width:0%"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" class="btn btn-primary" id="upload-btn">
                        <i class="bi bi-upload me-2"></i>Déposer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- FAB Upload -->
<button class="btn btn-primary rounded-circle shadow-lg position-fixed"
        style="bottom:2rem;right:2rem;width:56px;height:56px;z-index:1050"
        data-bs-toggle="modal" data-bs-target="#uploadModal" title="Déposer un document">
    <i class="bi bi-plus-lg fs-4"></i>
</button>
