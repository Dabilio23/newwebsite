<?php
// Test local uniquement : reproduit les règles de annuaire/.htaccess.
// DABILIO_API_URL=http://127.0.0.1:8002/api php -S localhost:8080 annuaire/_lib/router-local.php
if (PHP_SAPI !== 'cli-server') {
    exit;
}
$chemin = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$racine = dirname(__DIR__);
if ($chemin === '/annuaire/sitemap.xml') {
    require $racine . '/sitemap.php';
} elseif (preg_match('#^/annuaire/([a-z0-9-]+)$#D', $chemin, $m)) {
    $_GET['slug'] = $m[1];
    require $racine . '/fiche.php';
} else {
    return false;
}
