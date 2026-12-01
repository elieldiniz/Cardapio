<?php

use Illuminate\Support\Facades\Route;

/**
 * Error pages are ours: friendly Portuguese text, no framework or server details.
 */
it('shows the custom 404 without any technical detail', function () {
    $this->get('/sites/default/settings.php.swp')
        ->assertNotFound()
        ->assertSee('Página não encontrada')
        ->assertSee('Voltar ao início')
        ->assertDontSee('nginx', false)
        ->assertDontSee('Laravel', false);
});

it('shows the custom 403 and hides the exception message', function () {
    Route::get('/_teste-403', fn () => abort(403, 'segredo interno'));

    $this->get('/_teste-403')
        ->assertForbidden()
        ->assertSee('Acesso não permitido')
        ->assertDontSee('segredo interno');
});

it('shows the custom 500 and hides the exception message', function () {
    config(['app.debug' => false]);
    Route::get('/_teste-500', fn () => throw new RuntimeException('senha=abc123 no banco'));

    $this->get('/_teste-500')
        ->assertStatus(500)
        ->assertSee('Algo deu errado')
        ->assertDontSee('abc123');
});

it('keeps JSON for API requests', function () {
    $this->getJson('/api/nao-existe')->assertNotFound()->assertJsonStructure(['message']);
});
