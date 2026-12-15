<?php

namespace Tests\Feature;

use App\Enums\MovementReason;
use App\Models\Barber;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentMethodTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
    }

    public function test_admin_creates_and_updates_method_with_traceability(): void
    {
        $this->actingAs($this->admin)->post(route('admin.payment-methods.store'), [
            'name' => 'Bold', 'requires_reference' => true,
        ])->assertSessionHasNoErrors();

        $method = PaymentMethod::where('name', 'Bold')->sole();
        $this->assertTrue($method->requires_reference);
        $this->assertSame($this->admin->id, $method->created_by);

        $editor = User::factory()->admin()->create();
        $this->actingAs($editor)->put(route('admin.payment-methods.update', $method), ['name' => 'Bold datáfono', 'requires_reference' => false])
            ->assertSessionHasNoErrors();

        $method->refresh();
        $this->assertSame('Bold datáfono', $method->name);
        $this->assertSame($this->admin->id, $method->created_by);
        $this->assertSame($editor->id, $method->updated_by);
    }

    public function test_name_must_be_unique(): void
    {
        $this->actingAs($this->admin)->post(route('admin.payment-methods.store'), ['name' => 'Efectivo'])
            ->assertSessionHasErrors('name');
    }

    public function test_method_with_sales_is_deactivated_instead_of_deleted(): void
    {
        $used = PaymentMethod::factory()->create();
        $unused = PaymentMethod::factory()->create();
        app(InventoryService::class)->record(Product::factory()->withStock(3)->create(), MovementReason::Sale, 1, $this->admin, paymentMethod: $used);

        $this->actingAs($this->admin)->delete(route('admin.payment-methods.destroy', $used));
        $this->actingAs($this->admin)->delete(route('admin.payment-methods.destroy', $unused));

        $this->assertFalse($used->fresh()->is_active);
        $this->assertModelMissing($unused);
    }

    public function test_sale_keeps_method_snapshot_and_reference(): void
    {
        $nequi = PaymentMethod::factory()->withReference()->create(['name' => 'Nequi prueba']);
        $product = Product::factory()->withStock(5)->create(['price' => 20000]);

        $this->actingAs($this->admin)->post(route('admin.movements.store'), [
            'product_id' => $product->id, 'reason' => 'sale', 'quantity' => 1, 'payment_method_id' => $nequi->id,
        ])->assertSessionHasErrors('payment_reference');

        $this->actingAs($this->admin)->post(route('admin.movements.store'), [
            'product_id' => $product->id, 'reason' => 'sale', 'quantity' => 1, 'payment_method_id' => $nequi->id, 'payment_reference' => 'M123456',
        ])->assertSessionHasNoErrors();

        $nequi->update(['name' => 'Nequi renombrado']);
        $this->assertDatabaseHas('inventory_movements', [
            'payment_method_id' => $nequi->id, 'payment_method_name' => 'Nequi prueba', 'payment_reference' => 'M123456',
        ]);
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_sale_requires_active_method_but_stock_entries_do_not(): void
    {
        $barber = Barber::factory()->create();
        $inactive = PaymentMethod::factory()->inactive()->create();
        $product = Product::factory()->withStock(5)->create();

        $this->actingAs($barber->user)->post(route('barber.sales.store'), ['product_id' => $product->id, 'quantity' => 1])
            ->assertSessionHasErrors('payment_method_id');
        $this->actingAs($barber->user)->post(route('barber.sales.store'), ['product_id' => $product->id, 'quantity' => 1, 'payment_method_id' => $inactive->id])
            ->assertSessionHasErrors('payment_method_id');
        $this->actingAs($this->admin)->post(route('admin.movements.store'), ['product_id' => $product->id, 'reason' => 'purchase', 'quantity' => 2])
            ->assertSessionHasNoErrors();

        $this->assertSame(7, $product->fresh()->stock);
    }

    public function test_api_endpoints_and_permissions(): void
    {
        $barber = Barber::factory()->create();
        PaymentMethod::factory()->inactive()->create(['name' => 'Oculto']);

        $this->actingAs($barber->user, 'sanctum')->getJson(route('api.payment-methods.index'))
            ->assertOk()->assertJsonMissing(['name' => 'Oculto'])->assertJsonFragment(['name' => 'Efectivo']);
        $this->actingAs($barber->user, 'sanctum')->postJson(route('api.admin.payment-methods.store'), ['name' => 'X'])->assertForbidden();

        $id = $this->actingAs($this->admin, 'sanctum')->postJson(route('api.admin.payment-methods.store'), ['name' => 'Addi', 'is_cash' => false])
            ->assertCreated()->json('data.id');
        $this->actingAs($this->admin, 'sanctum')->getJson(route('api.admin.payment-methods.show', $id))
            ->assertOk()->assertJsonPath('data.sales_count', 0)->assertJsonPath('data.created_by', $this->admin->name);
        $this->actingAs($this->admin, 'sanctum')->patchJson(route('api.admin.payment-methods.toggle', $id))
            ->assertOk()->assertJsonPath('data.is_active', false);
        $this->actingAs($this->admin, 'sanctum')->deleteJson(route('api.admin.payment-methods.destroy', $id))
            ->assertOk()->assertJsonPath('deleted', true);
    }
}
