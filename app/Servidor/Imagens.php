<?php

namespace App\Servidor;

use App\Models\Imagem;
use App\Models\Projeto;

/** Imagens enviadas pelo agente: o arquivo fica em imagens/<ikey>[.m].<ext> e os dados na tabela imagens. Formato conferido pelo conteúdo. */
final class Imagens
{
    public const LIMITE = 15 * 1024 * 1024;

    public static function tipo(string $b): ?array
    {
        return match (true) {
            str_starts_with($b, "\xFF\xD8\xFF") => ['ext' => 'jpg', 'tipo' => 'image/jpeg'],
            str_starts_with($b, "\x89PNG\r\n\x1A\n") => ['ext' => 'png', 'tipo' => 'image/png'],
            substr($b, 0, 4) === 'RIFF' && substr($b, 8, 4) === 'WEBP' => ['ext' => 'webp', 'tipo' => 'image/webp'],
            str_starts_with($b, 'GIF8') => ['ext' => 'gif', 'tipo' => 'image/gif'],
            str_starts_with($b, "\0\0\1\0") => ['ext' => 'ico', 'tipo' => 'image/x-icon'],
            (bool) preg_match('/^\s*(<\?xml[^>]*>\s*)?(<!--[\s\S]*?-->\s*)*(<!DOCTYPE[^>]*>\s*)?<svg[\s>]/i', substr($b, 0, 2048)) => ['ext' => 'svg', 'tipo' => 'image/svg+xml'],
            default => null,
        };
    }

    private static function chave(string $ikey, string $versao): string
    {
        if (! preg_match('/^[a-z0-9_-]+(\.\d+){3}$/i', $ikey)) {
            throw new \InvalidArgumentException('Campo de imagem inválido.');
        }

        return $versao === 'celular' ? "{$ikey}.m" : $ikey;
    }

    /** @return array<string, array{arquivo: string, nomeOriginal: string, tipo: string, bytes: int, em: string}> por ikey (".m" no fim = celular) */
    public static function lista(Projeto $p): array
    {
        return $p->imagens()->get()->mapWithKeys(fn (Imagem $i) => [($i->versao === 'celular' ? "{$i->ikey}.m" : $i->ikey) => [
            'arquivo' => $i->arquivo, 'nomeOriginal' => $i->nome_original, 'tipo' => $i->tipo, 'bytes' => $i->bytes, 'em' => $i->updated_at->toISOString(),
        ]])->all();
    }

    public static function salvar(Projeto $p, string $ikey, string $versao, string $nomeOriginal, string $bytes): array
    {
        $k = self::chave($ikey, $versao);
        if ($bytes === '') {
            throw new \InvalidArgumentException('O arquivo está vazio.');
        }
        if (strlen($bytes) > self::LIMITE) {
            throw new \InvalidArgumentException('A imagem passa de 15 MB. Reduza o tamanho e envie de novo.');
        }
        $t = self::tipo($bytes) ?? throw new \InvalidArgumentException('Formato não aceito. Envie JPG, PNG, WebP, SVG, GIF ou ICO.');
        $dir = "{$p->dir}/imagens";
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $anterior = $p->imagens()->where(['ikey' => $ikey, 'versao' => $versao])->value('arquivo');
        if ($anterior) {
            @unlink("{$dir}/{$anterior}");
        }
        $arquivo = "{$k}.{$t['ext']}";
        file_put_contents("{$dir}/{$arquivo}", $bytes);
        Imagem::updateOrCreate(['projeto_id' => $p->id, 'ikey' => $ikey, 'versao' => $versao], [
            'arquivo' => $arquivo, 'nome_original' => mb_substr($nomeOriginal, 0, 200), 'tipo' => $t['tipo'], 'bytes' => strlen($bytes),
        ]);

        return self::lista($p)[$k];
    }

    public static function remover(Projeto $p, string $ikey, string $versao): void
    {
        self::chave($ikey, $versao);
        $img = $p->imagens()->where(['ikey' => $ikey, 'versao' => $versao])->first();
        if (! $img) {
            return;
        }
        @unlink("{$p->dir}/imagens/{$img->arquivo}");
        $img->delete();
    }

    public static function arquivo(Projeto $p, string $nome): ?array
    {
        $tipo = $p->imagens()->where('arquivo', $nome)->value('tipo');

        return $tipo && is_file("{$p->dir}/imagens/{$nome}") ? ['caminho' => "{$p->dir}/imagens/{$nome}", 'tipo' => $tipo] : null;
    }

    public static function nomeNoZip(string $k, array $img, callable $nomeDoCampo): string
    {
        $celular = str_ends_with($k, '.m');
        $ikey = $celular ? substr($k, 0, -2) : $k;

        return preg_replace('/[\\\\\/:*?"<>|]+/', '-', "{$ikey} - ".$nomeDoCampo($ikey).($celular ? ' (celular)' : '')).'.'.pathinfo($img['arquivo'], PATHINFO_EXTENSION);
    }

    /** Por ikey: ['desktop' => nome no zip, 'celular' => nome no zip]. */
    public static function nomesNoZip(Projeto $p, callable $nomeDoCampo): array
    {
        $out = [];
        foreach (self::lista($p) as $k => $img) {
            $celular = str_ends_with($k, '.m');
            $out[$celular ? substr($k, 0, -2) : $k][$celular ? 'celular' : 'desktop'] = self::nomeNoZip($k, $img, $nomeDoCampo);
        }

        return $out;
    }

    /** @param callable(string):string $nomeDoCampo */
    public static function zip(Projeto $p, callable $nomeDoCampo): ?string
    {
        $lista = self::lista($p);
        if (! $lista) {
            return null;
        }
        $tmp = tempnam(sys_get_temp_dir(), 'img');
        $zip = new \ZipArchive;
        $zip->open($tmp, \ZipArchive::OVERWRITE);
        foreach ($lista as $k => $img) {
            $caminho = "{$p->dir}/imagens/{$img['arquivo']}";
            if (! is_file($caminho)) {
                continue;
            }
            $zip->addFile($caminho, self::nomeNoZip($k, $img, $nomeDoCampo));
        }
        $zip->close();
        $bytes = file_get_contents($tmp);
        @unlink($tmp);

        return $bytes;
    }
}
