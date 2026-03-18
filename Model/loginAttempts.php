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

    public function getByUsername(string $username): array|false
    {
        $stmt = $this->pdo->prepare(
            "SELECT attempts, EXTRACT(EPOCH FROM first_attempt)::INT AS first
             FROM login_attempts
             WHERE username = ?"
        );
        $stmt->execute([$username]);
        return $stmt->fetch();
    }

    public function upsert(string $username): void
    {
        $this->pdo
            ->prepare(
                "INSERT INTO login_attempts (username, attempts, first_attempt)
                 VALUES (?, 1, NOW())
                 ON CONFLICT (username)
                 DO UPDATE SET attempts = login_attempts.attempts + 1"
            )
            ->execute([$username]);
    }

    public function reset(string $username): void
    {
        $this->pdo
            ->prepare("DELETE FROM login_attempts WHERE username = ?")
            ->execute([$username]);
    }
}