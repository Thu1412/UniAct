<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

class RestoreDatabase extends Command
{
    protected $signature = 'restore:database';
    protected $description = 'Khôi phục dữ liệu từ file JSON vào database theo đúng thứ tự bảng';

    // Giảm chunk để tránh lỗi "too many placeholders"
    private int $chunkSizeDefault = 300;

    public function handle()
    {
        $backupPath = storage_path('backups/');

        if (!File::exists($backupPath)) {
            $this->error("❌ Thư mục backup không tồn tại!");
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS = 0;');

        // ✅ Gợi ý: status_codes nên restore sớm (nhưng FK checks đang OFF nên không bắt buộc)
        $restoreOrder = [
            'universities',
            'status_codes',

            'faculties',
            'departments',
            'academic_years',
            'semesters',
            'roles',
            'lectures',
            'users',
            'lecture_roles',
            'role_permissions',
            'education_programs',
            'courses',
            'course_semesters',

            'rooms',
            'teaching_duties',

            'exams',
            'exam_proctorings',
            'exam_lectures',
            'meetings',
            'meeting_participants',
            'workloads',
            'attachments',
            'module_types',
            'audit_logs',
            'sessions',
            'personal_access_tokens',
            'cache',
            'cache_locks',
            'migrations',
            'system_notifications'
        ];

        $dbName = env('DB_DATABASE');
        $dbTables = DB::select("SHOW TABLES");
        $allTables = [];
        foreach ($dbTables as $table) {
            $tableName = $table->{"Tables_in_$dbName"} ?? null;
            if ($tableName) $allTables[] = $tableName;
        }

        foreach ($restoreOrder as $tableName) {
            if (!in_array($tableName, $allTables)) {
                $this->warn("⚠ Bảng {$tableName} không tồn tại trong database, bỏ qua...");
                continue;
            }

            $filePath = $backupPath . $tableName . '.json';
            if (!File::exists($filePath)) {
                $this->warn("⚠ Không tìm thấy file backup cho bảng {$tableName}");
                continue;
            }

            $jsonData = File::get($filePath);
            $data = json_decode($jsonData, true);

            if (empty($data) || !is_array($data)) {
                $this->warn("⚠ Không có dữ liệu để khôi phục cho bảng {$tableName}");
                continue;
            }

            // ✅ lấy danh sách cột thực tế của bảng -> lọc JSON tránh "Unknown column"
            $columns = Schema::getColumnListing($tableName);
            $data = $this->filterRowsByColumns($data, $columns);

            DB::table($tableName)->truncate();

            // ✅ chunk insert để tránh lỗi 1390
            $chunkSize = $this->getChunkSizeForTable($tableName);

            try {
                foreach (array_chunk($data, $chunkSize) as $chunk) {
                    DB::table($tableName)->insert($chunk);
                }
                $this->info("✅ Đã khôi phục dữ liệu cho bảng {$tableName} (" . count($data) . " dòng)");
            } catch (\Throwable $e) {
                $this->error("❌ Lỗi restore bảng {$tableName}: " . $e->getMessage());
                // nếu cần có thể continue để chạy bảng khác
                // continue;
                DB::statement('SET FOREIGN_KEY_CHECKS = 1;');
                return;
            }
        }

        DB::statement('SET FOREIGN_KEY_CHECKS = 1;');
        $this->info("🎉 Khôi phục dữ liệu hoàn tất!");
    }

    private function filterRowsByColumns(array $rows, array $columns): array
    {
        $allowed = array_flip($columns);

        return array_map(function ($row) use ($allowed) {
            // đảm bảo row là mảng
            if (!is_array($row)) return [];
            // chỉ giữ key tồn tại trong bảng
            return array_intersect_key($row, $allowed);
        }, $rows);
    }

    private function getChunkSizeForTable(string $tableName): int
    {
        // Bảng dễ to: workloads, teaching_duties -> giảm chunk thêm cho chắc
        return match ($tableName) {
            'workloads' => 150,
            'teaching_duties' => 150,
            default => $this->chunkSizeDefault,
        };
    }
}
