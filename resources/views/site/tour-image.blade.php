@if ($image && $image->variants)
    @php
        $imageRoute = ($preview ?? false) ? 'filament.admin.media.preview' : ($publicRoute ?? 'media.tours.show');
        $variants = collect($image->variants)
            ->map(fn (array $dims, int|string $edge): array => [
                'edge' => (int) $edge,
                'width' => (int) ($dims['width'] ?? $edge),
                'height' => (int) ($dims['height'] ?? $edge),
            ])
            ->sortBy('width')
            ->values();
        $chosen = empty($card)
            ? $variants->last()
            : ($variants->first(fn (array $v): bool => $v['edge'] >= 480) ?? $variants->last());
        $srcset = $variants
            ->map(fn (array $v): string => route($imageRoute, ['image' => $image->public_id, 'size' => $v['edge']], absolute: false).' '.$v['width'].'w')
            ->implode(', ');
        $sizesAttr = $sizes ?? (! empty($card)
            ? '(max-width: 38rem) 100vw, (max-width: 57rem) 50vw, 33vw'
            : '(max-width: 57rem) 100vw, 76rem');
        $alt = empty($card) ? ($image->altText($language) ?? '') : '';
    @endphp
    <img src="{{ route($imageRoute, ['image' => $image->public_id, 'size' => $chosen['edge']], absolute: false) }}"
         srcset="{{ $srcset }}"
         sizes="{{ $sizesAttr }}"
         alt="{{ $alt }}"
         width="{{ $chosen['width'] }}"
         height="{{ $chosen['height'] }}"
         @if (! empty($eager)) loading="eager" fetchpriority="high" @elseif (! empty($nearFold)) loading="eager" @else loading="lazy" @endif
         decoding="async">
@endif
