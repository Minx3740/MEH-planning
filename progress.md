# Rapport d’audit complet de l’application MEH

## 1. Résumé général

MEH est une application Laravel de gestion des plannings et activités organisée autour de trois rôles applicatifs :

- **ADMIN** : gestion des comptes, demandes, groupes, directions et catégories.
- **DIRECTEUR** : gestion des activités de sa propre direction.
- **SG** : consultation transversale des directions et gestion des activités qu’il crée.

Une partie significative des fonctionnalités prévues existe déjà : authentification, sessions, demandes de compte, gestion des utilisateurs, groupes, directions, catégories et opérations sur les activités. En revanche, les notifications, le partage, les pièces jointes téléchargeables, l’audit général, le calendrier alimenté par les données et plusieurs workflows référentiels ne sont pas encore raccordés.

Aucun fichier n’a été modifié pendant cet audit.

## 2. Technologies et architecture

### Technologies observées

| Élément | Technologie |
|---|---|
| Framework principal | Laravel 13 |
| Langage serveur | PHP 8.5 |
| Vue | Blade |
| JavaScript | JavaScript natif / ES modules |
| CSS | CSS personnalisé avec quelques références Tailwind |
| Calendrier | FullCalendar 7 |
| Base de développement | SQLite |
| Base de tests | SQLite isolée |
| Framework de test | PHPUnit 12 |
| Packages présents | Livewire 4.4.8 |

Livewire est installé, mais aucune utilisation Livewire significative n’a été trouvée dans les vues analysées. L’interface actuelle utilise principalement Blade, formulaires HTML et JavaScript natif.

### Architecture générale

Le flux est le suivant :

1. `routes/web.php` reçoit la requête.
2. Les middlewares vérifient l’authentification, le rôle ou la session.
3. Le contrôleur valide les données et vérifie les autorisations.
4. Les services métier gèrent les opérations sensibles.
5. Eloquent interagit avec la base.
6. Une vue Blade produit la réponse.

Les éléments principaux sont :

- Contrôleurs : `app/Http/Controllers/`
- Modèles : `app/Models/`
- Services : `app/Services/`
- Policies : `app/Policies/`
- Middleware : `app/Http/Middleware/`
- Vues : `resources/views/`
- Styles : `resources/css/meh.css`
- JavaScript : `resources/js/app.js`

## 3. Identité visuelle et design system

### Palette principale

| Usage | Couleur | Code |
|---|---|---|
| Fond principal | Bleu-gris très clair | `#F3F6FA` |
| Texte principal | Bleu nuit | `#172B43` |
| Sidebar | Bleu marine | `#142D49` |
| Sidebar secondaire | Bleu marine clair | `#254465` |
| Marque dorée | Or | `#E6B95E` |
| Texte secondaire | Gris bleu | `#68798E` |
| Bordures | Gris bleu clair | `#E2E8EF` |
| Cartes | Blanc | `#FFFFFF` |
| États actifs | Vert | `#315A3E`, fond `#F0F7F2` |
| États en attente | Marron doré | `#6F5927`, fond `#F8F4E9` |
| États rejetés | Rouge | `#7A3D3D`, fond `#FBF1F1` |
| États neutres | Gris bleu | `#596B7D`, fond `#F2F5F8` |

Les principales valeurs sont centralisées dans `resources/css/meh.css`.

### Typographie

- Police principale : Inter.
- Polices de secours : `ui-sans-serif`, `system-ui`, Segoe UI et sans-serif système.
- Titres principaux : 26 à 34 px.
- Titres de cartes : 15 px.
- Texte courant : 13 à 14 px.
- Labels et métadonnées : 10 à 12 px.
- Échelle hiérarchisée par tailles et lettres capitales pour les sous-titres.

### Style général

- Interface administrative professionnelle.
- Couleurs sobres inspirées du bleu marine et du gris.
- Bordures fines.
- Cartes avec arrondis de 12 à 16 px.
- Ombres légères.
- Peu de dégradés.
- États visuels codés par couleur et libellés.
- Navigation stable entre les espaces utilisateur.

## 4. Layouts et dispositions

### Layout connecté

Le layout principal est `resources/views/components/layouts/app.blade.php`.

Il comprend :

- Sidebar fixe de 258 px sur ordinateur.
- Barre supérieure.
- Zone centrale limitée à 1120 px.
- En-tête de page.
- Contenu du rôle.
- Menu mobile déroulant sous 900 px.

Composants utilisés :

- `Sidebar`
- `Topbar`
- `Navigation`
- `En-tête de page`

### Layout public

Le layout public est `resources/views/components/layouts/public.blade.php`.

Il comporte :

- En-tête horizontal.
- Marque MEH.
- Liens Connexion et Demande de compte.
- Carte centrale.
- Contenu limité à 1120 px.
- Disposition en colonne sur petit écran.

## 5. Inventaire complet des pages

### Pages publiques

| Page | Route | Source | Accès |
|---|---|---|---|
| Accueil | `/accueil` | `welcome.blade.php` | Public |
| Connexion | `/connexion` | `login.blade.php` | Invité |
| Demande de compte | `/demande-compte` | `create.blade.php` | Invité |

### Authentification et sessions

| Page | Route | Source | Accès |
|---|---|---|---|
| Liste des sessions | `/sessions` | `sessions.blade.php` | Utilisateur connecté |
| Déconnexion | POST `/deconnexion` | AuthenticatedSessionController | Utilisateur connecté |

La page des sessions utilise une table HTML simple sans le layout connecté général.

### Espace directeur

| Page | Route | Source |
|---|---|---|
| Tableau de bord directeur | `/directeur` | `director/home.blade.php` |
| Liste des activités | `/director/activities` | `director/activities/index.blade.php` |
| Archives | `/director/activities/archived` | `archived.blade.php` |
| Création d’activité | `/director/activities/create` | `activities/create.blade.php` |
| Modification d’activité | `/director/activities/{id}/update` | `activities/create.blade.php` |

Le tableau de bord contient actuellement un conteneur FullCalendar sans événements chargés.

### Espace SG

| Page | Route | Source |
|---|---|---|
| Tableau de bord SG | `/sg` | `dashboard/sg/home.blade.php` |
| Liste des directions | `/sg/directions` | `sg/directions/index.blade.php` |
| Activités d’une direction | `/sg/directions/{direction}` | `sg/directions/show.blade.php` |
| Création SG | `/sg/directions/{direction}/activities/create` | `activities/create.blade.php` |
| Modification SG | `/sg/directions/{direction}/activities/{id}/edit` | `activities/create.blade.php` |

### Espace administrateur

| Page | Route | Source |
|---|---|---|
| Tableau de bord | `/admin/dashboard` | `admin/dashboard.blade.php` |
| Utilisateurs | `/admin/users` | `admin/users/index.blade.php` |
| Création utilisateur | `/admin/users/create` | `admin/users/create.blade.php` |
| Détail utilisateur | `/admin/users/{user}` | `admin/users/show.blade.php` |
| Modification utilisateur | `/admin/users/{user}/edit` | `admin/users/edit.blade.php` |
| Sessions utilisateur | `/admin/users/{user}/sessions` | `admin/users/sessions.blade.php` |
| Demandes de compte | `/admin/account-requests` | `admin/account-requests/index.blade.php` |
| Détail demande | `/admin/account-requests/{accountRequest}` | `admin/account-requests/show.blade.php` |
| Groupes | `/admin/groups` | `admin/groups/index.blade.php` |
| Création/modification groupes | `/admin/groups/*` | Vues `admin/groups/` |
| Directions | `/admin/directions` | `admin/directions/index.blade.php` |
| Création/modification directions | `/admin/directions/*` | Vues `admin/directions/` |
| Catégories | `/admin/categories` | `admin/categories/index.blade.php` |
| Création/modification catégories | `/admin/categories/*` | Vues `admin/categories/` |

### Prototype séparé

Les routes `/exercice/*` correspondent à un exercice pédagogique basé sur `ExerciceCompte`.

- `ExerciceConnexionController.php`
- `exercice/connexion.blade.php`
- `ExerciceCompte.php`

Ce parcours n’appartient pas à l’authentification principale MEH.

## 6. Inventaire des composants

### Navigation

- Sidebar fixe.
- Topbar.
- Menu mobile sous forme de `<details>`.
- Liens actifs grâce à `aria-current`.
- Élément « Journaux d’activité » désactivé avec le statut « À venir ».

### Boutons

- Primaire : fond marine, texte blanc.
- Secondaire : fond blanc, bordure gris-bleu.
- Boutons d’action internes aux cartes.
- Boutons publics.
- Boutons pleine largeur sur certains écrans mobiles.

### Cartes

- Cartes de modules administrateur.
- Cartes statistiques.
- Cartes de directions.
- Cartes d’activités.
- Cartes de formulaires.
- Cartes publiques.

### Tableaux

- Tableaux administratifs avec défilement horizontal.
- Transformation mobile limitée à certaines colonnes pour la liste des utilisateurs.
- Pagination Laravel personnalisée.

### Badges

- Statuts : brouillon, publiée, archivée, active, inactive, en attente, approuvée, rejetée.
- Priorités : basse, normale, haute.
- Catégorie avec couleur.
- Archivée.
- Statut utilisateur.

### Formulaires

- Grilles en deux colonnes.
- Passage à une colonne sur mobile.
- Messages d’erreur contextuels.
- Résumé d’erreur pour les activités.
- Champs dynamiques pour les horaires.
- Sélecteur de couleur pour les catégories.
- Confirmation du mot de passe.
- Champs conservés après erreur via `old()`.

### États vides

- « Aucune activité à afficher ».
- « Aucune activité archivée ».
- « Aucun utilisateur ».
- « Aucune session active ».
- « Aucune direction ».

## 7. Inventaire des fonctionnalités

### Authentification

Implémentée dans `AuthenticatedSessionController.php`.

Fonctionnalités :

- Connexion par e-mail et mot de passe.
- Case « se souvenir de moi ».
- Création de session applicative.
- Déconnexion de la session courante.
- Mise à jour de la dernière connexion.
- Refus des comptes inactifs.
- Redirection selon le rôle.

Non implémentés :

- Mot de passe oublié.
- Double authentification.
- Verrouillage après cinq tentatives.

### Gestion des sessions

Implémentée côté serveur :

- Une même session peut exister sur plusieurs appareils.
- Révocation individuelle.
- Révocation depuis l’espace administrateur.
- Révocation lors de la désactivation d’un utilisateur.
- Mise à jour de la dernière activité.
- Déconnexion si la session n’existe plus.

La durée exacte de la validité glissante n’est pas totalement visible dans l’interface. Les données stockées existent, mais leur expiration automatique n’est pas raccordée dans une procédure indépendante complète.

### Demandes de compte

Implémentées :

- Demande publique pour SG ou DIRECTEUR.
- Direction obligatoire pour DIRECTEUR.
- Refus du rôle ADMIN dans la voie publique.
- Détection des demandes en doublon.
- Approbation par l’administrateur.
- Refus avec motif.
- Création du compte lors de l’approbation.
- Transaction et événement d’audit.

Sources principales :

- `AccountRequestController.php`
- `AccountRequestService.php`

### Gestion des utilisateurs

Fonctionnalités implémentées :

- Recherche par nom, prénom ou e-mail.
- Filtres par rôle, direction et statut.
- Création directe.
- Modification.
- Activation.
- Désactivation.
- Révocation globale des sessions.
- Révocation d’une session précise.
- Unicité du directeur actif par direction.
- Protection du dernier administrateur actif.
- Révocation des sessions à la désactivation.

Service principal : `UserAccountService.php`.

### Groupes et directions

Implémentés :

- Création et modification des groupes.
- Création et modification des directions.
- Association direction/groupe.
- Code et description optionnels pour une direction.
- Recherche et pagination.

Non implémentés :

- Suppression logique.
- Désactivation.
- Historisation des modifications organisationnelles.
- Historique des transferts.

### Catégories d’activités

Implémentées :

- Catégories globales.
- Catégories limitées à une direction.
- Nom, description, couleur et statut.
- Modification.
- Prévention des doublons dans le même périmètre.
- Catégorie système « Sans catégorie ».

Contrôleur : `CategorieController.php`.

### Activités

Fonctionnalités implémentées :

- Création en statut `DRAFT`.
- Champs titre, description, lieu, catégorie, dates, horaires et priorité.
- Responsables internes ou externes.
- Liens externes.
- Pièces jointes locales.
- Modification.
- Publication.
- Archivage.
- Désarchivage.
- Suppression logique.
- Historique en versions.
- Recherche limitée aux listes paginées.
- Cloisonnement directeur par direction.

Contrôleur : `ActivityController.php`.

Fonctionnalités prévues mais non disponibles :

- Chevauchements et avertissements.
- Report accessible depuis l’interface.
- Consultation détaillée d’une activité.
- Affichage calendrier alimenté par les données.
- Historique consultable dans l’interface.
- Restauration d’une version.
- Notification des changements.
- Suppression définitive depuis une corbeille.
- Export.

## 8. Analyse des formulaires

### Connexion

- E-mail : obligatoire.
- Mot de passe : obligatoire.
- Se souvenir de moi : facultatif.
- Validations côté serveur.
- Conservation de l’e-mail après erreur.

### Demande de compte

Champs :

- Nom.
- Prénom.
- E-mail.
- Téléphone.
- Mot de passe.
- Confirmation.
- Rôle demandé.
- Direction.

Comportements :

- Le mot de passe doit contenir au moins huit caractères.
- Direction obligatoire pour DIRECTEUR.
- Direction désactivée en liste si aucune direction n’existe.
- JavaScript synchronise dynamiquement l’obligation de la direction.

### Formulaire utilisateur administrateur

- Nom et prénom.
- E-mail.
- Téléphone.
- Rôle.
- Direction.
- Mot de passe initial.
- Confirmation.

Pour une modification :

- Mot de passe facultatif.
- En l’absence de modification, l’ancien mot de passe est conservé.
- JavaScript marque la direction comme obligatoire pour DIRECTEUR.

### Formulaire d’activité

Le formulaire comporte trois onglets :

1. Informations générales.
2. Responsables.
3. Documents et liens.

Champs principaux :

- Titre : obligatoire, 200 caractères maximum.
- Description.
- Catégorie.
- Lieu.
- Date de début.
- Date de fin.
- Option horaire.
- Heure de début.
- Heure de fin.
- Priorité basse, normale ou haute.
- Responsables personnes ou services.
- E-mail du responsable personne.
- Liens titre/URL.
- Pièces jointes.

Validation :

- Fin après ou égale au début.
- Fin impossible sans début.
- Heures obligatoires si les horaires sont activés.
- Formats `H:i`.
- Pour une activité publiée, début obligatoire.
- Les fichiers sont limités à 20 Mo individuellement et 100 Mo au total.
- Formats autorisés : PDF, Word, Excel, PowerPoint, JPG, JPEG, PNG et WebP.

### Groupes, directions et catégories

- Validation des champs requis.
- Unicité des noms.
- Code de direction unique.
- Catégories uniques dans leur périmètre.
- Couleur hexadécimale obligatoire.
- Aperçu dynamique de la couleur de catégorie.

## 9. Rôles et permissions

### Administrateur

Peut :

- Gérer les utilisateurs.
- Approuver/refuser les demandes.
- Activer/désactiver les comptes.
- Révoquer les sessions.
- Gérer les groupes, directions et catégories.
- Consulter les statistiques globales.

Ne peut pas accéder :

- Aux workflows complets du journal d’audit.
- Aux notifications internes non implémentées.

Contrôle principal : Gate `admin` dans `AppServiceProvider.php`.

### Directeur

Peut :

- Gérer les activités de sa direction.
- Créer, modifier, publier, archiver, désarchiver et supprimer ses activités.
- Consulter les archives de sa direction.

Ne peut pas :

- Consulter ou modifier une activité d’une autre direction.
- Gérer plusieurs directions.

Le contrôle serveur est effectué par `resolveActivityContext()` et `canAccessDirection()`.

### Secrétaire général

Peut :

- Consulter toutes les directions.
- Consulter les activités de toutes les directions.
- Créer une activité dans une direction sélectionnée.
- Modifier une activité via ses routes.

La `ActivityPolicy` limite normalement la gestion aux activités créées par le SG, mais les contrôleurs ne vérifient pas directement cette règle dans tous les cas. Cela doit être vérifié avant toute ouverture supplémentaire.

## 10. Analyse individuelle des espaces utilisateur

### Espace administrateur

- Sidebar avec six éléments, dont trois modules déjà opérationnels et trois domaines organisationnels.
- Tableau de bord avec statistiques utilisateurs.
- Module journaux affiché comme « À venir ».
- Module catégories opérationnel.
- Tables larges adaptées principalement aux écrans larges.
- Filtres persistants dans l’URL.

### Espace directeur

- Sidebar : accueil, activités, archives.
- Accueil avec calendrier provisoire.
- Page des activités avec statistiques.
- Cartes d’activité avec statuts, priorité et catégorie.
- Actions différentes selon le statut.
- Le bouton « Reporter » ne déclenche actuellement aucune action.

### Espace SG

- Sidebar : accueil, voir les directions.
- Page de synthèse des directions.
- Compteurs des activités et directeurs actifs.
- Détail d’une direction avec directeur affecté.
- Liste des activités de la direction.
- Possibilité de création et modification.

## 11. Parcours utilisateur

### Nouvel utilisateur

1. Accède à la demande de compte.
2. Choisit SG ou DIRECTEUR.
3. Soumet les informations.
4. Attend l’approbation.
5. L’administrateur approuve.
6. Peut se connecter.
7. Est redirigé vers son tableau de bord selon son rôle.

### Directeur

1. Se connecte.
2. Ouvre son espace.
3. Consulte les activités de sa direction.
4. Crée un brouillon.
5. Ajoute les informations générales.
6. Ajoute éventuellement responsables et ressources.
7. Publie l’activité.

### Administrateur

1. Se connecte.
2. Consulte les demandes.
3. Approuve ou refuse.
4. Gère les utilisateurs.
5. Désactive ou réactive les comptes.
6. Révoque les sessions.
7. Gère les catégories et l’organisation.

## 12. Navigation et interactions

- Tous les formulaires utilisent un rechargement HTTP.
- Aucun Fetch/Ajax principal n’a été trouvé.
- Les menus sont rendus par Blade.
- Les formulaires d’action utilisent CSRF.
- Les modifications utilisent les méthodes HTTP simulées `PUT`, `PATCH` ou `DELETE`.
- Les confirmations destructrices utilisent `confirm()`.
- Les onglets du formulaire d’activité sont gérés en JavaScript natif.
- FullCalendar est initialisé au chargement du DOM.
- Aucun événement n’est transmis au calendrier.

## 13. Responsive

### Desktop

- Sidebar fixe de 258 px.
- Contenu limité à 1120 px.
- Tableaux larges avec défilement horizontal.
- Formulaires en deux colonnes.

### Tablette

- Breakpoint principal à 900 px :
  - sidebar masquée ;
  - menu déroulant ;
  - grille en deux colonnes.

### Mobile

- Breakpoint à 600 px :
  - une colonne ;
  - boutons pleine largeur ;
  - filtres empilés ;
  - cartes empilées ;
  - table utilisateur simplifiée ;
  - certaines colonnes masquées.

### Limites

- Aucun test réel sur navigateur n’a été effectué.
- La vue des sessions reste une table HTML non stylisée.
- Les formulaires d’activité doivent être vérifiés visuellement sur petits écrans.
- Les grands tableaux peuvent rester difficilement utilisables malgré le défilement.

## 14. États de l’application

| État | Apparence | Comportement |
|---|---|---|
| Public | Carte centrale | Actions de connexion et demande |
| Demande en attente | Badge jaune | Décision admin possible |
| Demande approuvée | Badge vert | Compte créé |
| Demande refusée | Badge rouge | Aucun compte |
| Utilisateur actif | Badge vert | Peut se connecter |
| Utilisateur désactivé | Badge gris | Connexion refusée |
| Brouillon | Badge gris clair | Visible uniquement dans le périmètre autorisé |
| Publiée | Badge bleu/vert | Peut être modifiée sous certaines conditions |
| Archivée | Badge gris/bleu | Retirée des listes courantes |
| Aucun résultat | Bloc vide | Message explicatif |
| Erreur | Résumé rouge | Liste des erreurs |
| Succès | Message de statut | Confirmation avec redirection |

## 15. Cohérence UX/UI

### Points cohérents

- Palette stable.
- Navigation uniforme pour les rôles.
- Cartes et tableaux récurrents.
- Boutons primaires/secondaires cohérents.
- Messages d’état similaires.
- Badges récurrents.
- Sidebar et topbar communes.

### Incohérences

- Une partie des composants possède des styles récents très détaillés, tandis que certaines vues comme la liste des sessions restent basiques.
- Le tableau de bord administrateur contient des fautes et une structure HTML moins structurée.
- Le bouton « Reporter » est un bouton vide.
- La carte calendrier du directeur est plus une démonstration qu’un planning fonctionnel.
- Quelques éléments utilisent directement des balises PHP dans la vue au lieu des helpers Blade.
- Le menu indique « Journaux d’activité » comme à venir alors que des modèles et migrations d’audit existent.

## 16. Liaison front-end et back-end

### Création d’activité

- Vue : `activities/create.blade.php`
- Route : `POST /director/activities`
- Contrôleur : `ActivityController::store`
- Modèle : `Activity`
- Relations : `people`, `attachments`, `category`, `versions`
- Validation : contrôleur Laravel
- Historique : `ActivityVersionService`
- Stockage pièces jointes : disque local privé
- Base : tables `activities`, `activity_people`, `activity_attachments`, `activity_versions`

### Gestion utilisateur

- Vue : `admin/users/`
- Routes : `/admin/users/*`
- Contrôleur : `Admin\UserController`
- Service : `UserAccountService`
- Model : `User`
- Audit : `AccountAuditService`

### Sessions

- Contrôleur : `AuthenticatedSessionController`
- Middleware : `TrackUserSession`
- Service : `UserSessionService`
- Modèle : `UserSession`
- Identifiant stocké : hash SHA-256 de l’identifiant de session

## 17. Problèmes identifiés

### Critiques

1. **Écart SG/Policy sur les activités**
   - Localisation : `ActivityPolicy::manage` et `ActivityController::resolveActivityContext`.
   - Impact : une activité pourrait être modifiée par le SG par les routes même si elle n’a pas été créée par lui.
   - Priorité : critique.

2. **Absence de verrouillage temporel des rôles sur certaines routes**
   - Impact : certaines actions doivent être vérifiées comme des transactions métier plus strictes.
   - Priorité : élevée.

### Élevés

3. **Bouton Reporter non fonctionnel**
   - Localisation : `dashboard/partials/activity-list.blade.php`.
   - Impact : faux comportement visible.
   - Priorité : élevée.

4. **Calendrier non relié aux données**
   - Localisation : `director/home.blade.php` et `calendar.js`.
   - Impact : interface de calendrier sans événements ni interactions backend.
   - Priorité : élevée.

5. **Pièces jointes sans route de téléchargement**
   - Impact : les métadonnées et fichiers peuvent être enregistrés sans accès protégé en lecture.
   - Priorité : élevée.

6. **Notifications sans parcours utilisateur**
   - Les tables et modèles existent, mais aucune liste, lecture ou suppression n’est visible.
   - Priorité : élevée.

### Moyens

7. **Page des sessions non intégrée au layout**
   - Table HTML basique.
   - Typo « Révoked » visible dans certains états.
   - Priorité : moyenne.

8. **Absence de mot de passe oublié**
   - Conforme au référentiel comme à définir techniquement, mais prévu dans les besoins.
   - Priorité : moyenne.

9. **Absence de verrouillage après cinq tentatives**
   - Priorité : moyenne.

10. **Historique d’activités non consultable**
   - Les versions sont enregistrées, mais aucune interface de consultation/comparaison n’existe.
   - Priorité : moyenne.

11. **Absence de corbeille dédiée**
   - La suppression utilise SoftDeletes, mais aucune interface de restauration ou suppression définitive n’est proposée.
   - Priorité : moyenne.

12. **Erreurs dans les libellés visibles**
   - Exemple : « Statistic globale des utilsateurs ».
   - Priorité faible.

### Responsables possibles

- `User.php`
- `ActivityPolicy.php`
- `AuthenticatedSessionController.php`
- `ActivityController.php`

## 18. Améliorations proposées

1. Centraliser les règles d’actions sur les activités dans `ActivityPolicy` ou dans une politique dédiée.
2. Ajouter une vue de détail d’activité.
3. Brancher FullCalendar sur les activités publiées.
4. Implémenter le report dans l’interface.
5. Ajouter une vue d’historique et comparaison des versions.
6. Intégrer une corbeille avec restauration.
7. Ajouter une page protégée de lecture/téléchargement des pièces jointes.
8. Développer les notifications internes.
9. Implémenter l’audit général de navigation.
10. Ajouter la récupération du mot de passe.
11. Implémenter le verrouillage après cinq essais.
12. Corriger les fautes visibles.
13. Unifier la page des sessions avec le layout principal.
14. Ajouter des tests end-to-end.

## 19. Tableau récapitulatif

| Domaine | État |
|---|---|
| Architecture Laravel | Implémentée |
| Authentification | Implémentée |
| Sessions | Implémentée |
| Demandes de compte | Implémentée |
| Gestion des utilisateurs | Implémentée |
| Gestion des groupes | Implémentée |
| Gestion des directions | Implémentée |
| Catégories | Implémentée |
| CRUD activités | Partiel |
| Publications | Implémentée |
| Archives | Implémentée |
| Suppression logique | Implémentée |
| Historique des versions | Partiel côté serveur |
| Partage | Préparé seulement |
| Invitations | Préparé seulement |
| Notifications | Préparé seulement |
| Pièces jointes | Création côté serveur seulement |
| Calendrier | Interface statique seulement |
| Chevauchements | Non implémenté |
| Journal d’audit général | Partiellement implémenté |
| Responsive | Partiellement implémenté |
| Tests automatisés | Présents, actuellement bloqués par un problème de migration |

## 20. Conclusion générale

Le projet MEH possède déjà un socle fonctionnel solide pour l’authentification, les rôles, les comptes, les sessions, les structures organisationnelles, les catégories et une partie substantielle des activités. Le cloisonnement du directeur est globalement bien pensé côté serveur, avec des tests couvrant plusieurs parcours.

Les principales lacunes concernent les fonctionnalités annoncées dans le référentiel mais non raccordées : calendrier alimenté par les données, notifications, partages, corbeille complète, téléchargement sécurisé des pièces jointes, consultation des versions et journal d’audit général.

Le point le plus sensible identifié est l’écart possible entre la `ActivityPolicy` du SG et les contrôleurs d’activité, qui ne vérifient pas systématiquement que le SG est auteur de l’activité qu’il modifie ou supprime.

Enfin, une vérification ciblée des tests a été lancée, mais elle est actuellement bloquée par l’erreur PHP `Undefined array key "driver"` lors de l’exécution d’une migration dans l’environnement PHPUnit. Cette erreur empêche les tests ciblés de démarrer et ne permet pas de confirmer leur passage dans cet environnement.