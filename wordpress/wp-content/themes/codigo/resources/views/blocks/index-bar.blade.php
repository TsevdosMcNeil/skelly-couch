{{--
  Index bar — View · Sort · Filter for the Work page (app/Blocks/IndexBar.php, menus from App\work_menus()).
  Each word is a button that opens the lists (hovering a word opens them too: components/work-index.js); each choice
  is a link to the Work page with that state in the address. .index-bar__menus is the area that keeps them open.
  The Filter's fourth column holds "Clear" and one list of sub-sectors per sector (data-sector): the chosen sector's
  shows (is-shown); hovering a sector shows its own instead (components/work-index.js). In the editor the lists are
  always open and the bar doesn't stick.
--}}
@php($chosenSector = collect($menus)->firstWhere('key', 'sub')['chosen'] ?? '')
<nav {{ $attributes->class(['index-bar', 'is-preview' => $block->preview, 'has-sector' => $chosenSector !== '']) }} data-surface="light" aria-label="{{ __('Projects: view, sort and filter', 'sage') }}" @unless ($block->preview) data-index-bar @endunless>
  <div class="index-bar__menus">
  @foreach ($menus as $menu)
    <div class="index-bar__menu index-bar__menu--{{ $menu['key'] }}">
      @if ($menu['key'] === 'sub')
        <p class="index-bar__head"><a class="index-bar__clear" href="{{ $menu['clear'] }}" data-work-link>{{ $menu['label'] }}</a></p>
      @else
        <p class="index-bar__head"><button class="index-bar__label" type="button" aria-expanded="{{ $block->preview ? 'true' : 'false' }}">{{ $menu['label'] }}</button></p>
      @endif

      <div class="index-bar__drop">
        <div class="index-bar__clip">
          @if ($menu['key'] === 'sub')
            @foreach ($menu['groups'] as $sector => $items)
              <ul @class(['index-bar__list', 'index-bar__sublist', 'has-choice', 'is-shown' => $sector === $menu['chosen']]) data-sector="{{ $sector }}">
                @foreach ($items as $item)
                  <li @class(['is-current' => $item['current']])>
                    <a href="{{ $item['url'] }}" data-work-link @if ($item['current']) aria-current="true" @endif>{{ $item['label'] }}@if ($item['current'])<span class="sr-only"> {{ __('(chosen, click to remove)', 'sage') }}</span>@endif</a>
                  </li>
                @endforeach
              </ul>
            @endforeach
          @elseif ($menu['items'])
            <ul @class(['index-bar__list', 'has-choice' => $menu['has_choice']])>
              @foreach ($menu['items'] as $item)
                <li @class(['is-current' => $item['current'], 'has-subs' => ! empty($item['has_subs'])]) @if (! empty($item['slug'])) data-sector="{{ $item['slug'] }}" @endif>
                  <a href="{{ $item['url'] }}" data-work-link @if (! empty($item['view'])) data-work-view @endif @if ($item['current']) aria-current="true" @endif>{{ $item['label'] }}@if ($item['current'] && $menu['key'] !== 'view' && $menu['key'] !== 'sort')<span class="sr-only"> {{ __('(chosen, click to remove)', 'sage') }}</span>@endif</a>
                </li>
              @endforeach
            </ul>
          @elseif ($menu['key'] === 'filter' && $block->preview)
            <p class="index-bar__empty">{{ __('No sectors yet: add them in Projects → Sectors and tick them on the projects.', 'sage') }}</p>
          @endif
        </div>
      </div>
    </div>
  @endforeach
  </div>
</nav>
