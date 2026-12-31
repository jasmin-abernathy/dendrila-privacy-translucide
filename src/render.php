<?php
/** Dendrila Privacy — adaptateur de thème PHP, sans accès WordPress/Translucide interne. */
function dendrila_privacy_render(array $config, string $assetBase): void
{
    // Do not emit anything for sites without optional services.
    if (empty($config['services']) || empty($config['categories'])) {
        return;
    }
    // Local assets only; the base is a developer-provided root-relative URL.
    if (!preg_match('~^/(?!/)[a-zA-Z0-9_/-]+$~D', $assetBase)) {
        throw new InvalidArgumentException('Dendrila Privacy : chemin local des assets requis.');
    }
    $json = json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    $base = htmlspecialchars(rtrim($assetBase, '/'), ENT_QUOTES, 'UTF-8');
    echo '<link rel="stylesheet" href="' . $base . '/privacy.css?v=0.2.4-1">';
    echo '<div data-dp-root><script type="application/json">' . $json . '</script></div>';
    echo '<script defer src="' . $base . '/privacy.js?v=0.2.4"></script>';
}
