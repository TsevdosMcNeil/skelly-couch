{{--
  Fixed header: S+C mark + menu icon, and the menu bar. Used on every page (layouts/app).
  $mark = false leaves the mark out (the search page, whose bar is always open).

  Scrolling down hides the mark; scrolling up drops it in again, and the chapter bar grows to hold it (0.12.2;
  components/header-mark.js). Not on the homepage (data-mark-fixed), where it stays.

  Homepage: the mark is here too, but a Cover with the "Home hero" style sits above the header (data-covers-header),
  prints its own wordmark + menu icon and scrolls away; the blue section under it then reveals the fixed mark.

  Menu logo animation (George's Lottie, rebuilt in CSS): while the menu is open the mark sits above the menu bar and
  its + and C slide into place, so S+C becomes the S, + and C of the wordmark (pcss/layout/menu.pcss). The menu's
  wordmark has those three shapes cut out (partials/wordmark, masked) only when the mark is there to fill them.

  Search (0.12.0; components/search.js, pcss/layout/search.pcss, app/search.php): the search icon grows the bar and
  shows the search line; the results fill the screen. On /?s=… the bar is printed open, with the results in it.
--}}
@php($mark = $mark ?? true)
@php($searching = is_search())
@php($query = $searching ? \App\search_query() : '')

<header class="site-header" data-site-header @if (is_front_page()) data-mark-fixed @endif>
  @if ($mark)
    <a class="logo" href="{{ home_url('/') }}" aria-label="{{ $siteName }}, home">
      @include('partials.logo-mark')
    </a>
  @endif
  <button class="menu-btn" data-menu-toggle aria-expanded="false" aria-controls="navBar">
    <span class="burger" aria-hidden="true"><i></i><i></i><i></i></span>
    <span class="sr-only">{{ __('Open menu', 'sage') }}</span>
  </button>
</header>

<div @class(['nav-bar', 'is-searching' => $searching, 'has-text' => $query !== '', 'has-results' => $query !== '']) id="navBar">
  <a class="logo" href="{{ home_url('/') }}" aria-label="{{ $siteName }}, home">
    @include('partials.wordmark', ['masked' => $mark])
  </a>
  <nav class="nav-bar__menu" aria-label="{{ __('Primary', 'sage') }}">
    <ul class="hover-dim">
      @foreach ($navigation as $item)
        <li><a href="{{ $item['url'] }}" @if ($item['current']) aria-current="page" @endif>{{ $item['title'] }}</a></li>
      @endforeach
    </ul>
  </nav>
  <button class="menu-btn" data-menu-close>
    <span class="burger" aria-hidden="true"><i></i><i></i><i></i></span>
    <span class="sr-only" data-label-menu>{{ __('Close menu', 'sage') }}</span>
    <span class="sr-only" data-label-search hidden>{{ __('Close search', 'sage') }}</span>
  </button>
  <a class="nav-search" href="{{ home_url('/?s=') }}" aria-label="{{ __('Search', 'sage') }}">
    <svg viewBox="0 0 30 30" fill="none" stroke="currentColor" stroke-width="4" aria-hidden="true"><circle cx="18" cy="12" r="9"/><path d="M11.5 18.5 3.5 26.5"/></svg>
  </a>

  <div class="search" data-search>
    <form class="search__form" role="search" method="get" action="{{ home_url('/') }}">
      <label class="sr-only" for="siteSearch">{{ __('Search', 'sage') }}</label>
      <input class="search__input" id="siteSearch" type="search" name="s" value="{{ $query }}" placeholder="{{ \App\setting('search_placeholder') }}" autocomplete="off" autocapitalize="off" spellcheck="false" enterkeyhint="search" maxlength="200">
      <button class="search__icon search__submit" type="submit">
        <svg viewBox="0 0 30 30" fill="none" stroke="currentColor" stroke-width="4" aria-hidden="true"><circle cx="18" cy="12" r="9"/><path d="M11.5 18.5 3.5 26.5"/></svg>
        <span class="sr-only">{{ __('Search', 'sage') }}</span>
      </button>
      <button class="search__icon search__close" type="button" data-search-close>
        <svg viewBox="0 0 30 30" fill="none" stroke="currentColor" stroke-width="4.5" aria-hidden="true"><path d="m10.5 9.5 15.4 15.4m0-15.4-15.4 15.4"/></svg>
        <span class="sr-only">{{ __('Close search', 'sage') }}</span>
      </button>
    </form>
    <p class="sr-only" role="status" data-search-status></p>
    @if ($query !== '')
      @include('partials.search-results', ['query' => $query])
    @endif
  </div>
</div>
