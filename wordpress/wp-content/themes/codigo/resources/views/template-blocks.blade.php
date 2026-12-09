{{--
  Template Name: Blocks only
  A page made only of its blocks, with no page title on top (e.g. the News page: Filter, News featured, News grid).
--}}
@extends('layouts.app')

@section('content')
  @while (have_posts())
    @php(the_post())
    <article @php(post_class('blocks-page'))>
      @php(the_content())
    </article>
  @endwhile
@endsection
