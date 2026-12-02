<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StockCondition;
use App\Models\Material;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class MaterialManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_inventory_can_view_and_add_a_material_with_zero_stock(): void
    {
        $this->actingAs($this->user(Role::Inventory), 'web');
        $this->get(route('materials.index'))->assertOk()->assertSeeText('Tidak ada bahan');
        $this->get(route('materials.create'))->assertOk()
            ->assertDontSee('name="current_stock"', false)->assertSeeText('Saldo awal bahan adalah nol.');

        $response = $this->post(route('materials.store'), $this->data());
        $material = Material::sole();
        $response->assertRedirectToRoute('materials.show', $material);
        $this->assertSame('0.000', $material->current_stock);
        $this->assertSame('1.125', $material->minimum_stock);
        $this->assertDatabaseHas('materials', ['id' => $material->id, 'current_stock' => 0]);
        $this->get(route('materials.show', $material))->assertOk()->assertSeeText('Bahan baru')
            ->assertSeeText('1.125')->assertSeeText('Stok habis')->assertSeeText('Aktif');
    }

    public function test_master_forms_reject_stock_injection_and_updates_preserve_balance(): void
    {
        $this->actingAs($this->user(Role::Inventory), 'web');
        $store = route('materials.store');
        $this->postJson($store, $this->data() + ['current_stock' => '120.000'])
            ->assertUnprocessable()->assertJsonValidationErrors('current_stock');
        $this->assertDatabaseCount('materials', 0);

        $material = Material::factory()->create(['current_stock' => '45.012']);
        $update = route('materials.update', $material);
        $this->get(route('materials.edit', $material))->assertOk()->assertDontSee('name="current_stock"', false);
        $this->putJson($update, $this->data() + ['current_stock' => null])
            ->assertUnprocessable()->assertJsonValidationErrors('current_stock');
        $this->putJson($update, $this->data() + ['current_stock' => '0'])
            ->assertUnprocessable()->assertJsonValidationErrors('current_stock');
        $this->put($update, $this->data())->assertRedirectToRoute('materials.show', $material);

        $material->refresh();
        $this->assertSame('Bahan baru', $material->name);
        $this->assertSame('1.125', $material->minimum_stock);
        $this->assertSame('45.012', $material->current_stock);
        $this->patchJson('/materials/'.$material->id.'/stock', ['current_stock' => 0])->assertNotFound();
    }

    public function test_required_name_unit_and_unique_name_across_archive(): void
    {
        $this->actingAs($this->user(Role::Inventory), 'web');
        $url = route('materials.store');
        $this->postJson($url, [])->assertUnprocessable()->assertJsonValidationErrors(['name', 'unit', 'minimum_stock']);
        $this->postJson($url, $this->data(str_repeat('x', 256), str_repeat('y', 256)))
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'unit']);
        $this->postJson($url, array_replace($this->data(), ['unit' => 123]))
            ->assertUnprocessable()->assertJsonValidationErrors('unit');

        $material = Material::factory()->create(['name' => 'Nama dipakai']);
        $this->postJson($url, $this->data($material->name))->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->put(route('materials.update', $material), $this->data($material->name))
            ->assertRedirectToRoute('materials.show', $material);
        $material->delete();
        $this->postJson($url, $this->data($material->name))->assertUnprocessable()->assertJsonValidationErrors('name');
    }

    #[TestWith(['-1'])]
    #[TestWith(['-0.001'])]
    #[TestWith(['1.0012'])]
    #[TestWith(['100000000000.000'])]
    #[TestWith(['1e-2'])]
    #[TestWith([true])]
    public function test_invalid_minimum_stock_is_rejected(mixed $minimum): void
    {
        $this->actingAs($this->user(Role::Inventory), 'web')->postJson(route('materials.store'), [
            'name' => 'Bahan uji',
            'unit' => 'meter',
            'minimum_stock' => $minimum,
        ])->assertUnprocessable()->assertJsonValidationErrors('minimum_stock');
        $this->assertDatabaseCount('materials', 0);
    }

    public function test_precision_boundary_and_whole_unit_validation(): void
    {
        $this->actingAs($this->user(Role::Inventory), 'web');
        $store = route('materials.store');
        $this->post($store, $this->data('Bahan batas', minimum: '99999999999.999'))->assertRedirect();
        $this->assertSame('99999999999.999', Material::sole()->minimum_stock);
        $this->postJson($store, $this->data('Bahan angka JSON', minimum: 0.125))->assertRedirect();
        $this->assertSame('0.125', Material::where('name', 'Bahan angka JSON')->firstOrFail()->minimum_stock);

        foreach (['Lembar', 'buah'] as $unit) {
            $this->postJson($store, $this->data('Uji pecahan '.$unit, $unit, '1.001'))
                ->assertUnprocessable()->assertJsonValidationErrors('minimum_stock');
            $this->post($store, $this->data('Uji bulat '.$unit, $unit, '2.000'))->assertRedirect();
        }

        $fractional = Material::factory()->create(['current_stock' => '0.125']);
        $this->putJson(route('materials.update', $fractional), $this->data('Bahan pecahan', 'buah', '1'))
            ->assertUnprocessable()->assertJsonValidationErrors('unit');
        $this->assertSame('meter', $fractional->fresh()->unit);
        $this->assertSame('0.125', $fractional->fresh()->current_stock);
    }

    #[TestWith(['current_stock'])]
    #[TestWith(['minimum_stock'])]
    public function test_database_constraint_rejects_a_negative_stock_value(string $column): void
    {
        $this->expectException(QueryException::class);

        DB::table('materials')->insert(['name' => 'Uji constraint', 'unit' => 'meter', $column => '-0.001']);
    }

    public function test_stock_conditions_and_filters_agree_on_equal_below_above_and_empty(): void
    {
        $fixtures = [
            ['Tepat minimum', '2.125', '2.125', StockCondition::Low],
            ['Di bawah minimum', '2.124', '2.125', StockCondition::Low],
            ['Di atas minimum', '2.126', '2.125', StockCondition::Safe],
            ['Tanpa saldo', '0', '0', StockCondition::Empty],
            ['Batas tinggi', '99999999999.998', '99999999999.999', StockCondition::Low],
        ];
        $this->actingAs($this->user(Role::Inventory), 'web');

        foreach ($fixtures as [$name, $stock, $minimum, $condition]) {
            $material = Material::factory()->create(['name' => $name, 'current_stock' => $stock, 'minimum_stock' => $minimum]);
            $this->assertSame($condition, Material::withStockCondition()->findOrFail($material->id)->stock_condition);
            $this->get(route('materials.show', $material))->assertOk()->assertSeeText($condition->label());
        }

        $this->get(route('materials.index', ['stock' => 'low']))->assertOk()
            ->assertSeeText('Tepat minimum')->assertSeeText('Di bawah minimum')->assertSeeText('Tanpa saldo')
            ->assertSeeText('Batas tinggi')->assertDontSeeText('Di atas minimum');
        $this->get(route('materials.index', ['stock' => 'safe']))->assertOk()
            ->assertSeeText('Di atas minimum')->assertDontSeeText('Tepat minimum');
        $this->get(route('materials.index', ['stock' => 'empty']))->assertOk()
            ->assertSeeText('Tanpa saldo')->assertDontSeeText('Di bawah minimum');
    }

    public function test_search_archive_and_pagination_retain_filters(): void
    {
        $this->actingAs($this->user(Role::Inventory), 'web');
        for ($number = 1; $number <= 16; $number++) {
            Material::factory()->create(['name' => 'Kertas uji '.sprintf('%02d', $number)]);
        }
        Material::factory()->create(['name' => 'Tinta lain']);
        $archived = Material::factory()->create(['name' => 'Kertas arsip']);
        $archived->delete();
        $filters = ['q' => 'Kertas', 'status' => 'active', 'stock' => 'low'];

        $this->get(route('materials.index', $filters))->assertOk()
            ->assertViewHas('materials', fn ($page) => $page->total() === 16 && $page->count() === 15
                && str_contains($page->nextPageUrl(), 'q=Kertas')
                && str_contains($page->nextPageUrl(), 'status=active')
                && str_contains($page->nextPageUrl(), 'stock=low'))
            ->assertDontSeeText('Tinta lain')->assertDontSeeText('Kertas arsip');
        $this->get(route('materials.index', $filters + ['page' => 2]))->assertSeeText('Kertas uji 16');
        $this->get(route('materials.index', ['q' => 'Kertas', 'status' => 'archived']))->assertOk()
            ->assertSeeText('Kertas arsip')->assertDontSeeText('Kertas uji 01');
        $this->get(route('materials.index', ['q' => '%']))->assertOk()->assertSeeText('Tidak ada bahan');
    }

    public function test_archive_requires_zero_balance_and_restore_keeps_data_without_hard_delete(): void
    {
        $this->actingAs($this->user(Role::Inventory), 'web');
        $remaining = Material::factory()->create(['current_stock' => '0.001', 'minimum_stock' => '10.125']);
        $this->get(route('materials.show', $remaining))->assertOk()
            ->assertDontSee(route('materials.archive', $remaining));
        $this->patchJson(route('materials.archive', $remaining))->assertUnprocessable()
            ->assertJsonValidationErrors('material');
        $this->assertNotSoftDeleted($remaining);
        $this->assertSame('0.001', $remaining->fresh()->current_stock);

        $empty = Material::factory()->create(['minimum_stock' => '10.125']);
        $this->patch(route('materials.archive', $empty))->assertRedirectToRoute('materials.show', $empty);
        $this->assertSoftDeleted($empty);
        $this->assertNull(Material::find($empty->id));
        $this->assertSame('10.125', Material::withTrashed()->findOrFail($empty->id)->minimum_stock);
        $this->get(route('materials.edit', $empty))->assertNotFound();
        $this->deleteJson(route('materials.show', $empty))->assertMethodNotAllowed();
        $this->patch(route('materials.restore', $empty))->assertRedirectToRoute('materials.show', $empty);
        $this->assertNotSoftDeleted($empty);
        $this->assertSame('0.000', $empty->fresh()->current_stock);
        $this->assertSame('10.125', $empty->fresh()->minimum_stock);
    }

    public function test_material_access_matches_role_matrix_and_protects_direct_urls(): void
    {
        $active = Material::factory()->create(['name' => 'Bahan tersedia']);
        $archived = Material::factory()->create(['name' => 'Bahan arsip']);
        $archived->delete();
        $index = route('materials.index');
        $archiveList = route('materials.index', ['status' => 'archived']);
        $activeDetail = route('materials.show', $active);
        $archiveDetail = route('materials.show', $archived);

        foreach ([Role::Owner, Role::Admin, Role::Production, Role::Designer, Role::Inventory] as $role) {
            $this->actingAs($this->user($role), 'web');
            if ($role === Role::Designer) {
                $this->get($index)->assertForbidden();
                $this->get($activeDetail)->assertForbidden();
                $this->get(route('dashboard'))->assertDontSee($index);
            } else {
                $this->get($index)->assertOk()->assertSeeText('Bahan tersedia')->assertDontSeeText('Bahan arsip');
                $this->get($activeDetail)->assertOk();
            }

            if (in_array($role, [Role::Owner, Role::Admin, Role::Inventory], true)) {
                $this->get($archiveList)->assertOk()->assertSeeText('Bahan arsip');
                $this->get($archiveDetail)->assertOk();
            } else {
                $this->get($archiveList)->assertForbidden();
                $this->get($archiveDetail)->assertForbidden();
            }

            if ($role !== Role::Inventory) {
                $this->get(route('materials.create'))->assertForbidden();
                $this->get(route('materials.edit', $active))->assertForbidden();
                $this->postJson(route('materials.store'), $this->data())->assertForbidden();
                $this->putJson(route('materials.update', $active), $this->data())->assertForbidden();
                $this->patchJson(route('materials.archive', $active))->assertForbidden();
                $this->patchJson(route('materials.restore', $archived))->assertForbidden();
            }
        }

        $this->assertNotSoftDeleted($active);
        $this->assertSoftDeleted($archived);
        $this->assertDatabaseCount('materials', 2);
    }

    public function test_guest_and_inactive_inventory_cannot_access_materials(): void
    {
        $material = Material::factory()->create();
        $this->get(route('materials.index'))->assertRedirectToRoute('login');
        $this->get(route('materials.show', $material))->assertRedirectToRoute('login');
        $this->patch(route('materials.archive', $material))->assertRedirectToRoute('login');

        $inactive = User::factory()->create(['role' => Role::Inventory->value, 'is_active' => false]);
        $this->actingAs($inactive, 'web')->putJson(route('materials.update', $material), $this->data())
            ->assertUnauthorized();
        $this->assertDatabaseMissing('materials', ['name' => 'Bahan baru']);
    }

    private function user(Role $role): User
    {
        return User::factory()->create(['role' => $role->value]);
    }

    private function data(string $name = 'Bahan baru', string $unit = 'meter', string|float $minimum = '1.125'): array
    {
        return ['name' => $name, 'unit' => $unit, 'minimum_stock' => $minimum];
    }
}
