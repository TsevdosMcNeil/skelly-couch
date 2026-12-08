{{--
  Building Phases — the list of phases (left) and one phase at a time (right).
  Hover / focus / tap on a phase: it becomes active ("+" slides in) and its panel crossfades in
  (resources/js/components/phases.js). Without JS, or in the editor, every phase is shown one after another.
  "Same image for every phase" (is-fixed-image): the first phase's image stays; only the tags change.
--}}
<section {{ $attributes->class(['phases', 'is-fixed-image' => $fixedImage]) }} @unless ($block->preview) data-phases @endunless>
  <div class="phases__panel">
    <h2 class="phases__heading lead">{{ $heading }}</h2>

    @if ($phases)
      <ol class="phases__list">
        @foreach ($phases as $i => $title)
          <li @class(['phases__item', 'is-active' => $i === 0])>
            <button type="button" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}" data-phase="{{ $i }}">
              <span class="phases__plus" aria-hidden="true">@include('partials.plus')</span>{{ $title }}
            </button>
          </li>
        @endforeach
      </ol>
    @elseif ($block->preview)
      <p class="phases__empty">{{ __('The list is made from the Phase blocks on the right (their titles).', 'sage') }}</p>
    @endif
  </div>

  <div class="phases__media">
    <InnerBlocks allowedBlocks="{{ wp_json_encode(['acf/phase']) }}" template="{{ $block->template }}" />
  </div>
</section>
