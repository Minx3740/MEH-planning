# **MEH — Règles de gestion du planning et des activités**

**Document de référence — Version harmonisée du 9 décembre 2026 (version précédente : 23 novembre 2026)**

Ce document rassemble les règles fonctionnelles validées concernant la création et la gestion des activités dans MEH. Il sert de référence commune pour le développement du formulaire, du contrôleur, des modèles et de la base de données.

L'objectif est de conserver un fonctionnement cohérent entre les différentes parties de l'application et d'éviter d'introduire des comportements qui n'ont pas été décidés.

## **1. Création d'une activité**

Une activité est toujours rattachée à une direction.

- Le directeur crée une activité depuis son propre espace de direction.
- Le SG doit d'abord sélectionner une direction, puis créer l'activité depuis cette direction.
- La direction est automatiquement associée à l'activité.
- Le formulaire ne doit donc pas proposer de liste déroulante permettant de choisir une autre direction.
- L'utilisateur connecté est enregistré comme créateur de l'activité (`created_by`).
- Une activité nouvellement créée possède le statut `DRAFT` (brouillon).

### 1.1. Visibilité et permissions

- Le SG peut consulter les activités publiées des autres directions.
- Le SG peut consulter ses propres activités, y compris ses brouillons.
- Les brouillons créés par les directeurs des autres directions restent invisibles au SG. Il ne dispose pas d'une visibilité globale sur tous les brouillons.
- Les directeurs ne consultent et ne gèrent que les activités de leur propre direction.
- Ces règles de visibilité et les autorisations de consultation sont contrôlées côté serveur.
- [À DÉFINIR] Visibilité, par le directeur concerné, d'un brouillon créé par le SG et rattaché à sa direction.

Les champs généraux sont les suivants :

| Champ       | Règle                                                                                                      |
| ----------- | ---------------------------------------------------------------------------------------------------------- |
| Titre       | Obligatoire, maximum 200 caractères                                                                        |
| Description | Facultative                                                                                                |
| Lieu        | Facultatif, maximum 255 caractères                                                                         |
| Priorité    | Obligatoire : LOW, NORMAL ou HIGH                                                                          |
| Catégorie   | Facultative dans le formulaire, avec attribution automatique de « Sans catégorie » si aucune n'est choisie |

Aucun champ relatif au budget ou aux objectifs de l'activité n'a été validé à ce stade.

## **2. Gestion des dates et de la durée**

La planification est libre : aucune période mensuelle ou annuelle n'est imposée.

Une activité peut durer une seule journée ou plusieurs jours.

Les règles sont les suivantes :

1. La date de début est facultative lors de la création d'un brouillon.
2. La date de fin est également facultative.
3. Une date de fin ne peut pas être renseignée sans date de début.
4. La date de fin ne peut pas être antérieure à la date de début.
5. Un brouillon peut être enregistré sans aucune date.
6. Une activité ne peut pas être publiée si sa date de début n'est pas renseignée.
7. La récurrence des activités n'est pas incluse dans le périmètre actuel.

**Important :** la durée d'une activité n'est pas nécessairement limitée à une journée. Une activité peut s'étendre sur plusieurs jours.

## **3. Gestion des horaires précis**

Les horaires précis sont facultatifs. Ils permettent de préciser l'heure de début et l'heure de fin d'une activité.

Le formulaire comporte une case à cocher permettant d'activer ou de désactiver leur utilisation.

Lorsque les horaires précis sont activés :

- L'heure de début est obligatoire.
- L'heure de fin est obligatoire.
- Le format utilisé est `HH:mm` (format 24 heures).
- L'heure de fin ne peut pas être antérieure à l'heure de début.
- L'heure de fin peut être égale à l'heure de début.

Lorsque les horaires précis sont désactivés :

- Les champs d'heure ne sont pas pris en compte.
- Aucune heure fictive ne doit être enregistrée comme un horaire précis.
- L'activité conserve uniquement ses dates.

Les activités de plusieurs jours peuvent également avoir des horaires précis. Aucune restriction ne limite les horaires aux activités d'une seule journée.

La validation doit être effectuée côté serveur, même si le formulaire possède déjà des contrôles JavaScript.

La date de fin reste facultative et ne doit jamais être remplie automatiquement avec la date de début.

## **4. Gestion des catégories**

Les catégories permettent de classer les activités et de les distinguer visuellement.

Elles sont enregistrées dans une table dédiée : `activity_categories`.

### **4.1. Deux types de catégories**

**Catégories globales**

- Leur `direction_id` est `NULL`.
- Elles sont disponibles pour toutes les directions.
- Seul l'ADMIN peut les gérer.

**Catégories propres à une direction**

- Leur `direction_id` correspond à une direction précise.
- Elles sont disponibles uniquement dans cette direction.
- Leur gestion respecte les autorisations existantes : un directeur peut gérer les catégories de sa propre direction.
- Le SG ne reçoit pas automatiquement le droit de gérer les catégories : actuellement, `canManageDirection()` lui refuse cette permission.

### **4.2. Informations d'une catégorie**

Une catégorie contient :

| Champ          | Description                                                |
| -------------- | ---------------------------------------------------------- |
| `id`           | Identifiant                                                |
| `direction_id` | Direction propriétaire, ou NULL pour une catégorie globale |
| `name`         | Nom de la catégorie                                        |
| `description`  | Description facultative                                    |
| `color`        | Couleur HEX                                                |
| `is_active`    | Indique si la catégorie est active                         |
| `is_system`    | Indique si la catégorie est système                        |

La couleur accepte deux formats :

- `#RRGGBB`
- `#RRGGBBAA` (avec transparence)

### **4.3. Utilisation dans le formulaire**

Lors de la création d'une activité, les catégories proposées doivent être :

- Les catégories globales actives.
- Les catégories actives appartenant à la direction concernée.

Les catégories inactives ne doivent pas être proposées pour les nouvelles activités.

Si aucune catégorie n'est sélectionnée, l'application attribue automatiquement la catégorie système **« Sans catégorie »**.

Cette catégorie est globale, avec la couleur `#97a5b9ce`.

### **4.4. Protection des catégories système et de l'historique**

- La catégorie « Sans catégorie » ne peut pas être supprimée ou désactivée depuis l'application, même par l'ADMIN.
- Elle ne peut être modifiée que par une intervention dans le code source.
- La désactivation ou la suppression d'une catégorie ne doit pas effacer les informations historiques des activités qui l'ont utilisée.
- La couleur est enregistrée dans la catégorie, et non directement dans chaque activité.
- Toutes les activités associées à une catégorie utilisent sa couleur actuelle. Si cette couleur change, l'affichage de toutes les activités concernées change également.

## **5. Gestion des responsables**

Une activité peut avoir plusieurs responsables.

Il existe deux types de responsables :

- `PERSON` : une personne physique.
- `DEPARTMENT` : un service ou un département.

Les responsables sont enregistrés dans la table `activity_people`.

### **5.1. Responsable de type PERSON**

Lorsqu'une personne est ajoutée :

- Son nom complet est obligatoire.
- Son adresse e-mail est facultative.
- Si l'e-mail correspond à un compte MEH existant, l'application retrouve ce compte et associe son identifiant (`user_id`).
- Le nom enregistré doit alors être le nom officiel du compte retrouvé.
- Si aucun compte ne correspond à l'adresse e-mail, la personne est considérée comme externe et son `user_id` reste vide.

**Règle essentielle :** la personne explicitement désignée comme responsable devient le responsable de l'activité, qu'il s'agisse du directeur de la direction ou d'une personne externe.
Une activité appartient à la direction au sein de laquelle elle est créée et relève de son directeur. Le ou les responsables désignés dans l'activité sont enregistrés à titre informatif. Leur désignation n'entraîne aucune modification des droits d'accès, des permissions, de la propriété de l'activité ou des mécanismes de notification.

Il ne faut donc pas ajouter automatiquement le directeur comme responsable lorsqu'une autre personne de type `PERSON` a été explicitement désignée.


### **5.2. Responsable de type DEPARTMENT**

Lorsqu'un service ou département est ajouté :

- Son nom est obligatoire.
- Son adresse e-mail est facultative.
- Aucun rapprochement avec les comptes MEH n'est effectué.
- Aucun `user_id` n'est associé.

### **5.3. Absence de responsable désigné**
- La désignation d'un responsable est facultative.
- Si aucun responsable n'est ajouté lors de la création de l'activité, aucun responsable ne sera attribué automatiquement.
- Aucun enregistrement ne sera créé dans la table activity_people si aucun responsable n'est désigné.
- Le directeur ne sera pas ajouté automatiquement comme responsable.
- L'activité reste rattachée à sa direction et relève toujours de son directeur, indépendamment de la désignation d'un responsable.

Cette règle remplace toute formulation antérieure prévoyant l'attribution automatique du directeur ou d'un chef de service comme responsable par défaut.

### **5.4. Notifications**

La désignation d'une personne comme responsable ne déclenche pas automatiquement une notification.

## 6. Gestion des pièces jointes et stockage des fichiers

Une activité peut contenir plusieurs pièces jointes. Les fichiers doivent être stockés sur le serveur hébergeant MEH afin de permettre aux utilisateurs autorisés de les consulter ou de les télécharger depuis n'importe quel appareil connecté à l'application (PC, smartphone, tablette, etc.).

### 6.1. Formats autorisés

Les formats de fichiers acceptés sont :

- PDF
- DOC, DOCX
- XLS, XLSX
- PPT, PPTX
- JPG, JPEG
- PNG
- WEBP

### 6.2. Limites de taille

- Taille maximale par fichier : 20 Mo.
- Taille maximale cumulée des fichiers d'une activité : 100 Mo.
- Aucun nombre maximal de fichiers n'est imposé. La limite repose uniquement sur la taille.
- Lorsqu'un fichier dépasse la taille autorisée ou que le total des pièces jointes dépasse 100 Mo, son ajout est refusé.
- L'utilisateur peut ajouter des fichiers tant que les limites de taille sont respectés.

### 6.3. Stockage des fichiers

- Les fichiers physiques sont stockés sur le serveur hébergeant MEH, et non sur l'appareil de l'utilisateur ni directement dans la base de données.
- Le stockage doit être centralisé afin que les fichiers restent accessibles depuis différents appareils.
- Les fichiers doivent être conservés dans un espace de stockage privé, non directement accessible publiquement.
- La base de données conserve les informations nécessaires à l'identification, à la gestion et à la récupération des fichiers : nom original, chemin de stockage, type MIME, taille, activité associée et utilisateur ayant envoyé le fichier.
- Le stockage doit utiliser le système de gestion de fichiers de Laravel (`Storage`) afin de faciliter la gestion et permettre une éventuelle évolution vers un autre système de stockage à l'avenir.

### 6.4. Consultation et téléchargement

- Un utilisateur autorisé à consulter une activité doit pouvoir accéder à ses pièces jointes.
- Les fichiers compatibles doivent pouvoir être visualisés directement dans le navigateur, notamment les PDF et les images, lorsque le navigateur le permet.
- Les fichiers doivent également pouvoir être téléchargés sur l'appareil de l'utilisateur.
- Les documents Word, Excel et PowerPoint pourront principalement être téléchargés et ouverts à l'aide des applications appropriées.
- L'accès aux fichiers doit respecter les permissions de MEH. Un utilisateur ne doit pas pouvoir accéder à un fichier appartenant à une activité qu'il n'est pas autorisé à consulter.
- Les fichiers doivent être transmis à la demande, sans charger inutilement leur contenu lors de l'affichage de la liste des activités.
- La consultation et le téléchargement d'un fichier sont soumis aux permissions de consultation de l'activité à laquelle il est associé, y compris lorsque l'activité est partagée.
- Aucun accès public direct aux fichiers n'est possible.

### 6.5. Performance et sécurité

- Le transfert des fichiers doit être effectué de manière à limiter la consommation de mémoire du serveur, notamment lors de téléchargements simultanés.
- Les fichiers doivent rester privés et leur accès doit passer par un mécanisme de contrôle des autorisations.
- Aucun fichier ne doit être exposé par une URL publique directe ; chaque accès, affichage ou téléchargement doit être autorisé côté serveur selon les droits de consultation de l'activité.
- Le serveur doit vérifier les formats, les tailles et les conditions d'acceptation des fichiers avant leur enregistrement.
- Les pièces jointes doivent être incluses dans le système de sauvegarde du serveur afin d'éviter leur perte en cas de problème technique.

### 6.6. Conservation des fichiers

- Aucun fichier ne doit être supprimé automatiquement après son enregistrement.
- Les fichiers restent associés à leur activité.
- La suppression, le remplacement et la gestion des fichiers lors de la modification d'une activité seront définis lors du développement de ces fonctionnalités.
- La suppression d'une activité ne doit pas entraîner une suppression irréversible non maîtrisée de ses pièces jointes, notamment lorsque l'activité est supprimée temporairement (suppression logique).


### 6.7. Évolutivité du stockage

Le stockage local au serveur MEH est retenu pour la première version.

L'architecture doit néanmoins permettre une évolution future vers un stockage externe ou un système de fichiers distinct, si le volume des documents devient important, sans devoir modifier le fonctionnement général des activités et du planning.

### 6.8. Environnement de développement local et préparation au déploiement

MEH est actuellement développé dans un environnement local sur un PC, sous Windows, avec XAMPP. Le stockage des pièces jointes doit néanmoins être conçu dès le départ pour permettre un futur déploiement sur un serveur, sans nécessiter de réécriture de la logique de gestion des fichiers.

Les règles suivantes doivent être respectées :

- Les fichiers doivent être enregistrés à l'aide du système de stockage Laravel (`Storage`), et non par des chemins absolus propres à l'ordinateur.
- Le code ne doit pas dépendre directement de chemins Windows tels que `C:\xampp\htdocs\Planning`.
- Les fichiers doivent être stockés dans un espace privé géré par Laravel, distinct de l'accès public direct.
- Le chemin de stockage enregistré dans la base de données doit être relatif au système de stockage, et non lié à un emplacement physique précis sur le PC.
- Le fonctionnement local doit permettre de tester l'envoi, la conservation, la consultation et le téléchargement des fichiers.
- Lors du déploiement, seul l'environnement et la configuration du stockage devront être adaptés à l'infrastructure du serveur, sans modifier le fonctionnement général des pièces jointes.
- Les fichiers physiques et la base de données doivent être sauvegardés conjointement afin de garantir la cohérence des références et la récupération des documents.

Le développement local ne doit donc pas constituer une limitation de l'architecture future. Le système doit fonctionner localement tout en restant compatible avec un stockage centralisé sur le serveur lors du déploiement.

## **7. Gestion des liens externes**

Une activité peut également contenir plusieurs liens externes.

Chaque lien doit obligatoirement posséder :

- Un titre personnalisé.
- Une URL.

Les liens peuvent pointer vers différentes ressources : une réunion en ligne, un document externe, une plateforme de partage ou tout autre service.

MEH ne crée pas et n'héberge pas les réunions en ligne.

Par exemple, un lien vers Teams, Google Meet ou Zoom permet simplement à l'utilisateur d'accéder au service externe.

Les liens sont enregistrés comme des pièces jointes de type `LINK`, distinctes des fichiers de type `FILE`.

Les règles précises de validation des URL restent à confirmer avant leur implémentation définitive.
L'accès à un lien reste soumis aux permissions de consultation de l'activité qui le contient ; le lien externe est ensuite ouvert sur le service auquel il renvoie.

## **8. Gestion des conflits de planning**

Plusieurs activités peuvent être programmées :

- Le même jour.
- Aux mêmes horaires.
- Sur des périodes qui se chevauchent.

Un chevauchement entre deux activités ne doit jamais empêcher leur création.

L'application pourra éventuellement afficher un avertissement pour informer l'utilisateur d'un conflit potentiel, mais elle ne doit pas bloquer l'enregistrement pour cette raison.

## **9. Enregistrement et publication**

À la création, l'activité est enregistrée comme brouillon (`DRAFT`).

Un brouillon peut être enregistré même si aucune date n'est définie.

En revanche, la publication exige obligatoirement une date de début.

Les règles de création ne doivent donc pas rendre obligatoires des informations qui ne sont nécessaires qu'au moment de la publication.

La visibilité des brouillons suit les permissions définies à la section 1.1 : le SG peut consulter ses propres activités, y compris ses brouillons, mais ne voit pas les brouillons créés par les directeurs des autres directions. Il ne bénéficie pas d'une visibilité globale sur les brouillons. Ces permissions sont contrôlées côté serveur.
La visibilité, par un directeur, d'un brouillon créé par le SG et rattaché à sa direction reste à définir.

## **10. Récapitulatif des règles techniques à respecter**

| Élément                  | Règle principale                                                              |
| ------------------------ | ----------------------------------------------------------------------------- |
| Direction                | Déterminée automatiquement selon l'espace depuis lequel l'activité est créée  |
| Créateur                 | Utilisateur connecté                                                          |
| Statut initial           | `DRAFT`                                                                       |
| Titre                    | Obligatoire                                                                   |
| Catégorie                | Facultative, « Sans catégorie » par défaut                                    |
| Dates                    | Facultatives pour un brouillon                                                |
| Date de fin              | Impossible sans date de début                                                 |
| Fin sans date renseignée | Reste vide ; aucune date de fin n'est remplie automatiquement                 |
| Horaires précis          | Facultatifs, mais début et fin obligatoires s'ils sont activés                |
| Chevauchements           | Autorisés                                                                     |
| Responsables             | Facultatifs ; plusieurs personnes et/ou services possibles                    |
| Responsable par défaut   | Aucun ; aucun responsable n'est attribué automatiquement                       |
| Fichiers                 | Documents et images seulement ; 20 Mo chacun, 100 Mo au total                 |
| Accès aux fichiers       | Espace privé ; consultation et téléchargement soumis aux permissions activité |
| Liens                    | Liens externes autorisés ; titre personnalisé et URL obligatoires             |
| Stockage des fichiers    | Espace privé sur le serveur, sans accès public direct                         |
| Métadonnées des fichiers | Base de données                                                               |
| Publication              | Date de début obligatoire                                                     |


**Principe de développement :** le contrôleur, les modèles, les migrations et le formulaire doivent respecter ces règles. Si une partie du code actuel les contredit, c'est le code qui devra être adapté, et non les règles validées qui devront être contournées.

**Historique de correction :** les formulations antérieures du récapitulatif qui prévoyaient le directeur comme responsable par défaut ou le remplissage de la date de fin avec celle de début sont remplacées par les règles explicites des sections 2 et 5.3.

Ce document constitue notre référence pour poursuivre le développement de la création d'activités MEH.