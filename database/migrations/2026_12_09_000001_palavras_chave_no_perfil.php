<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('perfis', function (Blueprint $t) {
            $t->json('palavras_chave')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('perfis', function (Blueprint $t) {
            $t->dropColumn('palavras_chave');
        });
    }
};
