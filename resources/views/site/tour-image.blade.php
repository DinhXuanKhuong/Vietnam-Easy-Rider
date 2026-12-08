@if ($image && $image->variants)
    @php
        $size = empty($card) ? max(array_keys($image->variants)) : collect(array_keys($image->variants))->first(fn (int $edge) => $edge >= 480, max(array_keys($image->variants)));
        $dimensions = $image->variants[$size];
        $imageRoute = $preview ? 'filament.admin.media.preview' : ($publicRoute ?? 'media.tours.show');
    @endphp
    <img src="{{ route($imageRoute, ['image' => $image->public_id, 'size' => $size], absolute: false) }}"
         alt="{{ empty($card) ? $image->altText($language) : '' }}" width="{{ $dimensions['width'] }}" height="{{ $dimensions['height'] }}"
         @if (empty($eager)) loading="lazy" @endif decoding="async">
@endif
