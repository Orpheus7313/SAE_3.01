<?php
//// Utility for generating and validating HMAC tokens for resource ids (justificatifs)
//
//// Secret used to sign tokens. Keep it constant and private. You may want to move this
//// to a protected config or environment variable in production.
//if (!defined('JUSTIF_TOKEN_SECRET')) {
//    define('JUSTIF_TOKEN_SECRET', 'change_this_to_a_long_random_secret_2026');
//}
//
///**
// * Generate a time-limited token for a justificatif id.
// * Format: base64(id|expiry|hmac)
// * @param int $id
// * @param int $ttl seconds validity (default 1 hour)
// * @return string
// */
//function generate_justif_token(int $id, int $ttl = 3600): string
//{
//    $expiry = time() + $ttl;
//    $payload = $id . '|' . $scope . '|' . $_SESSION['user_id'] . '|' . $expiry;
//    $hmac = hash_hmac('sha256', $payload, JUSTIF_TOKEN_SECRET);
//    $raw = $payload . '|' . $hmac;
//    return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
//}
//
///**
// * Validate a token and return the id if valid and not expired, otherwise false
// * @param string $token
// * @return int|false
// */
//function validate_justif_token(string $token)
//{
//    // decode base64 urlsafe
//    $raw = base64_decode(strtr($token, '-_', '+/'));
//    if ($raw === false) return false;
//    $parts = explode('|', $raw);
//    if (count($parts) !== 3) return false;
//    list($idStr, $expiryStr, $hmac) = $parts;
//    if (!ctype_digit((string)$idStr) || !ctype_digit((string)$expiryStr)) return false;
//    $payload = $idStr . '|' . $expiryStr;
//    $expected = hash_hmac('sha256', $payload, JUSTIF_TOKEN_SECRET);
//    if (!hash_equals($expected, $hmac)) return false;
//    if ((int)$expiryStr < time()) return false;
//    return (int)$idStr;
//}
//
