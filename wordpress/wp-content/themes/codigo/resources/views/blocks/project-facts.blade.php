{{--
  Project facts — the project's details as the "Facts" table (app/Blocks/ProjectFacts.php).
  Values are plain field text (escaped by {{ }}).
--}}
@if ($rows)
  <figure {{ $attributes->class(['wp-block-table', 'is-style-facts', 'project-facts']) }}>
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
  <p class="project-facts__empty">{{ __('Project facts: fill in “Project details” in the sidebar (Architect, Client, Completion Date, Value, Area).', 'sage') }}</p>
@endif
