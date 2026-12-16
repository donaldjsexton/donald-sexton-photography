#!/usr/bin/env bash

set -Eeuo pipefail

APP_DIR="${APP_DIR:-/var/www/donald-sexton-photography}"
DEPLOY_BRANCH="${DEPLOY_BRANCH:-main}"
DEPLOY_COMMIT="${DEPLOY_COMMIT:-}"
SOURCE_ARCHIVE="${SOURCE_ARCHIVE:-}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"
NPM_BIN="${NPM_BIN:-npm}"
LOCK_FILE="${LOCK_FILE:-/tmp/donald-sexton-photography-deploy.lock}"
NODE_OPTIONS="${NODE_OPTIONS:---max-old-space-size=512}"
RELEASES_TO_KEEP="${RELEASES_TO_KEEP:-5}"
LEGACY_WORDPRESS_UPLOADS_PATH="${LEGACY_WORDPRESS_UPLOADS_PATH:-}"
WEB_GROUP="${WEB_GROUP:-www-data}"

DEPLOY_MODE=""
DEPLOY_ROOT=""
RELEASE_DIR=""
DEPLOY_SUCCESS=0

log() {
    printf '[deploy] %s\n' "$1"
}

fail() {
    printf '[deploy] ERROR: %s\n' "$1" >&2
    exit 1
}

detect_deploy_mode() {
    if [[ -d "$APP_DIR/releases" && -d "$APP_DIR/shared" ]]; then
        DEPLOY_MODE="releases"
        DEPLOY_ROOT="$APP_DIR"
        return
    fi

    if [[ "$(basename "$APP_DIR")" == "current" && -d "$(dirname "$APP_DIR")/releases" && -d "$(dirname "$APP_DIR")/shared" ]]; then
        DEPLOY_MODE="releases"
        DEPLOY_ROOT="$(cd "$(dirname "$APP_DIR")" && pwd)"
        return
    fi

    if [[ -d "$APP_DIR" ]]; then
        DEPLOY_MODE="in-place"
        DEPLOY_ROOT="$APP_DIR"
        return
    fi

    fail "App directory does not exist: $APP_DIR"
}

cleanup() {
    if [[ -n "$SOURCE_ARCHIVE" && -f "$SOURCE_ARCHIVE" ]]; then
        rm -f "$SOURCE_ARCHIVE"
    fi

    if [[ "${DEPLOY_MODE:-}" == "releases" && "$DEPLOY_SUCCESS" -ne 1 && -n "$RELEASE_DIR" && -d "$RELEASE_DIR" ]]; then
        rm -rf "$RELEASE_DIR"
    fi

    if [[ "${DEPLOY_MODE:-}" == "releases" ]]; then
        if [[ -L "$DEPLOY_ROOT/current" && -f "$DEPLOY_ROOT/current/artisan" ]]; then
            "$PHP_BIN" "$DEPLOY_ROOT/current/artisan" up >/dev/null 2>&1 || true
        fi
        return
    fi

    if [[ -f artisan ]]; then
        "$PHP_BIN" artisan up >/dev/null 2>&1 || true
    fi
}

prepare_release_paths() {
    mkdir -p "$DEPLOY_ROOT/releases" "$DEPLOY_ROOT/shared"

    if [[ ! -f "$DEPLOY_ROOT/shared/.env" && -f "$DEPLOY_ROOT/current/.env" ]]; then
        log "Seeding shared env from the current release"
        cp -fL "$DEPLOY_ROOT/current/.env" "$DEPLOY_ROOT/shared/.env"
    fi

    if [[ ! -d "$DEPLOY_ROOT/shared/storage" && -d "$DEPLOY_ROOT/current/storage" ]]; then
        log "Seeding shared storage from the current release"
        mkdir -p "$DEPLOY_ROOT/shared/storage"
        cp -aL "$DEPLOY_ROOT/current/storage/." "$DEPLOY_ROOT/shared/storage/"
    fi

    mkdir -p \
        "$DEPLOY_ROOT/shared/storage/app/private" \
        "$DEPLOY_ROOT/shared/storage/app/public/og" \
        "$DEPLOY_ROOT/shared/storage/framework/cache/data" \
        "$DEPLOY_ROOT/shared/storage/framework/sessions" \
        "$DEPLOY_ROOT/shared/storage/framework/testing" \
        "$DEPLOY_ROOT/shared/storage/framework/views" \
        "$DEPLOY_ROOT/shared/storage/logs"

    normalize_shared_storage_permissions
}

# PHP-FPM must be able to create directories anywhere under shared storage
# (gallery upload staging, OG image cache, framework caches). Directories in
# this tree are created by the deploy SSH user, so hand the tree to the web
# group, make it group-writable, and mark directories setgid so files created
# at runtime stay group-owned. Every step is best-effort: a failed chgrp (the
# deploy user not being a member of $WEB_GROUP) is logged, not fatal.
normalize_shared_storage_permissions() {
    local storage_dir="$DEPLOY_ROOT/shared/storage"

    if ! chgrp -R "$WEB_GROUP" "$storage_dir" 2>/dev/null; then
        log "WARNING: could not set group '$WEB_GROUP' on $storage_dir; PHP-FPM may be unable to write there. Run 'chown -R :$WEB_GROUP $storage_dir' as root."
    fi

    chmod -R ug+rwX "$storage_dir" 2>/dev/null || \
        log "WARNING: could not make $storage_dir group-writable."

    find "$storage_dir" -type d -exec chmod g+s {} + 2>/dev/null || true
}

# Release deploys replace storage with the shared directory, so files shipped
# in the repo under storage/app/public would otherwise never reach the server.
# Copy them into shared storage first. Existing editor uploads are left in
# place; a shipped file with the same relative path is updated.
seed_shipped_public_media() {
    local source="$RELEASE_DIR/storage/app/public/media"
    local dest="$DEPLOY_ROOT/shared/storage/app/public/media"

    if [[ ! -d "$source" ]]; then
        return
    fi

    mkdir -p "$dest"
    cp -a "$source/." "$dest/"
    # Only the shipped site/ directory. Leave the rest of the media library alone.
    if [[ -d "$dest/site" ]]; then
        find "$dest/site" -type d -exec chmod 0755 {} +
        find "$dest/site" -type f -exec chmod 0644 {} +
    fi
    log "Seeded shipped public media into shared storage"
}

link_shared_paths() {
    [[ -f "$DEPLOY_ROOT/shared/.env" ]] || fail "Missing shared env file: $DEPLOY_ROOT/shared/.env"

    seed_shipped_public_media

    ln -sfn "$DEPLOY_ROOT/shared/.env" "$RELEASE_DIR/.env"

    rm -rf "$RELEASE_DIR/storage"
    ln -sfn "$DEPLOY_ROOT/shared/storage" "$RELEASE_DIR/storage"

    mkdir -p "$RELEASE_DIR/bootstrap/cache"
}

resolve_legacy_uploads_source() {
    if [[ -n "$LEGACY_WORDPRESS_UPLOADS_PATH" ]]; then
        printf '%s\n' "$LEGACY_WORDPRESS_UPLOADS_PATH"
        return
    fi

    if [[ "$DEPLOY_MODE" == "releases" ]]; then
        printf '%s\n' "$DEPLOY_ROOT/shared/legacy/wp-content/uploads"
        return
    fi

    if [[ -d "$APP_DIR/shared/legacy/wp-content/uploads" ]]; then
        printf '%s\n' "$APP_DIR/shared/legacy/wp-content/uploads"
        return
    fi

    printf '%s\n' ""
}

link_legacy_wordpress_uploads() {
    local legacy_source
    local legacy_target

    legacy_source="$(resolve_legacy_uploads_source)"
    [[ -n "$legacy_source" ]] || return

    if [[ ! -d "$legacy_source" ]]; then
        log "Skipping legacy WordPress uploads link; source not found at $legacy_source"
        return
    fi

    legacy_target="$PWD/public/wp-content/uploads"

    mkdir -p "$PWD/public/wp-content"
    rm -rf "$legacy_target"
    ln -sfn "$legacy_source" "$legacy_target"

    log "Linked legacy WordPress uploads from $legacy_source"
}

build_release() {
    local target_dir="$1"

    cd "$target_dir"

    log "Installing PHP dependencies"
    "$COMPOSER_BIN" install \
        --no-interaction \
        --no-dev \
        --prefer-dist \
        --optimize-autoloader

    if [[ -f public/build/manifest.json ]]; then
        log "Using prebuilt frontend assets from the release archive"
    else
        log "Installing Node dependencies"
        "$NPM_BIN" ci --no-audit --no-fund

        log "Building frontend assets with reduced Node memory usage"
        NODE_OPTIONS="$NODE_OPTIONS" "$NPM_BIN" run build
    fi

    log "Running database migrations"
    "$PHP_BIN" artisan migrate --force

    log "Ensuring launch-required CMS pages (about, collections)"
    "$PHP_BIN" artisan launch:ensure-pages

    log "Creating public storage symlink"
    "$PHP_BIN" artisan storage:link || true

    link_legacy_wordpress_uploads

    log "Refreshing Laravel caches"
    "$PHP_BIN" artisan optimize:clear
    "$PHP_BIN" artisan config:cache
    "$PHP_BIN" artisan route:cache
    "$PHP_BIN" artisan view:cache
}

prune_old_releases() {
    mapfile -t old_releases < <(ls -1dt "$DEPLOY_ROOT"/releases/* 2>/dev/null | tail -n "+$((RELEASES_TO_KEEP + 1))")

    for release_path in "${old_releases[@]}"; do
        [[ "$release_path" == "$RELEASE_DIR" ]] && continue
        rm -rf "$release_path"
    done
}

exec 9>"$LOCK_FILE"
flock -n 9 || fail "Another deploy is already running."

detect_deploy_mode
trap cleanup EXIT

if [[ "$DEPLOY_MODE" == "releases" ]]; then
    [[ -f "$SOURCE_ARCHIVE" ]] || fail "Missing source archive: $SOURCE_ARCHIVE"

    prepare_release_paths

    release_name="$(date +%Y%m%d%H%M%S)"
    if [[ -n "$DEPLOY_COMMIT" ]]; then
        release_name="$release_name-${DEPLOY_COMMIT:0:7}"
    fi

    RELEASE_DIR="$DEPLOY_ROOT/releases/$release_name"
    mkdir -p "$RELEASE_DIR"

    log "Extracting release archive into $RELEASE_DIR"
    tar -xzf "$SOURCE_ARCHIVE" -C "$RELEASE_DIR"
    rm -f "$SOURCE_ARCHIVE"
    SOURCE_ARCHIVE=""

    link_shared_paths

    if [[ -L "$DEPLOY_ROOT/current" && -f "$DEPLOY_ROOT/current/artisan" ]]; then
        log "Putting the current release in maintenance mode"
        "$PHP_BIN" "$DEPLOY_ROOT/current/artisan" down --retry=60 --refresh=15 || true
    fi

    build_release "$RELEASE_DIR"

    log "Activating release"
    ln -sfn "$RELEASE_DIR" "$DEPLOY_ROOT/current"

    log "Bringing the app back up"
    "$PHP_BIN" "$RELEASE_DIR/artisan" up

    # Long-running workers keep the old release's code in memory (and its
    # resolved path), so restart them or queued jobs run stale code.
    log "Restarting queue worker and Reverb"
    "$PHP_BIN" "$RELEASE_DIR/artisan" queue:restart || true
    sudo -n systemctl restart dsp-queue dsp-reverb || log "Could not restart dsp-queue/dsp-reverb via systemctl"

    prune_old_releases
    DEPLOY_SUCCESS=1
    log "Deploy complete"
    exit 0
fi

cd "$DEPLOY_ROOT"

git rev-parse --is-inside-work-tree >/dev/null 2>&1 || fail "App directory is not a git repository."

if ! git diff --quiet || ! git diff --cached --quiet; then
    fail "Deploy aborted because tracked files have local changes."
fi

if [[ ! -f .env ]]; then
    fail "Missing .env in $DEPLOY_ROOT."
fi

log "Fetching origin/$DEPLOY_BRANCH"
git fetch --prune origin "$DEPLOY_BRANCH"

current_branch="$(git branch --show-current)"

if [[ "$current_branch" != "$DEPLOY_BRANCH" ]]; then
    if git show-ref --verify --quiet "refs/heads/$DEPLOY_BRANCH"; then
        git switch "$DEPLOY_BRANCH"
    else
        git switch --track -c "$DEPLOY_BRANCH" "origin/$DEPLOY_BRANCH"
    fi
fi

if [[ -n "$DEPLOY_COMMIT" ]]; then
    git cat-file -e "$DEPLOY_COMMIT^{commit}" >/dev/null 2>&1 || fail "Commit not available locally: $DEPLOY_COMMIT"
    log "Fast-forwarding to tested commit $DEPLOY_COMMIT"
    git merge --ff-only "$DEPLOY_COMMIT"
else
    log "Fast-forwarding branch $DEPLOY_BRANCH"
    git pull --ff-only origin "$DEPLOY_BRANCH"
fi

log "Putting the app in maintenance mode"
"$PHP_BIN" artisan down --retry=60 --refresh=15 || true

build_release "$DEPLOY_ROOT"

log "Bringing the app back up"
"$PHP_BIN" artisan up

DEPLOY_SUCCESS=1

log "Deploy complete"
