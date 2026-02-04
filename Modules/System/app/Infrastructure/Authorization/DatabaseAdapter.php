<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Authorization;

use Casbin\Persist\Adapter;
use Casbin\Model\Model;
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
        $rules = CasbinRuleModel::all();

        foreach ($rules as $rule) {
            $line = $rule->ptype;
            if ($rule->v0 !== '') {
                $line .= ', ' . $rule->v0;
            }
            if ($rule->v1 !== '') {
                $line .= ', ' . $rule->v1;
            }
            if ($rule->v2 !== '') {
                $line .= ', ' . $rule->v2;
            }
            if ($rule->v3 !== '') {
                $line .= ', ' . $rule->v3;
            }
            if ($rule->v4 !== '') {
                $line .= ', ' . $rule->v4;
            }
            if ($rule->v5 !== '') {
                $line .= ', ' . $rule->v5;
            }

            $this->loadPolicyLine(trim($line), $model);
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
     * @param string $sec
     * @param string $ptype
     * @param array<string> $rule
     */
    public function addPolicy(string $sec, string $ptype, array $rule): void
    {
        $this->savePolicyLine($ptype, $rule);
    }

    /**
     * 移除策略
     *
     * @param string $sec
     * @param string $ptype
     * @param array<string> $rule
     */
    public function removePolicy(string $sec, string $ptype, array $rule): void
    {
        $query = CasbinRuleModel::where('ptype', $ptype);

        foreach ($rule as $key => $value) {
            $query->where('v' . $key, $value);
        }

        $query->delete();
    }

    /**
     * 移除过滤的策略
     *
     * @param string $sec
     * @param string $ptype
     * @param int $fieldIndex
     * @param string ...$fieldValues
     */
    public function removeFilteredPolicy(string $sec, string $ptype, int $fieldIndex, string ...$fieldValues): void
    {
        $query = CasbinRuleModel::where('ptype', $ptype);

        foreach ($fieldValues as $key => $value) {
            if ($value !== '') {
                $query->where('v' . ($fieldIndex + $key), $value);
            }
        }

        $query->delete();
    }

    /**
     * 保存策略行
     *
     * @param string $ptype
     * @param array<string> $rule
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
