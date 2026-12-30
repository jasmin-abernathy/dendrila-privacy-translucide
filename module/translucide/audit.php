<?php
require_once __DIR__ . '/integration.php';

function dp_t_service(string $host, string $path = ''): string
{
    static $known = null;
    if ($known === null) {
        $known = json_decode((string)file_get_contents(__DIR__ . '/services.json'), true);
        uksort($known, static function ($a, $b) { return strlen($b) <=> strlen($a); });
    }
    if (($host === 'google.com' || substr($host, -11) === '.google.com') && strpos($path, '/maps') === 0) {
        return 'Google Maps';
    }
    foreach ($known as $suffix=>$name) {
        if ($host === $suffix || substr($host, -strlen($suffix)-1) === '.' . $suffix) {
            return $name;
        }
    }
    return 'Service non identifié';
}

function dp_t_find_urls(string $value, string $location, string $kind, string $own, bool $inert = false): array
{
    $out = [];
    preg_match_all('~(?:https?:)?//[^\s<>"\']+~i', $value, $matches);
    $urls = $matches[0];
    if (!$urls && in_array($kind, ['lien','ping'], true) && strpos($value, '?') !== false) {
        $urls = [$value];
    }
    foreach ($urls as $url) {
        $parts = parse_url(strpos($url, '//') === 0 ? 'https:' . $url : $url);
        if (!is_array($parts)) { continue; }
        $host = strtolower((string)($parts['host'] ?? ''));
        $service = $host ? dp_t_service($host, (string)($parts['path'] ?? '')) : 'Lien interne';
        $risk = $inert ? 'Contenu différé à vérifier' : ($kind === 'lien' ? 'Navigation au clic' :
            ($kind === 'ping' ? 'Transmission au clic' : ($kind === 'indice' ? 'Indice à vérifier' : 'Chargement externe possible')));
        if ($host && $host !== $own) {
            $out[] = ['location'=>$location,'kind'=>$kind,'host'=>$host,'service'=>$service,'risk'=>$risk];
        }
        $names = [];
        foreach (explode('&', (string)($parts['query'] ?? '')) as $param) {
            $name = strtolower(urldecode(explode('=', $param, 2)[0]));
            if (preg_match('/^utm_[a-z0-9_]{1,30}$/D', $name) || in_array($name,['gclid','fbclid','msclkid','dclid','ttclid','mc_eid','_ga','igshid','yclid'],true)) {
                $names[] = $name;
            }
        }
        if ($names) {
            $out[] = ['location'=>$location,'kind'=>'Paramètres de suivi : ' . implode(', ',array_unique($names)),
                'host'=>$host ?: $own,'service'=>$service,'risk'=>'Suivi potentiel'];
        }
    }
    return $out;
}

function dp_t_scan_value($value, string $location, string $own, int $depth = 0): array
{
    if ($depth > 15) { return []; }
    if (is_array($value)) {
        $out = [];
        foreach ($value as $key=>$v) {
            // Menus and native theme fields store plain URL strings, not necessarily HTML.
            if (is_string($v) && strpos($v, '<') === false && is_string($key) &&
                preg_match('/^(href|link|url|lien)([-_].*)?$/i', $key)) {
                $out = array_merge($out, dp_t_find_urls($v, $location, 'lien', $own));
            } else {
                $out = array_merge($out, dp_t_scan_value($v, $location, $own, $depth+1));
            }
        }
        return $out;
    }
    if (!is_string($value) || $value === '' || strlen($value) > 2000000) { return []; }
    if (strpos($value, '<') === false) {
        return dp_t_find_urls($value, $location, 'indice', $own);
    }
    if (!class_exists('DOMDocument')) {
        return dp_t_find_urls($value, $location, 'indice', $own);
    }
    // Parse locally; never execute code, load files or resolve network entities.
    $doc = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    try {
        $doc->loadHTML('<?xml encoding="UTF-8">' . $value, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
    }
    $out = [];
    foreach ($doc->getElementsByTagName('*') as $node) {
        $tag = strtolower($node->tagName);
        $inert = false;
        for ($parent=$node; $parent instanceof DOMElement; $parent=$parent->parentNode) {
            if (strtolower($parent->tagName) === 'template') { $inert=true; break; }
        }
        if ($node->hasAttribute('data-video')) {
            $out[] = ['location'=>$location,'kind'=>'Vidéo native Translucide','host'=>'youtube-nocookie.com','service'=>'YouTube','risk'=>'Après clic ; vignette externe possible'];
        }
        foreach (['href','src','data-src','srcset','poster','action','ping','style','data-bg'] as $attr) {
            if (!$node->hasAttribute($attr)) { continue; }
            $kind = $attr === 'ping' ? 'ping' : ($attr === 'href' && in_array($tag,['a','area'],true) ? 'lien' : $tag . ':' . $attr);
            $out = array_merge($out, dp_t_find_urls($node->getAttribute($attr), $location, $kind, $own, $inert));
        }
        if ($tag === 'script' || $tag === 'style') {
            $out = array_merge($out,dp_t_find_urls($node->textContent,$location,'indice',$own,$inert));
        }
        if ($tag === 'iframe' && $node->hasAttribute('srcdoc')) {
            $out = array_merge($out,dp_t_scan_value($node->getAttribute('srcdoc'),$location,$own,$depth+1));
        }
    }
    return $out;
}

function dp_t_scan_database(): array
{
    $own = strtolower((string)($GLOBALS['domain'] ?? ''));
    $db = $GLOBALS['connect'];
    $all = [];
    $truncated = false;
    foreach (['table_content', 'table_meta'] as $type) {
        $table = (string)($GLOBALS[$type] ?? '');
        if (!preg_match('/^[a-zA-Z0-9_]+$/D',$table)) { throw new RuntimeException('Table non reconnue.'); }
        $sql = $type === 'table_content' ?
            "SELECT id, url, lang, state, content FROM $table ORDER BY id LIMIT 1001" :
            "SELECT id, type, cle, val FROM $table WHERE type IN ('nav','header','footer','global','tag-info') ORDER BY id LIMIT 1001";
        $rows = $db->query($sql);
        if (!$rows) { throw new RuntimeException('Lecture impossible.'); }
        $count = 0;
        while ($row = $rows->fetch_assoc()) {
            if (++$count > 1000 || count($all) > 5000) { $truncated=true; break; }
            if ($type === 'table_content') {
                $loc = 'Page ' . $row['url'] . ' (' . $row['lang'] . ', ' . $row['state'] . ')';
                $val = $row['content'] ?? '';
            } else {
                $loc = 'Zone ' . $row['type'] . ' #' . (int)$row['id'];
                $val = $row['val'] ?? '';
            }
            if (strlen((string)$val) > 2000000) { $truncated=true; continue; }
            $decoded = json_decode((string)$val,true);
            $all = array_merge($all,dp_t_scan_value(is_array($decoded)?$decoded:$val,$loc,$own));
        }
    }
    // Include source hints from the active theme, excluding configuration and our own module.
    $root = realpath(dirname(__DIR__, 2));
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    $count = 0;
    foreach ($files as $file) {
        $path = $file->getPathname();
        $rel = substr($path, strlen($root)+1);
        if (strpos($rel,'dendrila-privacy' . DIRECTORY_SEPARATOR) === 0 || $file->isLink() ||
            !$file->isFile() || !preg_match('/\.(php|js|css|html)$/i',$rel) || preg_match('/(^|\/)config/i',$rel)) { continue; }
        if (++$count > 200 || count($all) > 5000) { $truncated=true; break; }
        if ($file->getSize() > 2000000) { $truncated=true; continue; }
        $all = array_merge($all,dp_t_find_urls((string)file_get_contents($path),'Thème : ' . $rel,'indice',$own));
    }
    $unique = [];
    foreach ($all as $row) { $unique[json_encode($row)] = $row; }
    return ['findings'=>array_slice(array_values($unique),0,5000),'truncated'=>$truncated || count($unique)>5000];
}
