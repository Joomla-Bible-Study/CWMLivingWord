#!/usr/bin/env bash
#
# Full release gate: clean install, upgrade from the last release,
# accessibility, API acceptance, then removal.
#
# Runs both suites even when the first fails, then reports. A composer script
# array (["@test:install", "@test:upgrade"]) stops at the first non-zero exit,
# which meant a known registration drift hid the upgrade run entirely — and the
# upgrade path is the half that carries real users.
#
# Run via: composer test:release
#
# @package  Cwmreadingplans.Build
# @since    __DEPLOY_VERSION__

set -uo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

FAILED=()
SKIPPED=()

# Exit 3 from a phase means "not applicable here", not "passed" and not
# "failed" — see the note in test-upgrade.sh. Reported loudly at the end so a
# skipped phase can never be mistaken for a green one.
run_phase() {
    local label="$1"
    shift

    "$@"
    local status=$?

    if [ "$status" -eq 0 ]; then
        return 0
    fi

    if [ "$status" -eq 3 ]; then
        SKIPPED+=("$label")

        return 0
    fi

    FAILED+=("$label")
}

echo "########################################################################"
echo "# 1/5  CLEAN INSTALL"
echo "########################################################################"
run_phase "clean install" bash build/test-install.sh

echo
echo "########################################################################"
echo "# 2/5  UPGRADE FROM LAST RELEASE"
echo "########################################################################"
run_phase "upgrade" bash build/test-upgrade.sh

echo
echo "########################################################################"
echo "# 3/5  ACCESSIBILITY (WCAG 2.2 AA)"
echo "########################################################################"
run_phase "accessibility" npm run --silent test:a11y

echo
echo "########################################################################"
echo "# 4/5  API ACCEPTANCE"
echo "########################################################################"
run_phase "api acceptance" npm run --silent test:api

# Last: it removes CWM Reading Plans from the test site.
echo
echo "########################################################################"
echo "# 5/5  UNINSTALL LEAVES THE SCRIPTURE STACK"
echo "########################################################################"
run_phase "uninstall" bash build/test-uninstall.sh

echo
echo "========================================================================"

for s in "${SKIPPED[@]:-}"; do
    [ -n "$s" ] && echo " SKIPPED (not applicable): ${s}"
done

if [ ${#FAILED[@]} -gt 0 ]; then
    echo " RELEASE GATE FAILED:"
    for f in "${FAILED[@]}"; do
        echo "   - ${f}"
    done
    echo "========================================================================"
    exit 1
fi

if [ ${#SKIPPED[@]} -gt 0 ]; then
    echo " RELEASE GATE PASSED — with the phase(s) above not applicable."
else
    echo " RELEASE GATE PASSED — install, upgrade, accessibility, API and uninstall all verified."
fi

echo "========================================================================"
