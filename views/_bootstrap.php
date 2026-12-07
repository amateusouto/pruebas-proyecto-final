<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/bootstrap.php';

$controladores = crearControladores($pdo);

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrfToken()) . '">';
}

function mostrarFlash(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $tipo = ($flash['tipo'] ?? '') === 'success' ? 'success' : 'error';
    echo '<div class="alert alert--' . $tipo . '" role="alert">'
        . h((string) ($flash['mensaje'] ?? ''))
        . '</div>';
}

