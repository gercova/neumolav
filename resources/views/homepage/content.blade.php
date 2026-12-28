@php($data = $page['data'])
<header class="site-header">
    <div class="wrap site-header__row">
        <a href="{{ url('/') }}" class="site-header__logo"><img src="{{ $shell['images']['logo'] }}" width="400" height="79" alt="{{ $shell['name'] }}"></a>
        <nav class="site-nav" aria-label="Principal">
            <a href="{{ route('posts') }}">Servicios</a>
            <a href="{{ route('nosotros') }}">Nosotros</a>
            <a href="{{ route('contact') }}">Contacto</a>
        </nav>
        <a href="{{ url('/#cita') }}" class="btn btn--primary site-header__cta">Reservar cita</a>
    </div>
</header>
<main>
    @if ($page['name'] === 'home')
        <section class="hero wrap">
            <div class="hero__text">
                <h1>Neumología en {{ $shell['city'] }}, con los exámenes en el mismo consultorio</h1>
                <p class="lead">Diagnóstico, tratamiento y control de asma, EPOC, tos crónica, falta de aire y otras enfermedades respiratorias.</p>
                <div class="hero__actions">
                    <a href="{{ url('/#cita') }}" class="btn btn--primary">Reservar cita</a>
                    <a href="{{ route('posts') }}" class="btn btn--quiet">Ver servicios</a>
                </div>
            </div>
            <figure class="hero__photo">
                <img src="{{ $shell['images']['office'] }}" width="900" height="960" alt="Médico neumólogo junto al equipo de función pulmonar del consultorio" fetchpriority="high">
            </figure>
        </section>
    @elseif ($page['name'] === 'posts')
        <div class="wrap page-head"><h1>{{ $data['tag'] ?: 'Servicios de neumología' }}</h1></div>
    @elseif ($page['name'] === 'contact')
        <div class="wrap page-head"><h1>Contacto y horario</h1></div>
    @else
        <article class="wrap page-head">
            <h1>{{ $data['title'] }}</h1>
            <div class="prose">{!! $data['content'] !!}</div>
        </article>
    @endif

    @foreach (['services' => 'Servicios', 'articles' => 'Artículos', 'related' => 'También le puede interesar'] as $key => $heading)
        @if (! empty($data[$key]))
            <section class="wrap section">
                <h2>{{ $heading }}</h2>
                <ul class="plain-list">
                    @foreach ($data[$key] as $item)
                        <li><h3><a href="{{ url($item['href']) }}">{{ $item['title'] }}</a></h3><p>{{ $item['summary'] }}</p></li>
                    @endforeach
                </ul>
            </section>
        @endif
    @endforeach
</main>
<footer class="wrap section">
    <h2>{{ $shell['name'] }}</h2>
    <address>{{ $shell['address'] }}, {{ $shell['city'] }}, {{ $shell['region'] }}</address>
    <p>
        <a href="{{ $shell['phoneHref'] }}">{{ $shell['phone'] }}</a>
        @if ($shell['whatsAppUrl'])
            <a href="{{ $shell['whatsAppUrl'] }}">Escribir por WhatsApp</a>
        @endif
    </p>
    <ul class="plain-list">
        @foreach ($shell['hours'] as $day)
            <li>{{ $day['days'] }}: {{ $day['label'] }}</li>
        @endforeach
    </ul>
</footer>
