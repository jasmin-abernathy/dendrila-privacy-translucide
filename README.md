# Dendrila Privacy pour Translucide

Version 0.2.5 — alpha indépendante développée par Le Potager du Web. Ce module de thème n’est ni une extension officielle ni une version dérivée du CMS Translucide. Aucun fichier du cœur du CMS n’est modifié. Le code de Dendrila Privacy est publié sous [GPL-2.0-or-later](LICENSE).

**Pourquoi un module à part ?** La [charte de contribution de Translucide](https://framagit.org/translucide/Translucide/-/blob/master/contributing.md) privilégie un cœur léger, sans dépendance superflue, et des modules de thème pour les besoins non essentiels. Un site sans traceurs facultatifs n’a pas à conserver un gestionnaire de consentement. Dendrila Privacy peut servir à l’audit ponctuel, puis être retiré si le site ne dépend pas de son mécanisme de consentement. Il a été développé avec assistance d’IA, contrairement au mode de contribution au cœur préconisé par Translucide ; il est donc proposé séparément, sans demande d’intégration au CMS.

### Poids et périmètre

| Fichiers installables (0.2.5) | Poids |
| --- | ---: |
| Module complet, hors configuration propre au site | 46 484 octets |
| CSS et JavaScript publics minimisés | 10 097 octets |
| CSS et JavaScript publics, gzip (niveau 9, hors HTML/configuration et en-têtes HTTP) | 4 093 octets |

Aucune dépendance d’exécution supplémentaire et aucune télémétrie du module. Les outils de développement et les tests restent hors du dossier installé. Si aucun service facultatif n’est déclaré, les deux ressources publiques ne sont pas injectées ; le hook effectue toutefois une lecture locale des paramètres de neutralisation. Les chiffres ci-dessus ne représentent pas une mesure de l’empreinte environnementale ni le coût des services externes.

**État :** alpha testée sur le thème par défaut et SQLite ; les autres thèmes, bases de données et modes d’export statique demandent une recette propre à chaque site. L'installation est destinée à des personnes ayant accès aux fichiers du thème. Voir [les limites](#limites--recette-avant-production).

## Principe : supprimer avant de demander

- Aucun bandeau si aucun service facultatif n'est déclaré ; ne pas en ajouter inutilement.
- Les services déclarés sont chargés uniquement depuis des éléments HTML inertes `template[data-dp-service]`, après accord correspondant à leur finalité.
- Choix par finalité, refus et acceptation de même importance, retrait permanent, conservation locale 180 jours, réinitialisation si la version de configuration change. GPC signifie refus de tous les services facultatifs dans cette édition.
- Audit statique local des sources et pages rendues, incluant cartes intégrées, tuiles, scripts, liens sortants, raccourcisseurs, paramètres de suivi et liens ping.
- Assistant documentaire local : brouillons de politique de confidentialité, inventaire de traceurs et mentions légales. Pas de publication automatique.

## Installation pas à pas

Dendrila Privacy est un **module de thème**, pas un plugin WordPress ni une extension à activer dans un gestionnaire Translucide. Il ne modifie pas le cœur du CMS. Une installation standard de Translucide avec son thème actif et un accès aux fichiers est nécessaire.

- PHP 7.4+ pour le module ; utilisez une version de PHP prise en charge par votre installation Translucide. La recette est faite sous PHP 8.5 avec SQLite. DOM est recommandé pour l'audit HTML ; le module utilise le pilote de base déjà employé par le CMS.
- Un compte Translucide disposant du droit `edit-admin` est nécessaire pour consulter l'audit.
- Un accès SFTP, SSH ou gestionnaire de fichiers de l'hébergeur suffit. **Node.js, npm, Python et WordPress ne sont pas nécessaires** pour installer les fichiers prêts à l'emploi.
- Testez d'abord sur une copie de votre site ; sauvegardez le `config.php` principal, le thème et la base.

Vous pouvez essayer le fonctionnement sur le [laboratoire de démonstration](https://test-translucide.lepotager.org/), avec des scénarios de démonstration locaux et des exemples d’intégrations externes ; n’autorisez ces dernières que si vous souhaitez effectivement les charger.

### 1. Télécharger le module

Dans le [dépôt GitHub](https://github.com/jasmin-abernathy/dendrila-privacy-translucide), utilisez **Code → Download ZIP** (aucun compte GitHub requis). Décompressez l'archive. Seul le dossier `module/` est nécessaire pour l'installation : ne transférez pas `src/`, `tools/`, `tests/`, l'archive de test du CMS ou les dépendances de construction sur le serveur.

### 2. Repérer le thème et copier les fichiers

Ouvrez le fichier `config.php` situé à la racine de Translucide. Repérez la valeur de `$GLOBALS['theme']`. Si elle vaut `default`, le thème actif est `theme/default/`.

À l'aide du gestionnaire de fichiers ou de SFTP, copiez le dossier `module/` dans le thème actif et renommez-le en `dendrila-privacy`. Le résultat doit ressembler à ceci :

~~~text
racine-du-site/
├── config.php                    # configuration principale Translucide
├── index.php
└── theme/
    └── default/
        └── dendrila-privacy/
            ├── config.example.php
            ├── privacy.js
            ├── privacy.css
            ├── render.php
            └── translucide/
                ├── bootstrap.php
                └── admin.php
~~~

Si le thème porte un autre nom, remplacez `default` par son nom exact partout dans la suite. Cette installation ne doit pas créer un dossier supplémentaire `dendrila-privacy/module/`.

### 3. Créer la configuration du module

Dans `theme/default/dendrila-privacy/`, dupliquez `config.example.php` sous le nom `config.php` (sans écraser un fichier existant). À ne pas confondre avec le `config.php` principal du CMS.

Conservez initialement `native_mode` à `report` et les tableaux `categories` et `services` vides. Remplacez `mon-site` par un identifiant unique de site composé de lettres minuscules, chiffres, tirets ou underscores, commençant par une lettre. Aucune clé secrète dans ce fichier : les informations de services sont destinées au navigateur.

### 4. Activer le module dans le CMS

Dans le **config.php principal**, ajoutez la ligne suivante tout à la fin, après la définition du thème, de la racine `$GLOBALS['root']` et des hooks. Placez-la avant l’éventuel `?>` final (ou ajoutez-la directement à la fin d'un fichier PHP sans fermeture).

~~~php
require_once __DIR__ . '/theme/default/dendrila-privacy/translucide/bootstrap.php';
~~~

Si vous utilisez un autre thème, adaptez ce chemin. Sauvegardez le fichier et ouvrez votre site pour vous assurer qu'il répond normalement. Le module utilise le hook natif `after_get_tag` et conserve l'éventuel hook préexistant. Ne pas ajouter aussi l'ancien appel manuel au pied de page. Si vous migrez depuis 0.1.1, retirez cet appel.

### 5. Créer la page de gestion privée et effectuer un premier audit

Connectez-vous normalement à Translucide via le bouton d'édition du site, avec un compte administrateur disposant du droit `edit-admin`. Ouvrez ensuite le lien « Dendrila Privacy — administration » en bas de page ou l'adresse suivante (adaptez le nom de domaine, le sous-dossier éventuel et le thème) :

~~~text
https://mon-site.fr/theme/default/dendrila-privacy/translucide/admin.php
~~~

Cliquez sur **Créer la page de paramétrage** (droits natifs `edit-admin`, `add-page`, `edit-page` requis). Le module crée une page Translucide désactivée au permalien `dendrila-privacy-parametres` et la protège par vérification de session et droits, même si elle est activée par erreur. N’ajoutez pas cette page au menu public. À chaque page du site, le lien Dendrila Privacy affiché au compte administrateur permet d’y revenir. Le lien direct ci-dessus reste utilisable comme accès de secours.

Cliquez sur **Lancer l'audit**. Le message « Analyse en cours, veuillez patienter… » apparaît ; laissez la page ouverte jusqu'au rapport « Analyse terminée » ou au message d'échec. Pas d'e-mail ni de suivi de progression réseau. Le rapport examine les intégrations natives, les contenus, menus, zones globales et fichiers du thème. Il distingue navigation au clic, chargement externe possible, paramètres de suivi et ressources différées. Il ne contacte aucun tiers et ne modifie aucun contenu.

Si votre site utilise `ip_security` (restriction IP personnalisée), l'accès à cette administration est volontairement refusé dans cette alpha : utilisez l'audit local décrit plus bas. Sur un site statique, le lien d'administration n'est pas injecté dans les pages exportées ; utilisez l'adresse directe sur l'instance PHP connectée.

### 6. Corriger les services signalés

Par défaut, le mode `report` **ne bloque rien automatiquement**. Il permet de recenser les services sans perturber le site. Si l'audit signale des intégrations natives Google Analytics, Plausible, Matomo ou Facebook à neutraliser, sélectionnez **Neutraliser les intégrations natives** dans la page privée et enregistrez. Ce choix enregistré prend le dessus sur `native_mode` du fichier de configuration.


Cette option désactive leur intégration native dans le rendu public, sans réécrire la configuration du CMS ni les connexions sociales côté serveur. Vérifiez le fonctionnement des services que vous souhaitez conserver, notamment Facebook. Pour réintroduire un service soumis à consentement, configurez-le dans Dendrila et installez un template inerte. Le module ne transforme pas automatiquement les liens ou cartes existants.

**Exemple complet pour une carte facultative.** Dans le `config.php` du module, déclarez la finalité et le service (adaptez les informations à la carte réellement utilisée) :

~~~php
<?php
return [
    'site' => 'mon-site',
    'version' => '1',
    'native_mode' => 'block',
    'categories' => [
        ['id' => 'media', 'label' => 'Contenus externes',
         'description' => 'Afficher les cartes hébergées par des tiers.'],
    ],
    'services' => [
        ['id' => 'carte', 'category' => 'media',
         'name' => 'OpenStreetMap',
         'description' => 'Affichage de la carte et transmission de données de navigation au fournisseur.',
         'policy' => 'https://osmfoundation.org/wiki/Privacy_Policy'],
    ],
];
~~~

Dans le modèle de thème de confiance contenant la carte, remplacez l'iframe active par :

~~~html
<p>Cette carte est hébergée par un service externe.
  Son affichage peut lui transmettre des informations de navigation.</p>
<button type="button" data-dp-open>Gérer les contenus externes</button>
<template data-dp-service="carte">
  <iframe title="Carte interactive" src="https://www.openstreetmap.org/export/embed.html?bbox=6.1%2C49.1%2C6.2%2C49.2"
          width="600" height="400" loading="lazy"></iframe>
</template>
~~~

L'identifiant `carte` doit correspondre exactement à celui du service. Ne laissez aucune version active parallèle, aucun préchargement, pixel ou appel dynamique autonome. Pour Leaflet ou une autre bibliothèque, placez aussi l'initialisation et les appels vers les tuiles dans un bloc inerte. Ne déclarez que les services réellement utilisés et soumis à consentement au regard de leurs traitements. Une carte locale sans traceur facultatif n'a pas besoin d'un bandeau ; un simple lien vers une carte doit être distingué d'une carte chargée dans la page. Retirez les paramètres de suivi superflus et les attributs ping.

**YouTube natif de Translucide :** son gestionnaire de clic remplace le bouton vidéo par une iframe. Pour les intégrations soumises à consentement, remplacez la structure et le déclencheur du thème par le bloc `template` et un bouton de gestion ; ne laissez pas le gestionnaire natif lancer directement le tiers. La structure native utilise notamment `data-video` et peut charger une vignette distante ; elle est signalée par l'audit.

### 7. Vérifier avant publication

1. Si aucun service facultatif n'est déclaré, ne vous attendez pas à voir un bandeau ; l'administration reste utilisable.
2. Videz le cache du site et ouvrez une fenêtre de navigation privée. Si des services sont déclarés, les choix doivent apparaître et aucune ressource placée en template inerte ne doit être chargée avant consentement.
3. Dans les outils développeur du navigateur (Réseau et Stockage), vérifiez les requêtes et traceurs. Cliquez sur **Tout refuser**, rechargez et contrôlez que le refus est mémorisé.
4. Cliquez sur **Gérer mes choix de confidentialité**, autorisez une finalité, vérifiez que seules ses ressources se chargent.
5. Retirez votre consentement : vérifiez la disparition des ressources et des cookies/stockages de première partie explicitement déclarés.
6. Sur un site statique, régénérez **toutes** les pages après installation, modification ou désinstallation et contrôlez le HTML généré, les ressources et les chemins sur chaque type de page. Ne mettez pas l'administration en cache.

### Mise à jour et désinstallation

- **Mise à jour :** sauvegardez et conservez votre `dendrila-privacy/config.php`. Remplacez les autres fichiers par le nouveau `module/`. Ne modifiez pas les fichiers minimisés ; adaptez le thème et la configuration propres au site. Incrémentez la version de configuration uniquement lorsque les services/finalités changent en sorte que les visiteurs puissent choisir à nouveau.
- **Désinstallation :** retirez la ligne `require_once` ajoutée au `config.php` principal, puis retirez le dossier `dendrila-privacy/`. Remplacez les templates et boutons Dendrila par des alternatives sûres (par exemple une carte locale ou un simple lien), sans réactiver par inadvertance les traceurs natifs. Vérifiez ces derniers et régénérez l'export statique le cas échéant.
- **Dépannage :** en cas de page blanche ou d'erreur PHP, retirez temporairement la ligne d'inclusion, vérifiez l'arborescence et les logs PHP. En cas de 403 sur l'administration, vérifiez le compte actif, le droit `edit-admin`, la session et l'absence de restriction IP personnalisée. Si les choix n'apparaissent pas malgré des services déclarés, vérifiez leurs identifiants, les catégories, la politique CSP et le chargement de `privacy.js`.

## Audit ponctuel ou gestion permanente

Un site qui ne dépend pas du module pour neutraliser les traceurs ou recueillir et retirer le consentement peut réaliser un audit ponctuel, puis désinstaller le module selon la procédure ci-dessus. Il est également possible d'utiliser l'audit local sans installer l'extension. Répétez les vérifications après toute modification des intégrations. Conservez les réglages et les pages légales utiles, et vérifiez que la page de paramétrage reste désactivée. Si des services facultatifs dépendent du module pour leur blocage, conservez-le actif : un audit ponctuel ne remplace pas un mécanisme de consentement. Les composants d'administration ne sont pas téléchargés par les visiteurs.

## Audit local

Python 3.10+ sur le poste du développeur, sans dépendance externe :

~~~sh
python3 tools/audit.py /chemin/vers/le/site --host mon-site.fr --output audit.json
~~~

Analyser les sources du thème **et** les HTML générés (mode statique). Les sources PHP/JS/CSS donnent des indices, pas des observations réseau. Le rapport évite de collecter les valeurs des paramètres de suivi. Les références externes sont classées par fournisseur connu ou service inconnu, avec fichier et ligne ; une navigation au clic est distinguée d'un chargement ou d'un élément inerte. Les cartes et fonds de carte distants sont signalés même s'ils ne créent aucun cookie : leur chargement peut transmettre l'adresse IP et des métadonnées. Un domaine détecté n'est jamais un verdict juridique.

Les configurations, dossiers cachés/cache/uploads/vendor et fichiers de plus de 2 Mo sont exclus ; les configurations et autres zones ignorées doivent être vérifiées manuellement. Aucun appel réseau, aucun suivi des redirections, aucune exécution des scripts. Vérifier également l'onglet Réseau/Stockage du navigateur, les appels serveur et les intégrations dynamiques en situation réelle. Un résultat vide ne garantit ni l'absence de traçage ni l'exemption de consentement.

## Audit navigateur optionnel

Pour observer le chargement **réel**, sur une page que vous êtes autorisé à tester, avec un navigateur vierge : 

~~~sh
python3 -m pip install playwright==1.62.0
python3 -m playwright install chromium
python3 tools/browser_audit.py https://mon-site.fr/ --authorized --output audit-reseau.json
~~~

Cet outil déclenche de vraies requêtes, y compris vers des fournisseurs tiers présents sur le site. Il ne clique sur aucun lien, n'accepte aucun consentement, ne remplit aucun formulaire et ne garde pas les valeurs des cookies ou les URLs complètes. Il liste les domaines réellement sollicités, le type de ressource, les noms et attributs des cookies et les noms des clés de stockage accessibles. Une carte peut transmettre des données sans cookie ; les requêtes de tuiles sont donc signalées. Tester séparément les pages contenant une carte, vidéo ou formulaire. Les liens sortants ne sont pas suivis automatiquement : les indications de l'audit statique doivent être interprétées selon leur comportement. Ne pas utiliser sur des pages privées ou non autorisées. Le rapport peut contenir des noms de domaines, fichiers et clés de stockage potentiellement privés : relisez-le avant de le partager.

## Documentation légale

~~~sh
cp examples/declaration.json declaration.json
# Renseigner les données réelles dans declaration.json, ne pas versionner ce fichier.
python3 tools/documentation.py declaration.json brouillon-confidentialite.md
~~~

Compléter les champs manquants et vérifier les informations avant publication manuelle dans Translucide. Ne pas publier les fichiers de travail contenant des données privées.

## Limites / recette avant production

- Le module d'exécution n'est **pas** un intercepteur universel : seuls les services explicitement placés dans des templates HTML inertes sont bloqués. Un script, une iframe, des tuiles, un préchargement ou un pixel laissé actif hors de ces templates échappe au module. Ne pas donner de garantie de conformité sur cette seule base.
- Les templates sont du code de thème de confiance, pas du HTML éditorial arbitraire. Le module n'est pas un mécanisme de désinfection.
- Le retrait supprime les éléments activés et recharge la page ; les données déjà envoyées ne peuvent pas être récupérées. Seuls les cookies de première partie (chemin /, sans Domain) et clés de stockage explicitement déclarés dans `cookies`/`storage` sont effacés ; vérifier les autres domaines, chemins et cookies HttpOnly auprès de chaque fournisseur. Ne jamais déclarer des clés de connexion ou de sécurité.
- Le reçu local contient uniquement la version, la date et les choix. Il ne constitue pas un registre opposable côté responsable de traitement. Conserver les versions des configurations, captures des interfaces et preuves des tests ; une stratégie de preuve complémentaire et proportionnée peut être nécessaire.
- La durée de 180 jours est une valeur de conception inspirée des recommandations CNIL, à adapter si nécessaire.
- Ni certification RGPD, ni conformité RGAA attestée, ni intégration officielle. Aucune télémétrie du module.
- La recette automatisée utilise le code Translucide fourni (commit 98ca035af8b8067b674c059e04b5f24a2809876f), une base SQLite factice et le thème par défaut (voir [provenance de la fixture](tests/fixtures/README.md)). Une recette sur une copie de chaque thème réel, les réglages spécifiques de l’hébergement et les requêtes réseau restent requises avant production. L’audit d’administration se limite à 1 000 lignes par table, 200 fichiers et 5 000 résultats ; il peut manquer des références construites dynamiquement ou hors de ces zones.

Sources : [CNIL — cookies et traceurs](https://www.cnil.fr/fr/cookies-et-autres-traceurs/regles/cookies/comment-mettre-mon-site-web-en-conformite), [mesure d'audience](https://www.cnil.fr/fr/cookies-solutions-pour-les-outils-de-mesure-daudience), [Translucide](https://framagit.org/translucide/Translucide), [charte de contribution (sans IA)](https://framagit.org/translucide/Translucide/-/blob/master/contributing.md), [Dendrila Privacy WordPress](https://github.com/jasmin-abernathy/dendrila-privacy).

## Construction légère

`src/` contient les sources lisibles ; `module/` contient exclusivement les fichiers installables, minimisés sans dépendance d’exécution. Les outils de construction, tests et archive du CMS ne font pas partie du module distribué. Les scripts et styles du site restent indépendants des outils d’administration : ceux-ci ne sont chargés qu’à l’ouverture du rapport.

~~~sh
npm ci --ignore-scripts --no-audit --no-fund
npm run build
npm run check:build
~~~

PHP CLI est nécessaire pour construire le module, mais le visiteur ne télécharge que le JS/CSS de consentement et la configuration utile. Le fichier `config.example.php` demeure lisible pour faciliter la configuration. Les tests de navigateur et d’intégration s’appliquent aux fichiers minimisés.

## Tests

~~~sh
node --check module/privacy.js
python3 -m unittest discover -s tests -p 'test_*.py'
php -l module/render.php
python3 -m pip install playwright==1.62.0
python3 -m playwright install chromium
python3 tests/browser.py
python3 tests/translucide.py
~~~

La recette navigateur utilise uniquement des services locaux factices, en six largeurs d'écran. Elle couvre blocage initial, refus conservé, consentement granulaire, acceptation globale, retrait, version de politique et GPC. PHP 7.4+ visé ; test sur la version disponible en CI, sans garantie de compatibilité sur toutes les versions.

### Pages légales (France)

1. Connectez-vous à Translucide, puis ouvrez le lien **Dendrila Privacy — administration** en bas de chaque page.
2. Si nécessaire, cliquez sur **Créer la page de paramétrage**. Rejoignez cette page privée par le même lien à chaque visite.
3. Renseignez les informations de l'éditeur, contact, hébergeur, responsable du traitement, traitements et traceurs. Les paramètres sont enregistrés en base dans une zone privée, jamais injectés dans le bandeau public. Cochez la vente en ligne pour les CGV.
4. Cliquez sur **Enregistrer les paramètres** pour reprendre plus tard, ou **Enregistrer et créer les brouillons légaux** pour créer trois pages désactivées (mentions légales, confidentialité et cookies) et les CGV facultatives. Les champs renseignés sont repris dans les brouillons.
5. Les permaliens existants sont conservés par défaut. Cocher « Remplacer aussi le contenu des brouillons Dendrila encore désactivés » remplace le contenu des brouillons identifiés par leur marqueur ; ne cochez pas cette option si vous les avez personnalisés. Les pages actives ne sont jamais modifiées.
6. Ouvrez les liens des brouillons, complétez et vérifiez les obligations propres à votre activité, publiez depuis Translucide, puis ajoutez leurs liens au pied de page. Les modèles ne garantissent pas la conformité.

Sur Translucide, le bouton « Gérer mes choix de confidentialité » reste flottant en bas à gauche pendant le défilement, puis rejoint sa place sous le contenu principal avant le pied de page.

Les contenus visuels différés (cartes, images, vidéos et autres médias dans un `template[data-dp-service]`) affichent un cadre avec un bouton d’autorisation ou de retrait pour leur finalité. Le cadre décrit les services de la finalité et donne accès à leur politique lorsqu’elle est renseignée. Les scripts seuls n’affichent pas de cadre. Le choix est enregistré comme dans le formulaire global, sans autoriser d’autres finalités ; le signal GPC reste prioritaire.

La page de gestion ne contient pas les données juridiques dans son contenu éditorial : elles sont conservées dans les métadonnées privées du module. La configuration technique des catégories/services et les intégrations différées restent déclarées dans le fichier de configuration et les modèles selon les instructions ci-dessus. Sur un site statique, utilisez l'administration PHP de l'instance d'origine ; ne publiez ni ne générez statiquement la page de gestion. En cas de mise à jour, remplacez les fichiers du module sans écraser `config.php`, puis créez la page privée depuis l'administration existante.

## Contribution et sécurité

Les retours sur ce projet indépendant sont bienvenus via [les issues du dépôt](https://github.com/jasmin-abernathy/dendrila-privacy-translucide/issues). Voir [CONTRIBUTING.md](CONTRIBUTING.md) et [SECURITY.md](SECURITY.md). Ne publiez pas de contenu privé, de configuration réelle, de rapport brut ni de secret.
