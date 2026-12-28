<?php

namespace App\Services;

use App\Models\BullStraw;
use App\Models\BullStrawAudit;
use App\Models\Regency;
use App\Models\StrawStockBalance;
use App\Models\StrawStockMovement;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StrawInventory
{
    public static function provinceOwner(): array
    {
        return ['key' => 'province', 'type' => 'province', 'regency_id' => null, 'user_id' => null, 'label' => 'Gudang Provinsi'];
    }

    public static function regencyOwner(Regency $regency): array
    {
        return [
            'key' => 'regency:'.$regency->id,
            'type' => 'regency',
            'regency_id' => $regency->id,
            'user_id' => null,
            'label' => $regency->name,
        ];
    }

    public static function userOwner(User $user): array
    {
        return [
            'key' => 'user:'.$user->id,
            'type' => 'inseminator',
            'regency_id' => $user->regency_id,
            'user_id' => $user->id,
            'label' => 'Inseminator '.$user->name,
        ];
    }

    public static function batchKey(?int $bullStrawId, string $breed): string
    {
        $breed = self::canonicalBreed($breed);

        return $bullStrawId ? 'bull:'.$bullStrawId : 'unknown:'.Str::slug(Str::lower($breed));
    }

    public static function canonicalBreed(string $breed): string
    {
        return match (strtolower(trim($breed))) {
            'limosin', 'limousin' => 'Limousin',
            'po (peranakan ongole)', 'po' => 'PO',
            'brahman' => 'Brahman',
            default => trim($breed),
        };
    }

    public function balancesFor(User $user): Collection
    {
        if ($user->isAdminProvinsi()) {
            $knownBatches = BullStraw::query()->where('stock', '>', 0)->orderBy('breed')->orderBy('kode_bull')->get()
                ->map(fn (BullStraw $straw) => (object) [
                    'id' => null,
                    'owner_key' => 'province',
                    'location_type' => 'province',
                    'location_label' => 'Gudang Provinsi',
                    'regency_id' => null,
                    'user_id' => null,
                    'bull_straw_id' => $straw->id,
                    'breed' => $straw->breed,
                    'quantity' => $straw->stock,
                    'batch_label' => $straw->display_label,
                    'item_key' => 'bull:'.$straw->id,
                ]);
            $unidentified = StrawStockBalance::query()->with(['bullStraw', 'regency', 'user'])->get()
                ->map(fn (StrawStockBalance $balance) => $this->presentBalance($balance));

            return $knownBatches->concat($unidentified)->sortBy(['breed', 'batch_label'])->values();
        }

        if ($user->isAdminKabupaten()) {
            return StrawStockBalance::query()->with(['bullStraw', 'regency', 'user'])
                ->where(function ($query) use ($user) {
                    $query->where('owner_key', 'regency:'.$user->regency_id)
                        ->orWhere(fn ($users) => $users->where('location_type', 'inseminator')
                            ->where('regency_id', $user->regency_id));
                })->get()->map(fn (StrawStockBalance $balance) => $this->presentBalance($balance))
                ->sortBy(['breed', 'batch_label'])->values();
        }

        return $this->balanceQuery('user:'.$user->id)->get()
            ->map(fn (StrawStockBalance $balance) => $this->presentBalance($balance))
            ->sortBy(['breed', 'batch_label'])->values();
    }

    public function provinceOptions(): Collection
    {
        $knownBatches = BullStraw::query()->where('is_active', true)->where('stock', '>', 0)
            ->orderBy('breed')->orderBy('kode_bull')->get()
            ->map(fn (BullStraw $straw) => (object) [
                'id' => null,
                'bull_straw_id' => $straw->id,
                'breed' => $straw->breed,
                'quantity' => $straw->stock,
                'batch_label' => $straw->display_label,
                'item_key' => 'bull:'.$straw->id,
            ]);
        $unidentified = $this->balanceQuery('province')->where('quantity', '>', 0)->get()
            ->map(fn (StrawStockBalance $balance) => $this->presentBalance($balance));

        return $knownBatches->concat($unidentified)->sortBy(['breed', 'batch_label'])->values();
    }

    public function transferOptionsFor(User $user): Collection
    {
        if ($user->isAdminProvinsi()) {
            return $this->provinceOptions();
        }
        if ($user->isAdminKabupaten()) {
            return $this->balanceQuery('regency:'.$user->regency_id)->where('quantity', '>', 0)->get()
                ->map(fn (StrawStockBalance $balance) => $this->presentBalance($balance))
                ->sortBy(['breed', 'batch_label'])->values();
        }

        return collect();
    }

    public function movementsFor(User $user): Builder
    {
        $query = StrawStockMovement::query()->latest('id');
        if ($user->isAdminProvinsi()) {
            return $query;
        }
        if ($user->isAdminKabupaten()) {
            return $query->where(function ($query) use ($user) {
                $query->where('from_regency_id', $user->regency_id)
                    ->orWhere('to_regency_id', $user->regency_id);
            });
        }

        return $query->where(function ($query) use ($user) {
            $query->where('from_user_id', $user->id)->orWhere('to_user_id', $user->id);
        });
    }

    public function transferFromProvince(int $regencyId, string $itemKey, int $quantity, User $actor, ?string $notes = null): void
    {
        $regency = Regency::query()->findOrFail($regencyId);
        $this->transfer(self::provinceOwner(), self::regencyOwner($regency), $itemKey, $quantity, $actor, $notes);
    }

    public function transferFromRegency(int $operatorId, string $itemKey, int $quantity, User $actor, ?string $notes = null): void
    {
        abort_unless($actor->isAdminKabupaten(), 403);
        $operator = User::query()->role('inseminator')->where('is_active', true)
            ->where('regency_id', $actor->regency_id)->findOrFail($operatorId);
        $regency = $actor->regency()->firstOrFail();

        $this->transfer(self::regencyOwner($regency), self::userOwner($operator), $itemKey, $quantity, $actor, $notes);
    }

    public function consumeForInsemination(User $operator, ?string $breed, ?int $bullStrawId, User $actor, ?int $pregnancyRecordId = null): int
    {
        if (! $operator->isOperator()) {
            throw ValidationException::withMessages(['use_personal_stock' => 'Pilih akun inseminator yang valid.']);
        }

        $straw = $bullStrawId ? BullStraw::query()->find($bullStrawId) : null;
        $breed = $straw?->breed ?? trim((string) $breed);
        if ($breed === '') {
            throw ValidationException::withMessages(['use_personal_stock' => 'Rumpun straw tidak tersedia untuk pengurangan stok.']);
        }

        return DB::transaction(function () use ($operator, $breed, $straw, $actor, $pregnancyRecordId) {
            $owner = self::userOwner($operator);
            $balance = null;
            if ($straw) {
                $balance = StrawStockBalance::query()->where('owner_key', $owner['key'])
                    ->where('batch_key', self::batchKey((int) $straw->id, $breed))
                    ->lockForUpdate()->first();
            }
            if (! $balance || $balance->quantity < 1) {
                $balance = StrawStockBalance::query()->where('owner_key', $owner['key'])
                    ->where('batch_key', self::batchKey(null, $breed))
                    ->lockForUpdate()->first();
            }
            if (! $balance || $balance->quantity < 1) {
                throw ValidationException::withMessages([
                    'use_personal_stock' => "Saldo stok {$breed} milik {$operator->name} tidak mencukupi.",
                ]);
            }

            $balance->decrement('quantity');
            $balance->refresh();
            $movement = StrawStockMovement::create([
                'movement_type' => 'usage',
                'from_owner_key' => $owner['key'],
                'from_label' => $owner['label'],
                'from_regency_id' => $owner['regency_id'],
                'from_user_id' => $operator->id,
                'to_owner_key' => null,
                'to_label' => 'Pemakaian IB',
                'to_regency_id' => null,
                'to_user_id' => null,
                'bull_straw_id' => $balance->bull_straw_id ?? $straw?->id,
                'bull_straw_label' => $straw?->display_label ?? 'Batch belum tercatat',
                'breed' => $balance->breed,
                'quantity' => 1,
                'performed_by' => $actor->id,
                'pregnancy_record_id' => $pregnancyRecordId,
                'notes' => ! $balance->bull_straw_id && $straw
                    ? 'Saldo berasal dari stok batch belum tercatat; bull/batch dicatat dari data IB.'
                    : null,
            ]);

            return $movement->id;
        });
    }

    public function importMovement(array $movement): void
    {
        DB::transaction(function () use ($movement) {
            if (StrawStockMovement::query()->where('source_reference', $movement['source_reference'])->exists()) {
                return;
            }

            $quantity = (int) $movement['quantity'];
            $bullStrawId = $movement['bull_straw_id'] ?? null;
            $breed = $movement['breed'];
            if (! empty($movement['from'])) {
                $this->adjustBalance($movement['from'], $bullStrawId, $breed, -$quantity);
            }
            if (! empty($movement['to'])) {
                $this->adjustBalance($movement['to'], $bullStrawId, $breed, $quantity);
            }

            StrawStockMovement::create([
                'movement_type' => $movement['movement_type'],
                'source_reference' => $movement['source_reference'],
                'from_owner_key' => $movement['from']['key'] ?? null,
                'from_label' => $movement['from']['label'] ?? $movement['from_label'] ?? null,
                'from_regency_id' => $movement['from']['regency_id'] ?? $movement['from_regency_id'] ?? null,
                'from_user_id' => $movement['from']['user_id'] ?? null,
                'to_owner_key' => $movement['to']['key'] ?? null,
                'to_label' => $movement['to']['label'] ?? $movement['to_label'] ?? null,
                'to_regency_id' => $movement['to']['regency_id'] ?? $movement['to_regency_id'] ?? null,
                'to_user_id' => $movement['to']['user_id'] ?? null,
                'bull_straw_id' => $bullStrawId,
                'bull_straw_label' => $bullStrawId
                    ? BullStraw::query()->find($bullStrawId)?->display_label
                    : 'Batch belum tercatat',
                'breed' => $breed,
                'quantity' => $quantity,
                'performed_by' => null,
                'notes' => $movement['notes'] ?? null,
            ]);
        });
    }

    public function recordProvinceMovement(
        string $movementType,
        BullStraw $straw,
        int $quantity,
        User $actor,
        ?string $notes = null,
        ?bool $inbound = null,
        ?string $breed = null,
        ?string $label = null
    ): int {
        $inbound ??= in_array($movementType, ['opening', 'restock'], true);
        $fromLabel = $inbound ? match ($movementType) {
            'opening' => 'Saldo awal',
            'restock' => 'Penambahan stok',
            'correction' => 'Koreksi stok',
            default => 'Penyesuaian stok',
        } : 'Gudang Provinsi';
        $toLabel = $inbound ? 'Gudang Provinsi' : match ($movementType) {
            'damage' => 'Straw rusak',
            'correction' => 'Koreksi stok',
            default => 'Pemakaian / pengeluaran',
        };

        $movement = StrawStockMovement::create([
            'movement_type' => $movementType,
            'from_owner_key' => $inbound ? null : 'province',
            'from_label' => $fromLabel,
            'to_owner_key' => $inbound ? 'province' : null,
            'to_label' => $toLabel,
            'bull_straw_id' => $straw->id,
            'bull_straw_label' => $label ?? $straw->display_label,
            'breed' => $breed ?? $straw->breed,
            'quantity' => $quantity,
            'performed_by' => $actor->id,
            'notes' => $notes,
        ]);

        return $movement->id;
    }

    private function transfer(array $from, array $to, string $itemKey, int $quantity, User $actor, ?string $notes): void
    {
        DB::transaction(function () use ($from, $to, $itemKey, $quantity, $actor, $notes) {
            $bullStrawId = null;
            if ($from['type'] === 'province' && preg_match('/^bull:(\d+)$/', $itemKey, $match)) {
                $straw = BullStraw::query()->lockForUpdate()->findOrFail((int) $match[1]);
                if (! $straw->is_active || $straw->stock < $quantity) {
                    throw ValidationException::withMessages(['stock_item' => 'Stok batch di gudang provinsi tidak mencukupi.']);
                }
                $straw->update(['stock' => $straw->stock - $quantity, 'is_active' => $straw->stock - $quantity > 0]);
                BullStrawAudit::record($straw, 'Distribusi ke '.$to['label']);
                $bullStrawId = $straw->id;
                $breed = $straw->breed;
                $fromLabel = 'Gudang Provinsi';
                $from['key'] = 'province';
            } elseif (preg_match('/^balance:(\d+)$/', $itemKey, $match)) {
                $source = StrawStockBalance::query()->where('owner_key', $from['key'])
                    ->lockForUpdate()->findOrFail((int) $match[1]);
                if ($source->quantity < $quantity) {
                    throw ValidationException::withMessages(['stock_item' => 'Saldo stok batch/rumpun tidak mencukupi.']);
                }
                $source->decrement('quantity', $quantity);
                $bullStrawId = $source->bull_straw_id;
                $breed = $source->breed;
                $fromLabel = $from['label'];
            } else {
                throw ValidationException::withMessages(['stock_item' => 'Pilih batch atau saldo stok yang tersedia.']);
            }

            $this->adjustBalance($to, $bullStrawId, $breed, $quantity);
            StrawStockMovement::create([
                'movement_type' => 'transfer',
                'from_owner_key' => $from['key'],
                'from_label' => $fromLabel,
                'from_regency_id' => $from['regency_id'],
                'from_user_id' => $from['user_id'],
                'to_owner_key' => $to['key'],
                'to_label' => $to['label'],
                'to_regency_id' => $to['regency_id'],
                'to_user_id' => $to['user_id'],
                'bull_straw_id' => $bullStrawId,
                'bull_straw_label' => $bullStrawId
                    ? BullStraw::query()->find($bullStrawId)?->display_label
                    : 'Batch belum tercatat',
                'breed' => $breed,
                'quantity' => $quantity,
                'performed_by' => $actor->id,
                'notes' => $notes,
            ]);
        });
    }

    private function adjustBalance(array $owner, ?int $bullStrawId, string $breed, int $quantity): StrawStockBalance
    {
        $batchKey = self::batchKey($bullStrawId, $breed);
        $now = now();
        DB::table('straw_stock_balances')->insertOrIgnore([
            'owner_key' => $owner['key'],
            'location_type' => $owner['type'],
            'regency_id' => $owner['regency_id'],
            'user_id' => $owner['user_id'],
            'bull_straw_id' => $bullStrawId,
            'batch_key' => $batchKey,
            'breed' => $breed,
            'quantity' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $balance = StrawStockBalance::query()->where('owner_key', $owner['key'])
            ->where('batch_key', $batchKey)->lockForUpdate()->firstOrFail();
        $balance->increment('quantity', $quantity);

        return $balance->refresh();
    }

    private function balanceQuery(string $ownerKey): Builder
    {
        return StrawStockBalance::query()->where('owner_key', $ownerKey)->with('bullStraw');
    }

    private function presentBalance(StrawStockBalance $balance): object
    {
        $locationLabel = match ($balance->location_type) {
            'province' => 'Gudang Provinsi',
            'regency' => $balance->regency?->name ?? 'Kabupaten/kota',
            'inseminator' => 'Inseminator '.($balance->user?->name ?? ''),
            default => $balance->location_type,
        };

        return (object) [
            'id' => $balance->id,
            'owner_key' => $balance->owner_key,
            'location_type' => $balance->location_type,
            'location_label' => $locationLabel,
            'regency_id' => $balance->regency_id,
            'user_id' => $balance->user_id,
            'bull_straw_id' => $balance->bull_straw_id,
            'breed' => $balance->breed,
            'quantity' => $balance->quantity,
            'batch_label' => $balance->bullStraw?->display_label ?? 'Batch belum tercatat',
            'item_key' => 'balance:'.$balance->id,
        ];
    }
}
