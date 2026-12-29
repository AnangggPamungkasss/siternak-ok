<?php

namespace App\Services;

use App\Models\NonIbItem;
use App\Models\NonIbStockBalance;
use App\Models\NonIbStockMovement;
use App\Models\Regency;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NonIbInventory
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

    public function balancesFor(User $user): Collection
    {
        $query = NonIbStockBalance::query()->with(['item', 'regency', 'user']);
        if ($user->isAdminProvinsi()) {
            return $query->get();
        }
        if ($user->isAdminKabupaten()) {
            return $query->where(function ($balances) use ($user) {
                $balances->where('owner_key', 'regency:'.$user->regency_id)
                    ->orWhere(fn ($operators) => $operators->where('location_type', 'inseminator')
                        ->where('regency_id', $user->regency_id));
            })->get();
        }

        return $query->where('owner_key', 'user:'.$user->id)->get();
    }

    public function provinceBalances(): Collection
    {
        return NonIbStockBalance::query()->with('item')->where('owner_key', 'province')->get();
    }

    public function movementsFor(User $user): Collection
    {
        $query = NonIbStockMovement::query()->with(['item', 'performer'])->latest('id');
        if ($user->isAdminProvinsi()) {
            return $query->limit(100)->get();
        }
        if ($user->isAdminKabupaten()) {
            return $query->where(function ($movements) use ($user) {
                $movements->where('from_regency_id', $user->regency_id)
                    ->orWhere('to_regency_id', $user->regency_id)
                    ->orWhere(fn ($operators) => $operators->where('from_owner_key', 'like', 'user:%')
                        ->where('from_regency_id', $user->regency_id))
                    ->orWhere(fn ($operators) => $operators->where('to_owner_key', 'like', 'user:%')
                        ->where('to_regency_id', $user->regency_id));
            })->limit(100)->get();
        }

        return $query->where(fn ($movements) => $movements->where('from_user_id', $user->id)
            ->orWhere('to_user_id', $user->id))->limit(100)->get();
    }

    public function restock(NonIbItem $item, float $quantity, User $actor, ?string $notes = null): void
    {
        $this->transfer(null, self::provinceOwner(), $item, $quantity, $actor, $notes, 'restock');
    }

    public function transferFromProvince(int $regencyId, int $itemId, float $quantity, User $actor, ?string $notes = null): void
    {
        $regency = Regency::query()->findOrFail($regencyId);
        $item = NonIbItem::query()->where('is_active', true)->findOrFail($itemId);
        $this->transfer(self::provinceOwner(), self::regencyOwner($regency), $item, $quantity, $actor, $notes, 'transfer');
    }

    public function transferFromRegency(int $operatorId, int $itemId, float $quantity, User $actor, ?string $notes = null): void
    {
        abort_unless($actor->isAdminKabupaten(), 403);
        $operator = User::query()->role('inseminator')->where('is_active', true)
            ->where('regency_id', $actor->regency_id)->findOrFail($operatorId);
        $regency = $actor->regency()->firstOrFail();
        $item = NonIbItem::query()->where('is_active', true)->findOrFail($itemId);
        $this->transfer(self::regencyOwner($regency), self::userOwner($operator), $item, $quantity, $actor, $notes, 'transfer');
    }

    public function consumeForInsemination(?User $operator, array $usages, User $actor, int $pregnancyRecordId): void
    {
        if (! $operator || ! $operator->isOperator()) {
            throw ValidationException::withMessages(['supply_usage' => 'Pilih akun inseminator yang valid untuk mencatat pemakaian perlengkapan.']);
        }
        foreach ($usages as $itemId => $quantity) {
            $quantity = round((float) $quantity, 3);
            if ($quantity <= 0) {
                continue;
            }
            $item = NonIbItem::query()->where('is_active', true)->where('usage_mode', 'per_ib')->find($itemId);
            if (! $item) {
                throw ValidationException::withMessages(['supply_usage' => 'Pilih barang non-IB yang dicatat per input IB.']);
            }
            $this->consume($item, $quantity, self::userOwner($operator), $actor, $pregnancyRecordId, 'Pemakaian saat input IB');
        }
    }

    public function recordManualUsage(NonIbItem $item, float $quantity, User $operator, ?string $notes = null): void
    {
        abort_unless($operator->isOperator(), 403);
        if ($item->usage_mode !== 'manual' || ! $item->is_active) {
            throw ValidationException::withMessages(['non_ib_item_id' => 'Barang ini tidak menggunakan pencatatan pemakaian manual.']);
        }
        $this->consume($item, round($quantity, 3), self::userOwner($operator), $operator, null, $notes);
    }

    private function transfer(
        ?array $from,
        array $to,
        NonIbItem $item,
        float $quantity,
        User $actor,
        ?string $notes,
        string $movementType
    ): void {
        DB::transaction(function () use ($from, $to, $item, $quantity, $actor, $notes, $movementType) {
            if ($from !== null) {
                $source = $this->balance($from, $item, true);
                $available = $this->milli($source->quantity);
                $requested = $this->milli($quantity);
                if ($available < $requested) {
                    throw ValidationException::withMessages(['stock' => 'Stok '.$item->name.' tidak mencukupi.']);
                }
                $source->update(['quantity' => $this->format($available - $requested)]);
            }

            $destination = $this->balance($to, $item, true);
            $destination->update([
                'quantity' => $this->format($this->milli($destination->quantity) + $this->milli($quantity)),
            ]);

            NonIbStockMovement::create([
                'movement_type' => $movementType,
                'from_owner_key' => $from['key'] ?? null,
                'from_label' => $from['label'] ?? 'Penambahan stok',
                'from_regency_id' => $from['regency_id'] ?? null,
                'from_user_id' => $from['user_id'] ?? null,
                'to_owner_key' => $to['key'],
                'to_label' => $to['label'],
                'to_regency_id' => $to['regency_id'],
                'to_user_id' => $to['user_id'],
                'non_ib_item_id' => $item->id,
                'quantity' => $this->format($this->milli($quantity)),
                'performed_by' => $actor->id,
                'notes' => $notes,
            ]);
        }, 3);
    }

    private function consume(
        NonIbItem $item,
        float $quantity,
        array $owner,
        User $actor,
        ?int $pregnancyRecordId,
        ?string $notes
    ): void {
        DB::transaction(function () use ($item, $quantity, $owner, $actor, $pregnancyRecordId, $notes) {
            $balance = $this->balance($owner, $item, true);
            $available = $this->milli($balance->quantity);
            $used = $this->milli($quantity);
            if ($used <= 0 || $available < $used) {
                throw ValidationException::withMessages([
                    'supply_usage' => 'Saldo '.$item->name.' milik '.$owner['label'].' tidak mencukupi.',
                ]);
            }
            $balance->update(['quantity' => $this->format($available - $used)]);
            NonIbStockMovement::create([
                'movement_type' => 'usage',
                'from_owner_key' => $owner['key'],
                'from_label' => $owner['label'],
                'from_regency_id' => $owner['regency_id'],
                'from_user_id' => $owner['user_id'],
                'to_owner_key' => null,
                'to_label' => 'Pemakaian',
                'non_ib_item_id' => $item->id,
                'quantity' => $this->format($used),
                'performed_by' => $actor->id,
                'pregnancy_record_id' => $pregnancyRecordId,
                'notes' => $notes,
            ]);
        }, 3);
    }

    private function balance(array $owner, NonIbItem $item, bool $lock): NonIbStockBalance
    {
        $now = now();
        DB::table('non_ib_stock_balances')->insertOrIgnore([
            'owner_key' => $owner['key'],
            'location_type' => $owner['type'],
            'regency_id' => $owner['regency_id'],
            'user_id' => $owner['user_id'],
            'non_ib_item_id' => $item->id,
            'quantity' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $query = NonIbStockBalance::query()->where('owner_key', $owner['key'])->where('non_ib_item_id', $item->id);
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->firstOrFail();
    }

    private function milli(float|string $quantity): int
    {
        return (int) round((float) $quantity * 1000);
    }

    private function format(int $milli): string
    {
        return number_format($milli / 1000, 3, '.', '');
    }
}
