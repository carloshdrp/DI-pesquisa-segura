<?php

use App\Models\Bookmark;
use App\Models\GrupoBookmark;
use App\Models\LinkCompartilhamento;
use App\Models\Usuario;

test('as telas publicas abrem para visitantes', function (string $rota) {
    $this->get(route($rota))->assertOk();
})->with(['home', 'resultados']);

test('a tela de resultados carrega o termo e as rotas da API usadas pelo navegador', function () {
    $this->get(route('resultados', ['q' => 'redes neurais']))
        ->assertOk()
        ->assertSee('Resultados para “redes neurais”', false)
        ->assertSee(route('busca.index', absolute: false), false);
});

test('visitantes sao enviados ao login nas telas da area logada', function (string $rota) {
    $this->get(route($rota))->assertRedirect(route('login'));
})->with(['dashboard', 'favoritos', 'historico.pagina']);

test('usuarios autenticados abrem as telas da area logada', function (string $rota) {
    $this->actingAs(Usuario::factory()->create())->get(route($rota))->assertOk();
})->with(['dashboard', 'favoritos', 'historico.pagina']);

test('o painel mostra quantas buscas ainda restam hoje', function () {
    $usuario = Usuario::factory()->create(['nr_limite_busca_dia' => 50, 'nr_buscas_hoje' => 12]);

    $this->actingAs($usuario)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('38')
        ->assertSee('12 de 50 usadas');
});

test('o painel ignora o contador de um dia que ja passou', function () {
    $usuario = Usuario::factory()->create([
        'nr_limite_busca_dia' => 50,
        'nr_buscas_hoje' => 30,
        'dt_referencia_contador' => today()->subDay(),
    ]);

    $this->actingAs($usuario)->get(route('dashboard'))->assertOk()->assertSee('0 de 50 usadas');
});

test('a pagina publica de compartilhamento mostra a credibilidade da fonte e nao e indexada', function () {
    $grupo = GrupoBookmark::factory()->create(['nm_grupo' => 'Leituras']);
    $favorito = Bookmark::factory()->create(['id_usuario' => $grupo->id_usuario, 'id_grupo_bookmark' => $grupo->id_grupo_bookmark]);
    $link = LinkCompartilhamento::factory()->create(['id_bookmark' => null, 'id_grupo_bookmark' => $grupo->id_grupo_bookmark]);

    $this->get(route('compartilhado.show', $link->ds_token))
        ->assertOk()
        ->assertSee('Leituras')
        ->assertSee('/10')
        ->assertSee('noindex', false);

    expect($favorito->paginaIndexada->fonte->nr_credibilidade)->toBeInt();
});
