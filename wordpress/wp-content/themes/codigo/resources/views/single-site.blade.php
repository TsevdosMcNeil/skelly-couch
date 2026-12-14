{{--
  Site page (0.9.0, /sites/<slug>/): everything is blocks, in the post content (its own blocks come later, Figma
  "Site Page"). Related is added by layouts/app when "Sites" is ticked in Codigo Theme settings → Related.
--}}
@extends('layouts.app')

@section('content')
  @while (have_posts())
    @php(the_post())
    <article @php(post_class('site'))>
      @php(the_content())
    </article>
  @endwhile
@endsection
