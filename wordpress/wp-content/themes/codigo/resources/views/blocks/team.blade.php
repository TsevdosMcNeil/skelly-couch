{{--
  Team — the members who worked on this project (app/Blocks/Team.php), in its own coloured band. The first row is
  active; components/team.js moves "active" to the hovered / focused row. Each row links to the member on the
  Practice page. Nothing on the page when there are none; a note in the editor.
--}}
@if ($members || $block->preview)
  <section {{ $attributes->class(['team', 'theme-'.$theme]) }} data-surface="{{ $surface }}" @unless ($block->preview) data-team @endunless>
    <h2 class="team__heading">
      <a class="plus-title-link" href="{{ $link['url'] }}" @if ($link['target']) target="{{ $link['target'] }}" rel="noopener" @endif>{{ $heading }}</a>
    </h2>

    @if ($members)
      <ul class="team__list">
        @foreach ($members as $i => $member)
          <li @class(['team__member', 'is-active' => $i === 0])>
            <a class="team__link" href="{{ $member['url'] }}">
              <span class="team__name">{{ $member['name'] }}</span>
              @if ($member['role'])
                <span class="team__role">{{ $member['role'] }}</span>
              @endif
            </a>
          </li>
        @endforeach
      </ul>
    @else
      <p class="team__empty">{{ __('No team members have this project yet. In Team (admin menu), add it to a member’s “Key projects”.', 'sage') }}</p>
    @endif
  </section>
@endif
