<?php

declare(strict_types=1);

namespace Modules\System\Application\Ports\Outbound;

/**
 * 权限扫描器
 */
interface PermissionScannerInterface
{
    /**
     * 判断扫描路径是否存在
     */
    public function exists(string $path): bool;

    /**
     * 扫描权限定义
     *
     * @return array<array{code: string, name: string, menu_code: string, description: string, type: int, path: string, method: string}>
     */
    public function scan(string $path): array;
}
