<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_missing_page_uses_custom_404_view(): void
    {
        $this->get('/halaman-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman tidak ditemukan')
            ->assertSee('/errors.css', false);
    }

    public function test_server_error_uses_custom_500_view_without_exposing_exception(): void
    {
        config(['app.debug' => false]);

        Route::get('/uji-error-500', function () {
            throw new \RuntimeException('detail internal yang rahasia');
        });

        $this->get('/uji-error-500')
            ->assertInternalServerError()
            ->assertSee('Terjadi kesalahan sistem')
            ->assertDontSee('detail internal yang rahasia');
    }

    public function test_other_http_errors_use_generic_fallback(): void
    {
        Route::get('/uji-error-418', fn () => abort(418));

        $this->get('/uji-error-418')
            ->assertStatus(418)
            ->assertSee('Permintaan tidak dapat diproses');
    }
}
