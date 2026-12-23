{{--
  The Map inside an Image block (app/site-map.php): the picture and the buildings' outlines (they slide together), a
  "+" per building (the keyboard's and screen readers' way in; the outlines are for the pointer) and its panel.
  A building without a title is only drawn.
--}}
<div class="site-map" data-site-map style="{{ $style }}">
  <div class="site-map__window">
    <div class="site-map__layer">
      {!! $image !!}
      <svg class="site-map__shapes" viewBox="{{ $viewBox }}" preserveAspectRatio="none" aria-hidden="true">
        @foreach ($buildings as $i => $building)
          <path @class(['site-map__building', 'is-static' => $building['title'] === '']) data-building="{{ $i }}" d="{{ $building['path'] }}" />
        @endforeach
      </svg>
    </div>
    <div class="site-map__pluses">
      @foreach ($buildings as $i => $building)
        @if ($building['title'] !== '')
          <button class="site-map__plus" type="button" data-building="{{ $i }}" data-corner="{{ $building['corner'] }}" aria-expanded="false" aria-controls="{{ $uid }}-{{ $i }}">
            @include('partials.plus')
            <span class="sr-only">{{ $building['title'] }}</span>
          </button>
        @endif
      @endforeach
    </div>
  </div>
  <div class="site-map__panels">
    @foreach ($buildings as $i => $building)
      @if ($building['title'] !== '')
        <div class="site-map__panel" id="{{ $uid }}-{{ $i }}" data-building="{{ $i }}" role="region" aria-label="{{ $building['title'] }}" hidden>
          @if ($building['photo'])
            <div class="site-map__photo">
              {!! wp_get_attachment_image($building['photo'], 'large', false, ['sizes' => '(max-width: 820px) 100vw, 32vw', 'loading' => 'lazy', 'alt' => '']) !!}
            </div>
          @endif
          <div class="site-map__info">
            <h3 class="site-map__title has-lead-font-size">{{ $building['title'] }}</h3>
            @if ($building['text'] !== '')
              <p class="site-map__text">{{ $building['text'] }}</p>
            @endif
            @if ($building['url'] !== '')
              <a class="more site-map__more" href="{{ $building['url'] }}"><span>{{ $more }}</span><span class="sr-only">: {{ $building['title'] }}</span></a>
            @endif
          </div>
          <button class="site-map__close" type="button"><span class="sr-only">{{ __('Close', 'sage') }}</span></button>
        </div>
      @endif
    @endforeach
  </div>
</div>
