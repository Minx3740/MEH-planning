@props(['label', 'title', 'items'])

<section class="dashboard-statistics" aria-label="{{ $label }}">
    <article class="dashboard-statistics__card">
        <h2 class="dashboard-statistics__title">{{ $title }}</h2>

        <dl class="dashboard-statistics__items">
            @foreach ($items as $item)
                <div class="dashboard-statistics__item">
                    <dt class="dashboard-statistics__label">{{ $item['label'] }}</dt>
                    <dd class="dashboard-statistics__value">{{ $item['value'] }}</dd>
                    @if (!empty($item['hint']))
                        <dd class="dashboard-statistics__hint">{{ $item['hint'] }}</dd>
                    @endif
                </div>
            @endforeach
        </dl>
    </article>
</section>
