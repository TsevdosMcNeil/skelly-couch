{{--
  Awards (app/Blocks/Awards.php).
  Style "Project": this project's awards by year, in its own coloured band (Color panel; default blue, text white on
  dark colours). The heading links to the Practice page's awards. A table: the year heads its rows (rowspan), then
  award and result. Nothing on the page when there are none; a note in the editor.
  Style "Practice": every award, one group per year then the Archive; each group a list in three columns, the
  awards after the first $visible in a collapsed part that "+ See more" opens (components/awards.js; without JS
  everything shows and the button stays hidden).
--}}
@if ($layout === 'practice')
  @if ($groups || $block->preview)
    <div {{ $attributes->class(['awards', 'awards--practice', 'theme-'.$theme => $theme !== '']) }} @if ($surface) data-surface="{{ $surface }}" @endif @unless ($block->preview) data-awards @endunless>
      @forelse ($groups as $g => $group)
        @php($more = array_slice($group['items'], $visible))
        <div @class(['awards__group', 'awards__group--archive' => $group['archive']])>
          <h3 class="awards__year">{{ $group['label'] }}</h3>
          <div class="awards__lists">
            @foreach (array_filter([array_slice($group['items'], 0, $visible), $more]) as $part => $items)
              @if ($part === 1)
                <div class="awards__more" id="{{ $uid }}-more-{{ $g }}"><div class="awards__more-inner">
              @endif
              <ul class="awards__grid">
                @foreach ($items as $item)
                  <li class="awards__item">
                    <span class="awards__result">{{ $item['result'] }}</span>
                    <span class="awards__name">{{ $item['award'] }}</span>
                    @if ($item['project'] !== '')
                      @if ($item['url'] !== '')
                        <a class="awards__project" href="{{ $item['url'] }}">{{ $item['project'] }}</a>
                      @else
                        <span class="awards__project">{{ $item['project'] }}</span>
                      @endif
                    @endif
                  </li>
                @endforeach
              </ul>
              @if ($part === 1)
                </div></div>
              @endif
            @endforeach
            @if ($more)
              <button class="awards__see more" type="button" aria-expanded="false" aria-controls="{{ $uid }}-more-{{ $g }}" hidden>
                <span>{{ __('See more', 'sage') }}</span>
              </button>
            @endif
          </div>
        </div>
      @empty
        <p class="awards__empty">{{ __('No awards yet. Add them under Awards in the admin menu.', 'sage') }}</p>
      @endforelse
    </div>
  @endif
@elseif ($years || $block->preview)
  <section {{ $attributes->class(['awards', 'theme-'.$theme]) }} data-surface="{{ $surface }}">
    <h2 class="awards__heading">
      <a class="plus-title-link" href="{{ $link['url'] }}" @if ($link['target']) target="{{ $link['target'] }}" rel="noopener" @endif>{{ $heading }}</a>
    </h2>

    @if ($years)
      <table class="awards__table">
        <colgroup><col class="awards__col-year"><col class="awards__col-award"><col></colgroup>
        <thead class="sr-only">
          <tr><th scope="col">{{ __('Year', 'sage') }}</th><th scope="col">{{ __('Award', 'sage') }}</th><th scope="col">{{ __('Result', 'sage') }}</th></tr>
        </thead>
        @foreach ($years as $year => $items)
          <tbody>
            @foreach ($items as $i => $item)
              <tr>
                @if ($i === 0)
                  <th scope="rowgroup" rowspan="{{ count($items) }}" class="awards__year">{{ $year }}</th>
                @endif
                <td class="awards__award">{{ $item['award'] }}</td>
                <td class="awards__result">{{ $item['result'] }}</td>
              </tr>
            @endforeach
          </tbody>
        @endforeach
      </table>
    @else
      <p class="awards__empty">{{ __('No awards are linked to this project yet. Add them under Awards in the admin menu (choose this project in “Project”).', 'sage') }}</p>
    @endif
  </section>
@endif
