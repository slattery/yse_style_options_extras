# PLAN: Drupal 11 / PHP 8.4 upgrade for `yse_style_options_extras`

> Generated 2026-12-24 from the scans in the workspace's `INPROGRESS/scans/yse_style_options_extras/` (phpstan level 2 + deprecations, phpcs Drupal/DrupalPractice/PHPCompatibility, rector dry-run, PHP 8.4 lint, Composer resolution and a Kernel install/uninstall smoke test on Drupal 11.5.1; 10.6.24 results are kept for reference only). **Target: Drupal `^11.5` only, released as `v3.0.0`.** This file is a plan only. No code was changed. Overall programme: `INPROGRESS/D11 UPGRADE TRACKER.md`.

## 1. Summary

- **What it does:** Adding our own plugin to the style_options paragraph behavior module.
- **Size:** ~845 lines of PHP (excluding tests) → **M**
- **Risk:** Medium
- **Execution wave:** Wave 3 (contrib-heavy)
- Uncommitted: `README.md`, `composer.json` (modified) and `example.style_options.yml` (new). **Commit or stash these before the code pass**; the composer.json changes here must be merged with that local edit.

## 2. Current state

| Item | Value |
|---|---|
| `core_version_requirement` | `^9 || ^10` |
| info.yml `version:` | `v1.2.3` (becomes `v3.0.0`) |
| Latest git tag | `v2.0.4` |
| composer.json `require` | `{"drupal/style_options": "^1.1", "drupal/yaml_editor": "^1.3"}` |
| info.yml dependencies | `style_options:style_options` |
| Composer resolve on D11.5 | resolves |
| Composer resolve on D10.6 (reference only) | resolves (only after disabling Composer's security-advisory block: core 10.6.24 is itself flagged by PKSA-jny8-frgs-hf8q) |
| Install smoke `yse_style_options_extras` D11.5 / D10.6 (reference) | **pass** / pass |
| Uncommitted in working tree | `M README.md`, `M composer.json`, `?? example.style_options.yml` (not touched; not in the d11 commit) |

## 3. Target

- `core_version_requirement: ^11.5`
- PHP 8.3 and 8.4: no deprecations under `php -l` / PHPCompatibility `testVersion 8.3-`
- phpstan level 2 with deprecation rules: **0 errors** (other than justified ignores)
- phpcs `Drupal,DrupalPractice`: **0 errors**; remaining warnings listed and justified
- info.yml `version: v3.0.0`; released as tag `v3.0.0`
- Installs and uninstalls cleanly on D11.5; existing tests pass
- Drupal 10 is **out of scope**: no `DeprecationHelper` BC wrappers; call the D11 APIs directly
- Hooks may stay procedural; converting to `#[Hook]` classes is optional and not required for 3.0.0

## 4. Blockers

- None found. All dependencies resolve on D11.5, and the module installs on it.

## 5. Required changes

### 5.1 `info.yml` and `composer.json`

- [ ] `core_version_requirement: ^11.5`
- [ ] `version: v3.0.0` (set by hand; replaces the tagbump step)
- [ ] composer.json `require`: `"drupal/core": "^11.5"`; `"drupal/style_options": "^1.1"`; `"drupal/yaml_editor": "^1.3"`; `"php": ">=8.3"`

### 5.2 Deprecations (Drupal core / contrib)

phpstan reports no deprecated API usage.

### 5.3 PHP 8.4

No PHP 8.4 deprecations found by `php -l` (8.4.29), phpstan or PHPCompatibility.

### 5.4 Repo-specific fixes (manual)

- [ ] No deprecations found by phpstan or rector. phpcs 137 errors (inline-comment style, line length, 6 unused uses, 5 unused variables).
- [ ] PHPCompatibility `NewTrimCharactersDefault` notice: review flagged `trim()` calls.

### 5.5 Other phpstan findings

Total **6** at level 2: 0 deprecation, 0 PHP 8.4, 0 unknown class/function or wrong arg count, 1 type-narrowing (undefined method/property on an interface, possibly undefined variable), 1 DI style (`\Drupal` in classes, `new static`), 4 other.

- [ ] Fix type-narrowing findings with `instanceof` guards or `@var` tags; don't widen signatures.
- [ ] DI-style findings (`\Drupal` calls in classes, `new static()`): inject services where cheap, otherwise accept and list in `phpstan.neon` ignoreErrors with a reason.

### 5.6 Coding standards (phpcs)

**137 errors, 33 warnings**; phpcbf can fix **120** automatically. Top sniffs:

| Count | Sniff |
|---:|---|
| 23 | `Drupal.Commenting.InlineComment.NoSpaceBefore` |
| 20 | `Drupal.Commenting.InlineComment.NotCapital` |
| 16 | `Drupal.Commenting.InlineComment.InvalidEndChar` |
| 9 | `Drupal.Files.LineLength.TooLong` |
| 6 | `SlevomatCodingStandard.Namespaces.UnusedUses.UnusedUse` |
| 5 | `VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable` |
| 5 | `Squiz.WhiteSpace.FunctionSpacing.After` |
| 5 | `PSR2.Methods.MethodDeclaration.Underscore` |
| 5 | `Drupal.Scope.MethodScope.Missing` |
| 5 | `Drupal.NamingConventions.ValidFunctionName.NotCamelCaps` |

- [ ] Run `phpcbf` first, then fix the rest by hand.
- [ ] `Drupal.InfoFiles.AutoAddedKeys.Version` (if reported) is an **accepted exception**: the `version:` key is kept on purpose (`v3.0.0` now; `tagbump.sh` uses it for later patch releases).
- [ ] `Drupal.Files.TxtFileLineLength` hits in `.md` files are low priority; wrap README/docs at 80 chars when convenient.

### 5.7 Rector (dry run)

No changes proposed.

## 6. Verification

Run from the harness root (`~/d11-harness`); the shared configs live in the workspace's `INPROGRESS/qa/`.

```bash
/workspace/INPROGRESS/qa/scan.sh yse_style_options_extras     # re-runs lint, phpstan, phpcs, rector into INPROGRESS/scans/yse_style_options_extras/
/opt/qa/stan/vendor/bin/phpstan analyse -c /workspace/INPROGRESS/qa/phpstan.neon --autoload-file vendor/autoload.php web/modules/custom/yse_style_options_extras
/opt/qa/coder/vendor/bin/phpcs --standard=/workspace/INPROGRESS/qa/phpcs.xml /workspace/yse_style_options_extras
SMOKE_MODULES=yse_style_options_extras vendor/bin/phpunit -c phpunit.xml web/modules/smoke_harness/tests
```

- [ ] phpstan: 0 errors; phpcs: 0 errors; `php -l` clean on 8.4
- [ ] Composer resolves `slattery/yse_style_options_extras:dev-d11` in the D11 harness
- [ ] Smoke install/uninstall passes on D11.5
- [ ] Manual check: Edit a paragraph with style_options behaviour and confirm the YSE StyleOption plugins appear and apply classes.

Harness caveat: the container's SQLite is 3.40.1, below D11's 3.45 minimum, so the D11 harness has a **harness-only** patch to `SQLITE_MINIMUM_VERSION`. Do the final manual check on a real D11 site (MySQL/MariaDB).

## 7. Release

1. Do the code changes above on this `d11` branch (this PLAN.md is its first commit), including `version: v3.0.0` in info.yml.
2. From the host: `git push -u origin d11`, open a PR against `main`, review, and merge.
3. **Do not run `tagbump.sh` for this release** (it only bumps the patch number). Tag by hand on `main` after the merge: `git tag -a v3.0.0 -m "version v3.0.0: Drupal ^11.5" && git push origin v3.0.0`.
4. `tagbump.sh` resumes for later fixes (`v3.0.0` → `v3.0.1`, …). Sites still on Drupal 10 must stay on the v2.0.4 line.
