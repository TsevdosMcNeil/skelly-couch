# Skelly + Couch – OpenAsset

Uses what the official **OpenAsset** plugin downloads in this site's projects and team. It never connects to OpenAsset
itself: no token, no licence of its own.

- `src/connector.php` reads the downloaded records; hides the other plugin's post types and files from the website.
- `src/usage.php` finds where a photo is used.
- `src/guard.php` stops a sync from deleting a photo in use.
- `src/links.php` the "OpenAsset" box in the project and team editors.
- `src/values.php` reads OpenAsset's fields and writes them as the website shows them (£23m, 5,300 m² GIA).
- `src/sectors.php` S+C OpenAsset → Sectors: which sector each OpenAsset keyword is.
- `src/update.php` fills what is linked after every sync, or with `wp sc-openasset update [--dry-run]`.
- `src/awards.php` the awards of those projects.
- `src/team.php` fills the linked team members: role, About, photo, and their projects with their role on each.
- `src/roles.php` S+C OpenAsset → Roles: which roles show on the website.
- `src/drafts.php` S+C OpenAsset → New: creates the drafts of new projects and people, or links them by name.
- `src/layout.php` puts OpenAsset's texts and photos in a new project's layout, by the names of its blocks.
- `src/log.php` S+C OpenAsset → Log: what was changed, and when.
- `src/photos.php` S+C OpenAsset → Photos: replaces photos used in pages by their newer version.
- `src/report.php` S+C OpenAsset → Report, or `wp sc-openasset report`. It only reads.
- `src/menu.php` our menu, and the warnings when the official plugin isn't active or connected.

A field follows OpenAsset until an editor changes it here; typing OpenAsset's value again makes it follow again.

Activate this plugin **before** the OpenAsset plugin runs its first sync, and keep it active: without it a sync can delete
photos that pages are using.

Never store a field called `openasset_id` on a project: the OpenAsset plugin would turn it into one of its own.
