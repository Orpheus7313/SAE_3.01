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

    public function getByAny(string $username, string $fingerprint, string $ip): array|false
    {
        $stmt = $this->pdo->prepare(
            "SELECT attempts, EXTRACT(EPOCH FROM first_attempt)::INT AS first
             FROM login_attempts
             WHERE username = ?
                OR (fingerprint = ? AND fingerprint != '')
                OR (ip = ? AND ip != '')"
        );
        $stmt->execute([$username, $fingerprint, $ip]);
        return $stmt->fetch();
    }

    public function increment(string $username, string $fingerprint, string $ip, array|false $existing): void
    {
        if ($existing) {
            $this->pdo
                ->prepare(
                    "UPDATE login_attempts SET attempts = attempts + 1
                     WHERE username = ?
                        OR (fingerprint = ? AND fingerprint != '')
                        OR (ip = ? AND ip != '')"
                )
                ->execute([$username, $fingerprint, $ip]);
        } else {
            $this->pdo
                ->prepare(
                    "INSERT INTO login_attempts (username, fingerprint, ip, attempts, first_attempt)
                     VALUES (?, ?, ?, 1, NOW())"
                )
                ->execute([
                    $username              ?: null,
                    $fingerprint           ?: null,
                    $ip                    ?: null,
                ]);
        }
    }

    public function reset(string $username, string $fingerprint, string $ip): void
    {
        $this->pdo
            ->prepare(
                "DELETE FROM login_attempts
                 WHERE username = ?
                    OR (fingerprint = ? AND fingerprint != '')
                    OR (ip = ? AND ip != '')"
            )
            ->execute([$username, $fingerprint, $ip]);
    }
}