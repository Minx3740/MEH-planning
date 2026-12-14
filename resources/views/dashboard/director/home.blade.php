<x-layouts.app
    :title="$pageTitle"

    eyebrow="Espace directeur"
>
    <section class="director-planning-dashboard">
        <div class="director-event"></div>
        <div id="calendar"></div>
        <script type="application/json" data-calendar-events>
            {!! Illuminate\Support\Js::encode($calendarEvents) !!}
        </script>
    </section>
    <livewire:activity-modal />
</x-layouts.app>