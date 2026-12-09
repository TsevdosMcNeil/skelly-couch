{{--
  News post: everything is blocks (Post header, Section, Images…), in the post content, like the Project page.
  No comments. The Related cards come after it (layouts/app, partials/related).
--}}
@extends('layouts.app')

@section('content')
  @while (have_posts())
    @php(the_post())
    <article @php(post_class('news-post'))>
      @php(the_content())
    </article>
  @endwhile
@endsection
