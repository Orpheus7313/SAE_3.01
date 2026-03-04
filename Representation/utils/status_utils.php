<?php
// Utility to translate internal status codes to human-friendly French labels for display

if (!function_exists('translateStatus')) {
    function translateStatus(?string $status): string
    {
        if ($status === null || $status === '') return '';
        $s = strtoupper(trim($status));
        switch ($s) {
            case 'EN ATTENTE':
                return 'En attente';
            case 'VALIDEE':
                return 'Justifié';
            case 'REFUSEE':
                return 'Refusé';
            case 'RETOURNEE':
                return 'À revoir';
            case 'NON':
                return 'Non';
            default:
                // fallback: pas de traduction connue -> renvoyer la version originale (avec ucfirst)
                return mb_convert_case(strtolower($status), MB_CASE_TITLE, 'UTF-8');
        }
    }
}

