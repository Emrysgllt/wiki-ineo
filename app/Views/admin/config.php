<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0"><i class="bi bi-gear me-2 text-primary"></i>Configuration</h4>
</div>

<form method="POST" action="/admin/config">
    <?= csrf_field() ?>
    <div class="row g-4">
        <?php foreach ($configs as $group => $items): ?>
        <div class="col-md-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-transparent fw-semibold text-capitalize">
                    <?= match($group) {
                        'ldap'     => '<i class="bi bi-diagram-2 me-2"></i>LDAP / Active Directory',
                        'smtp'     => '<i class="bi bi-envelope me-2"></i>Messagerie SMTP',
                        'security' => '<i class="bi bi-shield me-2"></i>Sécurité',
                        default    => '<i class="bi bi-sliders me-2"></i>Général',
                    } ?>
                </div>
                <div class="card-body">
                    <?php foreach ($items as $cfg): ?>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold" for="cfg_<?= e($cfg['key']) ?>">
                            <?= e(str_replace('_', ' ', ucfirst(str_replace("{$group}_", '', $cfg['key'])))) ?>
                        </label>
                        <?php if ($cfg['type'] === 'boolean'): ?>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch"
                                   name="<?= e($cfg['key']) ?>" id="cfg_<?= e($cfg['key']) ?>"
                                   <?= $cfg['value'] ? 'checked' : '' ?> value="1">
                        </div>
                        <?php elseif ($cfg['key'] === 'ldap_bind_pass' || $cfg['key'] === 'smtp_pass'): ?>
                        <input type="password" class="form-control form-control-sm"
                               name="<?= e($cfg['key']) ?>" id="cfg_<?= e($cfg['key']) ?>"
                               value="<?= e($cfg['value'] ?? '') ?>" autocomplete="new-password">
                        <?php else: ?>
                        <input type="<?= $cfg['type'] === 'integer' ? 'number' : 'text' ?>"
                               class="form-control form-control-sm"
                               name="<?= e($cfg['key']) ?>" id="cfg_<?= e($cfg['key']) ?>"
                               value="<?= e($cfg['value'] ?? '') ?>">
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <div class="mt-4 d-flex justify-content-end">
        <button type="submit" class="btn btn-primary px-5">
            <i class="bi bi-save me-2"></i>Enregistrer la configuration
        </button>
    </div>
</form>
