{{--
  /?s=…: the page behind the menu bar, which is open on its results here (sections/header, app/search.php).
  components/search.js: closing the search on this page goes to the homepage.
--}}
@extends('layouts.app')

@section('content')
  <div class="search-page" data-search-page data-surface="dark">
    <h1 class="sr-only">{{ __('Search', 'sage') }}</h1>
  </div>
@endsection
