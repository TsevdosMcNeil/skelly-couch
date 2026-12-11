/**
 * Team block (app/Blocks/Team.php): the hovered or focused row becomes the active one (black, "+" before its role)
 * and stays active after the pointer leaves, as the Contents list does. The first row starts active (in the markup).
 * Without JS the first row stays active and the rows are plain links.
 */
export function initTeam(root) {
  const rows = [...root.querySelectorAll('.team__member')];
  if (rows.length < 2) return;

  const activate = (row) => rows.forEach((r) => r.classList.toggle('is-active', r === row));

  rows.forEach((row) => {
    row.addEventListener('pointerenter', () => activate(row));
    row.querySelector('a')?.addEventListener('focus', () => activate(row));
  });
}
