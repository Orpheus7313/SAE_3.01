<?php
declare(strict_types=1);

// Secret à mettre idéalement dans une variable d'environnement
if (!defined('JUSTIF_TOKEN_SECRET')) {
    define('JUSTIF_TOKEN_SECRET', 'change_this_to_a_long_random_secret_2026');
}

/**
 * Encode base64 URL-safe
 */
function base64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

/**
 * Decode base64 URL-safe
 */
function base64url_decode(string $data): string|false
{
    $remainder = strlen($data) % 4;
    if ($remainder > 0) {
        $data .= str_repeat('=', 4 - $remainder);
    }

    return base64_decode(strtr($data, '-_', '+/'), true);
}

/**
 * Génère un token signé pour un justificatif.
 *
 * Payload signé :
 * id|scope|user_id|role|expiry
 */
function generate_justif_token(int $id, string $scope = 'details', int $ttl = 3600): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        throw new RuntimeException('Session non active.');
    }

    $userId = (int)($_SESSION['user_id'] ?? 0);
    $role   = (string)($_SESSION['role'] ?? '');

    if ($userId <= 0 || $role === '') {
        throw new RuntimeException('Utilisateur non authentifié.');
    }

    $expiry = time() + $ttl;

    $payload = $id . '|' . $scope . '|' . $userId . '|' . $role . '|' . $expiry;
    $hmac    = hash_hmac('sha256', $payload, JUSTIF_TOKEN_SECRET);
    $raw     = $payload . '|' . $hmac;

    return base64url_encode($raw);
}

/**
 * Valide un token et retourne l'id du justificatif si valide.
 * Sinon retourne false.
 */
function validate_justif_token(
    string $token,
    string $expectedScope = 'details',
    ?array $allowedRoles = null
): int|false {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        return false;
    }

    $raw = base64url_decode($token);
    if ($raw === false) {
        return false;
    }

    $parts = explode('|', $raw, 6);
    if (count($parts) !== 6) {
        return false;
    }

    [$idStr, $scope, $userIdStr, $role, $expiryStr, $hmac] = $parts;

    if (!ctype_digit($idStr) || !ctype_digit($userIdStr) || !ctype_digit($expiryStr)) {
        return false;
    }

    if ($scope !== $expectedScope) {
        return false;
    }

    $sessionUserId = (int)($_SESSION['user_id'] ?? 0);
    $sessionRole   = (string)($_SESSION['role'] ?? '');

    if ($sessionUserId <= 0 || $sessionRole === '') {
        return false;
    }

    // Le token doit appartenir à l'utilisateur connecté
    if ((int)$userIdStr !== $sessionUserId) {
        return false;
    }

    // Le rôle dans le token doit correspondre au rôle courant
    if ($role !== $sessionRole) {
        return false;
    }

    // Restriction optionnelle des rôles autorisés
    if ($allowedRoles !== null && !in_array($role, $allowedRoles, true)) {
        return false;
    }

    if ((int)$expiryStr < time()) {
        return false;
    }

    $payload  = $idStr . '|' . $scope . '|' . $userIdStr . '|' . $role . '|' . $expiryStr;
    $expected = hash_hmac('sha256', $payload, JUSTIF_TOKEN_SECRET);

    if (!hash_equals($expected, $hmac)) {
        return false;
    }

    return (int)$idStr;
}