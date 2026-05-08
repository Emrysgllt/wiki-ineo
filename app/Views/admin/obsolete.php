<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0"><i class="bi bi-exclamation-triangle me-2 text-warning"></i>Documents obsolètes</h4>
    <span class="badge bg-warning text-dark fs-6"><?= $pag['total'] ?> document(s) — plus de <?= $days ?> jours</span>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Document</th>
                    <th>Dossier</th>
                    <th>Auteur</th>
                    <th>Dernière MAJ</th>
                    <th>Ancienneté</th>
                    <th>Vues</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($docs as $doc): ?>
                <tr>
                    <td>
                        <a href="/documents/<?= $doc['id'] ?>" class="fw-semibold text-decoration-none">
                            <?= e($doc['title']) ?>
                        </a>
                        <?php if ($doc['file_ext']): ?>
                        <span class="badge bg-light text-dark border ms-1 small"><?= strtoupper($doc['file_ext']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-muted small"><?= e($doc['folder_name'] ?? '—') ?></td>
                    <td class="text-muted small"><?= e($doc['author'] ?? '—') ?></td>
                    <td class="text-muted small"><?= formatDate($doc['updated_at'], 'd/m/Y') ?></td>
                    <td>
                        <span class="badge <?= $doc['days_old'] > 730 ? 'bg-danger' : 'bg-warning text-dark' ?>">
                            <?= $doc['days_old'] ?> jours
                        </span>
                    </td>
                    <td class="text-muted small"><?= number_format($doc['views']) ?></td>
                    <td>
                        <a href="/documents/<?= $doc['id'] ?>" class="btn btn-sm btn-outline-primary py-0 px-2">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($docs)): ?>
                <tr><td colspan="7" class="text-center py-4 text-muted">
                    <i class="bi bi-check-circle text-success fs-3 d-block mb-1"></i>
                    Aucun document obsolète !
                </td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pag['pages'] > 1): ?>
    <div class="card-footer">
        <nav><ul class="pagination pagination-sm justify-content-center mb-0">
            <?php for ($p = 1; $p <= $pag['pages']; $p++): ?>
            <li class="page-item <?= $p === $pag['page'] ? 'active':'' ?>">
                <a class="page-link" href="?page=<?= $p ?>"><?= $p ?></a>
            </li>
            <?php endfor; ?>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>
