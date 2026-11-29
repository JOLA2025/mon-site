# SOLUGED — Version PHP / MySQL (WampServer) avec Contrôle d'Accès RBAC Strict

## Matrice des Rôles (RBAC)
1. **Administrateur (`BEAC-ADM-001` / Code `BEAC2026`)** :
   - Accès total : Téléverser, Modifier, Supprimer, Consulter, Télécharger, Gérer les agents habilités et Consulter le journal d'audit.
2. **Économiste-Archiviste (`BEAC-ARC-002` / Code `BEAC2026`)** :
   - Peut **téléverser** de nouveaux documents et **modifier** les documents existants (métadonnées Tri-Axe et fichier).
   - N'a pas accès au téléchargement/consultation publique ni à l'administration des comptes.
3. **Économiste-Consultant (`BEAC-CON-003` / Code `BEAC2026`)** :
   - Peut uniquement **rechercher, consulter et télécharger** les documents archivés.
   - Ne peut ni téléverser, ni modifier, ni supprimer de documents.
