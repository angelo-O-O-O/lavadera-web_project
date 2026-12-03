<?php
declare(strict_types=1);

$landingScript = $_SERVER['SCRIPT_NAME'] ?? '/client/index.php';
$landingPortal = basename(dirname($landingScript)) === 'admin' ? 'admin' : 'client';
require_once __DIR__ . '/' . $landingPortal . '/includes/auth.php';

$landingPortalBase = rtrim(dirname($landingScript), '/\\');
$landingProjectBase = rtrim(dirname($landingPortalBase), '/\\');
$landingClientUrl = static fn(string $path): string => $landingProjectBase . '/client/' . ltrim($path, '/');
$landingAdminUrl = static fn(string $path): string => $landingProjectBase . '/admin/' . ltrim($path, '/');
$landingAsset = static fn(string $path = ''): string => $landingClientUrl($path);
$landingHomeUrl = $landingPortalBase . '/index.php';
$landingLoginUrl = $landingPortalBase . '/login.php';
$landingSignupUrl = $landingClientUrl('signup.php');
$landingAccountUrl = $landingPortal === 'admin'
    ? $landingAdminUrl('app.php?page=dashboard')
    : $landingClientUrl('pages/machines.php');
$landingApiUrl = $landingClientUrl('api.php?action=');
$landingIsSignedIn = $landingPortal === 'admin'
    ? !empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'admin'
    : !empty($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'customer';
$landingEscape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$landingDb = static fn(): mysqli => $landingPortal === 'admin' ? admin_db() : client_db();
$landingSiteUrl = static function (string $path = '') use (
    $landingPortal,
    $landingPortalBase,
    $landingClientUrl,
    $landingLoginUrl,
    $landingSignupUrl,
    $landingAccountUrl,
    $landingHomeUrl,
    $landingApiUrl
): string {
    $path = trim($path, '/');
    if ($path === '') return $landingHomeUrl;
    if ($path === 'login') return $landingLoginUrl;
    if ($path === 'signup') return $landingSignupUrl;
    if ($path === 'account') return $landingAccountUrl;
    if (str_starts_with($path, 'api/')) return $landingApiUrl . rawurlencode(substr($path, 4));
    if ($path === 'logout') {
        return $landingPortal === 'admin'
            ? $landingPortalBase . '/includes/logout.php'
            : $landingClientUrl('includes/logout.php');
    }
    return $landingPortalBase . '/' . $path;
};

$isAdmin = $landingPortal === 'admin' && $landingIsSignedIn;
include __DIR__ . '/client/includes/landing.php';
