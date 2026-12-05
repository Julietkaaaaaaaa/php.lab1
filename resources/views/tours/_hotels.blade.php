@php $selected = $selected ?? []; @endphp
<div class="mb-3">
    <label class="form-label fw-semibold">Готелі</label>

    @forelse ($hotels as $hotel)
        <div class="form-check mb-2">
            <input
                class="form-check-input"
                type="checkbox"
                name="hotels[]"
                value="{{ $hotel->id }}"
                id="hotel_{{ $hotel->id }}"
                @checked(in_array($hotel->id, $selected ?? []))
            >
            <label class="form-check-label" for="hotel_{{ $hotel->id }}">
                {{ $hotel->name }} ({{ $hotel->stars }}★, {{ $hotel->city }} — +{{ number_format((float) $hotel->surcharge, 0, '.', ' ') }} ₴)
            </label>
        </div>
    @empty
        <div class="text-secondary small">Готелів у базі ще немає.</div>
    @endforelse
</div>