{{-- Phase — one panel of a Building Phases block (title in the list; any blocks inside). --}}
<div {{ $attributes->class(['phase']) }}>
  @if ($block->preview)
    <p class="phase__label">{{ $title }}</p>
  @else
    <h3 class="sr-only">{{ $title }}</h3>
  @endif
  <InnerBlocks template="{{ $block->template }}" />
</div>
