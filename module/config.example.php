<?php
// Ne déclarer que les services réellement utilisés. Changer version si les finalités/services changent.
return [
    'site' => 'mon-site',
    // report : conserver les intégrations natives ; block : neutraliser leur rendu public.
    'native_mode' => 'report',
    'version' => '2026-12-30-1',
    'categories' => [
        // ['id'=>'media','label'=>'Contenus externes','description'=>'Afficher les contenus de tiers.'],
    ],
    'services' => [
        // ['id'=>'youtube','category'=>'media','name'=>'YouTube','description'=>'Lecture externe','policy'=>'https://policies.google.com/privacy?hl=fr'],
    ],
];
