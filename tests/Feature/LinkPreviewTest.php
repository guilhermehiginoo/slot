<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class LinkPreviewTest extends TestCase
{
    use RefreshDatabase;

    #[TestDox('O HTML da página tem as meta tags Open Graph do Slot')]
    public function test_page_has_open_graph_tags(): void
    {
        config(['app.name' => 'Slot']);

        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('<meta property="og:title" content="Slot', false)
            ->assertSee('<meta property="og:description"', false)
            ->assertSee('<meta property="og:image" content="' . asset('og-image.png') . '"', false)
            ->assertSee('<meta name="description"', false);
    }

    #[TestDox('A imagem de preview existe com 1200×630 e menos de 300 KB')]
    public function test_preview_image_has_the_size_whatsapp_expects(): void
    {
        $path = public_path('og-image.png');

        $this->assertFileExists($path);
        $this->assertSame([1200, 630], array_slice(getimagesize($path), 0, 2));
        $this->assertLessThan(300 * 1024, filesize($path));
    }
}
