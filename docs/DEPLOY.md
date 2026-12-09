# Deploying (deploy.py)

`deploy.py` builds everything locally and uploads **only what the server runs**: the theme
without its sources, the compiled assets (`public/build`), production PHP dependencies
(`vendor`, `--no-dev`) and the Docker files. No `.md` files, no `resources/css|js|fonts`,
no `node_modules`, `package*.json`, `vite.config.js` or `composer.lock`.

Python 3, standard library only. Run it from the project folder:

```bash
python3 deploy.py                     # asks: staging or production, SSH host, server folder
python3 deploy.py --env staging --dry-run
python3 deploy.py --env staging
python3 deploy.py --help              # all options
```

## What it does

1. **Local checks:** tools, `.env`, theme, git (stops if something isn't committed;
   production only deploys from `main`).
2. **Remote checks:** SSH, sudo, Docker, the server's `.env` (same theme), how the stack was
   started (it reuses the same compose files, so nothing gets recreated by mistake), WP-CLI.
3. **Deploy copy** in `.deploy/build`, built from the **committed** files:
   - `npm run build` in the local node container;
   - `composer install --no-dev` in the local composer container.
4. **Upload** to `~/deploy-cache/<project>-<env>` on the server. The site isn't touched yet.
5. **Preview** of the changes to the live folder, and a confirmation.
6. **Backup** of the deployed code in `~/deploy-backups` (the last 5 are kept).
7. **Sync** into the live folder with `sudo rsync`, limited to:
   `docker-compose*.yml`, `docker/`, `wp-config.php`, `uploads.ini` and the theme
   (plus any plugin tracked in git).
   - WordPress core, plugins, uploads, `.env`, logs and `.htpasswd` are **never** changed or deleted.
   - Files removed locally are deleted, but only inside those paths (`--no-delete` keeps them).
8. **Server steps:**
   - removes `public/hot`;
   - sets the theme to `www-data:www-data`, folders 755 and files 644;
   - runs `docker compose up -d` if a compose file changed, or restarts `wordpress` if
     `wp-config.php` / `uploads.ini` changed (single-file bind mounts);
   - WP-CLI: `wp acorn optimize:clear`, `wp acorn optimize`, `wp rewrite flush`, `wp cache flush`.
9. **Health check** of `health_paths` (with basic auth if `site_user` is set). It warns if a
   page loads assets from the Vite dev server or still mentions the local URL.

## Content (optional)

Content lives in the database and in `wp-content/uploads`, not in git.

- `--push-uploads`: copies local media to the server. Additive: nothing on the server is deleted.
- `--push-db`: **replaces** the server's database with the local one.
  - Backs up the server's database first (`~/deploy-backups/*-db.sql.gz`).
  - Search-replaces the local `WORDPRESS_HOME` with the server's (https, http, JSON-escaped and
    protocol-relative forms).
  - Asks you to type the environment name. To production it never runs with `--yes`.
  - Users are replaced too: log in with your local accounts afterwards.
- `--skip-code`: only the content, no code deploy.

```bash
python3 deploy.py --env staging --push-uploads --push-db
```

## Rollback

```bash
python3 deploy.py --env staging --list-backups
python3 deploy.py --env staging --rollback                 # latest code backup
python3 deploy.py --env staging --rollback <file.tar.gz>
```

A rollback restores the deployed code exactly as it was. The database and media are not
touched. To restore a database backup on the server:

```bash
gunzip -c ~/deploy-backups/<file>-db.sql.gz | docker compose run --rm --no-deps -T wpcli db import -
```

## Settings: deploy.ini

The first run asks for the SSH host and the server folder and offers to save them in
`deploy.ini`. See `deploy.ini.example` for every option.

`deploy.ini` is git-ignored. If you store a password in it, it is set to mode 600.

Passwords are better kept in environment variables:

- `DEPLOY_SUDO_PASSWORD`: sudo on the server, if it asks for one;
- `DEPLOY_SITE_PASSWORD`: the site's basic auth, for the health check.

## Server requirements

- The project already set up in its folder (`/data/webs/<project>`), with its `.env`
  (`WORDPRESS_HOME` without a port, `WORDPRESS_THEMENAME`, no `dev` in `COMPOSE_PROFILES`),
  and the stack started with `docker-compose.yml` + `docker-compose.remote.yml`.
- `rsync` installed, and an SSH user that is root or can `sudo`.
- ACF Pro (and any other plugin) installed on the server: plugins aren't deployed unless
  they're tracked in git.
