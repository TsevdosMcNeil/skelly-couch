{{--
  Awards — this project's awards by year (app/Blocks/Awards.php), in its own coloured band (Color panel; default
  blue, text white on dark colours). The heading links to the Practice page's awards.
  A table: the year heads its rows (rowspan), then
  award and result. Nothing on the page when there are none; a note in the editor.
--}}
@if ($years || $block->preview)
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
