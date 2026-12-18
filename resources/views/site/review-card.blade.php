<figure class="review-card guest-quote">
    @if ($item->review->branch)
        <p class="meta guest-quote-branch">{{ __('site.reviews.branches.'.$item->review->branch) }}</p>
    @endif
    <blockquote>“{{ $item->quote }}”</blockquote>
    <figcaption>
        <strong>{{ $item->review->display_name }}</strong>
        @if ($item->review->reviewed_on)
            <time class="meta" datetime="{{ $item->review->reviewed_on->toDateString() }}">{{ $item->review->reviewed_on->locale($language->value)->isoFormat('LL') }}</time>
        @endif
        @if ($item->route_context)<span class="meta">{{ $item->route_context }}</span>@endif
        @if ($item->review->rating)<span class="meta">{{ __('site.reviews.rating', ['rating' => $item->review->rating]) }}</span>@endif
        @if ($item->review->source_url)
            <a class="text-link" href="{{ $item->review->source_url }}" rel="noopener noreferrer">{{ $item->review->source_label ?: __('site.reviews.source_link') }}</a>
        @elseif ($item->review->source_label)
            <span class="meta">{{ $item->review->source_label }}</span>
        @endif
    </figcaption>
</figure>
