<?php
declare(strict_types=1);

class RateLimiter
{
    // ── Fenêtres et seuils ──────────────────────────────────────────
    private const WINDOW_LOGIN       = 15 * 60;  // 15 min
    private const MAX_LOGIN_ATTEMPTS = 10;        // essais /IP sur /login
    private const BLOCK_DURATION     = 30 * 60;  // blocage 30 min

    public function __construct(private readonly PDO $pdo) {}

    // ── IP courante ──────────────────────────────────────────────────
    public static function clientIp(): string
    {
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }

    // ── Point d'entrée login ─────────────────────────────────────────

    /**
     * Vérifie si l'IP est bloquée pour le login.
     *
     * @return array{blocked: bool, seconds?: int}
     */
    public function checkLoginIp(string $ip): array
    {
        $this->purgeExpired('ip_login');

        $row = $this->fetch('ip_login', $ip);

        if (!$row) {
            return ['blocked' => false];
        }

        // Blocage explicite encore actif ?
        if ($row['blocked_until'] && $row['blocked_until'] > time()) {
            return [
                'blocked' => true,
                'seconds' => $row['blocked_until'] - time(),
            ];
        }

        // Seuil dépassé dans la fenêtre glissante ?
        if ($row['attempts'] >= self::MAX_LOGIN_ATTEMPTS) {
            $remaining = (int) ($row['first_seen'] + self::WINDOW_LOGIN - time());
            if ($remaining > 0) {
                $this->setBlock('ip_login', $ip, self::BLOCK_DURATION);
                return ['blocked' => true, 'seconds' => self::BLOCK_DURATION];
            }
            // Fenêtre expirée → reset
            $this->reset('ip_login', $ip);
        }

        return ['blocked' => false];
    }

    /** Incrémente le compteur d'échecs pour cette IP. */
    public function recordFailedLogin(string $ip): void
    {
        $this->upsert('ip_login', $ip, self::WINDOW_LOGIN);
    }

    /** Remet à zéro après un login réussi. */
    public function resetLoginIp(string $ip): void
    {
        $this->reset('ip_login', $ip);
    }

    // ── Helpers SQL (PostgreSQL) ─────────────────────────────────────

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

    /**
     * INSERT … ON CONFLICT (PostgreSQL 9.5+)
     * - Si la ligne n'existe pas  → insère avec attempts = 1
     * - Si fenêtre expirée        → repart à 1
     * - Sinon                     → incrémente
     */
    private function upsert(string $type, string $identifier, int $window): void
    {
        $now = time();
        $this->pdo->prepare(
            'INSERT INTO rate_limit (type, identifier, attempts, first_seen)
                  VALUES (:type, :identifier, 1, :now)
             ON CONFLICT (type, identifier) DO UPDATE
                  SET attempts   = CASE
                                       WHEN rate_limit.first_seen + :window < :now2
                                       THEN 1
                                       ELSE rate_limit.attempts + 1
                                   END,
                      first_seen = CASE
                                       WHEN rate_limit.first_seen + :window3 < :now3
                                       THEN :now4
                                       ELSE rate_limit.first_seen
                                   END'
        )->execute([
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
            'UPDATE rate_limit
                SET blocked_until = :blocked_until
              WHERE type = :type AND identifier = :identifier'
        )->execute([
            ':blocked_until' => time() + $duration,
            ':type'          => $type,
            ':identifier'    => $identifier,
        ]);
    }

    private function reset(string $type, string $identifier): void
    {
        $this->pdo->prepare(
            'DELETE FROM rate_limit WHERE type = :type AND identifier = :identifier'
        )->execute([':type' => $type, ':identifier' => $identifier]);
    }

    private function purgeExpired(string $type): void
    {
        $now = time();
        $this->pdo->prepare(
            'DELETE FROM rate_limit
              WHERE type = :type
                AND (blocked_until IS NULL OR blocked_until < :now)
                AND first_seen + :window < :now2'
        )->execute([
            ':type'   => $type,
            ':now'    => $now,
            ':window' => self::WINDOW_LOGIN,
            ':now2'   => $now,
        ]);
    }
}