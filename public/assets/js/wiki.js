/**
 * Wiki INEO — JavaScript principal
 */

'use strict';

// ─── Utilitaires ─────────────────────────────────────────────────────────────

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

async function apiPost(url, data = {}) {
    const fd = data instanceof FormData ? data : (() => {
        const f = new FormData();
        Object.entries(data).forEach(([k, v]) => f.append(k, v));
        return f;
    })();
    if (!fd.has('_csrf')) fd.append('_csrf', csrfToken());
    const r = await fetch(url, {
        method: 'POST',
        body: fd,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
    });
    return r.json();
}

async function apiGet(url) {
    const r = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    return r.json();
}

function showToast(message, type = 'success') {
    const container = document.getElementById('flash-container') || document.body;
    const el = document.createElement('div');
    el.className = `alert alert-${type === 'error' ? 'danger' : type} alert-dismissible fade show shadow-sm`;
    el.innerHTML = `${message} <button type="button" class="btn-close" data-bs-dismiss="alert"></button>`;
    container.prepend(el);
    setTimeout(() => el.classList.remove('show'), 4000);
    setTimeout(() => el.remove(), 4500);
}

// ─── Upload de fichiers ───────────────────────────────────────────────────────

function initUploadForm(formId = 'upload-form') {
    const form = document.getElementById(formId);
    if (!form) return;

    const fileInput   = form.querySelector('[name="file"]');
    const dropZone    = document.getElementById('drop-zone');
    const progressEl  = document.getElementById('upload-progress');
    const progressBar = progressEl?.querySelector('.progress-bar');
    const preview     = document.getElementById('file-preview');
    const fileNameEl  = document.getElementById('file-name');
    const fileSizeEl  = document.getElementById('file-size');

    function showFileInfo(file) {
        if (!preview) return;
        preview.classList.remove('d-none');
        if (fileNameEl) fileNameEl.textContent = file.name;
        if (fileSizeEl) fileSizeEl.textContent = formatBytes(file.size);
    }

    if (fileInput) {
        fileInput.addEventListener('change', () => {
            if (fileInput.files[0]) showFileInfo(fileInput.files[0]);
        });
    }

    if (dropZone) {
        ['dragenter', 'dragover'].forEach(e => {
            dropZone.addEventListener(e, ev => { ev.preventDefault(); dropZone.classList.add('drag-over'); });
        });
        ['dragleave', 'drop'].forEach(e => {
            dropZone.addEventListener(e, ev => { ev.preventDefault(); dropZone.classList.remove('drag-over'); });
        });
        dropZone.addEventListener('drop', ev => {
            ev.preventDefault();
            const file = ev.dataTransfer.files[0];
            if (file && fileInput) {
                const dt = new DataTransfer();
                dt.items.add(file);
                fileInput.files = dt.files;
                showFileInfo(file);
            }
        });
    }

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        const btn = form.querySelector('[id="upload-btn"], [type="submit"]');
        if (btn) { btn.disabled = true; }
        if (progressEl) progressEl.classList.remove('d-none');

        const formData = new FormData(form);
        formData.append('_csrf', csrfToken());

        try {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', '/documents');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

            xhr.upload.addEventListener('progress', ev => {
                if (ev.lengthComputable && progressBar) {
                    const pct = Math.round((ev.loaded / ev.total) * 100);
                    progressBar.style.width = pct + '%';
                }
            });

            xhr.onload = () => {
                try {
                    const data = JSON.parse(xhr.responseText);
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    } else if (data.error) {
                        showToast(data.error, 'error');
                        if (btn) btn.disabled = false;
                        if (progressEl) progressEl.classList.add('d-none');
                    }
                } catch {
                    showToast('Erreur de réponse serveur', 'error');
                }
            };
            xhr.onerror = () => showToast('Erreur réseau', 'error');
            xhr.send(formData);
        } catch (err) {
            showToast(err.message, 'error');
            if (btn) btn.disabled = false;
        }
    });
}

function formatBytes(bytes) {
    const units = ['o', 'Ko', 'Mo', 'Go'];
    let i = 0;
    while (bytes >= 1024 && i < 3) { bytes /= 1024; i++; }
    return Math.round(bytes * 10) / 10 + ' ' + units[i];
}

// ─── Favoris ──────────────────────────────────────────────────────────────────

function initFavorites() {
    document.querySelectorAll('.favorite-btn').forEach(btn => {
        btn.addEventListener('click', async function(e) {
            e.preventDefault();
            e.stopPropagation();
            const docId = this.dataset.docId;
            const data  = await apiPost(`/favorites/${docId}/toggle`);
            if (data.success !== undefined) {
                const icon = this.querySelector('i');
                if (data.favorited) {
                    icon?.classList.replace('bi-star', 'bi-star-fill');
                    this.classList.replace('btn-outline-warning', 'btn-warning');
                } else {
                    icon?.classList.replace('bi-star-fill', 'bi-star');
                    this.classList.replace('btn-warning', 'btn-outline-warning');
                }
            }
        });
    });
}

// ─── Notifications ────────────────────────────────────────────────────────────

async function loadNotifications() {
    try {
        const data = await apiGet('/api/notifications');
        const list  = document.getElementById('notif-list');
        const badge = document.querySelector('.notif-count');

        if (badge) {
            if (data.unread > 0) { badge.textContent = data.unread > 99 ? '99+' : data.unread; badge.style.display = ''; }
            else { badge.style.display = 'none'; }
        }

        if (!list) return;
        if (!data.notifications?.length) {
            list.innerHTML = '<div class="text-center py-3 text-muted small">Aucune notification</div>';
            return;
        }
        list.innerHTML = data.notifications.map(n => `
            <a href="${n.link || '#'}" class="dropdown-item notif-item ${n.is_read ? 'read' : ''} py-2">
                <div class="fw-semibold small">${n.title}</div>
                ${n.message ? `<div class="text-muted" style="font-size:.8rem">${n.message}</div>` : ''}
            </a>
        `).join('');
    } catch {}
}

document.getElementById('notif-btn')?.addEventListener('show.bs.dropdown', loadNotifications);
document.getElementById('mark-all-read')?.addEventListener('click', async () => {
    await apiPost('/api/notifications/read-all');
    loadNotifications();
});

// ─── Recherche instantanée ────────────────────────────────────────────────────

let searchTimeout;
const searchInput = document.getElementById('global-search');
const suggestions = document.getElementById('search-suggestions');

if (searchInput && suggestions) {
    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const q = this.value.trim();
        if (q.length < 2) { suggestions.style.display = 'none'; return; }
        searchTimeout = setTimeout(async () => {
            const data = await apiGet(`/api/search?q=${encodeURIComponent(q)}&limit=8`);
            if (!data.results?.length) { suggestions.style.display = 'none'; return; }
            suggestions.innerHTML = data.results.map(r =>
                `<a class="dropdown-item py-2" href="/documents/${r.id}">
                    <span class="fw-semibold">${r.title}</span>
                    <small class="d-block text-muted">${r.folder_name || ''} &bull; ${(r.file_ext || '').toUpperCase()}</small>
                 </a>`
            ).join('');
            suggestions.style.display = 'block';
        }, 250);
    });
    document.addEventListener('click', e => {
        if (!searchInput.contains(e.target)) suggestions.style.display = 'none';
    });
}

// ─── View toggle (liste / grille) ────────────────────────────────────────────

document.getElementById('view-list')?.addEventListener('click', function() {
    document.getElementById('doc-list-view')?.classList.remove('d-none');
    document.getElementById('doc-grid-view')?.classList.add('d-none');
    this.classList.add('active');
    document.getElementById('view-grid')?.classList.remove('active');
});
document.getElementById('view-grid')?.addEventListener('click', function() {
    document.getElementById('doc-grid-view')?.classList.remove('d-none');
    document.getElementById('doc-list-view')?.classList.add('d-none');
    this.classList.add('active');
    document.getElementById('view-list')?.classList.remove('active');
});

// ─── Initialisation ───────────────────────────────────────────────────────────

document.addEventListener('DOMContentLoaded', () => {
    initUploadForm();
    initFavorites();

    // Charger le compteur de notifications au chargement
    loadNotifications();

    // Supprimer les alertes flash après 5s
    document.querySelectorAll('#flash-container .alert').forEach(el => {
        setTimeout(() => el.classList.remove('show'), 5000);
        setTimeout(() => el.remove(), 5500);
    });

    // Tooltips Bootstrap
    document.querySelectorAll('[title]').forEach(el => {
        if (!el.dataset.bsToggle) new bootstrap.Tooltip(el, { trigger: 'hover' });
    });
});
