<?php

namespace Tests\Feature;

use App\Livewire\Transactions;
use App\Models\Category;
use App\Models\Package;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CashierTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_sale_is_saved_and_stock_is_reduced_by_the_quantity_sold(): void
    {
        $cashier = User::factory()->create();
        $category = Category::create(['name' => 'Minuman']);
        $product = $this->createProduct($category, 'Air Mineral', price: 5_000, stock: 10);

        $this->actingAs($cashier);

        Livewire::test(Transactions::class)
            ->call('createTransaction')
            ->set('selectedItemId', $product->id)
            ->set('quantity', 3)
            ->call('addItem')
            ->set('paidAmount', 20_000)
            ->call('processTransaction')
            ->assertHasNoErrors()
            ->assertDispatched('transactionCompleted');

        $transaction = Transaction::sole();

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'user_id' => $cashier->id,
            'total_amount' => 15_000,
            'paid_amount' => 20_000,
            'change_amount' => 5_000,
        ]);
        $this->assertDatabaseCount('transaction_items', 1);
        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $transaction->id,
            'product_id' => $product->id,
            'package_id' => null,
            'quantity' => 3,
            'unit_price' => 5_000,
            'subtotal' => 15_000,
            'is_package' => false,
        ]);
        $this->assertDatabaseHas('products', ['id' => $product->id, 'stock_quantity' => 7]);
    }

    public function test_package_sale_is_saved_and_reduces_each_products_stock(): void
    {
        $cashier = User::factory()->create();
        $category = Category::create(['name' => 'Camilan']);
        $tea = $this->createProduct($category, 'Teh Melati', price: 4_000, stock: 10);
        $biscuits = $this->createProduct($category, 'Biskuit Cokelat', price: 6_000, stock: 7);
        $package = Package::create(['name' => 'Paket Camilan', 'package_price' => 12_500]);
        $package->items()->createMany([
            ['product_id' => $tea->id, 'quantity' => 2, 'unit_price' => $tea->unit_price],
            ['product_id' => $biscuits->id, 'quantity' => 1, 'unit_price' => $biscuits->unit_price],
        ]);

        $this->actingAs($cashier);

        Livewire::test(Transactions::class)
            ->call('createTransaction')
            ->set('itemType', 'package')
            ->set('selectedItemId', $package->id)
            ->set('quantity', 2)
            ->call('addItem')
            ->set('paidAmount', 30_000)
            ->call('processTransaction')
            ->assertHasNoErrors()
            ->assertDispatched('transactionCompleted');

        $transaction = Transaction::sole();

        $this->assertDatabaseHas('transactions', [
            'id' => $transaction->id,
            'user_id' => $cashier->id,
            'total_amount' => 25_000,
            'paid_amount' => 30_000,
            'change_amount' => 5_000,
        ]);
        $this->assertDatabaseCount('transaction_items', 1);
        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $transaction->id,
            'product_id' => null,
            'package_id' => $package->id,
            'quantity' => 2,
            'unit_price' => 12_500,
            'subtotal' => 25_000,
            'is_package' => true,
        ]);
        $this->assertDatabaseHas('products', ['id' => $tea->id, 'stock_quantity' => 6]);
        $this->assertDatabaseHas('products', ['id' => $biscuits->id, 'stock_quantity' => 5]);
    }

    private function createProduct(Category $category, string $name, int $price, int $stock): Product
    {
        return $category->products()->create([
            'name' => $name,
            'unit_price' => $price,
            'stock_quantity' => $stock,
        ]);
    }
}
