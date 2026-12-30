<?php
// Ne déclarer que les services réellement utilisés. Changer version si les finalités/services changent.
return [
    'site' => 'mon-site',
    'version' => '2026-12-30-1',
    'categories' => [
        ['id' => 'media', 'label' => 'Contenus externes', 'description' => 'Afficher les vidéos hébergées par des tiers.'],
    ],
    'services' => [
        ['id'=>'youtube','category'=>'media','name'=>'YouTube (Google)','description'=>'Lecture des vidéos et transmission de données à Google.','policy'=>'https://policies.google.com/privacy?hl=fr'],
    ],
];
