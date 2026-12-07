<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuracoes', function (Blueprint $t) {
            $t->string('nome', 60)->primary();
            $t->text('valor')->nullable();
            $t->string('alterado_por')->nullable();
            $t->timestamps();
        });

        Schema::create('configuracoes_registro', function (Blueprint $t) {
            $t->id();
            $t->string('descricao');
            $t->string('por')->nullable();
            $t->timestamp('criado_em')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuracoes_registro');
        Schema::dropIfExists('configuracoes');
    }
};
