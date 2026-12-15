<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

start_admin_session();
require_post();
logout_admin();
redirect(url('admin/login.php'));
