<?php

declare(strict_types=1);

namespace Modules\System\Tests\Unit\Application\Services;

use Modules\System\Application\Ports\Outbound\TokenServiceInterface;
use Modules\System\Application\Services\AuthorizationService;
use Modules\System\Application\Services\AuthService;
use Modules\System\Domain\Entities\AdminUser;
use Modules\System\Domain\Repositories\AdminUserRepositoryInterface;
use Modules\System\Domain\ValueObjects\Email;
use Modules\System\Domain\ValueObjects\Password;
use Modules\System\Domain\ValueObjects\Phone;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Domain\ValueObjects\UserId;
use Modules\System\Tests\Support\FakePasswordHasher;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

class AuthServiceTest extends TestCase
{
    private AuthService $service;

    private AdminUserRepositoryInterface&MockObject $userRepository;

    private AuthorizationService&MockObject $authorizationService;

    private TokenServiceInterface&MockObject $tokenService;

    private FakePasswordHasher $passwordHasher;

    private LoggerInterface&MockObject $logger;

    protected function setUp(): void
    {
        parent::setUp();
        $this->userRepository = $this->createMock(AdminUserRepositoryInterface::class);
        $this->authorizationService = $this->createMock(AuthorizationService::class);
        $this->tokenService = $this->createMock(TokenServiceInterface::class);
        $this->passwordHasher = new FakePasswordHasher;
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->service = new AuthService(
            $this->userRepository,
            $this->authorizationService,
            $this->tokenService,
            $this->passwordHasher,
            $this->logger
        );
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
     * 测试：登录成功
     */
    public function test_login_successfully_issues_token(): void
    {
        $user = new AdminUser(
            'testuser',
            Password::fromPlainText('password123', $this->passwordHasher),
            '测试用户',
            new Email('test@example.com'),
            new Phone('13800138000'),
            '',
            new Status(Status::ENABLED)
        );
        $user->setId(new UserId(1));

        $this->userRepository->method('findByUsername')->with('testuser')->willReturn($user);
        $this->tokenService->expects($this->once())
            ->method('issueForUserId')
            ->with(1)
            ->willReturn('jwt-token');

        $result = $this->service->login('testuser', 'password123');

        $this->assertNotNull($result);
        $this->assertSame('jwt-token', $result->token);
        $this->assertSame(1, $result->user->id);
        $this->assertSame('testuser', $result->user->username);
    }

    /**
     * 测试：登录失败 - 用户已禁用
     */
    public function test_login_fails_when_user_disabled(): void
    {
        $user = new AdminUser(
            'testuser',
            Password::fromPlainText('password123', $this->passwordHasher),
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
            Password::fromPlainText('correct_password', $this->passwordHasher),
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
            Password::fromPlainText('password123', $this->passwordHasher),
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
