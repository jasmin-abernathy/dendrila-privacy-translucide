<?php
/** Native page entry, private fields stored separately from editorial content. */
function dp_t_settings_fields(): array
{
    return [
        'editor'=>'Éditeur : identité, statut, adresse, immatriculation, capital et TVA selon statut',
        'contact'=>'Contact public et contact pour l’exercice des droits',
        'director'=>'Direction de publication',
        'host'=>'Hébergeur : nom, adresse et téléphone',
        'activity'=>'Activité réglementée : mentions spécifiques',
        'controller'=>'Responsable du traitement et DPO le cas échéant',
        'processing'=>'Traitements : données, finalités, bases légales, destinataires, durées et caractère obligatoire',
        'transfers'=>'Transferts hors EEE, garanties ou absence de transfert',
        'rights'=>'Modalités d’exercice des droits, retrait, décisions automatisées le cas échéant',
        'cookies'=>'Traceurs nécessaires : noms, finalités, durées et responsables',
        'optional'=>'Traceurs facultatifs : fournisseurs, durées, accès aux données et conditions',
        'sales_terms'=>'Conditions de vente : offre, commande, prix, livraison, garanties, rétractation et médiation',
    ];
}

function dp_t_settings_create(): string
{
    dp_t_page_rights();
    $db = $GLOBALS['connect'];
    $table = $GLOBALS['table_content'];
    $q = $db->query("SELECT content FROM $table WHERE url='dendrila-privacy-parametres' AND lang='fr' LIMIT 1");
    if (!$q) throw new RuntimeException('Lecture impossible.');
    $row = $q->fetch_assoc();
    if ($row) {
        if (!dp_t_is_settings_page($row)) throw new RuntimeException('Permalien déjà utilisé.');
        return 'Page privée déjà disponible.';
    }
    $uid = (int)$_SESSION['uid'];
    $json = '{"title":"Dendrila Privacy — paramètres","dp_private_settings":true}';
    $json = $db->real_escape_string($json);
    if (!$db->query("INSERT INTO $table (state,lang,type,tpl,url,title,content,user_insert,date_insert) VALUES ('deactivate','fr','page','page','dendrila-privacy-parametres','Dendrila Privacy — paramètres','$json',$uid,CURRENT_TIMESTAMP)")) throw new RuntimeException('Création impossible.');
    return 'Page privée créée.';
}

function dp_t_settings_save(array $input): array
{
    $saved = [];
    foreach (dp_t_settings_fields() as $key=>$label) {
        $value = $input[$key] ?? '';
        if (!is_string($value) || strlen($value)>3000) throw new InvalidArgumentException('Champ trop long ou invalide.');
        $saved[$key] = trim($value);
    }
    $saved['sales'] = isset($input['sales']);
    $saved['native_mode'] = ($input['native_mode'] ?? '') === 'block' ? 'block' : 'report';
    $table = (string)($GLOBALS['table_meta'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_]+$/D',$table)) throw new RuntimeException('Table non reconnue.');
    $db = $GLOBALS['connect'];
    $json = $db->real_escape_string(json_encode($saved,JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
    if (!$db->query("REPLACE INTO $table (id,type,cle,val) VALUES (0,'dp-private','settings','$json'),(0,'dp-private','native_mode','".$saved['native_mode']."')")) throw new RuntimeException('Enregistrement impossible.');
    return $saved;
}
