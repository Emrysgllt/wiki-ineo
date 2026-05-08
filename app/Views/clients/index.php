<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0"><i class="bi bi-building me-2 text-success"></i>Clients</h4>
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#newClientModal">
        <i class="bi bi-plus-lg me-1"></i>Nouveau client
    </button>
</div>

<!-- Filtres -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
            <input type="search" class="form-control form-control-sm" name="q" value="<?= e($q) ?>"
                   placeholder="Rechercher…" style="max-width:250px">
            <select class="form-select form-select-sm" name="status" style="width:auto">
                <option value="all" <?= $status==='all' ? 'selected':'' ?>>Tous</option>
                <option value="active" <?= $status==='active' ? 'selected':'' ?>>Actifs</option>
                <option value="inactive" <?= $status==='inactive' ? 'selected':'' ?>>Inactifs</option>
                <option value="prospect" <?= $status==='prospect' ? 'selected':'' ?>>Prospects</option>
            </select>
            <button class="btn btn-primary btn-sm">Filtrer</button>
            <?php if ($q || $status !== 'active'): ?>
            <a href="/clients" class="btn btn-outline-secondary btn-sm">Réinitialiser</a>
            <?php endif; ?>
        </form>
    </div>
</div>

<!-- Tableau -->
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th>Client</th>
                    <th class="d-none d-md-table-cell">Code</th>
                    <th class="d-none d-lg-table-cell">Ville</th>
                    <th class="d-none d-md-table-cell">Contrat</th>
                    <th class="d-none d-lg-table-cell">SLA</th>
                    <th>Docs</th>
                    <th>Statut</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($clients as $c): ?>
                <tr>
                    <td>
                        <a href="/clients/<?= $c['id'] ?>" class="text-decoration-none fw-semibold">
                            <?= e($c['name']) ?>
                        </a>
                        <div class="small text-muted"><?= $c['contact_count'] ?> contact(s)</div>
                    </td>
                    <td class="d-none d-md-table-cell"><code><?= e($c['code'] ?? '—') ?></code></td>
                    <td class="d-none d-lg-table-cell text-muted"><?= e($c['city'] ?? '—') ?></td>
                    <td class="d-none d-md-table-cell text-muted small">
                        <?php if ($c['contract_end']): ?>
                            <?php $expired = strtotime($c['contract_end']) < time(); ?>
                            <span class="<?= $expired ? 'text-danger' : '' ?>">
                                <?= formatDate($c['contract_end'], 'd/m/Y') ?>
                                <?php if ($expired): ?><i class="bi bi-exclamation-circle ms-1"></i><?php endif; ?>
                            </span>
                        <?php else: ?>—<?php endif; ?>
                    </td>
                    <td class="d-none d-lg-table-cell">
                        <span class="badge bg-<?= ['standard'=>'secondary','premium'=>'warning','enterprise'=>'danger'][$c['sla_level']] ?? 'secondary' ?>">
                            <?= ucfirst($c['sla_level']) ?>
                        </span>
                    </td>
                    <td><span class="badge bg-light text-dark border"><?= $c['doc_count'] ?></span></td>
                    <td>
                        <span class="badge bg-<?= ['active'=>'success','inactive'=>'secondary','prospect'=>'info'][$c['status']] ?? 'secondary' ?>">
                            <?= ['active'=>'Actif','inactive'=>'Inactif','prospect'=>'Prospect'][$c['status']] ?? $c['status'] ?>
                        </span>
                    </td>
                    <td>
                        <a href="/clients/<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary py-0">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($clients)): ?>
                <tr><td colspan="8" class="text-center py-4 text-muted">Aucun client trouvé</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($pag['pages'] > 1): ?>
    <div class="card-footer">
        <nav><ul class="pagination pagination-sm justify-content-center mb-0">
            <?php for ($p = 1; $p <= $pag['pages']; $p++): ?>
            <li class="page-item <?= $p === $pag['page'] ? 'active':'' ?>">
                <a class="page-link" href="?q=<?= urlencode($q) ?>&status=<?= $status ?>&page=<?= $p ?>"><?= $p ?></a>
            </li>
            <?php endfor; ?>
        </ul></nav>
    </div>
    <?php endif; ?>
</div>

<!-- Modal nouveau client -->
<div class="modal fade" id="newClientModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Nouveau client</h5></div>
            <form id="new-client-form">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Nom du client *</label>
                            <input type="text" class="form-control" name="name" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Code interne</label>
                            <input type="text" class="form-control" name="code" placeholder="CLI001">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Adresse</label>
                            <input type="text" class="form-control" name="address">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Ville</label>
                            <input type="text" class="form-control" name="city">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Code postal</label>
                            <input type="text" class="form-control" name="postal_code">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Réf. contrat</label>
                            <input type="text" class="form-control" name="contract_ref">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Début contrat</label>
                            <input type="date" class="form-control" name="contract_start">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Fin contrat</label>
                            <input type="date" class="form-control" name="contract_end">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Niveau SLA</label>
                            <select class="form-select" name="sla_level">
                                <option value="standard">Standard</option>
                                <option value="premium">Premium</option>
                                <option value="enterprise">Enterprise</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button class="btn btn-success">Créer le client</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.getElementById('new-client-form')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const res = await fetch('/clients', { method:'POST', body: new FormData(this), headers: {'X-Requested-With':'XMLHttpRequest'} });
    const data = await res.json();
    if (data.redirect) window.location.href = data.redirect;
    else if (data.error) alert(data.error);
});
</script>
