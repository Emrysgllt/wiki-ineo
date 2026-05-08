<!-- Breadcrumb -->
<nav aria-label="breadcrumb" class="mb-3">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="/clients">Clients</a></li>
        <li class="breadcrumb-item active"><?= e($client['name']) ?></li>
    </ol>
</nav>

<div class="d-flex align-items-center gap-3 mb-4">
    <div class="rounded-3 p-3 bg-success bg-opacity-10">
        <i class="bi bi-building fs-2 text-success"></i>
    </div>
    <div class="flex-grow-1">
        <h3 class="mb-0 fw-bold"><?= e($client['name']) ?></h3>
        <div class="d-flex gap-2 mt-1">
            <?php if ($client['code']): ?>
            <code class="small text-muted"><?= e($client['code']) ?></code>
            <?php endif; ?>
            <span class="badge bg-<?= ['active'=>'success','inactive'=>'secondary','prospect'=>'info'][$client['status']] ?>">
                <?= ['active'=>'Actif','inactive'=>'Inactif','prospect'=>'Prospect'][$client['status']] ?>
            </span>
            <span class="badge bg-<?= ['standard'=>'secondary','premium'=>'warning','enterprise'=>'danger'][$client['sla_level']] ?>">
                SLA <?= ucfirst($client['sla_level']) ?>
            </span>
        </div>
    </div>
    <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#editClientModal">
        <i class="bi bi-pencil me-1"></i>Modifier
    </button>
</div>

<div class="row g-4">
    <!-- Infos client -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-transparent fw-semibold">Informations</div>
            <div class="card-body">
                <dl class="row small mb-0">
                    <?php if ($client['address']): ?>
                    <dt class="col-5 text-muted">Adresse</dt>
                    <dd class="col-7"><?= e($client['address']) ?>, <?= e($client['postal_code'] ?? '') ?> <?= e($client['city'] ?? '') ?></dd>
                    <?php endif; ?>
                    <?php if ($client['website']): ?>
                    <dt class="col-5 text-muted">Site web</dt>
                    <dd class="col-7"><a href="<?= e($client['website']) ?>" target="_blank"><?= e($client['website']) ?></a></dd>
                    <?php endif; ?>
                    <?php if ($client['contract_ref']): ?>
                    <dt class="col-5 text-muted">Contrat</dt>
                    <dd class="col-7"><?= e($client['contract_ref']) ?></dd>
                    <?php endif; ?>
                    <?php if ($client['contract_start']): ?>
                    <dt class="col-5 text-muted">Début</dt>
                    <dd class="col-7"><?= formatDate($client['contract_start'], 'd/m/Y') ?></dd>
                    <?php endif; ?>
                    <?php if ($client['contract_end']): ?>
                    <dt class="col-5 text-muted">Fin</dt>
                    <dd class="col-7 <?= strtotime($client['contract_end']) < time() ? 'text-danger fw-bold' : '' ?>">
                        <?= formatDate($client['contract_end'], 'd/m/Y') ?>
                    </dd>
                    <?php endif; ?>
                </dl>
                <?php if ($client['notes']): ?>
                <hr><div class="small text-muted"><?= nl2br(e($client['notes'])) ?></div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Liens rapides -->
        <div class="card border-0 shadow-sm">
            <div class="card-body d-flex flex-column gap-2">
                <?php if ($client['folder_id']): ?>
                <a href="/folders/<?= $client['folder_id'] ?>" class="btn btn-outline-warning btn-sm">
                    <i class="bi bi-folder me-2"></i>Dossier documentaire
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Contacts -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-people me-2"></i>Contacts (<?= count($contacts) ?>)</span>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addContactModal">
                    <i class="bi bi-plus"></i>
                </button>
            </div>
            <div class="card-body p-0">
                <?php foreach ($contacts as $c): ?>
                <div class="p-3 border-bottom">
                    <div class="d-flex align-items-start gap-2">
                        <div class="flex-grow-1">
                            <div class="fw-semibold">
                                <?= e($c['firstname']) ?> <?= e($c['lastname']) ?>
                                <?php if ($c['is_primary']): ?><i class="bi bi-star-fill text-warning small ms-1" title="Contact principal"></i><?php endif; ?>
                                <?php if ($c['is_technical']): ?><i class="bi bi-tools text-info small ms-1" title="Contact technique"></i><?php endif; ?>
                            </div>
                            <?php if ($c['role']): ?><div class="small text-muted"><?= e($c['role']) ?></div><?php endif; ?>
                            <?php if ($c['email']): ?><a href="mailto:<?= e($c['email']) ?>" class="small d-block"><?= e($c['email']) ?></a><?php endif; ?>
                            <?php if ($c['phone']): ?><a href="tel:<?= e($c['phone']) ?>" class="small text-muted"><?= e($c['phone']) ?></a><?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($contacts)): ?>
                <div class="text-center py-4 text-muted small">Aucun contact</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Procédures -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-list-check me-2"></i>Procédures site (<?= count($procedures) ?>)</span>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#addProcModal">
                    <i class="bi bi-plus"></i>
                </button>
            </div>
            <div class="card-body p-0">
                <?php
                $catColors = ['network'=>'primary','server'=>'info','application'=>'success','security'=>'danger','backup'=>'warning','monitoring'=>'secondary','other'=>'dark'];
                $catLabels = ['network'=>'Réseau','server'=>'Serveurs','application'=>'Applications','security'=>'Sécurité','backup'=>'Backup','monitoring'=>'Monitoring','other'=>'Autre'];
                ?>
                <?php foreach ($procedures as $p): ?>
                <div class="p-3 border-bottom">
                    <div class="d-flex align-items-start gap-2">
                        <span class="badge bg-<?= $catColors[$p['category']] ?? 'secondary' ?> mt-1"><?= $catLabels[$p['category']] ?? $p['category'] ?></span>
                        <div>
                            <button class="btn btn-link btn-sm p-0 text-start text-decoration-none fw-semibold"
                                    data-bs-toggle="collapse" data-bs-target="#proc-<?= $p['id'] ?>">
                                <?= e($p['title']) ?>
                            </button>
                            <div class="collapse" id="proc-<?= $p['id'] ?>">
                                <div class="small mt-2 text-muted procedure-content"><?= nl2br(e($p['content'])) ?></div>
                                <small class="text-muted">Modifié par <?= e($p['author'] ?? '?') ?></small>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if (empty($procedures)): ?>
                <div class="text-center py-4 text-muted small">Aucune procédure</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Documents liés -->
    <?php if ($documents): ?>
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent fw-semibold">
                <i class="bi bi-file-earmark me-2"></i>Documents récents
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover mb-0">
                    <tbody>
                        <?php foreach ($documents as $doc): ?>
                        <tr>
                            <td>
                                <i class="bi <?= iconForExt($doc['file_ext'] ?? '') ?> me-2" style="color:<?= colorForExt($doc['file_ext'] ?? '') ?>"></i>
                                <a href="/documents/<?= $doc['id'] ?>" class="text-decoration-none"><?= e($doc['title']) ?></a>
                            </td>
                            <td class="text-muted small"><?= formatFileSize($doc['file_size']) ?></td>
                            <td class="text-muted small"><?= timeAgo($doc['updated_at']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Modal ajout contact -->
<div class="modal fade" id="addContactModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Ajouter un contact</h5></div>
            <form id="add-contact-form">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="row g-2">
                        <div class="col-6"><label class="form-label">Prénom</label>
                            <input type="text" class="form-control" name="firstname" required></div>
                        <div class="col-6"><label class="form-label">Nom</label>
                            <input type="text" class="form-control" name="lastname" required></div>
                        <div class="col-12"><label class="form-label">Fonction</label>
                            <input type="text" class="form-control" name="role"></div>
                        <div class="col-12"><label class="form-label">Email</label>
                            <input type="email" class="form-control" name="email"></div>
                        <div class="col-6"><label class="form-label">Téléphone</label>
                            <input type="text" class="form-control" name="phone"></div>
                        <div class="col-6"><label class="form-label">Mobile</label>
                            <input type="text" class="form-control" name="mobile"></div>
                        <div class="col-6">
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="is_primary" value="1" id="is_primary">
                                <label class="form-check-label" for="is_primary">Contact principal</label>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="is_technical" value="1" id="is_technical">
                                <label class="form-check-label" for="is_technical">Contact technique</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button class="btn btn-primary">Ajouter</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal ajout procédure -->
<div class="modal fade" id="addProcModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Nouvelle procédure site</h5></div>
            <form id="add-proc-form">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="row g-2">
                        <div class="col-8"><label class="form-label">Titre *</label>
                            <input type="text" class="form-control" name="title" required></div>
                        <div class="col-4"><label class="form-label">Catégorie</label>
                            <select class="form-select" name="category">
                                <?php foreach ($catLabels as $v => $l): ?><option value="<?= $v ?>"><?= $l ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12"><label class="form-label">Contenu *</label>
                            <textarea class="form-control" name="content" rows="8" required placeholder="Décrire la procédure étape par étape…"></textarea>
                        </div>
                        <div class="col-4"><label class="form-label">Priorité (1=haute, 5=basse)</label>
                            <input type="number" class="form-control" name="priority" value="3" min="1" max="5"></div>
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
const clientId = <?= $client['id'] ?>;
document.getElementById('add-contact-form')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = await fetch(`/clients/${clientId}/contacts`, { method:'POST', body: new FormData(this), headers:{'X-Requested-With':'XMLHttpRequest'} }).then(r => r.json());
    if (data.success) location.reload(); else showToast(data.error || 'Erreur', 'error');
});
document.getElementById('add-proc-form')?.addEventListener('submit', async function(e) {
    e.preventDefault();
    const data = await fetch(`/clients/${clientId}/procedures`, { method:'POST', body: new FormData(this), headers:{'X-Requested-With':'XMLHttpRequest'} }).then(r => r.json());
    if (data.success) location.reload(); else showToast(data.error || 'Erreur', 'error');
});
</script>
