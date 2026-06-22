<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Middleware;

use Closure;
use Illuminate\Http\Request;
use ReflectionMethod;
use Shared\Application\Commands\RecordBehaviorLogCommand;
use Shared\Application\Services\BehaviorLogService;
use Shared\Domain\BehaviorLogs\BehaviorType;
use Shared\Interfaces\Attributes\Permission;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use Tymon\JWTAuth\Facades\JWTAuth;

/**
 * 系统行为日志中间件。
 */
readonly class BehaviorLogMiddleware
{
    /** 注入行为日志应用服务。 */
    public function __construct(private BehaviorLogService $behaviorLogService) {}

    /**
     * 请求后置记录行为日志：解析当前操作（登出或权限注解），按需写入日志。
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $this->resolveUser();
        $response = $next($request);
        $action = $this->resolveAction($request);

        if ($action === null || $this->shouldSkip($request, $action['name'])) {
            return $response;
        }

        $this->behaviorLogService->recordQuietly(new RecordBehaviorLogCommand(
            actionName: $action['name'],
            actionLabel: $action['label'],
            userId: (int) ($user?->id ?? 0),
            userName: (string) ($user?->realname ?? $user?->name ?? $user?->username ?? ''),
            path: '/'.ltrim($request->path(), '/'),
            method: $request->method(),
            statusCode: $response->getStatusCode(),
            requestId: $request->headers->get('X-Request-Id') ?? $request->headers->get('X-Correlation-Id') ?? '',
            data: $this->resolveData($request),
            ip: $request->ip(),
            userAgent: (string) $request->userAgent()
        ));

        return $response;
    }

    /**
     * 解析本次请求对应的行为名与标签：优先匹配登出路径，否则取控制器方法的权限注解。
     *
     * @return array{name: string, label: string}|null
     */
    private function resolveAction(Request $request): ?array
    {
        if ($request->is('api/admin/logout')) {
            return [
                'name' => BehaviorType::BACKEND_LOGOUT->value,
                'label' => BehaviorType::BACKEND_LOGOUT->label(),
            ];
        }

        $permission = $this->resolvePermission($request);
        if ($permission !== null) {
            return [
                'name' => $permission->code,
                'label' => $permission->name,
            ];
        }

        return null;
    }

    /** 通过反射控制器方法读取首个 Permission 注解；无注解或无法定位返回 null。 */
    private function resolvePermission(Request $request): ?Permission
    {
        $controller = $request->route()?->getAction('controller');
        if (! is_string($controller) || ! str_contains($controller, '@')) {
            return null;
        }

        [$class, $method] = explode('@', $controller, 2);
        if (! class_exists($class) || ! method_exists($class, $method)) {
            return null;
        }

        $attributes = (new ReflectionMethod($class, $method))->getAttributes(Permission::class);
        if ($attributes === []) {
            return null;
        }

        $permission = $attributes[0]->newInstance();

        return $permission instanceof Permission ? $permission : null;
    }

    /** 是否跳过日志记录：OPTIONS 预检请求及行为日志自身的查询不记录，避免自循环。 */
    private function shouldSkip(Request $request, string $actionName): bool
    {
        return $request->isMethod('OPTIONS')
            || str_starts_with($actionName, 'system:behavior_log:');
    }

    /**
     * 收集日志附加数据：仅记录路由参数（已过滤非标量），避免记录敏感请求体。
     *
     * @return array<string, mixed>
     */
    private function resolveData(Request $request): array
    {
        $parameters = $request->route()?->parameters() ?? [];
        if ($parameters === []) {
            return [];
        }

        return ['route_parameters' => $this->normalizeParameters($parameters)];
    }

    /** 过滤路由参数：仅保留标量与 null，剔除模型绑定等复杂对象。 */
    private function normalizeParameters(array $parameters): array
    {
        return array_filter(
            $parameters,
            static fn (mixed $value): bool => is_scalar($value) || $value === null
        );
    }

    /** 从当前 JWT 取登录用户；未登录或解析失败返回 null（不抛异常干扰主流程）。 */
    private function resolveUser(): ?object
    {
        try {
            $user = JWTAuth::user();

            return is_object($user) ? $user : null;
        } catch (Throwable) {
            return null;
        }
    }
}
