<?php
declare(strict_types=1);

function getClientIp(): string
{
    // Plage réseau Docker bridge — Nginx est le seul proxy de confiance
    $trustedProxies = ['172.16.0.0/12', '192.168.0.0/16', '10.0.0.0/8'];

    $remoteAddr = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    if (isFromTrustedProxy($remoteAddr, $trustedProxies)) {
        $forwarded = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        $ip = trim(explode(',', $forwarded)[0]);
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
    }

    return $remoteAddr;
}

function isFromTrustedProxy(string $ip, array $cidrs): bool
{
    foreach ($cidrs as $cidr) {
        [$subnet, $mask] = explode('/', $cidr);
        $ipLong     = ip2long($ip);
        $subnetLong = ip2long($subnet);
        $maskLong   = ~((1 << (32 - (int)$mask)) - 1);
        if (($ipLong & $maskLong) === ($subnetLong & $maskLong)) {
            return true;
        }
    }
    return false;
}