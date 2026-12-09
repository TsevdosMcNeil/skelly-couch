{{--
  Related (Figma: News - Single Page, bottom): "Related" on the left, the cards from column 2. One or two cards side
  by side; three or more scroll sideways (components/carousel.js). Each card is one link: its type ("News",
  "Project"), title, and image (zooms a little on hover). Data and colours: app/related.php; look: pcss/blocks/related.pcss.
--}}
@if ($related)
  <section class="related" style="--related-bg: {{ $related['background'] }}; --related-title: {{ $related['color'] }};" data-surface="{{ $related['surface'] }}" aria-labelledby="related-title">
    <h2 class="related__title" id="related-title">{{ $related['title'] }}</h2>

    <div @class(['related__cards', 'is-scrolling' => $related['carousel']]) @if ($related['carousel']) data-related-carousel aria-label="{{ $related['title'] }}" @endif>
      @foreach ($related['cards'] as $card)
        <article class="related-card" style="--card-bg: {{ $card['background'] }}; --card-fg: {{ $card['color'] }};">
          <a class="related-card__link" href="{{ $card['url'] }}">
            <div class="related-card__head">
              <span class="related-card__type">{{ $card['type'] }}</span>
              <h3 class="related-card__title">{!! $card['title'] !!}</h3>
            </div>
            <div class="related-card__image">
              @if ($card['image'])
                {!! wp_get_attachment_image($card['image'], 'large', false, [
                  'sizes' => '(max-width: 820px) 78vw, 32vw',
                  'loading' => 'lazy',
                  'alt' => '',
                ]) !!}
              @endif
            </div>
          </a>
        </article>
      @endforeach
    </div>
  </section>
@endif
