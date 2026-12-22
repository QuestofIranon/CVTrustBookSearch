#!/usr/bin/env bash
set -eo pipefail

git diff --name-only -z --find-renames --diff-filter=ACMR "${1:-origin/main}...HEAD" -- \
    'resources/js/*.js' 'resources/js/*.ts' 'resources/js/*.vue' |
    xargs -0 -r node_modules/.bin/eslint --max-warnings 0 --
