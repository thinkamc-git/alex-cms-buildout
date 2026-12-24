#!/usr/bin/env bash
# bin/reports.sh — upload client reports and set client passwords.
#
#   bin/reports.sh push     {staging|prod} <client>
#   bin/reports.sh password {staging|prod} <client>
#
# Reports live in reports-content/<client>/ (gitignored; the repo is public)
# and upload to ~/reports-content/<env>/<client>/, outside the webroot.
# push never deletes: set "hidden": true to drop a card from the index, or
# remove the file on the server to take a report down.
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."

usage() { sed -n '4,5p' "$0" | sed 's/^# *//'; exit 2; }
[ $# -eq 3 ] || usage
ACTION="$1"; CLIENT="$3"
case "$2" in
  staging) ENV_NAME=staging;    URL=https://staging.alexmchong.ca ;;
  prod)    ENV_NAME=production; URL=https://alexmchong.ca ;;
  *) usage ;;
esac
[[ "$CLIENT" =~ ^[a-z0-9][a-z0-9-]*$ ]] || { echo "Client must be lowercase-hyphenated."; exit 2; }
SRC="reports-content/$CLIENT"
DEST="reports-content/$ENV_NAME/$CLIENT"

case "$ACTION" in
  push)
    [ -d "$SRC" ] || { echo "Missing folder: $SRC"; exit 1; }
    for f in "$SRC"/*.json; do
      python3 -m json.tool "$f" >/dev/null || { echo "Invalid JSON: $f"; exit 1; }
    done
    for f in "$SRC"/*.html; do
      n="$(basename "$f" .html)"
      [[ "$n" =~ ^[a-z0-9][a-z0-9-]*$ ]] || { echo "Rename to lowercase-hyphenated: $f"; exit 1; }
      [ -f "$SRC/$n.json" ] || { echo "Missing $SRC/$n.json"; exit 1; }
    done
    ssh alexmchong-ca "umask 077; mkdir -p '$DEST'"
    rsync -av --include='*.html' --include='*.json' --include='_logo.svg' --exclude='*' "$SRC/" "alexmchong-ca:$DEST/"
    echo "==> $URL/reports/$CLIENT/"
    ;;
  password)
    read -rsp "New password for $CLIENT ($2): " PW; echo
    read -rsp "Again: " PW2; echo
    [ "$PW" = "$PW2" ] || { echo "Passwords don't match."; exit 1; }
    [ "${#PW}" -ge 10 ] || { echo "Use at least 10 characters."; exit 1; }
    # Sent over SSH stdin, so it never appears in a command line or a log.
    printf '%s' "$PW" | ssh alexmchong-ca "umask 077; mkdir -p '$DEST' && php -r 'echo password_hash(stream_get_contents(STDIN), PASSWORD_DEFAULT);' > '$DEST/_password.hash.new' && mv '$DEST/_password.hash.new' '$DEST/_password.hash'"
    echo "==> Password set. Anyone signed in with the old one must sign in again."
    ;;
  *) usage ;;
esac
