<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Application\Services;

use Tests\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use Modules\System\Application\Services\AuthService;
use Modules\System\Domain\Entities\AdminUser;
use Modules\System\Domain\Repositories\AdminUserRepositoryInterface;
use Modules\System\Domain\Services\AuthorizationService;
use Modules\System\Domain\ValueObjects\Email;
use Modules\System\Domain\ValueObjects\Phone;
use Modules\System\Domain\ValueObjects\Password;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Domain\ValueObjects\UserId;

class AuthServiceTest extends TestCase
{
    private AuthService $service;
    private AdminUserRepositoryInterface&MockObject $userRepository;
    private AuthorizationService&MockObject $authorizationService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userRepository = $this->createMock(AdminUserRepositoryInterface::class);
        $this->authorizationService = $this->createMock(AuthorizationService::class);
        $this->service = new AuthService($this->userRepository, $this->authorizationService);
    }

    /**
     * 测试：登录失败 - 用户不存在
     */
    public function test_login_fails_when_user_not_found(): void
    {
        $this->userRepository->method('findByUsername')->willReturn(null);

        $result = $this->service->login('nonexistent', 'password');

        $this->assertNull($result);
    }

    /**
     * 测试：登录失败 - 用户已禁用
     */
    public function test_login_fails_when_user_disabled(): void
    {
        $user = new AdminUser(
            'testuser',
            Password::fromPlainText('password123'),
            '测试用户',
            new Email(''),
            new Phone(''),
            '',
            new Status(Status::DISABLED)
        );

        $this->userRepository->method('findByUsername')->willReturn($user);

        $result = $this->service->login('testuser', 'password123');

        $this->assertNull($result);
    }

    /**
     * 测试：登录失败 - 密码错误
     */
    public function test_login_fails_with_wrong_password(): void
    {
        $user = new AdminUser(
            'testuser',
            Password::fromPlainText('correct_password'),
            '测试用户',
            new Email(''),
            new Phone(''),
            '',
            new Status(Status::ENABLED)
        );

        $this->userRepository->method('findByUsername')->willReturn($user);

        $result = $this->service->login('testuser', 'wrong_password');

        $this->assertNull($result);
    }

    /**
     * 测试：登录失败 - 用户ID为空
     */
    public function test_login_fails_when_user_id_is_null(): void
    {
        $user = new AdminUser(
            'testuser',
            Password::fromPlainText('password123'),
            '测试用户',
            new Email(''),
            new Phone(''),
            '',
            new Status(Status::ENABLED)
        );
        // 用户没有ID（未持久化）

        $this->userRepository->method('findByUsername')->willReturn($user);

        $result = $this->service->login('testuser', 'password123');

        $this->assertNull($result);
    }
}
