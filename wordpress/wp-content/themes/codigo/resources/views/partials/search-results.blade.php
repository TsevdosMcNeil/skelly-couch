{{--
  The search's results in the menu bar (app/search.php). Printed on /?s=… only; components/search.js fetches that
  address and puts this element in the bar of the page being read. $query: the words typed.
--}}
@php($results = \App\search_results($query))
<div class="search__results" data-search-results data-query="{{ $query }}">
  <p class="search__summary">
    <span data-search-count>{{ sprintf(_n('%1$s result for “%2$s”', '%1$s results for “%2$s”', count($results), 'sage'), number_format_i18n(count($results)), $query) }}</span>
    <a class="search__clear" href="{{ home_url('/?s=') }}" data-search-clear>{{ __('Clear', 'sage') }}</a>
  </p>

  <div class="search__scroll">
    @if ($results)
      <ul class="search__list">
        @foreach ($results as $result)
          <li>
            <a class="search__link" href="{{ $result['url'] }}" @if ($result['image']) data-image="{{ wp_get_attachment_image_url($result['image'], 'medium_large') }}" @endif>
              <span class="search__type">{{ $result['label'] }}</span>
              <span class="search__title"><span class="plus-title-link">{{ $result['title'] }}</span></span>
            </a>
          </li>
        @endforeach
      </ul>
    @else
      <p class="search__empty">{{ \App\setting('search_empty') }}</p>
    @endif
  </div>

  <div class="search__images" data-search-images aria-hidden="true"></div>
</div>
