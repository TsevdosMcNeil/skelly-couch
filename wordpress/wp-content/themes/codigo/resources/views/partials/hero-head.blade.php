{{--
  Homepage hero (Cover style "Home hero"): the blue wordmark and the menu icon, printed on the image so they
  scroll away with it. The fixed header (sections/header) waits underneath. Printed by app/blocks.php.
--}}
<div class="hero-head">
  <a class="logo" href="{{ home_url('/') }}" aria-label="{{ get_bloginfo('name', 'display') }}, home">
    @include('partials.wordmark')
  </a>
  <button class="menu-btn" type="button" data-menu-toggle aria-expanded="false" aria-controls="navBar">
    <span class="burger" aria-hidden="true"><i></i><i></i><i></i></span>
    <span class="sr-only">{{ __('Open menu', 'sage') }}</span>
  </button>
</div>
