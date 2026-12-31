<?php
// This is included in the documented index.php hook, not on ajax.admin.php.
$dp_old = $GLOBALS['dp_previous_after_get_tag'] ?? '';
if (is_string($dp_old) && $dp_old !== '' && $dp_old !== 'dendrila-privacy/translucide/hook.php') {
    // Preserve the exact prior hook, which was already trusted by the site owner.
    include_once $GLOBALS['root'] . $dp_old;
}
// The reserved native page never renders editorial content, even if accidentally activated.
if (($get_url ?? '') === 'dendrila-privacy-parametres' && dp_t_is_settings_page($res ?? [])) {
    if (!empty($GLOBALS['static']) || !dp_t_is_admin()) {
        header('Cache-Control: private, no-store');
        header('X-Robots-Tag: noindex, nofollow');
        http_response_code(403);
        exit('Accès réservé à un administrateur Translucide.');
    }
    require __DIR__ . '/admin.php';
    exit;
}
$dp_cfg = dp_t_config();
if (($dp_cfg['native_mode'] ?? 'report') === 'block') {
    dp_t_disable_native();
}
if (empty($ajax)) {
    $dp_markup = dp_t_footer_markup($dp_cfg);
    $dp_admin = '';
    // Session-dependent links must not enter the static build or a shared cache.
    if (empty($GLOBALS['static']) && !empty($_SESSION['uid']) && dp_t_is_admin()) {
        header('Cache-Control: private, no-store');
        $dp_admin = '<p class="tc"><a href="' . dp_t_escape((dp_t_has_settings_page() ? dp_t_settings_url() : dp_t_assets() . '/translucide/admin.php')) . '">Dendrila Privacy — administration</a></p>';
    }
    if ($dp_markup !== '' || $dp_admin !== '') {
        ob_start(static function ($html) use ($dp_markup, $dp_admin) {
            return dp_t_inject($html, $dp_markup, $dp_admin);
        });
    }
}
