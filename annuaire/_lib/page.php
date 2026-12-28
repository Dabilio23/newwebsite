<?php
// Affichage. Toute valeur venant de l'API ou de l'adresse passe par e().

require __DIR__ . '/api.php';

const SITE = 'https://dabil.io';
const TYPES = ['ecole' => 'École', 'universite' => 'Université'];
const SECTEURS = ['prive' => 'Privé', 'public' => 'Public'];
const OPTIONS = ['cantine' => 'Cantine', 'internat' => 'Internat', 'transport' => 'Transport', 'activites' => 'Activités'];
const SYSTEMES = ['malagasy' => 'Malagasy', 'francais' => 'Français', 'anglais' => 'Anglais', 'americain' => 'Américain', 'autre' => 'Autre'];

function texte($v): string
{
    return is_scalar($v) ? trim((string) $v) : '';
}

function liste($v): array
{
    return is_array($v) ? array_values(array_filter(array_map('texte', $v), 'strlen')) : [];
}

function e($v): string
{
    return htmlspecialchars(texte($v), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function libelle(array $table, $cle): string
{
    return $table[texte($cle)] ?? texte($cle);
}

function lien_sur($v): ?string
{
    $v = texte($v);
    return preg_match('#^https?://#i', $v) ? $v : null;
}

function etiquettes(array $valeurs): string
{
    $h = '';
    foreach ($valeurs as $v) {
        $h .= '<span class="text-xs bg-zinc-100 text-zinc-600 rounded-full px-3 py-1 break-words max-w-full">' . e($v) . '</span>';
    }
    return $h === '' ? '' : '<div class="flex flex-wrap gap-2">' . $h . '</div>';
}

function badge(array $f): string
{
    return ($f['verifie'] ?? false) === true
        ? '<span class="inline-flex items-center gap-1 text-xs font-medium text-emerald-700 bg-emerald-50 rounded-full px-3 py-1"><iconify-icon icon="solar:verified-check-bold" width="14"></iconify-icon>Vérifié</span>'
        : '';
}

function debut_page(string $titre, string $description, ?string $canonique, bool $indexer = true, ?array $jsonld = null): void
{
    header('Content-Type: text/html; charset=UTF-8');
    ?><!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titre) ?></title>
    <meta name="description" content="<?= e($description) ?>">
<?php if (!$indexer): ?>
    <meta name="robots" content="noindex">
<?php endif; ?>
<?php if ($canonique): ?>
    <link rel="canonical" href="<?= e($canonique) ?>">
    <meta property="og:url" content="<?= e($canonique) ?>">
<?php endif; ?>
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($titre) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <link rel="icon" href="/public/logo.png">
<?php if ($jsonld): ?>
    <script type="application/ld+json"><?= json_encode($jsonld, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?php endif; ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&amp;display=swap" rel="stylesheet">
    <style>body { font-family: 'Inter', sans-serif; }</style>
</head>
<body class="bg-[#FAFAFA] text-zinc-900 antialiased overflow-x-hidden">
<?php readfile(__DIR__ . '/nav.html'); ?>
    <main class="max-w-7xl mx-auto px-6 pt-28 pb-20 min-h-[70vh]">
<?php
}

function fin_page(): void
{
    echo "    </main>\n";
    readfile(__DIR__ . '/footer.html');
    ?>
    <script>
        document.getElementById('menu-toggle').addEventListener('click', function () {
            document.getElementById('mobile-menu').classList.toggle('hidden');
        });
    </script>
</body>
</html>
<?php
}

function page_erreur(int $code, string $titre, string $message): void
{
    http_response_code($code);
    if ($code === 503) {
        header('Retry-After: 300');
    }
    debut_page("$titre | Dabilio", $message, null, false);
    ?>
        <div class="text-center py-20">
            <h1 class="text-3xl font-medium tracking-tight mb-4"><?= e($titre) ?></h1>
            <p class="text-zinc-500 mb-8"><?= e($message) ?></p>
            <a href="<?= $code === 404 ? '/annuaire/' : '/modules/annuaire.html' ?>" class="inline-block bg-[#170b30] text-white text-sm px-6 py-3 rounded-full"><?= $code === 404 ? "Retour à l'annuaire" : "Découvrir l'annuaire" ?></a>
        </div>
<?php
    fin_page();
}
