{{--
  Career page (0.11.0, /careers/<slug>/): everything is blocks, in the post content (Project Hero "Title left", a
  white Section, the "How to apply" synced pattern, "+ Back to Practice"; app/careers.php). Related is added by
  layouts/app only if "Careers" is ticked in Codigo Theme settings → Related (not by default: Figma has none).
--}}
@extends('layouts.app')

@section('content')
  @while (have_posts())
    @php(the_post())
    <article @php(post_class('career'))>
      @php(the_content())
    </article>
  @endwhile
@endsection
