#!/usr/bin/env sh

set -eu

root="$(git rev-parse --show-toplevel)"
cd "$root"

paths="
Modules/*/app/Domain
Modules/*/app/Application
src/Shared/Domain
src/Shared/Application
"

violations="$(rg -n \
    'use (Modules\\[^\\]+\\Infrastructure|Modules\\[^\\]+\\Interfaces|Shared\\Infrastructure|Shared\\Interfaces|Illuminate\\Support\\Facades\\|Illuminate\\Database\\Eloquent|Tymon\\JWTAuth)|DB::|JWTAuth::|Auth::' \
    $paths 2>/dev/null || true)"

if [ -n "$violations" ]; then
    cat <<'MESSAGE'
架构依赖检查失败：Domain/Application 不允许依赖 Infrastructure/Interfaces 或框架门面。

允许的方向：
  Interfaces -> Application -> Domain
  Infrastructure -> Application/Domain contracts

发现的问题：
MESSAGE
    printf '%s\n' "$violations"
    exit 1
fi

echo "==> 架构依赖检查通过"
