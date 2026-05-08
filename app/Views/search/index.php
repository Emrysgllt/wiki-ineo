<div class="row justify-content-center">
    <div class="col-lg-10">
        <h4 class="fw-bold mb-4"><i class="bi bi-search me-2 text-primary"></i>Recherche</h4>

        <!-- Formulaire -->
        <form method="POST" action="/search" class="mb-4">
            <?= csrf_field() ?>
            <div class="input-group input-group-lg shadow-sm">
                <input type="search" class="form-control" name="q"
                       value="<?= e($query ?? '') ?>" placeholder="Rechercher des documents, clients, procédures…"
                       autofocus autocomplete="off">
                <button class="btn btn-primary" type="submit"><i class="bi bi-search me-2"></i>Rechercher</button>
            </div>
            <!-- Filtres -->
            <div class="d-flex flex-wrap gap-2 mt-2 align-items-center">
                <small class="text-muted me-1">Filtrer :</small>
                <?php $type = $filters['type'] ?? 'all'; ?>
                <?php foreach ([['all','Tout'],['documents','Documents'],['clients','Clients'],['procedures','Procédures']] as [$v,$l]): ?>
                <div class="form-check form-check-inline mb-0">
                    <input class="form-check-input" type="radio" name="type" value="<?= $v ?>" id="type-<?= $v ?>"
                           <?= $type === $v ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="type-<?= $v ?>"><?= $l ?></label>
                </div>
                <?php endforeach; ?>
                <select name="ext" class="form-select form-select-sm ms-auto" style="width:auto">
                    <option value="">Tous formats</option>
                    <?php foreach (['pdf','docx','xlsx','pptx','mp4','zip'] as $ext): ?>
                    <option value="<?= $ext ?>" <?= ($filters['ext'] ?? '') === $ext ? 'selected' : '' ?>><?= strtoupper($ext) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </form>

        <?php if (isset($error)): ?>
        <div class="alert alert-warning"><i class="bi bi-info-circle me-2"></i><?= e($error) ?></div>
        <?php endif; ?>

        <?php if (isset($total)): ?>
        <p class="text-muted small mb-3"><?= number_format($total) ?> résultat(s) pour « <?= e($query) ?> »</p>
        <?php endif; ?>

        <?php if (!empty($results)): ?>
        <div class="d-flex flex-column gap-3">
            <?php foreach ($results as $r): ?>
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <?php if ($r['result_type'] === 'document'): ?>
                    <div class="d-flex align-items-start gap-3">
                        <i class="bi <?= iconForExt($r['file_ext'] ?? '') ?> fs-3 flex-shrink-0 mt-1"
                           style="color:<?= colorForExt($r['file_ext'] ?? '') ?>"></i>
                        <div class="flex-grow-1">
                            <a href="/documents/<?= $r['id'] ?>" class="text-decoration-none">
                                <h6 class="mb-1 fw-semibold"><?= e($r['title']) ?></h6>
                            </a>
                            <?php if ($r['snippet']): ?>
                            <p class="text-muted small mb-2"><?= $r['snippet'] ?></p>
                            <?php endif; ?>
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <span class="badge bg-light text-dark border">
                                    <i class="bi bi-folder me-1"></i><?= e($r['folder_name'] ?? 'Racine') ?>
                                </span>
                                <small class="text-muted"><?= formatDate($r['updated_at']) ?></small>
                                <?php if ($r['file_ext']): ?>
                                <span class="badge bg-secondary"><?= strtoupper($r['file_ext']) ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <a href="/documents/<?= $r['id'] ?>/download" class="btn btn-sm btn-outline-primary flex-shrink-0">
                            <i class="bi bi-download"></i>
                        </a>
                    </div>
                    <?php elseif ($r['result_type'] === 'client'): ?>
                    <div class="d-flex align-items-center gap-3">
                        <i class="bi bi-building fs-3 text-success"></i>
                        <div>
                            <a href="/clients/<?= $r['id'] ?>" class="text-decoration-none">
                                <h6 class="mb-0 fw-semibold"><?= e($r['name']) ?></h6>
                            </a>
                            <small class="text-muted"><?= e($r['city'] ?? '') ?> &bull; <?= e($r['code'] ?? '') ?></small>
                        </div>
                        <span class="badge bg-success ms-auto">Client</span>
                    </div>
                    <?php elseif ($r['result_type'] === 'procedure'): ?>
                    <div class="d-flex align-items-center gap-3">
                        <i class="bi bi-list-check fs-3 text-info"></i>
                        <div>
                            <h6 class="mb-0 fw-semibold"><?= e($r['title']) ?></h6>
                            <small class="text-muted">
                                <a href="/clients/<?= $r['client_id'] ?>"><?= e($r['client_name']) ?></a> &bull; <?= e($r['category']) ?>
                            </small>
                        </div>
                        <span class="badge bg-info ms-auto">Procédure</span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Pagination -->
        <?php if (isset($pag) && $pag['pages'] > 1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <?php for ($p = 1; $p <= $pag['pages']; $p++): ?>
                <li class="page-item <?= $p === $pag['page'] ? 'active' : '' ?>">
                    <a class="page-link" href="?q=<?= urlencode($query) ?>&page=<?= $p ?>"><?= $p ?></a>
                </li>
                <?php endfor; ?>
            </ul>
        </nav>
        <?php endif; ?>

        <?php elseif (isset($query) && $query): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-search fs-1 d-block mb-2"></i>
            <p>Aucun résultat pour « <?= e($query) ?> »</p>
            <small>Essayez d'autres termes ou vérifiez l'orthographe</small>
        </div>
        <?php endif; ?>
    </div>
</div>
