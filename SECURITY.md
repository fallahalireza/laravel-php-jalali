# Security Policy

## Supported versions

| Version | Supported |
|---------|-----------|
| 1.x     | ✅        |

## Reporting a vulnerability

Please report security issues privately using GitHub's **Security → Report a vulnerability**
feature on the repository (or a private security advisory). Do not open a public issue for
security problems.

The package performs pure date arithmetic and parsing. It has no network access, no
filesystem writes, no shell execution and no dynamic code evaluation at runtime.

## Scope

In scope:

- Crashes or fatal errors reachable from untrusted user input passed to `parse()`,
  `fromFormat()`, validation rules or casts.
- ReDoS / excessive CPU or memory consumption from adversarial input strings or patterns.
- Incorrect validation accepting invalid dates or rejecting valid ones.

Out of scope:

- Behavior of optional third-party packages used only in `require-dev` (differential
  tests and benchmarks).
- Misuse of the API that requires passing trusted PHP objects/callables.

## Supported runtime

Security fixes target the versions advertised in `composer.json` (PHP `^8.3`, Laravel
11–13 for the optional integration).
