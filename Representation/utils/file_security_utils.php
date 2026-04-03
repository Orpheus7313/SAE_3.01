<?php

class UploadPolicy
{
    public const MAX_SIZE_BYTES = 2 * 1024 * 1024;
    public const MAX_FILES = 5;

    public static function allowedMimeToExt(): array
    {
        return [
            'application/pdf'                                                          => ['pdf'],
            'image/jpeg'                                                               => ['jpg', 'jpeg'],
            'image/png'                                                                => ['png'],
            'application/msword'                                                       => ['doc'],
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['docx'],
        ];
    }
}

function _getMagicSignatures(): array
{
    return [
        'application/pdf' => [
            [['offset' => 0, 'hex' => '255044462d']],
        ],
        'image/jpeg' => [
            [['offset' => 0, 'hex' => 'ffd8ff']],
        ],
        'image/png' => [
            [['offset' => 0, 'hex' => '89504e470d0a1a0a']],
        ],
        'application/msword' => [
            [['offset' => 0, 'hex' => 'd0cf11e0a1b11ae1']],
        ],
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => [
            [['offset' => 0, 'hex' => '504b0304']],
        ],
    ];
}

function detectMimeType(string $path): string
{
    if (!is_file($path) || !is_readable($path)) {
        return 'application/octet-stream';
    }

    $handle = fopen($path, 'rb');
    if ($handle === false) {
        return 'application/octet-stream';
    }
    $header = fread($handle, 16);
    fclose($handle);

    if ($header === false || $header === '') {
        return 'application/octet-stream';
    }

    $headerHex = bin2hex($header);

    foreach (_getMagicSignatures() as $mime => $signatureGroups) {
        foreach ($signatureGroups as $group) {
            $allMatch = true;
            foreach ($group as $check) {
                $offset   = $check['offset'];
                $expected = strtolower($check['hex']);
                $len      = strlen($expected);
                $actual   = substr($headerHex, $offset * 2, $len);
                if ($actual !== $expected) {
                    $allMatch = false;
                    break;
                }
            }
            if ($allMatch) {
                return $mime;
            }
        }
    }

    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $detected = finfo_file($finfo, $path);
            finfo_close($finfo);
            if ($detected !== false && $detected !== '') {
                return $detected;
            }
        }
    }

    return 'application/octet-stream';
}

function isExtensionAllowedForMime(string $mime, string $ext): bool
{
    $map = UploadPolicy::allowedMimeToExt();
    if (!isset($map[$mime])) {
        return false;
    }
    return in_array(strtolower($ext), $map[$mime], true);
}

function scanFileForMalware(string $path, string $uploadsRoot, ?string &$reason): bool
{
    $reason = null;

    // 1. Path traversal
    $realPath = realpath($path);
    if ($realPath === false || !is_file($realPath)) {
        $reason = 'Fichier introuvable ou chemin invalide';
        return false;
    }

    $realRoot = realpath($uploadsRoot);
    $sysTmp   = realpath(sys_get_temp_dir());

    $inUploads = ($realRoot !== false && str_starts_with($realPath, $realRoot . DIRECTORY_SEPARATOR));
    $inSysTmp  = ($sysTmp   !== false && str_starts_with($realPath, $sysTmp   . DIRECTORY_SEPARATOR));

    if (!$inUploads && !$inSysTmp) {
        $reason = 'Chemin de fichier hors des repertoires autorises';
        return false;
    }

    // 2. Taille
    $size = filesize($realPath);
    if ($size === false || $size > UploadPolicy::MAX_SIZE_BYTES) {
        $reason = 'Fichier trop volumineux (' . round(($size ?: 0) / 1024 / 1024, 2) . ' Mo)';
        return false;
    }
    if ($size === 0) {
        $reason = 'Fichier vide';
        return false;
    }

    // 3. Lecture
    $content = file_get_contents($realPath);
    if ($content === false) {
        $reason = 'Impossible de lire le fichier';
        return false;
    }

    // 4. MIME (resolu une seule fois)
    $mime = detectMimeType($realPath);

    // 4b. Null bytes dans un fichier texte
    $first20 = substr($content, 0, 20);
    if (preg_match('/[\x00]/', $first20) && _isMimeTextBased($mime)) {
        $reason = 'Null byte detecte dans l\'en-tete d\'un fichier texte';
        return false;
    }

    // 5. Patterns PHP (webshells)
    $phpPatterns = [
        '/<\?php/i'                                            => 'Balise PHP detectee (<?php)',
        '/<\?=/i'                                              => 'Balise PHP courte detectee (<?=)',
        '/\beval\s*\(/i'                                       => 'Appel eval() detecte',
        '/\bbase64_decode\s*\(/i'                              => 'base64_decode() detecte',
        '/\bsystem\s*\(/i'                                     => 'Appel system() detecte',
        '/\bpassthru\s*\(/i'                                   => 'Appel passthru() detecte',
        '/\bexec\s*\(/i'                                       => 'Appel exec() detecte',
        '/\bshell_exec\s*\(/i'                                 => 'Appel shell_exec() detecte',
        '/\bproc_open\s*\(/i'                                  => 'Appel proc_open() detecte',
        '/\bpopen\s*\(/i'                                      => 'Appel popen() detecte',
        '/\bfile_put_contents\s*\(/i'                          => 'Appel file_put_contents() detecte',
        '/\bmove_uploaded_file\s*\(/i'                         => 'Appel move_uploaded_file() detecte',
        '/\bassert\s*\(\s*[\'"].*\beval\b/i'                   => 'Pattern assert(eval) detecte',
        '/\$_(?:GET|POST|REQUEST|COOKIE|FILES|SERVER)\s*\[/i'  => 'Acces superglobal PHP detecte',
    ];

    foreach ($phpPatterns as $pattern => $label) {
        if (preg_match($pattern, $content)) {
            $reason = $label;
            return false;
        }
    }

    // 6. Patterns script (XSS / HTML)
    $scriptPatterns = [
        '/<script[\s>]/i'                        => 'Balise <script> detectee',
        '/javascript\s*:/i'                       => 'URI javascript: detectee',
        '/on(?:load|error|click|mouse\w+)\s*=/i'  => 'Attribut evenement HTML detecte',
        '/<iframe[\s>]/i'                         => 'Balise <iframe> detectee',
        '/<object[\s>]/i'                         => 'Balise <object> detectee',
        '/<embed[\s>]/i'                          => 'Balise <embed> detectee',
        '/vbscript\s*:/i'                         => 'URI vbscript: detectee',
    ];

    foreach ($scriptPatterns as $pattern => $label) {
        if (preg_match($pattern, $content)) {
            $reason = $label;
            return false;
        }
    }

    // 7. PDF : JS embarque / actions auto
    // Note : [\s\/<>] comme delimiteur pour eviter les faux positifs
    // sur /JSon, /JSomething, /AABB, etc.
    if ($mime === 'application/pdf') {
        $pdfPatterns = [
            '/\/JavaScript[\s\/<>]/i'   => 'JavaScript embarque dans le PDF',
            '/\/JS[\s\/<>]/i'           => 'Objet JS dans le PDF',
            '/\/Launch[\s\/<>]/i'       => 'Action Launch dans le PDF',
            '/\/EmbeddedFile[\s\/<>]/i' => 'Fichier embarque dans le PDF',
            '/\/OpenAction[\s\/<>]/i'   => 'Action OpenAction dans le PDF',
            '/\/AA[\s\/<>]/i'           => 'Actions automatiques AA dans le PDF',
        ];
        foreach ($pdfPatterns as $pattern => $label) {
            if (preg_match($pattern, $content)) {
                $reason = $label;
                return false;
            }
        }
    }

    // 8. Images : webshell polyglot (PHP dans EXIF)
    if (in_array($mime, ['image/jpeg', 'image/png'], true)) {
        if (preg_match('/<\?(?:php|=)/i', $content)) {
            $reason = 'Code PHP detecte dans une image (webshell polyglot)';
            return false;
        }
    }

    return true;
}

function _isMimeTextBased(string $mime): bool
{
    $textMimes = [
        'text/plain',
        'text/html',
        'text/xml',
        'text/csv',
        'application/json',
        'application/xml',
    ];
    return in_array($mime, $textMimes, true) || str_starts_with($mime, 'text/');
}