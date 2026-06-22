<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * 创建值对象
 */
class MakeValueObjectCommand extends Command
{
    protected $signature = 'make:value-object {name : 值对象名称} {--module=System : 所属模块} {--type=string : 值类型 (string|int|bool)}';

    protected $description = '创建 DDD 值对象';

    /** 执行值对象脚手架：按 --type 选择对应模板生成值对象类。 */
    public function handle(): int
    {
        $name = Str::studly($this->argument('name'));
        $module = Str::studly($this->option('module'));
        $type = $this->option('type');

        $path = base_path("Modules/{$module}/app/Domain/ValueObjects/{$name}.php");
        $dir = dirname($path);

        if (! File::isDirectory($dir)) {
            File::makeDirectory($dir, 0755, true);
        }

        if (File::exists($path)) {
            $this->error("值对象 {$name} 已存在!");

            return Command::FAILURE;
        }

        $stub = match ($type) {
            'int' => $this->getIntStub($name, $module),
            'bool' => $this->getBoolStub($name, $module),
            default => $this->getStringStub($name, $module),
        };

        File::put($path, $stub);
        $this->info("[创建] Modules/{$module}/app/Domain/ValueObjects/{$name}.php");
        $this->info("值对象 {$name} 创建成功!");

        return Command::SUCCESS;
    }

    /** 返回 string 类型值对象模板代码。 */
    private function getStringStub(string $name, string $module): string
    {
        return <<<PHP
<?php

declare(strict_types=1);

namespace Modules\\{$module}\\Domain\\ValueObjects;

/**
 * {$name} 值对象
 */
readonly class {$name}
{
    public function __construct(private string \$value = '') {}

    public function getValue(): string
    {
        return \$this->value;
    }

    public function isEmpty(): bool
    {
        return \$this->value === '';
    }

    public function equals({$name} \$other): bool
    {
        return \$this->value === \$other->getValue();
    }

    public function __toString(): string
    {
        return \$this->value;
    }
}

PHP;
    }

    /** 返回 int 类型值对象模板代码。 */
    private function getIntStub(string $name, string $module): string
    {
        return <<<PHP
<?php

declare(strict_types=1);

namespace Modules\\{$module}\\Domain\\ValueObjects;

/**
 * {$name} 值对象
 */
readonly class {$name}
{
    public function __construct(private int \$value = 0) {}

    public function getValue(): int
    {
        return \$this->value;
    }

    public function isZero(): bool
    {
        return \$this->value === 0;
    }

    public function equals({$name} \$other): bool
    {
        return \$this->value === \$other->getValue();
    }
}

PHP;
    }

    /** 返回 bool 类型值对象模板代码。 */
    private function getBoolStub(string $name, string $module): string
    {
        return <<<PHP
<?php

declare(strict_types=1);

namespace Modules\\{$module}\\Domain\\ValueObjects;

/**
 * {$name} 值对象
 */
readonly class {$name}
{
    public function __construct(private bool \$value = false) {}

    public function getValue(): bool
    {
        return \$this->value;
    }

    public function isTrue(): bool
    {
        return \$this->value === true;
    }

    public function isFalse(): bool
    {
        return \$this->value === false;
    }

    public function equals({$name} \$other): bool
    {
        return \$this->value === \$other->getValue();
    }
}

PHP;
    }
}
