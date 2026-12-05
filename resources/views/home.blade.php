@extends('layouts.app')

@section('title', 'Головна — Turahentsiya')

@section('content')

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 fw-bold mb-0">Доступні тури</h2>
    </div>

    {{-- Форма фільтрації турів --}}
    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <form action="{{ route('home') }}" method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label for="search" class="form-label small text-secondary mb-1">Назва туру</label>
                    <input type="text" name="search" id="search" class="form-control form-control-sm"
                           placeholder="Пошук за назвою..." value="{{ request('search') }}">
                </div>

                <div class="col-md-3">
                    <label for="country" class="form-label small text-secondary mb-1">Країна</label>
                    <input type="text" name="country" id="country" class="form-control form-control-sm"
                           placeholder="Напр. Італія" value="{{ request('country') }}">
                </div>

                <div class="col-md-2">
                    <label for="max_price" class="form-label small text-secondary mb-1">Ціна до (₴)</label>
                    <input type="number" name="max_price" id="max_price" class="form-control form-control-sm"
                           min="0" step="100" placeholder="25000" value="{{ request('max_price') }}">
                </div>

                <div class="col-md-2">
                    <label for="date_from" class="form-label small text-secondary mb-1">Виїзд від</label>
                    <input type="date" name="date_from" id="date_from" class="form-control form-control-sm"
                           value="{{ request('date_from') }}">
                </div>

                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-accent w-100">Знайти</button>
                    @if (request()->hasAny(['search', 'country', 'max_price', 'date_from']))
                        <a href="{{ route('home') }}" class="btn btn-sm btn-outline-secondary">Скинути</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div class="row g-4">
        @forelse ($featuredTours as $tour)
            <div class="col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <span class="badge badge-neon">{{ $tour->destination_country }}</span>
                            <span class="text-secondary small">{{ $tour->duration_days }} дн.</span>
                        </div>

                        <h3 class="h5 fw-bold text-white">{{ $tour->title }}</h3>
                        <p class="text-secondary small flex-grow-1">
                            {{ \Illuminate\Support\Str::limit($tour->description ?? 'Опис туру уточнюється.', 110) }}
                        </p>

                        <div class="mb-3">
                            <div class="small text-secondary mb-1">Готелі:</div>
                            @if ($tour->hotels->isNotEmpty())
                                <div class="d-flex flex-column align-items-start gap-1">
                                    @foreach ($tour->hotels as $hotel)
                                        <span class="badge bg-dark border border-secondary-subtle text-light">
                                            {{ $hotel->name }} ({{ $hotel->stars }}★)
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-secondary small">Обирається на етапі бронювання</span>
                            @endif
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-2 border-top border-secondary-subtle">
                            <div>
                                <div class="text-secondary small">Від</div>
                                <div class="fs-5 fw-bold text-info">{{ number_format((float) $tour->base_price, 0, '.', ' ') }} ₴</div>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="{{ route('tours.show', $tour) }}" class="btn btn-sm btn-outline-secondary">Деталі</a>
                                @if (auth()->guest() || auth()->user()->can('create', \App\Models\Booking::class))
                                    <a href="{{ route('bookings.create', ['tour_id' => $tour->id]) }}" class="btn btn-sm btn-accent">Забронювати</a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card p-4 text-center text-secondary">
                    Турів за вказаними параметрами не знайдено.
                </div>
            </div>
        @endforelse

        <div class="mt-4">
            {{ $featuredTours->withQueryString()->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endsection