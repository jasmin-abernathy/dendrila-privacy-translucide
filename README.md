# Dendrila Privacy pour Translucide

Version 0.2.1 — alpha indépendante de Le Potager du Web, compatible par conception avec les thèmes PHP et sites statiques. Ce n'est pas une extension officielle du collectif Translucide. Aucun fichier du cœur du CMS n'est modifié. GPL-2.0-or-later.

## Principe : supprimer avant de demander

- Aucun bandeau si aucun service facultatif n'est déclaré ; ne pas en ajouter inutilement.
- Les services déclarés sont chargés uniquement depuis des éléments HTML inertes `template[data-dp-service]`, après accord correspondant à leur finalité.
- Choix par finalité, refus et acceptation de même importance, retrait permanent, conservation locale 180 jours, réinitialisation si la version de configuration change. GPC signifie refus de tous les services facultatifs dans cette édition.
- Audit statique local des sources et pages rendues, incluant cartes intégrées, tuiles, scripts, liens sortants, raccourcisseurs, paramètres de suivi et liens ping.
- Assistant documentaire local : brouillons de politique de confidentialité, inventaire de traceurs et mentions légales. Pas de publication automatique.

## Installation dans un thème Translucide

1. Copier le répertoire `module/` dans le thème actif, par exemple `theme/mon-theme/dendrila-privacy/`.
2. Copier `config.example.php` vers `config.php` dans ce dossier. Déclarer les finalités et services réellement présents, avec un identifiant unique pour chaque service et une version. Les informations de cette configuration sont publiques ; ne jamais y mettre de secret.
3. À la **fin** du `config.php` principal du CMS (après les réglages de thème et du hook), ajouter cette seule ligne PHP, en adaptant `default` au thème actif :

~~~php
require_once __DIR__ . '/theme/default/dendrila-privacy/translucide/bootstrap.php';
~~~

Le module utilise le hook natif `after_get_tag` et préserve le hook déjà configuré. Ne pas ajouter également l'ancien appel manuel au pied de page. Si vous migrez depuis 0.1.1, retirez cet appel. Le script est différé et sans dépendance. Pour un site statique, régénérer **toutes** les pages après installation ou modification et contrôler leurs chemins. Ne pas mettre en cache une administration.

L'administration est accessible via `/theme/default/dendrila-privacy/translucide/admin.php` (adapter thème et sous-dossier), réservée aux comptes actifs ayant le droit `edit-admin` et une session Translucide valide. Le lien apparaît aussi sur les pages PHP pour ces comptes. Si le site utilise une restriction IP personnalisée `ip_security`, l'accès est volontairement refusé dans cette alpha. L'audit reste en lecture seule et ne contacte aucun tiers.

Par défaut, `native_mode = report` signale Google Analytics, Plausible, Matomo et Facebook configurés dans le CMS sans les modifier. Le mode `block` désactive leur intégration native sur le rendu public, sans toucher à la configuration du CMS ni aux connexions sociales côté serveur ; cela peut supprimer le suivi natif et certaines fonctions Facebook. Pour réintroduire un service soumis à consentement, le déclarer dans Dendrila et le déplacer dans un template inerte. Le module ne transforme pas automatiquement les liens ou cartes existants.

4. Remplacer les intégrations facultatives existantes par des blocs inertes placés dans les modèles. Ne laisser aucune version active parallèle, aucun préchargement, pixel ou appel dynamique autonome. Exemple pour une carte :

~~~html
<p>Cette carte est hébergée par un service externe.
  Son affichage peut lui transmettre des informations de navigation.</p>
<button type="button" data-dp-open>Gérer les contenus externes</button>
<template data-dp-service="carte">
  <iframe title="Carte interactive" src="https://www.openstreetmap.org/export/embed.html?bbox=6.1%2C49.1%2C6.2%2C49.2"
          width="600" height="400" loading="lazy"></iframe>
</template>
~~~

Déclarer le service `carte` et sa finalité dans la configuration, uniquement si un consentement est nécessaire selon les traitements effectivement réalisés. Pour Leaflet ou autre bibliothèque de cartes, placer également l'initialisation et les appels vers les tuiles externes dans un bloc inerte. Une carte entièrement locale peut rester hors consentement si aucun traceur soumis à consentement n'est utilisé. Un simple lien vers une carte n'est pas équivalent à une carte intégrée ; retirer les paramètres de suivi superflus et les attributs ping, expliquer à l'utilisateur le départ vers un service tiers si utile.

**YouTube natif de Translucide :** son gestionnaire de clic remplace le bouton vidéo par une iframe. Pour les intégrations soumises à consentement, remplacer la structure et le déclencheur du thème par le bloc `template` ci-dessus et un bouton de gestion ; ne pas laisser le gestionnaire natif lancer directement le tiers. La structure native utilise notamment `data-video` et peut charger une vignette distante ; elle est signalée par l’audit.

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

Cet outil déclenche de vraies requêtes, y compris vers des fournisseurs tiers présents sur le site. Il ne clique sur aucun lien, n'accepte aucun consentement, ne remplit aucun formulaire et ne garde pas les valeurs des cookies ou les URLs complètes. Il liste les domaines réellement sollicités, le type de ressource, les noms et attributs des cookies et les noms des clés de stockage accessibles. Une carte peut transmettre des données sans cookie ; les requêtes de tuiles sont donc signalées. Tester séparément les pages contenant une carte, vidéo ou formulaire. Les liens sortants ne sont pas suivis automatiquement : les indications de l'audit statique doivent être interprétées selon leur comportement. Ne pas utiliser sur des pages privées ou non autorisées.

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
- La recette automatisée utilise le code Translucide fourni (commit 98ca035af8b8067b674c059e04b5f24a2809876f), une base SQLite factice et le thème par défaut. Une recette sur une copie de chaque thème réel, les réglages spécifiques de l’hébergement et les requêtes réseau restent requises avant production. L’audit d’administration se limite à 1 000 lignes par table, 200 fichiers et 5 000 résultats ; il peut manquer des références construites dynamiquement ou hors de ces zones.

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

La recette navigateur utilise uniquement des services locaux factices, en six largeurs d'écran. Elle couvre blocage initial, refus conservé, consentement granulaire, acceptation globale, retrait, version de politique et GPC. PHP 7.4+ visé ; test sur version disponible en CI.
