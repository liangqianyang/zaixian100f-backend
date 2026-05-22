<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Infrastructure\Authorization;

use Casbin\Model\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\System\Infrastructure\Authorization\DatabaseAdapter;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\CasbinRuleModel;
use Tests\TestCase;

class DatabaseAdapterTest extends TestCase
{
    use RefreshDatabase;

    private DatabaseAdapter $adapter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->adapter = new DatabaseAdapter;
    }

    /**
     * 测试：加载策略
     */
    public function test_load_policy(): void
    {
        CasbinRuleModel::create([
            'ptype' => 'p',
            'v0' => 'role_admin',
            'v1' => 'permission_1',
            'v2' => '*',
        ]);

        CasbinRuleModel::create([
            'ptype' => 'g',
            'v0' => 'user_1',
            'v1' => 'role_admin',
        ]);

        $model = new Model;
        $model->loadModelFromText('[request_definition]
r = sub, obj, act

[policy_definition]
p = sub, obj, act

[role_definition]
g = _, _

[policy_effect]
e = some(where (p.eft == allow))

[matchers]
m = g(r.sub, p.sub) && r.obj == p.obj && r.act == p.act || g(r.sub, p.sub) && r.obj == p.obj && p.act == "*"');

        $this->adapter->loadPolicy($model);

        // 验证策略已加载
        $this->assertDatabaseHas('casbin_rules', [
            'ptype' => 'p',
            'v0' => 'role_admin',
        ]);
    }

    /**
     * 测试：添加策略
     */
    public function test_add_policy(): void
    {
        $this->adapter->addPolicy('p', 'p', ['role_test', 'permission_test', '*']);

        $this->assertDatabaseHas('casbin_rules', [
            'ptype' => 'p',
            'v0' => 'role_test',
            'v1' => 'permission_test',
        ]);
    }

    /**
     * 测试：移除策略
     */
    public function test_remove_policy(): void
    {
        CasbinRuleModel::create([
            'ptype' => 'p',
            'v0' => 'role_remove',
            'v1' => 'permission_remove',
            'v2' => '*',
        ]);

        $this->adapter->removePolicy('p', 'p', ['role_remove', 'permission_remove', '*']);

        $this->assertDatabaseMissing('casbin_rules', [
            'v0' => 'role_remove',
            'v1' => 'permission_remove',
        ]);
    }

    /**
     * 测试：移除旧格式中动作字段为空的策略
     */
    public function test_remove_policy_supports_empty_action_as_wildcard(): void
    {
        CasbinRuleModel::create([
            'ptype' => 'p',
            'v0' => 'role_remove',
            'v1' => 'permission_remove',
            'v2' => '',
        ]);

        $this->adapter->removePolicy('p', 'p', ['role_remove', 'permission_remove', '*']);

        $this->assertDatabaseMissing('casbin_rules', [
            'v0' => 'role_remove',
            'v1' => 'permission_remove',
        ]);
    }

    /**
     * 测试：移除过滤的策略
     */
    public function test_remove_filtered_policy(): void
    {
        CasbinRuleModel::create([
            'ptype' => 'p',
            'v0' => 'role_filter',
            'v1' => 'permission_filter1',
        ]);

        CasbinRuleModel::create([
            'ptype' => 'p',
            'v0' => 'role_filter',
            'v1' => 'permission_filter2',
        ]);

        $this->adapter->removeFilteredPolicy('p', 'p', 0, 'role_filter');

        $this->assertDatabaseMissing('casbin_rules', [
            'v0' => 'role_filter',
        ]);
    }

    /**
     * 测试：保存策略 - 验证 truncate 和 savePolicyToDatabase 方法
     */
    public function test_save_policy(): void
    {
        // 先添加一些数据
        CasbinRuleModel::create([
            'ptype' => 'p',
            'v0' => 'old_role',
            'v1' => 'old_permission',
        ]);

        // 调用 savePolicy 会先清空表
        $model = new Model;
        $model->loadModelFromText('[request_definition]
r = sub, obj, act

[policy_definition]
p = sub, obj, act

[role_definition]
g = _, _

[policy_effect]
e = some(where (p.eft == allow))

[matchers]
m = g(r.sub, p.sub) && r.obj == p.obj && r.act == p.act');

        $this->adapter->savePolicy($model);

        // 旧数据应该被清除（因为模型中没有策略）
        $this->assertDatabaseMissing('casbin_rules', [
            'v0' => 'old_role',
        ]);
    }
}
