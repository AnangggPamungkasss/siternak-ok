<?php

namespace Tests\Feature;

use App\Models\BullStraw;
use App\Models\Regency;
use App\Models\StrawStockMovement;
use App\Models\User;
use App\Services\StrawInventory;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StrawMasterDetailTest extends TestCase
{
    use RefreshDatabase;

    public function test_breed_detail_uses_batch_ids_for_balances_and_movements(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create()->assignRole('admin_provinsi');
        $this->actingAs($admin);
        $regency = Regency::create(['code' => 'UJI-BD', 'name' => 'Kabupaten Uji Detail']);
        $straw = $this->createStraw(1000);

        app(StrawInventory::class)->transferFromProvince(
            $regency->id,
            'bull:'.$straw->id,
            200,
            $admin
        );

        $this->get(route('straws.index'))
            ->assertOk()
            ->assertSee('data-props=', false)
            ->assertSee('Total seluruh lokasi');

        $this->getJson(route('straws.details', ['breed' => 'Bali']))
            ->assertOk()
            ->assertJsonPath('breed', 'Bali')
            ->assertJsonPath('batches.0.id', $straw->id)
            ->assertJsonPath('batches.0.scope_stock', 1000)
            ->assertJsonFragment(['label' => 'Gudang Provinsi', 'quantity' => 800])
            ->assertJsonFragment(['label' => $regency->name, 'quantity' => 200]);

        $movement = StrawStockMovement::query()->where('bull_straw_id', $straw->id)->firstOrFail();
        $this->getJson(route('straws.details', [
            'breed' => 'Bali',
            'batch_id' => $straw->id,
        ]))
            ->assertOk()
            ->assertJsonPath('movements.0.id', $movement->id)
            ->assertJsonPath('movements.0.from', 'Gudang Provinsi')
            ->assertJsonPath('movements.0.to', $regency->name);
    }

    public function test_batch_movement_details_respect_regency_scope(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $visibleRegency = Regency::create(['code' => 'UJI-VD', 'name' => 'Kabupaten Terlihat']);
        $otherRegency = Regency::create(['code' => 'UJI-OD', 'name' => 'Kabupaten Lain']);
        $regionalAdmin = User::factory()->create(['regency_id' => $visibleRegency->id])
            ->assignRole('admin_kabupaten_kota');
        $straw = $this->createStraw(0);

        $visibleMovement = $this->createMovement($straw, $visibleRegency, 'visible');
        $this->createMovement($straw, $otherRegency, 'hidden');

        $response = $this->actingAs($regionalAdmin)->getJson(route('straws.details', [
            'breed' => 'Bali',
            'batch_id' => $straw->id,
        ]))->assertOk();

        $response->assertJsonCount(1, 'movements')
            ->assertJsonPath('movements.0.id', $visibleMovement->id);
    }

    public function test_batch_movement_details_paginate_to_older_transactions(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create()->assignRole('admin_provinsi');
        $regency = Regency::create(['code' => 'UJI-PD', 'name' => 'Kabupaten Pagination']);
        $straw = $this->createStraw(0);

        for ($index = 1; $index <= 21; $index++) {
            $this->createMovement($straw, $regency, 'page-'.$index);
        }

        $firstPage = $this->actingAs($admin)->getJson(route('straws.details', [
            'breed' => 'Bali',
            'batch_id' => $straw->id,
        ]))->assertOk()
            ->assertJsonCount(20, 'movements')
            ->assertJsonPath('has_more', true);

        $nextPage = $this->getJson(route('straws.details', [
            'breed' => 'Bali',
            'batch_id' => $straw->id,
            'before_id' => $firstPage->json('next_before_id'),
        ]))->assertOk()
            ->assertJsonCount(1, 'movements')
            ->assertJsonPath('has_more', false);

        $this->assertLessThan(
            $firstPage->json('next_before_id'),
            $nextPage->json('movements.0.id')
        );
    }

    public function test_unmapped_batch_balance_and_movements_stay_separate_from_master_batches(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = User::factory()->create()->assignRole('admin_provinsi');
        $regency = Regency::create(['code' => 'UJI-UM', 'name' => 'Kabupaten Belum Tercatat']);
        $inventory = app(StrawInventory::class);
        $inventory->importMovement([
            'movement_type' => 'historical_transfer',
            'source_reference' => 'test:unmapped-master-detail',
            'from' => null,
            'to' => StrawInventory::regencyOwner($regency),
            'breed' => 'Bali',
            'quantity' => 75,
        ]);

        $this->actingAs($admin)->getJson(route('straws.details', ['breed' => 'Bali']))
            ->assertOk()
            ->assertJsonCount(0, 'batches')
            ->assertJsonPath('unmapped_balances.0.quantity', 75);

        $movement = StrawStockMovement::query()->where('source_reference', 'test:unmapped-master-detail')->firstOrFail();
        $this->getJson(route('straws.details', ['breed' => 'Bali', 'unmapped' => 1]))
            ->assertOk()
            ->assertJsonPath('movements.0.id', $movement->id);
    }

    private function createStraw(int $stock): BullStraw
    {
        return BullStraw::create([
            'code' => 'BALI-'.uniqid(),
            'kode_bull' => 'BALI-01',
            'kode_batch' => 'B-2026-01',
            'bull_name' => 'Pejantan Bali Uji',
            'breed' => 'Bali',
            'producer' => 'BBIB Singosari',
            'stock' => $stock,
            'is_active' => $stock > 0,
        ]);
    }

    private function createMovement(BullStraw $straw, Regency $regency, string $reference): StrawStockMovement
    {
        return StrawStockMovement::create([
            'movement_type' => 'transfer',
            'source_reference' => 'test:'.$reference,
            'from_owner_key' => 'province',
            'from_label' => 'Gudang Provinsi',
            'to_owner_key' => 'regency:'.$regency->id,
            'to_label' => $regency->name,
            'to_regency_id' => $regency->id,
            'bull_straw_id' => $straw->id,
            'bull_straw_label' => $straw->display_label,
            'breed' => $straw->breed,
            'quantity' => 25,
        ]);
    }
}
