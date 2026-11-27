
<x-layouts.app :title="$pageTitle" description="Espace de travail MEH">

    @if($user->isDirector())

        @include('director.partials.activities')

    @elseif($user->isSg())

        @include('sg.partials.directions')

    @endif

</x-layouts.app>
