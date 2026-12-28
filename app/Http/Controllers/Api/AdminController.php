<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\DocumentTemplate;
use App\Models\Setting;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AdminController extends Controller
{
    // pengaturan sistem

    public function settings(): JsonResponse
    {
        return response()->json(Setting::orderBy('group')->orderBy('key')->get());
    }

    public function saveSettings(Request $request): JsonResponse
    {
        Gate::authorize('manage-system');

        $data = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*.key' => ['required', 'string', 'max:255'],
            'settings.*.value' => ['nullable', 'string'],
            'settings.*.type' => ['nullable', 'in:string,number,boolean,json'],
            'settings.*.group' => ['nullable', 'string', 'max:50'],
            'settings.*.label' => ['nullable', 'string', 'max:255'],
        ]);

        foreach ($data['settings'] as $setting) {
            Setting::updateOrCreate(['key' => $setting['key']], $setting);
        }

        Audit::log('updated', null, 'Pengaturan sistem diperbarui');

        return response()->json(Setting::orderBy('group')->get());
    }

    // role & permission (RBAC)

    public function roles(): JsonResponse
    {
        return response()->json(Role::with('permissions')->get());
    }

    public function permissions(): JsonResponse
    {
        return response()->json(Permission::orderBy('name')->get()->groupBy('group')->map->values());
    }

    public function saveRole(Request $request, ?string $name = null): JsonResponse
    {
        Gate::authorize('manage-system');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'permissions' => ['array'],
            'permissions.*' => 'string',
        ]);

        $role = Role::findOrCreate($data['name']);
        $role->syncPermissions($data['permissions'] ?? []);

        Audit::log('updated', null, 'Role: '.$role->name);

        return response()->json($role->fresh('permissions'), 201);
    }

    public function deleteRole(string $name): JsonResponse
    {
        Gate::authorize('manage-system');

        Role::where('name', $name)->delete();

        return response()->json(['deleted' => true]);
    }

    // struktur organisasi

    public function organization(): JsonResponse
    {
        $divisions = \App\Models\Division::with(['head', 'users'])->get();

        // hitung manual dari pivot, soalnya Role::withCount('users') error
        // di konteks HTTP (guard default berubah jadi 'sanctum')
        $roleCounts = DB::table('model_has_roles')
            ->where('model_type', \App\Models\User::class)
            ->select('role_id', DB::raw('count(*) as total'))
            ->groupBy('role_id')
            ->pluck('total', 'role_id');

        $roles = Role::with('permissions')->get()->map(function ($role) use ($roleCounts) {
            $role->users_count = (int) ($roleCounts[$role->id] ?? 0);

            return $role;
        });

        return response()->json([
            'divisions' => $divisions,
            'users_count' => \App\Models\User::count(),
            'roles' => $roles,
        ]);
    }

    // template dokumen

    public function templates(): JsonResponse
    {
        return response()->json(DocumentTemplate::orderBy('code')->get());
    }

    public function saveTemplate(Request $request, ?int $id = null): JsonResponse
    {
        Gate::authorize('manage-system');

        $data = $request->validate([
            'code' => ['required', 'string', 'max:50', 'unique:document_templates,code'.($id ? ",{$id}" : '')],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'in:pdf,excel,word'],
            'body' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        $template = $id
            ? DocumentTemplate::findOrFail($id)->tap(fn ($t) => $t->update($data))
            : DocumentTemplate::create($data);

        return response()->json($template, 201);
    }

    // audit trail & activity log

    public function auditLogs(Request $request): JsonResponse
    {
        $query = ActivityLog::with('user')->latest('created_at');

        if ($request->filled('action')) {
            $query->where('action', $request->string('action'));
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->filled('subject_type')) {
            $query->where('subject_type', $request->string('subject_type'));
        }

        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->string('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->string('to'));
        }

        if ($request->filled('q')) {
            $search = $request->string('q');
            $query->where(fn ($q) => $q->where('description', 'like', "%{$search}%")
                ->orWhere('subject_label', 'like', "%{$search}%"));
        }

        return response()->json($query->paginate(min((int) $request->input('per_page', 25), 100)));
    }

    public function activityFeed(Request $request): JsonResponse
    {
        return response()->json(
            ActivityLog::with('user')->latest('created_at')->limit(50)->get()
        );
    }

    // backup & restore

    public function backupStatus(): JsonResponse
    {
        $tables = $this->listTables();

        $rowCounts = [];

        foreach ($tables as $table) {
            try {
                $rowCounts[$table] = DB::table($table)->count();
            } catch (\Throwable $e) {
                $rowCounts[$table] = null;
            }
        }

        return response()->json([
            'database' => config('database.connections.mysql.database'),
            'tables' => count($tables),
            'rows' => array_sum(array_filter($rowCounts)),
            'row_counts' => $rowCounts,
            'storage_used' => $this->storageUsage(),
            'last_backup' => null,
        ]);
    }

    // ekspor semua tabel ke SQL (mysqldump bila tersedia)
    public function backup(Request $request)
    {
        Gate::authorize('manage-system');

        $connection = config('database.connections.mysql');
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = 'backup-'.now()->format('Ymd_His').'.sql';
        $path = $dir.DIRECTORY_SEPARATOR.$filename;

        $mysqldump = $this->findMysqlTool('mysqldump');

        if ($mysqldump) {
            $cmd = sprintf(
                '"%s" --host=%s --port=%s --user=%s --password=%s --single-transaction --routines --triggers "%s" > "%s" 2>&1',
                $mysqldump,
                $connection['host'],
                $connection['port'],
                $connection['username'],
                $connection['password'],
                $connection['database'],
                $path
            );

            if (PHP_OS_FAMILY !== 'Windows') {
                $cmd = str_replace(' --password='.$connection['password'], ' --password='.escapeshellarg($connection['password']), $cmd);
            }

            @exec($cmd);
        }

        if (! is_file($path) || filesize($path) === 0) {
            // fallback: dump manual
            file_put_contents($path, $this->manualDump($connection['database']));
        }

        Audit::log('backup', null, 'Backup database dibuat: '.$filename);

        return response()->download($path, $filename, [
            'Content-Type' => 'application/sql',
        ]);
    }

    /** @return string[] */
    protected function listTables(): array
    {
        $rows = DB::select('SHOW TABLES');

        return array_map(function ($row) {
            $arr = (array) $row;

            return (string) $arr[array_key_first($arr)];
        }, $rows);
    }

    protected function storageUsage(): int
    {
        $size = 0;

        foreach (new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(storage_path('app'), \FilesystemIterator::SKIP_DOTS)
        ) as $file) {
            $size += $file->isFile() ? $file->getSize() : 0;
        }

        return $size;
    }

    protected function findMysqlTool(string $tool): ?string
    {
        $candidates = [
            'C:\Program Files\MySQL\MySQL Server 8.4\bin\\'.$tool.'.exe',
            '/usr/bin/'.$tool,
            '/usr/local/bin/'.$tool,
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return trim((string) @shell_exec('where '.$tool.' 2>nul || which '.$tool.' 2>/dev/null')) ?: null;
    }

    protected function manualDump(string $database): string
    {
        $sql = "-- Backup manual {$database} — ".now()->format('Y-m-d H:i:s')."\n\n";
        $tables = $this->listTables();

        foreach ($tables as $table) {
            $sql .= "DROP TABLE IF EXISTS `{$table}`;\n";

            $create = DB::select("SHOW CREATE TABLE `{$table}`");
            $sql .= ($create[0]->{'Create Table'} ?? reset($create)).";\n\n";

            $rows = DB::table($table)->get();

            foreach ($rows as $row) {
                $values = array_map(function ($value) {
                    if ($value === null) {
                        return 'NULL';
                    }

                    return is_numeric($value) && ! is_string($value)
                        ? $value
                        : "'".addslashes((string) $value)."'";
                }, array_values((array) $row));

                $columns = implode('`, `', array_keys((array) $row));
                $sql .= "INSERT INTO `{$table}` (`{$columns}`) VALUES (".implode(', ', $values).");\n";
            }

            $sql .= "\n";
        }

        return $sql;
    }
}
