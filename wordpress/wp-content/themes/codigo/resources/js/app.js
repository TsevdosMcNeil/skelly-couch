/*
 * Vanilla components, one file each. Every component is a function (root element) → instance,
 * so each can become an Alpine component later without changing its behaviour.
 */

import { initMenu } from './components/menu.js';
import { initSearch } from './components/search.js';
import { initHeaderSurface } from './components/header-surface.js';
import { initHeaderMark } from './components/header-mark.js';
import { initChapterNav } from './components/chapter-nav.js';
import { initContents } from './components/contents.js';
import { initCarousel } from './components/carousel.js';
import { initCountUps } from './components/count-up.js';
import { initPhases } from './components/phases.js';
import { initAperture } from './components/aperture.js';
import { initComments } from './components/comments.js';
import { initReveal } from './components/reveal.js';
import { initNewsList } from './components/news-list.js';
import { initWorkIndex } from './components/work-index.js';
import { initTeam } from './components/team.js';
import { initAwards } from './components/awards.js';
import { initPeople } from './components/people.js';
import { initSiteMap } from './components/site-map.js';
import { initStatements } from './components/statements.js';
import { initAccordionLink } from './components/accordion-link.js';

const ready = (fn) => (document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', fn) : fn());

ready(() => {
  document.querySelectorAll('.reveal[data-reveal]').forEach(initReveal);   // first: the homepage intro starts at once
  initSearch(document.getElementById('navBar'), initMenu(document));   // after the menu: both listen to its icon
  initHeaderSurface(document.querySelector('[data-site-header]'));
  initHeaderMark(document.querySelector('[data-site-header]'));   // hidden scrolling down, back scrolling up
  document.querySelectorAll('[data-chapter-nav]').forEach(initChapterNav);
  document.querySelectorAll('.wp-block-gallery.is-style-carousel').forEach(initCarousel);
  document.querySelectorAll('.wp-block-query.is-news .wp-block-post-template').forEach((track) => {
    track.setAttribute('aria-label', 'News');
    initCarousel(track);
  });
  // Related: three or more cards scroll sideways (partials/related)
  document.querySelectorAll('[data-related-carousel]').forEach(initCarousel);
  initNewsList(document);   // News page: Filter and page numbers without reloads
  initWorkIndex(document);  // Work page: Index bar, Project grid and Project list without reloads
  initCountUps(document.querySelectorAll('.is-style-count-up'));
  document.querySelectorAll('[data-phases]').forEach(initPhases);
  document.querySelectorAll('[data-team]').forEach(initTeam);
  document.querySelectorAll('[data-awards]').forEach(initAwards);   // Practice awards: "+ See more"
  document.querySelectorAll('[data-people]').forEach(initPeople);   // Practice People grid: member panels
  document.querySelectorAll('[data-contents]').forEach(initContents); // before the aperture: it may add .figure__media
  document.querySelectorAll('[data-aperture]').forEach(initAperture);
  document.querySelectorAll('[data-comments]').forEach(initComments);
  document.querySelectorAll('[data-site-map]').forEach(initSiteMap);   // Map (Image block): buildings and their panels
  document.querySelectorAll('.is-statements').forEach(initStatements);   // homepage phrases: rise and fade
  initAccordionLink();   // /practice/#<accordion item>: scrolls there and opens it
});
