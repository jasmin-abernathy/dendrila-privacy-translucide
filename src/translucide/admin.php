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
<title>Dendrila Privacy — administration</title><link rel="stylesheet" href="<?= $e($assets) ?>/translucide/admin.css?v=0.2.1">
</head><body>
<header><div class="wrap"><a class="back" href="<?= $e($home) ?>">← Retour au site</a><h1>Dendrila Privacy</h1><p>Audit de confidentialité</p></div></header>
<main class="wrap">
<section class="panel">
<h2>Intégrations natives de Translucide</h2>
<p class="state <?= $mode === 'block' ? 'protected' : 'attention' ?>"><?= $mode === 'block' ? 'Neutralisation du rendu public activée' : 'Mode audit : intégrations natives inchangées' ?></p>
<?php if (!$native): ?><p>Aucun service natif optionnel renseigné dans la configuration.</p><?php else: ?>
<ul class="native"><?php foreach ($native as $item): ?><li><strong><?= $e($item['name']) ?></strong><span><?= $e($item['note']) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
<p>Le réglage <code>native_mode</code> dans la configuration du module permet de neutraliser ces intégrations. Les services tiers ajoutés directement aux modèles ou aux contenus doivent être vérifiés séparément.</p>
</section>
<section class="panel">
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
<section class="panel">
<h2>Cookies nécessaires à documenter</h2>
<ul><li>Session PHP et authentification (selon utilisation).</li><li>Langue, contraste renforcé et préférences de l’interface.</li><li>Préférences de confidentialité du module, si activé.</li></ul>
<p>Vérifiez les durées, finalités et conditions d’exemption. L’audit ne constitue pas une certification RGPD.</p>
</section>
<footer class="note"><a href="https://app.lepotager.org/soutenir/" rel="noreferrer">Soutenir le développeur</a></footer>
</main></body></html>
