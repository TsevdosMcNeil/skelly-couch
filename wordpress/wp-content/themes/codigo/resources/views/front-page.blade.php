{{--
  Homepage (the page set as "Your homepage" in Settings → Reading): everything is blocks in the page content
  (Cover "Home hero", Section, Statements, News carousel…), with no page title on top.
--}}
@extends('layouts.app')

@section('content')
  @while (have_posts())
    @php(the_post())
    <article @php(post_class('home-page'))>
      @php(the_content())
    </article>
  @endwhile
@endsection
