<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

require_admin();
require_post();

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!is_int($id)) {
    render_error(400, 'PERMINTAAN TIDAK VALID', 'ID chapter tidak valid.');
}

$repo = new AdminRepository(db());
$chapter = $repo->chapter($id);
if ($chapter === null) {
    flash('error', 'Chapter sudah tidak ada.');
    redirect(url('admin/'));
}

$uploader = new Uploader();
foreach ($repo->deleteChapter($id) as $path) {
    $uploader->delete($path);
}
flash('success', sprintf('Chapter %02d dihapus.', (int) $chapter['number']));
redirect(url('admin/chapters.php', ['comic' => (int) $chapter['comic_id']]));
