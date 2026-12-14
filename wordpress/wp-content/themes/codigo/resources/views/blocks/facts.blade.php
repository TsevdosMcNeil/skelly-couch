{{--
  Facts — the project's or site's facts as the "Facts" table (app/Blocks/Facts.php, rows from App\facts_rows()).
  Labels and values are plain field text (escaped by {{ }}).
--}}
@if ($rows)
  <figure {{ $attributes->class(['wp-block-table', 'is-style-facts']) }}>
    <table>
      <tbody>
        @foreach ($rows as $row)
          <tr>
            <td>{{ $row['label'] }}</td>
            <td>{{ $row['value'] }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </figure>
@elseif ($block->preview)
  <p class="facts__empty">{{ sprintf(__('Facts: fill in “%s” under the content (and tick “Show in Facts”).', 'sage'), $box) }}</p>
@endif
