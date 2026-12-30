# Getting started

## Install

Kiyosaki requires PHP 8.5, Composer 2 and the cURL, JSON, PDO and PDO SQLite
extensions.

```bash
composer install
php bin/kiyosaki database:stats
```

The default database is `database/kiyosaki.sqlite`. To isolate experiments or
use an application-owned database, set an explicit path:

```bash
KIYOSAKI_DATABASE_PATH=/absolute/path/loto.sqlite php bin/kiyosaki database:stats
```

The schema is created automatically for a new file. Kiyosaki does not load a
`.env` file.

## Development

```bash
composer run check
python -m pip install --requirement docs/requirements.txt
sphinx-build --fail-on-warning --builder html docs docs/_build/html
```

The test suite uses generated temporary SQLite files for writes and verifies
the bundled database read-only by its record counts.
HTTP integration tests need `proc_open` and permission to bind a PHP server
to an ephemeral port on `127.0.0.1`. They run without external services.

GitHub Actions also extracts a Git source archive, installs production
dependencies from `composer.lock`, verifies Composer can autoload a public
library class, and runs `database:stats` against the bundled SQLite snapshot.
