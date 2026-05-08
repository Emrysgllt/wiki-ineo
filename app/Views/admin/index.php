<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0"><i class="bi bi-shield-lock me-2 text-primary"></i>Administration</h4>
    <small class="text-muted"><?= date('d/m/Y H:i') ?></small>
</div>

<!-- Stats rapides -->
<div class="row g-3 mb-4">
    <?php $cards = [
        ['Utilisateurs actifs', $stats['users'], 'bi-people', 'primary', '/admin/users'],
        ['Documents',           $stats['documents'], 'bi-file-earmark', 'info', '/'],
        ['Clients actifs',      $stats['clients'], 'bi-building', 'success', '/clients'],
        ['Docs obsolètes',      $stats['obsolete'], 'bi-exclamation-triangle', 'warning', '/admin/obsolete'],
        ['En file d\'index',    $stats['pending_index'], 'bi-cpu', 'secondary', '/admin'],
        ['Stockage total',      formatFileSize((int)($stats['total_size']??0)), 'bi-hdd', 'dark', '/admin'],
    ]; ?>
    <?php foreach ($cards as [$label, $value, $icon, $color, $href]): ?>
    <div class="col-6 col-md-4 col-lg-2">
        <a href="<?= $href ?>" class="text-decoration-none">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body text-center py-3">
                    <i class="bi <?= $icon ?> fs-2 text-<?= $color ?> d-block mb-1"></i>
                    <div class="fw-bold"><?= is_string($value) ? $value : number_format($value) ?></div>
                    <small class="text-muted"><?= $label ?></small>
                </div>
            </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-4">
    <!-- Navigation admin -->
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="list-group list-group-flush rounded-3">
                <a href="/admin" class="list-group-item list-group-item-action active">
                    <i class="bi bi-speedometer2 me-2"></i>Tableau de bord
                </a>
                <a href="/admin/users" class="list-group-item list-group-item-action">
                    <i class="bi bi-people me-2"></i>Utilisateurs
                </a>
                <a href="/admin/groups" class="list-group-item list-group-item-action">
                    <i class="bi bi-diagram-3 me-2"></i>Groupes
                </a>
                <a href="/admin/obsolete" class="list-group-item list-group-item-action">
                    <i class="bi bi-exclamation-triangle me-2"></i>Docs obsolètes
                    <?php if ($stats['obsolete'] > 0): ?>
                    <span class="badge bg-warning text-dark float-end"><?= $stats['obsolete'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="/admin/audit" class="list-group-item list-group-item-action">
                    <i class="bi bi-journal-text me-2"></i>Journal d'audit
                </a>
                <a href="/admin/config" class="list-group-item list-group-item-action">
                    <i class="bi bi-gear me-2"></i>Configuration
                </a>
            </div>
        </div>
    </div>

    <!-- Journal d'audit récent -->
    <div class="col-md-9">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent d-flex justify-content-between">
                <h6 class="mb-0 fw-semibold"><i class="bi bi-journal-text me-2"></i>Activité récente</h6>
                <a href="/admin/audit" class="small text-decoration-none">Tout voir</a>
            </div>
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
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentAudit as $log): ?>
                        <tr>
                            <td class="text-muted small"><?= formatDate($log['created_at'], 'd/m H:i') ?></td>
                            <td><small><?= e($log['username'] ?? '—') ?></small></td>
                            <td><code class="small"><?= e($log['action']) ?></code></td>
                            <td class="text-muted small"><?= e($log['entity_name'] ?? '') ?></td>
                            <td>
                                <?php $badges = ['success'=>'bg-success','failure'=>'bg-danger','warning'=>'bg-warning text-dark']; ?>
                                <span class="badge <?= $badges[$log['result']] ?? 'bg-secondary' ?>"><?= $log['result'] ?></span>
                            </td>
                            <td><small class="text-muted"><?= e($log['ip_address'] ?? '') ?></small></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
