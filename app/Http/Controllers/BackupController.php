<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Backup;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Location;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Models\Stock;
use App\Models\Supplier;
use App\Models\SystemTaskSetting;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BackupController extends Controller
{
    public function index(\Illuminate\Http\Request $request)
    {
        $search = trim((string) $request->get('search', ''));
        $backups = Backup::when($search !== '', fn ($q) => $q->where('file_name', 'LIKE', "%{$search}%"))
            ->latest()->paginate(100)->withQueryString();

        $backups->getCollection()->transform(function (Backup $backup) {
            $path = storage_path('app/' . $backup->file_path);
            $backup->file_exists = !empty($backup->file_path) && file_exists($path);
            return $backup;
        });

        $totalBackups = Backup::count();
        $totalStorageBytes = (float) Backup::sum('file_size');
        $lastBackup = Backup::latest()->first();

        $backupSchedule = Schema::hasTable('system_task_settings')
            ? SystemTaskSetting::where('command', 'backup:daily')->first()
            : null;

        return view('backups.index', compact(
            'backups',
            'totalBackups',
            'totalStorageBytes',
            'lastBackup',
            'backupSchedule'
        ));
    }

    public function show($id)
    {
        $backup = Backup::findOrFail($id);
        $filePath = storage_path('app/' . $backup->file_path);
        $fileExists = !empty($backup->file_path) && file_exists($filePath);

        $backupDate = $backup->created_at->toDateString();

        $activityLogs = ActivityLog::whereDate('created_at', $backupDate)
            ->latest()
            ->paginate(100);

        $todayAddedItems = ActivityLog::whereDate('created_at', $backupDate)
            ->where('action', 'created')
            ->latest()
            ->limit(100)
            ->get();

        $todayUpdatedItems = ActivityLog::whereDate('created_at', $backupDate)
            ->where('action', 'updated')
            ->latest()
            ->limit(100)
            ->get();

        $todayDeletedItems = ActivityLog::whereDate('created_at', $backupDate)
            ->where('action', 'deleted')
            ->latest()
            ->limit(100)
            ->get();

        $activityCounts = ActivityLog::whereDate('created_at', $backupDate)
            ->selectRaw('action, COUNT(*) as total')
            ->groupBy('action')
            ->pluck('total', 'action');

        return view('backups.show', compact(
            'backup',
            'fileExists',
            'activityLogs',
            'activityCounts',
            'todayAddedItems',
            'todayUpdatedItems',
            'todayDeletedItems'
        ));
    }

    public function download($id)
    {
        $backup = Backup::findOrFail($id);
        $filePath = storage_path('app/' . $backup->file_path);

        if (file_exists($filePath)) {
            return response()->download($filePath, $backup->file_name);
        }

        return back()->with('error', 'Backup file not found on server.');
    }

    public function restore($id)
    {
        $backup = Backup::findOrFail($id);
        $filePath = storage_path('app/' . $backup->file_path);

        if (!file_exists($filePath)) {
            return back()->with('error', 'Backup file not found on server.');
        }

        $connection = config('database.default', 'mysql');
        $dbConfig   = config("database.connections.{$connection}", []);

        $dbHost = $dbConfig['host'] ?? env('DB_HOST', '127.0.0.1');
        $dbPort = $dbConfig['port'] ?? env('DB_PORT', '3306');
        $dbName = $dbConfig['database'] ?? env('DB_DATABASE');
        $dbUser = $dbConfig['username'] ?? env('DB_USERNAME');
        $dbPass = (string) ($dbConfig['password'] ?? env('DB_PASSWORD', ''));

        $mysqlBin = $this->detectMysqlBinary();

        if ($mysqlBin && $dbName && $dbUser) {
            $passArg = $dbPass !== '' ? ('--password=' . escapeshellarg($dbPass)) : '';
            $command = sprintf(
                '%s --user=%s %s --host=%s --port=%s %s < %s 2>&1',
                escapeshellarg($mysqlBin),
                escapeshellarg((string) $dbUser),
                $passArg,
                escapeshellarg((string) $dbHost),
                escapeshellarg((string) $dbPort),
                escapeshellarg((string) $dbName),
                escapeshellarg($filePath)
            );

            $output = null;
            $returnVar = null;
            exec($command, $output, $returnVar);

            if ($returnVar === 0) {
                return back()->with('success', 'Database restored successfully from backup!');
            }
        }

        // Fallback: Pure PHP PDO SQL restore when mysql CLI is unavailable on PATH
        try {
            $this->restoreSqlViaPdo($filePath);
            return back()->with('success', 'Database restored successfully via PHP fallback!');
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Restore failed: ' . $e->getMessage());
        }
    }

    public function runNow()
    {
        $beforeMaxId = (int) Backup::max('id');
        $commandError = null;

        try {
            $commands = Artisan::all();
            if (isset($commands['backup:daily'])) {
                Artisan::call('backup:daily');
            }
        } catch (\Throwable $e) {
            $commandError = $e->getMessage();
            report($e);
        }

        $latest = Backup::latest('id')->first();
        $createdByCommand = $latest && $latest->id > $beforeMaxId
            && !empty($latest->file_path)
            && file_exists(storage_path('app/' . $latest->file_path));

        if ($createdByCommand) {
            return back()->with('success', 'Backup created successfully!');
        }

        // Pure PHP fallback if backup:daily was unavailable or failed (e.g. mysqldump missing on PATH)
        try {
            $this->createPurePhpBackup();
            return back()->with('success', 'Backup created successfully!');
        } catch (\Throwable $e) {
            report($e);
            $msg = $commandError ? "{$commandError} | Fallback: {$e->getMessage()}" : $e->getMessage();
            return back()->with('error', 'Backup failed: ' . $msg);
        }
    }

    public function destroy($id)
    {
        $backup = Backup::findOrFail($id);

        try {
            $filePath = storage_path('app/' . $backup->file_path);

            if (!empty($backup->file_path) && file_exists($filePath)) {
                unlink($filePath);
            }

            $backup->delete();

            return redirect()
                ->route('backups.index')
                ->with('success', 'Backup deleted successfully!');
        } catch (\Throwable $e) {
            report($e);

            return back()->with(
                'error',
                'Backup deletion failed: ' . $e->getMessage()
            );
        }
    }

    /**
     * Locate mysql CLI binary across .env, PATH, or Laragon on Windows.
     */
    private function detectMysqlBinary(): ?string
    {
        $configured = env('MYSQL_PATH');
        if ($configured && file_exists($configured)) {
            return $configured;
        }

        if (PHP_OS_FAMILY === 'Windows') {
            $candidates = array_merge(
                glob('C:/laragon/bin/mysql/*/bin/mysql.exe') ?: [],
                glob('D:/laragon/bin/mysql/*/bin/mysql.exe') ?: [],
                glob('C:/xampp/mysql/bin/mysql.exe') ?: []
            );
            if (!empty($candidates)) {
                return $candidates[0];
            }
            $which = trim((string) shell_exec('where mysql 2>NUL'));
            if ($which !== '') {
                return strtok($which, "\r\n");
            }
            return null;
        }

        $which = trim((string) shell_exec('command -v mysql 2>/dev/null'));
        return $which !== '' ? $which : null;
    }

    /**
     * Execute an SQL backup file safely via PDO without requiring mysql CLI.
     */
    private function restoreSqlViaPdo(string $filePath): void
    {
        @set_time_limit(0);

        $pdo = DB::connection()->getPdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0;');

        $handle = fopen($filePath, 'r');
        if (!$handle) {
            throw new \RuntimeException('Could not open backup SQL file.');
        }

        $statement = '';
        $inBlockComment = false;

        try {
            while (($line = fgets($handle)) !== false) {
                $trimmed = trim($line);

                if ($trimmed === '' || str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#')) {
                    continue;
                }

                if ($inBlockComment) {
                    if (str_contains($trimmed, '*/')) {
                        $inBlockComment = false;
                    }
                    continue;
                }

                if (str_starts_with($trimmed, '/*') && !str_starts_with($trimmed, '/*!')) {
                    if (!str_contains($trimmed, '*/')) {
                        $inBlockComment = true;
                    }
                    continue;
                }

                $statement .= $line;
                if (str_ends_with(rtrim($trimmed), ';')) {
                    $pdo->exec($statement);
                    $statement = '';
                }
            }

            if (trim($statement) !== '') {
                $pdo->exec($statement);
            }
        } finally {
            fclose($handle);
            $pdo->exec('SET FOREIGN_KEY_CHECKS=1;');
        }
    }

    /**
     * Pure-PHP MySQL SQL dump fallback (exports schema + rows + activity snapshots).
     */
    private function createPurePhpBackup(): Backup
    {
        @set_time_limit(0);

        $dir = storage_path('app/backups');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $fileName = 'backup_' . now()->format('Y-m-d_H-i-s') . '.sql';
        $relativePath = 'backups/' . $fileName;
        $fullPath = $dir . DIRECTORY_SEPARATOR . $fileName;

        $pdo = DB::connection()->getPdo();
        $tables = $pdo->query('SHOW TABLES')->fetchAll(\PDO::FETCH_COLUMN);

        $handle = fopen($fullPath, 'w');
        if (!$handle) {
            throw new \RuntimeException('Unable to write backup file to ' . $fullPath);
        }

        try {
            $brandName = \App\Models\SiteSetting::brandContext()['full_name'];
            fwrite($handle, "-- {$brandName} SQL Backup\n-- Generated: " . now()->toDateTimeString() . "\n\nSET FOREIGN_KEY_CHECKS=0;\n\n");

            foreach ($tables as $table) {
                $createRow = $pdo->query("SHOW CREATE TABLE `{$table}`")->fetch(\PDO::FETCH_ASSOC);
                $createSql = $createRow['Create Table'] ?? array_values($createRow)[1] ?? null;
                if (!$createSql) {
                    continue;
                }

                fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n\n");

                $stmt = $pdo->query("SELECT * FROM `{$table}`");
                while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                    $cols = '`' . implode('`, `', array_keys($row)) . '`';
                    $vals = array_map(
                        fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v),
                        array_values($row)
                    );
                    fwrite($handle, "INSERT INTO `{$table}` ({$cols}) VALUES (" . implode(', ', $vals) . ");\n");
                }
                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
        } finally {
            fclose($handle);
        }

        $fileSize = file_exists($fullPath) ? filesize($fullPath) : 0;

        $salesSummary = [
            'total_sales'  => Sale::count(),
            'total_amount' => (float) Sale::sum('total_amount'),
            'today_sales'  => Sale::whereDate('created_at', today())->count(),
            'today_amount' => (float) Sale::whereDate('created_at', today())->sum('total_amount'),
        ];

        $productsSummary = Product::select('id', 'name', 'sku')
            ->latest('id')
            ->limit(50)
            ->get()
            ->toArray();

        $systemSummary = [
            'warehouses'            => Warehouse::count(),
            'locations'             => Location::count(),
            'products'              => Product::count(),
            'stocks'                => Stock::count(),
            'vehicles'              => Vehicle::count(),
            'customers'             => Customer::count(),
            'suppliers'             => Supplier::count(),
            'users'                 => User::count(),
            'sales'                 => Sale::count(),
            'sales_returns'         => SaleReturn::count(),
            'purchases'             => Purchase::count(),
            'payments'              => Payment::count(),
            'expenses'              => Expense::count(),
            'baqaya'                => (float) Sale::where('due_amount', '>', 0)->sum('due_amount'),
            'total_sales_amount'    => (float) Sale::sum('total_amount'),
            'total_purchase_amount' => (float) Purchase::sum('total_amount'),
            'total_expenses'        => (float) Expense::sum('amount'),
        ];

        return Backup::create([
            'file_name'        => $fileName,
            'file_path'        => $relativePath,
            'file_size'        => $fileSize,
            'sales_summary'    => $salesSummary,
            'products_summary' => $productsSummary,
            'system_summary'   => $systemSummary,
        ]);
    }
}
