<?php

function view_e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function view_flash(?array $flash): string
{
    if (!$flash || empty($flash['message'])) {
        return '';
    }
    $type = $flash['type'] ?? 'info';
    $message = view_e((string)$flash['message']);
    return '<div class="alert alert-' . view_e((string)$type) . ' alert-dismissible fade show" role="alert">'
        . $message
        . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
        . '</div>';
}

