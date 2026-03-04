<?php

function logAction(PDO $pdo, string $action, ?string $description = null): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $stmt = $pdo->prepare("
        INSERT INTO logs (utilisateur_id, action, description, ip_address, utilisateur_agent)
        VALUES (:user_id, :action, :description, :ip, :ua)
    ");

    $stmt->execute([
        'user_id' => $_SESSION['user_id'] ?? null,
        'action' => $action,
        'description' => $description,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
        'ua' => $_SERVER['HTTP_USER_AGENT'] ?? null
    ]);
}
