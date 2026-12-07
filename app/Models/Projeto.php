<?php

namespace App\Models;

use App\Motor\Mapa\Pacote;
use App\Motor\Validar\Texto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Cliente do agente: um mapa de conteúdo importado e tudo o que foi feito com ele.
 * Os arquivos (pacote.zip, prints do layout e imagens enviadas) ficam em storage/app/projetos/<slug>/.
 */
class Projeto extends Model
{
    public const ETAPAS = ['empresa', 'perguntas', 'textos'];

    protected $table = 'projetos';

    protected $guarded = [];

    protected $hidden = ['chave_ia'];

    protected function casts(): array
    {
        return ['mapa' => 'array', 'convite_criado_em' => 'datetime', 'enviado_em' => 'datetime', 'envio_visto' => 'boolean', 'chave_ia' => 'encrypted', 'perguntas_desde' => 'datetime'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public static function slugDe(string $nome): string
    {
        $s = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(Texto::semAcento($nome))), '-');

        return $s !== '' ? $s : 'projeto';
    }

    public static function pastaRaiz(): string
    {
        return config('agente.projetos');
    }

    public function getDirAttribute(): string
    {
        return self::pastaRaiz().'/'.$this->slug;
    }

    public static function criar(string $nome, string $zip, ?array $origem = null): self
    {
        $tmp = tempnam(sys_get_temp_dir(), 'pacote');
        file_put_contents($tmp, $zip);
        try {
            $pacote = Pacote::ler($tmp);
        } finally {
            @unlink($tmp);
        }
        $base = self::slugDe($nome);
        $slug = $base;
        for ($n = 2; self::where('slug', $slug)->exists() || is_dir(self::pastaRaiz()."/{$slug}"); $n++) {
            $slug = "{$base}-{$n}";
        }

        return DB::transaction(function () use ($nome, $slug, $zip, $pacote, $origem) {
            $p = self::create([
                'slug' => $slug, 'nome' => trim($nome) ?: $slug, 'etapa' => 'empresa', 'mapa' => $pacote['schema'],
                'origem_arquivo' => $origem['arquivo'] ?? null, 'origem_hash' => $origem['hash'] ?? null,
            ]);
            try {
                File::ensureDirectoryExists("{$p->dir}/capturas");
                file_put_contents("{$p->dir}/pacote.zip", $zip);
                foreach ($pacote['capturas'] as $img => $bytes) {
                    file_put_contents("{$p->dir}/capturas/{$img}.jpg", $bytes);
                }
            } catch (\Throwable $e) {
                File::deleteDirectory($p->dir);
                throw $e;
            }

            return $p;
        });
    }

    public static function abrir(string $slug): ?self
    {
        return preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) ? self::where('slug', $slug)->first() : null;
    }

    /** @return self[] mais recentes primeiro */
    public static function listar(): array
    {
        return self::orderByDesc('created_at')->orderByDesc('id')->get()->all();
    }

    public function schema(): array
    {
        return $this->mapa;
    }

    public function definirEtapa(string $etapa): void
    {
        $this->update(['etapa' => $etapa]);
    }

    public function caminhoCaptura(string $img): ?string
    {
        if (! preg_match('/^[A-Za-z0-9._-]+$/', $img)) {
            return null;
        }
        $arq = "{$this->dir}/capturas/{$img}.jpg";

        return is_file($arq) ? $arq : null;
    }

    protected static function booted(): void
    {
        static::deleted(fn (self $p) => File::deleteDirectory($p->dir));
    }

    public function perfil(): HasOne
    {
        return $this->hasOne(Perfil::class);
    }

    public function resposta(): HasOne
    {
        return $this->hasOne(Resposta::class);
    }

    public function geracao(): HasOne
    {
        return $this->hasOne(Geracao::class);
    }

    public function classificacoes(): HasMany
    {
        return $this->hasMany(Classificacao::class);
    }

    public function perguntas(): HasMany
    {
        return $this->hasMany(Pergunta::class)->orderBy('ordem');
    }

    public function secoesGeradas(): HasMany
    {
        return $this->hasMany(SecaoGerada::class);
    }

    public function edicoes(): HasMany
    {
        return $this->hasMany(Edicao::class);
    }

    public function aprovacoes(): HasMany
    {
        return $this->hasMany(Aprovacao::class);
    }

    public function imagens(): HasMany
    {
        return $this->hasMany(Imagem::class);
    }
}
