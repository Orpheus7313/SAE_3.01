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
             WHERE ip = ? AND username IS NULL"
        );
        $stmt->execute([$ip]);
        return $stmt->fetch();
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

    public function increment(string $ip, string $username, array|false $existingIp, array|false $existingUser): void
    {
        // Incrémenter ou créer l'entrée par IP
        if ($existingIp) {
            $this->pdo
                ->prepare("UPDATE login_attempts SET attempts = attempts + 1 WHERE ip = ? AND username IS NULL")
                ->execute([$ip]);
        } else {
            $this->pdo
                ->prepare("INSERT INTO login_attempts (ip, username, attempts, first_attempt) VALUES (?, NULL, 1, NOW())")
                ->execute([$ip]);
        }

        // Incrémenter ou créer l'entrée par username
        if ($existingUser) {
            $this->pdo
                ->prepare("UPDATE login_attempts SET attempts = attempts + 1 WHERE username = ?")
                ->execute([$username]);
        } else {
            $this->pdo
                ->prepare("INSERT INTO login_attempts (ip, username, attempts, first_attempt) VALUES (NULL, ?, 1, NOW())")
                ->execute([$username]);
        }
    }

    public function resetByIp(string $ip): void
    {
        $this->pdo
            ->prepare("DELETE FROM login_attempts WHERE ip = ?")
            ->execute([$ip]);
    }

    public function resetByUsername(string $username): void
    {
        $this->pdo
            ->prepare("DELETE FROM login_attempts WHERE username = ?")
            ->execute([$username]);
    }
}