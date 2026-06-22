<?php

declare(strict_types=1);

namespace Modules\System\Domain\Entities;

use DateTimeImmutable;
use Modules\System\Domain\Contracts\PasswordHasherInterface;
use Modules\System\Domain\Entities\Concerns\AssertsNotBlank;
use Modules\System\Domain\Entities\Concerns\HasIdentity;
use Modules\System\Domain\Entities\Concerns\HasStatusToggle;
use Modules\System\Domain\Entities\Concerns\SystemOperationLogSubject;
use Modules\System\Domain\ValueObjects\Email;
use Modules\System\Domain\ValueObjects\Password;
use Modules\System\Domain\ValueObjects\Phone;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Domain\ValueObjects\UserId;
use Shared\Domain\OperationLogs\OperationLogSubjectInterface;
use Shared\Domain\ValueObjects\DomainIdInterface;

/**
 * 后台用户实体。
 * 密码以 Password 值对象封装（始终为哈希值），角色关联以 id 列表承载。
 */
class AdminUser implements OperationLogSubjectInterface
{
    use AssertsNotBlank;
    use HasIdentity;
    use HasStatusToggle;
    use SystemOperationLogSubject;

    protected const string ENTITY_LABEL = '用户';

    private ?DomainIdInterface $id = null;

    private string $username;

    private Password $password;

    private string $realname;

    private Email $email;

    private Phone $phone;

    private string $avatar;

    private Status $status;

    private ?DateTimeImmutable $createdAt = null;

    private ?DateTimeImmutable $updatedAt = null;

    /** @var array<int> */
    private array $roleIds = [];

    /**
     * 创建用户。email/phone/status 未传时使用空值与启用默认值。
     */
    public function __construct(
        string $username,
        Password $password,
        string $realname = '',
        ?Email $email = null,
        ?Phone $phone = null,
        string $avatar = '',
        ?Status $status = null
    ) {
        self::assertNotBlank($username, '用户名');

        $this->username = $username;
        $this->password = $password;
        $this->realname = $realname;
        $this->email = $email ?? new Email('');
        $this->phone = $phone ?? new Phone('');
        $this->avatar = $avatar;
        $this->status = $status ?? Status::enabled();
    }

    /** 获取用户 ID。 */
    public function getId(): ?UserId
    {
        return $this->id;
    }

    /** 获取用户名。 */
    public function getUsername(): string
    {
        return $this->username;
    }

    /** 获取密码值对象（哈希值）。 */
    public function getPassword(): Password
    {
        return $this->password;
    }

    /** 修改密码（替换为新哈希值对象）。 */
    public function changePassword(Password $newPassword): void
    {
        $this->password = $newPassword;
    }

    /** 获取真实姓名。 */
    public function getRealname(): string
    {
        return $this->realname;
    }

    /** 设置真实姓名。 */
    public function setRealname(string $realname): void
    {
        $this->realname = $realname;
    }

    /** 获取邮箱值对象。 */
    public function getEmail(): Email
    {
        return $this->email;
    }

    /** 设置邮箱。 */
    public function setEmail(Email $email): void
    {
        $this->email = $email;
    }

    /** 获取手机号值对象。 */
    public function getPhone(): Phone
    {
        return $this->phone;
    }

    /** 设置手机号。 */
    public function setPhone(Phone $phone): void
    {
        $this->phone = $phone;
    }

    /** 获取头像地址。 */
    public function getAvatar(): string
    {
        return $this->avatar;
    }

    /** 设置头像地址。 */
    public function setAvatar(string $avatar): void
    {
        $this->avatar = $avatar;
    }

    /** 获取状态值对象。 */
    public function getStatus(): Status
    {
        return $this->status;
    }

    /** 获取创建时间。 */
    public function getCreatedAt(): ?DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** 设置创建时间（持久化后回填）。 */
    public function setCreatedAt(DateTimeImmutable $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    /** 获取更新时间。 */
    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /** 设置更新时间。 */
    public function setUpdatedAt(DateTimeImmutable $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }

    /**
     * 获取关联角色 id 列表。
     *
     * @return array<int>
     */
    public function getRoleIds(): array
    {
        return $this->roleIds;
    }

    /**
     * 设置关联角色 id 列表。
     *
     * @param  array<int>  $roleIds
     */
    public function setRoleIds(array $roleIds): void
    {
        $this->roleIds = $roleIds;
    }

    /** 校验明文密码是否与已存储哈希匹配。 */
    public function verifyPassword(string $plainPassword, PasswordHasherInterface $passwordHasher): bool
    {
        return $this->password->verify($plainPassword, $passwordHasher);
    }

    /** 操作日志业务类型标识。 */
    public function operationLogBusinessType(): string
    {
        return 'admin_user';
    }

    /** 操作日志目标类型标识。 */
    public function operationLogTargetType(): string
    {
        return 'admin_user';
    }

    /** 操作日志目标中文标签。 */
    public function operationLogTargetLabel(): string
    {
        return '后台用户';
    }

    /** 操作日志目标名称（取用户名）。 */
    public function operationLogTargetName(): string
    {
        return $this->username;
    }

    /**
     * 操作日志记录的字段快照值。
     *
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
}
