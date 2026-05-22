<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Domain\Entities;

use Modules\System\Domain\Entities\AdminUser;
use Modules\System\Domain\ValueObjects\Password;
use Modules\System\Domain\ValueObjects\UserId;
use Modules\System\Tests\Support\FakePasswordHasher;
use Tests\TestCase;

/**
 * 后台用户实体单元测试
 *
 * 测试 AdminUser 实体的核心功能：
 * - 用户创建与基本属性
 * - 密码验证与修改
 * - 用户状态启用/禁用
 * - 角色关联
 */
class AdminUserTest extends TestCase
{
    private FakePasswordHasher $passwordHasher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->passwordHasher = new FakePasswordHasher;
    }

    /**
     * 测试：创建后台用户
     *
     * 验证使用用户名和密码创建用户后：
     * - 用户名正确设置
     * - 默认状态为启用
     */
    public function test_can_create_admin_user(): void
    {
        $password = Password::fromPlainText('password123', $this->passwordHasher);
        $user = new AdminUser('admin', $password);

        $this->assertEquals('admin', $user->getUsername());
        $this->assertTrue($user->isEnabled());
    }

    /**
     * 测试：设置用户ID
     *
     * 验证可以通过 UserId 值对象设置用户ID，
     * 并正确获取ID值
     */
    public function test_can_set_user_id(): void
    {
        $password = Password::fromPlainText('password123', $this->passwordHasher);
        $user = new AdminUser('admin', $password);
        $user->setId(new UserId(1));

        $this->assertEquals(1, $user->getId()->getValue());
    }

    public function test_username_cannot_be_blank(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new AdminUser(' ', Password::fromPlainText('password123', $this->passwordHasher));
    }

    public function test_user_id_can_only_be_set_once(): void
    {
        $password = Password::fromPlainText('password123', $this->passwordHasher);
        $user = new AdminUser('admin', $password);
        $user->setId(new UserId(1));

        $this->expectException(\LogicException::class);

        $user->setId(new UserId(2));
    }

    /**
     * 测试：密码验证
     *
     * 验证密码校验功能：
     * - 正确密码返回 true
     * - 错误密码返回 false
     */
    public function test_can_verify_password(): void
    {
        $password = Password::fromPlainText('password123', $this->passwordHasher);
        $user = new AdminUser('admin', $password);

        $this->assertTrue($user->verifyPassword('password123', $this->passwordHasher));
        $this->assertFalse($user->verifyPassword('wrongpassword', $this->passwordHasher));
    }

    /**
     * 测试：启用和禁用用户
     *
     * 验证用户状态切换功能：
     * - 新建用户默认启用
     * - 调用 disable() 后变为禁用
     * - 调用 enable() 后恢复启用
     */
    public function test_can_enable_and_disable_user(): void
    {
        $password = Password::fromPlainText('password123', $this->passwordHasher);
        $user = new AdminUser('admin', $password);

        $this->assertTrue($user->isEnabled());

        $user->disable();
        $this->assertFalse($user->isEnabled());

        $user->enable();
        $this->assertTrue($user->isEnabled());
    }

    /**
     * 测试：修改密码
     *
     * 验证密码修改后：
     * - 新密码可以通过验证
     * - 旧密码无法通过验证
     */
    public function test_can_change_password(): void
    {
        $password = Password::fromPlainText('password123', $this->passwordHasher);
        $user = new AdminUser('admin', $password);

        $newPassword = Password::fromPlainText('newpassword456', $this->passwordHasher);
        $user->changePassword($newPassword);

        $this->assertTrue($user->verifyPassword('newpassword456', $this->passwordHasher));
        $this->assertFalse($user->verifyPassword('password123', $this->passwordHasher));
    }

    /**
     * 测试：设置用户角色
     *
     * 验证可以为用户设置多个角色ID，
     * 并正确获取角色ID列表
     */
    public function test_can_set_role_ids(): void
    {
        $password = Password::fromPlainText('password123', $this->passwordHasher);
        $user = new AdminUser('admin', $password);
        $user->setRoleIds([1, 2, 3]);

        $this->assertEquals([1, 2, 3], $user->getRoleIds());
    }
}
