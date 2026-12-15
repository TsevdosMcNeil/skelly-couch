/**
 * People grid (Team block, style "Practice"; app/Blocks/Team.php, pcss/blocks/people.pcss; Figma People.mov).
 *
 * - A photo opens its member's panel; another photo switches to that member; ×, Esc or a click outside closes it.
 *   Opening grows the panel out of the photo's corner (.is-open, clip-path transition in CSS); closing shrinks it and
 *   hides it (`hidden`) once the transition ends. Focus moves to × on open and back to the photo on close.
 * - Direction: the panel needs two columns beside the photo and two rows from it, so it opens to the right from
 *   the first three columns (.is-right) and to the left from the last two (.is-left, George's pin), and upwards from
 *   the last row (.is-up). Phones: full width under the photo's row (--people-shift / --people-width).
 * - Fading: while a panel is open or a photo is hovered, the other photos fade (.is-dimmed on the block, .is-current
 *   on the open and the hovered member).
 * - Address: `?member=<slug>` (member links: App\people_url()) opens that member on arrival without the animation;
 *   opening / closing updates `?member=` with replaceState (no new history entries), keeping #people.
 */
const PHONE = window.matchMedia('(max-width: 820px)');

export function initPeople(root) {
  const grid = root.querySelector('.people__grid');
  const members = [...root.querySelectorAll('.people__member')];
  if (!grid || !members.length) return;

  let current = null;
  let hovered = null;

  const parts = (li) => ({
    button: li.querySelector('.people__photo'),
    panel: li.querySelector('.people__panel'),
  });

  const dim = () => {
    root.classList.toggle('is-dimmed', Boolean(current || hovered));
    members.forEach((li) => li.classList.toggle('is-current', li === current || li === hovered));
  };

  // Where the panel goes, from the photo's place in the grid (gaps included)
  const place = (li) => {
    const { panel } = parts(li);
    const cells = [...grid.children];
    const columns = getComputedStyle(grid).gridTemplateColumns.split(' ').length;
    const index = cells.indexOf(li);
    const column = index % columns;
    const row = Math.floor(index / columns);
    const lastRow = Math.floor((cells.length - 1) / columns);

    if (PHONE.matches) {
      panel.classList.remove('is-left', 'is-up');
      panel.style.setProperty('--people-shift', `${grid.offsetLeft - li.offsetLeft}px`);
      panel.style.setProperty('--people-width', `${grid.offsetWidth}px`);
      return;
    }
    panel.style.removeProperty('--people-shift');
    panel.style.removeProperty('--people-width');
    panel.classList.toggle('is-left', column > columns - 3);
    panel.classList.toggle('is-up', row === lastRow && row > 0);
  };

  const setAddress = (slug) => {
    const url = new URL(window.location.href);
    if (slug) url.searchParams.set('member', slug);
    else url.searchParams.delete('member');
    window.history.replaceState(window.history.state, '', url);
  };

  const close = (li, { focus = false } = {}) => {
    const { button, panel } = parts(li);
    panel.classList.remove('is-open');
    button.setAttribute('aria-expanded', 'false');
    li.classList.remove('is-open');
    const hide = () => {
      if (!panel.classList.contains('is-open')) panel.hidden = true;
    };
    if (panel.classList.contains('is-instant') || matchMedia('(prefers-reduced-motion: reduce)').matches) {
      hide();
    } else {
      // only the panel's own clip-path transition (links inside have colour transitions that bubble up)
      const done = (event) => {
        if (event && (event.target !== panel || event.propertyName !== 'clip-path')) return;
        panel.removeEventListener('transitionend', done);
        clearTimeout(timer);
        hide();
      };
      const timer = setTimeout(done, 700);   // in case no transition runs
      panel.addEventListener('transitionend', done);
    }
    if (focus) button.focus({ preventScroll: true });
    if (current === li) current = null;
    root.style.paddingBottom = '';
    dim();
  };

  const open = (li, { instant = false, focus = true } = {}) => {
    if (current && current !== li) {
      const { panel } = parts(current);
      panel.classList.add('is-instant');   // the previous one goes at once
      close(current);
      panel.hidden = true;
      requestAnimationFrame(() => panel.classList.remove('is-instant'));
    }
    const { button, panel } = parts(li);
    place(li);
    panel.classList.toggle('is-instant', instant);
    panel.hidden = false;
    void panel.offsetWidth;   // start from the closed clip
    panel.classList.add('is-open');
    li.classList.add('is-open');
    button.setAttribute('aria-expanded', 'true');
    current = li;
    dim();
    if (instant) requestAnimationFrame(() => panel.classList.remove('is-instant'));
    // Phones: room under the grid when the panel of the last row reaches below it
    root.style.paddingBottom = '';
    if (PHONE.matches) {
      const over = panel.getBoundingClientRect().bottom - root.getBoundingClientRect().bottom;
      if (over > 0) root.style.paddingBottom = `${over}px`;
    }
    if (focus) panel.querySelector('.people__close')?.focus({ preventScroll: true });
    setAddress(li.dataset.member);
  };

  members.forEach((li) => {
    const { button, panel } = parts(li);
    button.addEventListener('click', () => {
      if (current === li) {
        close(li);
        setAddress('');
      } else {
        open(li);
      }
    });
    button.addEventListener('pointerenter', () => { hovered = li; dim(); });
    button.addEventListener('pointerleave', () => { if (hovered === li) hovered = null; dim(); });
    panel.querySelector('.people__close')?.addEventListener('click', () => {
      close(li, { focus: true });
      setAddress('');
    });
  });

  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && current) {
      close(current, { focus: true });
      setAddress('');
    }
  });

  document.addEventListener('click', (event) => {
    if (current && !current.contains(event.target)) {
      close(current);
      setAddress('');
    }
  });

  window.addEventListener('resize', () => { if (current) place(current); });

  // ?member=<slug> → that member open on arrival
  const slug = new URLSearchParams(window.location.search).get('member');
  const chosen = slug && members.find((li) => li.dataset.member === slug);
  if (chosen) open(chosen, { instant: true, focus: false });
}
