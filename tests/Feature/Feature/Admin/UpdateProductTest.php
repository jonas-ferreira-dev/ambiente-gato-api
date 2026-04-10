<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UpdateProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_digital_product_and_replace_image(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Sanctum::actingAs($admin);

        Storage::disk('public')->put('products/old.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO8B9pQAAAAASUVORK5CYII='
        ));

        $product = Product::factory()->create([
            'type' => 'digital',
            'image_path' => 'products/old.png',
        ]);

        $response = $this->withHeaders([
            'Accept' => 'application/json',
        ])->post("/api/v1/admin/products/{$product->id}", [
            '_method' => 'PUT',
            'name' => 'E-book Gato Feliz',
            'type' => 'digital',
            'price' => 49.90,
            'sale_price' => 29.90,
            'affiliate_url' => 'https://example.com/ebook-afiliado',
            'image' => $this->fakeImage('novo.png'),
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('product.name', 'E-book Gato Feliz')
            ->assertJsonPath('product.type', 'digital');

        Storage::disk('public')->assertMissing('products/old.png');
        Storage::disk('public')->assertExists($response->json('product.image_path'));
    }

    private function fakeImage(string $filename = 'imagem.png'): UploadedFile
    {
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO8B9pQAAAAASUVORK5CYII='
        );

        return UploadedFile::fake()->createWithContent($filename, $png);
    }
}