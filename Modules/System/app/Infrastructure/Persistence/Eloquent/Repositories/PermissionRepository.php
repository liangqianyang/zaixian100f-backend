<?php

declare(strict_types=1);

namespace Modules\System\Infrastructure\Persistence\Eloquent\Repositories;

use DateMalformedStringException;
use DateTimeImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\System\Domain\Entities\Permission;
use Modules\System\Domain\Repositories\PermissionRepositoryInterface;
use Modules\System\Domain\ValueObjects\MenuId;
use Modules\System\Domain\ValueObjects\PermissionId;
use Modules\System\Domain\ValueObjects\Status;
use Modules\System\Infrastructure\Persistence\Eloquent\Models\PermissionModel;
use Shared\Domain\Exceptions\BusinessException;
use Shared\Domain\Exceptions\EntityNotFoundException;

/**
 * 权限仓储实现
 */
class PermissionRepository implements PermissionRepositoryInterface
{
    private const string PATH_PERMISSION_CACHE_VERSION_KEY = 'system:permission:path_lookup:version';

    private const string PATH_PERMISSION_CACHE_MISS = '__permission_not_found__';

    private const int PATH_PERMISSION_CACHE_TTL_SECONDS = 3600;

    /**
     * 根据 ID 查找权限
     *
     * @param  int  $id  权限 ID
     *
     * @throws DateMalformedStringException
     */
    public function findById(int $id): ?Permission
    {
        $model = PermissionModel::find($id);

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * 根据编码查找权限
     *
     * @param  string  $code  权限编码
     *
     * @throws DateMalformedStringException
     */
    public function findByCode(string $code): ?Permission
    {
        $model = PermissionModel::where('code', $code)->first();

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * 根据 ID 数组批量查找权限
     *
     * @param  array<int>  $ids  权限 ID 数组
     * @return array<Permission>
     *
     * @throws DateMalformedStringException
     */
    public function findByIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $models = PermissionModel::whereIn('id', $ids)->orderBy('sort')->get();

        return $models->map(fn ($model) => $this->toEntity($model))->toArray();
    }

    /**
     * 根据菜单 ID 查找权限列表
     *
     * @param  int  $menuId  菜单 ID
     * @return array<Permission>
     *
     * @throws DateMalformedStringException
     */
    public function findByMenuId(int $menuId): array
    {
        $models = PermissionModel::where('menu_id', $menuId)->orderBy('sort')->get();

        return $models->map(fn ($model) => $this->toEntity($model))->toArray();
    }

    /**
     * 保存权限（新增或更新）
     *
     * @param  Permission  $permission  权限实体
     *
     * @throws EntityNotFoundException
     */
    public function save(Permission $permission): Permission
    {
        $data = [
            'menu_id' => $permission->getMenuId()->getValue(),
            'name' => $permission->getName(),
            'code' => $permission->getCode(),
            'description' => $permission->getDescription(),
            'type' => $permission->getType(),
            'path' => $permission->getPath(),
            'method' => $permission->getMethod(),
            'sort' => $permission->getSort(),
            'status' => $permission->getStatus()->getValue(),
        ];

        if ($permission->getId() !== null) {
            $id = $permission->getId()->getValue();
            $affected = PermissionModel::query()->whereKey($id)->update($data);
            if ($affected === 0 && ! PermissionModel::query()->whereKey($id)->exists()) {
                throw BusinessException::notFound('权限不存在，保存失败');
            }
        } else {
            $model = PermissionModel::create($data);
            $permission->setId(new PermissionId($model->id));
        }

        $this->invalidatePathPermissionCacheAfterCommit();

        return $permission;
    }

    /**
     * 批量保存权限
     *
     * @param  array<Permission>  $permissions  权限实体数组
     *
     * @throws EntityNotFoundException
     */
    public function saveMany(array $permissions): void
    {
        foreach ($permissions as $permission) {
            $this->save($permission);
        }
    }

    /**
     * 删除权限
     *
     * @param  int  $id  权限 ID
     */
    public function delete(int $id): bool
    {
        DB::table('role_permissions')->where('permission_id', $id)->delete();

        $deleted = PermissionModel::destroy($id) > 0;
        if ($deleted) {
            $this->invalidatePathPermissionCacheAfterCommit();
        }

        return $deleted;
    }

    /**
     * 分页查询权限列表
     *
     * @param  array<string, mixed>  $filters  过滤条件
     * @param  int  $page  页码
     * @param  int  $perPage  每页数量
     * @return array{data: array<Permission>, total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $query = PermissionModel::query();

        if (isset($filters['name'])) {
            $query->where('name', 'like', '%'.$filters['name'].'%');
        }

        if (isset($filters['code'])) {
            $query->where('code', 'like', '%'.$filters['code'].'%');
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['menu_id'])) {
            $query->where('menu_id', $filters['menu_id']);
        }

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        $total = $query->count();
        $models = $query->orderBy('sort')
            ->orderBy('id', 'desc')
            ->skip(($page - 1) * $perPage)
            ->take($perPage)
            ->get();

        $data = $models->map(fn ($model) => $this->toEntity($model))->toArray();

        return ['data' => $data, 'total' => $total];
    }

    /**
     * 获取所有启用的权限
     *
     * @return array<Permission>
     *
     * @throws DateMalformedStringException
     */
    public function findAllEnabled(): array
    {
        $models = PermissionModel::where('status', Status::ENABLED)
            ->orderBy('sort')
            ->get();

        return $models->map(fn ($model) => $this->toEntity($model))->toArray();
    }

    /**
     * 根据权限编码列表查找启用权限
     *
     * @param  string[]  $codes
     * @return array<Permission>
     *
     * @throws DateMalformedStringException
     */
    public function findEnabledByCodes(array $codes): array
    {
        if (empty($codes)) {
            return [];
        }

        $models = PermissionModel::where('status', Status::ENABLED)
            ->whereIn('code', array_values(array_unique($codes)))
            ->orderBy('sort')
            ->get();

        return $models->map(fn ($model) => $this->toEntity($model))->toArray();
    }

    /**
     * 检查权限编码是否存在
     *
     * @param  string  $code  权限编码
     * @param  int|null  $excludeId  排除的权限 ID（用于更新时检查）
     */
    public function existsByCode(string $code, ?int $excludeId = null): bool
    {
        $query = PermissionModel::where('code', $code);
        if ($excludeId !== null) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * 根据路径和请求方法查找权限
     *
     * @param  string  $path  路由路径
     * @param  string  $method  请求方法（GET、POST 等）
     *
     * @throws DateMalformedStringException
     */
    public function findByPathAndMethod(string $path, string $method): ?Permission
    {
        $method = $this->normalizeHttpMethod($method);
        $cacheKey = $this->pathPermissionCacheKey($path, $method);

        $cached = Cache::remember(
            $cacheKey,
            self::PATH_PERMISSION_CACHE_TTL_SECONDS,
            fn (): Permission|string => $this->findByPathAndMethodFromDatabase($path, $method)
                ?? self::PATH_PERMISSION_CACHE_MISS
        );

        return $cached instanceof Permission ? $cached : null;
    }

    /**
     * 回源查库匹配路径权限：先精确匹配 path，未命中再做段数过滤+方法通配的模糊匹配。
     *
     * @throws DateMalformedStringException
     */
    private function findByPathAndMethodFromDatabase(string $path, string $method): ?Permission
    {
        $query = PermissionModel::where('status', Status::ENABLED)
            ->where('path', $path);
        $this->applyMethodFilter($query, $method);

        $model = $query->first();
        if ($model !== null) {
            return $this->toEntity($model);
        }

        $query = PermissionModel::where('status', Status::ENABLED)
            ->where('path', '!=', '');
        $this->applyMethodFilter($query, $method);
        $this->applyPathSegmentFilter($query, $path);

        $models = $query
            ->get();

        $model = $models->first(function (PermissionModel $model) use ($path, $method): bool {
            $methods = array_map(
                fn (string $configuredMethod): string => $this->normalizeHttpMethod($configuredMethod),
                array_filter(array_map('trim', explode('|', $model->method)))
            );

            $methodMatches = in_array('*', $methods, true) || in_array($method, $methods, true);

            return $methodMatches && $this->pathMatches($model->path, $path);
        });

        return $model ? $this->toEntity($model) : null;
    }

    /** 路径权限缓存键：含版本号、方法与路径哈希，保证失效后自然淘汰。 */
    private function pathPermissionCacheKey(string $path, string $method): string
    {
        return sprintf(
            'system:permission:path_lookup:%s:%s:%s',
            $this->pathPermissionCacheVersion(),
            $method,
            sha1($path)
        );
    }

    /** 当前路径权限缓存版本号；不存在时初始化为 '1'。 */
    private function pathPermissionCacheVersion(): string
    {
        $version = Cache::get(self::PATH_PERMISSION_CACHE_VERSION_KEY);
        if (is_string($version) && $version !== '') {
            return $version;
        }

        $version = '1';
        Cache::forever(self::PATH_PERMISSION_CACHE_VERSION_KEY, $version);

        return $version;
    }

    /** 立即失效路径权限缓存：用时间戳递增版本号使旧缓存键失效。 */
    private function invalidatePathPermissionCache(): void
    {
        Cache::forever(self::PATH_PERMISSION_CACHE_VERSION_KEY, (string) microtime(true));
    }

    /** 在事务提交后再失效缓存，避免事务回滚时误清缓存导致短暂缓存击穿。 */
    private function invalidatePathPermissionCacheAfterCommit(): void
    {
        if (DB::transactionLevel() > 0) {
            DB::afterCommit(fn () => $this->invalidatePathPermissionCache());

            return;
        }

        $this->invalidatePathPermissionCache();
    }

    /** 按路径段数过滤候选权限，缩小模糊匹配范围（仅保留段数相同的候选）。 */
    private function applyPathSegmentFilter(Builder $query, string $path): void
    {
        $segmentCount = $this->pathSegmentCount($path);
        if ($segmentCount === 0) {
            $query->whereRaw("TRIM(BOTH '/' FROM path) = ''");

            return;
        }

        $trimmedPath = "TRIM(BOTH '/' FROM path)";
        $query->whereRaw(
            "((LENGTH({$trimmedPath}) - LENGTH(REPLACE({$trimmedPath}, '/', ''))) + 1) = ?",
            [$segmentCount]
        );
    }

    /** 计算路径段数（按 / 分割，去首尾斜杠；空路径为 0）。 */
    private function pathSegmentCount(string $path): int
    {
        $trimmedPath = trim($path, '/');

        return $trimmedPath === '' ? 0 : count(explode('/', $trimmedPath));
    }

    /** 给查询叠加方法匹配条件：匹配通配 *、精确、以及 | 分隔列表中的各位置。 */
    private function applyMethodFilter(Builder $query, string $method): void
    {
        $methodCandidates = $this->methodCandidates($method);

        $query->where(function ($query) use ($methodCandidates): void {
            $query->where('method', '*');

            foreach ($methodCandidates as $candidate) {
                $query->orWhere('method', $candidate)
                    ->orWhere('method', 'like', $candidate.'|%')
                    ->orWhere('method', 'like', '%|'.$candidate)
                    ->orWhere('method', 'like', '%|'.$candidate.'|%');
            }
        });
    }

    /**
     * @return string[]
     */
    private function methodCandidates(string $method): array
    {
        return match ($method) {
            'GET' => ['GET', 'HEAD'],
            'PUT' => ['PUT', 'PATCH'],
            default => [$method],
        };
    }

    /** 逐段比对配置路径与请求路径；通配段、路由参数段视为匹配。 */
    private function pathMatches(string $configuredPath, string $requestPath): bool
    {
        $configuredSegments = explode('/', trim($configuredPath, '/'));
        $requestSegments = explode('/', trim($requestPath, '/'));

        if (count($configuredSegments) !== count($requestSegments)) {
            return false;
        }

        foreach ($configuredSegments as $index => $configuredSegment) {
            $requestSegment = $requestSegments[$index];
            if ($configuredSegment === '*' || $this->isRouteParameter($configuredSegment) || $this->isRouteParameter($requestSegment)) {
                continue;
            }

            if ($configuredSegment !== $requestSegment) {
                return false;
            }
        }

        return true;
    }

    /** 判断路径段是否为路由参数（{id} 形式）。 */
    private function isRouteParameter(string $segment): bool
    {
        return str_starts_with($segment, '{') && str_ends_with($segment, '}');
    }

    /** 归一化 HTTP 方法：HEAD→GET、PATCH→PUT，便于与权限配置匹配。 */
    private function normalizeHttpMethod(string $method): string
    {
        return match (strtoupper(trim($method))) {
            'HEAD' => 'GET',
            'PATCH' => 'PUT',
            default => strtoupper(trim($method)),
        };
    }

    /**
     * 将 Model 转换为 Entity
     *
     * @throws DateMalformedStringException
     */
    private function toEntity(PermissionModel $model): Permission
    {
        $permission = new Permission(
            $model->name,
            $model->code,
            new MenuId($model->menu_id),
            $model->description,
            $model->type,
            $model->path,
            $model->method,
            $model->sort,
            new Status($model->status)
        );

        $permission->setId(new PermissionId($model->id));
        $permission->setCreatedAt(new DateTimeImmutable($model->created_at->toDateTimeString()));
        $permission->setUpdatedAt(new DateTimeImmutable($model->updated_at->toDateTimeString()));

        return $permission;
    }
}
