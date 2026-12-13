# Contribution Guide

Thank you for considering contributing to Laravel Sitemap Filament Media Library! Please review the following guidelines before submitting a pull request.

For significant changes, please open an issue first so we can discuss the approach.

## Process

1. Fork the project
2. Create a new branch
3. Code, test, commit, and push
4. Open a pull request detailing your changes

## Guidelines

- Ensure the coding style passes by running `composer lint`.
- Send a coherent commit history, making sure each commit in your pull request is meaningful.
- You may need to [rebase](https://git-scm.com/book/en/v2/Git-Branching-Rebasing) to avoid merge conflicts.
- Please remember that we follow [SemVer](http://semver.org/).

## Setup

Clone your fork, then install the dev dependencies. The tests require the PHP GD
extension and the commercial `ralphjsmit/laravel-filament-media-library` package.
Add your credentials for `satis.ralphjsmit.com` to a git-ignored `auth.json` first:

```json
{
    "http-basic": {
        "satis.ralphjsmit.com": {
            "username": "your-email",
            "password": "your-license-key"
        }
    }
}
```

```bash
composer install
```

CI reads the credentials from the `FILAMENT_MEDIA_LIBRARY_USERNAME` and
`FILAMENT_MEDIA_LIBRARY_PASSWORD` repository secrets using the plugin's documented
`composer config http-basic.satis.ralphjsmit.com` command before installing
dependencies. The generated `auth.json` is git-ignored. Pull requests from forks
cannot run the test suite because they do not have access to these secrets.

## Lint

Lint your code:

```bash
composer lint
```

## Tests

Run all tests:

```bash
composer test
```
