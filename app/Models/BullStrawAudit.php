<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BullStrawAudit extends Model
{
    public const UPDATED_AT = null;

    protected $casts = ['field_changes' => 'array'];

    public const FIELDS = [
        'stock' => 'Stok (unit)',
        'breed' => 'Rumpun',
        'kode_bull' => 'Kode bull',
        'kode_batch' => 'Kode batch',
        'code' => 'Kode straw',
        'bull_name' => 'Nama pejantan',
        'producer' => 'Produsen',
        'notes' => 'Catatan',
        'is_active' => 'Status aktif',
    ];

    public static function record(BullStraw $straw, string $action, ?string $photo = null, ?string $reason = null): void
    {
        $changes = [];
        foreach (self::FIELDS as $field => $label) {
            if ($straw->exists && !$straw->wasRecentlyCreated && !$straw->wasChanged($field)) {
                continue;
            }
            $before = $straw->exists ? ($straw->getPrevious()[$field] ?? null) : $straw->getAttribute($field);
            $after = $straw->exists ? $straw->getAttribute($field) : null;
            if ($before !== null || $after !== null) {
                $changes[$field] = ['before' => $before, 'after' => $after];
            }
        }
        if (!$changes) {
            return;
        }

        $actor = auth()->user();
        $audit = new self();
        $audit->bull_straw_id = $straw->getKey();
        $audit->straw_label = $straw->display_label;
        $audit->user_id = $actor->getKey();
        $audit->user_name = $actor->name;
        $audit->action = $action;
        $audit->field_changes = $changes;
        $audit->damage_photo = $photo;
        $audit->damage_reason = $reason;
        $audit->save();
    }
}
