<?php

namespace App\Services;

use App\Models\CppActivityLog;
use App\Models\CppBookStock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class CppActivityLogger
{
    private static function snapshot(Model $model): array
    {
        if ($model instanceof CppBookStock) {
            return $model->only([
                'code',
                'book_name',
                'minimum_stock',
                'type',
                'opening_stock',
                'stock_in',
                'stock_out',
                'ending_stock',
                'selling_price',
                'total_selling_price',
                'vendor',
            ]);
        }

        $data = $model->only([
            'name',
            'branch',
            'language',
            'class_type',
            'teacher_id',
            'student_id',
        ]);

        $data['start_date'] = $model->start_date?->format('Y-m-d');

        return $data;
    }

    private static function write(
        string $module,
        string $action,
        ?int $subjectId,
        string $label,
        array $before,
        array $after,
        string $source = 'manual'
    ): void {
        $user = auth()->user();

        CppActivityLog::create([
            'actor_id' => $user?->id,
            'actor_name' => $user?->name ?? 'System',
            'module' => $module,
            'action' => $action,
            'subject_id' => $subjectId,
            'subject_label' => $label,
            'old_values' => $before,
            'new_values' => $after,
            'source' => $source,
        ]);
    }

    public static function save(
        Model $model,
        array $data,
        string $source = 'manual'
    ): string {
        return DB::transaction(function () use ($model, $data, $source) {

            $exists = $model->exists;

            if ($exists) {
                $model = $model->newQuery()
                    ->lockForUpdate()
                    ->findOrFail($model->getKey());
            }

            $before = $exists ? self::snapshot($model) : [];

            $model->fill($data);
            $model->save();
            $model->refresh();

            $after = self::snapshot($model);

            // Tidak mencatat jika tidak ada perubahan
            if ($exists && $before === $after) {
                return 'unchanged';
            }

            $isStock = $model instanceof CppBookStock;

            self::write(
                $isStock ? 'stock' : 'group',
                $exists ? 'update' : 'create',
                $model->id,
                $isStock ? $model->book_name : $model->name,
                $before,
                $after,
                $source
            );

            return $exists ? 'updated' : 'created';
        });
    }

    public static function delete(Model $model): void
    {
        DB::transaction(function () use ($model) {

            $model = $model->newQuery()
                ->lockForUpdate()
                ->findOrFail($model->getKey());

            $before = self::snapshot($model);
            $isStock = $model instanceof CppBookStock;

            $id = $model->id;
            $label = $isStock ? $model->book_name : $model->name;

            $model->delete();

            self::write(
                $isStock ? 'stock' : 'group',
                'delete',
                $id,
                $label,
                $before,
                []
            );
        });
    }

    public static function recordImport(
        int $created,
        int $updated,
        int $unchanged
    ): void {
        self::write(
            'stock',
            'import',
            null,
            'Import Excel Stok Buku',
            [],
            [
                'book_created' => $created,
                'book_updated' => $updated,
                'book_unchanged' => $unchanged,
            ],
            'excel'
        );
    }
}