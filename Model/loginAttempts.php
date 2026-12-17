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

    public function upsert(string $username, ?string $ip = null): void
    {
        // Ensure we always provide a non-null IP value to satisfy NOT NULL constraint
        $ip = $ip ?? ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');

        try {
            $this->pdo
                ->prepare(
                    "INSERT INTO login_attempts (username, ip, attempts, first_attempt)
                     VALUES (?, ?, 1, NOW())
                     ON CONFLICT (username)
                     DO UPDATE SET attempts = login_attempts.attempts + 1"
                )
                ->execute([$username, $ip]);
        } catch (PDOException $e) {
            // Fallback if ON CONFLICT fails because there is no unique constraint or other DB-specific issue
            $msg = $e->getMessage();
            if (str_contains($msg, 'no unique or exclusion constraint') || str_contains($msg, 'ON CONFLICT') || $e->getCode() === '42710') {
                $exists = $this->pdo->prepare("SELECT 1 FROM login_attempts WHERE username = ?");
                $exists->execute([$username]);
                if ($exists->fetch()) {
                    $this->pdo->prepare("UPDATE login_attempts SET attempts = attempts + 1, ip = ? WHERE username = ?")
                        ->execute([$ip, $username]);
                } else {
                    $this->pdo->prepare("INSERT INTO login_attempts (username, ip, attempts, first_attempt) VALUES (?, ?, 1, NOW())")
                        ->execute([$username, $ip]);
                }
            } else {
                throw $e; // rethrow unexpected DB errors
            }
        }
    }

    public function reset(string $username): void
    {
        $this->pdo
            ->prepare("DELETE FROM login_attempts WHERE username = ?")
            ->execute([$username]);
    }
}