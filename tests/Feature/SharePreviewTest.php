<?php

namespace Tests\Feature;

use Tests\TestCase;

class SharePreviewTest extends TestCase
{
    public function test_login_exposes_a_public_whatsapp_preview_image(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('<meta property="og:title" content="Klinik Sakura Indramayu">', false)
            ->assertSee('<meta property="og:image" content="http://localhost/whatsapp-preview.png">', false)
            ->assertDontSee('name="robots"', false);

        $image = getimagesize(public_path('whatsapp-preview.png'));

        $this->assertSame(1200, $image[0]);
        $this->assertSame(630, $image[1]);
        $this->assertSame('image/png', $image['mime']);
    }
}
