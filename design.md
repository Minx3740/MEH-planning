# MEH — Directive UI/UX et développement de l'interface

> Ce document constitue la référence principale pour toutes les décisions liées à l'interface utilisateur (UI), à l'expérience utilisateur (UX), à l'organisation visuelle et au développement front-end de MEH.
>
> Toute nouvelle fonctionnalité, modification de page, refonte de composant ou évolution de l'interface doit respecter les principes définis ici, sauf décision explicitement validée qui justifie leur évolution.

---

## 1. Objectif

MEH est une application de gestion et de planification des activités des directions. Son interface doit permettre aux utilisateurs de consulter, organiser, planifier et gérer leurs activités de manière claire, efficace et adaptée à leur rôle.

L'interface ne doit pas être conçue comme une simple collection de pages. Elle doit former un environnement de travail cohérent, dans lequel chaque élément possède une fonction précise et où l'utilisateur comprend facilement :

- Où il se trouve.
- Dans quel espace ou quelle direction il travaille.
- Ce qu'il peut consulter.
- Ce qu'il peut modifier.
- Quelle action il peut effectuer.
- Quel est le résultat de cette action.

Le design doit accompagner le fonctionnement réel de l'application. Il ne doit jamais donner l'impression qu'une fonctionnalité existe ou est opérationnelle alors qu'elle ne l'est pas.

Cette directive s'applique à l'ensemble de MEH : espace Directeur, espace SG, administration, formulaires, listes d'activités, archives, calendrier futur, composants partagés et toutes les nouvelles pages développées.

---

## 2. Principes fondamentaux

Les principes suivants doivent guider toutes les décisions UI/UX.

### 2.1. L'agenda est la finalité principale de MEH

MEH est une application de planification. À terme, l'agenda doit constituer le principal espace de travail pour la consultation des activités.

Les listes, formulaires, archives, paramètres et pages d'administration sont des outils complémentaires au fonctionnement de l'application.

Cela ne signifie pas que toutes les pages doivent être organisées comme un calendrier. Chaque module conserve une présentation adaptée à son objectif.

Le calendrier étant encore en cours de développement, les interfaces actuelles peuvent continuer à utiliser des listes d'activités. Elles doivent néanmoins être conçues de manière à pouvoir évoluer vers une interface de planification sans nécessiter une reconstruction complète de l'application.

### 2.2. Une page, un objectif

Chaque page doit répondre à un besoin précis.

Une page ne doit pas multiplier les informations, les actions et les éléments visuels sans nécessité.

Chaque écran doit avoir :

- Un titre clairement identifiable.
- Un contexte visible.
- Un contenu principal cohérent.
- Une action principale, lorsqu'une action est nécessaire.
- Des actions secondaires discrètes.
- Des retours clairs lorsque l'utilisateur effectue une opération.

Un seul bouton primaire doit être mis en avant par écran, sauf nécessité fonctionnelle particulière.

### 2.3. La simplicité prime sur la décoration

MEH est un outil de travail interne.

L'interface doit privilégier :

- La lisibilité.
- La rapidité de compréhension.
- La cohérence.
- La sobriété.
- L'efficacité.
- La facilité d'utilisation.

Les éléments décoratifs, animations, effets visuels et composants inutiles ne doivent pas être ajoutés simplement pour rendre l'interface plus moderne.

En cas d'hésitation entre ajouter un élément et conserver une interface simple, privilégier la simplicité.

### 2.4. Le périmètre doit toujours être visible

L'utilisateur doit toujours savoir dans quel périmètre il travaille.

Le périmètre peut correspondre à :

- Sa propre direction.
- Une direction sélectionnée par le SG.
- L'ensemble des directions.

Le périmètre courant doit être clairement indiqué dans l'en-tête, la navigation ou le contenu de la page.

Il ne doit jamais être masqué ou ambigu.

### 2.5. Les droits sont définis par le serveur

L'interface doit refléter les permissions réelles de l'utilisateur.

- Une action interdite ne doit pas être proposée.
- Une activité non modifiable doit apparaître en lecture seule.
- Une action autorisée doit être clairement identifiable.
- Les éléments accessibles en consultation ne doivent pas être présentés comme modifiables.

Cependant, l'interface ne constitue jamais un mécanisme de sécurité.

Toutes les permissions, validations et restrictions doivent être vérifiées côté serveur. Masquer un bouton ou désactiver un champ ne remplace jamais une vérification Laravel dans les routes, contrôleurs, policies ou autres mécanismes d'autorisation appropriés.

---

## 3. Identité visuelle

### 3.1. Direction générale

L'identité visuelle de MEH repose sur :

- Un bleu marine dominant.
- Une interface claire.
- Des fonds neutres.
- Des bordures discrètes.
- Une utilisation très limitée de l'or.
- Des couleurs fonctionnelles pour les catégories, directions et statuts.

L'apparence doit rester professionnelle et adaptée à une application administrative.

L'objectif n'est pas de suivre toutes les tendances visuelles du moment, mais de construire une identité stable et reconnaissable.

### 3.2. Palette principale

La palette actuelle de MEH constitue la base du design.

| Élément | Valeur | Utilisation |
|---|---|---|
| Fond général | `#F3F6FA` | Fond des pages |
| Texte principal | `#172B43` | Titres et textes principaux |
| Navigation | `#142D49` | Sidebar et navigation principale |
| Navigation au survol | `#254465` | Interaction avec la navigation |
| Or | `#E6B95E` | Logo, navigation active, marqueur du jour |
| Texte secondaire | `#5B6B7F` | Informations secondaires |
| Bordure | `#E2E8EF` | Séparation des éléments |

Ces couleurs doivent être centralisées dans les variables CSS du projet.

Aucune vue ne doit définir arbitrairement de nouvelles couleurs à l'aide de valeurs hexadécimales.

### 3.3. Utilisation de l'or

L'or est une couleur d'identité, pas une couleur d'accent général.

Il doit rester limité à des éléments tels que :

- Le logo.
- L'élément de navigation actif.
- Le marqueur représentant la date actuelle dans le calendrier.
- Quelques éléments identitaires nécessitant une distinction.

Il ne doit pas être utilisé systématiquement sur les boutons, badges, titres ou éléments décoratifs.

### 3.4. Couleurs des statuts

Les statuts doivent utiliser une palette cohérente.

| Statut | Couleur du texte | Fond |
|---|---|---|
| Actif / publié | `#315A3E` | `#F0F7F2` |
| En attente | `#6F5927` | `#F8F4E9` |
| Rejeté | `#7A3D3D` | `#FBF1F1` |
| Neutre | `#596B7D` | `#F2F5F8` |

Un statut doit toujours être accompagné d'un libellé explicite.

La couleur ne doit jamais être l'unique moyen de transmettre une information.

---

## 4. Gestion des couleurs des directions et catégories

Les couleurs peuvent représenter deux informations différentes selon le contexte.

### 4.1. Vue globale du SG

Lorsque le SG consulte plusieurs directions simultanément, la couleur représente la direction.

Une même direction conserve la même couleur dans la vue globale, afin de permettre son identification rapide.

### 4.2. Vue d'une direction

Lorsque l'utilisateur consulte une seule direction, la couleur représente la catégorie de l'activité.

Cela concerne :

- L'espace du directeur.
- L'espace du SG lorsqu'il consulte une direction particulière.

### 4.3. Interdiction de mélanger les deux significations

Dans une même vue, une couleur ne doit pas représenter simultanément une direction et une catégorie.

La signification de la couleur doit rester cohérente à l'intérieur de l'écran.

### 4.4. Palette fixe

Les couleurs des directions et catégories doivent provenir d'une palette contrôlée.

La sélection de couleurs totalement libre est à éviter, car elle peut entraîner :

- Des contrastes insuffisants.
- Des couleurs difficiles à distinguer.
- Des incohérences entre les utilisateurs.
- Une perte de lisibilité dans les vues globales.

Une palette de dix couleurs constitue une base de travail, à tester visuellement avant validation définitive.

La catégorie système « Sans catégorie » doit conserver une apparence neutre.

---

## 5. Typographie

La police principale de MEH est Inter.

Elle doit être hébergée directement par l'application, sans dépendance à un CDN externe.

L'interface doit utiliser un nombre limité de tailles.

| Niveau | Taille | Usage |
|---|---:|---|
| Titre de page | 28 px | Titre principal |
| Titre de section | 20 px | Sections et blocs |
| Texte large | 16 px | Formulaires et saisie mobile |
| Texte courant | 14 px | Listes, descriptions, tableaux |
| Métadonnées | 12 px | Dates, auteurs, informations secondaires |

Aucun texte ne doit être inférieur à 12 px.

Les champs de formulaire sur téléphone doivent utiliser une taille de texte d'au moins 16 px pour éviter les comportements de zoom automatique sur certains appareils.

Les dates et heures doivent utiliser les chiffres tabulaires lorsque cela améliore l'alignement.

Les majuscules espacées sont réservées aux petits libellés de section et ne doivent pas être utilisées partout.

---

## 6. Espacement, formes et profondeur

### 6.1. Grille d'espacement

Tous les espacements doivent respecter une grille de 4 px.

Valeurs privilégiées :

- 4 px.
- 8 px.
- 12 px.
- 16 px.
- 24 px.
- 32 px.

Les espacements arbitraires doivent être évités.

### 6.2. Bordures et rayons

- Bordure standard : 1 px.
- Champs, boutons et cartes : rayon maximal de 8 px.
- Modales : rayon de 12 px.

Les formes doivent rester sobres et cohérentes.

### 6.3. Ombres

Les ombres doivent être réservées aux éléments qui se détachent réellement de la page, par exemple :

- Modales.
- Menus flottants.
- Panneaux superposés.
- Éléments de navigation flottants.

Les cartes ordinaires doivent privilégier les bordures plutôt que les ombres systématiques.

---

## 7. Adaptation aux écrans

MEH doit fonctionner sur téléphone, tablette, ordinateur et grand écran.

L'interface ne doit pas être simplement une version PC réduite.

Chaque taille d'écran doit disposer d'une organisation adaptée à son usage.

### 7.1. Téléphone — moins de 640 px

- Navigation principale adaptée à un usage tactile.
- Barre de navigation basse lorsque cela est pertinent.
- Quatre à cinq entrées principales au maximum.
- Icône accompagnée d'un libellé.
- Liste d'activités adaptée à la lecture verticale.
- Actions principales facilement accessibles.
- Bouton de création clairement identifiable.
- Formulaires en une colonne.
- Aucune nécessité de faire défiler horizontalement une page entière.
- Cibles tactiles d'au moins 44 px.

La densité d'informations doit être réduite au strict nécessaire.

### 7.2. Tablette — 640 à 1024 px

- Navigation compacte, éventuellement sous forme de rail d'icônes.
- Contenu principal occupant l'espace disponible.
- Adaptation des tableaux et listes.
- Agenda privilégiant les vues jour ou semaine.
- Détails d'activité dans un panneau ou une fenêtre adaptée.
- Interactions tactiles conservées.

### 7.3. Ordinateur — 1024 à 1536 px

- Sidebar d'environ 240 px.
- Sidebar repliable si cela améliore l'espace de travail.
- Contenu principal suffisamment large.
- Listes et tableaux plus denses.
- Agenda en grille lorsque cela est approprié.
- Panneau de détails pouvant être affiché à droite.

### 7.4. Grand écran — plus de 1536 px

Les grands écrans doivent réellement exploiter leur espace disponible.

L'agenda ne doit pas être limité artificiellement à une largeur maximale de 1120 px.

Lorsque le module le justifie, l'espace peut être organisé en trois zones :

1. Navigation, mini-calendrier et filtres.
2. Zone principale de planification.
3. Panneau de détail d'une activité.

Cette organisation constitue une direction de design, pas une obligation pour toutes les pages.

Les formulaires, pages de connexion et pages de saisie doivent conserver une largeur limitée afin de rester confortables à lire.

---

## 8. Navigation et organisation des pages

La navigation doit être simple, prévisible et adaptée au rôle de l'utilisateur.

### 8.1. Directeur

Le directeur dispose d'un périmètre fixe : sa propre direction.

Il ne doit pas avoir de sélecteur de direction.

Sa navigation doit privilégier les fonctionnalités liées à son travail :

- Agenda.
- Activités.
- Archives.

Le nom de sa direction doit être clairement visible.

### 8.2. SG

Le SG dispose de plusieurs niveaux de consultation :

- Toutes les directions.
- Une direction sélectionnée.
- La liste des directions.

La sélection d'une direction doit modifier le périmètre de consultation sans faire perdre la visibilité sur la navigation générale.

L'espace du SG ne doit pas être une copie indépendante de celui du directeur.

La vue d'une direction pour le SG doit réutiliser, autant que possible, les mêmes composants que la vue du directeur, avec un périmètre adapté.

### 8.3. Administrateur

L'administration doit rester séparée des espaces de planification.

Elle doit privilégier une navigation fonctionnelle autour des modules administratifs :

- Utilisateurs.
- Demandes de comptes.
- Groupes.
- Directions.
- Catégories.

Les pages administratives doivent être optimisées pour la gestion et non pour la consultation de calendrier.

---

## 9. Direction de conception du calendrier

Le calendrier n'est pas encore pleinement développé. Les règles suivantes définissent sa future direction de conception.

Elles ne doivent pas être interprétées comme une demande de développer immédiatement toutes les fonctionnalités décrites.

### 9.1. Inspiration

Le calendrier de MEH peut s'inspirer de l'organisation de Microsoft Outlook sur ordinateur, notamment pour :

- L'utilisation de l'espace disponible.
- La navigation entre les dates.
- Le mini-calendrier.
- Les filtres.
- Les différentes vues.
- L'affichage des détails sans quitter la vue principale.

MEH doit conserver sa propre identité visuelle et sa propre logique métier.

Il ne doit pas reproduire Outlook à l'identique.

### 9.2. Organisation future du calendrier

Sur les grands écrans, l'organisation envisagée est la suivante :

**Zone gauche :**

- Mini-calendrier.
- Navigation temporelle.
- Filtres.
- Directions ou catégories selon le périmètre.

**Zone centrale :**

- Grille principale du calendrier.
- Activités.
- Dates et heures.
- Navigation entre les périodes.
- Différentes vues selon les besoins.

**Zone droite :**

- Détail de l'activité sélectionnée.
- Informations utiles.
- Actions autorisées.

Le panneau de détail doit permettre de consulter une activité sans obliger l'utilisateur à quitter systématiquement le calendrier.

### 9.3. Vues

Les vues suivantes peuvent être étudiées :

- Jour.
- Semaine.
- Mois.
- Liste / agenda.

La vue affichée doit dépendre de la taille de l'écran et de l'utilité réelle.

Sur téléphone, une liste par jour est généralement préférable à une grille mensuelle illisible.

Sur ordinateur et grand écran, la grille doit exploiter l'espace disponible.

### 9.4. Calendrier du directeur

Le calendrier du directeur doit afficher exclusivement les activités correspondant à son périmètre.

La couleur des activités représente la catégorie.

Il doit pouvoir accéder aux actions autorisées sans surcharger chaque activité de boutons.

### 9.5. Calendrier du SG

Le SG doit pouvoir consulter :

- L'ensemble des directions.
- Une direction spécifique.

Dans la vue globale, les couleurs permettent d'identifier les directions.

Dans une vue ciblant une direction, les couleurs représentent les catégories.

Les filtres doivent permettre de réduire la quantité d'informations affichées sans rendre la navigation complexe.

Le calendrier global doit être étudié en fonction du nombre réel d'activités et des besoins de comparaison entre directions.

Si la grille classique devient trop chargée, une organisation par direction devra être étudiée plutôt que de forcer un affichage illisible.

### 9.6. Affichage des activités

Une activité doit afficher les informations nécessaires à sa compréhension rapide.

Selon la vue et l'espace disponible :

- Titre.
- Heure ou période.
- Lieu.
- Catégorie ou direction.
- Statut, lorsque pertinent.

La présentation doit rester compacte.

Les informations secondaires peuvent être visibles dans le détail de l'activité plutôt que directement sur chaque bloc du calendrier.

---

## 10. Listes, tableaux et cartes

### 10.1. Listes d'activités

Les listes doivent privilégier l'information utile et la lisibilité.

Une activité doit être facilement identifiable par son titre, sa période, son statut et les informations pertinentes à la vue.

Les filtres doivent répondre à un besoin réel.

Ne pas multiplier les filtres uniquement parce qu'ils sont techniquement possibles.

### 10.2. Tableaux

Sur ordinateur, les tableaux peuvent être denses lorsqu'ils permettent une consultation rapide.

Sur téléphone, une ligne doit pouvoir se transformer en bloc contenant les informations principales.

Le défilement horizontal doit rester exceptionnel.

### 10.3. Cartes

Les cartes doivent être utilisées lorsque les éléments sont réellement autonomes.

Une liste dense doit rester une liste lorsque les cartes n'apportent aucune valeur supplémentaire.

Les cartes d'activité doivent utiliser une présentation cohérente avec les couleurs fonctionnelles, les bordures et les informations de l'activité.

---

## 11. Formulaires

Les formulaires doivent être faciles à comprendre et à remplir.

### 11.1. Organisation

- Une colonne sur téléphone.
- Deux colonnes maximum sur ordinateur lorsque les champs peuvent être regroupés logiquement.
- Largeur maximale d'environ 720 px pour les formulaires classiques.
- Libellé au-dessus du champ.
- Message d'erreur directement sous le champ concerné.
- Espacement cohérent.
- Champs regroupés par sections logiques.

### 11.2. Formulaire d'activité

Le formulaire d'activité doit conserver une organisation claire et progressive.

Sur téléphone, il peut être divisé en étapes pour éviter un formulaire trop long :

- Informations générales.
- Responsables.
- Documents.

Cette séparation doit être mise en place uniquement si elle améliore réellement l'expérience de saisie.

Elle ne doit pas complexifier artificiellement le formulaire sur ordinateur.

### 11.3. Actions de formulaire

- Le bouton principal doit clairement décrire l'action.
- Le bouton doit être désactivé pendant l'envoi lorsque cela évite les doublons.
- Les erreurs doivent rester visibles.
- Les informations saisies ne doivent pas être perdues inutilement.
- Les actions destructives doivent être distinguées.
- Une action ne doit jamais être affichée si elle n'est pas opérationnelle.

---

## 12. Actions et composants interactifs

### 12.1. Boutons

Les boutons doivent utiliser des styles cohérents.

Types de boutons :

- Primaire.
- Secondaire.
- Destructif.
- Lien.

Les boutons doivent avoir une hauteur adaptée :

- Environ 40 px sur ordinateur.
- Au moins 44 px sur les interfaces tactiles.

Un écran ne doit pas présenter plusieurs actions principales concurrentes.

### 12.2. Actions sur les activités

Une activité ne doit pas présenter cinq boutons d'action directement sur sa ligne ou sa carte.

Une action principale peut être visible.

Les actions secondaires doivent être regroupées dans un menu lorsque cela est approprié.

Les actions destructives doivent toujours demander une confirmation explicite.

### 12.3. Modales

Les confirmations doivent utiliser une modale cohérente avec le design de MEH.

La confirmation doit nommer clairement l'objet et l'action.

Exemple :

« Archiver l'activité Réunion de budget ? »

Il faut éviter les confirmations génériques et les fenêtres natives du navigateur lorsque l'interface dispose d'un composant de confirmation adapté.

### 12.4. Retours utilisateur

Après une action :

- Succès : message court et compréhensible.
- Erreur : message explicite qui reste visible.
- Validation : indication au niveau du champ concerné.
- Chargement : indication visuelle lorsque nécessaire.

Les retours de succès peuvent disparaître automatiquement.

Les erreurs ne doivent pas disparaître avant que l'utilisateur ait pu les lire.

---

## 13. États de l'interface

Chaque composant doit gérer correctement ses différents états.

Selon le besoin, cela comprend :

- État normal.
- Survol.
- Focus.
- Désactivé.
- Chargement.
- Succès.
- Erreur.
- Vide.
- Lecture seule.

### 13.1. États vides

Un état vide doit expliquer pourquoi aucun contenu n'est affiché et, si possible, proposer une prochaine action pertinente.

Il ne doit pas contenir d'illustration décorative inutile.

### 13.2. Lecture seule

Les activités que l'utilisateur peut uniquement consulter doivent être clairement identifiées comme telles lorsque cela est nécessaire.

Les actions de modification doivent être absentes.

Le verrouillage visuel est une indication, pas une protection.

### 13.3. Chargement

Les actions qui nécessitent une attente doivent fournir un retour approprié.

Les boutons de soumission doivent empêcher les doubles envois.

---

## 14. Icônes et illustrations

MEH doit utiliser un seul système d'icônes.

Lucide ou Heroicons peuvent être étudiés, mais un seul jeu doit être retenu pour l'ensemble du projet.

Les icônes doivent :

- Avoir un style cohérent.
- Utiliser un trait homogène.
- Être compréhensibles.
- Servir une fonction.

Les émojis ne doivent pas être utilisés dans l'interface applicative.

Une icône seule est réservée aux actions secondaires et doit disposer d'un libellé accessible, d'une info-bulle ou d'un `aria-label`.

La navigation principale doit conserver des libellés visibles.

Les illustrations décoratives et images d'ambiance ne doivent pas être ajoutées sans nécessité fonctionnelle.

---

## 15. Accessibilité

L'accessibilité doit être intégrée dès le développement.

Les règles minimales sont :

- Contraste d'au moins 4,5:1 pour les textes courants.
- Statuts accompagnés de libellés.
- Navigation au clavier.
- Focus visible.
- Cibles tactiles d'au moins 44 px.
- Champs de formulaire correctement associés à leurs libellés.
- Messages d'erreur compréhensibles.
- Icônes accessibles.
- Respect de la préférence système pour la réduction des animations.

La couleur ne doit jamais être le seul moyen de distinguer deux éléments.

---

## 16. Performance et contraintes techniques

L'interface doit rester légère et adaptée aux conditions d'utilisation réelles.

Les utilisateurs peuvent disposer d'appareils modestes ou d'une connexion limitée. Les choix techniques doivent tenir compte de cette possibilité.

### 16.1. CSS

Le CSS maison constitue l'approche privilégiée.

Les valeurs visuelles doivent être centralisées dans `resources/css/meh.css`, notamment :

- Couleurs.
- Typographie.
- Espacements.
- Rayons.
- Bordures.
- Tailles.
- Variables de composants.

Les vues ne doivent pas définir leurs propres valeurs visuelles arbitraires.

Tailwind et le CSS maison ne doivent pas être mélangés librement au sein des mêmes composants.

Toute évolution de la méthode CSS doit être discutée avant de modifier l'approche générale du projet.

### 16.2. Composants Blade

Les composants Blade doivent être réutilisés lorsqu'un élément possède une structure ou un comportement commun.

Les composants prioritaires comprennent notamment :

- Boutons.
- Badges.
- Champs.
- Cartes d'activité.
- Modales.
- États vides.
- En-têtes de page.

Une vue ne doit pas recréer un composant existant avec des variations inutiles.

### 16.3. JavaScript

JavaScript doit être utilisé pour les comportements qui en ont réellement besoin.

Les interactions simples ne doivent pas entraîner l'ajout de bibliothèques supplémentaires.

Les menus, onglets, modales et comportements légers doivent privilégier les solutions déjà disponibles dans le projet.

### 16.4. Livewire

Livewire ne doit pas être utilisé automatiquement pour toutes les pages.

Son adoption doit être justifiée par un besoin réel et un bénéfice mesurable.

Si son utilisation est retenue, chaque action doit :

- Vérifier les permissions.
- Valider les données.
- Protéger les identifiants sensibles.
- Respecter les règles de sécurité Laravel.

L'utilisation de Livewire doit être évaluée au regard de la simplicité, des performances et de la maintenabilité.

### 16.5. FullCalendar

FullCalendar est la solution prévue pour le futur calendrier.

Son intégration doit respecter :

- Les permissions de l'utilisateur.
- Le périmètre de consultation.
- Les données réellement présentes.
- Les performances.
- L'adaptation aux écrans.
- La cohérence avec le design MEH.

Les fonctionnalités payantes ou dépendant d'une licence ne doivent pas être considérées comme disponibles sans vérification préalable.

---

## 17. Règles à ne jamais enfreindre

### Design

- Aucune couleur arbitraire hors de la palette définie.
- Aucun dégradé.
- Aucun effet de verre dépoli.
- Aucun halo décoratif.
- Aucun violet ou bleu électrique ajouté comme accent.
- Aucun badge coloré sans raison fonctionnelle.
- Aucun texte sous 12 px.
- Aucune nouvelle police.
- Aucun rayon excessif.
- Aucune ombre systématique.
- Aucun espacement incohérent avec la grille.
- Aucun élément décoratif qui n'apporte pas de valeur.

### Mise en page

- Pas de plafond de 1120 px sur l'agenda.
- Pas de même mise en page pour tous les modules.
- Pas de grille de cartes lorsqu'une liste suffit.
- Pas de tableau horizontal sur téléphone lorsqu'une présentation par blocs est possible.
- Pas de multiplication de boutons sur les activités.
- Pas de contenu centré par défaut sans raison.

### Fonctionnalités

- Aucun bouton sans action réelle.
- Aucune fonctionnalité fictive.
- Aucun tableau de bord avec des chiffres inventés.
- Aucun calendrier sans données présenté comme fonctionnel.
- Aucun élément « À venir » non opérationnel.
- Aucun bouton de modification sur une activité non modifiable.
- Aucun comportement de sécurité basé uniquement sur l'interface.

### Textes

- Pas de formule d'accueil inutile.
- Pas d'adjectifs commerciaux.
- Pas de libellé vague.
- Pas de texte factice.
- Pas de mélange français/anglais dans l'interface.
- Pas de message d'erreur sans explication.
- Pas de faute d'orthographe.

### Code

- Pas de style en ligne.
- Pas de bloc `<style>` dans une vue Blade.
- Pas de mélange de CSS maison et Tailwind dans un même composant.
- Pas de duplication inutile de composants.
- Pas de nom générique sans signification.
- Pas de commentaire qui répète simplement le code.
- Pas de bibliothèque ajoutée pour un besoin déjà couvert.
- Pas de modification d'un fichier hors périmètre sans nécessité et sans explication.

---

## 18. Méthode obligatoire de développement UI/UX

Toute modification de l'interface doit suivre une démarche progressive.

### Étape 1 — Comprendre l'existant

Avant de créer ou modifier une interface :

- Examiner la page existante.
- Lire `meh.css`.
- Identifier les composants Blade déjà disponibles.
- Comprendre les layouts utilisés.
- Identifier les fonctionnalités réellement opérationnelles.
- Identifier les permissions liées à la page.
- Vérifier les comportements déjà existants.

Ne jamais reconstruire une page sans examiner ce qui existe déjà.

### Étape 2 — Comprendre le besoin

Identifier :

- L'objectif de la page.
- Le rôle de l'utilisateur.
- Les informations à afficher.
- Les actions possibles.
- Le périmètre d'accès.
- Les contraintes de taille d'écran.
- Les éventuelles interactions.

Ne pas ajouter de fonctionnalités simplement parce qu'elles semblent intéressantes.

### Étape 3 — Définir la proposition

Avant une modification importante, définir clairement :

- La structure de la page.
- La hiérarchie visuelle.
- Les composants utilisés.
- Les changements nécessaires.
- Les fichiers concernés.
- Les éventuelles conséquences sur les autres pages.

Les modifications importantes de design doivent être discutées et validées avant leur implémentation.

### Étape 4 — Développer progressivement

Le développement doit privilégier :

- Les modifications ciblées.
- La réutilisation.
- La cohérence.
- La compréhension du code.
- La simplicité.

Éviter les refontes générales lorsqu'une modification limitée suffit.

### Étape 5 — Vérifier

Après une modification :

- Vérifier le fonctionnement réel.
- Vérifier les permissions.
- Vérifier les erreurs.
- Vérifier la cohérence visuelle.
- Vérifier les autres pages qui utilisent les composants modifiés.
- Vérifier les différentes tailles d'écran.

Une fonctionnalité ne doit pas être considérée comme terminée uniquement parce que le code a été écrit.

---

## 19. Vérification responsive obligatoire

Les interfaces doivent être vérifiées au minimum sur les largeurs suivantes :

| Largeur | Type de vérification |
|---:|---|
| 375 px | Téléphone |
| 768 px | Tablette |
| 1280 px | Ordinateur |
| 1920 px | Grand écran |

La vérification doit porter sur :

- Les débordements.
- La lisibilité.
- Les espacements.
- La navigation.
- Les boutons.
- Les tableaux.
- Les formulaires.
- Les menus.
- La position des éléments.
- L'utilisation réelle de l'espace disponible.

Le responsive ne doit pas être considéré comme terminé si seul l'émulateur du navigateur a été utilisé. Lorsque cela est possible, les interfaces doivent être testées sur des appareils réels.

---

## 20. Gestion des évolutions du design

Cette directive est une référence évolutive.

Les nouvelles fonctionnalités ne doivent pas créer de nouvelles règles visuelles indépendantes.

Si une nouvelle fonctionnalité nécessite une nouvelle approche :

1. Identifier le besoin.
2. Vérifier si les principes actuels peuvent être appliqués.
3. Proposer une évolution si nécessaire.
4. Expliquer pourquoi elle est utile.
5. Valider la décision.
6. Mettre à jour `UI/UX.md` lorsque cette évolution modifie une règle générale.

Les décisions validées doivent être intégrées au document.

Les propositions non validées ne doivent pas être considérées comme des règles.

---

## 21. Checklist avant livraison d'une interface

Avant de considérer une page ou une fonctionnalité UI/UX comme terminée, vérifier les points suivants :

- [ ] La page répond à un objectif précis.
- [ ] Le rôle et le périmètre sont clairement identifiés.
- [ ] La hiérarchie visuelle est cohérente.
- [ ] Les couleurs proviennent de la palette.
- [ ] Les textes sont lisibles.
- [ ] Aucun élément décoratif inutile n'a été ajouté.
- [ ] Les boutons ont une action réelle.
- [ ] Les permissions sont vérifiées côté serveur.
- [ ] Les états de chargement, erreur et vide sont correctement gérés.
- [ ] Les composants existants ont été réutilisés lorsque cela était pertinent.
- [ ] Aucun CSS arbitraire n'a été ajouté dans les vues.
- [ ] Le rendu a été vérifié à 375, 768, 1280 et 1920 px.
- [ ] La navigation au clavier fonctionne.
- [ ] Les espaces Directeur et SG ont été vérifiés séparément.
- [ ] Aucun comportement existant n'a été cassé.
- [ ] Les modifications effectuées restent dans le périmètre prévu.

---

## 22. Règle générale pour tout développement futur

Toute personne ou tout outil intervenant sur MEH doit consulter cette directive avant de développer ou de modifier une interface.

Le but n'est pas de limiter l'évolution de MEH, mais d'éviter les incohérences, les refontes inutiles et les décisions visuelles prises au hasard.

MEH doit évoluer progressivement, en conservant une identité stable, une expérience cohérente et une interface adaptée à ses utilisateurs.

**En cas de doute, privilégier la solution la plus simple, la plus cohérente avec l'existant, la plus compréhensible pour l'utilisateur et la plus facile à maintenir.**

Une fonctionnalité utile et bien intégrée vaut mieux qu'une interface plus complexe uniquement pour paraître moderne.
