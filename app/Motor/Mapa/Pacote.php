<?php

namespace App\Motor\Mapa;

use App\Motor\Json;

/** Lê o pacote-cliente.zip (schema.json + shots/*.jpg) com as mesmas validações do export-schema.js da skill. */
final class Pacote
{
    public const TIPOS = ['T', 'B', 'L', 'I', 'C', 'A'];

    /** @return array{schema: array, capturas: array<string, string>, avisos: string[]} */
    public static function ler(string $caminhoZip): array
    {
        $zip = new \ZipArchive;
        if ($zip->open($caminhoZip) !== true) {
            throw new ErroPacote(["não foi possível abrir o arquivo como .zip: {$caminhoZip}"]);
        }
        try {
            return self::lerAberto($zip);
        } finally {
            $zip->close();
        }
    }

    private static function lerAberto(\ZipArchive $zip): array
    {
        $bruto = $zip->getFromName('schema.json');
        if ($bruto === false) {
            throw new ErroPacote(['o pacote não tem schema.json']);
        }
        try {
            $schema = Json::ler($bruto);
        } catch (\JsonException) {
            throw new ErroPacote(['schema.json não é um JSON válido']);
        }
        if (! is_array($schema) || ! isset($schema['pages']) || ! is_array($schema['pages'])) {
            throw new ErroPacote(['schema.json sem a lista de páginas (pages)']);
        }

        $problemas = [];
        $ids = [];
        foreach ($schema['pages'] as $p) {
            $id = $p['id'] ?? '';
            if (! preg_match('/^[a-z0-9_-]+$/', (string) $id)) {
                $problemas[] = "id de página inválido: \"{$id}\" (use a-z, 0-9, - e _)";
            }
            if (isset($ids[$id])) {
                $problemas[] = "id repetido: {$id}";
            }
            $ids[$id] = true;
            if (isset($p['img']) && ! preg_match('/^[A-Za-z0-9._-]+$/', $p['img'])) {
                $problemas[] = "img inválido em {$id}: {$p['img']}";
            }
            if (! isset($p['secoes']) || ! is_array($p['secoes'])) {
                $problemas[] = "página {$id} sem seções";

                continue;
            }
            foreach ($p['secoes'] as $si => $s) {
                foreach ($s['campos'] ?? [] as $fi => $f) {
                    if (! in_array($f['k'] ?? null, self::TIPOS, true)) {
                        $problemas[] = "{$id} seção ".($si + 1).' campo '.($fi + 1).': tipo "'.($f['k'] ?? '').'" desconhecido';
                    }
                }
            }
        }
        if ($problemas) {
            throw new ErroPacote($problemas);
        }

        $avisos = [];
        $capturas = [];
        foreach ($schema['pages'] as &$p) {
            foreach ($p['secoes'] as &$s) {
                $s['campos'] ??= [];
            }
            unset($s);
            $nome = $p['img'] ?? $p['id'];
            $arq = $zip->getFromName("shots/{$nome}.jpg");
            if ($arq === false) {
                $arq = $zip->getFromName("shots/{$nome}.png");
            }
            if ($arq !== false) {
                $capturas[$nome] = $arq;
            } else {
                $avisos[] = "captura ausente para a página {$p['id']} (shots/{$nome}.jpg)";
            }
            foreach ($p['secoes'] as $si => $s) {
                foreach ($s['campos'] as $fi => $f) {
                    if (! Chaves::limiteValido($f)) {
                        $avisos[] = "limite inválido em {$p['id']}.".($si + 1).'.'.($fi + 1)." ({$f['n']}): mín ".($f['min'] ?? '').', máx '.($f['max'] ?? '');
                    }
                }
            }
        }
        unset($p);

        return ['schema' => $schema, 'capturas' => $capturas, 'avisos' => $avisos];
    }
}
