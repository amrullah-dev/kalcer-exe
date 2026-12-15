<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

require_admin();
require_post();

$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!is_int($id)) {
    render_error(400, 'PERMINTAAN TIDAK VALID', 'ID komik tidak valid.');
}

$repo = new AdminRepository(db());
$uploader = new Uploader();
$comic = $repo->comic($id);
if ($comic === null) {
    flash('error', 'Komik sudah tidak ada.');
    redirect(url('admin/'));
}

foreach ($repo->deleteComic($id) as $path) {
    $uploader->delete($path);
}
flash('success', "Komik \"{$comic['title']}\" dihapus.");
redirect(url('admin/'));
