<?php

namespace Tests\Feature;

use App\Enums\MotivoMovimiento;
use App\Models\Barbero;
use App\Models\MetodoPago;
use App\Models\Producto;
use App\Models\Usuario;
use App\Services\InventarioService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MetodoPagoTest extends TestCase
{
    use RefreshDatabase;

    private Usuario $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Usuario::factory()->admin()->create();
    }

    public function test_admin_creates_and_updates_method_with_traceability(): void
    {
        $this->actingAs($this->admin)->post(route('admin.payment-methods.store'), [
            'name' => 'Bold', 'requiere_referencia' => true,
        ])->assertSessionHasNoErrors();

        $method = MetodoPago::where('name', 'Bold')->sole();
        $this->assertTrue($method->requiere_referencia);
        $this->assertSame($this->admin->id, $method->creado_por);

        $editor = Usuario::factory()->admin()->create();
        $this->actingAs($editor)->put(route('admin.payment-methods.update', $method), ['name' => 'Bold datáfono', 'requiere_referencia' => false])
            ->assertSessionHasNoErrors();

        $method->refresh();
        $this->assertSame('Bold datáfono', $method->name);
        $this->assertSame($this->admin->id, $method->creado_por);
        $this->assertSame($editor->id, $method->actualizado_por);
    }

    public function test_name_must_be_unique(): void
    {
        $this->actingAs($this->admin)->post(route('admin.payment-methods.store'), ['name' => 'Efectivo'])
            ->assertSessionHasErrors('name');
    }

    public function test_method_with_sales_is_deactivated_instead_of_deleted(): void
    {
        $used = MetodoPago::factory()->create();
        $unused = MetodoPago::factory()->create();
        app(InventarioService::class)->record(Producto::factory()->withStock(3)->create(), MotivoMovimiento::Sale, 1, $this->admin, paymentMethod: $used);

        $this->actingAs($this->admin)->delete(route('admin.payment-methods.destroy', $used));
        $this->actingAs($this->admin)->delete(route('admin.payment-methods.destroy', $unused));

        $this->assertFalse($used->fresh()->activo);
        $this->assertModelMissing($unused);
    }

    public function test_sale_keeps_method_snapshot_and_reference(): void
    {
        $nequi = MetodoPago::factory()->withReference()->create(['name' => 'Nequi prueba']);
        $product = Producto::factory()->withStock(5)->create(['price' => 20000]);

        $this->actingAs($this->admin)->post(route('admin.movements.store'), [
            'producto_id' => $product->id, 'reason' => 'sale', 'quantity' => 1, 'metodo_pago_id' => $nequi->id,
        ])->assertSessionHasErrors('referencia_pago');

        $this->actingAs($this->admin)->post(route('admin.movements.store'), [
            'producto_id' => $product->id, 'reason' => 'sale', 'quantity' => 1, 'metodo_pago_id' => $nequi->id, 'referencia_pago' => 'M123456',
        ])->assertSessionHasNoErrors();

        $nequi->update(['name' => 'Nequi renombrado']);
        $this->assertDatabaseHas('movimientos_inventario', [
            'metodo_pago_id' => $nequi->id, 'nombre_metodo_pago' => 'Nequi prueba', 'referencia_pago' => 'M123456',
        ]);
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_sale_requires_active_method_but_stock_entries_do_not(): void
    {
        $barber = Barbero::factory()->create();
        $inactive = MetodoPago::factory()->inactive()->create();
        $product = Producto::factory()->withStock(5)->create();

        $this->actingAs($barber->user)->post(route('barber.sales.store'), ['producto_id' => $product->id, 'quantity' => 1])
            ->assertSessionHasErrors('metodo_pago_id');
        $this->actingAs($barber->user)->post(route('barber.sales.store'), ['producto_id' => $product->id, 'quantity' => 1, 'metodo_pago_id' => $inactive->id])
            ->assertSessionHasErrors('metodo_pago_id');
        $this->actingAs($this->admin)->post(route('admin.movements.store'), ['producto_id' => $product->id, 'reason' => 'purchase', 'quantity' => 2])
            ->assertSessionHasNoErrors();

        $this->assertSame(7, $product->fresh()->stock);
    }

    public function test_api_endpoints_and_permissions(): void
    {
        $barber = Barbero::factory()->create();
        MetodoPago::factory()->inactive()->create(['name' => 'Oculto']);

        $this->actingAs($barber->user, 'sanctum')->getJson(route('api.payment-methods.index'))
            ->assertOk()->assertJsonMissing(['name' => 'Oculto'])->assertJsonFragment(['name' => 'Efectivo']);
        $this->actingAs($barber->user, 'sanctum')->postJson(route('api.admin.payment-methods.store'), ['name' => 'X'])->assertForbidden();

        $id = $this->actingAs($this->admin, 'sanctum')->postJson(route('api.admin.payment-methods.store'), ['name' => 'Addi', 'es_efectivo' => false])
            ->assertCreated()->json('data.id');
        $this->actingAs($this->admin, 'sanctum')->getJson(route('api.admin.payment-methods.show', $id))
            ->assertOk()->assertJsonPath('data.sales_count', 0)->assertJsonPath('data.creado_por', $this->admin->name);
        $this->actingAs($this->admin, 'sanctum')->patchJson(route('api.admin.payment-methods.toggle', $id))
            ->assertOk()->assertJsonPath('data.activo', false);
        $this->actingAs($this->admin, 'sanctum')->deleteJson(route('api.admin.payment-methods.destroy', $id))
            ->assertOk()->assertJsonPath('deleted', true);
    }
}
