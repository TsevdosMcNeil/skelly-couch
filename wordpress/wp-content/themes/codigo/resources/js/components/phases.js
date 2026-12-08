/**
 * Building Phases: the list on the left switches the panel on the right (Figma: Listed Building Phasing).
 * Hover (mouse), focus (keyboard) or tap / click makes a phase active: "+" slides in front of it and its panel
 * crossfades in (300 ms, CSS). The first phase starts active; the last one hovered stays.
 * Without JS every panel is shown, one after another.
 */
export function initPhases(root) {
  const buttons = [...root.querySelectorAll('.phases__list button[data-phase]')];
  const panels = [...root.querySelectorAll('.phases__media .phase')];
  if (!buttons.length || !panels.length) return null;

  root.classList.add('is-ready');   // stacks the panels in one place (phases.pcss)

  let active = -1;
  function activate(i) {
    if (i === active || !panels[i]) return;
    active = i;
    buttons.forEach((b, j) => {
      b.parentElement.classList.toggle('is-active', j === i);
      b.setAttribute('aria-pressed', j === i ? 'true' : 'false');
    });
    panels.forEach((p, j) => {
      p.classList.toggle('is-active', j === i);
      p.toggleAttribute('inert', j !== i);   // hidden phases: no hover, no tabbing into their tags
    });
  }

  buttons.forEach((b) => {
    const i = Number(b.dataset.phase);
    b.addEventListener('pointerenter', (e) => { if (e.pointerType === 'mouse') activate(i); });
    b.addEventListener('focus', () => activate(i));
    b.addEventListener('click', () => activate(i));
  });

  activate(0);
  return { activate };
}
