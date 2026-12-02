# wp-scaffold-plugin

Template pack for [`wp scaffold template`](https://github.com/camaleaun/wpcli-scaffold-template-command).

Generates an opinionated WordPress plugin skeleton based on the camaleaun convention — PSR-4 `src/` layout, DI container, unit-only PHPUnit bootstrap, PHPStan level 6, PHPCS/WPCS.

## Usage

```bash
wp scaffold template camaleaun/wp-scaffold-plugin my-plugin
wp scaffold template camaleaun/wp-scaffold-plugin my-plugin --plugin_author="Gilberto Tavares" --activate
wp scaffold template camaleaun/wp-scaffold-plugin my-plugin --skip-tests
wp scaffold template camaleaun/wp-scaffold-plugin my-plugin --ci=gitlab   # github (default), gitlab, circle, bitbucket
wp scaffold template camaleaun/wp-scaffold-plugin@v1.1.0 my-plugin       # pin a release
```

## Generated names

Everything is derived from the slug unless `--plugin_name` is passed. For `my-plugin`:

| Value | Result |
|---|---|
| Plugin name | `My Plugin` |
| PHP namespace (`src/`) | `My\Plugin` |
| Test namespace (`tests/`) | `My\Plugin\Tests` |
| `@package` | `My_Plugin` |
| Constant prefix | `MY_PLUGIN` (`MY_PLUGIN_VERSION`, `MY_PLUGIN_PATH`, ...) |
| Text domain | `my-plugin` |

Each space-separated word of the plugin name becomes a namespace segment, cleaned up to a valid PHP identifier (`--plugin_name="My-Plugin"` gives `MyPlugin`).

## CI providers

`--ci` selects one file:

| `--ci` | File |
|---|---|
| `github` (default) | `.github/workflows/tests.yml` |
| `gitlab` | `.gitlab-ci.yml` |
| `circle` | `.circleci/config.yml` |
| `bitbucket` | `bitbucket-pipelines.yml` |

Each one installs the Composer dependencies and runs PHPUnit (PHP 8.1, 8.2 and 8.3), PHPStan and PHPCS (`composer test`, `composer analyse`, `composer lint`).

## Template spec: `scaffold.yml`

The `scaffold.yml` file declares everything the engine needs:

| Key | Purpose |
|---|---|
| `parameters` | CLI flags exposed to the user (`--plugin_name`, etc.) with defaults |
| `computed.php` | Values derived from other variables (namespace, const prefix, escaped variants for JSON and PHP strings) |
| `files.core` | Always generated |
| `files.tests` | Skipped when `--skip-tests` |
| `files.ci` | One file selected by `--ci=<provider>` |

## Forking

Clone this repo, edit the `.mustache` files or `scaffold.yml`, then:

```bash
wp scaffold template your-org/wp-scaffold-plugin my-plugin
```
