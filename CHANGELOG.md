
# Change Log

All notable changes to this project will be documented in this file.
 
The format is based on [Keep a Changelog](http://keepachangelog.com/)
and this project adheres to [Semantic Versioning](http://semver.org/).

---

## [0.15.6] - 2026-12-29

### Changed
- Deploy: the example health check no longer asks for /homepage-prototype/ (removed in 0.14.3).
- Deploy guide: `--skip-build` (deploy without compiling the assets) next to `--skip-code`, and the manual steps include
  our OpenAsset plugin.

## [0.15.5] - 2026-12-29

### Added
- S+C OpenAsset → New: projects and people in OpenAsset without a page. "Create draft" makes it, linked and filled; a new
  project gets the "Project layout" with OpenAsset's texts, quotes and photos in place. Pages with the same name are
  linked instead. Drafts can also be created after each sync (off at first).
- S+C OpenAsset → Log: what was changed on the website with OpenAsset's data, and when.

## [0.15.4] - 2026-12-29

### Added
- OpenAsset: linked team members are filled after every sync with their role, About text, photo and projects, with their
  role on each project.
- S+C OpenAsset → Roles: which roles show on the website. All of them at first.

### Changed
- Team members' "Key projects" is a row per project: project, role or roles on it, and "Show in the person's panel". The
  projects already chosen are kept.
- The Team block shows each person's role on the project, or their job title when they have none.

## [0.15.3] - 2026-12-29

### Added
- OpenAsset: the featured image of linked projects follows OpenAsset's hero image, unless an editor changes it.
- S+C OpenAsset → Photos: photos used in pages that have a newer version in OpenAsset, with Replace and Replace all; and
  those OpenAsset no longer sends.
- A warning in the CMS when the official OpenAsset plugin is active but its setup isn't finished.

### Changed
- Our OpenAsset pages (Report, Photos, Sectors) are in their own menu, S+C OpenAsset (were in Tools).
- Photos kept from a sync that nobody uses are deleted after 30 days.

## [0.15.2] - 2026-12-29

### Added
- OpenAsset: linked projects are filled after every sync with their Subtitle, Architect, Client, Completion Date, Value,
  Area, Location, Sectors, Collaborator and Awards. A field changed by an editor is left alone.
- Tools → OpenAsset sectors: which sector of the website each OpenAsset keyword is.
- OpenAsset report: what the next update will change, and "Update now". Also `wp sc-openasset update [--dry-run]`.
- A warning in the CMS when our plugin is active and the official OpenAsset plugin isn't.

## [0.15.1] - 2026-12-29

### Added
- Plugin "Skelly + Couch – OpenAsset" (wp-content/plugins/skelly-couch-openasset), to use what the official OpenAsset
  plugin downloads. This first version fills in no content:
  - a sync can't delete a photo from OpenAsset that is used anywhere on the website;
  - the official plugin's own projects and people have no public pages, and its styles and scripts aren't loaded;
  - an "OpenAsset" box in the project and team editors links each one to its OpenAsset record;
  - Tools → OpenAsset report (also `wp sc-openasset report`) lists what is linked, what is new, the photos kept and the
    settings to check. It changes nothing.

## [0.15.0] - 2026-12-29

### Added
- New projects can start with a complete layout. Codigo Theme settings → Projects → "Layout of new projects" picks a
  pattern (Appearance → Patterns); every new project gets its own copy of it. Without one, new projects start as before.
  Projects that already exist don't change.
- A new project made with a layout shows its featured image as the hero.
- Project Hero, Facts, Awards and Team can be used in patterns.

### Changed
- Paragraphs and Headings with a prompt that nobody has filled in yet, and the Quotes and Stats made of them, print
  nothing on the page.

## [0.14.3] - 2026-12-24

### Removed
- The homepage prototype (/homepage-prototype/): its page, its route and its view. The real homepage replaces it; the
  prototype stays in git history. The address now shows "page not found" (rewrite rules are refreshed once by
  themselves). Its images in wp-content/uploads/prototype/ aren't in git: delete that folder by hand on each site.

## [0.14.2] - 2026-12-24

### Fixed
- Editor: the Align menu offers "Wide width" and "Full width" again (for Images, Embeds, Videos and every block that
  has them, also inside Sections and Chapters). It only listed left / center / right, so an image couldn't be set to
  Full width (Rhodes House (Simplified): the courtyard photo under "+ Impact" was stuck on Wide, between the page
  margins). The page's look doesn't change; WordPress shows "Max 100% wide" under "Wide width" in that menu.

## [0.14.1] - 2026-12-24

### Fixed
- News grid: from page 2, "1" did nothing. WordPress writes page links relative to the page ("?cst"); with `cst`
  taken out (0.14.0) page 1's link was empty, so it pointed at the page being viewed. It now links to the page's own
  address (/news/), and keeps a filter when there is one (/news/?category=awards).

## [0.14.0] - 2026-12-24

### Fixed
- News page, "News featured": the rows line up as in Figma. Every row has its edge at 950: odd rows image 0–950 and
  text from 970; even rows text from 158 (18 from the top) and image 950–1920 (it started at 970, 20 out of line with
  the image above, and the text at 180). The slate is now behind the rows, so a faded row (40%) fades over slate as
  in Figma instead of turning light grey.
- Page numbers (News grid): no more `?cst` in the address. WordPress adds an empty `cst` argument to page-number
  links of Query Loops with their own query; it is taken out of the links, so page 1 goes back to /news/ (keeping
  any filter, e.g. /news/?category=awards).

## [0.13.2] - 2026-12-23

### Added
- Map: "Zoom" setting. With a base map taller than the block, it keeps the size of the map and leaves the rest of the
  picture as room to slide.

### Changed
- Map: the map also slides up or down when a panel doesn't fit, so the panel always starts at the "+". Only if the
  picture has no room for that, the panel moves instead, as before.

## [0.13.1] - 2026-12-23

### Changed
- Map: when a panel closes, its "+" turns back with the panel and then fades out (it disappeared before the turn could
  be seen).

## [0.13.0] - 2026-12-23

### Added
- **Map** (Site page): an Image block with the site's buildings on top. Hovering a building fades the others and shows a
  "+"; a click opens a panel with its photo, title, text and "+ Find out more", while the map slides to make room.
  Phones: the panel opens under the map.
- Buildings are separate items in the block's sidebar, so new ones can be added later without touching the others. Each
  one has a shape, drawn on the map by clicking its corners or taken from an SVG file (only the outline is kept; the
  file isn't uploaded), and a project. Projects of the site that aren't on the map yet are listed there.
- A building whose project isn't published stays hidden until it is. Buildings without a project page can have their own
  title, text and photo, and any building can be hidden without deleting it.
- Any Image can be turned into a Map, and back, with "Use this image as a map".
- Search: the titles and texts written on a Map's buildings can be found.

## [0.12.3] - 2026-12-22

### Added
- Statements (homepage panels): **Panel link** in the sidebar of each panel. The photo and the phrase link to any page or
  address; when the page has an Accordion, one of its items can be chosen. The project link keeps its own link.
- Links to one Accordion item (`/practice/#united-in-curiosity`): the page scrolls down to the Accordion and opens it.

### Changed
- Statements: each phrase moves up one line while it fades in, and fades out when the next panel comes (George's
  explainer video in the Figma: both effects together). It still rides up with its image and pins under the opening
  line.

## [0.12.2] - 2026-12-22

### Changed
- The S+C mark hides while scrolling down and drops in from the top when scrolling up, on every page but the homepage
  (George's "Menu Visual" video in the Figma). The chapter bar at the top grows from 78 to 126 to hold it, over the
  page, so nothing moves. Project, site, career and news pages now use the header's mark instead of printing their own.
- The mark takes its own colour from what is under it (it followed the menu icon's).
- Chapter menu: the spacing of the Figma (one item every 37, the first centred at 190, the panel 462 tall), items at
  40%, and the "+" becomes a "−" instead of turning into a "×".

### Fixed
- Chapter menu: it could open under the next chapter when its own chapter was about to end.
- Chapter bar on phones: the "+" was under the menu icon.
- Blue and slate chapters: the menu icon (and the mark) turn black while the bar is plaster (hovered or open).

## [0.12.1] - 2026-12-22

### Added
- Codigo Theme settings → Search → **Placeholder**: the faded words in the search line ("Search..." by default).

### Changed
- Codigo Theme settings: the Facts labels boxes, always visible until now, are in two new tabs, **Projects** and
  **Sites**. Labels already saved are kept.

## [0.12.0] - 2026-12-22

### Added
- **Site search** (Figma "Search"), in the menu bar on every page. The search icon grows the bar and shows the search
  line; results come while typing (from 3 letters, or at once with Enter) and fill the screen: what each one is, its
  title, and its image while the mouse is over it. "Clear" empties the search and keeps it open; the × and the menu
  icon (a chevron there) close it and leave the menu; Esc goes one step back. Coming back from a result reopens the
  search. `/?s=…` is a page of its own that can be shared and works without JavaScript.
- What is searched: the text visitors can read (not the block code), plus subtitles, project and site facts, sectors,
  collaborators, news categories and a project's awards. Pages made of chapters (Practice, Services) list the matching
  chapters; team members open their panel in the People grid.
- **Codigo Theme settings → Search**: what can be found, "Include team members", which results show their image (all
  by default), and the "No results" text.

### Changed
- Menu bar: the links start at 970 and the search icon is 45 wide, as in the Figma (they were at 960 and 40).

### Removed
- `partials/content-search` (Sage's default search results).

## [0.11.1] - 2026-12-15

### Added
- **Project Hero → "Hero image"**: choose an image (as before; leave it empty for no image) or use the post's
  **featured image**. Careers use the featured image by default, so a career's photo is set once: the header and its
  Practice panel both show it. Projects and sites keep "Choose an image"; existing heroes are unchanged.

## [0.11.0] - 2026-12-15

### Added
- **Careers** (post type `career`, admin "Careers"): one page each at `/careers/<slug>/`, built with blocks, ordered
  by dragging in the list. `/careers/` goes to the Practice page's Careers chapter. Rewrite rules are rebuilt once
  automatically. New careers start with the page's layout already in place.
- **Project Hero, style "Title left"** (careers, Figma "Careers — Apprentice / Engineering"): a white band 250 tall
  with the title at 180 and the intro (Subtitle) at 970, then the photo cropped to 1920 × 830. Project Hero is now
  available on careers.
- **Career panels** (Query Loop variation, Practice page): one full-width photo panel per career (640 tall at 1920,
  photo darkened), with its title, its intro and "+ Find out more", which slides right while the "+" fades in. The
  intro and photo come from the career's header, so they are written once. The featured image replaces the photo if
  one is set. The chapter ends with the last panel.
- **Application email**: Codigo Theme settings → Careers sets the default, and each career can set its own in its
  "Applications" box. Any link to `#career-email` (the "How to apply" pattern has one) becomes a `mailto:` link to it.
  With no address set, the words stay without a link.
- **List style "Dots"**: round bullets, as in the careers pages.

### Changed
- Headings at Large Body in a Section / Chapter are 770 wide, like paragraphs at that size.
- A subheading after text in a Grid split column has two blank lines above it.

## [0.10.7] - 2026-12-15

### Changed
- **People grid**: a member's photo now zooms a little on hover (1.03 over .6s), like the project, news and related
  cards. The open member's photo stays zoomed while its panel is open.

## [0.10.6] - 2026-12-15

### Fixed
- **People grid address**: reloading the page with a panel open showed the team member's bare single page
  (`/practice/?member=mark-skelly`). WordPress read `?member=` as a request for that member, and the address had no
  `#people`. Opening a panel now writes `/practice/?member=<slug>#people`, so a reload lands on the People section
  with that panel open.
- `/practice/#people?member=<slug>` (the query typed after the hash) now opens that member and scrolls to the People
  section. The address is then rewritten as `/practice/?member=<slug>#people`.

### Changed
- **Team members no longer have pages of their own.** The post type isn't public: no `/people/<slug>/` addresses and
  no single page. They're still edited under Team in the admin and shown in the People grid and the projects' Team
  lists. The old rewrite rules are rebuilt once automatically.

## [0.10.5] - 2026-12-15

### Added
- **Codigo Theme settings → People → Hover delay**: how many seconds the mouse has to stay on a person's photo in the
  People grid before their panel opens. Default: 3.

### Changed
- **People grid**:
  - A panel opens only when the mouse stays on a photo for the Hover delay (was 120 ms). Leaving the photo earlier
    cancels it.
  - While a panel is open, staying on another person's photo for the same time closes the open panel and opens that
    person's.
  - × (or Esc) still closes a panel. Clicking or tapping a photo still opens it at once.

## [0.10.4] - 2026-12-15

### Changed
- **People grid**:
  - A member's panel now opens on hover, after a short pause so that moving across the grid doesn't open panels.
    Nothing opens on hover while a panel is open.
  - Only × closes it (Esc too, for keyboard users); a click outside no longer does.
  - Clicking, tapping or pressing Enter on a photo still opens it (touch, keyboard), and switches to that member
    when another panel is open.
  - Right after × closes a panel, the photo under the mouse only opens once the mouse moves away from where × was.
- **Team member editor** (easier editing):
  - The name (title) is large, and the title and About text sit in a centred column instead of against the left
    edge.
  - **Key projects** has moved from the sidebar to its own box under the content (the editor's "Meta Boxes" pane),
    where the list has room. Saved key projects are kept.
- **Team list** (Team in the admin menu): a **Photo** column shows each member's featured image.

## [0.10.3] - 2026-12-15

### Added
- **Team** block, style **Practice**: the People grid (Figma: Practice, People; People.mov). It can now be placed on
  pages too (on a page it always uses this layout), and has no band or heading of its own: it sits in the People
  chapter.
  - **Grid:** every published team member as a square photo, in the order dragged in the Team list. Five columns
    of 297 at 1920, 20 apart, from the page margin. Phones: two columns.
  - **Panel:** clicking a photo opens a blue panel beside it, over the next two columns and two rows. It shows the
    name, the role, a ×, **About** (the member's text) and **Key Projects** (links to the projects). It opens to the
    right from the first three columns, to the left from the last two, and upwards from the last row. Phones: full
    width under the photo.
  - **Motion:** the panel grows out of the photo's corner in 0.38s and shrinks back when closed (×, Esc, or a click
    outside).
  - **Fading:** while a panel is open or a photo is hovered, the other photos fade.
  - **Address:** `/practice/?member=<slug>#people` opens that member on arrival. Opening and closing a panel updates
    the address.
- **Team member** field **"Leave a gap before"**: an empty square before this person in the People grid, as in the
  Figma.

### Changed
- **Team members' links now go to the People grid**: `/practice/?member=<slug>#people`. This covers the Team rows on
  projects and the editor's "View" link. The old member pages (`/people/<slug>/`) redirect there. The Team heading's
  default link is `/practice/#people` (was `#team`).

## [0.10.2] - 2026-12-15

### Fixed
- **Accordion**: a closing panel's text no longer jumps left while it collapses (Pablo's accordionItem.mov). The
  cause was WordPress's own `.wp-block-accordion-panel[hidden] { padding: 0 !important }`, which removed the indent
  of "Icon in the column" (and of every accordion on phones) as soon as a panel started closing. The indent now keeps
  its padding until the panel has closed.

## [0.10.1] - 2026-12-15

### Changed
- **Accordion "Icon in the column"** (Practice, Core Principles) now matches the Figma prototype
  (CorePrinciplesAccordionFigma.mov, measured against the frontend recording):
  - closed titles are 58 apart at 1920 (were 51);
  - the panel's first line is 30 under its title row (was 62);
  - paragraphs in a panel have one empty line between them (they ran together);
  - the project link sits 46 under the text (it was right under the last line);
  - there are 32 under the panel (were 27);
  - panels open and close in 0.68s on the same curve (were 0.45s).
  The default Accordion (Rhodes House) is unchanged.

### Added
- **Paragraph** style **Narrow** (Figma: Practice, Core Principles intro): keeps a paragraph 613 wide at 1920, the
  width of the "Page top" text, instead of the 770 of the right half. Full width on phones.

## [0.10.0] - 2026-12-14

### Added
- **Awards** block, style **Practice** (Figma: Practice, "Selected Awards"). It shows every award, not just one
  project's, and can now be placed on pages too (on a page it always uses this layout). It has no band or heading
  of its own: put it in a Chapter, which gives the title and colours. Each year, newest first, has the year on the
  left and the awards in three columns. Each award shows its Result, the Award and the Project. The project is
  faded and links to the project's page (only the first one, when an award is linked to two versions of a project);
  "Project name" is shown when there is no page. The first 12 awards of each year show, and **"+ See more"**
  reveals the rest of that year. The number can be changed in the new field "Shown per year". After the years
  comes **Archive**: the awards with the Archive tick, in the same layout.
- **Gallery** style **Logos** (Figma: Practice, Collaborators and Certifications): logo images in a grid of cells
  up to 297 wide at 1920. The gallery's Columns setting sets how many are in a row (default 3). Logos are never
  cropped. Logo files should share one canvas (e.g. 600 × 340, transparent) so they line up.
- **Gallery "Carousel" → "Start at the right half"** toggle (sidebar, shown while the Carousel style is chosen;
  Figma: Practice, Social Impact). The slides start at 970 instead of the page margin, and three columns make
  297-wide slides.
- **Accordion** style **"Icon in the column"** (Figma: Practice, Core Principles; CorePrinciplesAccordion.mov).
  The "+" / "−" sits on the column's edge, under the chapter title, and the titles and panel text start after it.
  The behaviour is the same as the default style (turn on Auto-close).

### Changed
- **Columns "Grid split"**: Body text in the right column now keeps the text column's width (460 at 1920), as
  elsewhere. Large Body and bigger text still fill the column.

## [0.9.6] - 2026-12-14

### Changed
- **Site projects** block: the "Choose posts" panel is gone, since the projects come from "Projects on this site".
  In its place there is a **Sort** panel with the Work page's orders: Newest–Oldest (the default), Oldest–Newest,
  A–Z, Z–A and Featured (the order dragged in the Projects list). The page and the editor preview follow it.

### Fixed
- Site projects kept the dragged Projects order (the ordering plugin) instead of their own order. They now always
  follow the chosen Sort.

## [0.9.5] - 2026-12-14

### Added
- **Site details** under a site's content, like "Project details": Site, Location, Buildings in site, Timescale,
  Area and Total value. Each has its own Label and a "Show in Facts" tick, and there are Extra facts rows. If Site is
  empty, the site's title is shown. If Buildings in site is empty, the number of projects on the site is shown.
- The **Facts** block now works on sites too, printing the site's details.
- Codigo Theme settings → **Facts labels (site pages)**: the default label of each site fact.

### Fixed
- The **Site projects** block in the editor now shows the site's own projects, as on the page, instead of every
  project.

## [0.9.4] - 2026-12-14

### Changed
- Related on site pages: cards for projects on that site are labelled **Site**. Other projects keep the
  **Project** label. This applies to automatic cards and to cards picked by hand.

## [0.9.3] - 2026-12-14

### Changed
- Related on site pages: the automatic cards are now **projects on the same site**, newest first. If the site has
  fewer than two projects, the latest projects fill the gap. Before, they were the latest other sites. Cards picked
  by hand are unchanged.

## [0.9.2] - 2026-12-14

### Changed
- **Project Hero**: the hero image is optional. It was required, so a site page couldn't be saved without one.
  Without an image, the coloured band is the whole hero. In the editor, the striped "choose the hero image" area
  now appears only on projects.

## [0.9.1] - 2026-12-14

### Added
- **Site projects** block (a variation of the core Query Loop), for site pages (Figma: Site Page, "Projects on the
  site"). It lists the projects on the site, newest first, on a white band. Each row shows the year, the project
  name (linked) and its Architect under it. Hovering a row slides it right as a drawn "+" fades in before the year.

### Changed
- **Project Hero** can be used on sites as well as projects. A site page uses it without an image, as a plaster band
  with the name and subtitle.
- Related on site pages defaults to an off-white band, black title and blue cards, like projects. The automatic
  cards are the latest sites. Sites still need to be ticked in Codigo Theme settings → Related.

## [0.9.0] - 2026-12-14

### Added
- **Sites**: a new post type for campuses that have several projects on them (e.g. Brighton College), with one page
  each at /sites/<slug>/. The page is built from blocks; its own blocks come later (Figma: Site Page). Sites have
  a title, content, featured image, excerpt (the short text in the Sites view) and order (drag in the Sites list).
- The project's **Site** field, in the editor sidebar: the site the project is on (one at most). The site's
  **Projects on this site** field shows the same link from the other side. Change it on either side and the other
  follows. Adding a project to a site takes it off the site it was on before.
- Work page: **Sites** view (Figma: Project Page — Sites), under View between List and Collaborations. It shows a
  row per site that has published projects, in the Sites order, each with the site's projects as square images
  that scroll sideways (same carousel). Hovering a row turns it blue with white text and fades in the site's
  excerpt and "+ Find out more" (its page). Sort orders the projects in each row. There is no Filter in this view.
  New block: **Project sites** (a variation of the core Query Loop).

## [0.8.7] - 2026-12-13

### Changed
- Collaborators is now a hierarchical taxonomy, so the Taxonomy Terms Order plugin can sort it by dragging (which
  orders the Collaborations rows). The terms and the projects' collaborators are kept. In the project editor the
  Collaborators box is now a list of tick boxes, like Sectors. Keep collaborators top-level (no parent).

## [0.8.6] - 2026-12-13

### Changed
- The project details table is now the **Facts** block, replacing 0.8.5's "Project facts". It prints the same table
  HTML as the typed "Facts" table, from the project's "Project details".
- "Project details" moved under the content, where there is room for a row per fact. Each fact (Architect,
  Client, Completion Date, Value, Area) has its value, a **Label** for this project and a **Show in Facts** tick (on
  by default). An empty label uses the site's default.

### Added
- Codigo Theme settings → **Facts labels**: the default label of each fact.
- **Extra facts** in "Project details": more rows (label + value) after the fixed ones.

## [0.8.5] - 2026-12-13

### Added
- Work page: **Collaborations** view (Figma: Project Page — Collaborations), a third choice under View. It shows a
  row per collaborator that has projects, in the order dragged in Projects → Collaborators (Taxonomy Terms Order
  plugin). Each row has the name, its Description fading in while the row is hovered, and the collaborator's
  projects as square images. They scroll sideways when they don't fit, using the same carousel as before (drag,
  swipe, arrow keys). A project's name turns blue on hover. Sort orders the projects in each row. There is no
  Filter in this view. New block: **Project collaborations** (a variation of the core Terms Query).
- **Project facts** block: the project page's details table (Architect, Client, Completion Date, Value, Area),
  filled from the project's "Project details". Empty fields are left out, and it looks like the "Facts" table it
  replaces.

### Changed
- The Architects taxonomy is now **Collaborators**. The same terms are kept, only the names change.
- "Project details" now also has Architect, Client, Value and Area, and Year is now "Completion Date". The list's
  Lead Architect uses the Architect field, or the project's collaborators when it is empty.
- The Filter's sectors and sub-sectors follow the order dragged in Projects → Sectors.

## [0.8.4] - 2026-12-13

### Fixed
- Work page, Project list: the project's image now follows the cursor over the rows. The rows were missing their
  image, because the Post Title and Post Terms blocks aren't told which Query Loop they're in. The Project list now
  records itself while it renders.
- The same fix makes the Sector and Lead Architect cells plain text, as intended: Sector shows the top-level sector
  (a project in Theatre shows "Arts + Culture"), with no links.

### Changed
- The image sits about 380 (at 1920) to the right of the cursor, as on Snøhetta's homepage (was 60).

## [0.8.3] - 2026-12-13

### Added
- Work page, Index bar, Filter: hovering a sector previews it, as in the Figma prototype. The other sectors fade and
  "Clear" shows. If the sector has sub-sectors, a "+" follows it and its sub-sectors appear in the column to the
  right. Moving into them keeps them, and clicking one chooses that sector with that sub-sector. Leaving the list
  brings back what is chosen. The "+" now shows only on sectors that have sub-sectors.

## [0.8.2] - 2026-12-13

### Changed
- Work page, Index bar: opening and closing now follow the Figma prototype. One edge wipes down over all the lists
  at once in 0.365s (the curve measured from the prototype); closing plays the same movement backwards. The lists
  no longer fade in. As George asked, the projects are pushed down by the edge instead of being covered: at the top
  of the page they move only once the edge reaches them, and with the bar stuck to the top they move with it from
  the start.

## [0.8.1] - 2026-12-11

### Fixed
- Work page, Index bar: the lists open only when a word (View, Sort, Filter) is hovered, no longer anywhere along the
  white strip. Once open, the pointer can move over the words and all the lists without closing them; they close a
  moment after it leaves. As they closed, the projects moved back under the pointer and could open them again: that
  flicker is gone.
- Choosing a sort, a sector, a sub-sector or Clear keeps the lists open (to choose more) until a word is clicked, Esc
  is pressed or the page is clicked elsewhere. Choosing a view still closes them.

## [0.8.0] - 2026-12-11

### Added
- Work page (/work/, Figma: Project Page — Grid / List): a page "Work" with the template "Blocks only" and three
  blocks (`seed-work.php` fills it):
  - **Index bar** (new block): "View · Sort · Filter" at the top, sticky. Hovering it opens the three lists together;
    clicking a word keeps them open or closes them. The open lists push the projects down so they stay visible
    (George). Filter: one sector, then any number of its sub-sectors; "Clear" shows everything again.
  - **Project grid** (Query Loop variation): 12 projects at a time, one big and two small tiles a row, the big one
    moving left → middle → right → middle; the side tiles reach the screen's edge (George); images zoom a little on
    hover. "View more work" adds the next 12 without reloading.
  - **Project list** (Query Loop variation): Project, Year, Location, Sector, Lead Architect. The column titles sort
    (a second click reverses); the sorted column is blue. The hovered row turns blue edge to edge and fades back
    slowly; the project's image follows the cursor (George, as on Snøhetta's homepage).
  - Every choice is in the address (e.g. /work/?view=list&sector=arts-culture&sub=museum), so it can be linked to;
    choices don't reload the page, and Back / Forward work.
- Projects: **Sectors** (with sub-sectors) and **Architects** boxes, a **Project details** box (Year, Location) and an
  Order box in the editor's sidebar. "Featured" = the order set by dragging in the Projects list. A sector's own
  address goes to the Work page filtered by it.
- A project without a featured image shows its Project Hero image (then the default image) wherever its picture is
  used (Work grid and list, Related cards).

### Changed
- News page: loading a filter or a page in the background now uses a helper shared with the Work page. Nothing
  changes on the page.

## [0.7.8] - 2026-12-11

### Added
- Codigo Theme settings → Related → "Post types with Related": tick the post types that have Related (every public
  type: News posts, Pages, Projects, Team, and any new custom post type). A ticked type gets the section at the end of
  its pages, the Related panel in its editor and its own settings box (the box shows as soon as the type is ticked),
  and its posts can be picked as cards. Default: News posts and Projects. Pages show the section only where cards
  are picked; other new types pick the latest of their kind (or the same categories, if they use categories).

### Changed
- Custom post types are registered first on `init` (priority 0), so ACF can list them when it builds the settings.

## [0.7.7] - 2026-12-11

### Changed
- Codigo Theme settings → Related: one box per post type with Related (News posts, Projects; a new type gets its own
  box when it is added to `related_types()`). Each box sets the title, background colour and title colour of the
  section at the end of that type's pages, and the colour of that type's cards wherever they show. Defaults from
  Figma: News posts slate + white, Projects off-white + black (Project Page Type B); cards News slate, Project blue.
  A page can still change them in its own Related panel. The old single title / background / title colour settings
  are no longer read: check the new boxes once after updating.
- A card on its type's default colour that matches the band turns off-white, or plaster on an off-white band.

## [0.7.6] - 2026-12-11

### Added
- Project Hero: Color panel (background and text), so a project can open on white (Figma: Project Page — Type B).
  Blue stays the default. The subtitle is now the text colour at 40%: the same soft blue on blue, grey on white.
- Section: Dimensions → Padding (top and bottom), replacing the usual 40 above / 120 below. Values in vw scale with
  the design (120 at 1920 = 6.25vw; 0 = flush), e.g. no padding under the Type B "+ Impact" panel so the photo below
  touches it.
- Image (and Embed, Video): "Align center" = centred, 1243 wide at 1920 (Figma Type B staircase). Phones: between
  the margins, like the other widths.

### Changed
- Awards: an award can belong to several projects ("Project" now takes more than one; usually one, more when a
  project has several pages, e.g. two versions). Older awards with a single project keep working. The Awards admin
  list shows every linked project.

## [0.7.5] - 2026-12-11

### Added
- Team block (Figma: Project Page Type A, "R1 Team"): the team members (Team in the admin menu) whose "Key projects"
  include the project, in the order dragged in the Team list. Name at 338, role at 970, Large Body, rows 10 apart.
  The first row is active (full colour), the others faded; the hovered or focused row becomes active and stays, a
  drawn "+" fades in before its role and the role slides right 36. Each row links to the Practice page's team with
  the member chosen (/practice/?member=<name>#team; the Practice page will open the member). Heading "Team"
  (editable) links to /practice/#team with the same "+" hover as Awards. Its own colour band (Color panel:
  background default plaster, text default black on light / white on dark; 40 above, 120 below). Nothing on the
  page when nobody has the project. Phones: name with the role under it.

### Changed
- Admin menu: Team has its own icon (a person with a tie); it used the Users icon.
- The "+" hover of band titles (Awards, Team) is one shared class, `.plus-title-link` (links.pcss).

## [0.7.4] - 2026-12-11

### Fixed
- Awards block: an "&" in an award's name showed as "&#038;" (the title was escaped twice); it now shows "&", and
  WordPress's curly quotes and dashes show as characters too.

## [0.7.3] - 2026-12-11

### Changed
- Awards block: it is now its own coloured band (as a Section: 40 above, 120 below, full width), so it no longer
  needs a Section around it. Color panel: Background (default blue) and Text (default white on dark backgrounds,
  black on light ones). An Awards block still inside a Section keeps working (the Section's padding is used).

## [0.7.2] - 2026-12-11

### Changed
- Awards block: the heading is now a link, by default to the Practice page's awards (/practice/#awards); a "Heading
  link" field can point it elsewhere. On hover it slides right 40 at 1920 and the site's drawn "+" fades in where it
  started (as the "Plus on hover" button, Figma AwardsTitle prototype), keeping its white colour on the blue band.
  Phones and reduced motion: no slide, no "+".

## [0.7.1] - 2026-12-11

### Added
- Awards in the admin menu (post type "Award", no page of its own on the site): the award as the title, Year,
  Result (Winner, Shortlisted, Project of the Year…), Project (the project's page), Project name (only for projects
  without a page) and Archive (for the Practice page). The list shows Year, Result and Project columns and sorts by
  year; editors set the order within a year by dragging.
- Awards block (Figma: Project Page Type A, "Awards" band): the awards linked to the project, newest year first, in
  the dragged order. Year at the page margin on the first row of its year, award at 338 (771 wide), result at 1293,
  all Large Body, rows 15 apart; heading "Awards" (editable) 120 above the list. Put it in a Section (blue in the
  Figma), which gives the band and its padding. Shows nothing on the page when the project has no awards. Phones:
  year, then each award with its result under it. The Practice page layout will be a second style of this block.

## [0.7.0] - 2026-12-11

### Added
- Group variation "Stat (label box)" (Figma: Project Page Type B "Impact", Careers "32 Employees"): a number that
  counts up (Headings size, "Count up" style) with its label 24 under it in a coloured box (Body, padding 15 / 20 at
  1920, as wide as its text). The number's colour and the box's background and text colours are picked in the Color
  panel: blue box with white text on white pages, white box with blue text on a blue panel.
- Group variation "Stats row": "Stat (label box)" items side by side, each as wide as its content, 105 apart (149
  inside a "Side panel"); in a Chapter or Section it starts at 970 like the text. Phones: two per row.
- Group style "Side panel": a coloured panel (Color panel) from 809 at 1920 to the right edge of the screen, its
  content at 970, 27 from the top and 78 from the bottom, blocks 83 apart. Full width on phones.
- Heading style "Plus title": the site's drawn "+" before the heading ("+ Impact"), 18 wide and 20 from the text at
  Large Body; scales with the heading.

## [0.6.6] - 2026-12-11

### Fixed
- Image blocks with a link (everywhere): the caption sat lower than under an unlinked image (a gap under the
  picture, about 7 at 1920). The link now sits on the bottom of its line like the picture does, so the caption is
  the same distance from the picture in all cases.

## [0.6.5] - 2026-12-11

### Changed
- Button style "Plus on hover" (Figma onHoverButton prototype): on hover the link now slides right by 40 at 1920
  (both lines together, line breaks unchanged) while it turns bright blue, and the "+" fades in where the text
  started (.35s). The "+" is the site's drawn one (as "Find out more", heavier than the font's), 19 wide. Phones and
  "reduce motion": only the colour changes.

## [0.6.4] - 2026-12-10

### Changed
- Contents "Page top" (Services): the band is one screen tall (taller when its content needs it), and the photo
  under it stays at the top of the screen while the chapters scroll up over it, as in the Figma prototype
  (on phones it scrolls normally, as Rhodes House's Contents does). The seed's photo uses the Image style "Full
  screen" (one screen tall).
- Chapter bar: the whole bar turns plaster on hover (was: only over the "+"), and a click anywhere on it opens the
  menu. Text on blue / slate chapters turns black while the bar is plaster. Rhodes House too.

## [0.6.3] - 2026-12-10

### Fixed
- Chapter bar: a faint line between the bar and its open "+" menu (the bar is a fraction of a pixel tall at most
  window widths); the menu now starts 1px under the bar.
- Phones: the Services title (Contents "Page top") ran into the S+C mark from its second line; it now starts under
  the mark.

## [0.6.2] - 2026-12-10

### Added
- **Contents block style "Page top"** (Figma: Services, top). A plaster band 1080 tall at 1920 (List background):
  - the block's Heading as the page's title (H1, Big Titles, on the S+C mark's line; empty = the page title);
  - the chapter list at the bottom left, faded until hovered (black with the ↓ arrow); a click scrolls to the
    chapter;
  - the block's own blocks: a Paragraph beside the list (from 970) and the Image, full width under the band.
  Not sticky. No chapter is active until one is hovered. Highlight images work as on Rhodes House when a chapter has
  one. The usual layout is now the style "Beside the image" (default, unchanged).
- **Chapter → "Show the page title on the left"** (on by default): the page's own title at the left of the bar, as
  on Rhodes House. Turn it off to leave that side empty (Services). Chapters made before keep the title.
- **Button style "Plus on hover"** (Figma: "Services More"): Large Body text link; on hover it turns bright blue and a
  "+" appears in the margin to its left. Wraps at 490 at 1920 in Sections and Chapters. E.g. "Find out how our M&E
  expertise helped to transform Rhodes House", "View projects".
- Seed `scripts/seed-services.php`: fills the page /services/ (creates it if missing) with the Figma's layout,
  lorem ipsum and seed-home's images as placeholders.
### Changed
- Section with its content centred (toolbar): 40 above and below (was 120) at 1920, so short bands keep their
  height (Services "View projects", 160). The homepage's closing call to action looks the same.

## [0.6.1] - 2026-12-10

### Fixed
- Phones: the "Page title" heading (Contact, "Get in touch") and the News page's "Filter" were under the S+C mark;
  they now start just right of it, on the same line.

## [0.6.0] - 2026-12-10

### Added
- **Heading style "Page title"** (Figma: Contact, "Get in touch"): the page's title (H1) at Large Body, on the same
  line as the S+C mark and the menu icon. First in a Section at the top of a "Blocks only" page; that Section is then
  at least 250 tall at 1920, like the News page's Filter band. For the static pages (Contact first).
- **Paragraph style "Contact"** (Figma: Contact Hover): links in the paragraph (emails, phone numbers, an address
  linked to a map) look like the text, without an underline, and turn bright blue on hover. One blank line between
  two "Contact" paragraphs in a row.
- Seed `scripts/seed-contact.php`: fills the page /contact/ (creates it if missing) with the Figma's Contact layout
  ("Blocks only" template): "Get in touch", the emails band, London and Bristol. Images from
  `uploads/prototype/contact/` (map.png, london.jpg, bristol.jpg) when there, otherwise seed-home's.
### Changed
- Columns "Grid split": Body text in the left column keeps the text column's width (460 at 1920) instead of filling
  the column (larger text is unchanged); a Heading straight above a Grid split has 120 under it (40 on phones), as in Figma's Contact page.

## [0.5.2] - 2026-12-10

### Changed
- News grid: "Pages" is left out, with the page numbers, when there is only one page (e.g. a filter with few
  posts).

## [0.5.1] - 2026-12-10

### Changed
- News page Filter: as George's brief, the list shows on hover and stays visible once a category is chosen
  (chosen ones solid, the others faded). New: clicking "Filter" hides it, also with categories chosen (they still
  apply), and clicking again shows it; on touch screens "Filter" opens and closes it. Hidden with categories
  chosen, it stays hidden until "Filter" is clicked; with none chosen, hovering shows it again after the pointer
  has left. The click no longer looks at the hover (it hid the list the hover had just shown).

## [0.5.0] - 2026-12-09

### Added
- **News page** (Figma: News): a normal Page built from blocks with the new page template **"Blocks only"**
  (`template-blocks.blade.php`, no page title). It is not Settings → Reading → "Posts page" (WordPress never shows
  that page's content). `app/news.php`, `pcss/blocks/news-list.pcss`.
- **News featured** (core Query Loop variation): every sticky post, newest first, topped up with the latest posts to
  **Codigo Theme settings → News → "Featured posts"** (3). Full-width rows 634 tall at 1920, image 950 wide on
  alternating sides, title (Headings) + date and categories on slate. Rows at 40% except the hovered one (the first
  while none is); the image zooms on hover. Not shown while a filter is on, or after page 1.
- **News grid** (core Query Loop variation): all the other posts, two cards a row with widths repeating every six
  (614 | 930, 771 | 772, 930 | 614 at 1920), image zoom and date + categories on hover (as the News carousel),
  "Pages" + page numbers (core Pagination). With a filter on: every post in any of the chosen categories.
- **"News list" box** on posts (`app/Fields/NewsList.php`): "Image shape" in the grid: Default (the slot's shape)
  or Square, 4:3, 3:2, 16:9, Portrait 3:4.
- **Categories block style "Filter"**: "Filter", then the categories (on hover; kept open once one is chosen; chosen
  ones black, others faded); several at once. The choice is in the address (`/news/?category=awards,news`), so
  filters can be linked to.
- Filtering and page numbers without page reloads (`components/news-list.js`): the page at the new address is
  fetched and its featured rows, grid and filter replace the ones on screen; the address bar follows, Back / Forward
  work, and without JavaScript the links work as normal pages.
- Codigo Theme settings → News: "News page" (empty: /news/) and "Featured posts".
- Seed `scripts/seed-news-page.php`: twelve placeholder posts (lorem ipsum; images from
  `uploads/prototype/news/news-5.jpg`… when there, otherwise the homepage seed's) and the /news/ page.
### Changed
- Category addresses (`/category/awards/`) go to the News page filtered by that category; the Post header's
  categories are links again.

## [0.4.0] - 2026-12-09

### Added
- **Post header** (core Group variation, Figma: News - Single Page): the post's featured image on the left half, its
  title (Headings) and date + categories at the bottom of the right half, white S+C mark on the image. Always one
  screen tall, whatever the image's shape (the image is cropped to fit). Built from
  core Post Featured Image / Post Title / Post Date / Post Terms, so it shows the post's own image and title (the
  same as its News carousel card). Band and text colour in the Color panel (slate + white by default).
  `variations/group.post-header.variation.js`, `pcss/blocks/post-header.pcss`, render filter in `app/blocks.php`.
- **Single post template** `single-post.blade.php`: blocks only, no comments. New posts start with Post header + an
  off-white Section.
- **Related** (Figma: News - Single Page, bottom), at the end of every post and project: "Related" and the cards
  (type, title, image that zooms a little on hover; the whole card is one link). One or two cards side by side,
  three or more in a carousel. Not a block: a "Related" panel under the content (`app/Fields/Related.php`) with
  "Show the Related section" (on by default), the cards (any post or project, each with its own colour), and the
  band and title colours. No cards picked: two automatic ones (News: latest posts in the same categories; projects:
  latest projects). Other post types join with one line in `App\related_types()` (`app/related.php`).
  `partials/related.blade.php`, `View/Composers/Related.php`, `pcss/blocks/related.pcss`.
- **Codigo Theme settings → Related**: title text, band colour (Slate), title colour (White), card colour per post
  type (News: Slate, Project: Blue). A card left on its default that matches the band turns off-white.
- Colour fields drawn as palette swatches (`App\swatches()`), saving the palette slug.
- Seed `scripts/seed-news.php`: the four sample News posts built from blocks as in the Figma (placeholder text), with
  hand-picked Related cards on posts 1 (two) and 2 (three, a carousel) and automatic ones on posts 3 and 4.
### Changed
- The fixed header leaves its S+C mark out on any page whose content prints its own (Project Hero, Post header),
  instead of on every project (`App\has_own_mark()`).

## [0.3.2] - 2026-12-09

### Fixed
- Homepage intro: the finished x-ray no longer flashes before the animation, and the S + C letters appear at
  3.2s as in the prototype (the letters switch was overriding their timing).
### Added
- Intro starts on its first photo (preloaded at high priority) on a background colour while it loads:
  Codigo Theme settings → Intro animation → Background colour (default #233F7C).

## [0.3.1] - 2026-12-09

### Added
- Codigo Theme settings → Images: "Default image", used wherever a post has no featured image (front end only).
- Query Loop → "Choose posts" panel: hide posts from the latest, or pick and order posts by hand (News carousel).
### Changed
- "Theme settings" renamed "Codigo Theme settings" (same address, saved values kept).
- News carousel: a card with no image shows a plaster square.

### Fixed
- Homepage now matches the prototype: no underlines in the News carousel, "Read more" level with the top of the
  News row, intro and closing call to action at the prototype's widths and positions.
- Section text widths: Large Body paragraphs are 770 wide and Headings / Big Titles text runs to the right margin,
  as intended (a rule's extra specificity was keeping them at 460). A centred Section has equal padding.

## [0.3.0] - 2026-12-09

### Added
- **Theme settings** (Appearance → Theme settings, ACF options page `app/Options/ThemeSettings.php`, read with
  `App\setting()`): "Play the intro" (once per visit, the default, or every time the page loads) and the
  "Find out more" text used by every "Project link" button.
- **Homepage template** `front-page.blade.php`: the page's blocks, with no page title on top.
- **Reveal** on core **Cover** (sidebar panel "Reveal"): a first image, a square window that grows over it showing
  the Cover's own image, the S, + and C riding its corners, then the window grows to fill the block and the headings
  rise into place. Click on the Cover to place the window; "Show the start" previews it. Starts on load or when it
  scrolls into view. "Intro": the page waits for it (no scrolling, no header) and any scroll, key or click skips it.
  `components/reveal.js` (from the prototype), `utils/cover-fit.js`, `filters/cover.reveal.*.js`,
  `editor/cover-reveal.js`, `pcss/blocks/reveal.pcss`.
- **Cover style "Home hero"**: one screen tall, sits above the fixed header, prints the blue wordmark and menu icon
  on the image; headline from column 3, project link at the bottom of column 4.
- **Statements** (core Group variation) + **Cover style "Panel"**: full-screen project images; "Skelly + Couch are"
  stays pinned at the top, each phrase rides up with its image and pins one line down, the next image slides over
  it (pure CSS). Screen readers hear the full sentence.
- **News carousel** (core Query Loop variation): latest posts as a sideways carousel using the Carousel component;
  square image, Large Body title, date + categories on hover; the whole card is a link.
- **Button styles**: "Find out more" (drawn plus, line under the words on hover), "Project link" (project name +
  "Find out more", one link), "Call to action" (Headings size, plus slides in, text turns blue on hover).
- **Section**: minimum height (Dimensions) and content position (toolbar: top / centre / bottom).
- Seed `scripts/seed-home.php`: the homepage from blocks, four sample News posts (Awards, News, Thought Piece) and
  the front-page setting.

### Changed
- **Header and menu** (every page): George's final S+C mark and wordmark SVGs (also in the footer and on the
  Project Hero), and the menu logo animation from the prototype (the + and C slide into the wordmark; the mark is
  wiped in with the bar when it is under the homepage hero).
- **"+ Find out more"** (`.more`): drawn plus, the text no longer moves on hover, 2.4px line under the words.
- Every Cover now tells the fixed menu icon whether it is dark or light (`data-surface`).


## [0.2.1] - 2026-12-09

### Changed
- **News cards** (homepage prototype): 95px between the date and the tags, 20px between tags (at 1920).

- **Large titles** (homepage prototype): no fade. Each phrase moves up with its image and pins under
  "Skelly + Couch are", and the next image slides over it, as in George's reference animation.

- **"+ Find out more" button** (homepage prototype), measured from the Figma: the plus is drawn with strokes as
  thick as the hover line (2.4px at 1920); on hover the text no longer moves, and the line appears about 5px
  under the letters.

## [0.2.0] - 2026-12-09

### Added
 - `deploy.py` builds locally and deploys only compiled and runtime files to staging or production, with a backup, rollback, optional media and database push, and a health check. Documented in `docs/DEPLOY.md`, with `deploy.ini.example`.

### Removed
 - `public/hot` from git (the Vite dev-server marker).

## [0.1.12] - 2026-12-08

### Added
- Quote block: “ ” quote marks added by CSS (Figma: "Collaboration is key").
- Image, Embed and Video: Dimensions → Margin (top / bottom) in the editor, to change or remove the default 80 gap between blocks.

### Fixed
- Image, Embed and Video: the Margin control now shows in the editor (enabled for these blocks in theme.json).

## [0.1.11] - 2026-12-08

### Added
- Cover with a video, embed or image (Figma: Convening Hall video): the Cover runs edge to edge as a coloured band, the media sits between the page margins with 80 above and below.

- Embed (YouTube, Vimeo…) and Video blocks in chapters/sections follow the Image widths: none = right half, Wide = between the margins, Full = edge to edge (16:9 kept).

- Core Accordion styled like the Figma (Convening Hall): Large Body titles every 51, grey when closed (black on hover / open), "+" / "−" on the left, panel text in Body aligned with the titles. Use the block's "Auto-close" setting so only one item is open.

### Changed
- Accordion: titles and text align with the column, the "+" / "−" hangs in the margin (Figma); panels open and close with the Figma height animation (cubic-bezier(.8, 0, .2, 1), 0.45 s) and the "+" turns into "−" as it rotates.

## [0.1.10] - 2026-12-08

### Changed

- Comment "+" Panel: the image's zoom-in now settles from the centre of the image instead of the "+" corner.

- Comment "+" Panel: hovering the image darkens it and shows a magnified square at the "+" (as big as the image square); hovering the "+" or that square opens the image over it. The text square now sits right beside the image square, with no gap (Figma).

- Comment "+" Panel: the image now fades in over the magnified square while settling from a slight zoom, and the text square fades in beside it with its words sliding into place (Figma); replaces the corner reveal.


- **Gallery "Carousel"**: slide width now follows the gallery's Columns setting (2 / default = 930 wide as before, 3 ≈ 613, etc.); the gallery's Aspect ratio sets the slide height.

### Added
- Comment "+": square size setting for every effect (Magnifying glass, Growing, Tag, Panel).

### Fixed
- Magnifying glass: the zoomed square follows the image's focal point instead of assuming it's centred.
- Aperture: the second image uses the same focal point as the picture, so the window stays aligned.

- Aperture: the second image now always matches the picture's cropped box (aspect ratio, Full screen), so the window shows the right part of it.

- Comment "+" Panel: the text square wipes in from the image side again (the image keeps its fade + zoom).

## [0.1.9] - 2026-12-08

### Added

- **Image block style "Full screen"**: with Full width alignment, the image is always as tall as the screen (minus the admin bar) and is cropped to fit. Works with the aperture "+" and comments.

### Fixed
- **Magnify comments** the zoomed square now matches images that are cropped to fit (e.g. Full screen).

## [0.1.8] - 2026-12-08


### Added

- **Building Phases block** (`acf/phases`) with **Phase** blocks inside (`acf/phase`: title + any blocks)
  (Figma: Listed Building Phasing): the list of phases on the left (650 at 1920), one phase on the right.
  Hover / focus / tap switches phase ("+" slides in, 300 ms crossfade); the first is active, the last hovered stays.
  Each phase can show the same drawing or its own. Component: `resources/js/components/phases.js`.
- **Image comments, "Tag" effect:** an always-visible plaster label (180 wide at 1920) with a small blue "+" on its
  corner; an optional photo grows out of its right side on hover (180 × 180).

- **Building Phases: "Same image for every phase"** (on by default): the drawing stays still and only the tags
  change between phases.
- **Comments "+", "Panel" effect** (Figma: CommentPlus02): on hover an image square grows from the "+" and a text
  square appears beside it (right / left / above / below); sizes adjustable (defaults 400 and 200 at 1920).
- **Comments "+", for every effect:** "+" size, text size and "+" colour on hover.

### Fixed

- **Tag photos** are always square (WordPress's Image CSS was stretching them).

## [0.1.7] - 2026-12-08

### Changed

- **Comment "+":** hovering anywhere on the comment's square opens the note, not only the "+" (tap on touch screens).

### Added
- **"Count up" style** on Paragraph and Heading (Figma: Impact): the numbers in the text count up from 0 when they
  scroll into view (1.6 s, staggered when several appear together), keeping prefixes, suffixes, decimals and
  thousands separators. Final value for screen readers, reduced motion and the editor.
- **"Stat (count-up number)"** in the inserter: a core Group row with a Big Title number (Count up) and its label
  beside it, as in the Figma. Component: `resources/js/components/count-up.js`.

- **Column "Title on top" style** (Impact panel): the column's first block stays at the top (50 at 1920) and the rest
  is centred on the column's full height. Phones: no centring.

### Fixed
- **Count up:** numbers use the font's normal digits, as in the Figma (tabular figures switched Chromatic Pro to
  wider digit shapes). Labels sit level with the top of the digits.
- **Column "Title on top":** the title sits 30 from the top at 1920, as in the Figma.

## [0.1.6] - 2026-12-02

### Changed
- **Fonts:** the whole theme (pages and block editor) uses the licensed **Chromatic Pro Grotesque** from
  `public/fonts/` (Regular 400 preloaded, Bold 700), as on the homepage prototype. Google Fonts (Inter Tight) removed.

- **Comment "+":** centred on the note's corner, half outside it, as in the Figma ("+" padding now moves it in from
  there; 0 = on the corner). It stays visible while a magnifying-glass note is open.

## [0.1.5] - 2026-12-02

### Added
- **Gallery "Carousel" style** (Figma: Rhodes House, Below Ground Offices): the gallery's images in one row from the
  page margin to the right edge, slides 930 × 620 at 1920 (3:2), 20 apart, captions under the picture.
  Trackpad / touch scroll, mouse drag and ← → keys, snapping to each slide; a drag never opens an aperture, comment
  or link. "Crop images to fit" off keeps each image's proportions at the same height. Each slide is a normal
  Image block (aperture and comments work). Component: `resources/js/components/carousel.js`.

## [0.1.4] - 2026-11-20

### Added
- **Comments "+": "Darken the image (%)"** in the Image block's Comments panel (0 = none, 100 = black, default 18%).
  Magnifying-glass comments now darken the image while it's hovered; growing notes darken it while a note is open,
  both using this setting.

## [0.1.3] - 2026-11-20

Image block aperture "+": adjustments from Pablo's review (Aperture+.png, ImageMouse recording).

### Changed
- **Aperture "+" colour** is a colour picker with the theme palette (like the comment "+" colours) instead of a
  White / Blue list. Empty = white. Images saved with "White" or "Blue" keep their colour.
- **Click aperture:** once the second image is open, the window (now showing the original picture) keeps following
  the cursor. Clicking again, or leaving the image, shrinks the second image back into the window wherever it is,
  and the window carries on following the cursor.

## [0.1.2] - 2026-11-20

### Changed
- The scrollbar is hidden across the whole site, so `100vw` (and `--u`) always equals the window width.
- No horizontal scroll: `overflow-x: clip` on `html` and `body` (not `hidden`, which would stop the sticky
  Contents block and chapter bars from sticking).


## [0.1.1] - 2026-11-20

Project page, second part: the Contents block (Figma "Contents", between the introduction and the first chapter),
from George's recordings (Contents hover and scroll, Contents anchored while the chapters scroll over it).

### Added
- **Contents block** (`acf/contents`, ACF Composer): the page's chapters listed on a panel (650 wide at 1920) next to
  any blocks, normally an Image filling the rest (the exploded view, with its aperture "+").
  - The list is built from the page's Chapter blocks (short title, or title), so it follows chapters being added,
    renamed or reordered.
  - Hovering or focusing a chapter turns it black with the ↓ arrow and fades its highlight image in over the picture
    (300ms). The first chapter starts active; the last one hovered stays active.
  - Clicking a chapter scrolls to it (Figma "Scroll to": 1000ms).
  - The block fills the window and, once it reaches the top, stays put while the chapters scroll up over it.
  - On phones: list on top, image below, a tap scrolls. In the editor the list shows a thumbnail of each highlight.
  - Colours in the block's Styles → Color panel, with the palette swatches: **Text** (black by default; white on a
    dark list background), **Background** (image side, Off-white by default) and **List background** (Plaster by
    default; added to the core panel by `resources/js/filters/contents.colors.*.js`, saved as `panelColor`).
- **Highlight in Contents** image field on the Chapter block. The Contents block can replace any of them
  ("Replace a highlight": chapter + image, matched by the chapter's id). Highlights must have the same size and
  framing as the Contents image.
- A new project now starts with Project Hero, a blue Section, **Contents** and a Chapter.
- **Seed:** the Contents block, highlights for each chapter (`contents-*.jpg`, used when the files exist) and the
  "Listed Building Phasing / Fabric Upgrades" chapter (text only until the Building Phases block exists).

### Changed
- The chapter list for the "+" menu and the Contents block share one reader of the page's blocks
  (`App\page_nav()`, `App\chapters()`), and scrolling to a section is one helper (`scrollToElement()` in
  `resources/js/utils/motion.js`).

### Pending
- Work in progress on `feature/project-blocks`, not merged into `main` until the whole Project page is reviewed.
- Remaining parts of the Project page: image carousel, Impact stats, Building Phases with note tags
  (interactive list), accordion (core Details), video, quote, awards, team and related projects.
- Real Rhodes House images exported from the Figma for the seed (it uses placeholders for now), including the
  Contents exploded view, its aerial photo and one highlight per chapter (same size and framing).
- Check the Figma colours against the prototype's (Blue #233F7C vs #253F7C, Slate #626C77 vs #5F6D78,
  Off-white #F7F7F2 vs #F6F7F1).

## [0.1.0] - 2026-11-17

Project page, first part, built with Gutenberg blocks: ACF Composer blocks for the custom parts, core blocks
with theme styles for everything else. From the Figma "Project Page — Type A" (Rhodes House) and George's recordings.

### Added
- **Post types:** `project` (URL `/work/{slug}`, block editor) and `member` (Team, URL `/people/{slug}`).
  A new project starts with Project Hero, a blue Section (facts + lead) and a Chapter.
- **ACF Composer blocks** (`app/Blocks`, views in `resources/views/blocks`, "Skelly + Couch" category):
  - **Project Hero:** project name (post title), subtitle, full-width image. Fields saved as post meta.
  - **Section:** coloured band holding any blocks (the introduction). Optional name for the "+" menu.
  - **Chapter:** sticky bar (project name · title · "+") over any blocks; the next chapter's bar pushes it off.
    The "+" turns the bar plaster and opens a drop-down listing the page's sections (Figma "Scroll to": 1000ms).
- **Image block + aperture and comments:** the core Image block gets an **aperture "+"** (click or hover,
  set per image) and **comment "+"** markers (magnifying glass or growing note), in two sidebar panels.
  Positions are set by clicking on the image in the editor, which also shows the window and the markers.
  Each comment has a "+" padding (gap from the note's corner, px at 1920, default 0), a "+" colour and a note
  background colour; the note text turns black or white for contrast.
  Editors keep everything Image already has (alignment, size, crop, link, caption, replace…). A click aperture
  switches off "Expand on click" for that image. Front-end markup: `render_block_core/image` in `app/blocks.php`.
- **Images on the page grid:** an Image on its own uses the alignment toolbar: none = right half,
  Wide = between the page margins, Full width = edge to edge. Rows of images are core **Columns** or **Grid**
  (any number of images, any widths), on the page margins with the 20px gutter.
- **Core block styles** (`resources/js/styles`, auto-registered as in SAGE.md): Columns "Grid split",
  Table "Facts", Button "Plus link". Text blocks inside a Section or Chapter sit in the right half.
- The block CSS (`pcss/blocks`) is imported without a cascade layer, so it wins over WordPress's core block CSS.
- The fixed menu icon, menu bar and sticky chapter bars sit below the WordPress admin bar when logged in.
- **Editor:** palette (White, Off-white, Plaster, Blue, Slate, Black) and font sizes (Body, Large Body, Heading,
  Big Title) from the Figma; the page CSS is loaded into the editor so blocks look like the front end.
- **Team member fields** (ACF, sidebar): role, key projects. Photo = featured image, About = the editor.
- **Design system in the theme:** tokens in `resources/css/base.css`, custom CSS in `resources/css/pcss/`
  (header, menu bar, footer ported from the homepage prototype).
- **Seed:** `scripts/seed-rhodes-house.php` builds Rhodes House from blocks.


## [0.0.6] - 2026-11-30

Homepage prototype: licensed web fonts.

### Added
- **Chromatic Pro Grotesque** web fonts (Regular 400, Bold 700; WOFF2 + WOFF) in the theme's `public/fonts/`,
  loaded with `@font-face` and `font-display: swap`; the regular weight is preloaded. Inter Tight stays only as the
  fallback while the font loads. Bold is defined but not used by the current design, so it is never downloaded.

### Changed
- Big titles now break as in the Figma (e.g. "harmonising people / with nature", "thinking against the / grain").

## [0.0.5] - 2026-11-25

Homepage prototype: final logos and the menu logo animation from George.

### Changed
- **Logos:** George's final SVGs replace the S+C mark and the typeset "SKELLY +COUCH": wordmark on the homepage hero,
  in the menu and in the footer; S+C mark in the fixed header. Both are 86px tall at 1920, 20px from the top-left.
- **Intro animation:** the S, + and C use pieces of the new mark.
- **Menu height:** now 126px at 1920 (wordmark plus 20px above and below).

### Added
- **Menu logo animation** (George's `S+C-Menu-SVG.json`, rebuilt in CSS): when the menu opens, the + and C of the
  S+C mark slide into place so the mark lines up with the full wordmark (0.7s, the same easing as the Lottie file);
  it reverses on close. The mark sits above the blue bar while the menu is open; the menu wordmark has the mark's
  shapes cut out, so the moving + and C complete it. At the top of the homepage, where the mark is under the hero,
  it is wiped in together with the bar.

### Pending
- Chromatic Pro web fonts.

## [0.0.4] - 2026-11-17

Homepage prototype: logo and menu, from George's recordings (homeScroll, OpenMenu, OpenMenutop).

### Changed
- **Logo:** the S+C mark is now the SVG exported from Figma, used at its native size at 1920
  (1 unit = 1px, with its own 20px padding). The S, + and C in the intro animation use the same SVG pieces.
- **Header on the homepage:** the "SKELLY +COUCH" wordmark and menu icon are printed on the hero and scroll away with it.
  The fixed S+C mark and menu icon sit behind the hero: they are revealed by the blue section's top edge as you scroll
  down, and covered again when you scroll back up.
- **Menu icon:** bars as wide as the S (30px) and as thick as the plus stroke (6.24px), 20px from the right.
- **Project links ("Appleby Blue Almshouse / + Find out more")** are fixed to their panel: they scroll with the image
  and no longer fade with the large titles.
- **Large titles:** each phrase now arrives at the top of its image (no empty line above it) and pins one line down,
  under "Skelly + Couch are". The project links sit at the top right of every panel, the first one included.
- **Menu:** a blue bar wipes down from the top. Its height follows the wordmark, with 20px above and below it
  (130px at 1920 with the fallback font). It holds the white wordmark (covering the S+C mark), the links
  in one row from the middle of the screen, and a search icon under the menu icon. As it opens, the menu icon's
  lower bars slide up into the top bar; closing reverses both. Escape also closes it.

### Removed
- The hero no longer copies the site header during the intro (`data-reveal-ghost`): the header is now part of the hero.
  The option is still available on the reveal component.

### Pending
- Wordmark as SVG (the "SKELLY +COUCH" at the top of the homepage and in the menu is still type).
- George's logo interaction (shapes shifting to line up with the wordmark).

## [0.0.3] - 2026-11-17

Homepage prototype: first round of design feedback (George).

### Changed
- **Proportional scaling from the 1920px artboard.** All sizes use a `--u` unit (1px at 1920 wide), so the page matches
  the Figma exactly at 1920 x 1080 and scales by the same ratio on other desktop screens. Phones keep their own sizes.
- **Type and spacing from the Figma "Desktop Styles":** Big Titles 119/119 −3%, Headings 56/58 −2%,
  Large Body 34/38 −2% (fixes the tracking of the blue intro text), Body 18/22, spacing scale 15/30/60/80/120/200.
  The ending CTA uses Headings; the intro, News label and article titles use Large Body.
- **Large titles transition** (per George's video): each project phrase fades in as its image comes up and fades out
  as the next one arrives, while "Skelly + Couch are" stays in place.
- **News:** arrows removed. Scrolls sideways like krft.nl "Featured": trackpad / touch swipe or mouse drag,
  snapping to each article. The three Figma articles are repeated to show the scroll (prototype only).
- **Article tags:** left-aligned with a 20px gap; always visible on touch screens.

### Added
- **"Find out more" hover** (Figma R1 Basic Button): the words lift and a thin line appears under them.
- **"Contact us to get started." hover** (Figma R1 Ending CTA): a plus slides in and the line turns blue (`#1e4db2`).
- **Menu and footer lists:** hovering a link fades the others to 40%, like hkrarchitects.com, instead of an underline.

### Pending (waiting on George)
- SVG wordmark and S+C mark, plus the logo interaction.
- Hamburger bars sized from the plus in the logo, and their collapse-into-the-top-bar interaction.
- Chromatic Pro web fonts, once the client has bought the licence.

## [0.0.2] - 2026-11-06

### Added
- **Homepage prototype** at `/homepage-prototype/` for client review, built from the Figma file
  *S+C Website — Final* (Desktop Design → Homepage).
  - Standalone Blade view: `resources/views/prototype/homepage.blade.php`, with its own header, footer, CSS and JS.
    It doesn't use the theme layout or `wp_head()`.
  - Sections: hero, intro text, six project panels, latest news carousel, ending CTA, footer.
    Each section is marked with the ACF layout it will become.
  - `noindex, nofollow` meta tag, so the page isn't indexed.
- **Prototype routing:** `app/prototype.php`, loaded from `functions.php`.
  - Rewrite rule that maps the URL slug to the view, so there's no page in the database.
  - Flushes the rewrite rules once, controlled by a version constant.
  - Extendable: add an entry to `prototypes()` for more prototype pages.
- **Reveal component:** a reusable "image grows to cover" animation, written to be reused on inner pages.
  - Layers: `.reveal__base` (before image), `.reveal__frame` (S + C letters, behind the layer), `.reveal__layer` (after image and content).
  - Sequence: the window grows from a point to a square, then the S + C slide out from inside the window,
    then the window grows to full screen with the letters following its corners.
  - Smooth on large and retina screens: it animates `clip-path` and transforms with the Web Animations API.
  - The window position is set in image coordinates, so it stays on the same spot at every screen size.
  - Configured with data attributes:
    | Attribute | Purpose | Default |
    | --- | --- | --- |
    | `data-reveal-rect` | window as `x y w h` fractions of the base image | `0.45 0.45 0.1 0.1` |
    | `data-reveal-trigger` | `load`, `inview` or `manual` | `load` |
    | `data-reveal-window` / `-mark` / `-open` | when each step starts, in ms | `1100` / `3200` / `5800` |
    | `data-reveal-pop` | point-to-square time, in ms | `350` (hero: `1100`) |
    | `data-reveal-mark-in` | S + C slide-out time, in ms | `900` |
    | `data-reveal-duration` | full-screen grow time, in ms | `1100` |
    | `data-reveal-easing` | grow easing | `cubic-bezier(.76, 0, .24, 1)` |
    | `data-reveal-ghost` | selector for outside UI (e.g. `#siteHeader`) revealed with the image | — |
    | `data-reveal-lift` | on a child element: rises into place during the grow, in % of the block's height | `4` |
  - JS API: `Reveal.init(el)` returns `{ play(), skip(), finished }` and fires `reveal:open` and `reveal:done` events.
  - Respects `prefers-reduced-motion`: the finished state is shown straight away.
- **Homepage intro:** the hero reveal plays once when the page loads.
  - The Alfriston photo opens into the building x-ray.
  - The headline rises into place while the image grows.
  - The logo, menu icon and project link are part of the revealed image, with no fade.
  - Scrolling is locked during the intro. Scrolling, a key press or a click skips ahead to the grow.
- **Project panels scroll effect:** "Skelly + Couch are" stays pinned while the project images scroll past.
  Each project's phrase pins under it and is cut off by the next panel's top edge. The last phrase stays
  until the News section covers it. Headline sizes are scaled on mobile so the first line fits on one line.
- **Header behaviour:** the full wordmark shows at the top of the page and switches to the S+C mark once you scroll.
  Its colour follows the section underneath. The menu button opens the blue navigation bar.

### Notes
- Prototype images go in `wp-content/uploads/prototype/`, which isn't tracked by git.
  Upload that folder to staging by hand.
- Staging needs pretty permalinks: run `wp rewrite structure '/%postname%/' --hard` if they aren't on.
- Placeholders still to replace: the Chromatic Pro font (Inter Tight is a stand-in), the logo (typed text,
  not the SVG) and the images (copied from Figma screen captures, not the originals).
- To remove the prototype later, delete `app/prototype.php`, its entry in `functions.php`,
  `resources/views/prototype/` and `uploads/prototype/`.
