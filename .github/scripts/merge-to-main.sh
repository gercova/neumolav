#!/usr/bin/env bash
# Integra $COMMIT (rama $BRANCH) en origin/main. Lo ejecuta el flujo merge-to-main.yml en una copia
# desechable del repositorio: descarta los cambios locales, no lo ejecute en su carpeta de trabajo.
set -euo pipefail

if [ "${GITHUB_ACTIONS:-}" != "true" ]; then
    echo "Este script solo se ejecuta en GitHub Actions." >&2
    exit 1
fi

BUILD_ZIP=public/build.zip

fail() {
    echo "::error::$1"
    echo "**No se integró \`$BRANCH\` en main.** $1" >> "${GITHUB_STEP_SUMMARY:-/dev/null}"
    exit 1
}

check() {
    git ls-files -z -- '*.php' ':!:*.blade.php' | xargs -0 -r -n 1 -P 4 php -l > /tmp/php-lint.log 2>&1 \
        || { grep -v '^No syntax errors' /tmp/php-lint.log || true; fail 'Hay errores de sintaxis en PHP.'; }
    npm ci --no-audit --no-fund || fail 'No se pudieron instalar las dependencias de npm.'
    npm run build || fail 'El frontend no compila.'
}

git config user.name 'github-actions[bot]'
git config user.email '41898282+github-actions[bot]@users.noreply.github.com'

# Si otra rama entra en main mientras se comprueba esta, se repite sobre el main nuevo.
for attempt in 1 2 3 4 5; do
    git fetch --quiet origin main
    if git merge-base --is-ancestor "$COMMIT" origin/main; then
        echo "main ya contiene los cambios de $BRANCH."
        exit 0
    fi

    git checkout --quiet --force --detach origin/main
    rebuild_zip=false
    if ! git merge --no-edit -m "Integrar $BRANCH en main" "$COMMIT"; then
        conflicts=$(git diff --name-only --diff-filter=U)
        if [ "$conflicts" != "$BUILD_ZIP" ]; then
            git merge --abort || true
            fail "Conflictos con main en: ${conflicts//$'\n'/, }. En su rama ejecute 'git pull origin main', resuélvalos y vuelva a subirla."
        fi
        # El compilado no se puede fusionar: se regenera a partir del código ya integrado.
        rebuild_zip=true
    fi

    check

    if [ "$rebuild_zip" = true ]; then
        rm -f "$BUILD_ZIP"
        (cd public && zip -qr build.zip build)
        git add "$BUILD_ZIP"
        git commit --quiet --no-edit
    fi

    if git push origin HEAD:refs/heads/main; then
        echo "\`$BRANCH\` integrada en main." >> "${GITHUB_STEP_SUMMARY:-/dev/null}"
        exit 0
    fi
    echo "main cambió o rechazó el push (intento $attempt)."
done

fail 'main rechazó el push cinco veces. Revise los permisos o la protección de la rama.'
