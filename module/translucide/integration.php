<?php
require_once dirname(__DIR__) . '/render.php';

function dp_t_escape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function dp_t_config(): array
{
    $file = dirname(__DIR__) . '/config.php';
    if (!is_file($file)) {
        return ['site'=>'mon-site', 'version'=>'1', 'categories'=>[], 'services'=>[], 'native_mode'=>'report'];
    }
    $cfg = require $file;
    return is_array($cfg) ? $cfg : [];
}

function dp_t_assets(): string
{
    $path = '/' . trim((string)($GLOBALS['path'] ?? ''), '/');
    $theme = (string)($GLOBALS['theme'] ?? '');
    if (!preg_match('/^[a-zA-Z0-9_-]+$/D', $theme)) {
        throw new RuntimeException('Thème non pris en charge.');
    }
    return rtrim($path, '/') . '/theme/' . $theme . '/dendrila-privacy';
}

function dp_t_native(): array
{
    $names = [
        'google_analytics'=>['Google Analytics','Le script Google Tag Manager peut être chargé avant le choix.'],
        'matomo_url'=>['Matomo','Configuration native conditionnée au cookie analytics ; vérifier les exemptions et requêtes.'],
        'plausible'=>['Plausible','Chargement natif direct ; vérifier la configuration et les transferts.'],
        'plausible_id'=>['Plausible','Chargement natif direct ; vérifier la configuration et les transferts.'],
        'facebook_api_id'=>['Meta / Facebook','SDK et option cookie native ; vérifier la connexion sociale si utilisée.'],
    ];
    $result = [];
    foreach ($names as $key=>$details) {
        if (!empty($GLOBALS[$key])) {
            $result[] = ['key'=>$key, 'name'=>$details[0], 'note'=>$details[1]];
        }
    }
    return $result;
}

/** Neutralisation uniquement sur le rendu public d'index.php ; le fichier de configuration reste intact. */
function dp_t_disable_native(): void
{
    foreach (dp_t_native() as $item) {
        $GLOBALS[$item['key']] = '';
    }
}

function dp_t_is_admin(): bool
{
    // Do not trust the browser's auth cookie; validate the real session and current DB rights.
    if (empty($_SESSION['uid']) || empty($_SESSION['token']) || empty($_SESSION['expires']) ||
        (int)$_SESSION['expires'] <= time() || empty($GLOBALS['pub_hash']) ||
        !function_exists('ip') || empty($GLOBALS['connect']) || !empty($GLOBALS['ip_security'])) {
        return false;
    }
    $uid = (int)$_SESSION['uid'];
    if ($uid < 1 || !is_string($_SESSION['token'])) {
        return false;
    }
    $expected = hash('sha256', $_SESSION['uid'] . $_SESSION['expires'] . ip() .
        ($_SERVER['HTTP_USER_AGENT'] ?? '') . ($_SERVER['SERVER_NAME'] ?? '') . $GLOBALS['pub_hash']);
    if (!hash_equals($expected, $_SESSION['token'])) {
        return false;
    }
    $table = (string)($GLOBALS['table_user'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_]+$/D', $table)) {
        return false;
    }
    $result = $GLOBALS['connect']->query("SELECT auth, token FROM " . $table . " WHERE id=" . $uid . " AND state='active' LIMIT 1");
    $row = $result ? $result->fetch_assoc() : false;
    if (!$row || !in_array('edit-admin', explode(',', (string)$row['auth']), true)) {
        return false;
    }
    return ($GLOBALS['security'] ?? '') !== 'high' || (is_string($row['token']) && hash_equals($row['token'], $_SESSION['token']));
}

function dp_t_footer_markup(array $config): string
{
    ob_start();
    $public = array_intersect_key($config, array_flip(['site','version','categories','services']));
    dendrila_privacy_render($public, dp_t_assets());
    return (string)ob_get_clean();
}

function dp_t_inject(string $html, string $markup): string
{
    // Keep the entire original document byte-for-byte, apart from the appended block.
    $pos = strripos($html, '</body>');
    if ($pos === false || stripos($html, '<html') === false || strpos($html, 'data-dp-root') !== false) {
        return $html;
    }
    return substr($html, 0, $pos) . $markup . substr($html, $pos);
}
