<section class="schedule block" id="schedule">
    <div class="wrap">
        <h2>Расписание и запись</h2>
        <div class="filters">
            <div class="weeks" role="group" aria-label="Неделя">
                @foreach ($weeks as $start)
                    <button type="button" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                        {{ $loop->first ? 'Эта неделя' : 'Следующая неделя' }}
                        <small>{{ $start->format('d.m') }} – {{ $start->copy()->addDays(6)->format('d.m') }}</small>
                    </button>
                @endforeach
            </div>
            <select id="direction" aria-label="Направление">
                <option value="">Все направления</option>
                @foreach ($directions as $title)
                    <option value="{{ $title }}">{{ $title }}</option>
                @endforeach
            </select>
        </div>
        @foreach ($weeks as $start)
            <div class="week" @if ($loop->last) hidden @endif>
                @foreach (range(0, 6) as $offset)
                    @php($date = $start->copy()->addDays($offset))
                    @if ($days->has($date->toDateString()))
                        <section class="day">
                            <h3>{{ $date->locale('ru')->isoFormat('dddd, D MMMM') }}</h3>
                            @foreach ($days[$date->toDateString()] as $training)
                                <button type="button" @class(['lesson', 'closed' => $training->isPast() || $training->isFull()])
                                        data-title="{{ $training->title }}"
                                        data-details="{{ route('api.trainings.show', $training, false) }}"
                                        data-enroll="{{ route('club.enroll', $training, false) }}">
                                    <span class="time">{{ $training->starts_at->format('H:i') }}<small>{{ $training->duration_minutes }} мин</small></span>
                                    <span class="subject">{{ $training->title }}<small>{{ $training->hall }}</small></span>
                                    <span class="seats">Свободно {{ $training->seatsLeft() }} из {{ $training->capacity }}</span>
                                    <span class="action">{{ $training->isPast() ? 'Запись закрыта' : ($training->isFull() ? 'Мест нет' : 'Записаться') }}</span>
                                    <span class="arrow diagonal"></span>
                                </button>
                            @endforeach
                        </section>
                    @endif
                @endforeach
            </div>
        @endforeach
        <p id="empty" role="status" hidden>На эту неделю занятий по выбранному фильтру нет.</p>
    </div>
</section>
<dialog id="lesson" aria-labelledby="lesson-title">
    <button class="dismiss round" type="button" aria-label="Закрыть">×</button>
    <h2 id="lesson-title"></h2>
    <p id="date"></p>
    <p id="description"></p>
    <div id="details" hidden>
        <p id="trainer"></p>
        <strong id="remaining"></strong>
    </div>
    <p id="message" role="status"></p>
    <form method="post" hidden>
        @csrf
        <p>Введите данные из вашей карточки в клубе. Для записи нужен действующий абонемент.</p>
        <label>Электронная почта
            <input name="email" type="email" required maxlength="255" autocomplete="email">
        </label>
        <label>Телефон
            <input name="phone" type="tel" required maxlength="30" autocomplete="tel">
        </label>
        <button type="submit" class="button dark">Подтвердить запись</button>
    </form>
</dialog>
