<?php
session_start();

function require_login(): void
{
    if (empty($_SESSION['ok'])) {
        header('Location: login.php');
        exit;
    }
}

function csrf(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function check_csrf(): void
{
    $t = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $t)) {
        http_response_code(403);
        exit(json_encode(['error' => 'Session expire ho gaya, page refresh karo']));
    }
}

function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// Sirf mobile numbers pe WhatsApp chalta hai (landline pe nahi)
function wa_number(string $phone): ?string
{
    $d = preg_replace('/\D/', '', $phone);
    $d = ltrim($d, '0');
    if (strlen($d) === 12 && substr($d, 0, 2) === '91') $d = substr($d, 2);
    if (strlen($d) === 10 && preg_match('/^[6-9]/', $d)) return '91' . $d;
    return null;
}
