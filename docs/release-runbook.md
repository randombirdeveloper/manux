# Manux Release Platform Runbook

This document defines the procedures for creating, validating, signing, releasing, and rolling back official Manux releases.

---

## 1. Single Source of Truth

The canonical release metadata is stored in `release/manifest.json`.
No version numbers may be hardcoded in application source files.

Key attributes:
- `version`: Canonical SemVer string (e.g., `3.0.0`)
- `releaseChannel`: `stable`, `rc`, `beta`, `alpha`
- `extensionContractVersion`: Expected contract version for extensions (e.g., `3.0`)
- `databaseSchemaVersion`: Latest migration batch number
- `themes`: Canonical theme version mappings
- `officialExtensions`: Canonical official extension versions

---

## 2. Pre-Release Validation

Before building any release candidate or GA release, run:

```bash
php bin/console release:validate
```

The validation command verifies:
- `release/manifest.json` conforms to `release/schema/release-manifest.schema.json`.
- `package.json` version matches canonical manifest.
- `CHANGELOG.md` contains an entry for the release version.
- All theme `theme.json` versions match the manifest.
- All official extension `extension.json` versions match the manifest.

---

## 3. Version Bumping

To bump version across manifest and reflected files:

```bash
php bin/console release:version 3.0.0 --channel=stable
```

---

## 4. Deterministic Build and Signing

Releases are built in clean temporary staging directories.

### Requirements:
- `MANUX_RELEASE_PRIVATE_KEY`: Active Ed25519 private key.
- `SOURCE_DATE_EPOCH`: Commit timestamp in epoch seconds (e.g., `git log -1 --pretty=%ct`).

### Execution:

```bash
export SOURCE_DATE_EPOCH=$(git log -1 --pretty=%ct)
export MANUX_RELEASE_PRIVATE_KEY="..."
php bin/console release:build --staging-dir=storage/staging/release-3.0.0
```

Produced artifacts:
1. `manux-shared-hosting-3.0.0.zip`: Core production forum package.
2. `extensions/*.zip`: Canonical signed official extension packages.
3. `checksums.sha256`: SHA-256 digests for all generated packages.
4. `bom.json`: CycloneDX 1.5 Software Bill of Materials (SBOM).
5. `provenance.json`: Signed release provenance metadata.

---

## 5. Independent Reproducibility Verification

To verify that the build is 100% reproducible:

```bash
export SOURCE_DATE_EPOCH=1700000000
export MANUX_RELEASE_PRIVATE_KEY="..."

php scripts/build-release.php --staging-dir=storage/staging/build-a
php scripts/build-release.php --staging-dir=storage/staging/build-b

diff -u storage/staging/build-a/checksums.sha256 storage/staging/build-b/checksums.sha256
```

If the diff is empty, the release is deterministic and verified.

---

## 6. Key Rotation & Revocation

1. Generate a new keypair via `App\Security\ExtensionSigner::generateKeyPair()`.
2. Add the public key to trusted keys map in `App\Security\ExtensionSigner`.
3. If a key is compromised, add its `keyId` to the revoked keys list.
4. Distribute the updated trusted/revoked key manifest with the release.

---

## 7. Emergency Rollback Procedure

If a release artifact contains a critical flaw:
1. Revoke the corresponding release signing key if compromised.
2. In the Extension Marketplace, mark the version status as `yanked` with a reason code.
3. In client installations, trigger the automated transactional rollback via `ExtensionUpdateOrchestrator` or restore the verified backup archive.
