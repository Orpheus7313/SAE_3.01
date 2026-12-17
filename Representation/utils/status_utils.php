<?php
// Utility to translate internal status codes to human-friendly French labels for display

if (!function_exists('translateStatus')) {
    function translateStatus(?string $status): string
    {
        if ($status === null || $status === '') return '';
        $s = strtoupper(trim($status));

        // accept common DB variants
        if ($s === 'PENDING' || $s === 'EN_ATTENTE' || $s === 'EN ATTENTE') {
            return 'En attente';
        }
        if ($s === 'VALIDEE' || strpos($s, 'VALID') === 0 || $s === 'VALIDATE') {
            return 'Justifié';
        }
        if ($s === 'REFUSEE' || strpos($s, 'REFUS') === 0 || $s === 'DECLINED') {
            return 'Refusé';
        }
        if ($s === 'RETOURNEE' || strpos($s, 'RETOUR') === 0) {
            return 'À revoir';
        }
        if ($s === 'NON') {
            return 'Non';
        }

        // fallback: pas de traduction connue -> renvoyer la version originale (avec ucfirst)
        return mb_convert_case(strtolower($status), MB_CASE_TITLE, 'UTF-8');
    }
}

