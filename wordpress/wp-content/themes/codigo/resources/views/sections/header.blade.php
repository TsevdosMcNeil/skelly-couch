{{--
  Fixed header: S+C mark + menu icon, and the menu bar. Used on every page (layouts/app).
  $mark = false on pages that print the mark in their own hero (it scrolls away with it), e.g. projects.

  Homepage: the mark is here too, but a Cover with the "Home hero" style sits above the header (data-covers-header),
  prints its own wordmark + menu icon and scrolls away; the blue section under it then reveals the fixed mark.

  Menu logo animation (George's Lottie, rebuilt in CSS): while the menu is open the mark sits above the menu bar and
  its + and C slide into place, so S+C becomes the S, + and C of the wordmark (pcss/layout/menu.pcss). The menu's
  wordmark has those three shapes cut out (partials/wordmark, masked) only when the mark is there to fill them.
--}}
@php($mark = $mark ?? true)

<header class="site-header" data-site-header>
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

<nav class="nav-bar" id="navBar" aria-label="{{ __('Primary', 'sage') }}">
  <a class="logo" href="{{ home_url('/') }}" aria-label="{{ $siteName }}, home">
    @include('partials.wordmark', ['masked' => $mark])
  </a>
  <ul class="hover-dim">
    @foreach ($navigation as $item)
      <li><a href="{{ $item['url'] }}" @if ($item['current']) aria-current="page" @endif>{{ $item['title'] }}</a></li>
    @endforeach
  </ul>
  <button class="menu-btn" data-menu-close>
    <span class="burger" aria-hidden="true"><i></i><i></i><i></i></span>
    <span class="sr-only">{{ __('Close menu', 'sage') }}</span>
  </button>
  <a class="nav-search" href="{{ home_url('/?s=') }}" aria-label="{{ __('Search', 'sage') }}">
    <svg viewBox="0 0 30 30" fill="none" stroke="currentColor" stroke-width="4" aria-hidden="true"><circle cx="18" cy="12" r="9"/><path d="M11.5 18.5 3.5 26.5"/></svg>
  </a>
</nav>
