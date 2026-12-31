<?php
/** Administration indépendante, protégée par la session et les droits Translucide. */
ini_set('display_errors', '0');
$dp_root = dirname(__DIR__, 4);
if (!is_file($dp_root . '/config.php')) {
    http_response_code(404);
    exit;
}
chdir($dp_root);
ob_start();
try {
    require_once $dp_root . '/config.php';
} finally {
    ob_end_clean();
    ini_set('display_errors', '0');
}
require_once $dp_root . '/api/function.php';
// Do not invoke the installer if this is not an installed instance.
if (empty($GLOBALS['db_sqlite']) && empty($GLOBALS['db_server'])) {
    http_response_code(404);
    exit;
}
require_once $dp_root . '/api/db.php';
require_once __DIR__ . '/audit.php';
header('Cache-Control: private, no-store, max-age=0');
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'sha256-Ip+jy9Nai4m3sb9chH/5Qsi28sUyfH/pB7iTCTlEihE='; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
if (!dp_t_is_admin()) {
    http_response_code(403);
    echo 'Accès réservé à un administrateur Translucide authentifié.';
    exit;
}
$cfg = dp_t_config();
$native = dp_t_native();
require_once __DIR__ . '/legal.php';
require_once __DIR__ . '/settings.php';
$settings = dp_t_settings_read();
$hasPage = dp_t_has_settings_page();
$legal = null;
$legalError = false;
$notice = '';
if (empty($_SESSION['dp_legal_token'])) $_SESSION['dp_legal_token'] = bin2hex(random_bytes(32));
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (isset($_POST['create_legal']) || isset($_POST['save_settings']) || isset($_POST['create_settings']))) {
    if (!is_string($_POST['legal_token'] ?? null) || !hash_equals($_SESSION['dp_legal_token'], $_POST['legal_token'])) {
        http_response_code(403);
        exit('Requête refusée.');
    }
    try {
        if (isset($_POST['create_settings'])) {
            $notice = dp_t_settings_create();
            $hasPage = true;
        } elseif (isset($_POST['save_settings'])) {
            if (!$hasPage || !is_array($_POST['settings'] ?? null)) throw new RuntimeException('Paramètres indisponibles.');
            $settings = dp_t_settings_save($_POST['settings']);
            $cfg = dp_t_config();
            $notice = 'Paramètres enregistrés.';
        } else {
            if ($hasPage && is_array($_POST['settings'] ?? null)) {
                dp_t_page_rights();
                $settings = dp_t_settings_save($_POST['settings']);
                $cfg = dp_t_config();
            }
            $legal = dp_t_legal_create($cfg, $settings['sales'] ?? isset($_POST['sales']), $settings, isset($_POST['refresh_legal']));
        }
    }
    catch (DomainException $e) { $legalError = 'Droits Translucide de création et de modification de pages requis.'; }
    catch (Throwable $e) { $legalError = 'Action interrompue. Vérifiez le thème, la langue, les droits et les champs.'; }
}

$mode = ($cfg['native_mode'] ?? 'report') === 'block' ? 'block' : 'report';
$report = null;
$error = false;
if (($_GET['scan'] ?? '') === '1') {
    try { $report = dp_t_scan_database(); }
    catch (Throwable $e) { $error = true; }
}
$assets = dp_t_assets();
$e = 'dp_t_escape';
$home = '/' . trim((string)($GLOBALS['path'] ?? ''), '/') . '/';
$home = $home === '//' ? '/' : $home;
?>
<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dendrila Privacy — administration</title><link rel="stylesheet" href="<?= $e($assets) ?>/translucide/admin.css?v=0.2.4">
</head><body>
<header><div class="wrap"><a class="back" href="<?= $e($home) ?>">← Retour au site</a><h1>Dendrila Privacy</h1><p>Paramètres, audit et pages légales</p></div></header>
<main class="wrap">
<nav class="panel"><a href="#settings">Paramètres</a> · <a href="#audit">Audit</a> · <a href="#legal">Pages légales</a></nav>
<section class="panel" id="settings">
<h2>Page de paramétrage privée</h2>
<?php if (!$hasPage): ?>
<p>Créez la page privée dans Translucide. Elle sera accessible depuis le lien Dendrila Privacy en bas de chaque page lorsque vous êtes connecté avec les droits administrateur.</p>
<form method="post"><input type="hidden" name="legal_token" value="<?= $e($_SESSION['dp_legal_token']) ?>"><button name="create_settings" value="1">Créer la page de paramétrage</button></form>
<?php else: ?>
<p><a href="<?= $e(dp_t_settings_url()) ?>">Ouvrir la page de paramétrage privée</a>. Les informations ne sont pas incluses dans les pages publiques avant génération et publication des brouillons.</p>
<form method="post"><input type="hidden" name="legal_token" value="<?= $e($_SESSION['dp_legal_token']) ?>">
<p><label for="dp-mode">Intégrations natives</label><select id="dp-mode" name="settings[native_mode]"><option value="report"<?= $mode === 'report' ? ' selected' : '' ?>>Audit (sans blocage automatique)</option><option value="block"<?= $mode === 'block' ? ' selected' : '' ?>>Neutraliser les intégrations natives</option></select><small> Le mode audit ne bloque pas les intégrations natives ; utilisez-le pour diagnostiquer.</small></p>
<h3>Informations légales</h3>
<?php foreach (dp_t_settings_fields() as $key=>$label): ?><p><label for="dp-<?= $e($key) ?>"><?= $e($label) ?></label><textarea id="dp-<?= $e($key) ?>" name="settings[<?= $e($key) ?>]" rows="2" maxlength="3000"><?= $e($settings[$key] ?? '') ?></textarea></p><?php endforeach; ?>
<p><label><input type="checkbox" name="settings[sales]" value="1"<?= !empty($settings['sales']) ? ' checked' : '' ?>> Vente en ligne : générer aussi les CGV</label></p>
<p><label><input type="checkbox" name="refresh_legal" value="1"> Remplacer aussi le contenu des brouillons Dendrila encore désactivés (les modifications manuelles seront perdues si le marqueur de brouillon est conservé).</label></p>
<button name="save_settings" value="1">Enregistrer les paramètres</button> <button name="create_legal" value="1">Enregistrer et créer les brouillons légaux</button>
</form>
<?php endif; ?>
<?php if ($notice): ?><p role="status"><?= $e($notice) ?></p><?php endif; ?>
<?php if ($legalError): ?><p role="alert"><?= $e($legalError) ?></p><?php endif; ?>
</section>
<section class="panel">
<h2>Intégrations natives de Translucide</h2>
<p class="state <?= $mode === 'block' ? 'protected' : 'attention' ?>"><?= $mode === 'block' ? 'Neutralisation du rendu public activée' : 'Mode audit : intégrations natives inchangées' ?></p>
<?php if (!$native): ?><p>Aucun service natif optionnel renseigné dans la configuration.</p><?php else: ?>
<ul class="native"><?php foreach ($native as $item): ?><li><strong><?= $e($item['name']) ?></strong><span><?= $e($item['note']) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
<p>La page de paramétrage permet de neutraliser ces intégrations. Les services tiers ajoutés directement aux modèles ou aux contenus doivent être vérifiés séparément.</p>
</section>
<section class="panel" id="audit">
<h2>Liens, cartes et traceurs</h2>
<p>Analyse locale des contenus, menus, zones globales et fichiers du thème. Aucun site tiers n’est contacté.</p>
<form id="audit-form" method="get"><input type="hidden" name="scan" value="1"><button type="submit">Lancer l’audit</button> <output id="audit-status" role="status"></output></form>
<script>const f=document.getElementById("audit-form"),b=f.querySelector("button"),s=document.getElementById("audit-status");f.addEventListener("submit",()=>{s.textContent="Analyse en cours, veuillez patienter…";b.disabled=true});addEventListener("pageshow",()=>{s.textContent="";b.disabled=false});</script>
<?php if ($error): ?><p role="alert" class="attention">Échec de l’analyse. Vérifiez la connexion à la base de données.</p><?php elseif ($report !== null): ?>
<h3>Analyse terminée — <?= count($report['findings']) ?> résultat(s)</h3>
<?php if ($report['truncated']): ?><p class="attention">Analyse partielle : limite de volume atteinte. Utilisez aussi l’audit local complet.</p><?php endif; ?>
<?php if (!$report['findings']): ?><p>Aucune référence n’a été repérée dans les éléments analysés. Cela ne garantit pas l’absence de traceurs.</p><?php else: ?>
<div class="results"><?php foreach ($report['findings'] as $finding): ?>
<article class="result"><div><strong><?= $e($finding['service']) ?></strong><span class="tag"><?= $e($finding['risk']) ?></span></div>
<p class="domain"><?= $e($finding['host']) ?> · <?= $e($finding['kind']) ?></p><p class="location"><?= $e($finding['location']) ?></p></article>
<?php endforeach; ?></div>
<?php endif; ?>
<?php endif; ?>
<p class="note">Un lien externe seul ne prouve pas un suivi. Une carte intégrée, une vignette distante, un pixel ou une tuile cartographique peut transmettre des données avant interaction, même sans cookie. Vérifiez les requêtes réelles avant de conclure.</p>
</section>
<section class="panel" id="legal">
<h2>Pages légales — site français</h2>
<p>Créer les brouillons de mentions légales, de confidentialité et de cookies. Ils restent désactivés et ne remplacent jamais une page existante au même permalien. Vérifiez les obligations propres à votre activité, complétez les champs, puis publiez et ajoutez les liens au pied de page dans Translucide.</p>
<p>Pour générer les pages, <a href="#settings">renseignez les paramètres</a> ci-dessus.</p><?php if (!$hasPage): ?><form method="post"><input type="hidden" name="legal_token" value="<?= $e($_SESSION['dp_legal_token']) ?>"><p><label><input type="checkbox" name="sales" value="1"> Ajouter les CGV</label></p><button name="create_legal" value="1">Créer les brouillons vides</button></form><?php endif; ?>
<?php if ($legalError): ?><p role="alert"><?= $e($legalError) ?></p><?php elseif ($legal !== null): ?><ul><?php foreach ($legal as $slug=>[$title,$message]): ?><li><a href="<?= $e($home.$slug) ?>"><?= $e($title) ?></a> : <?= $e($message) ?></li><?php endforeach; ?></ul><?php endif; ?>
<p><a href="https://entreprendre.service-public.gouv.fr/vosdroits/F37351" rel="noreferrer">Obligations officielles</a> · <a href="https://www.cnil.fr/fr/rgpd-de-quoi-parle-t-on" rel="noreferrer">CNIL</a></p>
</section>
<section class="panel">
<h2>Cookies nécessaires à documenter</h2>
<ul><li>Session PHP et authentification (selon utilisation).</li><li>Langue, contraste renforcé et préférences de l’interface.</li><li>Préférences de confidentialité du module, si activé.</li></ul>
<p>Vérifiez les durées, finalités et conditions d’exemption. L’audit ne constitue pas une certification RGPD.</p>
</section>
<footer class="note"><a href="https://app.lepotager.org/soutenir/" rel="noreferrer">Soutenir le développeur</a></footer>
</main></body></html>
