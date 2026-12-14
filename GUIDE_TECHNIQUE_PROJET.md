# Guide technique du projet MEH

> **Périmètre du guide :** état du code présent dans le dépôt, vérifié le 14 décembre 2026. Les écrans et l'organisation visuelle sont provisoires et peuvent être remplacés. Les constats d'interface viennent des routes et vues; aucun rendu authentifié en direct n'a pu être contrôlé pendant cette mise à jour.

Ce guide est un plan de navigation et d'apprentissage, pas une spécification de toutes les fonctionnalités prévues. Pour comprendre une règle métier, consulter à la fois son implémentation et [directive.md](directive.md), puis vérifier si cette section du référentiel est encore à jour.

## Table des matières

1. [Introduction](#1-introduction)
2. [Comment lire l'état du projet](#2-comment-lire-létat-du-projet)
3. [Architecture générale](#3-architecture-générale)
4. [Cartographie des dossiers et fichiers racine](#4-cartographie-des-dossiers-et-fichiers-racine)
5. [Fonctionnement des couches Laravel](#5-fonctionnement-des-couches-laravel)
6. [Fonctionnalités MEH et niveau d'implémentation](#6-fonctionnalités-meh-et-niveau-dimplémentation)
7. [Modèle de données](#7-modèle-de-données)
8. [Parcours pratiques : où intervenir ?](#parcours-pratiques)
9. [Tests et validation](#9-tests-et-validation)
10. [Configuration et environnements](#10-configuration-et-environnements)
11. [Précautions et points sensibles](#11-précautions-et-points-sensibles)
12. [Glossaire](#12-glossaire)
13. [Index pratique](#13-index-pratique)

## 1. Introduction

MEH est une application Laravel de gestion des comptes, des directions et des activités. Le code comprend des parcours web Blade, deux composants Livewire (détails d'activité et tableau des utilisateurs), un calendrier FullCalendar alimenté pour le DIRECTEUR et un module Partage avec accès public vérifié par courriel.

La présence d'une table ou d'un modèle ne prouve pas qu'une fonction soit accessible. Pour qualifier une fonction, suivre sa chaîne actuelle : route, middleware/Gate/Policy ou contrôle dans le contrôleur, service éventuel, modèle, vue et tests. Ce guide décrit le code vérifié, pas la disponibilité de chaque environnement ni le statut d'une migration sur une base particulière.

Le projet n'est pas figé sur le plan visuel. Avant un changement d'interface important, conserver les protections serveur et les règles métier, mais ne pas considérer la présentation actuelle comme un design définitif.

## 2. Comment lire l'état du projet

Les indications suivantes sont utilisées dans le guide :

- **En place** : les routes et les contrôles côté serveur conduisent à un parcours utilisateur dans le code.
- **Partiel** : une partie du parcours est raccordée, mais une étape importante est absente, désactivée ou dépend d'une configuration externe.
- **Prototype / isolé** : le code est accessible ou présent, mais ne s'intègre pas au parcours principal ou son statut produit n'est pas confirmé.
- **À venir** : la navigation ou la documentation l'annonce, mais aucun parcours fonctionnel n'a été trouvé.
- **Référentiel** : règle écrite dans [directive.md](directive.md) ou [reglesPlanning.md](reglesPlanning.md); elle peut être plus ancienne que le code et doit être comparée à celui-ci.

### Écarts connus entre documents et code

- [progress.md](progress.md) décrit encore les activités, le calendrier alimenté et Partages comme non raccordés ou préparatoires. Les contrôleurs, routes, vues et tests correspondants existent désormais.
- [README.md](README.md) indique que la conception complète de la base reste à valider. Les migrations sont présentes, mais cela ne signifie pas que toutes les décisions métier sont tranchées ni que les migrations ont été appliquées dans chaque environnement.
- La section d'état de [directive.md](directive.md) contient encore des éléments indiqués « à implémenter », notamment pour l'authentification, alors que le parcours de connexion et les sessions existent. Les règles fonctionnelles de cette directive restent utiles, mais son état d'avancement n'est pas une cartographie fiable du dépôt.
- [reglesPlanning.md](reglesPlanning.md) prévoit que le directeur gère les catégories de sa direction; les routes et le contrôleur actuels réservent cette gestion à ADMIN. Ne pas choisir une règle métier à la place de l'équipe.
- La directive valide une durée de session de sept jours, tandis qu'une note de son état signale 120 minutes. La valeur par défaut de [config/session.php](config/session.php) et l'exemple `.env.example` sont de 10 080 minutes; l'environnement d'exécution peut toutefois la remplacer.
- Dans chaque cas, séparer les comportements vérifiés dans le code, les règles du référentiel et les valeurs effectives de `.env`, qui ne sont pas établies par `.env.example`.

## 3. Architecture générale

### 3.1 Parcours d'une requête HTTP

Le point d'entrée HTTP est [public/index.php](public/index.php). Il charge l'autoloader Composer, démarre l'application configurée dans [bootstrap/app.php](bootstrap/app.php), puis transmet la requête à Laravel. Les routes web sont définies dans [routes/web.php](routes/web.php).

```mermaid
flowchart TD
    Browser["Navigateur"] --> Entry["public/index.php"]
    Entry --> Bootstrap["bootstrap/app.php"]
    Bootstrap --> Web["Middleware web<br/>session, CSRF, TrackUserSession"]
    Web --> Route["routes/web.php"]
    Route --> Access["auth / Gate / Policy"]
    Access --> Controller["Contrôleur HTTP"]
    Controller --> Service["Service métier, si nécessaire"]
    Service --> Model["Modèles Eloquent"]
    Model --> DB[("Base configurée")]
    Controller --> View["Vue Blade"]
    View --> Response["Réponse HTML"]
    Response --> Browser
```

Le passage par un service est courant pour les règles métier sensibles, par exemple la création d'un compte. Certains contrôleurs d'administration des groupes et directions font actuellement des validations puis écrivent directement via Eloquent. Le diagramme décrit le parcours général, pas une obligation que chaque écran possède un service.

### 3.2 Relations entre les principales couches

```mermaid
flowchart LR
    R["Route nommée"] --> M["Middleware / Gate"]
    M --> P["Policy ou contrôle d'accès"]
    P --> C["Contrôleur"]
    C --> S["Service métier"]
    S --> E["Eloquent / transaction"]
    E --> D[("MariaDB ou SQLite de test")]
    C --> B["Vue Blade"]
    B --> UI["HTML + meh.css"]
```

La route relie une URL et une méthode HTTP au contrôleur. Le contrôleur valide la requête, vérifie l'autorisation et choisit la suite du traitement. Le service porte une opération métier réutilisable et transactionnelle lorsqu'elle existe. Les modèles Eloquent représentent les données et leurs relations. La vue présente le résultat; elle ne doit pas décider seule des droits.

### 3.3 Organisation fonctionnelle observée

```mermaid
flowchart TD
    Public["Public<br/>accueil, connexion, demande de compte,<br/>identification des visiteurs de partage"]
    Auth["Espace authentifié<br/>profil, sessions, déconnexion"]
    Admin["ADMIN<br/>comptes, demandes, groupes,<br/>directions, catégories"]
    SG["SG<br/>directions et activités visibles,<br/>création/gestion de ses activités"]
    Director["DIRECTEUR<br/>activités, brouillons, archives,<br/>calendrier, Partages"]
    Share["Visiteurs<br/>confirmation par courriel,<br/>consultation en lecture seule"]
    Exercise["Exercice<br/>authentification isolée, statut produit à confirmer"]
    Partial["Partiellement raccordé<br/>historique de versions, audit général,<br/>notifications, signalements"]

    Public --> Auth
    Auth --> Admin
    Auth --> SG
    Auth --> Director
    Public --> Share
    Director --> Share
    Exercise -. "hors authentification MEH" .-> Public
    Admin -.-> Partial
    SG -.-> Partial
    Director -.-> Partial
```

## 4. Cartographie des dossiers et fichiers racine

### 4.1 Racine du dépôt

| Fichier | Rôle et précautions |
|---|---|
| [artisan](artisan) | Lance les commandes Artisan après le chargement de l'autoloader et du bootstrap Laravel. |
| [composer.json](composer.json) / [composer.lock](composer.lock) | Déclarent puis verrouillent les dépendances PHP, les espaces de noms et les scripts Composer. Le script `setup` contient notamment une commande de migration : ne pas le lancer sans avoir vérifié sa cible. |
| [package.json](package.json) / [package-lock.json](package-lock.json) | Déclarent et verrouillent les dépendances front-end et les scripts `dev`/`build`. Aucun script `test` front-end n'est déclaré. |
| [phpunit.xml](phpunit.xml) | Configure PHPUnit, charge [tests/bootstrap.php](tests/bootstrap.php) et force SQLite en mémoire ainsi que les pilotes isolés de test. |
| [vite.config.js](vite.config.js) | Déclare les entrées Vite `app.css`, `meh.css` et `app.js`, ainsi que les plugins Laravel, Tailwind et les polices. |
| [README.md](README.md) | Donne les commandes d'installation et les repères de démarrage. Certaines formulations sur l'état du modèle de données sont anciennes; comparer avec le code et [directive.md](directive.md). |
| [directive.md](directive.md) | Référentiel fonctionnel évolutif. Distingue décisions validées et sujets ouverts, mais son état daté de la section 23 est en partie dépassé par le code actuel. |
| [AGENTS.md](AGENTS.md) | Consignes de développement propres à ce dépôt; à relire avant une nouvelle intervention. |
| [.env.example](.env.example) | Exemple des paramètres d'environnement sans configuration locale réelle. Les valeurs sont lues par les fichiers de [config/](config/). |
| [.env](.env) | Configuration locale ignorée par Git. Elle peut contenir des secrets; ne pas la copier dans un rapport ou un commit et ne pas supposer que ses valeurs correspondent à l'exemple. |
| [.gitignore](.gitignore) | Exclut notamment `.env`, `vendor`, `node_modules`, les journaux et les artefacts compilés. |
| [.editorconfig](.editorconfig), [.gitattributes](.gitattributes), [.npmrc](.npmrc) | Définissent respectivement des conventions d'édition, des attributs Git et la politique d'installation NPM (`ignore-scripts=true`). |
| [boost.json](boost.json) | Configuration de l'intégration Laravel Boost. Ce n'est pas la configuration fonctionnelle de l'application. |

### 4.2 Code PHP de l'application

#### Entrée HTTP, contrôleurs et middleware

| Fichier | Fonction concrète et limites |
|---|---|
| [bootstrap/app.php](bootstrap/app.php) | Déclare [routes/web.php](routes/web.php), la route de santé `/up`, les alias `role`/`direction`, et ajoute `TrackUserSession` au groupe web. C'est l'équivalent de configuration du noyau Laravel dans cette version du framework. |
| [bootstrap/providers.php](bootstrap/providers.php) | Enregistre `AppServiceProvider`. |
| [app/Http/Controllers/Controller.php](app/Http/Controllers/Controller.php) | Contrôleur de base qui active `AuthorizesRequests`, utilisé par les contrôleurs applicatifs. |
| [app/Http/Controllers/Activity/ActivityController.php](app/Http/Controllers/Activity/ActivityController.php) | Crée et modifie les activités, gère publication, archivage/désarchivage, suppression logique, sélection des catégories, responsables et pièces jointes. Le report existe comme méthode, mais aucune route ne l'expose. |
| [app/Http/Controllers/Directeur/DirecteurController.php](app/Http/Controllers/Directeur/DirecteurController.php) | Fournit le calendrier et les listes publiées, brouillons et archives de la direction du directeur; les données de calendrier sont limitées aux activités publiées. |
| [app/Http/Controllers/SecretariatGeneral/SecretariatGeneralController.php](app/Http/Controllers/SecretariatGeneral/SecretariatGeneralController.php) | Liste les directions et les activités visibles du SG. Les activités publiées sont visibles dans les directions; les brouillons affichés sont ceux créés par le SG connecté. |
| [app/Http/Controllers/Directeur/ActivityShareController.php](app/Http/Controllers/Directeur/ActivityShareController.php) | Gère les conteneurs du directeur, la sélection d'activités, la récupération/rotation du lien, l'état du partage et la révocation des visiteurs. Vérifie le créateur et la direction côté serveur. |
| [app/Http/Controllers/PublicActivityShareController.php](app/Http/Controllers/PublicActivityShareController.php) | Gère la page publique d'identification, la demande et confirmation explicite de l'adresse e-mail, la consultation et le téléchargement contrôlé des fichiers partagés. |
| [app/Http/Controllers/History/HistoryController.php](app/Http/Controllers/History/HistoryController.php) | Alimente la page DIRECTEUR « Historiques » avec des statistiques et une liste d'activités courantes; ce n'est pas une interface de consultation des versions. |
| [app/Http/Controllers/Auth/AuthenticatedSessionController.php](app/Http/Controllers/Auth/AuthenticatedSessionController.php) | Affiche le formulaire de connexion et la liste des sessions de l'utilisateur, traite la connexion, la révocation d'une de ses sessions et la déconnexion courante. Il utilise `UserSessionService`. |
| [app/Http/Controllers/ProfileController.php](app/Http/Controllers/ProfileController.php) | Affiche et modifie le profil, le mot de passe, les sessions et les pages de sécurité. Le changement de mot de passe ne révoque pas actuellement les autres sessions, bien que la directive le demande. |
| [app/Http/Controllers/AccountRequestController.php](app/Http/Controllers/AccountRequestController.php) | Prépare le formulaire public à partir des rôles et directions existants, valide la soumission et délègue à `AccountRequestService`. Le rôle ADMIN n'est pas demandé par la voie publique. |
| [app/Http/Controllers/Admin/AccountRequestController.php](app/Http/Controllers/Admin/AccountRequestController.php) | Recherche/filtre les demandes, affiche leur détail et délègue approbation/refus au service métier. Ces décisions sont dans les routes de demandes, pas dans la gestion des utilisateurs. |
| [app/Http/Controllers/Admin/AdminAuditLogController.php](app/Http/Controllers/Admin/AdminAuditLogController.php) | Affiche le journal d'administration en lecture seule, avec filtres par classification, période et administrateur. Sa route est protégée par `auth` et `can:admin`. |
| [app/Http/Controllers/Admin/UserController.php](app/Http/Controllers/Admin/UserController.php) | Liste et filtre les utilisateurs, affiche leurs détails et appelle `UserAccountService` pour créer, modifier, activer, désactiver ou révoquer toutes leurs sessions. |
| [app/Http/Controllers/Admin/GroupController.php](app/Http/Controllers/Admin/GroupController.php) | Affiche, crée et modifie les groupes. Les routes l'entourent d'un contrôle `auth` et `can:admin`; il n'y a pas d'action de suppression. Les écritures ne passent pas par un service dédié. |
| [app/Http/Controllers/Admin/DirectionController.php](app/Http/Controllers/Admin/DirectionController.php) | Affiche, crée et modifie les directions et leur groupe; les données sont validées puis écrites par Eloquent. Pas de suppression ni de service dédié actuellement. |
| [app/Http/Middleware/EnsureRole.php](app/Http/Middleware/EnsureRole.php) | Refuse l'accès si l'utilisateur n'a pas un des codes de rôle demandés. Alias enregistré sous `role`. |
| [app/Http/Middleware/EnsureDirectionAccess.php](app/Http/Middleware/EnsureDirectionAccess.php) | Résout une direction depuis les paramètres de route/requête, puis vérifie la consultation ou la gestion selon le paramètre. Alias enregistré sous `direction`. |
| [app/Http/Middleware/TrackUserSession.php](app/Http/Middleware/TrackUserSession.php) | Vérifie pour chaque requête web authentifiée qu'un enregistrement actif correspond au hash de la session et que le compte est actif; actualise ensuite l'activité. Une session révoquée est bloquée à sa prochaine requête, pas nécessairement instantanément pendant son inactivité. |
| [app/Http/Controllers/ExerciceConnexionController.php](app/Http/Controllers/ExerciceConnexionController.php) | Parcours séparé de connexion, accueil, déconnexion et recherche de comptes d'exercice. Il a des routes actives, mais utilise une clé de session `user_id` indépendante du guard MEH et n'apparaît pas dans la navigation par rôle; son statut produit reste à confirmer. |

#### Services métier

| Fichier | Responsabilité et données produites |
|---|---|
| [app/Services/AccountRequestService.php](app/Services/AccountRequestService.php) | Crée une demande publique, contrôle les rôles SG/DIRECTEUR et les doublons, approuve ou refuse avec transaction, crée le compte accepté et écrit les événements d'audit. Vérifier ce service avant de modifier le workflow de demande. |
| [app/Services/UserAccountService.php](app/Services/UserAccountService.php) | Source de vérité des règles de compte: cohérence rôle/direction, unicité d'un directeur actif par direction, protection du dernier ADMIN actif, hashage, audit, activation/désactivation et révocation globale. Les contrôleurs ne doivent pas contourner ces règles. |
| [app/Services/DirectorAssignmentService.php](app/Services/DirectorAssignmentService.php) | Verrouille les lignes de directions en ordre stable et garantit qu'une direction n'a pas deux directeurs actifs lors des écritures transactionnelles concernées. |
| [app/Services/UserSessionService.php](app/Services/UserSessionService.php) | Enregistre les sessions avec SHA-256 de l'identifiant, repère l'enregistrement de la session courante, actualise l'activité et marque une ou toutes les sessions comme révoquées sans effacer l'historique. |
| [app/Services/AccountAuditService.php](app/Services/AccountAuditService.php) | Ajoute une ligne `audit_logs` avec acteur, classification optionnelle, action, ressource et détails JSON. Les changements classés du journal d'administration sont écrits dans la même transaction que l'opération. |
| [app/Services/ActivityVersionService.php](app/Services/ActivityVersionService.php) | Enregistre un état de référence puis des différences de champs pour les changements suivis des activités. La consultation ou restauration des versions n'est pas raccordée à l'écran « Historiques ». |
| [app/Services/ShareAccessService.php](app/Services/ShareAccessService.php) | Résout un lien public par son hash, vérifie l'état/expiration du partage et l'accès visiteur (hash, expiration, révocation, e-mail vérifié), puis ne retourne que les activités encore publiées et non archivées. |
| [app/Services/NotificationService.php](app/Services/NotificationService.php) | **Anomalie de nommage/contenu :** ce fichier déclare `App\Models\UserNotification`, et non une classe `NotificationService`. Il duplique le contenu de [app/Models/UserNotification.php](app/Models/UserNotification.php). Aucun service de notification réellement nommé `NotificationService` n'est confirmé par le code. |

#### Modèles et règles d'accès

| Fichier | Rôle, relations ou précautions |
|---|---|
| [app/Models/User.php](app/Models/User.php) | Modèle d'authentification; relations au rôle, à la direction, aux sessions et aux demandes; tests `isAdmin`, `isSg`, `isDirector`, `isActive` et contrôle d'accès aux directions. Cache le mot de passe et `remember_token`; le cast `hashed` protège les écritures de mot de passe. |
| [app/Models/Role.php](app/Models/Role.php) | Définit les constantes applicatives `ADMIN`, `SG`, `DIRECTEUR` et les relations aux utilisateurs/demandes. |
| [app/Models/Group.php](app/Models/Group.php) | Groupe organisationnel, relation `directions()`. |
| [app/Models/Direction.php](app/Models/Direction.php) | Appartient à un groupe et référence ses utilisateurs/activités; relaie les contrôles d'accès au modèle utilisateur. |
| [app/Models/AccountRequest.php](app/Models/AccountRequest.php) | Demande en attente ou traitée, relations vers rôle demandé, direction, réviseur et compte créé. Le mot de passe est caché et hashé par cast. |
| [app/Models/UserSession.php](app/Models/UserSession.php) | Registre des sessions, avec dates castées et hash de session caché lors de la sérialisation. |
| [app/Models/Activity.php](app/Models/Activity.php) | Activité associée à une direction et à son créateur; relations aux personnes, versions, reports, fichiers/liens et partages; utilise `SoftDeletes`. |
| [app/Models/ActivityCategory.php](app/Models/ActivityCategory.php) | Catégorie globale ou rattachée à une direction, avec état actif et relations aux activités. La gestion HTTP actuelle est réservée à ADMIN; voir l'écart avec [reglesPlanning.md](reglesPlanning.md). |
| [app/Models/ActivityPerson.php](app/Models/ActivityPerson.php) | Participant lié à une activité et éventuellement à un compte MEH. |
| [app/Models/ActivityVersion.php](app/Models/ActivityVersion.php) | Snapshot JSON versionné d'une activité et référence à l'auteur du changement. |
| [app/Models/ActivityReschedule.php](app/Models/ActivityReschedule.php) | Anciennes et nouvelles dates d'un report, son motif et l'utilisateur responsable. |
| [app/Models/ActivityShare.php](app/Models/ActivityShare.php) | Conteneur avec direction, créateur, titre, durée, état, hash et jeton public chiffré masqués lors de la sérialisation; relation pivot aux activités et relation aux visiteurs. |
| [app/Models/ShareVisitor.php](app/Models/ShareVisitor.php), [app/Models/ShareVisitorAccess.php](app/Models/ShareVisitorAccess.php) | Identité déclarée, e-mail vérifié/révocation et autorisations d'appareil à jeton hashé, expirables et révocables. |
| [app/Models/ShareInvitation.php](app/Models/ShareInvitation.php) | Ancien modèle de destinataire invité associé à `share_invitations`. Le parcours public actuel utilise `ShareVisitor` et `ShareVisitorAccess`; aucune création d'invitation n'a été trouvée. |
| [app/Models/ActivityAttachment.php](app/Models/ActivityAttachment.php) | Métadonnées d'un fichier privé ou d'un lien externe, avec type, chemin/URL, taille et relations à l'activité et à l'utilisateur déposant. |
| [app/Models/Notification.php](app/Models/Notification.php) | Modèle direct de `notifications`, sans suppression logique Eloquent. |
| [app/Models/UserNotification.php](app/Models/UserNotification.php) | Autre représentation de `notifications`, avec `SoftDeletes` et création automatique de `created_at`; utilisée par les relations de `User`. Examiner soigneusement la différence avant toute évolution. |
| [app/Models/AuditLog.php](app/Models/AuditLog.php) | Représente une trace d'audit classée ou générale, avec son acteur et ses relations aux signalements. Le modèle refuse les modifications/suppressions Eloquent; une écriture SQL directe reste hors de cette protection. |
| [app/Models/SecurityReport.php](app/Models/SecurityReport.php) | Données d'un signalement et ses relations à l'auteur, à l'utilisateur concerné, à la trace d'audit et au résolveur. Aucun workflow web de traitement n'est raccordé. |
| [app/Models/ExerciceCompte.php](app/Models/ExerciceCompte.php) | Compte de l'exercice pédagogique séparé de `users`; cache son mot de passe. À ne pas confondre avec un compte MEH. |
| [app/Policies/UserPolicy.php](app/Policies/UserPolicy.php) | Règles d'accès sur les utilisateurs, dont activation, désactivation et révocation de sessions; les routes d'administration ajoutent aussi `auth` et `can:admin`. |
| [app/Policies/AccountRequestPolicy.php](app/Policies/AccountRequestPolicy.php) | Réserve la consultation administrative et les décisions à ADMIN; approbation/refus permis seulement lorsque la demande est `PENDING`. |
| [app/Policies/DirectionPolicy.php](app/Policies/DirectionPolicy.php) | Règles de consultation/gestion de direction suivant les capacités de l'utilisateur. |
| [app/Policies/ActivityPolicy.php](app/Policies/ActivityPolicy.php) | Règles de consultation/gestion selon le rôle et la direction; appelée notamment par la modale Livewire et certains contrôles serveur. Les contrôleurs d'activité appliquent aussi des vérifications explicites. |
| [app/Policies/UserPolicy.php](app/Policies/UserPolicy.php), [app/Policies/AccountRequestPolicy.php](app/Policies/AccountRequestPolicy.php), [app/Policies/DirectionPolicy.php](app/Policies/DirectionPolicy.php) | Politiques des utilisateurs, demandes et directions, enregistrées avec ActivityPolicy dans le provider. |
| [app/Providers/AppServiceProvider.php](app/Providers/AppServiceProvider.php) | Enregistre les policies et les Gates `admin`, `sg`, `director`, `view-direction`, `manage-direction`, `access-direction`. |

### 4.3 Routes, bootstrap et configuration Laravel

| Fichier | Ce qu'il règle |
|---|---|
| [routes/web.php](routes/web.php) | Routes web nommées pour l'authentification, les comptes, les espaces SG/DIRECTEUR/ADMIN, les activités, catégories, le journal d'administration (`GET /admin/audit-logs`, nom `admin.audit-logs.index`), le partage public et la gestion des visiteurs, ainsi que l'exercice séparé. Le journal est dans le groupe `auth`/`can:admin`; les routes de partage public sont sans `auth` et revalidées par `ShareAccessService`. Aucun fichier `routes/api.php` n'existe dans le dépôt. |
| [routes/console.php](routes/console.php) | Contient uniquement la commande Artisan d'exemple `inspire`. |
| [config/auth.php](config/auth.php) | Guard web basé sur session et provider Eloquent `User`; configure le broker de récupération de mot de passe, mais aucune route de récupération n'est actuellement enregistrée. |
| [config/database.php](config/database.php) | Connexions SQLite, MySQL/MariaDB, PostgreSQL et SQL Server; connexion par défaut pilotée par `DB_CONNECTION`. Ne contient pas les valeurs locales effectives de `.env`. |
| [config/session.php](config/session.php) | Driver par défaut `file`, durée de secours 10 080 minutes, cookie et répertoire de stockage. La valeur effective peut être remplacée par l'environnement. |
| [config/meh.php](config/meh.php) | Regroupe les quatre paramètres `MEH_ADMIN_*` dans `meh.initial_admin`; ne contient pas leurs valeurs locales. |
| [config/navigation.php](config/navigation.php) | Menus ADMIN, SG et DIRECTEUR; « Partages » est exposé au DIRECTEUR et « Journaux d'activité » ouvre le journal ADMIN. Le menu n'est pas une barrière d'autorisation. |
| [config/app.php](config/app.php) | Nom, environnement, fuseau UTC, locale, clé de chiffrement et mode maintenance. La locale de secours est anglaise alors que les vues ont `lang="fr"`. |
| [config/cache.php](config/cache.php) | Pilotes de cache, dont `array`, `database` et `file`. |
| [config/queue.php](config/queue.php) | Pilotes de file et tables/jobs. Les tests utilisent une file synchrone. |
| [config/mail.php](config/mail.php) | Mailers configurables; le mailer par défaut est `log`. Le contrôleur du partage envoie le lien de vérification via `ShareEmailVerificationMail`; avec `log`, il n'y a pas d'envoi réel au visiteur. |
| [config/filesystems.php](config/filesystems.php) | Le disque `local` pointe vers `storage/app/private`, le disque public vers `storage/app/public`, et un disque S3 est configurable. Le partage diffuse les fichiers du disque local par une route contrôlée; aucun téléchargement interne standard n'a été trouvé. |
| [config/logging.php](config/logging.php) | Canaux Monolog et emplacement des journaux sous [storage/logs/](storage/logs/). |
| [config/services.php](config/services.php) | Paramètres génériques de fournisseurs tiers, pris depuis l'environnement. |

<a id="migrations-seeders"></a>

### 4.4 Base de données : migrations, seeders et factory

Les migrations définissent les tables et contraintes; elles ne décrivent pas à elles seules le comportement des écrans. Le dépôt contient 29 fichiers de migration, dont les migrations d'activités, catégories, partage public et classification du journal d'administration. Leur présence ne prouve pas qu'elles aient toutes été appliquées à une base; cet état dépend de l'environnement.

| Migration | Schéma créé |
|---|---|
| [database/migrations/0001_01_01_000001_create_cache_table.php](database/migrations/0001_01_01_000001_create_cache_table.php) | Tables `cache` et `cache_locks` de Laravel. |
| [database/migrations/0001_01_01_000002_create_jobs_table.php](database/migrations/0001_01_01_000002_create_jobs_table.php) | Tables `jobs`, `job_batches` et `failed_jobs`. |
| [database/migrations/2026_11_11_112932_create_groups_table.php](database/migrations/2026_11_11_112932_create_groups_table.php) | `groups`, avec nom unique. |
| [database/migrations/2026_11_11_112933_create_directions_table.php](database/migrations/2026_11_11_112933_create_directions_table.php) | `directions`, groupe obligatoire, code éventuellement unique, nom unique au sein du groupe. |
| [database/migrations/2026_11_11_112938_create_roles_table.php](database/migrations/2026_11_11_112938_create_roles_table.php) | `roles`, code unique. |
| [database/migrations/2026_11_11_140000_create_users_table.php](database/migrations/2026_11_11_140000_create_users_table.php) | `users` et `password_reset_tokens`. `remember_token` est déjà déclaré ici. |
| [database/migrations/2026_11_12_130000_create_account_requests_table.php](database/migrations/2026_11_12_130000_create_account_requests_table.php) | `account_requests`, candidat, rôle/direction demandés, statut, décision et compte éventuellement créé. |
| [database/migrations/2026_11_12_130001_create_user_sessions_table.php](database/migrations/2026_11_12_130001_create_user_sessions_table.php) | `user_sessions`, hash, appareil, OS, état et dates de connexion/activité/révocation. |
| [database/migrations/2026_11_12_130002_create_activities_table.php](database/migrations/2026_11_12_130002_create_activities_table.php) | `activities`, propriétaire directionnel, dates, brouillon/statut, archivage et suppression logique. |
| [database/migrations/2026_11_12_130003_create_activity_people_table.php](database/migrations/2026_11_12_130003_create_activity_people_table.php) | `activity_people`, participants liés ou non à un compte. |
| [database/migrations/2026_11_12_130004_create_activity_versions_table.php](database/migrations/2026_11_12_130004_create_activity_versions_table.php) | `activity_versions`, snapshot JSON et unicité activité/numéro de version. |
| [database/migrations/2026_11_12_130005_create_activity_reschedules_table.php](database/migrations/2026_11_12_130005_create_activity_reschedules_table.php) | `activity_reschedules`, horaires avant/après et raison. |
| [database/migrations/2026_11_12_130006_create_activity_shares_table.php](database/migrations/2026_11_12_130006_create_activity_shares_table.php) | `activity_shares`, créateur, portée, dates et statut. |
| [database/migrations/2026_11_12_130007_create_activity_share_activities_table.php](database/migrations/2026_11_12_130007_create_activity_share_activities_table.php) | Table pivot des activités liées à un partage. |
| [database/migrations/2026_11_12_130008_create_share_invitations_table.php](database/migrations/2026_11_12_130008_create_share_invitations_table.php) | `share_invitations`, destinataire, statut, hash de jeton, expiration/acceptation. |
| [database/migrations/2026_11_12_130010_create_activity_attachments_table.php](database/migrations/2026_11_12_130010_create_activity_attachments_table.php) | `activity_attachments`, métadonnées et chemin de stockage. |
| [database/migrations/2026_11_20_084244_update_activity_attachments_for_links.php](database/migrations/2026_11_20_084244_update_activity_attachments_for_links.php) | Étend les métadonnées des pièces jointes pour représenter fichiers et liens externes. |
| [database/migrations/2026_11_20_093512_add_browser_to_user_sessions_table.php](database/migrations/2026_11_20_093512_add_browser_to_user_sessions_table.php) | Ajoute les informations de navigateur aux sessions enregistrées. |
| [database/migrations/2026_11_23_091059_create_activity_categories_table.php](database/migrations/2026_11_23_091059_create_activity_categories_table.php), les migrations `2026_11_23_092259` à `2026_11_23_095435` | Créent puis complètent les catégories, leur rattachement à une direction, l'identifiant de catégorie des activités, le statut actif/système et les paramètres de couleur. |
| [database/migrations/2026_11_12_130011_create_notifications_table.php](database/migrations/2026_11_12_130011_create_notifications_table.php) | `notifications`, destinataire, acteur, activité/invitation, contenu et dates de lecture/suppression. |
| [database/migrations/2026_11_12_130012_create_audit_logs_table.php](database/migrations/2026_11_12_130012_create_audit_logs_table.php) | `audit_logs`, acteur, action, ressource, détails, IP et appareil. |
| [database/migrations/2026_12_14_121029_add_classification_to_audit_logs_table.php](database/migrations/2026_12_14_121029_add_classification_to_audit_logs_table.php) | Ajoute à `audit_logs` la colonne nullable `classification` (`string`, 40 caractères) et l'index `audit_logs_admin_filters_index` sur `classification`, `created_at`, `actor_id`. Les anciennes traces restent non classées et ne sont pas transformées. |
| [database/migrations/2026_11_12_130013_create_security_reports_table.php](database/migrations/2026_11_12_130013_create_security_reports_table.php) | `security_reports`, auteur, sujet, trace liée, catégorie, statut et résolution. |
| [database/migrations/2026_11_15_154933_create_exercice_comptes_table.php](database/migrations/2026_11_15_154933_create_exercice_comptes_table.php) | `exercice_comptes`, table séparée du système d'utilisateurs MEH. |
| [database/migrations/2026_12_14_090227_extend_activity_shares_for_public_access.php](database/migrations/2026_12_14_090227_extend_activity_shares_for_public_access.php) | Ajoute titre, direction, hash et chiffrement du lien public, durée et suppression logique aux partages; crée `share_visitors` et `share_visitor_accesses`. |

| Seeder/factory | Rôle et précaution |
|---|---|
| [database/seeders/DatabaseSeeder.php](database/seeders/DatabaseSeeder.php) | Orchestre `RoleSeeder`, `GroupSeeder`, `DirectionSeeder`, puis `AdminUserSeeder`; il n'appelle pas `ActivityCategorySeeder` ni `ExerciceCompteSeeder`. Le lancer écrit dans la base sélectionnée. |
| [database/seeders/RoleSeeder.php](database/seeders/RoleSeeder.php) | Crée seulement ADMIN, SG et DIRECTEUR via `firstOrCreate`; ne remplace pas les libellés existants et est idempotent. Aucun rôle CHEF_SERVICE. |
| [database/seeders/GroupSeeder.php](database/seeders/GroupSeeder.php) / [database/seeders/DirectionSeeder.php](database/seeders/DirectionSeeder.php) | Ne créent actuellement aucune donnée organisationnelle. |
| [database/seeders/AdminUserSeeder.php](database/seeders/AdminUserSeeder.php) | Crée un premier ADMIN seulement si aucun ADMIN n'existe, depuis `MEH_ADMIN_NAME`, `MEH_ADMIN_FIRSTNAME`, `MEH_ADMIN_EMAIL`, `MEH_ADMIN_PASSWORD`; valide les champs, exige 12 caractères de mot de passe, s'appuie sur le cast hashé de `User` et journalise la création. Il ne modifie pas un ADMIN déjà présent. |
| [database/seeders/ActivityCategorySeeder.php](database/seeders/ActivityCategorySeeder.php) | Crée/actualise la catégorie système « Sans catégorie » et l'associe aux activités sans catégorie. Il n'est pas appelé par `DatabaseSeeder`; si aucune catégorie système n'existe, la création d'activité sans catégorie échoue avec une validation explicite. |
| [database/seeders/ExerciceCompteSeeder.php](database/seeders/ExerciceCompteSeeder.php) | Seeder de prototype avec des données d'exercice inscrites dans le code; il n'est pas appelé par `DatabaseSeeder`. Ne pas le lancer dans une base réelle. |
| [database/factories/UserFactory.php](database/factories/UserFactory.php) | Factory Laravel de base. Elle ne renseigne pas tous les champs métier obligatoires présents dans `users`; vérifier ses besoins avant de l'utiliser telle quelle pour fabriquer un utilisateur de test. |

### 4.5 Interface, ressources et vues

L'interface web principale est rendue avec Blade. Livewire est utilisé pour la modale des détails d'activité et le tableau interactif ADMIN des utilisateurs; le formulaire de gestion des Partages utilise Blade et du JavaScript natif.

| Fichier(s) | Rôle et moment d'intervention |
|---|---|
| [resources/views/components/layouts/app.blade.php](resources/views/components/layouts/app.blade.php) | Layout authentifié : déduit le rôle, charge le menu, affiche sidebar, barre supérieure, titre de page et contenu enfant. Il charge `meh.css`. |
| [resources/views/components/layouts/public.blade.php](resources/views/components/layouts/public.blade.php) | Layout public, en français, avec navigation accueil/connexion/demande et `meh.css`. |
| [resources/views/components/app/sidebar.blade.php](resources/views/components/app/sidebar.blade.php), [resources/views/components/app/topbar.blade.php](resources/views/components/app/topbar.blade.php), [resources/views/components/app/navigation.blade.php](resources/views/components/app/navigation.blade.php) | Barre latérale, identité utilisateur/déconnexion, navigation selon [config/navigation.php](config/navigation.php); les liens de menu ne remplacent pas les protections des routes. |
| [resources/views/components/app/page-header.blade.php](resources/views/components/app/page-header.blade.php) | Présentation commune du titre, du descriptif et du surtitre d'une page authentifiée. |
| [resources/views/components/form/field.blade.php](resources/views/components/form/field.blade.php), [resources/views/components/form/errors.blade.php](resources/views/components/form/errors.blade.php), [resources/views/components/ui/status-message.blade.php](resources/views/components/ui/status-message.blade.php) | Champ réutilisable avec erreur, résumé des validations et message flash de résultat. |
| [resources/views/welcome.blade.php](resources/views/welcome.blade.php) | Accueil public avec liens nommés vers connexion et demande de compte. |
| [resources/views/auth/login.blade.php](resources/views/auth/login.blade.php) | Formulaire de connexion avec jeton CSRF, identifiants et option « se souvenir de moi ». |
| [resources/views/auth/sessions.blade.php](resources/views/auth/sessions.blade.php), [resources/views/profile/sessions.blade.php](resources/views/profile/sessions.blade.php) | Deux écrans de sessions sont raccordés : la liste/révocation depuis `/sessions` et la page de sécurité du profil; le signalement d'une session est affiché comme désactivé dans l'écran profil. |
| [resources/views/account-requests/create.blade.php](resources/views/account-requests/create.blade.php) | Formulaire public de demande, choix des rôles exposés par le contrôleur, direction dynamique requise côté navigateur pour DIRECTEUR; la validation serveur reste déterminante. |
| [resources/views/dashboard/director/home.blade.php](resources/views/dashboard/director/home.blade.php), [resources/views/dashboard/sg/home.blade.php](resources/views/dashboard/sg/home.blade.php) | Accueil DIRECTEUR avec calendrier; accueil SG encore essentiellement une page d'accueil et des liens vers la liste des directions. |
| [resources/views/dashboard/director/activities/](resources/views/dashboard/director/activities/), [resources/views/dashboard/sg/directions/](resources/views/dashboard/sg/directions/) | Listes de publiées, brouillons/archives pour le directeur et consultation/gestion des activités visibles par le SG selon leurs droits. |
| [resources/views/activities/create.blade.php](resources/views/activities/create.blade.php) | Formulaire partagé de création/modification, catégories, responsables et ressources; la modification ne raccorde pas un remplacement/suppression complet des pièces jointes. |
| [resources/views/components/dashboard/](resources/views/components/dashboard/), [resources/views/livewire/activity-modal.blade.php](resources/views/livewire/activity-modal.blade.php) | Composants d'affichage des activités et détail Livewire chargé par les pages du calendrier. |
| [resources/views/dashboard/director/shares/](resources/views/dashboard/director/shares/), [resources/views/public/shares/](resources/views/public/shares/) | Gestion des conteneurs et visiteurs par le directeur; identification publique, confirmation de courriel et affichage lecture seule pour les visiteurs reconnus. |
| [resources/views/emails/share-email-verification.blade.php](resources/views/emails/share-email-verification.blade.php) | Courriel de vérification du visiteur; l'envoi effectif dépend du mailer configuré. |
| [resources/views/dashboard/director/activities/historique.blade.php](resources/views/dashboard/director/activities/historique.blade.php) | Page « Historiques » actuelle : liste/statistiques d'activités, sans affichage des enregistrements `activity_versions`. |
| [resources/views/admin/dashboard.blade.php](resources/views/admin/dashboard.blade.php), [resources/views/admin/audit-logs/index.blade.php](resources/views/admin/audit-logs/index.blade.php) | Le tableau de bord ADMIN ouvre le journal; la page liste les entrées en lecture seule et permet les filtres de classification, dates et administrateur. |
| [resources/views/admin/account-requests/index.blade.php](resources/views/admin/account-requests/index.blade.php) / [resources/views/admin/account-requests/show.blade.php](resources/views/admin/account-requests/show.blade.php) | Liste filtrable, détail/historique, actions de décision visibles seulement pour une demande en attente, confirmations explicites et motif optionnel de refus. |
| [resources/views/admin/users/index.blade.php](resources/views/admin/users/index.blade.php), [resources/views/admin/users/show.blade.php](resources/views/admin/users/show.blade.php) | Liste avec recherche, filtres, pagination, actions par état; fiche avec nombre de sessions actives et actions d'administration. |
| [resources/views/admin/users/_form.blade.php](resources/views/admin/users/_form.blade.php), [resources/views/admin/users/create.blade.php](resources/views/admin/users/create.blade.php), [resources/views/admin/users/edit.blade.php](resources/views/admin/users/edit.blade.php) | Formulaire partagé de création/modification, champs du compte, sélection rôle/direction et mot de passe optionnel à la modification. Les règles JavaScript d'affichage ne remplacent pas la validation métier. |
| [resources/views/admin/groups/index.blade.php](resources/views/admin/groups/index.blade.php), [resources/views/admin/groups/_form.blade.php](resources/views/admin/groups/_form.blade.php), [resources/views/admin/groups/create.blade.php](resources/views/admin/groups/create.blade.php), [resources/views/admin/groups/edit.blade.php](resources/views/admin/groups/edit.blade.php) | Écrans ADMIN de consultation, création et modification des groupes; pas de suppression. |
| [resources/views/admin/directions/index.blade.php](resources/views/admin/directions/index.blade.php), [resources/views/admin/directions/_form.blade.php](resources/views/admin/directions/_form.blade.php), [resources/views/admin/directions/create.blade.php](resources/views/admin/directions/create.blade.php), [resources/views/admin/directions/edit.blade.php](resources/views/admin/directions/edit.blade.php) | Écrans ADMIN de consultation, création et modification des directions/groupe de rattachement; pas de suppression. |
| [resources/views/exercice/connexion.blade.php](resources/views/exercice/connexion.blade.php), [resources/views/exercice/accueil.blade.php](resources/views/exercice/accueil.blade.php) | Interface de l'espace Exercice, séparée des comptes MEH. Les routes existent mais le rôle produit de cet espace n'est pas établi. |
| [resources/css/meh.css](resources/css/meh.css) | Feuille de style centralisée de l'interface actuelle : structure, formulaires, tableaux, états et adaptations responsive. C'est le fichier CSS principal des layouts partagés. |
| [resources/css/app.css](resources/css/app.css) | Point d'entrée Tailwind CSS 4. Il est compilé par Vite, mais les layouts partagés consultés ne le chargent pas; la vue historique `administrateur.blade.php` est la seule à le référencer avec le JavaScript. |
| [resources/js/app.js](resources/js/app.js), [resources/js/calendar.js](resources/js/calendar.js) | Le layout authentifié charge `app.js`, qui importe `calendar.js`; celui-ci consomme les événements JSON fournis par les pages du directeur, utilise FullCalendar en français et ouvre la modale Livewire au clic. |
| [app/Livewire/ActivityModal.php](app/Livewire/ActivityModal.php), [app/Livewire/Admin/UserTable.php](app/Livewire/Admin/UserTable.php) | Composants Livewire actifs : détail d'activité publié de la direction du directeur et recherche/filtrage/pagination du tableau utilisateur ADMIN. La modale refait les contrôles d'accès côté serveur. |
| [public/index.php](public/index.php), [public/.htaccess](public/.htaccess) | Entrée HTTP et règles de réécriture Apache vers le front controller. |
| [public/build/](public/build/), [node_modules/](node_modules/), [vendor/](vendor/), [storage/](storage/) | Répertoires générés/dépendances/données d'exécution. Ne pas modifier à la main pour faire évoluer le code; reconstruire les assets avec Vite et conserver les données de [storage/](storage/). |

Les manifestes déclarent Livewire, Tailwind CSS et FullCalendar. Dans les vues observées, les écrans sont rendus par Blade traditionnel; Tailwind n'est pas importé par les layouts partagés, `app.js` n'est pas chargé par ces layouts, et aucune dépendance/import Alpine n'a été repérée. La présence d'un paquet ne prouve donc pas son usage dans une fonctionnalité courante.

### 4.6 Tests

| Fichier | Couverture principale |
|---|---|
| [tests/TestCase.php](tests/TestCase.php) / [tests/bootstrap.php](tests/bootstrap.php) | Démarrage Laravel pour les tests; refus explicite d'une connexion non SQLite en mémoire, restriction des connexions disponibles et migrations de test isolées. |
| [tests/Feature/TestingDatabaseIsolationTest.php](tests/Feature/TestingDatabaseIsolationTest.php) | Confirme le schéma SQLite attendu, la persistance du PDO entre créations d'application et le rollback transactionnel. |
| [tests/Feature/DashboardAccessTest.php](tests/Feature/DashboardAccessTest.php) | Accès au tableau ADMIN, refus aux autres rôles, redirection vers les espaces, pages publiques et déconnexion limitée à la session courante. |
| [tests/Feature/UserSessionAuthenticationTest.php](tests/Feature/UserSessionAuthenticationTest.php) | Connexion, invalidité des identifiants, création/hash, suivi/rejet d'une session révoquée, liste et révocation limitée aux sessions du compte. |
| [tests/Feature/D5AccountManagementTest.php](tests/Feature/D5AccountManagementTest.php) | Demandes et décisions, gestion des comptes, unicité de l'affectation DIRECTEUR, sessions lors de la désactivation, et traces d'audit sans informations d'identification. |
| [tests/Feature/AdminAccountWorkspaceTest.php](tests/Feature/AdminAccountWorkspaceTest.php) | Filtres/détails des demandes et utilisateurs, confidentialité, actions de compte, déconnexion forcée et refus des rôles non ADMIN. |
| [tests/Feature/AdminGroupDirectionTest.php](tests/Feature/AdminGroupDirectionTest.php) | CRUD autorisé (création/modification/lecture), validation, unicité et accès ADMIN aux groupes et directions. |
| [tests/Feature/AdminActivityCategoryManagementTest.php](tests/Feature/AdminActivityCategoryManagementTest.php) | Consultation, création, modification et refus d'accès non-ADMIN à la gestion des catégories. |
| [tests/Feature/AdminAuditLogTest.php](tests/Feature/AdminAuditLogTest.php) | Journalisation des comptes, changements de rôle, directions et catégories; filtres, refus d'accès non-ADMIN, confidentialité des valeurs et immutabilité via Eloquent. |
| [tests/Feature/PublicAccountRequestDirectionTest.php](tests/Feature/PublicAccountRequestDirectionTest.php) | Rôles publics, choix des directions, cas DIRECTEUR sans direction, et refus d'une demande ADMIN forgée. |
| [tests/Feature/AdminUserSeederTest.php](tests/Feature/AdminUserSeederTest.php), [tests/Feature/DatabaseSeederTest.php](tests/Feature/DatabaseSeederTest.php), [tests/Feature/RoleSeederTest.php](tests/Feature/RoleSeederTest.php), [tests/Feature/GroupSeederTest.php](tests/Feature/GroupSeederTest.php), [tests/Feature/DirectionSeederTest.php](tests/Feature/DirectionSeederTest.php) | Contrats du seeder ADMIN initial, orchestration, rôles système, et absence de données d'organisation artificielles. |
| [tests/Feature/AuthorizationAccessTest.php](tests/Feature/AuthorizationAccessTest.php) | Règles de rôles et séparation des directions, y compris les checks des policies Activity/Direction. |
| [tests/Feature/ActivityCreationVersionTest.php](tests/Feature/ActivityCreationVersionTest.php) | Création/version de référence, modification, publication, archivage/désarchivage, suppression logique et limites d'accès DIRECTEUR/SG/ADMIN. |
| [tests/Feature/ActivityModalTest.php](tests/Feature/ActivityModalTest.php) | Détails Livewire d'une activité publiée, refus des autres directions, brouillons, archives et activités supprimées. |
| [tests/Feature/ActivitySharingTest.php](tests/Feature/ActivitySharingTest.php) | Conteneurs, sélection par direction/statut, confirmation d'e-mail explicite, accès lecture seule, fichiers privés, révocation, expiration, anciennes lignes et retrait d'activités lors de l'archivage/suppression. |
| [tests/Feature/UserProfileTest.php](tests/Feature/UserProfileTest.php), [tests/Feature/AdminUserTableTest.php](tests/Feature/AdminUserTableTest.php) | Profil/mot de passe et limites de l'interface des sessions; filtrage interactif de la liste des utilisateurs. Le test de changement de mot de passe ne démontre pas la révocation de toutes les sessions. |
| [tests/Feature/ExampleTest.php](tests/Feature/ExampleTest.php), [tests/Unit/ExampleTest.php](tests/Unit/ExampleTest.php) | Tests Laravel/PHPUnit d'exemple; à distinguer des scénarios métier dédiés. |

## 5. Fonctionnement des couches Laravel

### Routes

Une route associe une méthode HTTP et un chemin à une action, puis lui donne un nom réutilisable. Les appels Blade comme `route('admin.users.show', $user)` évitent de recopier les chemins d'URL. Dans MEH, Les routes web actuelles sont toutes dans [routes/web.php](routes/web.php); il n'y a pas de fichier API observé.

### Middleware

Un middleware s'exécute avant/après la logique de route. Laravel fournit notamment `web`, `guest` et `auth`; MEH ajoute les alias `role` et `direction`, ainsi que `TrackUserSession` à toutes les requêtes web. Une page protégée ne doit pas être rendue publique simplement parce que son lien a disparu du menu.

### Contrôleurs

Les contrôleurs traduisent la requête HTTP en opération applicative. Dans [app/Http/Controllers/Admin/UserController.php](app/Http/Controllers/Admin/UserController.php), par exemple, une modification est validée, autorisée, transmise au service de compte, puis redirigée avec un message flash. Éviter d'y recopier des règles métier déjà dans un service.

### Policies et Gates

Un Gate répond à une capacité nommée, par exemple `admin`. Une Policy regroupe les décisions sur un type de ressource, par exemple « cet ADMIN peut-il révoquer les sessions de cet utilisateur ? ». [AppServiceProvider](app/Providers/AppServiceProvider.php) enregistre ces contrôles. Le contrôleur appelle `authorize`, tandis que Blade peut masquer une action avec `@can`; le contrôle serveur reste obligatoire.

### Services

Un service rassemble une opération métier qui peut servir à plusieurs points d'entrée et qui doit rester cohérente en transaction. MEH utilise notamment `AccountRequestService`, `UserAccountService`, `UserSessionService`, `DirectorAssignmentService` et `AccountAuditService`. Avant d'ajouter un service, vérifier si l'opération appartient déjà à l'un de ceux-ci.

### Modèles Eloquent

Un modèle relie une classe PHP à une table et expose des relations. Par exemple, `Direction::group()` permet d'obtenir son groupe, tandis que `Group::directions()` renvoie les directions rattachées. Les casts, champs cachés et relations influencent aussi l'authentification et les réponses; une modification de modèle doit être couverte par un test.

### Migrations et seeders

Une migration fait évoluer le schéma; son `up()` applique une transformation et son `down()` la décrit à rebours. La table `migrations` enregistre ce qui a été appliqué sur une base. Ne jamais éditer une migration déjà partagée/appliquée pour changer le schéma : créer une nouvelle migration seulement après validation du besoin et sauvegarde appropriée.

Un seeder insère des données initiales. Le seeder ADMIN lit des secrets depuis l'environnement et écrit aussi une trace d'audit; l'exécuter n'est pas une opération de lecture. Les seeders de groupes et directions sont volontairement vides.

### Vues Blade, composants et layouts

Une vue Blade produit du HTML à partir des données fournies par le contrôleur. Les layouts définissent la structure commune et `{{ $slot }}` reçoit le contenu enfant. Les composants `x-form.field` et `x-ui.status-message` réduisent la duplication, mais ne valident pas les données serveur.

Les formulaires de modification doivent inclure le jeton CSRF (`@csrf`). Pour les méthodes non prises en charge nativement par HTML, Blade simule PUT/PATCH avec `@method`. Le code d'affichage ne doit jamais exposer de hash de session ou de mot de passe.

### CSS, JavaScript, Livewire et Vite

Vite compile les entrées listées dans [vite.config.js](vite.config.js), puis le layout authentifié charge `meh.css`, `calendar.css` et `app.js`. `app.js` importe [calendar.js](resources/js/calendar.js); les vues DIRECTEUR fournissent les événements JSON à FullCalendar. Les clics ouvrent [ActivityModal](app/Livewire/ActivityModal.php), qui recharge l'activité et revérifie son statut et sa direction. Livewire sert aussi au tableau ADMIN des utilisateurs. La présentation principale reste Blade avec CSS dédié; la présence de Tailwind dans les dépendances ne signifie pas que les layouts chargent `app.css`.

### Configuration

Les fichiers de [config/](config/) donnent des valeurs par défaut et lisent les variables d'environnement avec `env()`. En fonctionnement, Laravel met cette configuration en cache; les commandes de cache peuvent donc être nécessaires après un changement d'environnement, mais ne doivent pas être confondues avec une modification du code métier. Ne pas publier de valeur secrète de [`.env`](.env).

## 6. Fonctionnalités MEH et niveau d'implémentation

| Domaine | Code réellement raccordé | Ce qui reste à distinguer |
|---|---|---|
| Authentification | Connexion/déconnexion par guard web, compte actif requis, redirection selon ADMIN/SG/DIRECTEUR; le middleware [TrackUserSession](app/Http/Middleware/TrackUserSession.php) vérifie le registre à chaque requête authentifiée. | Le broker de réinitialisation existe mais aucune route de récupération n'est définie. Aucun throttling/lockout de connexion après cinq échecs n'a été trouvé, contrairement à [directive.md](directive.md). |
| Sessions et profil | Liste/révocation des sessions propres, révocation forcée ADMIN, désactivation qui invalide les sessions, modification du profil et du mot de passe. Le hash de session est conservé dans `user_sessions`. | Le changement de mot de passe par l'utilisateur ne révoque pas ses sessions, contrairement à la règle validée de la directive. Les changements de session sont vérifiés par le middleware à la prochaine requête. |
| Rôles et autorisations | Rôles utilisés : ADMIN, SG et DIRECTEUR. Routes authentifiées protégées par `auth` et des Gates `can:admin`, `can:sg`, `can:director`; le middleware web suit aussi les sessions. | Les masques de navigation ne sont pas une autorisation. Certaines actions d'activité appliquent des vérifications explicites dans le contrôleur plutôt qu'une Policy unique. |
| Demandes et comptes | Formulaire public de demande SG/DIRECTEUR; traitement ADMIN; `AccountRequestService` et `UserAccountService` valident les règles, agissent en transaction et écrivent des traces. Gestion ADMIN de comptes, rôles, directions et sessions. | Création publique d'un compte ADMIN interdite; les protections du dernier ADMIN et de l'unicité d'un directeur doivent être conservées. Pas de parcours de récupération de mot de passe raccordé. |
| Groupes, directions et catégories | ADMIN peut consulter/créer/modifier les groupes, directions et catégories. Les catégories peuvent être globales ou directionnelles, actives/inactives; le formulaire d'activité ne propose que les catégories actives globales ou de sa direction. | Aucune suppression de groupe/direction/catégorie n'est proposée. Écart à clarifier : [reglesPlanning.md](reglesPlanning.md) attribue au directeur la gestion des catégories de sa direction, mais les routes de catégories exigent ADMIN. Les changements de groupes/directions/catégories ne sont pas raccordés à l'audit général. |
| Activités | DIRECTEUR voit publiées, brouillons et archives de sa direction; il peut gérer les activités de cette direction, y compris celles créées par le SG. SG consulte les publiées des directions et ne voit que ses propres brouillons; ses modifications sont limitées à ses propres activités. Création, modification, publication, archivage/désarchivage pour le directeur, suppression logique, participants, liens et versions sont raccordés. | ADMIN n'a pas de routes de gestion des activités. Le report est implémenté comme méthode et tables, mais aucune route n'expose l'action affichée. Sans catégorie fournie, l'activité requiert la catégorie système créée par `ActivityCategorySeeder`, qui n'est pas appelé par `DatabaseSeeder`. Le désarchivage est disponible au directeur; aucune restauration des suppressions logiques ni suppression définitive par route n'a été trouvée. Les droits SG sur l'archivage et la suppression restent à confronter au référentiel. |
| Calendrier et détail | Accueil et page Planning du DIRECTEUR alimentent FullCalendar avec les activités publiées de sa direction; affichage mois/semaine/jour/liste et modale Livewire au clic. | Le calendrier est un parcours DIRECTEUR, pas un calendrier général du SG. La modale ne montre que les activités publiées, non archivées et de la direction du directeur. Le reste des usages calendrier n'est pas établi par ces routes. |
| Pièces jointes et liens | Création d'activité accepte des fichiers privés (types contrôlés, 20 Mo par fichier, 100 Mo au total) et des liens HTTP/HTTPS. Dans le partage, le téléchargement de fichiers revérifie visiteur, partage, activité publiée et rattachement au conteneur. | Aucune route interne de téléchargement d'un fichier d'activité n'a été trouvée; le téléchargement repéré est celui du partage public vérifié. Le contrôleur d'édition ne traite pas les uploads existants comme un parcours complet de remplacement/suppression. |
| Partage | DIRECTEUR crée et gère ses conteneurs, ajoute des activités publiées de sa direction, choisit 24 h/7/30 jours, récupère ou fait tourner le lien, désactive/supprime le conteneur et révoque des visiteurs vérifiés. Les activités sont sélectionnées explicitement et leurs changements publiés restent visibles. | L'envoi de l'e-mail de vérification est requis pour le parcours visiteur, mais le mailer par défaut est `log`. Les partages sont liés à leur créateur; le transfert lors d'un départ/changement de directeur n'est pas traité. La désactivation du compte propriétaire révoque ses sessions mais ne désactive pas ses conteneurs : le contrôle d'accès public vérifie l'état du partage, pas l'état du compte propriétaire. Le modèle d'invitation initial n'est pas le mécanisme de visiteurs actuellement utilisé. |
| Visiteurs du partage | Toute personne disposant du lien arrive sur l'identification; nom déclaré, e-mail vérifié au moyen d'un lien à usage unique d'une heure puis clic explicite. Le cookie d'accès dure au plus 30 jours; contenu mensuel en lecture seule. | L'accès dépend du transport courriel et de l'`APP_URL` réellement configurés. L'adresse e-mail seule est vérifiée; le nom est déclaratif. |
| Historique, audit et notifications | `ActivityVersionService` stocke une référence et des diffs sur les champs suivis. Le journal ADMIN couvre les opérations administratives décrites dans la section [Journal d'administration](#journal-dadministration-actions-admin). | Le journal ADMIN est distinct de l'historique métier des activités. La page DIRECTEUR « Historiques » liste les activités courantes sans parcourir leurs versions; aucun périmètre métier commun au Directeur et au SG n'est établi. Les groupes, activités et partages ne sont pas couverts par le journal ADMIN. Aucun centre de notifications ou workflow de signalement n'est raccordé; le fichier `NotificationService.php` ne contient pas une classe de service. |
| Exercice | Routes et contrôleur dédiés pour connexion, recherche, accueil et déconnexion d'un `ExerciceCompte`; table et vues distinctes des utilisateurs MEH. | Parcours isolé, absent de la navigation par rôle et utilisant une clé de session parallèle au guard MEH. Sa finalité, ses utilisateurs et son niveau d'exigence opérationnelle ne sont pas documentés dans le code examiné. |

### Journal d'administration (actions ADMIN)

Le journal est accessible depuis l'espace ADMIN, par l'entrée « Journaux d'activité » de la navigation et la carte du tableau de bord. Son URL est `GET /admin/audit-logs` et son nom de route est `admin.audit-logs.index`. La route appartient au groupe `auth` et `can:admin`; le Gate `admin` vérifie le rôle existant `ADMIN`. SG, DIRECTEUR et les visiteurs non authentifiés ne sont pas autorisés. La navigation n'est qu'un raccourci : le contrôle est appliqué côté serveur.

Les écritures classées sont créées par [AccountAuditService](app/Services/AccountAuditService.php) dans la transaction de l'opération métier. Les classifications persistées dans `audit_logs.classification` et leurs actions sont :

| Classification | Actions consignées | Données avant/après utiles |
|---|---|---|
| Comptes | Création (`user.created`), création après approbation d'une demande (`user.created_from_account_request`), modification (`user.updated`) et désactivation (`user.deactivated`). | Nom, prénom, e-mail, rôle (identifiant et code), direction (identifiant et nom) et statut. Les créations ont un état « avant » nul. |
| Rôles et accès | Changement de rôle (`user.role_changed`) lors d'une modification de compte qui change effectivement le rôle. La modification du compte est aussi visible dans « Comptes ». | Code du rôle avant et après. Les permissions sont fixées par les Gates/Policies du code; aucune interface de modification de permissions n'existe, donc ces changements ne sont pas journalisés. |
| Directions | Création (`direction.created`) et modification (`direction.updated`). | Groupe (identifiant et nom), nom, code et description. |
| Catégories | Création (`category.created`) et modification (`category.updated`). | Direction (identifiant et nom), nom, description, couleur et état actif. |

Chaque entrée classée conserve `actor_id`, `created_at`, `action`, `entity_type`, `entity_id` et un objet JSON dans `description` pour les valeurs « before »/« after ». La page affiche l'administrateur, la date et l'heure, une action libellée, la cible et les changements; les résultats sont triés du plus récent au plus ancien et paginés par 25. Les filtres sont la classification, la période (`date_from` / `date_to`) et l'administrateur (`actor_id`).

Les instantanés destinés au journal n'incluent ni mot de passe, ni numéro de téléphone, ni jeton/secret. Ils incluent des données d'identification nécessaires telles que nom et e-mail. Les champs descriptifs de direction et de catégorie sont consignés avant/après; ne pas y saisir de secret. Les opérations refusées ou échouées ne sont pas consignées. La page est en lecture seule, sans route d'édition ou de suppression; le modèle [AuditLog](app/Models/AuditLog.php) bloque aussi les mises à jour et suppressions Eloquent. Ce garde-fou n'empêche pas une modification directe de la base par SQL.

Le journal couvre les actions d'administration, pas l'historique métier des activités destiné au Directeur et au SG. L'écran « Historiques » actuel est côté Directeur et n'affiche pas les versions `activity_versions`; un périmètre métier commun, ses utilisateurs et ses règles restent à définir.

Limites actuelles : aucun export n'est proposé; aucune durée de conservation ou suppression automatique n'est définie. La page sélectionne seulement les lignes avec `classification` non nulle : les anciennes traces générales d'`audit_logs` n'ayant pas de classification peuvent donc ne pas apparaître; aucune conversion automatique n'est prévue.

## 7. Modèle de données

Les relations ci-dessous résument les relations Eloquent et clés étrangères observées. Elles décrivent le schéma, pas le degré d'implémentation de l'interface.

```mermaid
erDiagram
    GROUPS ||--o{ DIRECTIONS : regroupe
    ROLES ||--o{ USERS : attribue
    DIRECTIONS ||--o{ USERS : rattache
    DIRECTIONS ||--o{ ACTIVITY_CATEGORIES : classe
    USERS ||--o{ USER_SESSIONS : ouvre
    DIRECTIONS ||--o{ ACTIVITIES : planifie
    USERS ||--o{ ACTIVITIES : cree
    ACTIVITY_CATEGORIES ||--o{ ACTIVITIES : categorise
    ACTIVITIES ||--o{ ACTIVITY_PEOPLE : associe
    ACTIVITIES ||--o{ ACTIVITY_VERSIONS : versionne
    ACTIVITIES ||--o{ ACTIVITY_RESCHEDULES : reporte
    ACTIVITIES ||--o{ ACTIVITY_ATTACHMENTS : documente
    USERS ||--o{ ACTIVITY_SHARES : cree
    DIRECTIONS ||--o{ ACTIVITY_SHARES : delimite
    ACTIVITY_SHARES ||--o{ SHARE_VISITORS : identifie
    SHARE_VISITORS ||--o{ SHARE_VISITOR_ACCESSES : autorise
    ACTIVITY_SHARES ||--o{ ACTIVITY_SHARE_ACTIVITIES : partage
    ACTIVITIES ||--o{ ACTIVITY_SHARE_ACTIVITIES : inclus
    USERS ||--o{ ACCOUNT_REQUESTS : examine
    ROLES ||--o{ ACCOUNT_REQUESTS : demande
    USERS ||--o{ NOTIFICATIONS : recoit
    USERS ||--o{ AUDIT_LOGS : agit
    AUDIT_LOGS ||--o{ SECURITY_REPORTS : reference
    ACTIVITY_SHARES ||--o{ SHARE_INVITATIONS : legacy
```

Repères importants :

- Une direction appartient à un groupe; un utilisateur appartient à un rôle et peut être associé à une direction.
- Les données de session sont dans `user_sessions`; Laravel utilise aussi son propre stockage de session configuré séparément (dans l'exemple, fichiers). Le hash de session sert à vérifier l'enregistrement sans stocker l'identifiant brut.
- Une activité porte `direction_id` et `created_by`. Les tables enfants conservent participants, versions, reports, pièces jointes et partage.
- `activity_share_activities` est la sélection explicite d'activités d'un conteneur. `share_visitors` conserve les identités et vérifications; `share_visitor_accesses` conserve les jetons d'appareil sous forme hachée et leur expiration/révocation.
- `share_invitations` est la structure initiale d'invitation par adresse. Le parcours web actuel de partage public utilise plutôt `share_visitors` et `share_visitor_accesses`; ne pas assimiler ces deux modèles.
- `notifications` a deux représentations Eloquent. Avant de modifier le schéma ou la relation utilisateur, comprendre la différence entre [Notification](app/Models/Notification.php) et [UserNotification](app/Models/UserNotification.php).
- Les relations exactes et contraintes figurent dans les migrations de la section [4.4](#migrations-seeders).

<a id="parcours-pratiques"></a>

## 8. Parcours pratiques : où intervenir ?

Dans chaque parcours, commencer par retrouver la route et les tests associés. Conserver la validation serveur, les contrôles d'accès et les noms de routes réutilisés dans Blade.

### Modifier une route

**Fichiers à examiner :** [routes/web.php](routes/web.php), le contrôleur concerné, sa Policy/Gate, et le test fonctionnel du parcours.

**Ordre :** trouver le nom et le groupe middleware dans `web.php` → vérifier que les contrôles d'authentification/rôle restent adaptés → mettre à jour le contrôleur ou la cible → vérifier tous les appels `route('nom')` dans les vues → ajuster/ajouter le test.

Une route sous `['auth', 'can:admin']` reçoit déjà une barrière ADMIN; ne la remplacer pas par un contrôle visuel. Pour la liste complète des routes après un changement, utiliser `php artisan route:list`.

### Créer une nouvelle route

**Fichiers à examiner :** [routes/web.php](routes/web.php), [bootstrap/app.php](bootstrap/app.php), contrôleurs voisins et [AppServiceProvider](app/Providers/AppServiceProvider.php).

**Ordre :** choisir le groupe `guest`/`auth`/`can:*` → définir méthode HTTP et nom stable → créer ou réutiliser un contrôleur → définir l'autorisation serveur → ajouter la vue si nécessaire → tester accès invité, rôle autorisé et rôle refusé.

Il n'existe pas de `routes/api.php` observé. Ne pas présenter une route web comme une API JSON sans concevoir et tester son contrat de réponse.

### Ajouter ou modifier une page

**Fichiers à examiner :** [routes/web.php](routes/web.php), contrôleur de la page, vue dans [resources/views/](resources/views/), layout partagé approprié, [resources/css/meh.css](resources/css/meh.css) et test fonctionnel.

**Ordre :** identifier les données nécessaires et leur autorisation → préparer ces données côté contrôleur/service → rendre une vue sous `x-layouts.app` ou `x-layouts.public` → utiliser les composants déjà présents → vérifier le rendu responsive et les messages flash → tester HTML utile et barrières d'accès.

La page ne doit pas réaliser de requête métier complexe ni décider seule qui a le droit de voir une ressource.

### Modifier le contenu d'un formulaire

**Fichiers à examiner :** vue et éventuel formulaire partagé (`_form.blade.php`), contrôleur `store`/`update`, service métier, migration/modèle si le champ existe déjà, test du formulaire.

**Ordre :** trouver la source de données des options → ajouter l'entrée Blade avec `old()` et l'identifiant d'erreur → ajouter la validation serveur → vérifier la règle du service et les champs autorisés du modèle → tester valeur valide, absente, invalide et refus d'autorisation.

La validation HTML et JavaScript améliore l'expérience, mais un client peut la contourner.

### Changer une règle métier

**Fichiers à examiner :** service métier existant, contrôleur appelant, Policy/Gate, modèle et tests correspondants. Pour les comptes, commencer par [UserAccountService.php](app/Services/UserAccountService.php) ou [AccountRequestService.php](app/Services/AccountRequestService.php), pas par la vue.

**Ordre :** identifier la règle et ses invariants → vérifier transaction/verrous et audit → modifier la source de vérité → vérifier tous les points d'entrée qui la réutilisent → écrire un test de comportement et un test de refus ou d'échec.

Ne pas modifier une règle validée de [directive.md](directive.md) en la remplaçant silencieusement par une supposition.

### Ajouter un champ à une table

**Fichiers à examiner :** migration existante pour le contexte, nouveau fichier de migration, modèle Eloquent, service/validation du contrôleur, vues et tests.

**Ordre :** confirmer la règle et la nullabilité → ajouter une migration additive et réversible → préciser valeur par défaut/index/clé étrangère → modifier `$fillable`, casts/masquage si nécessaire → valider les entrées → adapter l'interface et les tests → sauvegarder avant toute application sur une base contenant des données.

Ne pas modifier une migration déjà appliquée pour la faire rejouer. Les tests automatisés appliquent les migrations sur leur SQLite en mémoire; ils ne remplacent pas un contrôle de compatibilité MariaDB.

### Modifier une relation entre deux modèles

**Fichiers à examiner :** migrations des deux tables, méthodes de relation des modèles concernés, clés étrangères et tests de données.

**Ordre :** déterminer le sens et la cardinalité (belongs-to, has-many ou belongs-to-many) → mettre à jour la contrainte et/ou table pivot par migration si le schéma change → mettre à jour les deux côtés Eloquent → vérifier les suppressions restrictives, le chargement eager et les autorisations → tester relation présente et absente.

### Modifier les droits d'un rôle

**Fichiers à examiner :** [Role.php](app/Models/Role.php), [User.php](app/Models/User.php), [AppServiceProvider.php](app/Providers/AppServiceProvider.php), middleware, Policy, routes, navigation et tests d'accès.

**Ordre :** localiser la décision réelle côté serveur → modifier Gate/Policy/service selon la ressource → examiner toutes les routes concernées → aligner le menu sans le considérer comme sécurité → écrire des tests positifs et négatifs par rôle.

Pour la V1, les rôles sont ADMIN, SG et DIRECTEUR. Ne pas réintroduire CHEF_SERVICE.

### Ajouter une fonctionnalité

**Fichiers à examiner :** règle correspondante de [directive.md](directive.md), route voisine, contrôleur/service existant, modèle/migration si nécessaire, Policy, composants Blade, configuration du menu et tests.

**Ordre :** séparer exigence confirmée et décision ouverte → décrire l'entrée utilisateur et les droits → réutiliser les services existants → ajouter le plus petit parcours complet → couvrir les refus et les effets de bord → valider sur l'environnement de test. Ne pas ajouter de dépendance sans nécessité et accord.

### Modifier l'authentification

**Fichiers à examiner :** [config/auth.php](config/auth.php), [routes/web.php](routes/web.php), [AuthenticatedSessionController.php](app/Http/Controllers/Auth/AuthenticatedSessionController.php), [User.php](app/Models/User.php), [UserSessionService.php](app/Services/UserSessionService.php), [TrackUserSession.php](app/Http/Middleware/TrackUserSession.php), vues dans [resources/views/auth/](resources/views/auth/) et tests d'authentification.

**Ordre :** vérifier le guard/provider → suivre connexion/déconnexion et régénération/invalidation de session → préserver le statut actif et le hash du registre → vérifier les chemins CSRF et la redirection par rôle → tester succès, échec, session révoquée et rôle.

La configuration du broker de mot de passe ne signifie pas que les pages de récupération sont implémentées.

### Modifier la gestion des sessions

**Fichiers à examiner :** migration `user_sessions`, [UserSession.php](app/Models/UserSession.php), [UserSessionService.php](app/Services/UserSessionService.php), [TrackUserSession.php](app/Http/Middleware/TrackUserSession.php), le contrôleur Auth, [UserAccountService.php](app/Services/UserAccountService.php) et tests associés.

**Ordre :** définir si l'action vise la session courante ou toutes les sessions → faire écrire/révoquer le registre par le service → vérifier que seule l'empreinte SHA-256 est stockée et que les lignes historiques sont conservées → vérifier que le middleware rejette la session révoquée à sa prochaine requête → tester qu'aucun autre utilisateur n'est touché.

La désactivation et la déconnexion forcée sont deux opérations distinctes : la première désactive aussi le compte; la seconde conserve son état.

### Changer un élément visuel

**Fichiers à examiner :** vue concernée, composant/layout, [resources/css/meh.css](resources/css/meh.css), [vite.config.js](vite.config.js), et si nécessaire [resources/js/app.js](resources/js/app.js).

**Ordre :** vérifier si le style appartient à un composant commun → modifier le style central plutôt que multiplier les blocs `<style>` → préserver l'accessibilité et le responsive → exécuter `npm run build` → vérifier les vues impactées.

Les layouts partagés actuels chargent `meh.css`; ne pas supposer que Tailwind ou `app.js` est chargé partout.

### Modifier un composant Blade

**Fichiers à examiner :** fichier dans [resources/views/components/](resources/views/components/), toutes ses utilisations, layout et CSS associé.

**Ordre :** repérer ses propriétés `@props` et son slot → vérifier les formulaires/pages réutilisateurs → changer l'API du composant avec les appels correspondants → tester les pages publiques et authentifiées concernées.

Un composant de champ affiche les erreurs; il ne remplace pas `$request->validate()` dans le contrôleur ou une validation métier dans le service.

### Ajouter un test

**Fichiers à examiner :** test voisin dans [tests/Feature/](tests/Feature/) ou [tests/Unit/](tests/Unit/), [tests/TestCase.php](tests/TestCase.php), [tests/bootstrap.php](tests/bootstrap.php), [phpunit.xml](phpunit.xml) et factory utile.

**Ordre :** choisir un test Feature pour un parcours HTTP/DB, Unit pour une règle isolée → créer des données avec une factory adaptée ou les helpers du test → tester résultat et effets de bord → lancer le fichier ciblé, puis la suite au besoin.

Ne pas retirer les garde-fous SQLite. La configuration de test refuse explicitement une base autre que SQLite `:memory:`.

### Comprendre et corriger une erreur

**Fichiers/outils à examiner :** message exact, trace, route nommée, contrôleur/service/modèle impliqué, [config/logging.php](config/logging.php), journaux sous [storage/logs/](storage/logs/), test qui reproduit, diagnostics Laravel/PHP.

**Ordre :** reproduire sans exposer de secret → isoler la première erreur applicative de la trace → suivre la donnée depuis la route jusqu'au modèle/vue → vérifier la configuration mise en cache si le symptôme vient de `.env` → ajouter un test de non-régression → exécuter le test le plus ciblé.

Les journaux peuvent contenir des données personnelles; ne pas les publier sans filtrage.

## 9. Tests et validation

Les commandes principales sont :

```powershell
php artisan test --compact
php artisan test --compact tests/Feature/AdminAccountWorkspaceTest.php
vendor/bin/pint --dirty --format agent
npm run build
php artisan route:list
```

Le premier test ciblé peut être remplacé par le chemin du fichier directement couvert. `php artisan route:list` sert à contrôler les routes enregistrées et leurs middleware; il ne remplace pas les tests de refus d'accès.

Pour les changements de compte ou session, commencer par les tests correspondants parmi `AdminAccountWorkspaceTest`, `D5AccountManagementTest`, `UserSessionAuthenticationTest`, `UserProfileTest` et `DashboardAccessTest`.

Pour les changements d'activité, de calendrier, de catégories ou de Partage, sélectionner respectivement `ActivityCreationVersionTest`, `ActivityModalTest`, `AdminActivityCategoryManagementTest` ou `ActivitySharingTest`. Les tests de Partage couvrent notamment les URLs directes, les activités d'une autre direction ou non publiées, l'e-mail explicite à usage unique, la lecture seule, les fichiers privés, la révocation, l'expiration et la suppression du lien pivot lors de l'archivage/suppression logique.

Dans le dépôt observé, PHPUnit utilise SQLite `:memory:` et chaque test Laravel utilise une transaction. Le bootstrap refuse `DB_URL` non vide et `TestCase` ne laisse que la connexion SQLite disponible. Ne pas désactiver ces contrôles et ne pas utiliser MariaDB pour les tests automatisés.

Le projet n'a pas de commande `npm test`; les ressources front-end se valident par `npm run build`, puis par inspection du rendu si un changement visuel le nécessite.

## 10. Configuration et environnements

### Variables d'environnement

`.env` est local, non versionné et peut contenir des secrets. [`.env.example`](.env.example) est un modèle sans configuration locale réelle. Les paramètres pertinents sont lus par les fichiers de configuration correspondants :

- Base de données : `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` dans [config/database.php](config/database.php).
- Session : `SESSION_DRIVER`, `SESSION_LIFETIME` et options de cookie dans [config/session.php](config/session.php). L'exemple du dépôt indique `file` et 10 080 minutes (sept jours); l'environnement effectif peut remplacer ces valeurs.
- Premier ADMIN : `MEH_ADMIN_NAME`, `MEH_ADMIN_FIRSTNAME`, `MEH_ADMIN_EMAIL`, `MEH_ADMIN_PASSWORD`, rassemblés dans [config/meh.php](config/meh.php).
- Courriel : `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` et `MAIL_FROM_NAME`. `.env.example` choisit `MAIL_MAILER=log`; ce choix journalise le message de vérification au lieu de l'envoyer. Pour une livraison réelle, configurer un transport autorisé et tester la réception; aucune valeur SMTP réelle n'est fournie dans le dépôt.
- URLs et jetons chiffrés : `APP_URL` doit être l'URL publique correcte, notamment pour les courriels; `APP_KEY` doit être initialisée et conservée stable pour déchiffrer le lien public actif enregistré par le partage.
- Fichiers : `FILESYSTEM_DISK=local` dans l'exemple. Le disque `local` est privé sous `storage/app/private`; ne pas publier les fichiers d'activité avec `storage:link`.
- Front-end : `VITE_APP_NAME`, consommé par l'outillage Vite.

Le dépôt ne permet pas de déduire à lui seul la connexion MariaDB actuellement sélectionnée sur une machine : la valeur réelle vient de `.env` et n'est volontairement pas reproduite dans ce guide.
Le dépôt ne confirme pas que la migration de partage public ni celle de classification du journal d'administration ont été appliquées à une base persistante. Après avoir vérifié que `.env` et `DB_CONNECTION` ciblent bien l'environnement voulu, `php artisan migrate:status` permet de consulter leur état sans appliquer les migrations. Ne pas exécuter une commande de migration avant d'avoir confirmé la base cible.

### Environnement de test

[phpunit.xml](phpunit.xml) impose `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `SESSION_DRIVER=array`, cache `array`, file synchrone et mailer `array`. [tests/bootstrap.php](tests/bootstrap.php) et [tests/TestCase.php](tests/TestCase.php) contrôlent ces valeurs avant les tests. L'application hors tests et PHPUnit ont donc des configurations distinctes.

### Dépendances observées

Le manifeste PHP exige PHP `^8.3`; les versions directes relevées par Composer incluent Laravel 13.40.0, Livewire 4.4.8, PHPUnit 12.5.43 et Pint 1.32.1. Le manifeste JavaScript déclare FullCalendar `^7.1.4`, Vite `^8.0.0`, Tailwind CSS `^4.0.0` et Lucide. Consulter les manifestes et fichiers de verrouillage avant d'utiliser une API dépendante d'une version; ces valeurs ne garantissent pas la version réellement déployée.

## 11. Précautions et points sensibles

1. **Ne pas confondre migration et déploiement.** Une migration présente dans Git n'établit pas si elle est appliquée à une base donnée.
2. **Conserver les rôles V1.** ADMIN, SG et DIRECTEUR uniquement; pas de CHEF_SERVICE.
3. **Séparer demande et compte.** L'approbation/refus est dans le module de demandes; la fiche utilisateur n'est pas une voie de décision.
4. **Ne pas contourner les services de compte.** Ils portent la protection du dernier ADMIN, l'affectation exclusive d'un directeur, l'audit et la révocation de session.
5. **Session ≠ compte.** La révocation globale ne désactive pas le compte; l'activation ne restaure pas de session révoquée.
6. **Ne jamais stocker l'identifiant brut d'une session ou d'un accès visiteur.** Les tables de sessions et d'accès visiteur conservent des empreintes; les liens d'e-mail contiennent des jetons temporaires et doivent rester protégés.
7. **Protéger les fichiers d'activité.** Ils sont écrits sur le disque privé. Le parcours public de Partage vérifie le partage, le visiteur, l'activité publiée et le rattachement; aucun lien direct vers le chemin privé ne doit être ajouté.
8. **Préserver la clé de chiffrement.** Le jeton public est stocké à la fois hashé (recherche) et chiffré (récupération autorisée). Une rotation/perte d'`APP_KEY` peut empêcher de restituer le lien actif; une rotation du lien en crée un nouveau et invalide l'ancien.
9. **Ne pas confondre le mailer `log` avec un transport de livraison.** Les courriels de confirmation peuvent contenir des URL à jetons dans les journaux; limiter et protéger leur accès si ce mailer est utilisé.
10. **Journal ADMIN en lecture seule, sans immutabilité SQL.** L'application ne propose pas de route de modification/suppression et `AuditLog` bloque ces actions Eloquent; une requête SQL directe peut toujours altérer les données. Aucune durée de conservation ou suppression automatique n'est définie.
11. **Comprendre les deux modèles de notification.** [Notification](app/Models/Notification.php) et [UserNotification](app/Models/UserNotification.php) ciblent la même table avec des comportements différents. [app/Services/NotificationService.php](app/Services/NotificationService.php) ne déclare pas de service de notification.
12. **Sauvegarder avant toute écriture sur une base persistante.** Les migrations, seeders et scripts de mise en place peuvent changer les données. Le script Composer `setup` lance une migration; vérifier sa cible avant de l'utiliser.
13. **Ne pas modifier une migration déjà appliquée.** Ajouter une migration additive, la tester sur SQLite, puis vérifier sa compatibilité avec la base cible et prévoir une sauvegarde/restauration.
14. **Ne pas exécuter le seeder d'exercice en production.** `ExerciceCompteSeeder` est séparé du seeding normal et contient des données de démonstration.
15. **Les règles JavaScript ne sont pas des autorisations.** Toute validation ou restriction de rôle/direction doit aussi être appliquée côté serveur.
16. **Clarifier les décisions produit encore ouvertes.** Transfert des partages lors d'un changement de directeur, droits sur les catégories, audit des opérations, récupération/restauration des activités et portée du module Exercice ne doivent pas être déduits d'un écran.
17. **Statut du compte propriétaire et Partages.** Le code ne désactive pas automatiquement les partages publics lors de la désactivation du compte directeur. Décider si cette continuité est voulue et définir le transfert/traitement des conteneurs.
18. **Relire les documents évolutifs.** [directive.md](directive.md), [reglesPlanning.md](reglesPlanning.md) et [progress.md](progress.md) contiennent des états ou règles qui peuvent diverger du code actuel; signaler l'écart avant de trancher.

## 12. Glossaire

| Terme | Explication |
|---|---|
| Artisan | Interface en ligne de commande de Laravel, appelée par `php artisan`. |
| Blade | Moteur de templates Laravel; les fichiers se terminent par `.blade.php`. |
| Cast | Conversion automatique d'un attribut Eloquent, par exemple JSON en tableau ou timestamp en objet date. |
| Eloquent | ORM Laravel qui mappe les tables aux modèles PHP et fournit les relations/requêtes. |
| Gate | Capacité d'accès globale nommée, par exemple `admin`. |
| Middleware | Code exécuté autour d'une requête avant d'atteindre sa route. |
| Migration | Version de code qui crée ou transforme le schéma de base de données. |
| Policy | Classe qui décide si un utilisateur peut agir sur un type précis de ressource. |
| Seeder | Code qui insère des données initiales dans la base configurée. |
| Service | Classe qui porte une opération métier réutilisable, parfois transactionnelle. |
| Session | État d'authentification conservé entre plusieurs requêtes d'un navigateur. Dans MEH, `user_sessions` sert aussi de registre de contrôle/révocation. |
| Soft delete / suppression logique | Marquer une ligne supprimée sans l'effacer immédiatement de la table. |
| Transaction | Groupe d'écritures validé en entier, ou annulé si l'opération échoue. |
| Vite | Outil qui compile CSS/JavaScript et relie les assets compilés aux vues Laravel. |

## 13. Index pratique

| Besoin | Premier endroit à ouvrir |
|---|---|
| Routes et URL nommées | [routes/web.php](routes/web.php) |
| Contrôle d'accès et rôles | [app/Providers/AppServiceProvider.php](app/Providers/AppServiceProvider.php), policies dans [app/Policies/](app/Policies/) |
| Journal d'administration | [AdminAuditLogController.php](app/Http/Controllers/Admin/AdminAuditLogController.php), [AccountAuditService.php](app/Services/AccountAuditService.php), [AuditLog.php](app/Models/AuditLog.php) |
| Connexion, déconnexion, sessions | [AuthenticatedSessionController.php](app/Http/Controllers/Auth/AuthenticatedSessionController.php), [UserSessionService.php](app/Services/UserSessionService.php), [TrackUserSession.php](app/Http/Middleware/TrackUserSession.php) |
| Demandes de compte | [AccountRequestController.php](app/Http/Controllers/AccountRequestController.php), [Admin/AccountRequestController.php](app/Http/Controllers/Admin/AccountRequestController.php), [AccountRequestService.php](app/Services/AccountRequestService.php) |
| Utilisateurs ADMIN | [Admin/UserController.php](app/Http/Controllers/Admin/UserController.php), [UserAccountService.php](app/Services/UserAccountService.php), [UserPolicy.php](app/Policies/UserPolicy.php) |
| Groupes/directions | [Admin/GroupController.php](app/Http/Controllers/Admin/GroupController.php), [Admin/DirectionController.php](app/Http/Controllers/Admin/DirectionController.php), modèles et migrations correspondants |
| Catégories et initialisation | [CategorieController.php](app/Http/Controllers/Admin/CategorieController.php), [ActivityCategorySeeder.php](database/seeders/ActivityCategorySeeder.php), [DatabaseSeeder.php](database/seeders/DatabaseSeeder.php) |
| Activités et versions | [ActivityController.php](app/Http/Controllers/Activity/ActivityController.php), [ActivityPolicy.php](app/Policies/ActivityPolicy.php), [ActivityVersionService.php](app/Services/ActivityVersionService.php) |
| Calendrier DIRECTEUR | [DirecteurController.php](app/Http/Controllers/Directeur/DirecteurController.php), [calendar.js](resources/js/calendar.js), [ActivityModal.php](app/Livewire/ActivityModal.php) |
| Partages et visiteurs publics | [ActivityShareController.php](app/Http/Controllers/Directeur/ActivityShareController.php), [PublicActivityShareController.php](app/Http/Controllers/PublicActivityShareController.php), [ShareAccessService.php](app/Services/ShareAccessService.php) |
| Audit des comptes | [AccountAuditService.php](app/Services/AccountAuditService.php), [AuditLog.php](app/Models/AuditLog.php), tests D5 |
| Schéma et relations | [database/migrations/](database/migrations/), [app/Models/](app/Models/) |
| Layout/navigation | [components/layouts/](resources/views/components/layouts/), [config/navigation.php](config/navigation.php) |
| Champs et messages réutilisables | [components/form/](resources/views/components/form/), [components/ui/](resources/views/components/ui/) |
| Styles responsive actuels | [resources/css/meh.css](resources/css/meh.css) |
| Isolation PHPUnit | [phpunit.xml](phpunit.xml), [tests/bootstrap.php](tests/bootstrap.php), [tests/TestCase.php](tests/TestCase.php) |
| Versions des dépendances | [composer.json](composer.json), [composer.lock](composer.lock), [package.json](package.json), [package-lock.json](package-lock.json) |
| Règles fonctionnelles | [directive.md](directive.md), en vérifiant les sections datées qui peuvent être périmées |
