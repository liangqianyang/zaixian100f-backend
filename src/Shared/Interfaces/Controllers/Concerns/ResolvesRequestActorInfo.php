<?php

declare(strict_types=1);

namespace Shared\Interfaces\Controllers\Concerns;

use Illuminate\Http\Request;
use Shared\Application\DTOs\RequestActorInfo;
use Throwable;
use Tymon\JWTAuth\Facades\JWTAuth;

trait ResolvesRequestActorInfo
{
    protected function requestActorInfo(Request $request): RequestActorInfo
    {
        return new RequestActorInfo(
            operatorId: $this->requestActorId(),
            operatorName: $this->requestActorName(),
            ip: $request->ip(),
            userAgent: $request->userAgent(),
            requestId: $this->requestTraceId($request)
        );
    }

    private function requestActorId(): ?int
    {
        try {
            $user = JWTAuth::user();

            return $user?->id === null ? null : (int) $user->id;
        } catch (Throwable) {
            return null;
        }
    }

    private function requestActorName(): string
    {
        try {
            $user = JWTAuth::user();
            if ($user === null) {
                return '';
            }

            return (string) ($user->realname ?? $user->name ?? $user->username ?? '');
        } catch (Throwable) {
            return '';
        }
    }

    private function requestTraceId(Request $request): ?string
    {
        return $request->headers->get('X-Request-Id') ?? $request->headers->get('X-Correlation-Id');
    }
}
