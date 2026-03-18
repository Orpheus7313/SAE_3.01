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

    public function getByUsernameOrFingerprint(string $username, string $fingerprint): array|false
    {
        $stmt = $this->pdo->prepare(
            "SELECT attempts, EXTRACT(EPOCH FROM first_attempt)::INT AS first
             FROM login_attempts
             WHERE username = ? OR (fingerprint = ? AND fingerprint != '')"
        );
        $stmt->execute([$username, $fingerprint]);
        return $stmt->fetch();
    }

    public function increment(string $username, string $fingerprint, array|false $existing): void
    {
        if ($existing) {
            $this->pdo
                ->prepare("UPDATE login_attempts SET attempts = attempts + 1 WHERE username = ? OR (fingerprint = ? AND fingerprint != '')")
                ->execute([$username, $fingerprint]);
        } else {
            $this->pdo
                ->prepare("INSERT INTO login_attempts (username, fingerprint, attempts, first_attempt) VALUES (?, ?, 1, NOW())")
                ->execute([$username, $fingerprint ?: null]);
        }
    }

    public function reset(string $username, string $fingerprint): void
    {
        $this->pdo
            ->prepare("DELETE FROM login_attempts WHERE username = ? OR (fingerprint = ? AND fingerprint != '')")
            ->execute([$username, $fingerprint]);
    }
}