<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Scanners;

use Illuminate\Support\Facades\File;
use Modules\System\Application\Ports\Outbound\PermissionScannerInterface;
use Modules\System\Domain\Entities\Permission as PermissionEntity;
use ReflectionClass;
use ReflectionMethod;
use Shared\Interfaces\Attributes\Permission as PermissionAttribute;

/**
 * 控制器权限注解扫描器
 */
class ControllerPermissionScanner implements PermissionScannerInterface
{
    /** 扫描路径是否存在（目录存在即视为可扫描）。 */
    public function exists(string $path): bool
    {
        return File::isDirectory($path);
    }

    /** 递归扫描目录下所有 PHP 文件，收集控制器方法上的权限注解定义。 */
    public function scan(string $path): array
    {
        $permissions = [];

        foreach (File::allFiles($path) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $className = $this->getClassNameFromFile($file->getPathname());
            if ($className === null) {
                continue;
            }

            $permissions = array_merge($permissions, $this->scanClass($className));
        }

        return $permissions;
    }

    /** 通过正则从文件内容解析命名空间与类名，拼成完整类名；无法解析返回 null。 */
    private function getClassNameFromFile(string $filePath): ?string
    {
        $content = File::get($filePath);

        if (! preg_match('/namespace\s+(.+?);/', $content, $namespaceMatches)) {
            return null;
        }

        if (! preg_match('/class\s+(\w+)/', $content, $classMatches)) {
            return null;
        }

        return $namespaceMatches[1].'\\'.$classMatches[1];
    }

    /**
     * 反射控制器类的公开方法，提取其 Permission 注解并匹配路由信息。
     *
     * @return array<array{code: string, name: string, menu_code: string, description: string, type: int, path: string, method: string}>
     */
    private function scanClass(string $className): array
    {
        $permissions = [];

        try {
            $reflection = new ReflectionClass($className);
        } catch (\ReflectionException) {
            return [];
        }

        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            foreach ($method->getAttributes(PermissionAttribute::class) as $attribute) {
                $permissionAttribute = $attribute->newInstance();
                $routeInfo = $this->getRouteInfo($className, $method->getName());

                $permissions[] = [
                    'code' => $permissionAttribute->code,
                    'name' => $permissionAttribute->name,
                    'menu_code' => $permissionAttribute->menuCode,
                    'description' => $permissionAttribute->description,
                    'type' => PermissionEntity::TYPE_API,
                    'path' => $routeInfo['path'],
                    'method' => $routeInfo['method'],
                ];
            }
        }

        return $permissions;
    }

    /**
     * 在已注册路由中查找控制器方法的 path 与 method；未命中返回空串。
     *
     * @return array{path: string, method: string}
     */
    private function getRouteInfo(string $className, string $methodName): array
    {
        foreach (app('router')->getRoutes() as $route) {
            $action = $route->getAction();
            if (! isset($action['controller'])) {
                continue;
            }

            if (str_contains($action['controller'], $className.'@'.$methodName)) {
                return [
                    'path' => '/'.ltrim($route->uri(), '/'),
                    'method' => $this->primaryMethod($route->methods()),
                ];
            }
        }

        return ['path' => '', 'method' => ''];
    }

    /**
     * Laravel 路由会为 GET 附带 HEAD，为 apiResource update 附带 PUT/PATCH。
     * 权限表只保存一个主方法，运行时再把 HEAD/PATCH 归一化后匹配。
     *
     * @param  string[]  $methods
     */
    private function primaryMethod(array $methods): string
    {
        $methods = array_values(array_unique(array_map('strtoupper', $methods)));
        $methods = array_values(array_filter($methods, fn (string $method): bool => $method !== 'HEAD'));

        if (in_array('PUT', $methods, true)) {
            return 'PUT';
        }

        return $methods[0] ?? '';
    }
}
