<?php
require __DIR__ . '/_lib/page.php';

$slug = $_GET['slug'] ?? '';
$valide = is_string($slug) && preg_match('/^[a-z0-9-]{1,191}$/D', $slug);
$reponse = $valide ? api_get('/annuaire/' . $slug) : ['code' => 404, 'data' => null];

if ($reponse['code'] === 404) {
    page_erreur(404, 'Établissement introuvable', "Cette fiche n'existe pas ou n'est plus publiée.");
    exit;
}
$f = $reponse['data']['fiche'] ?? null;
if ($reponse['code'] !== 200 || !is_array($f)) {
    page_erreur(503, 'Annuaire indisponible', "La fiche est momentanément indisponible. Merci de réessayer dans quelques minutes.");
    exit;
}

$nom = texte($f['nom'] ?? '');
$type = libelle(TYPES, $f['type'] ?? '');
$lieu = implode(', ', array_filter([texte($f['ville'] ?? ''), texte($f['region'] ?? '')]));
$presentation = texte($f['presentation'] ?? '');
$description = $presentation !== ''
    ? mb_strimwidth(preg_replace('/\s+/u', ' ', $presentation), 0, 160, '...')
    : implode(' - ', array_filter([$nom, $type, $lieu]));
$canonique = SITE . '/annuaire/' . $slug;
$logo = lien_sur($f['logo_url'] ?? null);
$site = lien_sur($f['site_web'] ?? null);
$photos = array_values(array_filter(array_map('lien_sur', liste($f['photos'] ?? []))));
$telephone = texte($f['telephone'] ?? '');
$email = texte($f['email'] ?? '');
$adresse = texte($f['adresse'] ?? '');
$postuler = ($f['admission_ouverte'] ?? false) === true ? lien_sur($f['url_admission'] ?? null) : null;

$jsonld = array_filter([
    '@context' => 'https://schema.org',
    '@type' => ($f['type'] ?? '') === 'universite' ? 'CollegeOrUniversity' : 'School',
    'name' => $nom,
    'url' => $canonique,
    'description' => $presentation,
    'logo' => $logo,
    'image' => $photos,
    'telephone' => $telephone,
    'email' => $email,
    'sameAs' => $site,
    'address' => array_filter([
        '@type' => 'PostalAddress',
        'streetAddress' => $adresse,
        'addressLocality' => texte($f['ville'] ?? ''),
        'addressRegion' => texte($f['region'] ?? ''),
        'addressCountry' => 'MG',
    ]),
]);

function section(string $titre, string $contenu): void
{
    if ($contenu === '') {
        return;
    }
    echo '<section class="bg-white border border-zinc-200 rounded-2xl p-6"><h2 class="text-lg font-medium mb-3">' . e($titre) . '</h2>' . $contenu . '</section>';
}

function paragraphe($v): string
{
    // Échapper d'abord, puis convertir les retours à la ligne
    return texte($v) === '' ? '' : '<p class="text-sm text-zinc-600 leading-relaxed break-words">' . nl2br(e($v)) . '</p>';
}

function information(string $titre, string $contenu): string
{
    return $contenu === '' ? '' : '<div><p class="text-sm font-medium">' . e($titre) . '</p><p class="text-sm text-zinc-500 break-words">' . $contenu . '</p></div>';
}

debut_page("$nom" . ($lieu !== '' ? " - $lieu" : '') . ' | Annuaire Dabilio', $description, $canonique, true, $jsonld);
?>
        <a href="/annuaire/" class="inline-flex items-center gap-2 text-sm text-zinc-500 hover:text-zinc-900 mb-6">
            <iconify-icon icon="solar:arrow-left-linear" width="16"></iconify-icon> Retour à l'annuaire
        </a>

        <div class="bg-[#170b30] text-white rounded-3xl p-8 md:p-12 mb-6 flex flex-col md:flex-row md:items-center gap-6">
            <?php if ($logo): ?><img src="<?= e($logo) ?>" alt="Logo de <?= e($nom) ?>" class="w-20 h-20 rounded-2xl object-contain bg-white p-1"><?php endif; ?>
            <div class="flex-1 min-w-0">
                <p class="text-[#f2cc8f] text-xs uppercase mb-2"><?= e(implode(' - ', array_filter([$type, libelle(SECTEURS, $f['secteur'] ?? '')]))) ?></p>
                <h1 class="text-3xl md:text-4xl font-medium tracking-tight mb-2 break-words"><?= e($nom) ?></h1>
                <p class="text-white/70 mb-3 break-words"><?= e($lieu) ?></p>
                <?= badge($f) ?>
            </div>
            <?php if ($postuler): ?><a href="<?= e($postuler) ?>" rel="noopener" class="self-start md:self-center bg-white text-[#170b30] text-sm font-medium px-8 py-3.5 rounded-full">Postuler</a><?php endif; ?>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <div class="lg:col-span-2 space-y-6 min-w-0">
            <?php
            section('Présentation', paragraphe($presentation));
            section('Niveaux', etiquettes(liste($f['niveaux'] ?? [])));
            section('Système éducatif', etiquettes(array_map(function ($s) { return libelle(SYSTEMES, $s); }, liste($f['systemes_educatifs'] ?? []))));
            section('Filières', etiquettes(liste($f['filieres'] ?? [])));
            section('Options', etiquettes(array_map(function ($o) { return libelle(OPTIONS, $o); }, liste($f['options'] ?? []))));
            section('Langues', etiquettes(liste($f['langues'] ?? [])));
            if ($photos) {
                $images = '';
                foreach ($photos as $i => $p) {
                    $images .= '<img src="' . e($p) . '" alt="' . e("$nom - photo " . ($i + 1)) . '" loading="lazy" class="w-full h-56 object-cover rounded-xl">';
                }
                section('Photos', '<div class="grid gap-4 sm:grid-cols-2">' . $images . '</div>');
            }
            $admission = '';
            foreach (['admission_periode' => 'Période', 'admission_conditions' => 'Conditions', 'frais_scolarite' => 'Frais de scolarité'] as $cle => $titre) {
                if (texte($f[$cle] ?? '') !== '') {
                    $admission .= '<h3 class="text-sm font-medium mt-4 first:mt-0 mb-1">' . e($titre) . '</h3>' . paragraphe($f[$cle]);
                }
            }
            section('Admission', $admission);
            ?>
            </div>
            <aside class="min-w-0">
            <?php
            $contacts = information('Adresse', e(implode(', ', array_filter([$adresse, $lieu]))))
                . information('Téléphone', $telephone === '' ? '' : '<a class="underline" href="tel:' . e(preg_replace('/[^0-9+]/', '', $telephone)) . '">' . e($telephone) . '</a>')
                . information('Email', filter_var($email, FILTER_VALIDATE_EMAIL) ? '<a class="underline" href="mailto:' . e($email) . '">' . e($email) . '</a>' : e($email))
                . information('Site web', $site ? '<a class="underline" rel="nofollow noopener ugc" target="_blank" href="' . e($site) . '">' . e($site) . '</a>' : '');
            section('Contacts', $contacts === '' ? '' : '<div class="space-y-4">' . $contacts . '</div>');
            ?>
            </aside>
        </div>
<?php
fin_page();
