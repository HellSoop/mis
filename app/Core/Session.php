<?php
namespace App\Core;

final class Session
{
    public static ?array $donor = null;
    public static array $config;
    public static int $remaining = 0;

    public static function cookie(string $name, string $value, int $expires = 0): void
    {
        setcookie($name, $value, [
            'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'expires' => $expires,
        ]);
    }

    public static function resume(): void
    {
        self::$config = require dirname(__DIR__, 2) . '/config/auth.php';
        $token = $_COOKIE['donor_session'] ?? '';
        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) return;
        $query = Database::connection()->prepare("
            UPDATE user_sessions s SET last_seen_at = now()
            FROM donors d WHERE s.donor_id = d.id AND s.token_hash = ?
              AND s.expires_at > now()
              AND s.last_seen_at > now() - make_interval(secs => ?)
            RETURNING d.id, d.first_name, d.last_name, d.middle_name, d.sex, d.email,
                      d.birth_date, d.height_cm, d.weight_kg, d.guide_adaptive,
                      ceil(extract(epoch from s.expires_at - now())) AS lifetime
        ");
        $query->execute([hash('sha256', $token), self::$config['idle_seconds']]);
        $row = $query->fetch(\PDO::FETCH_ASSOC);
        if (!$row) {
            self::logout();
            return;
        }
        self::$remaining = min((int)$row['lifetime'], self::$config['idle_seconds']);
        unset($row['lifetime']);
        self::$donor = $row;
    }

    public static function login(string $donorId): void
    {
        $token = bin2hex(random_bytes(32));
        $query = Database::connection()->prepare('INSERT INTO user_sessions
            (donor_id, token_hash, expires_at) VALUES (?, ?, now() + make_interval(secs => ?))');
        $query->execute([$donorId, hash('sha256', $token), self::$config['lifetime_seconds']]);
        self::cookie('donor_session', $token);
    }

    public static function logout(): void
    {
        $query = Database::connection()->prepare('DELETE FROM user_sessions WHERE token_hash = ?');
        $query->execute([hash('sha256', $_COOKIE['donor_session'] ?? '')]);
        self::cookie('donor_session', '', 1);
    }
}
