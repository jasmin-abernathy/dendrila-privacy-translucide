# Contribuer à Dendrila Privacy pour Translucide

Le projet est indépendant de Translucide. Les contributions, demandes de fonctionnalités et rapports de bogues concernant ce module sont à ouvrir dans son propre dépôt GitHub, non dans celui du CMS. Le code de ce module a été développé avec assistance d’IA ; la charte du CMS demande des contributions au cœur sans IA. Respectez ce choix.

- Préférez la suppression des traceurs à l’ajout d’un mécanisme de consentement.
- Évitez les dépendances d’exécution, les requêtes superflues et le code ajouté aux pages publiques. Ne modifiez pas le cœur de Translucide.
- Modifiez les sources dans `src/`, régénérez `module/` avec `npm run build`, puis exécutez les tests décrits dans le README. Les fichiers installables doivent rester reproductibles et respecter les budgets de poids en CI.
- Utilisez des exemples fictifs, des domaines réservés et des fixtures locales. Ne publiez jamais de sauvegarde, données personnelles, jeton, configuration réelle ou rapport brut.
- Pour un bogue, indiquez la version du module, du CMS et de PHP, le type de base, le thème et des étapes reproductibles sur une instance de test. Pour une vulnérabilité, suivez [SECURITY.md](SECURITY.md).

Les contributions au code de Dendrila Privacy sont proposées sous la licence GPL-2.0-or-later du projet. Les éléments tiers conservent leurs licences respectives.
