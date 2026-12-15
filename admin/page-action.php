<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

require_admin();
require_post();

$chapterId = filter_var($_POST['chapter'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$pageId = filter_var($_POST['page'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$action = $_POST['action'] ?? '';
if (!is_int($chapterId) || !is_int($pageId) || !in_array($action, ['up', 'down', 'delete'], true)) {
    render_error(400, 'PERMINTAAN TIDAK VALID', 'Aksi halaman tidak dikenali.');
}

$repo = new AdminRepository(db());
$chapter = $repo->chapter($chapterId);
if ($chapter === null) {
    render_error(404, 'CHAPTER TIDAK DITEMUKAN', 'Chapter ini sudah dihapus.');
}

if ($action === 'delete') {
    $path = $repo->deletePage($chapterId, $pageId);
    if ($path !== null) {
        (new Uploader())->delete($path);
        flash('success', 'Halaman dihapus.');
    }
} else {
    $repo->movePage($chapterId, $pageId, $action === 'up' ? -1 : 1);
}

redirect(url('admin/chapter.php', ['comic' => (int) $chapter['comic_id'], 'id' => $chapterId]));
