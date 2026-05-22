#!/usr/bin/env sh

set -eu

message_file="${1:-}"

if [ -z "$message_file" ] || [ ! -f "$message_file" ]; then
    echo "提交被阻止：找不到 commit message 文件。"
    exit 1
fi

subject="$(sed -n '1p' "$message_file")"

case "$subject" in
    Merge\ *|Revert\ *|fixup!\ *|squash!\ *)
        exit 0
        ;;
esac

if printf '%s' "$subject" | grep -Eq '^(feat|dev|test|fix|hotfix)(\([A-Za-z0-9._-]+\))?[:：] .+'; then
    exit 0
fi

cat <<'MESSAGE'
提交被阻止：commit message 不符合规范。

允许的提交信息示例：
  feat: 添加课程管理
  fix: 修复权限判断
  hotfix(auth): 修复 token 过期问题
  dev：调整 DDD 目录
  test: 补充支付单元测试

格式：
  <type>: <subject>

允许的 type：
  feat, dev, test, fix, hotfix

冒号可以使用英文 ":" 或中文全角 "："。
MESSAGE

exit 1
