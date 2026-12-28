<?php
require __DIR__ . '/_lib/page.php';

function param(string $nom): string
{
    $v = $_GET[$nom] ?? '';
    return is_string($v) && preg_match('//u', $v) ? mb_substr(trim($v), 0, 100) : '';
}

$filtres = [];
foreach (['nom', 'region', 'ville', 'type', 'filiere', 'option'] as $cle) {
    if (param($cle) !== '') {
        $filtres[$cle] = param($cle);
    }
}
if (isset($filtres['type']) && !isset(TYPES[$filtres['type']])) {
    unset($filtres['type']);
}
if (isset($filtres['option']) && !isset(OPTIONS[$filtres['option']])) {
    unset($filtres['option']);
}
$page = max(1, min(10000, (int) param('page')));

$reponse = api_get('/annuaire', $filtres + ($page > 1 ? ['page' => $page] : []));
if ($reponse['code'] !== 200) {
    page_erreur(503, 'Annuaire indisponible', "L'annuaire est momentanément indisponible. Merci de réessayer dans quelques minutes.");
    exit;
}

$fiches = array_filter($reponse['data']['fiches'] ?? [], 'is_array');
$valeurs = $reponse['data']['filtres'] ?? [];
$total = (int) ($reponse['data']['pagination']['total'] ?? 0);
$pages = max(1, (int) ($reponse['data']['pagination']['pages'] ?? 1));

function adresse_liste(array $filtres, int $page): string
{
    $q = $filtres + ($page > 1 ? ['page' => $page] : []);
    return '/annuaire/' . ($q ? '?' . http_build_query($q) : '');
}

function choix(string $nom, string $vide, array $options, array $filtres): void
{
    $actuel = $filtres[$nom] ?? '';
    echo '<div class="relative"><select name="' . e($nom) . '" aria-label="' . e($vide) . '" class="appearance-none w-full min-w-0 h-12 border border-zinc-200 rounded-xl pl-4 pr-10 text-sm bg-white">';
    echo '<option value="">' . e($vide) . '</option>';
    foreach ($options as $valeur => $texte) {
        $valeur = (string) $valeur;
        echo '<option value="' . e($valeur) . '"' . ($valeur === $actuel ? ' selected' : '') . '>' . e($texte) . '</option>';
    }
    echo '</select><iconify-icon icon="solar:alt-arrow-down-linear" width="16" class="absolute right-4 top-4 pointer-events-none text-zinc-500"></iconify-icon></div>';
}

function en_options(array $valeurs): array
{
    return $valeurs ? array_combine($valeurs, $valeurs) : [];
}

debut_page(
    'Annuaire des établissements à Madagascar | Dabilio',
    "Trouvez une école ou une université à Madagascar : recherche par nom, région, ville, filière et option.",
    SITE . adresse_liste([], $page),
    !$filtres
);
?>
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 mb-6">
            <div>
                <h1 class="text-3xl md:text-4xl font-medium tracking-tight mb-2">Annuaire des établissements</h1>
                <p class="text-zinc-500">Écoles et universités à Madagascar.</p>
            </div>
            <a href="/modules/annuaire.html#formulaire-inscription" class="self-start sm:self-auto shrink-0 inline-flex items-center gap-2 bg-[#170b30] text-white text-sm px-6 py-3 rounded-full hover:bg-[#24114a] transition-colors">
                Référencer mon établissement
                <iconify-icon icon="solar:arrow-right-linear" width="16"></iconify-icon>
            </a>
        </div>

        <div class="grid gap-8 lg:grid-cols-[260px_minmax(0,1fr)] lg:items-start">
        <form method="get" action="/annuaire/" aria-label="Filtres" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-1 lg:sticky lg:top-24">
            <input type="search" name="nom" maxlength="100" value="<?= e($filtres['nom'] ?? '') ?>" placeholder="Nom de l'établissement" aria-label="Nom de l'établissement" class="w-full min-w-0 h-12 border border-zinc-200 rounded-xl px-4 text-sm bg-white">
            <?php
            choix('region', 'Toutes les régions', en_options(liste($valeurs['regions'] ?? [])), $filtres);
            choix('ville', 'Toutes les villes', en_options(liste($valeurs['villes'] ?? [])), $filtres);
            choix('type', 'Tous les types', TYPES, $filtres);
            // Masqué tant qu'aucune fiche publiée ne propose de filière
            if ($filieres = liste($valeurs['filieres'] ?? [])) {
                choix('filiere', 'Toutes les filières', en_options($filieres), $filtres);
            }
            choix('option', 'Toutes les options', OPTIONS, $filtres);
            ?>
            <div class="flex flex-wrap items-center gap-4 sm:col-span-2 lg:col-span-1 lg:flex-col lg:items-stretch lg:text-center">
                <button class="bg-[#170b30] text-white text-sm px-6 py-3 rounded-full">Rechercher</button>
                <?php if ($filtres): ?><a href="/annuaire/" class="text-sm text-zinc-500 underline">Effacer les filtres</a><?php endif; ?>
            </div>
        </form>

        <div class="min-w-0">
        <p class="text-sm text-zinc-500 mb-4"><?= $fiches ? $total . ($total > 1 ? ' établissements' : ' établissement') : 'Aucun établissement ne correspond à votre recherche.' ?></p>

        <div class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
        <?php foreach ($fiches as $f):
            $slug = texte($f['slug_name'] ?? '');
            if (!preg_match('/^[a-z0-9-]+$/', $slug)) continue; ?>
            <a href="/annuaire/<?= e($slug) ?>" class="block min-w-0 bg-white border border-zinc-200 rounded-2xl p-6 hover:shadow-lg transition-shadow">
                <span class="flex items-start justify-between gap-3 mb-4">
                <?php if ($logo = lien_sur($f['logo_url'] ?? null)): ?>
                    <img src="<?= e($logo) ?>" alt="" loading="lazy" class="w-14 h-14 rounded-xl object-contain bg-white border border-zinc-100">
                <?php else: ?>
                    <span class="w-14 h-14 rounded-xl bg-[#B3644D]/10 text-[#B3644D] flex items-center justify-center"><iconify-icon icon="solar:buildings-linear" width="26"></iconify-icon></span>
                <?php endif; ?>
                    <?= badge($f) ?>
                </span>
                <span class="block text-[#B3644D] text-xs uppercase mb-1"><?= e(libelle(TYPES, $f['type'] ?? '')) ?></span>
                <h2 class="text-lg font-medium mb-1 break-words"><?= e($f['nom'] ?? '') ?></h2>
                <p class="text-sm text-zinc-500 mb-4 break-words"><?= e(implode(', ', array_filter([texte($f['ville'] ?? ''), texte($f['region'] ?? '')]))) ?></p>
                <?= etiquettes(liste($f['filieres'] ?? [])) ?>
            </a>
        <?php endforeach; ?>
        </div>

        <?php if ($pages > 1): ?>
        <nav class="flex items-center justify-center gap-6 mt-10 text-sm" aria-label="Pagination">
            <?php if ($page > 1): ?><a href="<?= e(adresse_liste($filtres, $page - 1)) ?>" class="underline">Précédent</a><?php endif; ?>
            <span class="text-zinc-500">Page <?= $page ?> sur <?= $pages ?></span>
            <?php if ($page < $pages): ?><a href="<?= e(adresse_liste($filtres, $page + 1)) ?>" class="underline">Suivant</a><?php endif; ?>
        </nav>
        <?php endif; ?>
        </div>
        </div>
<?php
fin_page();
