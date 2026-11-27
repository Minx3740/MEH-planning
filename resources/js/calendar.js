import '../css/calendar.css';
import { Calendar } from 'fullcalendar';

import dayGridPlugin from 'fullcalendar/daygrid';
import timeGridPlugin from 'fullcalendar/timegrid';
import listPlugin from 'fullcalendar/list';
import interactionPlugin from 'fullcalendar/interaction';

import 'fullcalendar/skeleton.css';
import frLocale from 'fullcalendar/locales/fr';

document.addEventListener('DOMContentLoaded', () => {
    const calendarElement = document.getElementById('calendar');

    // Certaines pages ne contiennent pas le calendrier.
    if (!calendarElement) {
        return;
    }

    const calendar = new Calendar(calendarElement, {
        plugins: [
            dayGridPlugin,
            timeGridPlugin,
            listPlugin,
            interactionPlugin,
        ],

        // Réglages régionaux et période affichée par défaut.
        locales: [frLocale],
        locale: 'fr',
        firstDay: 1,
        initialView: 'dayGridMonth',
        initialDate: new Date(),

        // Ces classes permettent de personnaliser le conteneur et la barre d'outils en CSS.
        className: 'meh-calendar',
        toolbarClass: 'meh-calendar-toolbar',
        buttonClass: 'meh-calendar-btn',

        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay,listMonth',
        },

        buttonText: {
            today: "Aujourd'hui",
            month: 'Mois',
            week: 'Semaine',
            day: 'Jour',
            list: 'Agenda',
        },

        // Classes des en-têtes et des cellules; le calendrier accepte une chaîne de classes.
        dayHeaderClass: 'meh-calendar-header',
        dayHeaderAlign: 'center',
        dayCellClass: (info) => {
            const classes = ['meh-calendar-daygrid-day-frame'];

            if (info.isToday) {
                classes.push('meh-calendar-daygrid-today');
            }

            if (info.isOther) {
                classes.push('meh-calendar-other-month');
            }

            if (info.isPast) {
                classes.push('meh-calendar-past');
            } else if (info.isFuture) {
                classes.push('meh-calendar-future');
            }

            return classes.join(' ');
        },

        // Affiche le numéro et le nom du jour dans chaque cellule.
        dayCellContent: (info) => {
            const dayName = info.date.toLocaleDateString('fr-FR', { weekday: 'short' });
            const capitalizedDayName = dayName.charAt(0).toUpperCase() + dayName.slice(1);

            return {
                html: `
                    <div class="meh-calendar-daygrid-day">
                        <span class="meh-calendar-daygrid-day-number">${info.dayNumberText}</span>
                        <span class="meh-calendar-daygrid-day-name">${capitalizedDayName}</span>
                    </div>
                `,
            };
        },

        // Ces classes seront présentes sur les événements quand ils seront chargés.
        eventClass: 'meh-calendar-event',
        eventTitleClass: 'meh-calendar-event-title',

        selectable: true,
        editable: true,
    });

    calendar.render();
});
