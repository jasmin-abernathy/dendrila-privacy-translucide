<?php
require __DIR__ . '/../module/render.php';
ob_start();
dendrila_privacy_render(['services'=>[]], '/theme/test');
if (ob_get_clean() !== '') { throw new RuntimeException('No service: no output'); }
ob_start();
dendrila_privacy_render(['site'=>'demo','version'=>'1','categories'=>[['id'=>'stats']], 'services'=>[['id'=>'a','name'=>'</script><script>alert(1)</script>']]], '/theme/test');
$html = ob_get_clean();
if (strpos($html, '</script><script>alert') !== false || strpos($html,'privacy.js?v=0.1.0') === false) { throw new RuntimeException('Unsafe output'); }
try {
    dendrila_privacy_render(['categories'=>[1],'services'=>[1]], '//example.test');
    throw new RuntimeException('External path accepted');
} catch (InvalidArgumentException $expected) {}
echo "PHP renderer OK\n";
