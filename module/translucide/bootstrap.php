<?php
/** À inclure à la fin de config.php, par le propriétaire du site. */
if (!isset($GLOBALS['root'], $GLOBALS['theme']) || !is_dir(__DIR__)) {
    return;
}
if (defined('DENDRILA_TRANSLUCIDE_BOOTSTRAPPED')) {
    return;
}
define('DENDRILA_TRANSLUCIDE_BOOTSTRAPPED', true);
$GLOBALS['dp_previous_after_get_tag'] = $GLOBALS['after_get_tag'] ?? '';
$GLOBALS['after_get_tag'] = 'dendrila-privacy/translucide/hook.php';
require_once __DIR__ . '/integration.php';
