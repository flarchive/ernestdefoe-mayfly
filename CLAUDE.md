# Mayfly: working rules

- Commit straight to `main`. Never open a pull request on this repo. Commit subjects are `feat:` / `fix:`.
- `js/dist` is committed and is what forums load: after any change under `js/src`, `npm run build` in `js/` (from a fresh `npm ci`) and commit the bundle.
- Nothing is released or announced until Ernest has tested it on dev and said so; every change goes to the Command Center first. New extension: dev + showcase.ernestdefoe.online only.
- The scope: `~/github/scopes/ephemeral-messages/SCOPE.md` (source: oliverbates, Discuss d/40490; thank them in the announcement).
- Floxum 100 from the first commit (`~/claude-memory/floxum_100_checklist.md`); run pre-floxum + ship-check before any release.
- Tests: `composer test:setup` then `composer test`. Without DB_DRIVER they run on SQLite (which does NOT enforce foreign keys); MySQL and PostgreSQL runs need the driver set and confirmed in `vendor/flarum/testing/src/integration/tmp/config.php`. Use `DB_PREFIX=dev_`.
- Deletion only ever runs from the scheduled `mayfly:purge`, never in a request. A disappearing message must leave no copy in our own extensions' tables: anything that copies message text listens to `Event\MessagesExpiring` (see `src/Copies`).
