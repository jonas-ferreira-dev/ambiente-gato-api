<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CreateProductTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_physical_product_with_image_and_affiliate_link(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin',
        ]);

        Sanctum::actingAs($admin);

        $response = $this->withHeaders([
            'Accept' => 'application/json',
        ])->post('/api/v1/admin/products', [
            'name' => 'Ração Premium',
            'slug' => 'racao-premium',
            'description' => 'Produto físico para gatos.',
            'type' => 'physical',
            'price' => 99.90,
            'sale_price' => 79.90,
            'affiliate_url' => 'https://example.com/produto-afiliado',
            'is_active' => true,
            'image' => $this->fakeImage('produto.png'),
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('product.name', 'Ração Premium')
            ->assertJsonPath('product.type', 'physical');

        $this->assertDatabaseHas('products', [
            'name' => 'Ração Premium',
            'slug' => 'racao-premium',
            'type' => 'physical',
        ]);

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