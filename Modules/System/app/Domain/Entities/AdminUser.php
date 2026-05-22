<?php

declare(strict_types=1);

namespace Modules\System\Domain\Entities;

use DateTimeImmutable;
use Modules\System\Domain\Contracts\PasswordHasherInterface;
use Modules\System\Domain\ValueObjects\Email;
use Modules\System\Domain\ValueObjects\Password;
use Modules\System\Domain\ValueObjects\Phone;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Domain\ValueObjects\UserId;
use Shared\Domain\OperationLogs\BusinessDomain;
use Shared\Domain\OperationLogs\OperationLogSubjectInterface;

/**
 * 后台用户实体
 */
class AdminUser implements OperationLogSubjectInterface
{
    private ?UserId $id = null;

    private string $username;

    private Password $password;

    private string $realname;

    private Email $email;

    private Phone $phone;

    private string $avatar;

    private Status $status;

    private ?DateTimeImmutable $createdAt = null;

    private ?DateTimeImmutable $updatedAt = null;

    /** @var array<int> 角色ID列表 */
    private array $roleIds = [];

    public function __construct(
        string $username,
        Password $password,
        string $realname = '',
        ?Email $email = null,
        ?Phone $phone = null,
        string $avatar = '',
        ?Status $status = null
    ) {
        $this->assertNotBlank($username, '用户名');

        $this->username = $username;
        $this->password = $password;
        $this->realname = $realname;
        $this->email = $email ?? new Email('');
        $this->phone = $phone ?? new Phone('');
        $this->avatar = $avatar;
        $this->status = $status ?? Status::enabled();
    }

    public function getId(): ?UserId
    {
        return $this->id;
    }

    public function setId(UserId $id): void
    {
        if ($this->id !== null) {
            throw new \LogicException('用户ID不能重复设置');
        }

        $this->id = $id;
    }

    public function getUsername(): string
    {
        return $this->username;
    }

    public function getPassword(): Password
    {
        return $this->password;
    }

    public function changePassword(Password $newPassword): void
    {
        $this->password = $newPassword;
    }

    public function getRealname(): string
    {
        return $this->realname;
    }

    public function setRealname(string $realname): void
    {
        $this->realname = $realname;
    }

    public function getEmail(): Email
    {
        return $this->email;
    }

    public function setEmail(Email $email): void
    {
        $this->email = $email;
    }

    public function getPhone(): Phone
    {
        return $this->phone;
    }

    public function setPhone(Phone $phone): void
    {
        $this->phone = $phone;
    }

    public function getAvatar(): string
    {
        return $this->avatar;
    }

    public function setAvatar(string $avatar): void
    {
        $this->avatar = $avatar;
    }

    public function getStatus(): Status
    {
        return $this->status;
    }

    public function enable(): void
    {
        $this->status = Status::enabled();
    }

    public function disable(): void
    {
        $this->status = Status::disabled();
    }

    public function isEnabled(): bool
    {
        return $this->status->isEnabled();
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(DateTimeImmutable $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(DateTimeImmutable $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }

    /**
     * @return array<int>
     */
    public function getRoleIds(): array
    {
        return $this->roleIds;
    }

    /**
     * @param  array<int>  $roleIds
     */
    public function setRoleIds(array $roleIds): void
    {
        $this->roleIds = $roleIds;
    }

    /**
     * 验证密码
     */
    public function verifyPassword(string $plainPassword, PasswordHasherInterface $passwordHasher): bool
    {
        return $this->password->verify($plainPassword, $passwordHasher);
    }

    public function operationLogBusinessDomain(): BusinessDomain
    {
        return BusinessDomain::SYSTEM;
    }

    public function operationLogBusinessType(): string
    {
        return 'admin_user';
    }

    public function operationLogTargetType(): string
    {
        return 'admin_user';
    }

    public function operationLogTargetLabel(): string
    {
        return '后台用户';
    }

    public function operationLogTargetId(): ?string
    {
        return $this->id === null ? null : (string) $this->id->getValue();
    }

    public function operationLogTargetName(): string
    {
        return $this->username;
    }

    /**
     * @return array<string, mixed>
     */
    public function operationLogValues(): array
    {
        return [
            'username' => $this->username,
            'realname' => $this->realname,
            'email' => $this->email->getValue(),
            'phone' => $this->phone->getValue(),
            'avatar' => $this->avatar,
            'status' => $this->status->getValue(),
            'role_ids' => $this->roleIds,
        ];
    }

    private function assertNotBlank(string $value, string $field): void
    {
        if (trim($value) === '') {
            throw new \InvalidArgumentException($field.'不能为空');
        }
    }
}
