<?php

declare(strict_types=1);

namespace Modules\System\Console\Commands;

use Modules\System\Domain\Entities\Permission;
use Modules\System\Domain\Repositories\MenuRepositoryInterface;
use Modules\System\Domain\Repositories\PermissionRepositoryInterface;
use Modules\System\Domain\ValueObjects\MenuId;
use Modules\System\Shared\Attributes\Permission as PermissionAttribute;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use ReflectionClass;
use ReflectionMethod;
use Symfony\Component\Console\Command\Command as CommandAlias;

/**
 * 扫描权限注解并同步到数据库
 */
class ScanPermissionsCommand extends Command
{
    protected $signature = 'permission:scan {--path= : 控制器目录路径}';
    protected $description = '扫描控制器权限注解并同步到数据库';

    public function __construct(
        private readonly PermissionRepositoryInterface $permissionRepository,
        private readonly MenuRepositoryInterface $menuRepository
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $path = $this->option('path') ?: base_path('Modules/System/app/Interfaces/Controllers');

        $this->info('开始扫描权限注解...');
        $this->info("扫描目录: {$path}");

        $permissions = $this->scanControllers($path);

        $this->info('找到 ' . count($permissions) . ' 个权限');

        $created = 0;
        $updated = 0;

        foreach ($permissions as $permData) {
            $existing = $this->permissionRepository->findByCode($permData['code']);

            if ($existing === null) {
                // 创建新权限
                $permission = new Permission(
                    $permData['name'],
                    $permData['code'],
                    new MenuId($permData['menu_id']),
                    $permData['description'],
                    $permData['type'],
                    $permData['path'],
                    $permData['method']
                );
                $this->permissionRepository->save($permission);
                $created++;
                $this->line("  [新增] {$permData['code']} - {$permData['name']}");
            } else {
                // 更新权限
                $existing->setName($permData['name']);
                $existing->setMenuId(new MenuId($permData['menu_id']));
                $existing->setDescription($permData['description']);
                $existing->setType($permData['type']);
                $existing->setPath($permData['path']);
                $existing->setMethod($permData['method']);
                $this->permissionRepository->save($existing);
                $updated++;
                $this->line("  [更新] {$permData['code']} - {$permData['name']}");
            }
        }

        $this->info("扫描完成: 新增 {$created} 个, 更新 {$updated} 个");

        return CommandAlias::SUCCESS;
    }

    /**
     * 扫描控制器目录
     *
     * @return array<array<string, mixed>>
     */
    private function scanControllers(string $path): array
    {
        $permissions = [];

        if (!File::isDirectory($path)) {
            $this->error("目录不存在: {$path}");
            return [];
        }

        $files = File::allFiles($path);

        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $className = $this->getClassNameFromFile($file->getPathname());
            if ($className === null) {
                continue;
            }

            $classPermissions = $this->scanClass($className);
            $permissions = array_merge($permissions, $classPermissions);
        }

        return $permissions;
    }

    /**
     * 从文件中获取类名
     */
    private function getClassNameFromFile(string $filePath): ?string
    {
        $content = File::get($filePath);

        // 获取命名空间
        if (preg_match('/namespace\s+(.+?);/', $content, $matches)) {
            $namespace = $matches[1];
        } else {
            return null;
        }

        // 获取类名
        if (preg_match('/class\s+(\w+)/', $content, $matches)) {
            $className = $matches[1];
        } else {
            return null;
        }

        return $namespace . '\\' . $className;
    }

    /**
     * 扫描类的权限注解
     *
     * @return array<array<string, mixed>>
     */
    private function scanClass(string $className): array
    {
        $permissions = [];

        try {
            $reflection = new ReflectionClass($className);
        } catch (\ReflectionException $e) {
            return [];
        }

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            $attributes = $method->getAttributes(PermissionAttribute::class);

            foreach ($attributes as $attribute) {
                $permAttr = $attribute->newInstance();

                // 获取路由路径和方法
                $routeInfo = $this->getRouteInfo($className, $method->getName());

                // 获取菜单ID
                $menuId = 0;
                if ($permAttr->menuCode !== '') {
                    $menu = $this->menuRepository->findByCode($permAttr->menuCode);
                    if ($menu !== null && $menu->getId() !== null) {
                        $menuId = $menu->getId()->getValue();
                    }
                }

                $permissions[] = [
                    'code' => $permAttr->code,
                    'name' => $permAttr->name,
                    'menu_id' => $menuId,
                    'description' => $permAttr->description,
                    'type' => $permAttr->type,
                    'path' => $routeInfo['path'],
                    'method' => $routeInfo['method'],
                ];
            }
        }

        return $permissions;
    }

    /**
     * 获取路由信息
     *
     * @return array{path: string, method: string}
     */
    private function getRouteInfo(string $className, string $methodName): array
    {
        // 简单实现：从类名和方法名推断路由
        // 实际应该从路由表中查找
        $routes = app('router')->getRoutes();

        foreach ($routes as $route) {
            $action = $route->getAction();
            if (isset($action['controller'])) {
                $controller = $action['controller'];
                if (str_contains($controller, $className . '@' . $methodName) ||
                    str_contains($controller, $className . '::class')) {
                    return [
                        'path' => '/' . ltrim($route->uri(), '/'),
                        'method' => implode('|', $route->methods()),
                    ];
                }
            }
        }

        return ['path' => '', 'method' => ''];
    }
}
