<?php
// Admin-only access to provider documents stored outside the web root (NFR2)
require __DIR__ . '/_init.php';
require_role('admin');
$st = db()->prepare('SELECT document_id, document_type, file_path, uploaded_at FROM provider_documents WHERE provider_id = ? ORDER BY uploaded_at DESC');
$st->execute([(int)($_GET['provider'] ?? 0)]);
$docs = $st->fetchAll();
if (isset($_GET['doc'])) {
    foreach ($docs as $d) if ((int)$d['document_id'] === (int)$_GET['doc']) {
        $path = UPLOAD_DIR . basename($d['file_path']);
        header('Content-Type: ' . (new finfo(FILEINFO_MIME_TYPE))->file($path));
        header('Content-Disposition: inline; filename="' . $d['document_type'] . '-' . $d['document_id'] . '.' . pathinfo($path, PATHINFO_EXTENSION) . '"');
        readfile($path);
        exit;
    }
    http_response_code(404); exit('Not found');
}
render_header('Provider documents');
echo '<h1>Provider documents</h1><div class="card"><ul>';
foreach ($docs as $d) echo '<li><a href="?provider=' . (int)$_GET['provider'] . '&amp;doc=' . $d['document_id'] . '">' . e($d['document_type']) . '</a> uploaded ' . e($d['uploaded_at']) . '</li>';
echo '</ul><a class="btn" href="admin_providers.php">Back</a></div>';
render_footer();
