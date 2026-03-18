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
            "SELECT id, attempts, EXTRACT(EPOCH FROM first_attempt)::INT AS first
             FROM login_attempts
             WHERE username = ?
                OR (fingerprint = ? AND fingerprint IS NOT NULL AND fingerprint != '')
                OR (ip = ? AND ip IS NOT NULL AND ip != '')
             LIMIT 1"
        );
        $stmt->execute([$username, $fingerprint, $ip]);
        return $stmt->fetch();
    }

    public function increment(string $username, string $fingerprint, string $ip, array|false $existing): void
    {
        if ($existing) {
            // Mettre à jour la ligne existante ET compléter les champs manquants
            $this->pdo
                ->prepare(
                    "UPDATE login_attempts
                     SET attempts     = attempts + 1,
                         username     = COALESCE(username, ?),
                         fingerprint  = COALESCE(fingerprint, ?),
                         ip           = COALESCE(ip, ?)
                     WHERE id = ?"
                )
                ->execute([
                    $username    ?: null,
                    $fingerprint ?: null,
                    $ip          ?: null,
                    $existing['id'],
                ]);
        } else {
            // Créer une seule ligne avec les 3 champs
            $this->pdo
                ->prepare(
                    "INSERT INTO login_attempts (username, fingerprint, ip, attempts, first_attempt)
                     VALUES (?, ?, ?, 1, NOW())"
                )
                ->execute([
                    $username    ?: null,
                    $fingerprint ?: null,
                    $ip          ?: null,
                ]);
        }
    }

    public function reset(string $username, string $fingerprint, string $ip): void
    {
        $this->pdo
            ->prepare(
                "DELETE FROM login_attempts
                 WHERE username = ?
                    OR (fingerprint = ? AND fingerprint IS NOT NULL AND fingerprint != '')
                    OR (ip = ? AND ip IS NOT NULL AND ip != '')"
            )
            ->execute([$username, $fingerprint, $ip]);
    }
}