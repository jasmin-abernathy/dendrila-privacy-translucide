<?php
/** Brouillons français, jamais publiés automatiquement. Administration uniquement. */
function dp_t_legal_pages(array $cfg, bool $sales): array
{
    $site = dp_t_escape($GLOBALS['sitename'] ?? '[nom du site]');
    $services = '';
    foreach ($cfg['services'] ?? [] as $s) {
        $services .= '<li>' . dp_t_escape($s['name'] ?? '') . ' : ' . dp_t_escape($s['description'] ?? '') . '</li>';
    }
    $pages = [
        'mentions-legales'=>['Mentions légales', '<h2>Éditeur</h2><p>Site : '.$site.'. [Identité ou raison sociale, forme juridique, adresse, contact, immatriculation, capital et TVA selon statut.]</p><p>Direction de publication : [nom].</p><h2>Hébergement</h2><p>[Nom ou société, adresse et téléphone de l’hébergeur.]</p><h2>Activité réglementée</h2><p>[Mentions spécifiques, si applicables.]</p>'],
        'politique-de-confidentialite'=>['Politique de confidentialité', '<h2>Responsable du traitement</h2><p>[Identité, contact et DPO le cas échéant.]</p><h2>Traitements de données</h2><p>[Pour chaque traitement : données, finalité, base juridique, destinataires, durée de conservation, caractère obligatoire ou facultatif et conséquences.]</p><h2>Transferts</h2><p>[Préciser les transferts hors EEE et garanties, s’il y en a.]</p><h2>Vos droits</h2><p>[Droits applicables, modalités d’exercice et retrait du consentement ; réclamation auprès de la CNIL.]</p><p>[Indiquer les décisions automatisées et leurs conséquences le cas échéant.]</p>'],
        'politique-de-cookies'=>['Cookies et traceurs', '<h2>Traceurs nécessaires</h2><p>[Décrire les cookies et stockages réellement nécessaires : noms, finalités, durées et responsables.]</p><h2>Services facultatifs déclarés</h2>'.($services ? '<ul>'.$services.'</ul>' : '<p>[Vérifier si des services facultatifs sont utilisés.]</p>').'<p>[Compléter les traceurs, fournisseurs, finalités, durées, accès aux données et conditions de consentement après audit.]</p><p><button type="button" data-dp-open>Gérer mes choix de confidentialité</button></p>'],
    ];
    if ($sales) $pages['conditions-generales-de-vente'] = ['Conditions générales de vente', '<h2>Vendeur et offre</h2><p>[Identité, coordonnées, caractéristiques, prix et taxes.]</p><h2>Commande, paiement et livraison</h2><p>[Modalités, délais, frais et modalités de réclamation.]</p><h2>Rétractation, garanties et litiges</h2><p>[Droit et formulaire de rétractation ou exceptions, garanties légales, médiation de la consommation et autres obligations propres à l’activité.]</p>'];
    return $pages;
}
function dp_t_legal_create(array $cfg, bool $sales): array
{
    $db = $GLOBALS['connect'];
    $table = (string)($GLOBALS['table_content'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_]+$/D', $table) || !in_array('fr', $GLOBALS['language'] ?? [], true) || !is_file($GLOBALS['root'].'tpl/page.php')) {
        throw new RuntimeException('Configuration non prise en charge.');
    }
    $uid = (int)$_SESSION['uid'];
    $users = (string)($GLOBALS['table_user'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_]+$/D', $users)) throw new RuntimeException('Droits indisponibles.');
    $rights = $db->query("SELECT auth FROM $users WHERE id=$uid AND state='active' LIMIT 1");
    $roles = $rights ? explode(',', (string)($rights->fetch_assoc()['auth'] ?? '')) : [];
    if (!in_array('add-page', $roles, true) || !in_array('edit-page', $roles, true)) throw new RuntimeException('Droits de création insuffisants.');
    $result = [];
    foreach (dp_t_legal_pages($cfg, $sales) as $slug=>[$title,$body]) {
        $row = $db->query("SELECT id FROM $table WHERE url='$slug' AND lang='fr' LIMIT 1");
        if (!$row) throw new RuntimeException('Lecture impossible.');
        if ($row->fetch_assoc()) { $result[$slug] = [$title, 'Déjà existant — conservé']; continue; }
        $json = json_encode(['title'=>$title,'texte'=>'<p><strong>Brouillon à compléter et vérifier avant publication.</strong></p>'.$body], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $t = $db->real_escape_string($title);
        $j = $db->real_escape_string($json);
        $insert = $db->query("INSERT INTO $table (state,lang,type,tpl,url,title,content,user_insert,date_insert) VALUES ('deactivate','fr','page','page','$slug','$t','$j',$uid,CURRENT_TIMESTAMP)");
        $result[$slug] = [$title, $insert ? 'Brouillon créé' : 'Non créé — vérifier les pages existantes'];
    }
    return $result;
}
