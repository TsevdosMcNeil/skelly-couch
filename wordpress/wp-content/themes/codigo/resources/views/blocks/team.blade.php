{{--
  Team (app/Blocks/Team.php).
  Style "Project": the members who worked on this project, in its own coloured band. The first row is active;
  components/team.js moves "active" to the hovered / focused row. Each row links to the member in the Practice
  page's People grid. Nothing on the page when there are none; a note in the editor.
  Style "Practice": the People grid. Each member = a photo button and, after it, their panel (hidden until opened by
  components/people.js; the button controls it). "Leave a gap before" = an empty cell first.
--}}
@if ($layout === 'practice')
  @if ($members || $block->preview)
    <div {{ $attributes->class(['people', 'theme-'.$theme => $theme !== '']) }} @if ($surface) data-surface="{{ $surface }}" @endif @unless ($block->preview) data-people data-hover-delay="{{ $hoverDelay }}" @endunless>
      @if ($members)
        <ul class="people__grid">
          @foreach ($members as $member)
            @if ($member['gap'])
              <li class="people__gap" aria-hidden="true"></li>
            @endif
            <li class="people__member" data-member="{{ $member['slug'] }}">
              <button class="people__photo" type="button" aria-expanded="false" aria-controls="{{ $uid }}-{{ $member['slug'] }}">
                @if ($member['photo'])
                  {!! wp_get_attachment_image($member['photo'], 'medium_large', false, ['class' => 'people__img', 'alt' => '', 'loading' => 'lazy', 'sizes' => '(max-width: 820px) 50vw, 16vw']) !!}
                @endif
                <span class="sr-only">{{ $member['name'] }}@if ($member['role']), {{ $member['role'] }}@endif</span>
              </button>
              <div class="people__panel" id="{{ $uid }}-{{ $member['slug'] }}" role="region" aria-label="{{ $member['name'] }}" hidden>
                <div class="people__head">
                  <p class="people__name">{{ $member['name'] }}</p>
                  @if ($member['role'])
                    <p class="people__role">{{ $member['role'] }}</p>
                  @endif
                </div>
                <button class="people__close" type="button" aria-label="{{ __('Close', 'sage') }}"></button>
                @if ($member['about'] !== '')
                  <div class="people__row people__row--about">
                    <p class="people__label">{{ __('About', 'sage') }}</p>
                    <div class="people__about">{!! $member['about'] !!}</div>
                  </div>
                @endif
                @if ($member['projects'])
                  <div class="people__row people__row--projects">
                    <p class="people__label">{{ __('Key Projects', 'sage') }}</p>
                    <ul class="people__projects">
                      @foreach ($member['projects'] as $project)
                        <li><a class="more" href="{{ $project['url'] }}"><span>{{ $project['name'] }}</span></a></li>
                      @endforeach
                    </ul>
                  </div>
                @endif
              </div>
            </li>
          @endforeach
        </ul>
      @else
        <p class="people__empty">{{ __('No team members yet. Add them under Team in the admin menu.', 'sage') }}</p>
      @endif
    </div>
  @endif
@elseif ($members || $block->preview)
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
