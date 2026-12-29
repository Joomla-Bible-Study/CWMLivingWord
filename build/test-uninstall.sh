#!/usr/bin/env bash
#
# Uninstall release test.
#
# Removes pkg_cwmreadingplans from every role=test install while another scripture
# consumer is registered, then checks that the shared scripture stack and its
# data survived. CWM Reading Plans and Proclaim share lib_cwmscripture, its plugins and
# its tables, and removing one must not take them from the other.
#
# Installs the built package first, so it runs on its own as well as after the
# upgrade phase. It leaves the site without CWM Reading Plans, so test-release.sh runs
# it last; the next run's cwm-reset-testsite rebuilds the site.
#
# Run via: composer test:uninstall
#
# @package  Cwmreadingplans.Build
# @since    __DEPLOY_VERSION__

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

BIN="libraries/vendor/bin"

# shellcheck source=build/gate-versions.sh
. "$ROOT/build/gate-versions.sh"
gate_resolve_versions || exit 1

ZIP="build/dist/pkg_cwmreadingplans-${ARTIFACT_VERSION}.zip"

echo "========================================================================"
echo " UNINSTALL TEST — pkg_cwmreadingplans ${RELEASE_VERSION}${LABEL_NOTE}"
echo "========================================================================"

if [ ! -f "$ZIP" ]; then
    echo "-- [1/3] build package ${ARTIFACT_VERSION}"
    composer build -- --version "$ARTIFACT_VERSION"

    if [ ! -f "$ZIP" ]; then
        echo "ERROR: expected build artifact not found: $ZIP" >&2
        exit 1
    fi
else
    echo "-- [1/3] package ${ARTIFACT_VERSION} already built"
fi

echo "-- [2/3] install ${ZIP}"
"$BIN/cwm-install-zip" --zip "$ZIP"

echo "-- [3/3] remove pkg_cwmreadingplans and check the scripture stack survived"
php build/verify-uninstall.php
