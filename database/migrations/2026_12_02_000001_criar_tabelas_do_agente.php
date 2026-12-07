<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projetos', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 120)->unique();
            $t->string('nome');
            $t->string('etapa', 20)->default('empresa');
            $t->string('origem_arquivo')->nullable();
            $t->char('origem_hash', 64)->nullable()->index();
            $t->json('mapa');
            $t->char('convite_hash', 64)->nullable();
            $t->timestamp('convite_criado_em')->nullable();
            $t->timestamp('enviado_em')->nullable();
            $t->boolean('envio_visto')->default(false);
            $t->text('chave_ia')->nullable();
            $t->string('perguntas_estado', 20)->nullable();
            $t->text('perguntas_erro')->nullable();
            $t->timestamp('perguntas_desde')->nullable();
            $t->timestamps();
        });

        Schema::create('perfis', function (Blueprint $t) {
            $t->foreignId('projeto_id')->primary()->constrained('projetos')->cascadeOnDelete();
            $t->string('nome');
            $t->string('ramo', 60);
            $t->string('regiao');
            $t->text('sobre');
            $t->text('o_que_faz');
            $t->text('publico');
            $t->text('diferencial');
            $t->string('tom', 60);
            $t->string('objetivo');
            $t->text('resumo')->nullable();
            $t->char('resumo_hash', 64)->nullable();
            $t->timestamps();
        });

        Schema::create('classificacoes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $t->string('fkey', 60);
            $t->string('classificacao', 20);
            $t->string('sugerido', 20);
            $t->string('origem', 20);
            $t->unique(['projeto_id', 'fkey']);
        });

        Schema::create('perguntas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $t->unsignedSmallInteger('ordem');
            $t->string('codigo', 60);
            $t->unsignedTinyInteger('camada');
            $t->string('pagina_id', 60);
            $t->json('fkeys');
            $t->text('texto');
            $t->boolean('pede_quantidade')->default(false);
            $t->boolean('fora_do_limite')->default(false);
            $t->unique(['projeto_id', 'codigo']);
        });

        Schema::create('respostas', function (Blueprint $t) {
            $t->foreignId('projeto_id')->primary()->constrained('projetos')->cascadeOnDelete();
            $t->json('contexto');
            $t->json('fatos');
            $t->json('quantidades');
            $t->json('enviar_depois');
            $t->json('paginas_puladas');
            $t->timestamps();
        });

        Schema::create('geracoes', function (Blueprint $t) {
            $t->foreignId('projeto_id')->primary()->constrained('projetos')->cascadeOnDelete();
            $t->string('estado', 20)->default('parado');
            $t->string('modelo')->nullable();
            $t->text('mensagem')->nullable();
            $t->string('secao', 60)->nullable();
            $t->timestamp('inicio')->nullable();
            $t->timestamp('batimento')->nullable();
            $t->timestamp('fim')->nullable();
        });

        Schema::create('secoes_geradas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $t->string('modelo');
            $t->string('secao_id', 60);
            $t->string('status', 10);
            $t->text('erro')->nullable();
            $t->json('campos');
            $t->json('sugestoes_imagem');
            $t->json('uso');
            $t->char('hash_entrada', 64);
            $t->timestamps();
            $t->unique(['projeto_id', 'modelo', 'secao_id']);
        });

        Schema::create('edicoes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $t->string('ikey', 60);
            $t->text('texto');
            $t->text('destino')->nullable();
            $t->string('origem', 10);
            $t->text('porque')->nullable();
            $t->json('situacao');
            $t->json('alertas');
            $t->timestamps();
            $t->unique(['projeto_id', 'ikey']);
        });

        Schema::create('aprovacoes', function (Blueprint $t) {
            $t->id();
            $t->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $t->string('secao_id', 60);
            $t->timestamps();
            $t->unique(['projeto_id', 'secao_id']);
        });

        Schema::create('imagens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $t->string('ikey', 60);
            $t->string('versao', 10);
            $t->string('arquivo');
            $t->string('nome_original', 200);
            $t->string('tipo', 40);
            $t->unsignedInteger('bytes');
            $t->timestamps();
            $t->unique(['projeto_id', 'ikey', 'versao']);
        });

        Schema::create('versoes_campo', function (Blueprint $t) {
            $t->id();
            $t->foreignId('projeto_id')->constrained('projetos')->cascadeOnDelete();
            $t->string('ikey');
            $t->unsignedInteger('usadas')->default(0);
            $t->unsignedInteger('liberadas')->default(0);
            $t->timestamps();
            $t->unique(['projeto_id', 'ikey']);
        });

        Schema::create('consumo_ia', function (Blueprint $t) {
            $t->id();
            $t->foreignId('projeto_id')->nullable()->constrained('projetos')->nullOnDelete();
            $t->string('projeto_nome')->nullable();
            $t->string('origem', 10)->default('equipe');
            $t->string('chave', 10)->default('alfama');
            $t->string('provedor', 40);
            $t->string('modelo', 120);
            $t->string('tipo', 40);
            $t->unsignedInteger('entrada')->default(0);
            $t->unsignedInteger('saida')->default(0);
            $t->unsignedInteger('cache_leitura')->default(0);
            $t->unsignedInteger('cache_escrita')->default(0);
            $t->decimal('custo_usd', 12, 6)->default(0);
            $t->unsignedInteger('ms')->default(0);
            $t->timestamp('criado_em')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        foreach (['consumo_ia', 'versoes_campo', 'imagens', 'aprovacoes', 'edicoes', 'secoes_geradas', 'geracoes', 'respostas', 'perguntas', 'classificacoes', 'perfis', 'projetos'] as $tabela) {
            Schema::dropIfExists($tabela);
        }
    }
};
