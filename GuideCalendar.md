

# FULLCALENDAR — GUIDE DE MANIPULATION POUR MEH

## 1. Comprendre FullCalendar

FullCalendar est une bibliothèque JavaScript qui permet de créer des calendriers interactifs. Elle gère la représentation visuelle du temps, la navigation entre les dates, les vues, les événements et certaines interactions avec l'utilisateur.

Dans MEH, nous utilisons FullCalendar pour représenter les plannings des différentes directions du ministère.

FullCalendar ne gère pas directement les règles métier de MEH ni la sauvegarde dans MySQL. Il constitue principalement l'interface de visualisation et d'interaction.

Notre architecture :

- Laravel : gestion des données, utilisateurs, permissions et règles métier.
- Blade : structure HTML du calendrier.
- JavaScript : configuration et interactions de FullCalendar.
- CSS : apparence du calendrier.
- MySQL : stockage des activités et des plannings.

---

# 2. Initialisation du calendrier en JavaScript

## 2.1. Créer un calendrier

```javascript
import { Calendar } from 'fullcalendar';

const calendarElement = document.getElementById('calendar');

const calendar = new Calendar(calendarElement, {
    initialView: 'dayGridMonth',
});

calendar.render();
```

### Explication

- `Calendar` : importe le moteur du calendrier.
- `calendarElement` : récupère le conteneur HTML.
- `new Calendar()` : crée l'instance du calendrier.
- `initialView` : définit la vue initiale.
- `render()` : affiche le calendrier.

## 2.2. Détruire un calendrier

```javascript
calendar.destroy();
```

Permet de supprimer l'instance du calendrier et de nettoyer ses éléments et gestionnaires d'événements.

## 2.3. Vérifier l'existence du calendrier

```javascript
const calendarElement = document.getElementById('calendar');

if (calendarElement) {
    const calendar = new Calendar(calendarElement, {
        initialView: 'dayGridMonth',
    });

    calendar.render();
}
```

Cette vérification évite d'initialiser FullCalendar sur une page qui ne possède pas de conteneur calendrier.

---

# 3. Les vues du calendrier

FullCalendar permet d'afficher les dates sous plusieurs formes.

## 3.1. Vue mensuelle

```javascript
initialView: 'dayGridMonth'
```

Affiche les jours sous forme de grille mensuelle.

## 3.2. Vue hebdomadaire

```javascript
initialView: 'timeGridWeek'
```

Affiche les jours de la semaine avec une grille horaire.

## 3.3. Vue journalière

```javascript
initialView: 'timeGridDay'
```

Affiche une seule journée avec ses horaires.

## 3.4. Vue liste

```javascript
initialView: 'listMonth'
```

Affiche les événements sous forme de liste chronologique.

## 3.5. Ajouter les vues dans la barre d'outils

```javascript
headerToolbar: {
    left: 'prev,next today',
    center: 'title',
    right: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth',
},
```

Les noms utilisés dans `right` correspondent aux vues disponibles.

## 3.6. Changer de vue par JavaScript

```javascript
calendar.changeView('timeGridWeek');
```

Autres exemples :

```javascript
calendar.changeView('dayGridMonth');
calendar.changeView('timeGridDay');
calendar.changeView('listMonth');
```

---

# 4. Navigation dans les dates

## 4.1. Mois suivant

```javascript
calendar.next();
```

## 4.2. Mois précédent

```javascript
calendar.prev();
```

La période avancée ou reculée dépend de la vue active.

## 4.3. Revenir à aujourd'hui

```javascript
calendar.today();
```

## 4.4. Aller à une date précise

```javascript
calendar.gotoDate('2026-12-15');
```

## 4.5. Avancer d'une période

```javascript
calendar.incrementDate({
    months: 1,
});
```

Exemples :

```javascript
calendar.incrementDate({
    days: 7,
});
```

```javascript
calendar.incrementDate({
    months: 3,
});
```

## 4.6. Récupérer la date actuelle du calendrier

```javascript
const date = calendar.getDate();

console.log(date);
```

Attention : cette date représente la date centrale de navigation du calendrier, et non nécessairement la date du jour.

---

# 5. Configuration générale

## 5.1. Langue

```javascript
locale: 'fr',
```

Permet d'utiliser les libellés français.

## 5.2. Premier jour de la semaine

```javascript
firstDay: 1,
```

- `0` = dimanche
- `1` = lundi
- `2` = mardi
- etc.

## 5.3. Hauteur

```javascript
height: 'auto',
```

Autres possibilités :

```javascript
height: 700,
```

```javascript
height: '100%',
```

```javascript
height: 'auto',
```

## 5.4. Largeur

La largeur est généralement contrôlée par le conteneur HTML et son CSS.

```css
#calendar {
    width: 100%;
}
```

## 5.5. Date initiale

```javascript
initialDate: '2026-11-24',
```

Définit la date sur laquelle le calendrier se positionne lors de son ouverture.

## 5.6. Vue initiale

```javascript
initialView: 'dayGridMonth',
```

---

# 6. Personnaliser la barre d'outils

## 6.1. Définir les positions des boutons

```javascript
headerToolbar: {
    left: 'prev,next today',
    center: 'title',
    right: 'dayGridMonth,timeGridWeek,timeGridDay',
},
```

Les trois zones sont :

- `left` : à gauche.
- `center` : au centre.
- `right` : à droite.

## 6.2. Modifier les libellés

```javascript
buttonText: {
    today: "Aujourd'hui",
    month: 'Mois',
    week: 'Semaine',
    day: 'Jour',
    list: 'Planning',
},
```

## 6.3. Supprimer la barre d'outils

```javascript
headerToolbar: false,
```

## 6.4. Ajouter un bouton personnalisé

```javascript
customButtons: {
    monBouton: {
        text: 'Actualiser',
        click: function () {
            console.log('Bouton cliqué');
        },
    },
},
```

Puis :

```javascript
headerToolbar: {
    left: 'prev,next today',
    center: 'title',
    right: 'monBouton',
},
```

Un bouton personnalisé peut déclencher une fonction JavaScript, ouvrir une interface ou effectuer une action.

---

# 7. Manipuler la sélection des dates

## 7.1. Autoriser la sélection

```javascript
selectable: true,
```

Permet à l'utilisateur de sélectionner une période dans le calendrier.

## 7.2. Sélectionner une date ou une plage

```javascript
select: function (info) {
    console.log('Début :', info.start);
    console.log('Fin :', info.end);
    console.log('Toute la journée :', info.allDay);
},
```

Lorsqu'une période est sélectionnée, FullCalendar transmet :

- `info.start` : date de début.
- `info.end` : date de fin.
- `info.allDay` : indique si la sélection concerne toute la journée.
- `info.startStr` : début sous forme de chaîne.
- `info.endStr` : fin sous forme de chaîne.

## 7.3. Autoriser la sélection d'une période

```javascript
selectable: true,
selectMirror: true,
```

`selectMirror` permet d'afficher une représentation temporaire de la sélection pendant que l'utilisateur sélectionne la période.

## 7.4. Annuler la sélection

```javascript
unselect: function () {
    console.log('Sélection annulée');
},
```

## 7.5. Limiter la sélection

```javascript
selectConstraint: {
    start: '2026-11-01',
    end: '2026-12-31',
},
```

Permet de limiter les périodes sélectionnables.

---

# 8. Créer des événements fictifs

Les événements représentent les activités affichées dans le calendrier.

## 8.1. Événement simple

```javascript
events: [
    {
        title: 'Réunion',
        start: '2026-11-25',
    },
],
```

## 8.2. Événement avec horaires

```javascript
events: [
    {
        title: 'Réunion de coordination',
        start: '2026-11-25T09:00:00',
        end: '2026-11-25T11:00:00',
    },
],
```

## 8.3. Événement sur plusieurs jours

```javascript
events: [
    {
        title: 'Mission régionale',
        start: '2026-11-25',
        end: '2026-11-28',
    },
],
```

La date de fin est exclusive. Ici, l'événement couvre les 25, 26 et 27 novembre.

## 8.4. Événement toute la journée

```javascript
events: [
    {
        title: 'Jour férié',
        start: '2026-11-26',
    },
],
```

## 8.5. Événement avec couleur

```javascript
events: [
    {
        title: 'Réunion',
        start: '2026-11-25T09:00:00',
        end: '2026-11-25T11:00:00',
        color: '#2563eb',
        textColor: '#ffffff',
    },
],
```

## 8.6. Plusieurs événements

```javascript
events: [
    {
        title: 'Réunion',
        start: '2026-11-25T09:00:00',
        end: '2026-11-25T11:00:00',
        color: '#2563eb',
    },
    {
        title: 'Formation',
        start: '2026-11-26T08:00:00',
        end: '2026-11-26T12:00:00',
        color: '#16a34a',
    },
    {
        title: 'Mission',
        start: '2026-11-27',
        end: '2026-11-29',
        color: '#ea580c',
    },
],
```

Les événements peuvent être ajoutés directement dans la configuration ou chargés ultérieurement depuis une source de données.

---

# 9. Manipuler les événements après l'initialisation

## 9.1. Ajouter un événement

```javascript
calendar.addEvent({
    title: 'Nouvelle réunion',
    start: '2026-11-28T14:00:00',
    end: '2026-11-28T15:30:00',
});
```

## 9.2. Récupérer tous les événements

```javascript
const events = calendar.getEvents();

console.log(events);
```

## 9.3. Récupérer un événement par son identifiant

```javascript
const event = calendar.getEventById('12');

console.log(event);
```

## 9.4. Supprimer un événement

```javascript
const event = calendar.getEventById('12');

if (event) {
    event.remove();
}
```

## 9.5. Modifier le titre

```javascript
const event = calendar.getEventById('12');

if (event) {
    event.setProp('title', 'Nouvelle réunion');
}
```

## 9.6. Modifier la couleur

```javascript
const event = calendar.getEventById('12');

if (event) {
    event.setProp('backgroundColor', '#16a34a');
}
```

## 9.7. Modifier la date

```javascript
const event = calendar.getEventById('12');

if (event) {
    event.setStart('2026-11-30T10:00:00');
    event.setEnd('2026-11-30T12:00:00');
}
```

## 9.8. Modifier plusieurs propriétés

```javascript
const event = calendar.getEventById('12');

if (event) {
    event.setProp('title', 'Formation');
    event.setProp('color', '#0d9488');
    event.setStart('2026-11-30T08:00:00');
    event.setEnd('2026-11-30T10:00:00');
}
```

Ces modifications affectent l'événement dans l'instance du calendrier. Elles ne sauvegardent pas automatiquement les données dans MySQL.

---

# 10. Manipuler les événements avec les interactions

## 10.1. Cliquer sur un événement

```javascript
eventClick: function (info) {
    console.log('Événement :', info.event.title);
    console.log('ID :', info.event.id);
    console.log('Début :', info.event.start);
    console.log('Fin :', info.event.end);
},
```

Cette fonction est exécutée lorsqu'un utilisateur clique sur un événement.

Dans MEH, nous pourrons utiliser cette interaction pour ouvrir une page de détail ou une fenêtre de consultation d'activité.

## 10.2. Déplacer les événements

```javascript
editable: true,
```

Permet d'activer les interactions de déplacement et de redimensionnement selon la vue et les options configurées.

## 10.3. Déplacement d'un événement

```javascript
eventDrop: function (info) {
    console.log('Nouvelle date :', info.event.start);
},
```

Déclenché après le déplacement d'un événement.

## 10.4. Redimensionner un événement

```javascript
eventResize: function (info) {
    console.log('Nouvelle fin :', info.event.end);
},
```

Déclenché après le changement de durée d'un événement.

## 10.5. Annuler un déplacement

```javascript
eventDrop: function (info) {
    if (!confirm('Confirmer ce déplacement ?')) {
        info.revert();
    }
},
```

La méthode `revert()` permet de revenir à l'état précédent.

---

# 11. Personnaliser les événements

## 11.1. Couleur globale des événements

```javascript
eventColor: '#2563eb',
```

## 11.2. Couleur du texte

```javascript
eventTextColor: '#ffffff',
```

## 11.3. Bordure

```javascript
eventBorderColor: '#1d4ed8',
```

## 11.4. Événement sans bordure

La personnalisation de la bordure peut être faite par CSS à l'aide d'une classe spécifique.

## 11.5. Ajouter une classe à tous les événements

```javascript
eventClass: 'meh-event',
```

Cette classe pourra ensuite être utilisée dans le CSS.

## 11.6. Ajouter une classe conditionnelle

```javascript
eventClass: function (info) {
    if (info.isPast) {
        return 'meh-event-past';
    }

    return 'meh-event';
},
```

Permet de différencier visuellement les événements passés et les événements à venir.

---

# 12. Personnaliser le contenu des événements

## 12.1. Modifier le contenu affiché

```javascript
eventContent: function (info) {
    return {
        html: `
            <div class="meh-event-content">
                <strong>${info.event.title}</strong>
            </div>
        `,
    };
},
```

Cela permet de personnaliser l'affichage du titre et d'ajouter des éléments HTML.

## 12.2. Afficher des informations supplémentaires

```javascript
eventContent: function (info) {
    return {
        html: `
            <div class="meh-event-content">
                <strong>${info.event.title}</strong>
                <small>Activité MEH</small>
            </div>
        `,
    };
},
```

On peut ajouter des informations, des badges ou des éléments de présentation, à condition que les données soient disponibles.

Pour du contenu dynamique, éviter d'injecter directement des valeurs non fiables dans du HTML. Il faut prévenir les risques d'injection XSS.

---

# 13. Manipuler les jours du calendrier

## 13.1. Ajouter une classe à toutes les cellules

```javascript
dayCellClass: 'meh-calendar-cell',
```

## 13.2. Ajouter une classe au jour actuel

```javascript
dayCellClass: function (info) {
    return info.isToday ? 'meh-calendar-today' : '';
},
```

## 13.3. Ajouter une classe aux jours passés

```javascript
dayCellClass: function (info) {
    return info.isPast ? 'meh-calendar-past' : '';
},
```

## 13.4. Ajouter une classe aux jours futurs

```javascript
dayCellClass: function (info) {
    return info.isFuture ? 'meh-calendar-future' : '';
},
```

## 13.5. Combiner plusieurs classes

```javascript
dayCellClass: function (info) {
    const classes = ['meh-calendar-cell'];

    if (info.isToday) {
        classes.push('meh-calendar-today');
    }

    if (info.isPast) {
        classes.push('meh-calendar-past');
    }

    if (info.isOther) {
        classes.push('meh-calendar-other-month');
    }

    return classes;
},
```

---

# 14. Manipuler les en-têtes des jours

## 14.1. Ajouter une classe

```javascript
dayHeaderClass: 'meh-calendar-header',
```

## 14.2. Modifier l'alignement

```javascript
dayHeaderAlign: 'center',
```

Valeurs possibles :

- `start`
- `center`
- `end`

## 14.3. Modifier le contenu de l'en-tête

```javascript
dayHeaderContent: function (info) {
    return {
        html: `<span>${info.text}</span>`,
    };
},
```

Cette fonction permet de modifier la représentation du jour dans l'en-tête.

---

# 15. CSS — Personnaliser l'apparence

FullCalendar 7 utilise un système de classes de personnalisation configurables. Il est recommandé d'attribuer ses propres classes via JavaScript, puis de les styliser dans le CSS, plutôt que de dépendre directement de l'ancien DOM interne.

## 15.1. Conteneur du calendrier

```css
#calendar {
    width: 100%;
    margin: 0 auto;
}
```

## 15.2. Classe générale du calendrier

JavaScript :

```javascript
className: 'meh-calendar',
```

CSS :

```css
.meh-calendar {
    font-family: Arial, sans-serif;
}
```

## 15.3. Bordures des jours

JavaScript :

```javascript
dayCellClass: 'meh-calendar-cell',
```

CSS :

```css
.meh-calendar-cell {
    border: 1px solid #d1d5db;
}
```

## 15.4. Couleur de fond des cellules

```css
.meh-calendar-cell {
    background-color: #ffffff;
}
```

## 15.5. Couleur du jour actuel

JavaScript :

```javascript
dayCellClass: function (info) {
    return info.isToday ? 'meh-calendar-today' : 'meh-calendar-cell';
},
```

CSS :

```css
.meh-calendar-today {
    background-color: #e0f2fe;
}
```

## 15.6. Couleur des jours hors du mois

JavaScript :

```javascript
dayCellClass: function (info) {
    return info.isOther ? 'meh-calendar-other-month' : '';
},
```

CSS :

```css
.meh-calendar-other-month {
    background-color: #f3f4f6;
    color: #9ca3af;
}
```

## 15.7. Style des en-têtes

JavaScript :

```javascript
dayHeaderClass: 'meh-calendar-header',
```

CSS :

```css
.meh-calendar-header {
    background-color: #0f3b57;
    color: #ffffff;
    font-weight: 600;
}
```

## 15.8. Espacement des cellules

```css
.meh-calendar-cell {
    padding: 8px;
}
```

## 15.9. Hauteur minimale des cellules

```css
.meh-calendar-cell {
    min-height: 100px;
}
```

## 15.10. Bordures arrondies

```css
.meh-calendar {
    border-radius: 10px;
    overflow: hidden;
}
```

## 15.11. Style des événements

JavaScript :

```javascript
eventClass: 'meh-event',
```

CSS :

```css
.meh-event {
    border-radius: 5px;
    font-size: 12px;
    font-weight: 500;
    padding: 2px 4px;
}
```

## 15.12. Style du titre des événements

JavaScript :

```javascript
eventTitleClass: 'meh-event-title',
```

CSS :

```css
.meh-event-title {
    font-weight: 600;
}
```

## 15.13. Style des boutons

JavaScript :

```javascript
buttonClass: 'meh-calendar-button',
```

CSS :

```css
.meh-calendar-button {
    border-radius: 6px;
    padding: 6px 12px;
}
```

## 15.14. Style de la toolbar

JavaScript :

```javascript
toolbarClass: 'meh-calendar-toolbar',
```

CSS :

```css
.meh-calendar-toolbar {
    margin-bottom: 15px;
}
```

---

# 16. Ajouter des couleurs par événement

Chaque activité peut posséder sa propre couleur.

```javascript
events: [
    {
        title: 'Réunion',
        start: '2026-11-25T09:00:00',
        end: '2026-11-25T11:00:00',
        color: '#2563eb',
    },
    {
        title: 'Formation',
        start: '2026-11-26T08:00:00',
        end: '2026-11-26T12:00:00',
        color: '#16a34a',
    },
],
```

Les couleurs peuvent représenter :

- Les catégories d'activités.
- Les directions.
- Les types de missions.
- Les statuts de publication.
- Les types de réunions.

Dans MEH, la couleur devra être choisie selon une règle cohérente. Il faudra éviter d'attribuer une signification différente à une même couleur selon les pages.

---

# 17. Les principales options JavaScript

| Option | Rôle |
|---|---|
| `initialView` | Vue de départ |
| `initialDate` | Date initiale |
| `locale` | Langue |
| `firstDay` | Premier jour de la semaine |
| `height` | Hauteur |
| `contentHeight` | Hauteur du contenu |
| `aspectRatio` | Rapport largeur / hauteur |
| `headerToolbar` | Barre d'outils |
| `footerToolbar` | Barre d'outils inférieure |
| `buttonText` | Libellés des boutons |
| `customButtons` | Boutons personnalisés |
| `events` | Événements à afficher |
| `eventColor` | Couleur globale des événements |
| `eventTextColor` | Couleur du texte |
| `selectable` | Sélection de dates |
| `selectMirror` | Prévisualisation de la sélection |
| `editable` | Édition des événements |
| `eventClick` | Clic sur un événement |
| `select` | Sélection de dates |
| `eventDrop` | Déplacement d'un événement |
| `eventResize` | Redimensionnement d'un événement |
| `dayCellClass` | Classe personnalisée des cellules |
| `dayHeaderClass` | Classe personnalisée des en-têtes |
| `eventClass` | Classe personnalisée des événements |
| `eventContent` | Contenu personnalisé des événements |

---

# 18. Principales méthodes de l'API

| Méthode | Utilisation |
|---|---|
| `render()` | Afficher le calendrier |
| `destroy()` | Détruire le calendrier |
| `next()` | Avancer d'une période |
| `prev()` | Reculer d'une période |
| `today()` | Revenir à aujourd'hui |
| `gotoDate()` | Aller à une date |
| `incrementDate()` | Avancer ou reculer dans le temps |
| `changeView()` | Changer de vue |
| `getDate()` | Récupérer la date actuelle du calendrier |
| `getEvents()` | Récupérer les événements |
| `getEventById()` | Récupérer un événement par ID |
| `addEvent()` | Ajouter un événement |
| `batchRendering()` | Grouper plusieurs modifications de rendu |

---

# 19. Bonnes pratiques pour MEH

1. Ne pas mettre toute la logique du calendrier dans Blade.
2. Conserver le JavaScript du calendrier dans un fichier dédié.
3. Utiliser des classes CSS personnalisées pour le style.
4. Éviter de dépendre directement des classes internes de FullCalendar.
5. Ne pas confondre modification visuelle et sauvegarde en base.
6. Vérifier les permissions côté Laravel avant d'afficher les activités.
7. Ne jamais considérer les données affichées par JavaScript comme sécurisées.
8. Utiliser des événements fictifs uniquement pour les tests.
9. Centraliser les règles de couleurs afin de conserver la cohérence visuelle.
10. Tester chaque vue : mois, semaine, jour et liste.
11. Prévoir une interface adaptée aux écrans mobiles.
12. Éviter de rendre le calendrier trop chargé visuellement.

---

# 20. Application dans MEH

Le calendrier MEH pourra progressivement permettre :

- La consultation des activités.
- La navigation par date.
- Le filtrage par direction.
- Le filtrage par catégorie.
- La consultation des détails d'une activité.
- La distinction des activités par couleur.
- La sélection de dates pour préparer une nouvelle activité.
- La consultation des activités publiées.
- La consultation des plannings selon les permissions.
- Éventuellement le déplacement et la modification des activités directement dans le calendrier.

Les fonctionnalités de manipulation ne seront activées que lorsqu'elles respecteront les règles métier et les permissions définies dans Laravel.

---

# Conclusion

FullCalendar est bien plus qu'une simple grille de dates. Il dispose d'une API JavaScript pour gérer les périodes, les vues, les événements et les interactions, ainsi que d'un système de personnalisation CSS pour modifier profondément son apparence.

Dans MEH, nous devons cependant l'utiliser comme un outil au service du planning, et non comme le système qui définit les règles de gestion des activités.

La bonne approche est de maîtriser d'abord son affichage, ses interactions et son style, puis de le connecter aux données réelles du ministère.

