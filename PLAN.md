# PLAN: Drupal 11 / PHP 8.4 upgrade for `yse_paragraphs_promoter`

> Generated 2026-12-24 from the scans in the workspace's `INPROGRESS/scans/yse_paragraphs_promoter/` (phpstan level 2 + deprecations, phpcs Drupal/DrupalPractice/PHPCompatibility, rector dry-run, PHP 8.4 lint, Composer resolution and a Kernel install/uninstall smoke test on Drupal 11.5.1; 10.6.24 results are kept for reference only). **Target: Drupal `^11.5` only, released as `v3.0.0`.** This file is a plan only. No code was changed. Overall programme: `INPROGRESS/D11 UPGRADE TRACKER.md`.

## 1. Summary

- **What it does:** Plugin to override paragraph behavior options when options are set on a from_library type paragraph.
- **Size:** ~263 lines of PHP (excluding tests) → **S**
- **Risk:** Medium
- **Execution wave:** Wave 3 (contrib-heavy)

## 2. Current state

| Item | Value |
|---|---|
| `core_version_requirement` | `^9 || ^10` |
| info.yml `version:` | `(none)` (becomes `v3.0.0`) |
| Latest git tag | `v2.0.4` |
| composer.json `require` | `{}` |
| info.yml dependencies | `paragraphs:paragraphs`, `yse_a_promoterhook:yse_a_promoterhook` |
| Submodule `yse_a_promoterhook` | `^9 || ^10`; deps: `paragraphs:paragraphs` |
| Composer resolve on D11.5 | resolves |
| Composer resolve on D10.6 (reference only) | resolves |
| Install smoke `yse_paragraphs_promoter` D11.5 / D10.6 (reference) | **FAIL** / FAIL |
| Install smoke `yse_a_promoterhook` D11.5 / D10.6 (reference) | **pass** / pass |
| Uncommitted in working tree | none (ignoring `.DS_Store`) |

Smoke-test failures (the harness forces `core_incompatible: FALSE`, so these are code/config problems, not the version constraint; a failure on both cores is pre-existing):

- `yse_paragraphs_promoter` on D11.5: `Drupal\Core\Config\Schema\ConfigSchemaAlterException: Invoking hook_config_schema_info_alter() has added (paragraphs.paragraphs_type.*.third_party.paragraphs_library) schema definitions`
- `yse_paragraphs_promoter` on D10.6: `Drupal\Core\Config\Schema\ConfigSchemaAlterException: Invoking hook_config_schema_info_alter() has added (paragraphs.paragraphs_type.*.third_party.paragraphs_library) schema definitions`

## 3. Target

- `core_version_requirement: ^11.5` for the module **and each submodule**
- PHP 8.3 and 8.4: no deprecations under `php -l` / PHPCompatibility `testVersion 8.3-`
- phpstan level 2 with deprecation rules: **0 errors** (other than justified ignores)
- phpcs `Drupal,DrupalPractice`: **0 errors**; remaining warnings listed and justified
- info.yml `version: v3.0.0` (module and each submodule); released as tag `v3.0.0`
- Installs and uninstalls cleanly on D11.5; existing tests pass
- Drupal 10 is **out of scope**: no `DeprecationHelper` BC wrappers; call the D11 APIs directly
- Hooks may stay procedural; converting to `#[Hook]` classes is optional and not required for 3.0.0

## 4. Blockers

- **Install fails on D10.6 and D11.5** (pre-existing): `hook_config_schema_info_alter()` *adds* `paragraphs.paragraphs_type.*.third_party.paragraphs_library` (yse_paragraphs_promoter.module:43) when paragraphs_library is not installed, which core forbids (`ConfigSchemaAlterException`).

## 5. Required changes

### 5.1 `info.yml` and `composer.json`

- [ ] `core_version_requirement: ^11.5` (also in `modules/yse_a_promoterhook/yse_a_promoterhook.info.yml`)
- [ ] `version: v3.0.0` (also in `modules/yse_a_promoterhook/yse_a_promoterhook.info.yml`) (set by hand; replaces the tagbump step)
- [ ] Declare `paragraphs:paragraphs_library` so the schema being altered exists, **or** guard the alter with `isset($definitions['paragraphs.paragraphs_type.*.third_party.paragraphs_library'])`.
- [ ] Submodule `modules/yse_a_promoterhook`: same core constraint bump and `version: v3.0.0`; `paragraphs:paragraphs` already declared.
- [ ] composer.json `require`: `"drupal/core": "^11.5"`; `"drupal/paragraphs": "^1"  (resolved 1.23.0)`; `"php": ">=8.3"`
- [ ] composer.json currently has an empty `require`, so add the entries above (the type stays `drupal-custom-module`).

### 5.2 Deprecations (Drupal core / contrib)

phpstan reports no deprecated API usage.

### 5.3 PHP 8.4

No PHP 8.4 deprecations found by `php -l` (8.4.29), phpstan or PHPCompatibility.

### 5.4 Repo-specific fixes (manual)

- [ ] phpstan: `FormInterface::getEntity()` (yse_paragraphs_promoter.module:53): `@var \Drupal\Core\Entity\EntityFormInterface` on the form object; `EntityInterface::$paragraphs` (106-108): type as the library item entity.
- [ ] phpcs: 19 unused `use` statements; 65 errors total.

### Submodule yse_a_promoterhook
  - [ ] `core_version_requirement: ^11.5`, `version: v3.0.0`
  - [ ] phpcs pass (included in parent scan); smoke install already passes on D11.5.


### 5.5 Other phpstan findings

Total **5** at level 2: 0 deprecation, 0 PHP 8.4, 0 unknown class/function or wrong arg count, 4 type-narrowing (undefined method/property on an interface, possibly undefined variable), 0 DI style (`\Drupal` in classes, `new static`), 1 other.

- [ ] Fix type-narrowing findings with `instanceof` guards or `@var` tags; don't widen signatures.
- [ ] DI-style findings (`\Drupal` calls in classes, `new static()`): inject services where cheap, otherwise accept and list in `phpstan.neon` ignoreErrors with a reason.

### 5.6 Coding standards (phpcs)

**65 errors, 21 warnings**; phpcbf can fix **63** automatically. Top sniffs:

| Count | Sniff |
|---:|---|
| 19 | `SlevomatCodingStandard.Namespaces.UnusedUses.UnusedUse` |
| 10 | `Drupal.Commenting.InlineComment.NoSpaceBefore` |
| 9 | `Drupal.Files.LineLength.TooLong` |
| 8 | `Drupal.Files.TxtFileLineLength.TooLong` |
| 6 | `Drupal.Commenting.InlineComment.InvalidEndChar` |
| 6 | `Drupal.Commenting.FunctionComment.Missing` |
| 4 | `Squiz.WhiteSpace.FunctionSpacing.After` |
| 3 | `VariableAnalysis.CodeAnalysis.VariableAnalysis.UnusedVariable` |
| 3 | `Drupal.WhiteSpace.EmptyLines.EmptyLines` |
| 3 | `Drupal.Commenting.InlineComment.NotCapital` |

- [ ] Run `phpcbf` first, then fix the rest by hand.
- [ ] `Drupal.InfoFiles.AutoAddedKeys.Version` (if reported) is an **accepted exception**: the `version:` key is kept on purpose (`v3.0.0` now; `tagbump.sh` uses it for later patch releases).
- [ ] `Drupal.Files.TxtFileLineLength` hits in `.md` files are low priority; wrap README/docs at 80 chars when convenient.

### 5.7 Rector (dry run)

No changes proposed.

## 6. Verification

Run from the harness root (`~/d11-harness`); the shared configs live in the workspace's `INPROGRESS/qa/`.

```bash
/workspace/INPROGRESS/qa/scan.sh yse_paragraphs_promoter     # re-runs lint, phpstan, phpcs, rector into INPROGRESS/scans/yse_paragraphs_promoter/
/opt/qa/stan/vendor/bin/phpstan analyse -c /workspace/INPROGRESS/qa/phpstan.neon --autoload-file vendor/autoload.php web/modules/custom/yse_paragraphs_promoter
/opt/qa/coder/vendor/bin/phpcs --standard=/workspace/INPROGRESS/qa/phpcs.xml /workspace/yse_paragraphs_promoter
SMOKE_MODULES=yse_paragraphs_promoter,yse_a_promoterhook vendor/bin/phpunit -c phpunit.xml web/modules/smoke_harness/tests
```

- [ ] phpstan: 0 errors; phpcs: 0 errors; `php -l` clean on 8.4
- [ ] Composer resolves `slattery/yse_paragraphs_promoter:dev-d11` in the D11 harness
- [ ] Smoke install/uninstall passes on D11.5 for every submodule
- [ ] Manual check: Promote a paragraph to the library with *create ReusableItem node* enabled and confirm the node is created.

Harness caveat: the container's SQLite is 3.40.1, below D11's 3.45 minimum, so the D11 harness has a **harness-only** patch to `SQLITE_MINIMUM_VERSION`. Do the final manual check on a real D11 site (MySQL/MariaDB).

## 7. Release

1. Do the code changes above on this `d11` branch (this PLAN.md is its first commit), including `version: v3.0.0` in info.yml and every submodule's info.yml.
2. From the host: `git push -u origin d11`, open a PR against `main`, review, and merge.
3. **Do not run `tagbump.sh` for this release** (it only bumps the patch number). Tag by hand on `main` after the merge: `git tag -a v3.0.0 -m "version v3.0.0: Drupal ^11.5" && git push origin v3.0.0`.
4. `tagbump.sh` resumes for later fixes (`v3.0.0` → `v3.0.1`, …). Sites still on Drupal 10 must stay on the v2.0.4 line.
