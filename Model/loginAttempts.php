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

    public function getByIp(string $ip): array|false
    {
        $stmt = $this->pdo->prepare(
            "SELECT attempts, EXTRACT(EPOCH FROM first_attempt)::INT AS first
             FROM login_attempts
             WHERE ip = ?"
        );
        $stmt->execute([$ip]);
        return $stmt->fetch();
    }

    public function increment(string $ip, array|false $existing): void
    {
        if ($existing) {
            $this->pdo
                ->prepare("UPDATE login_attempts SET attempts = attempts + 1 WHERE ip = ?")
                ->execute([$ip]);
        } else {
            $this->pdo
                ->prepare("INSERT INTO login_attempts (ip, attempts, first_attempt) VALUES (?, 1, NOW())")
                ->execute([$ip]);
        }
    }

    public function resetByIp(string $ip): void
    {
        $this->pdo
            ->prepare("DELETE FROM login_attempts WHERE ip = ?")
            ->execute([$ip]);
    }
}