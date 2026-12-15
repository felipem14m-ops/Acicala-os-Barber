<?php

namespace Tests\Feature;

use App\Enums\MovementReason;
use App\Enums\MovementType;
use App\Models\Barber;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\User;
use App\Services\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ProductInventoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private PaymentMethod $cash;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->admin = User::factory()->admin()->create();
        $this->cash = PaymentMethod::factory()->cash()->create();
    }

    public function test_admin_creates_product_with_photo_auto_code_and_initial_stock_movement(): void
    {
        $category = ProductCategory::factory()->create(['name' => 'Ceras']);

        $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'product_category_id' => $category->id,
            'name' => 'Cera mate',
            'photo' => UploadedFile::fake()->image('cera.png', 400, 400),
            'price' => 30000,
            'min_stock' => 2,
            'initial_stock' => 10,
        ])->assertSessionHasNoErrors();

        $product = Product::sole();
        $this->assertSame('PRD-'.str_pad((string) $product->id, 5, '0', STR_PAD_LEFT), $product->code);
        $this->assertSame(10, $product->stock);
        Storage::disk('public')->assertExists($product->photo_path);
        $this->assertDatabaseHas('inventory_movements', ['product_id' => $product->id, 'type' => 'in', 'reason' => 'initial', 'quantity' => 10, 'stock_after' => 10]);
    }

    public function test_codes_are_unique_and_incremental(): void
    {
        [$first, $second] = Product::factory()->count(2)->create();

        $this->assertNotSame($first->fresh()->code, $second->fresh()->code);
        $this->assertSame(Product::codeFor($second->id), $second->fresh()->code);
    }

    public function test_product_requires_a_photo(): void
    {
        $this->actingAs($this->admin)->post(route('admin.products.store'), [
            'product_category_id' => ProductCategory::factory()->create()->id,
            'name' => 'Minoxidil', 'price' => 50000, 'min_stock' => 1, 'initial_stock' => 0,
        ])->assertSessionHasErrors('photo');
    }

    public function test_sale_creates_out_movement_and_decreases_stock(): void
    {
        $product = Product::factory()->withStock(5)->create(['price' => 40000]);

        $this->actingAs($this->admin)->post(route('admin.movements.store'), [
            'product_id' => $product->id, 'reason' => 'sale', 'quantity' => 2, 'payment_method_id' => $this->cash->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame(3, $product->fresh()->stock);
        $movement = $product->movements()->sole();
        $this->assertSame(MovementType::Out, $movement->type);
        $this->assertSame(MovementReason::Sale, $movement->reason);
        $this->assertSame(40000, $movement->unit_price);
        $this->assertSame($this->admin->id, $movement->user_id);
    }

    public function test_purchase_increases_stock(): void
    {
        $product = Product::factory()->withStock(1)->create();

        $this->actingAs($this->admin)->post(route('admin.movements.store'), [
            'product_id' => $product->id, 'reason' => 'purchase', 'quantity' => 6,
        ]);

        $this->assertSame(7, $product->fresh()->stock);
    }

    public function test_cannot_sell_more_than_available_stock(): void
    {
        $product = Product::factory()->withStock(1)->create();

        $this->actingAs($this->admin)->post(route('admin.movements.store'), [
            'product_id' => $product->id, 'reason' => 'sale', 'quantity' => 3, 'payment_method_id' => $this->cash->id,
        ])->assertSessionHasErrors('quantity');

        $this->assertSame(1, $product->fresh()->stock);
        $this->assertDatabaseCount('inventory_movements', 0);
    }

    public function test_updating_a_product_cannot_change_stock_directly(): void
    {
        $product = Product::factory()->withStock(4)->create();

        $this->actingAs($this->admin)->put(route('admin.products.update', $product), [
            'product_category_id' => $product->product_category_id, 'name' => 'Nuevo nombre',
            'price' => 1000, 'min_stock' => 0, 'stock' => 999,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Nuevo nombre', $product->fresh()->name);
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_category_with_products_cannot_be_deleted(): void
    {
        $product = Product::factory()->create();

        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $product->product_category_id));

        $this->assertModelExists($product->category);
    }

    public function test_only_admin_can_manage_inventory(): void
    {
        $barber = User::factory()->barber()->create();

        $this->actingAs($barber)->get(route('admin.products.index'))->assertForbidden();
        $this->actingAs($barber)->post(route('admin.categories.store'), ['name' => 'Relojes'])->assertForbidden();
        $this->assertDatabaseCount('product_categories', 0);
    }

    public function test_admin_sees_inventory_page(): void
    {
        Product::factory()->withStock(3)->create();

        $this->actingAs($this->admin)->get(route('admin.products.index'))
            ->assertInertia(fn ($page) => $page->component('Admin/Products')->has('products', 1)->has('categories', 1)->has('reasons', 4));
    }

    public function test_barber_sells_at_catalog_price(): void
    {
        $barber = Barber::factory()->create();
        $product = Product::factory()->withStock(4)->create(['price' => 25000]);

        $this->actingAs($barber->user)->post(route('barber.sales.store'), [
            'product_id' => $product->id, 'quantity' => 2, 'unit_price' => 1, 'payment_method_id' => $this->cash->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, $product->fresh()->stock);
        $this->assertDatabaseHas('inventory_movements', ['product_id' => $product->id, 'user_id' => $barber->user_id, 'reason' => 'sale', 'unit_price' => 25000]);
        $this->actingAs($barber->user)->get(route('barber.products.index'))
            ->assertInertia(fn ($page) => $page->component('Barber/Products')->where('month.units', 2)->where('month.revenue', 50000)->where('month.sales', 1)->where('today.revenue', 50000));
    }

    public function test_barber_cannot_sell_inactive_product_or_manage_inventory(): void
    {
        $barber = Barber::factory()->create();
        $product = Product::factory()->withStock(4)->create(['is_active' => false]);

        $this->actingAs($barber->user)->post(route('barber.sales.store'), ['product_id' => $product->id, 'quantity' => 1, 'payment_method_id' => $this->cash->id])
            ->assertSessionHasErrors('product_id');
        $this->actingAs($barber->user)->post(route('admin.movements.store'), ['product_id' => $product->id, 'reason' => 'purchase', 'quantity' => 9])
            ->assertForbidden();
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_reports_include_product_sales_and_filter_by_barber(): void
    {
        Carbon::setTestNow('2026-11-15 10:00');
        $juan = Barber::factory()->create();
        $product = Product::factory()->withStock(10)->create(['price' => 10000]);
        $inventory = app(InventoryService::class);
        $inventory->record($product, MovementReason::Sale, 2, $juan->user, paymentMethod: $this->cash);
        $inventory->record($product, MovementReason::Sale, 3, $this->admin, paymentMethod: $this->cash);
        $inventory->record($product, MovementReason::Purchase, 5, $this->admin);

        $range = ['from' => '2026-11-01', 'to' => '2026-11-30'];
        $this->actingAs($this->admin)->get(route('admin.reports.index', $range))
            ->assertInertia(fn ($page) => $page
                ->where('report.products.summary.revenue', 50000)
                ->where('report.products.summary.units_sold', 5)
                ->where('report.products.summary.units_in', 5)
                ->has('report.products.movements', 3)
                ->has('report.products.by_seller', 2));

        $this->actingAs($this->admin)->get(route('admin.reports.index', [...$range, 'barber_id' => $juan->id]))
            ->assertInertia(fn ($page) => $page
                ->where('report.products.summary.revenue', 20000)
                ->has('report.products.movements', 1));

        $response = $this->actingAs($this->admin)->get(route('admin.reports.excel', $range))->assertOk();
        $file = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($file, $response->streamedContent());
        $book = IOFactory::load($file);
        $this->assertNotNull($book->getSheetByName('Productos'));
        $this->assertNotNull($book->getSheetByName('Movimientos'));
        @unlink($file);

        $this->actingAs($this->admin)->get(route('admin.reports.pdf', $range))->assertOk();
    }

    public function test_product_without_stock_is_deleted_and_history_is_kept(): void
    {
        $product = Product::factory()->withStock(2)->create(['name' => 'Cera mate', 'price' => 10000]);
        app(InventoryService::class)->record($product, MovementReason::Sale, 2, $this->admin, paymentMethod: $this->cash);
        Storage::disk('public')->put($product->photo_path, 'img');

        $this->actingAs($this->admin)->delete(route('admin.products.destroy', $product))->assertSessionHasNoErrors();

        $this->assertModelMissing($product);
        Storage::disk('public')->assertMissing($product->photo_path);
        $this->assertDatabaseHas('inventory_movements', ['product_id' => null, 'product_code' => $product->code, 'product_name' => 'Cera mate']);
    }

    public function test_product_with_stock_cannot_be_deleted(): void
    {
        $product = Product::factory()->withStock(1)->create();

        $this->actingAs($this->admin)->delete(route('admin.products.destroy', $product));

        $this->assertModelExists($product);
    }

    public function test_empty_category_is_deleted(): void
    {
        $category = ProductCategory::factory()->create();

        $this->actingAs($this->admin)->delete(route('admin.categories.destroy', $category));

        $this->assertModelMissing($category);
    }

    public function test_home_showcases_only_sellable_products_without_internal_data(): void
    {
        $visible = Product::factory()->withStock(5)->create(['name' => 'Cera mate', 'price' => 30000, 'cost' => 12000]);
        Product::factory()->create(['name' => 'Sin stock']);
        Product::factory()->withStock(5)->create(['name' => 'Inactivo', 'is_active' => false]);

        $this->get(route('home'))->assertInertia(fn ($page) => $page
            ->has('products', 1)
            ->where('products.0.name', 'Cera mate')
            ->where('products.0.price', 30000)
            ->missing('products.0.cost')
            ->missing('products.0.stock'));
    }
}
