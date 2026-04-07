<?php
declare(strict_types=1);

const CSRF_SESSION_KEY = '__csrf_store';
const CSRF_DEFAULT_TTL = 900;
const CSRF_MAX_TOKENS_PER_SCOPE = 8;

function csrf_session_ready(): bool
{
    return session_status() === PHP_SESSION_ACTIVE;
}

function csrf_bootstrap(): void
{
    if (!csrf_session_ready()) {
        return;
    }

    if (!isset($_SESSION[CSRF_SESSION_KEY]) || !is_array($_SESSION[CSRF_SESSION_KEY])) {
        $_SESSION[CSRF_SESSION_KEY] = [];
    }

    csrf_purge();
}

function csrf_purge(): void
{
    if (!csrf_session_ready() || !isset($_SESSION[CSRF_SESSION_KEY]) || !is_array($_SESSION[CSRF_SESSION_KEY])) {
        return;
    }

    $now = time();
    foreach ($_SESSION[CSRF_SESSION_KEY] as $scope => $entries) {
        if (!is_array($entries)) {
            unset($_SESSION[CSRF_SESSION_KEY][$scope]);
            continue;
        }

        foreach ($entries as $id => $entry) {
            $exp = (int)($entry['exp'] ?? 0);
            if ($exp <= $now) {
                unset($_SESSION[CSRF_SESSION_KEY][$scope][$id]);
            }
        }

        if (empty($_SESSION[CSRF_SESSION_KEY][$scope])) {
            unset($_SESSION[CSRF_SESSION_KEY][$scope]);
        }
    }
}

function csrf_token(string $scope = 'default', int $ttl = CSRF_DEFAULT_TTL): string
{
    if (!csrf_session_ready()) {
        throw new RuntimeException('Session non active pour la generation CSRF.');
    }

    csrf_bootstrap();

    $scope = trim($scope) !== '' ? $scope : 'default';
    $ttl = $ttl > 0 ? $ttl : CSRF_DEFAULT_TTL;

    $token = bin2hex(random_bytes(32));
    $id = bin2hex(random_bytes(8));

    if (!isset($_SESSION[CSRF_SESSION_KEY][$scope]) || !is_array($_SESSION[CSRF_SESSION_KEY][$scope])) {
        $_SESSION[CSRF_SESSION_KEY][$scope] = [];
    }

    $_SESSION[CSRF_SESSION_KEY][$scope][$id] = [
        'hash' => hash('sha256', $token),
        'exp' => time() + $ttl,
    ];

    // Limite le nombre de tokens conserves par scope
    if (count($_SESSION[CSRF_SESSION_KEY][$scope]) > CSRF_MAX_TOKENS_PER_SCOPE) {
        $_SESSION[CSRF_SESSION_KEY][$scope] = array_slice($_SESSION[CSRF_SESSION_KEY][$scope], -CSRF_MAX_TOKENS_PER_SCOPE, null, true);
    }

    return $token;
}

function csrf_post_token(): ?string
{
    $raw = $_POST['csrf_token'] ?? $_POST['_csrf_token'] ?? null;
    if (!is_string($raw)) {
        return null;
    }

    $token = trim($raw);
    return $token !== '' ? $token : null;
}

function csrf_validate(?string $token, string $scope = 'default', bool $singleUse = true): bool
{
    if (!csrf_session_ready() || $token === null || $token === '') {
        return false;
    }

    csrf_bootstrap();

    $scope = trim($scope) !== '' ? $scope : 'default';
    $entries = $_SESSION[CSRF_SESSION_KEY][$scope] ?? null;
    if (!is_array($entries) || empty($entries)) {
        return false;
    }

    $candidateHash = hash('sha256', $token);

    foreach ($entries as $id => $entry) {
        $hash = (string)($entry['hash'] ?? '');
        if ($hash === '' || !hash_equals($hash, $candidateHash)) {
            continue;
        }

        if ($singleUse) {
            unset($_SESSION[CSRF_SESSION_KEY][$scope][$id]);
            if (empty($_SESSION[CSRF_SESSION_KEY][$scope])) {
                unset($_SESSION[CSRF_SESSION_KEY][$scope]);
            }
        }

        return true;
    }

    return false;
}

function csrf_input(string $scope = 'default', string $field = 'csrf_token', int $ttl = CSRF_DEFAULT_TTL): string
{
    $token = csrf_token($scope, $ttl);
    $safeField = htmlspecialchars($field, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $safeToken = htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

    return '<input type="hidden" name="' . $safeField . '" value="' . $safeToken . '">';
}

