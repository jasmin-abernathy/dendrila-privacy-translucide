# Sécurité

Dendrila Privacy est une alpha indépendante. Seule la branche `main` reçoit actuellement des corrections ; aucune durée de support n’est garantie. Testez sur une copie de votre site avant déploiement, et sauvegardez le thème, la configuration et la base.

## Signaler une vulnérabilité

Ne publiez pas une vulnérabilité exploitable, une configuration réelle, un secret ou des données personnelles dans les issues publiques. Utilisez le signalement privé de vulnérabilité GitHub **s'il est disponible**, ou contactez Le Potager du Web par son [site officiel](https://lepotager.org/) pour convenir d'un canal privé. Indiquez la version, les prérequis, l'impact et une reproduction avec des données factices. Ne testez que les installations dont vous avez l'autorisation.

## Périmètre

- Les configurations techniques et les templates doivent être écrits par un développeur de confiance ; ce module ne désinfecte pas le HTML.
- Les paramètres juridiques sont stockés en base et non dans le HTML public. Protégez et sauvegardez la base comme toute autre donnée du site.
- La neutralisation des intégrations natives est optionnelle et ne bloque pas tous les chargements externes. L'audit ne vaut ni attestation de sécurité ni certification de conformité.
