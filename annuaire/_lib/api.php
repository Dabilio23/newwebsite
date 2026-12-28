<?php
// Lecture de l'API publique de la plateforme, avec cache sur disque.

const CACHE_FRAIS = 300;    // 5 minutes
const CACHE_SECOURS = 3600; // copie servie au plus 1 heure si l'API ne répond pas

function url_api(): ?string
{
    $url = getenv('DABILIO_API_URL');
    if (!$url) {
        $fichier = dirname(__DIR__, 2) . '/.env';
        $lignes = is_readable($fichier) ? file($fichier, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) : [];
        foreach ($lignes as $ligne) {
            $p = explode('=', trim($ligne), 2);
            if (count($p) === 2 && trim($p[0]) === 'DABILIO_API_URL') {
                $url = trim($p[1], " \t\"'");
                break;
            }
        }
    }
    return $url && preg_match('#^https?://#i', $url) ? rtrim($url, '/') : null;
}

function dossier_cache(): string
{
    $dossier = sys_get_temp_dir() . '/dabilio-annuaire-' . substr(md5(__DIR__), 0, 8);
    if (!is_dir($dossier)) {
        @mkdir($dossier, 0700, true);
    }
    return $dossier;
}

/**
 * Retourne ['code' => 200|404|422|503, 'data' => ?array].
 * 503 : API non configurée, injoignable ou réponse inexploitable.
 */
function api_get(string $chemin, array $params = []): array
{
    $base = url_api();
    if ($base === null) {
        error_log('annuaire: DABILIO_API_URL absente ou invalide');
        return ['code' => 503, 'data' => null];
    }

    $url = $base . $chemin . ($params ? '?' . http_build_query($params) : '');
    $cache = dossier_cache() . '/' . hash('sha256', $url) . '.json';
    $age = is_file($cache) ? time() - filemtime($cache) : null;
    $copie = $age !== null ? json_decode((string) file_get_contents($cache), true) : null;

    if (is_array($copie) && $age < CACHE_FRAIS) {
        return ['code' => 200, 'data' => $copie];
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 6,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);
    $corps = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $data = is_string($corps) ? json_decode($corps, true) : null;

    if ($code === 200 && is_array($data) && (isset($data['fiche']) || isset($data['fiches']))) {
        $tmp = $cache . '.' . getmypid();
        if (@file_put_contents($tmp, $corps) !== false) {
            @rename($tmp, $cache);
        }
        if (random_int(1, 50) === 1) {
            foreach (glob(dossier_cache() . '/*') ?: [] as $f) {
                if (time() - filemtime($f) > CACHE_SECOURS) {
                    @unlink($f);
                }
            }
        }
        return ['code' => 200, 'data' => $data];
    }

    // Fiche masquée ou recherche refusée : la copie ne doit plus être servie
    if ($code === 404 || $code === 422) {
        @unlink($cache);
        return ['code' => $code, 'data' => null];
    }

    error_log("annuaire: API indisponible (code $code)");
    if (is_array($copie) && $age < CACHE_SECOURS) {
        return ['code' => 200, 'data' => $copie];
    }
    return ['code' => 503, 'data' => null];
}
