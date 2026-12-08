{{--
  Extra layers inside an Image block's .figure__media (see app/blocks.php, render_block_core/image):
  the aperture (second image, "ghost" copy of the picture, "+" button) and the comment "+" markers.
--}}
@if ($aperture)
  <div class="aperture__layer" aria-hidden="true">
    {!! wp_get_attachment_image((int) $aperture['id'], $size, false, ['class' => 'aperture__img', 'sizes' => $sizes, 'loading' => 'lazy', 'alt' => '']) !!}
  </div>
  @if ($image)
    <div class="aperture__ghost" aria-hidden="true">
      {!! wp_get_attachment_image($image, $size, false, ['class' => 'aperture__img', 'sizes' => $sizes, 'loading' => 'lazy', 'alt' => '']) !!}
    </div>
  @endif
  <button class="aperture__plus" type="button" aria-expanded="false" @if ($plusStyle = \App\aperture_plus_style($aperture)) style="{{ $plusStyle }}" @endif>
    @include('partials.plus')
    <span class="sr-only">{{ get_post_meta((int) $aperture['id'], '_wp_attachment_image_alt', true) ?: __('Show the other view', 'sage') }}</span>
  </button>
@endif

@foreach ($comments as $n => $comment)
  @php
    $style = in_array($comment['style'] ?? '', ['grow', 'tag', 'panel'], true) ? $comment['style'] : 'magnify';
    $photo = in_array($style, ['tag', 'panel'], true) ? (int) ($comment['photo']['id'] ?? 0) : 0;
    $side = in_array($comment['textSide'] ?? '', ['left', 'above', 'below'], true) ? $comment['textSide'] : 'right';
    $anchor = in_array($comment['anchor'] ?? '', ['top-left', 'top-right', 'bottom-left', 'bottom-right'], true) ? $comment['anchor'] : 'top-right';
    $noteId = "{$uid}-note-{$n}";
  @endphp
  <span @class(['comment', "comment--{$style}", "comment--{$anchor}", 'has-photo' => $photo, "comment--text-{$side}" => $style === 'panel']) style="{{ \App\comment_style($comment) }}">
    <span class="comment__box">
      @if (in_array($style, ['magnify', 'panel'], true))
        {{-- Magnified square of the picture (comments.js); a panel's photo opens over it --}}
        <span class="comment__zoom" aria-hidden="true"></span>
      @endif
      @if ($photo && $style === 'panel')
        {{-- Panel: the image square (the text square sits beside it, see comment.pcss) --}}
        <span class="comment__photo">
          {!! wp_get_attachment_image($photo, 'large', false, ['sizes' => '(min-width: 821px) 21vw, 60vw', 'loading' => 'lazy', 'alt' => '']) !!}
        </span>
      @endif
      <span class="comment__text" id="{{ $noteId }}" @if ($style !== 'tag') role="tooltip" @endif><span class="comment__words">{{ $comment['text'] }}</span></span>
      @if ($photo && $style === 'tag')
        {{-- Tag photo: grows out beside the label while the tag is open --}}
        <span class="comment__photo">
          {!! wp_get_attachment_image($photo, 'medium_large', false, ['sizes' => '(min-width: 821px) 9.4vw, 140px', 'loading' => 'lazy', 'alt' => '']) !!}
        </span>
      @endif
    </span>
    <button class="comment__plus" type="button" aria-describedby="{{ $noteId }}">
      @include('partials.plus')
      <span class="sr-only">{{ __('Note', 'sage') }}</span>
    </button>
  </span>
@endforeach
