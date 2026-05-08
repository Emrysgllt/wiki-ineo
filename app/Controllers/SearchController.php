<?php

namespace App\Controllers;

use Core\Auth\Authenticator;

class SearchController extends BaseController
{
    public function index(): void
    {
        $this->requireAuth();
        $this->render('search.index', ['title' => 'Recherche — Wiki INEO', 'results' => [], 'query' => '']);
    }

    public function search(): void
    {
        $this->requireAuth();
        $user  = Authenticator::user();
        $q     = sanitizeInput($this->input('q', ''), 200);
        $type  = $this->input('type', 'all');
        $ext   = $this->input('ext', '');
        $page  = max(1, $this->inputInt('page', 1));
        $limit = 20;
        $cfg   = require ROOT . '/config/app.php';
        $minLen = $cfg['fulltext_min_word'];

        if (mb_strlen($q) < $minLen) {
            $this->render('search.index', [
                'title'   => 'Recherche — Wiki INEO',
                'results' => [],
                'query'   => $q,
                'error'   => "Saisissez au moins $minLen caractères",
            ]);
            return;
        }

        $results  = [];
        $total    = 0;

        if ($type === 'all' || $type === 'documents') {
            [$docResults, $docTotal] = $this->searchDocuments($q, $ext, $user, $page, $limit);
            $results = array_merge($results, $docResults);
            $total  += $docTotal;
        }

        if ($type === 'all' || $type === 'clients') {
            $clientResults = $this->searchClients($q, $user);
            $results = array_merge($results, $clientResults);
        }

        if ($type === 'all' || $type === 'procedures') {
            $procResults = $this->searchProcedures($q, $user);
            $results = array_merge($results, $procResults);
        }

        // Trier par pertinence
        usort($results, fn($a, $b) => ($b['relevance'] ?? 0) <=> ($a['relevance'] ?? 0));

        $pag = $this->paginate($total, $page, $limit);

        if ($this->isAjax()) {
            $this->json(compact('results', 'total', 'pag'));
        }

        $this->render('search.index', [
            'title'   => "Recherche : $q — Wiki INEO",
            'results' => $results,
            'query'   => $q,
            'total'   => $total,
            'pag'     => $pag,
            'filters' => compact('type', 'ext'),
        ]);
    }

    private function searchDocuments(string $q, string $ext, array $user, int $page, int $limit): array
    {
        $offset  = ($page - 1) * $limit;
        $ftQuery = $this->buildFtQuery($q);

        $extFilter  = '';
        $extParams  = [];
        if ($ext) {
            $extFilter = " AND dv.file_ext = ?";
            $extParams = [$ext];
        }

        // Full-text sur le contenu indexé
        $sql = "SELECT d.id, d.title, d.updated_at, d.views,
                       dv.file_ext, dv.file_size,
                       f.name AS folder_name, f.id AS folder_id,
                       u.display_name AS author,
                       MATCH(di.content) AGAINST(? IN BOOLEAN MODE) AS relevance,
                       SUBSTRING(di.content, 1, 300) AS snippet
                FROM document_index di
                JOIN document_versions dv ON dv.id = di.version_id
                JOIN documents d ON d.id = di.document_id
                LEFT JOIN folders f ON f.id = d.folder_id
                LEFT JOIN users u ON u.id = d.created_by
                WHERE d.status = 'published' AND d.deleted_at IS NULL
                  AND MATCH(di.content) AGAINST(? IN BOOLEAN MODE)
                  $extFilter
                ORDER BY relevance DESC
                LIMIT ? OFFSET ?";

        $params = [$ftQuery, $ftQuery, ...$extParams, $limit, $offset];
        $rows   = $this->db->fetchAll($sql, $params);

        // Fallback LIKE si aucun résultat FTS (mots trop courts)
        if (empty($rows)) {
            $like  = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
            $rows  = $this->db->fetchAll(
                "SELECT d.id, d.title, d.updated_at, d.views, dv.file_ext, dv.file_size,
                        f.name AS folder_name, f.id AS folder_id, u.display_name AS author,
                        1 AS relevance, '' AS snippet
                 FROM documents d
                 LEFT JOIN document_versions dv ON dv.document_id = d.id AND dv.version = d.current_version
                 LEFT JOIN folders f ON f.id = d.folder_id
                 LEFT JOIN users u ON u.id = d.created_by
                 WHERE d.status = 'published' AND d.deleted_at IS NULL
                   AND (d.title LIKE ? OR d.description LIKE ?)
                   $extFilter
                 ORDER BY d.updated_at DESC LIMIT ? OFFSET ?",
                [$like, $like, ...$extParams, $limit, $offset]
            );
        }

        foreach ($rows as &$r) {
            $r['result_type'] = 'document';
            $r['snippet']     = $this->highlight($r['snippet'] ?? '', $q);
        }

        $countSql = "SELECT COUNT(DISTINCT d.id) AS n
                     FROM document_index di
                     JOIN document_versions dv ON dv.id = di.version_id
                     JOIN documents d ON d.id = di.document_id
                     WHERE d.status = 'published' AND d.deleted_at IS NULL
                       AND MATCH(di.content) AGAINST(? IN BOOLEAN MODE)
                       $extFilter";
        $total = $this->db->fetch($countSql, [$ftQuery, ...$extParams])['n'] ?? count($rows);

        return [$rows, (int)$total];
    }

    private function searchClients(string $q, array $user): array
    {
        $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
        $rows = $this->db->fetchAll(
            "SELECT id, name, code, city, status, 'client' AS result_type, 1 AS relevance
             FROM clients
             WHERE status != 'inactive' AND (name LIKE ? OR code LIKE ? OR city LIKE ?)
             LIMIT 5",
            [$like, $like, $like]
        );
        return $rows;
    }

    private function searchProcedures(string $q, array $user): array
    {
        $ftQuery = $this->buildFtQuery($q);
        $rows    = $this->db->fetchAll(
            "SELECT cp.id, cp.title, cp.category, c.id AS client_id, c.name AS client_name,
                    MATCH(cp.title, cp.content) AGAINST(? IN BOOLEAN MODE) AS relevance,
                    'procedure' AS result_type
             FROM client_procedures cp
             JOIN clients c ON c.id = cp.client_id
             WHERE MATCH(cp.title, cp.content) AGAINST(? IN BOOLEAN MODE)
             ORDER BY relevance DESC
             LIMIT 5",
            [$ftQuery, $ftQuery]
        );
        return $rows;
    }

    private function buildFtQuery(string $q): string
    {
        // Convertit les mots en mode booléen MySQL FULLTEXT
        $words = preg_split('/\s+/', trim($q));
        return implode(' ', array_map(fn($w) => '+' . $w . '*', $words));
    }

    private function highlight(string $text, string $query): string
    {
        if (!$text) return '';
        $words = preg_split('/\s+/', trim($query));
        foreach ($words as $word) {
            $text = preg_replace('/(' . preg_quote(e($word), '/') . ')/iu',
                '<mark>$1</mark>', e($text));
        }
        return $text;
    }
}
