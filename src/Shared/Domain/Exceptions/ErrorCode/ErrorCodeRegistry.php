<?php

declare(strict_types=1);

namespace Shared\Domain\Exceptions\ErrorCode;

use InvalidArgumentException;
use Shared\Domain\Exceptions\ErrorCodeInterface;
use UnitEnum;

/**
 * 全局错误码注册表。
 *
 * 新增业务域错误码时，需要先定义枚举，再在这里注册枚举和业务域分段。
 */
final class ErrorCodeRegistry
{
    /**
     * @return array<class-string<ErrorCodeInterface>, ErrorCodeModule>
     */
    public static function enumModules(): array
    {
        return [
            SystemErrorCode::class => ErrorCodeModule::SYSTEM,
            AuthErrorCode::class => ErrorCodeModule::AUTH,
            AuditErrorCode::class => ErrorCodeModule::AUDIT,
        ];
    }

    /**
     * @return array<int, array{code: int, message: string, enum: class-string<ErrorCodeInterface>, name: string, module: string, module_label: string}>
     */
    public static function all(): array
    {
        self::assertConsistent();

        $items = [];
        foreach (self::enumModules() as $enumClass => $module) {
            foreach ($enumClass::cases() as $case) {
                /** @var ErrorCodeInterface&UnitEnum $case */
                $items[] = [
                    'code' => $case->getCode(),
                    'message' => $case->getMessage(),
                    'enum' => $enumClass,
                    'name' => $case->name,
                    'module' => $module->value,
                    'module_label' => $module->label(),
                ];
            }
        }

        usort($items, fn (array $a, array $b): int => $a['code'] <=> $b['code']);

        return $items;
    }

    public static function assertRegistered(ErrorCodeInterface $errorCode): void
    {
        self::assertConsistent();

        $enumClass = $errorCode::class;
        $enumModules = self::enumModules();

        if (! isset($enumModules[$enumClass])) {
            throw new InvalidArgumentException("错误码枚举未注册: {$enumClass}");
        }

        $module = $enumModules[$enumClass];
        if (! $module->contains($errorCode->getCode())) {
            throw new InvalidArgumentException(sprintf(
                '错误码 %d 不在 %s(%d-%d) 分段内',
                $errorCode->getCode(),
                $module->label(),
                $module->start(),
                $module->end()
            ));
        }
    }

    public static function httpStatusFor(int|ErrorCodeInterface $code, int $default = 400): int
    {
        $businessCode = $code instanceof ErrorCodeInterface ? $code->getCode() : $code;

        if ($businessCode >= 110000 && $businessCode < 110200) {
            return 401;
        }

        if ($businessCode >= 110200 && $businessCode < 110300) {
            return 403;
        }

        if ($businessCode === SystemErrorCode::DATA_NOT_FOUND->getCode()) {
            return 404;
        }

        if ($businessCode >= 100100 && $businessCode < 100200) {
            return 500;
        }

        if ($businessCode === SystemErrorCode::SERVICE_BUSY->getCode()) {
            return 503;
        }

        return $default;
    }

    public static function assertConsistent(): void
    {
        $seen = [];

        foreach (self::enumModules() as $enumClass => $module) {
            if (! enum_exists($enumClass) || ! is_subclass_of($enumClass, ErrorCodeInterface::class)) {
                throw new InvalidArgumentException("错误码枚举无效: {$enumClass}");
            }

            foreach ($enumClass::cases() as $case) {
                /** @var ErrorCodeInterface&UnitEnum $case */
                $code = $case->getCode();

                if (! $module->contains($code)) {
                    throw new InvalidArgumentException(sprintf(
                        '错误码 %d 不在 %s(%d-%d) 分段内',
                        $code,
                        $module->label(),
                        $module->start(),
                        $module->end()
                    ));
                }

                if (isset($seen[$code])) {
                    throw new InvalidArgumentException(sprintf(
                        '错误码 %d 重复: %s 和 %s',
                        $code,
                        $seen[$code],
                        $enumClass.'::'.$case->name
                    ));
                }

                $seen[$code] = $enumClass.'::'.$case->name;
            }
        }
    }
}
