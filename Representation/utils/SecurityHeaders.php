<?php
declare(strict_types=1);

class SecurityHeaders
{
    private static bool $securityHeadersApplied = false;

    /**
     * Ces headers sont souvent définis par le reverse-proxy (Nginx).
     * On les désactive côté application par défaut pour éviter les doublons.
     * Activer via APP_SET_EDGE_SECURITY_HEADERS=1 si l'app est exposée sans proxy.
     */
    private static function shouldSetEdgeSecurityHeaders(): bool
    {
        return getenv('APP_SET_EDGE_SECURITY_HEADERS') === '1';
    }

    /**
     * Applique les headers de securite HTTP.
     *
     * @param bool $withHsts    Active HSTS. Mettre false en dev ou sur sous-domaine sans HTTPS garanti.
     * @param bool $withPreload Active le flag preload sur HSTS. ATTENTION : engage le domaine
     *                         dans la preload list des navigateurs (irreversible pendant des mois).
     *                         N'activer que si vous etes certain de maintenir HTTPS indefiniment.
     */
    public static function applySecurityHeaders(bool $withHsts = true, bool $withPreload = false): void
    {
        if (self::$securityHeadersApplied || headers_sent()) {
            return;
        }

        $setEdgeHeaders = self::shouldSetEdgeSecurityHeaders();

        // Empecher MIME type sniffing
        if ($setEdgeHeaders) {
            header('X-Content-Type-Options: nosniff', true);
        }

        // Empecher clickjacking
        if ($setEdgeHeaders) {
            header('X-Frame-Options: DENY', true);
        }

        // Protection XSS (navigateurs legacy)
        header('X-XSS-Protection: 1; mode=block');

        // HSTS -- optionnel selon l'environnement
        // preload retire par defaut : il soumet le domaine a la preload list des navigateurs,
        // ce qui est irreversible pendant des mois. A activer manuellement en connaissance de cause.
        if ($withHsts) {
            $hsts = 'Strict-Transport-Security: max-age=31536000; includeSubDomains';
            if ($withPreload) {
                $hsts .= '; preload';
            }
            if ($setEdgeHeaders) {
                header($hsts, true);
            }
        }

        // Referrer Policy
        header('Referrer-Policy: strict-origin-when-cross-origin', true);

        // Content Security Policy
        // Autorise explicitement hCaptcha (script + iframe + requetes reseau)
        header('Content-Security-Policy: '
            . "default-src 'self'; "
            . "script-src 'self' https://hcaptcha.com https://*.hcaptcha.com https://js.hcaptcha.com; "
            . "style-src 'self' 'unsafe-inline' https://hcaptcha.com https://*.hcaptcha.com; "
            . "img-src 'self' data: https://hcaptcha.com https://*.hcaptcha.com; "
            . "font-src 'self' https://hcaptcha.com https://*.hcaptcha.com; "
            . "connect-src 'self' https://hcaptcha.com https://*.hcaptcha.com; "
            . "frame-src 'self' https://hcaptcha.com https://*.hcaptcha.com; "
            . "frame-ancestors 'none'; "
            . "form-action 'self'; "
            . "base-uri 'self'; "
            . "upgrade-insecure-requests"
        , true);

        // Permissions Policy
        if ($setEdgeHeaders) {
            header('Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=()', true);
        }

        // Desactiver le cache pour les pages sensibles
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0', true);
        header('Pragma: no-cache', true);
        header('Expires: 0', true);

        self::$securityHeadersApplied = true;

        // FIX -- Content-Type retire : il ecrase les headers deja envoyes
        // (application/json, application/zip, etc.) dans les contextes non-HTML.
        // L'appelant doit definir son propre Content-Type si necessaire.
    }

    /**
     * Configure la session de maniere securisee et demarre la session.
     * A appeler AVANT tout acces a $_SESSION.
     *
     * @param bool $regenerate  Si true, regenere l'ID de session immediatement apres start().
     *                         Passer true apres une authentification reussie pour eviter
     *                         la session fixation.
     */
    public static function configureSecureSession(bool $regenerate = false): void
    {
        if (session_status() !== PHP_SESSION_NONE) {
            // Session deja active : on peut quand meme regenerer si demande
            if ($regenerate) {
                session_regenerate_id(true);
            }
            return;
        }

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => true,
            'httponly' => true,
            'samesite' => 'Strict',
        ]);

        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.cookie_httponly', '1');

        session_start();

        // FIX -- regeneration de l'ID demandee (ex: juste apres login)
        // Empeche la session fixation : un attaquant qui aurait injecte un
        // session ID avant l'authentification ne peut plus l'utiliser.
        if ($regenerate) {
            session_regenerate_id(true);
        }
    }

    /**
     * Regenere l'ID de session de maniere securisee.
     * Raccourci explicite pour les points d'authentification.
     */
    public static function regenerateSessionId(): void
    {
        session_regenerate_id(true);
    }
}