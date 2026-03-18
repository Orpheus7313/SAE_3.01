<?php
declare(strict_types=1);

class LoginAttempts
{
    public function __construct(private PDO $pdo) {}

    public function cleanExpired(int $windowSeconds): void
    {
        $this->pdo
            ->prepare("DELETE FROM login_attempts WHERE first_attempt < NOW() - (? * INTERVAL '1 second')")
            ->execute([$windowSeconds]);
    }

    public function upsert(string $username, string $fingerprint, string $ip): array
    {
        $stmt = $this->pdo->prepare(
            "INSERT INTO login_attempts (username, fingerprint, ip, attempts, first_attempt)
             VALUES (?, ?, ?, 1, NOW())
             ON CONFLICT (username, fingerprint, ip)
             DO UPDATE SET attempts = login_attempts.attempts + 1
             RETURNING attempts, EXTRACT(EPOCH FROM first_attempt)::INT AS first"
        );
        $stmt->execute([
            $username    ?: null,
            $fingerprint ?: null,
            $ip          ?: null,
        ]);
        return $stmt->fetch();
    }

    public function getByAny(string $username, string $fingerprint, string $ip): array|false
    {
        $stmt = $this->pdo->prepare(
            "SELECT attempts, EXTRACT(EPOCH FROM first_attempt)::INT AS first
             FROM login_attempts
             WHERE username = ?
                OR (fingerprint = ? AND fingerprint IS NOT NULL)
                OR (ip = ? AND ip IS NOT NULL)
             ORDER BY attempts DESC
             LIMIT 1"
        );
        $stmt->execute([$username, $fingerprint, $ip]);
        return $stmt->fetch();
    }

    public function reset(string $username, string $fingerprint, string $ip): void
    {
        $this->pdo
            ->prepare(
                "DELETE FROM login_attempts
                 WHERE username = ?
                    OR (fingerprint = ? AND fingerprint IS NOT NULL)
                    OR (ip = ? AND ip IS NOT NULL)"
            )
            ->execute([$username, $fingerprint, $ip]);
    }
}