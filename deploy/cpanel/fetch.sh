#!/usr/bin/env bash
# Fetches a newly published version from GitHub Releases into incoming/, where cron.sh installs it like a
# hand-uploaded one. Called by cron.sh every minute; looks at GitHub at most every 5 minutes.
#
#   Publish: GitHub → Actions → Package release → Run workflow, with "go_live" ticked.
#   Stop it: create an empty file named NO-AUTO-UPDATE in incoming/ (delete the file to start again).
#
# Each version is taken once (shared/.fetched-releases), so a rollback stays rolled back. No password is
# needed while the repository is public; if it becomes private, nothing is fetched and uploads by hand go on.
set -uo pipefail

APP_DIR="${APP_DIR:?}"
INCOMING="$APP_DIR/incoming"
SOURCE="https://github.com/${UPDATE_REPOSITORY:-nashsukri/megainspire}/releases/latest/download"
SEEN="$APP_DIR/shared/.fetched-releases"
CHECKED="$APP_DIR/shared/.last-fetch-check"

[[ -d "$APP_DIR/current" && ! -e "$INCOMING/NO-AUTO-UPDATE" ]] || exit 0
[[ -z "$(find "$CHECKED" -mmin -5 2>/dev/null)" ]] || exit 0
[[ -z "$(find "$INCOMING" -maxdepth 1 -name '*.tar.gz' -print -quit)" ]] || exit 0
touch "$CHECKED"

log() { printf '%s  %s\n' "$(date '+%Y-%m-%d %H:%M')" "$*" > "$INCOMING/fetch-log.txt"; }
get() { curl --fail --silent --show-error --location --proto '=https' --proto-redir '=https' --connect-timeout 15 "$@" 2>&1; }

# release.txt holds one line, as sha256sum writes it: "<checksum>  megainspire-release-<commit>.tar.gz".
if ! line="$(get --max-time 30 --max-filesize 1000 "$SOURCE/release.txt")"; then
    log "No published version found on GitHub: ${line:0:200}"
    exit 0
fi
if [[ ! "$line" =~ ^([0-9a-f]{64})\ \ (megainspire-release-[0-9a-f]{7,40}\.tar\.gz)$ ]]; then
    log "The published version has no valid release.txt; nothing was fetched."
    exit 0
fi
checksum="${BASH_REMATCH[1]}"
name="${BASH_REMATCH[2]}"
if grep -qxF "$checksum" "$SEEN" 2>/dev/null; then
    log "Up to date: $name was already fetched."
    exit 0
fi

# .part files are ignored by cron.sh, so an unfinished download is never installed.
part="$INCOMING/$name.part"
if ! error="$(get --max-time 600 --max-filesize 200000000 --output "$part" "$SOURCE/$name")"; then
    rm -f "$part"
    log "Could not download $name, will try again: ${error:0:200}"
    exit 0
fi
echo "$checksum" >> "$SEEN"
if [[ "$(sha256sum "$part" | cut -d ' ' -f 1)" != "$checksum" ]]; then
    rm -f "$part"
    log "REFUSED: $name does not match its checksum. The live site is unchanged; publish the version again."
    exit 0
fi
mv "$part" "$INCOMING/$name"
log "Fetched $name from GitHub; it is installed within 2 minutes (see STATUS.txt)."
