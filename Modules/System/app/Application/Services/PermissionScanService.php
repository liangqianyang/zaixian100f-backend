<?php

declare(strict_types=1);

namespace Modules\System\Application\Services;

use Modules\System\Application\Ports\Outbound\PermissionScannerInterface;
use Modules\System\Domain\Entities\Permission;
use Modules\System\Domain\Repositories\MenuRepositoryInterface;
use Modules\System\Domain\Repositories\PermissionRepositoryInterface;
use Modules\System\Domain\ValueObjects\MenuId;
use Shared\Application\Transactions\TransactionManagerInterface;
use Throwable;

/**
 * 权限扫描应用服务：扫描控制器权限注解并同步到仓储，支持新增/更新。
 */
readonly class PermissionScanService
{
    public function __construct(
        private PermissionScannerInterface $permissionScanner,
        private PermissionRepositoryInterface $permissionRepository,
        private MenuRepositoryInterface $menuRepository,
        private TransactionManagerInterface $transactionManager
    ) {}

    /**
     * 扫描指定目录下的权限定义并同步到仓储。
     * 按权限编码判断新增或更新，并解析关联菜单；整体在事务内执行。
     *
     * @return array{exists: bool, total: int, created: int, updated: int, items: array<array{action: string, code: string, name: string}>}
     *
     * @throws Throwable
     */
    public function syncFromPath(string $path): array
    {
        if (! $this->permissionScanner->exists($path)) {
            return [
                'exists' => false,
                'total' => 0,
                'created' => 0,
                'updated' => 0,
                'items' => [],
            ];
        }

        $permissions = $this->permissionScanner->scan($path);
        [$created, $updated, $items] = $this->transactionManager->run(function () use ($permissions): array {
            $created = 0;
            $updated = 0;
            $items = [];

            foreach ($permissions as $permissionData) {
                $menuId = $this->resolveMenuId($permissionData['menu_code']);
                $existing = $this->permissionRepository->findByCode($permissionData['code']);

                if ($existing === null) {
                    $permission = new Permission(
                        $permissionData['name'],
                        $permissionData['code'],
                        new MenuId($menuId),
                        $permissionData['description'],
                        $permissionData['type'],
                        $permissionData['path'],
                        $permissionData['method']
                    );
                    $this->permissionRepository->save($permission);
                    $created++;
                    $items[] = ['action' => 'created', 'code' => $permissionData['code'], 'name' => $permissionData['name']];

                    continue;
                }

                $existing->setName($permissionData['name']);
                $existing->setMenuId(new MenuId($menuId));
                $existing->setDescription($permissionData['description']);
                $existing->setType($permissionData['type']);
                $existing->setPath($permissionData['path']);
                $existing->setMethod($permissionData['method']);
                $this->permissionRepository->save($existing);
                $updated++;
                $items[] = ['action' => 'updated', 'code' => $permissionData['code'], 'name' => $permissionData['name']];
            }

            return [$created, $updated, $items];
        });

        return [
            'exists' => true,
            'total' => count($permissions),
            'created' => $created,
            'updated' => $updated,
            'items' => $items,
        ];
    }

    /** 按菜单编码解析菜单 id；空编码或查无对应菜单时返回 0（表示未关联）。 */
    private function resolveMenuId(string $menuCode): int
    {
        if ($menuCode === '') {
            return 0;
        }

        $menu = $this->menuRepository->findByCode($menuCode);

        return $menu?->getId()?->getValue() ?? 0;
    }
}
