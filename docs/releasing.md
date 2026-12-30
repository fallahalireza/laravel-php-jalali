# Releasing

Maintainers should follow this checklist for every release.

## Pre-release checks

```bash
composer validate --strict
composer test
composer analyse
composer lint
```

All must pass. New calendar or parser behaviour must have corresponding spec vectors and
tests.

## Prepare the release

1. Update `CHANGELOG.md` under a new version heading, following
   [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and
   [Semantic Versioning](https://semver.org/spec/v2.0.0.html).
2. Update the version in `composer.json` if your release process tracks it there (Packagist
   derives versions from Git tags).
3. Commit the changes with a clear message.

## Tag and push

```bash
git tag v0.1.0
git push origin main
git push origin v0.1.0
```

## Publish

- **Packagist:** submit `https://github.com/alirezafallah/laravel-php-jalali` once at
  `https://packagist.org/packages/submit`. After that, the Packagist GitHub webhook
  publishes each new tag automatically.
- Verify the package page, README rendering and installation:

  ```bash
  composer show alirezafallah/laravel-php-jalali
  ```

- Create a GitHub release from the tag with the relevant changelog section. If the package
  is not yet registered on Packagist, use the path repository instructions in
  [Installation and setup](installation-and-setup.md) until publication.
