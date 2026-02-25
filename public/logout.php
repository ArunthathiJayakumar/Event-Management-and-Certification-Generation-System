<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';

use App\Auth;
use App\Util;

Auth::logout();
Util::flashSet('ok', 'Logged out.');
Util::redirect(base_url('login.php'));


