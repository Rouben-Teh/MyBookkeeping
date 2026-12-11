Lightweight PHP Backend

- Uses a PDO database abstraction with SQLite and PostgreSQL (Supabase) drivers.
- Defaults to SQLite (`bookkeeping.sqlite`). Set `DB_DRIVER=pgsql` to connect to Supabase PostgreSQL.
- Initialize the configured database with: `php db_init.php`.
- Start the built-in PHP server:

```bash
php -S localhost:8000
# or
php -S 0.0.0.0:8000
```

Main scripts:

- `api.php` - main API entry point
- `db.php` - database connection entry point
- `database/` - connection abstraction, driver implementation, and per-driver schemas
- `database/schema/postgresql.sql` - initial PostgreSQL schema for `mybookkeeping`
- `sqlite_tools/` - SQLite-only legacy migration scripts; do not use these against Supabase
- `llm_tools.php` - LLM-related functionality
- `categories.php` - bookkeeping categories used by agent features

Database configuration:

1. Copy `.env.example` to `.env` if you use file-based configuration.
2. Leave `DB_DRIVER=sqlite` and set `DB_SQLITE_PATH` for local SQLite use.
3. For Supabase, set `DB_DRIVER=pgsql`, then provide the PostgreSQL host, database,
   username, password, and SSL mode. The connection uses the `mybookkeeping`
   PostgreSQL schema as its search path.
4. Ensure PHP has the `pdo_sqlite` extension for SQLite or `pdo_pgsql` for Supabase.

The Supabase database must have the tables and types represented by
`database/schema/postgresql.sql`. Its `synced`, `deleted`, and `is_revoked` columns
are integer flags (`SMALLINT`) to preserve the API's existing `0`/`1` behavior.
The initializer uses `CREATE TABLE IF NOT EXISTS`; it does not migrate or alter
existing tables. Review existing Supabase tables before relying on this schema.

`php db_init.php` initializes whichever backend is selected by `DB_DRIVER`.
PostgreSQL initialization creates the `mybookkeeping` schema if it does not exist;
the configured database role therefore needs permission to create it, or it must
already exist. The separate scripts under `sqlite_tools/` are SQLite-specific.

## Docker and Render deployment

The Docker image runs Apache on port `10000`, includes the PDO drivers for SQLite
and PostgreSQL, and is built for `linux/amd64` by GitHub Actions. The workflow at
`../.github/workflows/deploy-php-api.yml` pushes `latest` and commit-SHA tags to
GitHub Container Registry (GHCR). When `RENDER_DEPLOY_HOOK` is configured, it
also tells Render to deploy that exact commit image.

To set it up:

1. Push this workflow to the `main` or `master` branch. It builds and publishes
   `ghcr.io/<owner>/<repository>`.
2. In Render, create a Web Service using **Existing Image** and that GHCR image
   with the `latest` tag. If the package is private, add a GHCR credential to
   Render with a GitHub token that has `read:packages` access.
3. Configure the service's environment variables. For production, use a durable
   PostgreSQL database (for example Supabase) and set `DB_DRIVER=pgsql` plus
   the `DB_PGSQL_*` connection values. SQLite files inside a Render container
   are not durable across deploys or restarts unless you configure a persistent
   disk and point `DB_SQLITE_PATH` to a writable path on that disk.
4. After the Render service is created, copy its deploy hook URL into the
   GitHub repository secret `RENDER_DEPLOY_HOOK` (**Settings → Secrets and
   variables → Actions**). Future pushes of `php_api/` to `main` or `master`
   build a new image and trigger a deploy. Until the secret is set, the workflow
   will publish the image and show a warning instead of deploying it.

Initialize the PostgreSQL schema before using the API, for example by running
`php db_init.php` with the production database configuration or by configuring
an appropriate Render pre-deploy command. The initializer creates missing
tables; it does not migrate existing ones.

API Endpoints:

All requests use `api.php?action=...`.

- `POST api.php?action=register`
  - Request body JSON: `{ "email": "...", "password": "..." }`
  - Registers a new account.

- `POST api.php?action=login`
  - Request body JSON: `{ "email": "...", "password": "...", "device_type": "..." }`
  - Returns `id` and `token`.

- `POST api.php?action=logout`
  - Requires authentication token.
  - Revokes the current token.

- `GET api.php?action=list`
  - Requires authentication token.
  - Returns all transactions for the authenticated user.

- `POST api.php?action=month-list`
  - Requires authentication token.
  - Request body JSON: `{ "start": "...", "end": "..." }`
  - Returns transactions in the specified date range.

- `POST api.php?action=add`
  - Requires authentication token.
  - Request body JSON: `{ "id": "...", "category": "...", "amount": 0.0, "note": "...", "timestamp": 1234567890000 }`
  - Adds a new transaction.

- `POST api.php?action=delete`
  - Requires authentication token.
  - Request body JSON: `{ "id": "..." }`
  - Deletes a transaction if it belongs to the authenticated user.

- `POST api.php?action=soft-delete`
  - Requires authentication token.
  - Request body JSON: `{ "id": "..." }`
  - Marks a transaction as deleted without removing it from the database.

- `POST api.php?action=sync`
  - Requires authentication token.
  - Request body JSON: `{ "id": "...", "category": "...", "amount": 0.0, "note": "...", "timestamp": 1234567890000, "deleted": false }`
  - Inserts or updates a transaction record for sync.

- `POST api.php?action=chat`
  - Requires authentication token.
  - Request body JSON: `{ "message": "..." }`
  - Calls the LLM chat endpoint and returns a response.

- `POST api.php?action=get_chat_history`
  - Requires authentication token.
  - Returns stored LLM chat history.

Authentication:

- Pass `token` as a query parameter, POST body field, or `Authorization: Bearer <token>` header.
- Most endpoints require a valid user token except `register` and `login`.
