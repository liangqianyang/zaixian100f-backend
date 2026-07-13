#!/usr/bin/env sh

set -eu

branch="${BRANCH_NAME:-$(git symbolic-ref --quiet --short HEAD || true)}"

if [ -z "$branch" ]; then
    exit 0
fi

case "$branch" in
    main|master|develop)
        exit 0
        ;;
esac

if printf '%s' "$branch" | grep -Eq '^(feat|dev|refactor|docs|test|fix|hotfix)_[A-Za-z0-9._-]+$'; then
    exit 0
fi

cat <<'MESSAGE'
提交被阻止：当前分支名不符合规范。

允许的分支名示例：
  feat_course-management
  dev_system-ddd
  refactor_code-structure
  docs_api-documentation
  test_payment-flow
  fix_permission-check
  hotfix_login-token

说明：分支类型和描述之间统一使用下划线 "_" 分隔。
提交信息仍然使用 feat: / fix: 这类 Conventional Commit 格式。
MESSAGE

exit 1
