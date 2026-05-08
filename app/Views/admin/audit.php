<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0"><i class="bi bi-journal-text me-2 text-primary"></i>Journal d'audit</h4>
</div>

<!-- Filtres -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="search" name="user" value="<?= e($filters['userFilter']) ?>" placeholder="Utilisateur" class="form-control form-control-sm" style="width:150px">
            <select name="action" class="form-select form-select-sm" style="width:auto">
                <option value="">Toutes les actions</option>
                <?php foreach ($actions as $a): ?>
                <option value="<?= e($a) ?>" <?= $filters['action'] === $a ? 'selected':'' ?>><?= e($a) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="result" class="form-select form-select-sm" style="width:auto">
                <option value="">Tous résultats</option>
                <option value="success" <?= $filters['result']==='success'?'selected':'' ?>>Succès</option>
                <option value="failure" <?= $filters['result']==='failure'?'selected':'' ?>>Échec</option>
                <option value="warning" <?= $filters['result']==='warning'?'selected':'' ?>>Avertissement</option>
            </select>
            <input type="date" name="date_from" value="<?= e($filters['dateFrom']) ?>" class="form-control form-control-sm" style="width:auto">
            <input type="date" name="date_to" value="<?= e($filters['dateTo']) ?>" class="form-control form-control-sm" style="width:auto">
            <button class="btn btn-primary btn-sm">Filtrer</button>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Date</th>
                    <th>Utilisateur</th>
                    <th>Action</th>
                    <th>Entité</th>
                    <th>Résultat</th>
                    <th>IP</th>
                    <th>Détails</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                <tr>
                    <td class="text-muted small text-nowrap"><?= formatDate($log['created_at']) ?></td>
                    <td><small><?= e($log['username'] ?? '—') ?></small></td>
                    <td><code class="small"><?= e($log['action']) ?></code></td>
                    <td class="small text-muted">
                        <?php if ($log['entity_type']): ?>
                        <span class="badge bg-light text-dark border me-1"><?= e($log['entity_type']) ?></span>
                        <?php endif; ?>
                        <?= e(mb_substr($log['entity_name'] ?? '', 0, 50)) ?>
                    </td>
                    <td>
                        <?php $map = ['success'=>['bg-success','Succès'],'failure'=>['bg-danger','Échec'],'warning'=>['bg-warning text-dark','Attention']]; ?>
                        <?php [$cls,$label] = $map[$log['result']] ?? ['bg-secondary','?']; ?>
                        <span class="badge <?= $cls ?>"><?= $label ?></span>
                    </td>
                    <td><small class="text-muted"><?= e($log['ip_address'] ?? '') ?></small></td>
                    <td>
                        <?php if ($log['message'] || $log['old_values'] || $log['new_values']): ?>
                        <button class="btn btn-link btn-sm p-0 text-decoration-none" data-bs-toggle="popover"
                                data-bs-title="Détails" data-bs-content="<?= e($log['message'] ?? json_encode(['old'=>$log['old_values'],'new'=>$log['new_values']])) ?>"
                                data-bs-trigger="click">
                            <i class="bi bi-info-circle"></i>
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($logs)): ?>
                <tr><td colspan="7" class="text-center py-4 text-muted">Aucun événement</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pag['pages'] > 1): ?>
    <div class="card-footer">
        <nav><ul class="pagination pagination-sm justify-content-center mb-0">
            <?php for ($p = 1; $p <= min($pag['pages'], 20); $p++): ?>
            <li class="page-item <?= $p === $pag['page'] ? 'active':'' ?>">
                <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page'=>$p])) ?>"><?= $p ?></a>
            </li>
            <?php endfor; ?>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>
<script>
// Initialiser les popovers
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-bs-toggle="popover"]').forEach(el => new bootstrap.Popover(el, {html:false}));
});
</script>
