#!/usr/bin/env sh

set -eu

root="$(git rev-parse --show-toplevel)"
cd "$root"

# 从 .env 文件注入 Docker 容器配置（仅当环境变量未设置时）
if [ -f .env ]; then
    while IFS='=' read -r key value; do
        case "$key" in
            PHP_CONTAINER|DOCKER_WORKDIR)
                eval "export ${key}=\${${key}:-\${value}}"
                ;;
        esac
    done < .env
fi

docker_context=""
php_container=""
docker_workdir=""

docker_command_available() {
    command -v docker >/dev/null 2>&1
}

container_can_run_project() {
    container="$1"
    workdir="$2"

    docker exec -w "$workdir" "$container" php -v >/dev/null 2>&1 \
        && docker exec -w "$workdir" "$container" test -f composer.json >/dev/null 2>&1 \
        && container_matches_php_requirement "$container" "$workdir"
}

container_matches_php_requirement() {
    container="$1"
    workdir="$2"

    docker exec -w "$workdir" "$container" php -r '
$composer = json_decode((string) file_get_contents("composer.json"), true);
$constraint = $composer["require"]["php"] ?? "";
$version = PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION.".".PHP_RELEASE_VERSION;

if ($constraint === "") {
    exit(0);
}

foreach (explode("|", $constraint) as $part) {
    $part = trim($part);

    if (preg_match("/^\^(\d+)\.(\d+)/", $part, $matches)) {
        $min = $matches[1].".".$matches[2].".0";
        $max = ((int) $matches[1] + 1).".0.0";
        if (version_compare($version, $min, ">=") && version_compare($version, $max, "<")) {
            exit(0);
        }
    }

    if (preg_match("/^>=(\d+(?:\.\d+){0,2})$/", $part, $matches) && version_compare($version, $matches[1], ">=")) {
        exit(0);
    }
}

fwrite(STDERR, "容器 PHP {$version} 不满足 composer.json require.php={$constraint}\n");
exit(1);
' >/dev/null 2>&1
}

detect_workdir_from_mounts() {
    container="$1"
    mounts="$(docker inspect --format '{{range .Mounts}}{{printf "%s|%s\n" .Source .Destination}}{{end}}' "$container" 2>/dev/null || true)"

    while IFS= read -r mount; do
        [ -n "$mount" ] || continue

        source_path="${mount%%|*}"
        destination_path="${mount#*|}"

        if [ "$root" = "$source_path" ]; then
            candidate_workdir="$destination_path"
        else
            case "$root/" in
                "$source_path"/*)
                    relative_path="${root#$source_path}"
                    candidate_workdir="${destination_path}${relative_path}"
                    ;;
                *)
                    continue
                    ;;
            esac
        fi

        if container_can_run_project "$container" "$candidate_workdir"; then
            printf '%s|%s\n' "$container" "$candidate_workdir"
            return 0
        fi
    done <<EOF
$mounts
EOF

    return 1
}

detect_container_context() {
    if ! docker_command_available; then
        return 1
    fi

    if [ -n "${PHP_CONTAINER:-}" ]; then
        if [ -n "${DOCKER_WORKDIR:-}" ] && container_can_run_project "$PHP_CONTAINER" "$DOCKER_WORKDIR"; then
            printf '%s|%s\n' "$PHP_CONTAINER" "$DOCKER_WORKDIR"
            return 0
        fi

        if detect_workdir_from_mounts "$PHP_CONTAINER"; then
            return 0
        fi

        echo "提交被阻止：无法使用 PHP_CONTAINER=${PHP_CONTAINER} 运行项目校验。" >&2
        echo "请确认容器正在运行，并设置正确的 DOCKER_WORKDIR。" >&2
        return 1
    fi

    if [ -n "${DOCKER_WORKDIR:-}" ]; then
        for container in $(docker ps --format '{{.Names}}' 2>/dev/null || true); do
            if container_can_run_project "$container" "$DOCKER_WORKDIR"; then
                printf '%s|%s\n' "$container" "$DOCKER_WORKDIR"
                return 0
            fi
        done
    fi

    for container in $(docker ps --format '{{.Names}}' 2>/dev/null || true); do
        if detect_workdir_from_mounts "$container"; then
            return 0
        fi
    done

    return 1
}

docker_context="$(detect_container_context || true)"
if [ -n "$docker_context" ]; then
    php_container="${docker_context%%|*}"
    docker_workdir="${docker_context#*|}"
    echo "==> 使用 Docker PHP 容器: ${php_container}"
    echo "==> 容器内项目目录: ${docker_workdir}"
fi

run_in_project() {
    if [ -n "$docker_context" ]; then
        docker exec -w "$docker_workdir" "$php_container" "$@"
        return
    fi

    "$@"
}

echo "==> 校验 PHP 代码风格: Pint"
if [ -n "$docker_context" ]; then
    run_in_project ./vendor/bin/pint --test
else
    if [ ! -x ./vendor/bin/pint ]; then
        echo "提交被阻止：未找到 ./vendor/bin/pint，请先运行 composer install。"
        echo "如果项目依赖在 Docker 容器内，请设置 PHP_CONTAINER 和 DOCKER_WORKDIR 后重试。"
        exit 1
    fi

    ./vendor/bin/pint --test
fi

echo "==> 校验 PSR-4 自动加载规范"
if [ -n "$docker_context" ]; then
    run_in_project composer dump-autoload -o --strict-psr --no-interaction
else
    if ! command -v composer >/dev/null 2>&1; then
        echo "提交被阻止：未找到 composer，无法校验 PSR-4。"
        echo "如果项目依赖在 Docker 容器内，请设置 PHP_CONTAINER 和 DOCKER_WORKDIR 后重试。"
        exit 1
    fi

    composer dump-autoload -o --strict-psr --no-interaction
fi

echo "==> 校验 DDD 分层依赖"
scripts/architecture/check-layer-dependencies.sh
