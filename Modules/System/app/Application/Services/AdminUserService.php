<?php

declare(strict_types=1);

namespace Modules\System\Application\Services;

use Modules\System\Application\Commands\CreateAdminUserCommand;
use Modules\System\Application\Commands\UpdateAdminUserCommand;
use Modules\System\Application\Ports\Outbound\PolicySynchronizerInterface;
use Modules\System\Domain\Contracts\PasswordHasherInterface;
use Modules\System\Domain\Entities\AdminUser;
use Modules\System\Domain\Repositories\AdminUserRepositoryInterface;
use Modules\System\Domain\ValueObjects\Email;
use Modules\System\Domain\ValueObjects\Password;
use Modules\System\Domain\ValueObjects\Phone;
use Modules\System\Domain\ValueObjects\Status;
use Shared\Application\DTOs\RequestActorInfo;
use Shared\Application\Services\Concerns\RecordsOperationLog;
use Shared\Application\Services\OperationLogService;
use Shared\Application\Transactions\TransactionManagerInterface;
use Shared\Domain\Exceptions\BusinessException;
use Shared\Domain\OperationLogs\OperationAction;

/**
 * 后台用户应用服务：编排用户的增删改、角色分配与授权策略同步。
 */
readonly class AdminUserService
{
    use RecordsOperationLog;

    public function __construct(
        private AdminUserRepositoryInterface $adminUserRepository,
        private PolicySynchronizerInterface $policySynchronizer,
        private PasswordHasherInterface $passwordHasher,
        private TransactionManagerInterface $transactionManager,
        private OperationLogService $operationLogService
    ) {}

    /**
     * 创建用户：校验用户名唯一后落库，分配角色并同步授权策略，记录操作日志。
     */
    public function create(CreateAdminUserCommand $command, ?RequestActorInfo $requestInfo = null): AdminUser
    {
        return $this->transactionManager->run(function () use ($command, $requestInfo): AdminUser {
            if ($this->adminUserRepository->existsByUsername($command->username)) {
                throw BusinessException::alreadyExists('用户名已存在');
            }

            $user = new AdminUser(
                $command->username,
                Password::fromPlainText($command->password, $this->passwordHasher),
                $command->realname,
                new Email($command->email),
                new Phone($command->phone),
                $command->avatar,
                new Status($command->status)
            );

            $user = $this->adminUserRepository->save($user);

            // 仅当指定角色时才建立角色关联，避免空数组误清空已有角色
            if ($command->roleIds !== [] && $user->getId() !== null) {
                $userId = $user->getId()->getValue();
                $this->adminUserRepository->assignRoles($userId, $command->roleIds);
                $this->policySynchronizer->syncUserRoles($userId, $command->roleIds);
                $user->setRoleIds($command->roleIds);
            }

            $this->recordOperationLog(OperationAction::CREATE, null, $user, $requestInfo);

            return $user;
        });
    }

    /**
     * 更新用户：按 has* 标志位部分更新字段，角色变更后同步授权策略，记录前后差异。
     */
    public function update(int $id, UpdateAdminUserCommand $command, ?RequestActorInfo $requestInfo = null): AdminUser
    {
        return $this->transactionManager->run(function () use ($id, $command, $requestInfo): AdminUser {
            $before = $this->adminUserRepository->findById($id);
            if ($before === null) {
                throw BusinessException::notFound('用户不存在');
            }

            $user = clone $before;

            if ($command->hasUsername && $command->username !== null && $this->adminUserRepository->existsByUsername($command->username, $id)) {
                throw BusinessException::alreadyExists('用户名已存在');
            }

            if ($command->hasRealname) {
                $user->setRealname($command->realname ?? '');
            }

            if ($command->hasEmail) {
                $user->setEmail(new Email($command->email ?? ''));
            }

            if ($command->hasPhone) {
                $user->setPhone(new Phone($command->phone ?? ''));
            }

            if ($command->hasAvatar) {
                $user->setAvatar($command->avatar ?? '');
            }

            if ($command->hasPassword && $command->password !== null && $command->password !== '') {
                $user->changePassword(Password::fromPlainText($command->password, $this->passwordHasher));
            }

            if ($command->hasStatus && $command->status !== null) {
                $user->applyStatus($command->status);
            }

            $user = $this->adminUserRepository->save($user);

            if ($command->hasRoleIds && $command->roleIds !== null && $user->getId() !== null) {
                $userId = $user->getId()->getValue();
                $this->adminUserRepository->assignRoles($userId, $command->roleIds);
                $this->policySynchronizer->syncUserRoles($userId, $command->roleIds);
                $user->setRoleIds($command->roleIds);
            }

            $this->recordOperationLog(OperationAction::UPDATE, $before, $user, $requestInfo);

            return $user;
        });
    }

    /**
     * 删除用户：删除后清除其在授权策略中的角色关联，并记录删除日志。
     */
    public function delete(int $id, ?RequestActorInfo $requestInfo = null): bool
    {
        return $this->transactionManager->run(function () use ($id, $requestInfo): bool {
            $before = $this->adminUserRepository->findById($id);
            if ($before === null) {
                throw BusinessException::notFound('用户不存在');
            }

            $deleted = $this->adminUserRepository->delete($id);
            if ($deleted) {
                $this->policySynchronizer->clearUserRoles($id);
                $this->recordOperationLog(OperationAction::DELETE, $before, null, $requestInfo);
            }

            return $deleted;
        });
    }

    /** 按主键查找用户（直查仓储，返回实体或 null）。 */
    public function findById(int $id): ?AdminUser
    {
        return $this->adminUserRepository->findById($id);
    }

    /**
     * 分页查询用户列表。
     *
     * @param  array<string, mixed>  $filters
     * @return array{data: AdminUser[], total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        return $this->adminUserRepository->paginate($filters, $page, $perPage);
    }

    /** 提供 RecordsOperationLog 所需的操作日志服务实例。 */
    protected function getOperationLogService(): OperationLogService
    {
        return $this->operationLogService;
    }
}
