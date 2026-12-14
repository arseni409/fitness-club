<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Фитнес-клуб «Ёж» — групповые тренировки и расписание</title>
    <link rel="icon" href="{{ asset('club/hedgehog.png') }}">
    <link rel="preload" href="{{ asset('club/Manrope.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="stylesheet" href="{{ asset('club/club.css') }}">
    <script defer src="{{ asset('club/club.js') }}"></script>
</head>
<body id="top" data-timezone="{{ config('app.timezone') }}">
<header class="wrap bar">
    <a class="brand" href="#top" aria-label="Фитнес-клуб Ёж, наверх">
        <img src="{{ asset('club/hedgehog.png') }}" width="62" height="62" alt="">
        <span>Ёж<small>фитнес-клуб</small></span>
    </a>
    <nav id="menu" aria-label="Основное меню">
        @if ($directions->isNotEmpty())
            <a href="#classes">Направления</a>
        @endif
        <a href="#schedule">Расписание</a>
        <a href="#plans">Абонементы</a>
        <a href="#about">О клубе</a>
        <a href="#contacts">Контакты</a>
    </nav>
    <a class="button dark" href="#schedule">Записаться <span class="arrow diagonal"></span></a>
    <button class="menu-toggle" type="button" aria-controls="menu" aria-expanded="false" aria-label="Меню"></button>
</header>
<main>
    <section class="hero">
        <div class="wrap hero-inner">
            <img class="athlete" src="{{ asset('club/cover.webp') }}" alt="" fetchpriority="high">
            <div class="intro">
                <h1>Фитнес<br>в своём <em>ритме</em></h1>
                <p>Групповые тренировки в клубе «Ёж».<br>Выберите занятие и запишитесь онлайн.</p>
                <a class="button light" href="#schedule">Смотреть расписание <span class="arrow"></span></a>
            </div>
        </div>
    </section>
    @if ($directions->isNotEmpty())
        <section class="wrap block" id="classes">
            <div class="heading">
                <h2>Направления</h2>
                <div class="controls">
                    <button class="round" type="button" aria-label="Предыдущие направления"><span class="arrow back"></span></button>
                    <button class="round" type="button" aria-label="Следующие направления"><span class="arrow"></span></button>
                </div>
            </div>
            @php
                $photos = [
                    'Йога' => 'yoga', 'Кроссфит' => 'crossfit', 'Бокс' => 'boxing',
                    'Пилатес' => 'pilates', 'Растяжка' => 'stretch', 'Силовая тренировка' => 'strength',
                ];
            @endphp
            <div class="carousel">
                @foreach ($directions as $title)
                    <a href="#schedule" class="card" data-title="{{ $title }}">
                        @isset ($photos[$title])
                            <img src="{{ asset('club/'.$photos[$title].'.jpg') }}" alt="">
                        @endisset
                        <span>{{ $title }}</span><span class="arrow diagonal"></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
    @include('club.schedule')
    <section class="wrap block" id="plans">
        <h2>Абонементы</h2>
        <div class="plans">
            @foreach ($memberships as $membership)
                <article>
                    <h3>{{ $membership->getLabel() }}</h3>
                    <p>{{ $membership->defaultVisits() }} {{ $membership->defaultVisits() === 1 ? 'посещение' : 'посещений' }}</p>
                    <strong>{{ number_format($membership->defaultPrice(), 0, ',', ' ') }} ₽</strong>
                </article>
            @endforeach
        </div>
        <p>Оформить абонемент можно у администратора клуба.</p>
    </section>
</main>
<footer>
    <div class="wrap info">
        <section id="about">
            <h2>О клубе</h2>
            <p>«Ёж» — фитнес-клуб с занятиями в небольших группах. Можно чередовать разные направления по одному абонементу. Каждая запись резервирует одно посещение.</p>
        </section>
        <section id="contacts">
            <h2>Контакты</h2>
            <strong>+375 (29) 123 45 67</strong>
            <p>Демонстрационный номер<br>г. Ёжеград, ул. Игольчатая, 1</p>
        </section>
        <a class="round" href="#top" aria-label="Наверх"><span class="arrow up"></span></a>
    </div>
</footer>
</body>
</html>
