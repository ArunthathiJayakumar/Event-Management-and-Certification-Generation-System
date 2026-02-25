<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Auth;
use App\Util;

Auth::requireLogin();
$user = Auth::user();

switch ($user['role']) {
    case 'admin':
        Util::redirect(base_url('admin/events.php'));
    case 'organizer':
        Util::redirect(base_url('organizer/events.php'));
    default:
        Util::redirect(base_url('participant/events.php'));
}


