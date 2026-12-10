<?php

namespace Tests\Motor;

use App\Motor\Classificar\Classificar;
use App\Motor\IA\Falso;
use App\Motor\Mapa\Chaves;
use App\Motor\Perguntas\Perguntas;
use Tests\TestCase;

class RespostasDaIATest extends TestCase
{
    private static function campos(): array
    {
        return Chaves::listarCampos(['pages' => [
            ['id' => 'home', 'nome' => 'Início', 'secoes' => [
                ['nome' => 'Banner', 'campos' => [
                    ['k' => 'T', 'n' => 'Título', 'q' => '1', 'min' => 10, 'max' => 60, 'ex' => 'Sua empresa. Novas possibilidades.'],
                    ['k' => 'T', 'n' => 'Texto de apoio', 'q' => '1', 'min' => 20, 'max' => 160, 'ex' => 'Um texto de exemplo'],
                ]],
                ['nome' => 'Números', 'campos' => [['k' => 'T', 'n' => 'Destaque (número ou palavra)', 'q' => '3', 'min' => 2, 'max' => 10, 'ex' => '+55 anos']]],
            ]],
        ]]);
    }

    public function test_classificacao_aceita_acento_e_corrige_titulo_marcado_como_fato(): void
    {
        $ia = new Falso(['classificar' => [['campos' => [
            ['fkey' => 'home.1.1', 'classificacao' => 'fato'],
            ['fkey' => 'home.1.2', 'classificacao' => 'Redação'],
            ['fkey' => 'home.2.1', 'classificacao' => 'redacao'],
        ]]]]);
        $r = array_column(Classificar::comIA(self::campos(), $ia)['campos'], 'classificacao', 'fkey');
        $this->assertSame(['home.1.1' => 'redacao', 'home.1.2' => 'redacao', 'home.2.1' => 'redacao'], $r);
    }

    public function test_sem_resposta_da_ia_o_nome_do_campo_decide(): void
    {
        $ia = new Falso(['classificar' => [['campos' => []]]]);
        $r = array_column(Classificar::comIA(self::campos(), $ia)['campos'], 'classificacao', 'fkey');
        $this->assertSame(['home.1.1' => 'redacao', 'home.1.2' => 'redacao', 'home.2.1' => 'fato'], $r);
    }

    public function test_perguntas_casam_pelo_nome_da_pagina(): void
    {
        $campos = array_map(fn ($c) => $c + ['classificacao' => $c['campo']['n'] === 'Título' ? 'redacao' : 'fato', 'destinoFato' => false], self::campos());
        $ia = new Falso(['perguntas' => [['paginas' => [[
            'paginaId' => 'Início', 'contexto' => [['texto' => 'O que a empresa quer destacar?', 'respondidaPeloPerfil' => false]],
            'grupos' => [['grupoId' => 'grupo home.1', 'texto' => 'Qual o texto de apoio?'], ['grupoId' => 'home.2', 'texto' => 'Quais números quer destacar?']],
        ]]]]]);
        $textos = array_column(Perguntas::gerar($campos, ['nome' => 'X', 'ramo' => 'Escolas', 'regiao' => 'Aracaju', 'sobre' => '', 'oQueFaz' => '', 'publico' => '', 'diferencial' => '', 'tom' => '', 'objetivo' => ''], $ia)['perguntas'], 'texto');
        $this->assertSame(['Qual o texto de apoio?', 'Quais números quer destacar?', 'O que a empresa quer destacar?'], $textos);
    }
}
