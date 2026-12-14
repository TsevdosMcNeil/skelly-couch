/**
 * Awards block, style "Practice" (app/Blocks/Awards.php): "+ See more" reveals the rest of a year's awards (George:
 * "See more reveals all the rest of the awards won that year"). The script collapses the extra part (.is-ready on the
 * block), shows the buttons, and on a click opens that group (.is-open: the part's height animates, awards.pcss),
 * hides the button and moves the focus to the first revealed award, so keyboard users continue from there.
 * Without JS every award shows and the buttons stay hidden.
 */
export function initAwards(root) {
  const buttons = [...root.querySelectorAll('.awards__see')];
  if (!buttons.length) return;

  root.classList.add('is-ready');

  buttons.forEach((button) => {
    const group = button.closest('.awards__group');
    const more = document.getElementById(button.getAttribute('aria-controls'));
    if (!group || !more) return;

    more.inert = true;
    button.hidden = false;

    button.addEventListener('click', () => {
      group.classList.add('is-open');
      more.inert = false;
      button.setAttribute('aria-expanded', 'true');
      button.hidden = true;
      const first = more.querySelector('.awards__item');
      if (first) {
        first.tabIndex = -1;
        first.focus({ preventScroll: true });
      }
    });
  });
}
