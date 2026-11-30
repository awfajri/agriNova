<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\EduwisataPackage;
use App\Models\Product;
use App\Models\TrainingClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCatalogDeletionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_admin_can_delete_product_instead_of_deactivating_it(): void
    {
        $product = Product::query()->create([
            'category_id' => Category::query()->create([
                'name' => 'Buah',
                'slug' => 'buah',
            ])->id,
            'name' => 'Melon Test',
            'slug' => 'melon-test',
            'price' => 10000,
            'stock' => 5,
            'min_order_quantity' => 1,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.products.destroy', $product));

        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_admin_can_delete_eduwisata_package(): void
    {
        $package = EduwisataPackage::query()->create([
            'slug' => 'paket-test',
            'title' => 'Paket Test',
            'short_title' => 'Test',
            'tag' => 'Sekolah',
            'price' => 50000,
            'quota' => '20 peserta',
            'image' => 'images/test.webp',
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.eduwisata-packages.destroy', $package));

        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('eduwisata_packages', ['id' => $package->id]);
    }

    public function test_updating_eduwisata_package_keeps_it_active_without_checkbox(): void
    {
        $package = EduwisataPackage::query()->create([
            'slug' => 'paket-aktif',
            'title' => 'Paket Aktif',
            'short_title' => 'Aktif',
            'tag' => 'Sekolah',
            'price' => 50000,
            'quota' => '20 peserta',
            'image' => 'images/test.webp',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin())
            ->put(route('admin.eduwisata-packages.update', $package), [
                'title' => 'Paket Aktif',
                'short_title' => 'Aktif',
                'tag' => 'Sekolah',
                'price' => 60000,
                'quota' => '20 peserta',
            ]);

        $this->assertDatabaseHas('eduwisata_packages', [
            'id' => $package->id,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_delete_training_class(): void
    {
        $training = TrainingClass::query()->create([
            'slug' => 'training-test',
            'category' => 'Budidaya',
            'title' => 'Training Test',
            'price' => 50000,
            'duration' => '1 hari',
            'schedule' => 'Sabtu',
            'capacity' => 20,
            'status' => 'Tersedia',
            'is_available' => true,
        ]);

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.trainings.destroy', $training));

        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('training_classes', ['id' => $training->id]);
    }

    public function test_updating_training_class_keeps_it_available_without_checkbox(): void
    {
        $training = TrainingClass::query()->create([
            'slug' => 'training-aktif',
            'category' => 'Budidaya',
            'title' => 'Training Aktif',
            'price' => 50000,
            'duration' => '1 hari',
            'schedule' => 'Sabtu',
            'capacity' => 20,
            'status' => 'Tersedia',
            'is_available' => true,
        ]);

        $this->actingAs($this->admin())
            ->put(route('admin.trainings.update', $training), [
                'title' => 'Training Aktif',
                'category' => 'Budidaya',
                'price' => 60000,
                'duration' => '1 hari',
                'schedule' => 'Sabtu',
                'capacity' => 20,
                'status' => 'Tersedia',
            ]);

        $this->assertDatabaseHas('training_classes', [
            'id' => $training->id,
            'is_available' => true,
        ]);
    }

    public function test_admin_can_delete_category_and_its_products(): void
    {
        $category = Category::query()->create([
            'name' => 'Kategori Test',
            'slug' => 'kategori-test',
        ]);
        $product = Product::query()->create([
            'category_id' => $category->id,
            'name' => 'Produk Test',
            'slug' => 'produk-test',
            'price' => 10000,
            'stock' => 5,
            'min_order_quantity' => 1,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin())
            ->delete(route('admin.categories.destroy', $category));

        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }
}
