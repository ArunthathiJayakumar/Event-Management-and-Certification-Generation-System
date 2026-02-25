<?php
declare(strict_types=1);

namespace App;

final class Util
{
    public static function h(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function redirect(string $path): void
    {
        header("Location: {$path}");
        exit;
    }

    public static function flashSet(string $type, string $msg): void
    {
        $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
    }

    public static function flashGet(): ?array
    {
        $f = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $f;
    }

    public static function certUid(int $eventId, int $userId): string
    {
        // readable + unique enough for our scale
        return sprintf('CERT-%d-%d-%s-%04d', $eventId, $userId, date('YmdHis'), random_int(0, 9999));
    }
}


