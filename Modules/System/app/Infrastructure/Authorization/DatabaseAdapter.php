<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Authorization;

use Casbin\Model\Model;
use Casbin\Persist\Adapter;
use Casbin\Persist\AdapterHelper;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\CasbinRuleModel;

/**
 * Casbin 数据库适配器
 */
class DatabaseAdapter implements Adapter
{
    use AdapterHelper;

    /**
     * 加载策略
     */
    public function loadPolicy(Model $model): void
    {
        // Casbin 初始化模型时要求适配器加载完整策略；这里用 cursor 避免一次性把全部策略模型放进内存。
        foreach (CasbinRuleModel::query()->orderBy('id')->cursor() as $rule) {
            $this->loadPolicyLine($this->formatPolicyLine($rule), $model);
        }
    }

    /**
     * 保存策略
     */
    public function savePolicy(Model $model): void
    {
        CasbinRuleModel::query()->truncate();

        $this->savePolicyToDatabase($model, 'p', 'p');
        $this->savePolicyToDatabase($model, 'g', 'g');
    }

    /**
     * 添加策略
     *
     * @param  array<string>  $rule
     */
    public function addPolicy(string $sec, string $ptype, array $rule): void
    {
        $this->savePolicyLine($ptype, $rule);
    }

    /**
     * 移除策略
     *
     * @param  array<string>  $rule
     */
    public function removePolicy(string $sec, string $ptype, array $rule): void
    {
        $query = CasbinRuleModel::where('ptype', $ptype);

        foreach ($rule as $key => $value) {
            if ($ptype === 'p' && $key === 2 && $value === '*') {
                $query->where(function ($query): void {
                    $query->where('v2', '*')->orWhere('v2', '');
                });

                continue;
            }

            $query->where('v'.$key, $value);
        }

        $query->delete();
    }

    /**
     * 移除过滤的策略
     */
    public function removeFilteredPolicy(string $sec, string $ptype, int $fieldIndex, string ...$fieldValues): void
    {
        $query = CasbinRuleModel::where('ptype', $ptype);

        foreach ($fieldValues as $key => $value) {
            if ($value !== '') {
                $query->where('v'.($fieldIndex + $key), $value);
            }
        }

        $query->delete();
    }

    /**
     * 保存策略行
     *
     * @param  array<string>  $rule
     */
    private function savePolicyLine(string $ptype, array $rule): void
    {
        $data = [
            'ptype' => $ptype,
            'v0' => $rule[0] ?? '',
            'v1' => $rule[1] ?? '',
            'v2' => $rule[2] ?? '',
            'v3' => $rule[3] ?? '',
            'v4' => $rule[4] ?? '',
            'v5' => $rule[5] ?? '',
        ];

        CasbinRuleModel::create($data);
    }

    private function formatPolicyLine(CasbinRuleModel $rule): string
    {
        $fields = [$rule->ptype];

        if ($rule->ptype === 'p') {
            $fields[] = $rule->v0;
            $fields[] = $rule->v1;
            // WHY: Casbin 对 p-type 规则中空的 v2 视为通配符（匹配所有），空字符串是持久化时的占位
            $fields[] = $rule->v2 !== '' ? $rule->v2 : '*';
        } else {
            foreach ([$rule->v0, $rule->v1, $rule->v2, $rule->v3, $rule->v4, $rule->v5] as $value) {
                if ($value === '') {
                    break;
                }
                $fields[] = $value;
            }
        }

        return implode(', ', $fields);
    }

    /**
     * 保存策略到数据库
     */
    private function savePolicyToDatabase(Model $model, string $sec, string $ptype): void
    {
        $ast = $model->model[$sec][$ptype] ?? null;
        if ($ast === null) {
            return;
        }

        foreach ($ast->policy as $rule) {
            $this->savePolicyLine($ptype, $rule);
        }
    }
}
