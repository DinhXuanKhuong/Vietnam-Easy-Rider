@php
    $post = $item->article;
    $detail = \App\Services\PublicArticles::url($language, $item->slug);
    $categoryName = $post->category?->translation($language)?->name;
    $publishedLabel = $post->published_at?->timezone('Asia/Ho_Chi_Minh')->format($language === \App\Enums\Locale::English ? 'M j, Y' : 'd/m/Y');
@endphp
<article class="card catalog-card">
    @if ($post->cover)
        <a href="{{ $detail }}" tabindex="-1" aria-hidden="true" class="photo">
            @include('site.tour-image', ['image' => $post->cover, 'preview' => false, 'card' => true, 'publicRoute' => 'media.articles.show'])
        </a>
    @endif
    <div class="card-body">
        @if ($categoryName || $publishedLabel)
            <p class="meta catalog-route">{{ collect([$categoryName, $publishedLabel])->filter()->implode(' · ') }}</p>
        @endif
        <{{ $headingTag ?? 'h2' }}><a href="{{ $detail }}">{{ $item->title }}</a></{{ $headingTag ?? 'h2' }}>
        @if ($item->excerpt)
            <p>{{ $item->excerpt }}</p>
        @endif
        <a class="text-link" href="{{ $detail }}">{{ __('articles.read') }}</a>
    </div>
</article>
