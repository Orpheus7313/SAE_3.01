<?php
declare(strict_types=1);

class RateLimiter
{
    // Configuration des seuils
    private const WINDOW_LOGIN       = 900;  // Fenêtre de 15 minutes
    private const MAX_LOGIN_ATTEMPTS = 10;   // Tentatives max avant blocage
    private const BLOCK_DURATION     = 1800; // Durée du bannissement (30 min)

    public function __construct(private readonly PDO $pdo) {}

    /**
     * Récupère l'IP du client
     */
    public static function clientIp(): string {
        // 1. On teste le X-Forwarded-For (standard proxy)
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            return trim($ips[0]);
        }

        // 2. On teste le X-Real-IP (souvent utilisé par Nginx)
        if (!empty($_SERVER['HTTP_X_REAL_IP'])) {
            return $_SERVER['HTTP_X_REAL_IP'];
        }

        // 3. Par défaut
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    /**
     * Vérifie si l'IP est actuellement sous le coup d'un blocage
     */
    public function checkLoginIp(string $ip): array
    {
        try {
            $this->purgeExpired('ip_login');
            $row = $this->fetch('ip_login', $ip);

            if (!$row) {
                return ['blocked' => false];
            }

            // 1. Vérification du blocage explicite (timer)
            if ($row['blocked_until'] && $row['blocked_until'] > time()) {
                return [
                    'blocked' => true,
                    'seconds' => $row['blocked_until'] - time(),
                ];
            }

            // 2. Vérification du seuil dans la fenêtre glissante
            if ($row['attempts'] >= self::MAX_LOGIN_ATTEMPTS) {
                $remaining = (int) ($row['first_seen'] + self::WINDOW_LOGIN - time());
                if ($remaining > 0) {
                    $this->setBlock('ip_login', $ip, self::BLOCK_DURATION);
                    return ['blocked' => true, 'seconds' => self::BLOCK_DURATION];
                }
                // Fenêtre expirée, on repart à zéro
                $this->reset('ip_login', $ip);
            }
        } catch (PDOException $e) {
            error_log("RateLimiter Error: " . $e->getMessage());
        }

        return ['blocked' => false];
    }

    public function recordFailedLogin(string $ip): void
    {
        $this->upsert('ip_login', $ip, self::WINDOW_LOGIN);
    }

    public function resetLoginIp(string $ip): void
    {
        $this->reset('ip_login', $ip);
    }

    private function fetch(string $type, string $identifier): array|false
    {
        $st = $this->pdo->prepare(
            'SELECT attempts, first_seen, blocked_until 
             FROM rate_limit 
             WHERE type = :type AND identifier = :identifier 
             LIMIT 1'
        );
        $st->execute([':type' => $type, ':identifier' => $identifier]);
        return $st->fetch(PDO::FETCH_ASSOC);
    }

    private function upsert(string $type, string $identifier, int $window): void
    {
        $now = time();
        // Utilisation de ON CONFLICT pour PostgreSQL pour gérer l'incrémentation atomique
        $sql = 'INSERT INTO rate_limit (type, identifier, attempts, first_seen)
                VALUES (:type, :identifier, 1, :now)
                ON CONFLICT (type, identifier) DO UPDATE
                SET attempts = CASE 
                                   WHEN rate_limit.first_seen + :window < :now2 THEN 1 
                                   ELSE rate_limit.attempts + 1 
                               END,
                    first_seen = CASE 
                                     WHEN rate_limit.first_seen + :window3 < :now3 THEN :now4 
                                     ELSE rate_limit.first_seen 
                                 END,
                    blocked_until = NULL';

        $this->pdo->prepare($sql)->execute([
            ':type'       => $type,
            ':identifier' => $identifier,
            ':now'        => $now,
            ':window'     => $window,
            ':now2'       => $now,
            ':window3'    => $window,
            ':now3'       => $now,
            ':now4'       => $now,
        ]);
    }

    private function setBlock(string $type, string $identifier, int $duration): void
    {
        $this->pdo->prepare(
            'UPDATE rate_limit SET blocked_until = :until WHERE type = :type AND identifier = :identifier'
        )->execute([
            ':until'      => time() + $duration,
            ':type'       => $type,
            ':identifier' => $identifier,
        ]);
    }

    private function reset(string $type, string $identifier): void
    {
        $this->pdo->prepare('DELETE FROM rate_limit WHERE type = :type AND identifier = :identifier')
            ->execute([':type' => $type, ':identifier' => $identifier]);
    }

    private function purgeExpired(string $type): void
    {
        $now = time();
        $this->pdo->prepare(
            'DELETE FROM rate_limit 
             WHERE type = :type 
             AND (blocked_until < :now OR (blocked_until IS NULL AND first_seen + :win < :now2))'
        )->execute([
            ':type' => $type,
            ':now'  => $now,
            ':win'  => self::WINDOW_LOGIN,
            ':now2' => $now
        ]);
    }
}