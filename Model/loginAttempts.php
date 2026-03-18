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
             WHERE username = ? AND fingerprint IS NULL"
        );
        $stmt->execute([$username]);
        return $stmt->fetch();
    }

    public function getByFingerprint(string $fingerprint): array|false
    {
        $stmt = $this->pdo->prepare(
            "SELECT attempts, EXTRACT(EPOCH FROM first_attempt)::INT AS first
             FROM login_attempts
             WHERE fingerprint = ? AND username IS NULL"
        );
        $stmt->execute([$fingerprint]);
        return $stmt->fetch();
    }

    public function increment(string $username, string $fingerprint, array|false $existingUser, array|false $existingFp): void
    {
        // Par username
        if ($existingUser) {
            $this->pdo
                ->prepare("UPDATE login_attempts SET attempts = attempts + 1 WHERE username = ? AND fingerprint IS NULL")
                ->execute([$username]);
        } else {
            $this->pdo
                ->prepare("INSERT INTO login_attempts (username, fingerprint, attempts, first_attempt) VALUES (?, NULL, 1, NOW())")
                ->execute([$username]);
        }

        // Par fingerprint
        if (!empty($fingerprint)) {
            if ($existingFp) {
                $this->pdo
                    ->prepare("UPDATE login_attempts SET attempts = attempts + 1 WHERE fingerprint = ? AND username IS NULL")
                    ->execute([$fingerprint]);
            } else {
                $this->pdo
                    ->prepare("INSERT INTO login_attempts (username, fingerprint, attempts, first_attempt) VALUES (NULL, ?, 1, NOW())")
                    ->execute([$fingerprint]);
            }
        }
    }

    public function resetByUsername(string $username): void
    {
        $this->pdo
            ->prepare("DELETE FROM login_attempts WHERE username = ?")
            ->execute([$username]);
    }

    public function resetByFingerprint(string $fingerprint): void
    {
        $this->pdo
            ->prepare("DELETE FROM login_attempts WHERE fingerprint = ?")
            ->execute([$fingerprint]);
    }
}