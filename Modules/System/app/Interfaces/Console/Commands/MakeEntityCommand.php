<?php

declare(strict_types=1);

namespace Modules\System\Interfaces\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * 创建领域实体
 */
class MakeEntityCommand extends Command
{
    protected $signature = 'make:entity {name : 实体名称} {--module=System : 所属模块}';

    protected $description = '创建 DDD 领域实体';

    /** 执行实体脚手架：生成实体类与配套 id 值对象。 */
    public function handle(): int
    {
        $name = Str::studly($this->argument('name'));
        $module = Str::studly($this->option('module'));

        $entityPath = base_path("Modules/{$module}/app/Domain/Entities/{$name}.php");
        $idPath = base_path("Modules/{$module}/app/Domain/ValueObjects/{$name}Id.php");

        // 检查目录
        $entityDir = dirname($entityPath);
        $idDir = dirname($idPath);

        if (! File::isDirectory($entityDir)) {
            File::makeDirectory($entityDir, 0755, true);
        }
        if (! File::isDirectory($idDir)) {
            File::makeDirectory($idDir, 0755, true);
        }

        // 生成实体
        if (File::exists($entityPath)) {
            $this->error("实体 {$name} 已存在!");

            return Command::FAILURE;
        }

        File::put($entityPath, $this->getEntityStub($name, $module));
        $this->info("[创建] Modules/{$module}/app/Domain/Entities/{$name}.php");

        // 生成 ID 值对象
        if (! File::exists($idPath)) {
            File::put($idPath, $this->getIdStub($name, $module));
            $this->info("[创建] Modules/{$module}/app/Domain/ValueObjects/{$name}Id.php");
        }

        $this->newLine();
        $this->info("实体 {$name} 创建成功!");

        return Command::SUCCESS;
    }

    /** 返回实体类模板代码。 */
    private function getEntityStub(string $name, string $module): string
    {
        return <<<PHP
<?php

declare(strict_types=1);

namespace Modules\\{$module}\\Domain\\Entities;

use Modules\\{$module}\\Domain\\ValueObjects\\{$name}Id;
use Modules\\{$module}\\Domain\\ValueObjects\\Status;
use DateTimeImmutable;

/**
 * {$name} 实体
 */
class {$name}
{
    private ?{$name}Id \$id = null;
    private ?DateTimeImmutable \$createdAt = null;
    private ?DateTimeImmutable \$updatedAt = null;

    public function __construct(
        private string \$name,
        private Status \$status = new Status(Status::ENABLED)
    ) {}

    public function getId(): ?{$name}Id
    {
        return \$this->id;
    }

    public function setId({$name}Id \$id): void
    {
        \$this->id = \$id;
    }

    public function getName(): string
    {
        return \$this->name;
    }

    public function setName(string \$name): void
    {
        \$this->name = \$name;
    }

    public function getStatus(): Status
    {
        return \$this->status;
    }

    public function enable(): void
    {
        \$this->status = new Status(Status::ENABLED);
    }

    public function disable(): void
    {
        \$this->status = new Status(Status::DISABLED);
    }

    public function getCreatedAt(): ?DateTimeImmutable
    {
        return \$this->createdAt;
    }

    public function setCreatedAt(DateTimeImmutable \$createdAt): void
    {
        \$this->createdAt = \$createdAt;
    }

    public function getUpdatedAt(): ?DateTimeImmutable
    {
        return \$this->updatedAt;
    }

    public function setUpdatedAt(DateTimeImmutable \$updatedAt): void
    {
        \$this->updatedAt = \$updatedAt;
    }
}

PHP;
    }

    /** 返回配套 id 值对象模板代码。 */
    private function getIdStub(string $name, string $module): string
    {
        return <<<PHP
<?php

declare(strict_types=1);

namespace Modules\\{$module}\\Domain\\ValueObjects;

/**
 * {$name} ID 值对象
 */
readonly class {$name}Id
{
    public function __construct(private int \$value) {}

    public function getValue(): int
    {
        return \$this->value;
    }

    public function equals({$name}Id \$other): bool
    {
        return \$this->value === \$other->getValue();
    }
}

PHP;
    }
}
