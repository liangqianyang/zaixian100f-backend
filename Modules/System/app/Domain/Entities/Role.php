<?php

declare(strict_types=1);

namespace Modules\System\Domain\Entities;

use DateTimeImmutable;
use Modules\System\Domain\Entities\Concerns\AssertsNotBlank;
use Modules\System\Domain\Entities\Concerns\HasIdentity;
use Modules\System\Domain\Entities\Concerns\HasStatusToggle;
use Modules\System\Domain\Entities\Concerns\SystemOperationLogSubject;
use Modules\System\Domain\ValueObjects\RoleId;
use Modules\System\Domain\ValueObjects\Status;
use Shared\Domain\OperationLogs\OperationLogSubjectInterface;
use Shared\Domain\ValueObjects\DomainIdInterface;

class Role implements OperationLogSubjectInterface
{
    use AssertsNotBlank;
    use HasIdentity;
    use HasStatusToggle;
    use SystemOperationLogSubject;

    protected const string ENTITY_LABEL = '角色';

    private ?DomainIdInterface $id = null;

    private string $name;

    private string $description;

    private int $sort;

    private Status $status;

    private ?DateTimeImmutable $createdAt = null;

    private ?DateTimeImmutable $updatedAt = null;

    /** @var array<int> */
    private array $permissionIds = [];

    public function __construct(
        string $name,
        string $description = '',
        int $sort = 0,
        ?Status $status = null
    ) {
        self::assertNotBlank($name, '角色名称');

        $this->name = $name;
        $this->description = $description;
        $this->sort = $sort;
        $this->status = $status ?? Status::enabled();
    }

    public function getId(): ?RoleId
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        self::assertNotBlank($name, '角色名称');

        $this->name = $name;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = $description;
    }

    public function getSort(): int
    {
        return $this->sort;
    }

    public function setSort(int $sort): void
    {
        $this->sort = $sort;
    }

    public function getStatus(): Status
    {
        return $this->status;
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
    public function getPermissionIds(): array
    {
        return $this->permissionIds;
    }

    /**
     * @param  array<int>  $permissionIds
     */
    public function setPermissionIds(array $permissionIds): void
    {
        $this->permissionIds = $permissionIds;
    }

    public function operationLogBusinessType(): string
    {
        return 'role';
    }

    public function operationLogTargetType(): string
    {
        return 'role';
    }

    public function operationLogTargetLabel(): string
    {
        return '角色';
    }

    public function operationLogTargetName(): string
    {
        return $this->name;
    }

    /**
     * @return array<string, mixed>
     */
    public function operationLogValues(): array
    {
        return [
            'name' => $this->name,
            'description' => $this->description,
            'sort' => $this->sort,
            'status' => $this->status->getValue(),
            'permission_ids' => $this->permissionIds,
        ];
    }
}
