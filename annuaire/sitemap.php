<?php
// Plan du site des fiches, séparé de sitemap.xml (géré par blog-admin)
require __DIR__ . '/_lib/page.php';

$adresses = [['loc' => SITE . '/annuaire/', 'lastmod' => '']];
$page = 1;
do {
    $reponse = api_get('/annuaire', ['par_page' => 100] + ($page > 1 ? ['page' => $page] : []));
    if ($reponse['code'] !== 200) {
        http_response_code(503);
        header('Retry-After: 300');
        exit;
    }
    foreach ($reponse['data']['fiches'] ?? [] as $f) {
        $slug = texte($f['slug_name'] ?? '');
        if (preg_match('/^[a-z0-9-]+$/D', $slug)) {
            $date = substr(texte($f['mise_a_jour_le'] ?? ''), 0, 10);
            $adresses[] = ['loc' => SITE . '/annuaire/' . $slug, 'lastmod' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : ''];
        }
    }
    $pages = (int) ($reponse['data']['pagination']['pages'] ?? 1);
} while (++$page <= min($pages, 100));

header('Content-Type: application/xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($adresses as $a) {
    echo '  <url><loc>' . e($a['loc']) . '</loc>' . ($a['lastmod'] ? '<lastmod>' . $a['lastmod'] . '</lastmod>' : '') . "</url>\n";
}
echo "</urlset>\n";
