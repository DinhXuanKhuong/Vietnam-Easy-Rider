@if ($image && $image->variants)
    @php
        $size = max(array_keys($image->variants));
        $dimensions = $image->variants[$size];
        $imageRoute = $preview ? 'filament.admin.media.preview' : 'media.tours.show';
    @endphp
    <img src="{{ route($imageRoute, ['image' => $image->public_id, 'size' => $size], absolute: false) }}"
         alt="{{ $image->altText($language) }}" width="{{ $dimensions['width'] }}" height="{{ $dimensions['height'] }}"
         @if (empty($eager)) loading="lazy" @endif decoding="async">
@endif
