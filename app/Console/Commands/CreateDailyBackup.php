<?php

namespace App\Console\Commands;

use App\Models\Backup;
use App\Models\Sale;
use App\Models\Product;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\Purchase;
use App\Models\Stock;
use App\Models\Payment;
use App\Models\Expense;
use App\Models\Warehouse;
use App\Models\Location;
use App\Models\Vehicle;
use App\Models\User;
use App\Models\SaleReturn;
use App\Models\Baqaya;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Carbon\Carbon;
use Symfony\Component\Process\Process;
use Throwable;

class CreateDailyBackup extends Command
{
    protected $signature = 'backup:daily
                            {--tenant= : Save backup entry scoped for a specific tenant ID}
                            {--force : Create another backup even if one already exists today}';

    protected $description = 'Create database backup and save backup details';

    public function handle(): int
    {
        $tenantOpt = $this->option('tenant');
        $tenantId = ($tenantOpt !== null && $tenantOpt !== '')
            ? (int) $tenantOpt
            : Tenant::where('is_active', true)->orderBy('id')->value('id');

        $alreadyBackedUpToday = Backup::withoutGlobalScope('tenant')
            ->when($tenantId !== null, fn ($q) => $q->where('tenant_id', $tenantId))
            ->whereDate('created_at', Carbon::today())
            ->exists();

        if ($alreadyBackedUpToday && !$this->option('force')) {
            $this->info('Today backup already exists.');

            return self::SUCCESS;
        }

        $this->info('Starting database backup...');

        $filename = 'backup-' . Carbon::now()->format('Y-m-d-H-i-s') . '.sql';

        $backupDir = storage_path('app/backups');

        $filePath = $backupDir . DIRECTORY_SEPARATOR . $filename;

        try {

            // Create backup directory
            if (!File::exists($backupDir)) {
                File::makeDirectory($backupDir, 0755, true);
            }

            // Database configuration
            $dbHost = config('database.connections.mysql.host');
            $dbPort = config('database.connections.mysql.port');
            $dbName = config('database.connections.mysql.database');
            $dbUser = config('database.connections.mysql.username');
            $dbPass = config('database.connections.mysql.password');

            if (!$dbName || !$dbUser) {
                $this->error('Database name or username is missing.');

                return self::FAILURE;
            }

            $dumpedOk = false;
            $mysqldumpPath = $this->findMysqldump();

            if ($mysqldumpPath && function_exists('proc_open')) {
                $this->info('Using MySQL backup program: ' . $mysqldumpPath);

                $arguments = [
                    $mysqldumpPath,
                    '--user=' . $dbUser,
                    '--host=' . $dbHost,
                    '--port=' . $dbPort,
                    '--result-file=' . $filePath,
                ];

                if ($dbPass !== null && $dbPass !== '') {
                    $arguments[] = '--password=' . $dbPass;
                }

                $arguments[] = $dbName;

                try {
                    $process = new Process($arguments);
                    $process->setTimeout(600);
                    $process->run();

                    if ($process->isSuccessful() && File::exists($filePath) && File::size($filePath) > 0) {
                        $dumpedOk = true;
                    }
                } catch (Throwable $procErr) {
                    logger()->warning('mysqldump process unavailable, using PDO fallback: ' . $procErr->getMessage());
                }
            }

            if (!$dumpedOk) {
                if (File::exists($filePath)) {
                    File::delete($filePath);
                }
                $this->info('Using PHP PDO fallback SQL dump (cPanel/shared-host compatible)...');
                $this->dumpWithPdo($filePath);
            }

            // Check SQL file
            if (!File::exists($filePath) || File::size($filePath) <= 0) {

                if (File::exists($filePath)) {
                    File::delete($filePath);
                }

                $this->error('SQL backup file was not created or is empty.');

                return self::FAILURE;
            }

            // File size
            $fileSize = File::size($filePath);

            $fileSizeFormatted = $this->formatSizeUnits($fileSize);

            // SYSTEM SUMMARY

            $systemSummary = [];

            // Inventory
            $systemSummary['warehouses'] = $this->safeCount(Warehouse::class, false, $tenantId);
            $systemSummary['locations'] = $this->safeCount(Location::class, false, $tenantId);
            $systemSummary['products'] = $this->safeCount(Product::class, false, $tenantId);
            $systemSummary['stocks'] = $this->safeCount(Stock::class, false, $tenantId);
            $systemSummary['vehicles'] = $this->safeCount(Vehicle::class, false, $tenantId);

            // People
            $systemSummary['customers'] = $this->safeCount(Customer::class, false, $tenantId);
            $systemSummary['suppliers'] = $this->safeCount(Supplier::class, false, $tenantId);
            $systemSummary['users'] = $this->safeCount(User::class, false, $tenantId);

            // Transactions
            $systemSummary['sales'] = $this->safeCount(Sale::class, false, $tenantId);
            $systemSummary['sales_returns'] = $this->safeCount(SaleReturn::class, false, $tenantId);
            $systemSummary['purchases'] = $this->safeCount(Purchase::class, false, $tenantId);
            $systemSummary['payments'] = $this->safeCount(Payment::class, false, $tenantId);
            $systemSummary['expenses'] = $this->safeCount(Expense::class, false, $tenantId);
            $systemSummary['baqaya'] = $this->safeCount(Baqaya::class, false, $tenantId);

            // Financial totals
            $systemSummary['total_sales_amount'] = $this->safeSum(Sale::class, 'total_amount', false, $tenantId);
            $systemSummary['total_purchase_amount'] = $this->safeSum(Purchase::class, 'total_amount', false, $tenantId);
            $systemSummary['total_expenses'] = $this->safeSum(Expense::class, 'amount', false, $tenantId);
            $systemSummary['total_payments'] = $this->safeSum(Payment::class, 'amount', false, $tenantId);

            // Sales summary
            $salesSummary = [
                'total_sales' => $this->safeCount(Sale::class, false, $tenantId),
                'total_amount' => $this->safeSum(Sale::class, 'total_amount', false, $tenantId),
                'today_sales' => $this->safeCount(Sale::class, true, $tenantId),
                'today_amount' => $this->safeSum(Sale::class, 'total_amount', true, $tenantId),
            ];

            // Products summary
            $productsSummary = $this->safeGet(
                Product::class,
                ['id', 'name', 'sku'],
                50,
                $tenantId
            );

            // Save backup entry in database
            $backup = Backup::create([
                'tenant_id' => $tenantId,
                'file_name' => $filename,
                'file_path' => 'backups/' . $filename,
                'file_size' => $fileSizeFormatted,
                'sales_summary' => $salesSummary,
                'products_summary' => $productsSummary,
                'system_summary' => $systemSummary,
            ]);

            if (!$backup || !$backup->exists) {
                File::delete($filePath);

                $this->error('SQL file was created, but backup database entry could not be saved.');

                return self::FAILURE;
            }

            logger()->info("Automated database backup created: {$filename} (tenant=" . ($tenantId ?? 'global') . ", size={$fileSizeFormatted})");
            $this->info('Backup successful!');
            $this->info('File: ' . $filename);
            $this->info('Size: ' . $fileSizeFormatted);
            $this->info('Backup ID: ' . $backup->id);

            return self::SUCCESS;

        } catch (Throwable $e) {

            if (File::exists($filePath)) {
                File::delete($filePath);
            }

            $this->error('Backup failed: ' . $e->getMessage());

            return self::FAILURE;
        }
    }

    /**
     * Pure PHP PDO SQL dump fallback for shared cPanel hosts where mysqldump/proc_open is disabled.
     */
    private function dumpWithPdo(string $filePath): void
    {
        $pdo = DB::connection()->getPdo();
        $fh = fopen($filePath, 'wb');
        if (!$fh) {
            throw new \RuntimeException('Cannot write backup file: ' . $filePath);
        }

        try {
            fwrite($fh, "-- Jalil Traders SQL Backup\n-- Generated: " . now()->toIso8601String() . "\nSET FOREIGN_KEY_CHECKS=0;\n\n");
            $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);

            foreach ($tables as $table) {
                $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(\PDO::FETCH_NUM);
                if (!empty($createRow[1])) {
                    fwrite($fh, "DROP TABLE IF EXISTS `{$table}`;\n{$createRow[1]};\n\n");
                }

                $stmt = $pdo->query("SELECT * FROM `{$table}`");
                while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    $cols = array_map(fn ($c) => "`{$c}`", array_keys($row));
                    $vals = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row));
                    fwrite($fh, "INSERT INTO `{$table}` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n");
                }
                fwrite($fh, "\n");
            }

            fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($fh);
        }
    }

    /**
     * Locate mysqldump automatically (Windows Laragon & Linux cPanel).
     */
    private function findMysqldump(): ?string
    {
        $configuredPath = env('MYSQLDUMP_PATH');

        if ($configuredPath && File::exists($configuredPath)) {
            return $configuredPath;
        }

        $laragonRoot = dirname(base_path(), 2);

        $patterns = [
            $laragonRoot . '/bin/mysql/*/bin/mysqldump.exe',
            'C:/laragon/bin/mysql/*/bin/mysqldump.exe',
            'D:/laragon/bin/mysql/*/bin/mysqldump.exe',
            '/usr/bin/mysqldump',
            '/usr/local/bin/mysqldump',
            '/bin/mysqldump',
        ];

        foreach ($patterns as $pattern) {
            if (str_contains($pattern, '*')) {
                $matches = glob($pattern);
                if (!empty($matches)) {
                    return $matches[0];
                }
            } elseif (File::exists($pattern)) {
                return $pattern;
            }
        }

        return PHP_OS_FAMILY === 'Windows' ? null : 'mysqldump';
    }

    private function safeCount($model, $todayOnly = false, ?int $tenantId = null)
    {
        try {
            if (!class_exists($model)) {
                return 0;
            }

            $query = $model::withoutGlobalScope('tenant');
            if ($tenantId !== null) {
                $query->where('tenant_id', $tenantId);
            }

            if ($todayOnly) {
                $query->whereDate('created_at', Carbon::today());
            }

            return $query->count();

        } catch (Throwable $e) {
            return 0;
        }
    }

    private function safeSum($model, $column, $todayOnly = false, ?int $tenantId = null)
    {
        try {
            if (!class_exists($model)) {
                return 0;
            }

            $query = $model::withoutGlobalScope('tenant');
            if ($tenantId !== null) {
                $query->where('tenant_id', $tenantId);
            }

            if ($todayOnly) {
                $query->whereDate('created_at', Carbon::today());
            }

            return $query->sum($column) ?? 0;

        } catch (Throwable $e) {
            return 0;
        }
    }

    private function safeGet($model, $columns, $limit, ?int $tenantId = null)
    {
        try {
            if (!class_exists($model)) {
                return [];
            }

            $query = $model::withoutGlobalScope('tenant')->select($columns);
            if ($tenantId !== null) {
                $query->where('tenant_id', $tenantId);
            }

            return $query->take($limit)
                ->get()
                ->toArray();

        } catch (Throwable $e) {
            return [];
        }
    }

    private function formatSizeUnits($bytes)
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2) . ' GB';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2) . ' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 2) . ' KB';
        }

        return $bytes . ' bytes';
    }
}
