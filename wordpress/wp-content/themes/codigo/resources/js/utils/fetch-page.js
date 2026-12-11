/**
 * Pages that change without reloading (News page: components/news-list.js; Work page: components/work-index.js):
 * fetch the page at another address of this site and return it as a document, so its regions can replace the ones
 * on screen. The server renders the same HTML either way, so there is only one template for each part.
 * Throws on a failed request (callers fall back to a normal page load) and on abort.
 */
export async function fetchPage(href, signal) {
  const response = await fetch(href, { signal, credentials: 'same-origin' });
  if (!response.ok) throw new Error(`HTTP ${response.status}`);
  return new DOMParser().parseFromString(await response.text(), 'text/html');
}
