<?php

namespace App\Motor\Exportar;

use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

/**
 * Word com todos os textos: uma parte por página, uma tabela Campo | Texto | Situação por seção,
 * e no fim de cada página as sugestões de imagem e os itens a enviar depois.
 */
final class Docx
{
    /** @param array $arquivos por ikey, o nome das imagens enviadas no zip ['desktop' => ..., 'celular' => ...] */
    public static function gerar(array $schema, array $campos, array $resultados, array $arquivos = []): string
    {
        $porFkey = array_column($campos, null, 'fkey');
        $porSecao = array_column($resultados, null, 'secaoId');
        $w = new PhpWord;
        $w->addTitleStyle(0, ['size' => 22, 'bold' => true]);
        $w->addTitleStyle(1, ['size' => 16, 'bold' => true]);
        $w->addTitleStyle(2, ['size' => 13, 'bold' => true]);
        $w->addTitleStyle(3, ['size' => 11, 'bold' => true]);
        $doc = $w->addSection();
        $doc->addTitle('Conteúdo do site — '.($schema['site'] ?? ''), 0);

        foreach ($schema['pages'] as $pagina) {
            $secoes = [];
            foreach ($pagina['secoes'] as $i => $s) {
                $r = $porSecao[$pagina['id'].'.'.($i + 1)] ?? null;
                if ($r && $r['campos']) {
                    $secoes[] = [$s, $r];
                }
            }
            if (! $secoes) {
                continue;
            }
            $doc->addTitle($pagina['nome'], 1);
            $sugestoes = [];
            $pendentes = [];
            foreach ($secoes as [$s, $r]) {
                $doc->addTitle($s['nome'], 2);
                $t = $doc->addTable(['borderSize' => 4, 'borderColor' => 'BBBBBB', 'cellMargin' => 60, 'width' => 100 * 50, 'unit' => 'pct']);
                $t->addRow(null, ['tblHeader' => true]);
                foreach (['Campo', 'Texto', 'Situação'] as $h) {
                    $t->addCell()->addText($h, ['bold' => true]);
                }
                foreach ($r['campos'] as $c) {
                    $item = (int) substr(strrchr($c['ikey'], '.'), 1);
                    $nome = ($porFkey[$c['fkey']]['campo']['n'] ?? $c['fkey']).($item > 1 ? " ({$item})" : '');
                    $texto = implode(' ', array_filter([(string) ($c['texto'] ?? ''), ! empty($c['destino']) ? "→ {$c['destino']}" : '']));
                    $situacao = Exportar::textoSituacao($c['situacao']);
                    if ($arq = $arquivos[$c['ikey']] ?? null) {
                        $texto = 'Imagem enviada: '.implode(' · ', array_filter([$arq['desktop'] ?? null, isset($arq['celular']) ? "celular: {$arq['celular']}" : null]));
                        $situacao = 'ok';
                    }
                    $t->addRow();
                    $t->addCell()->addText(htmlspecialchars($nome));
                    $t->addCell()->addText(htmlspecialchars($texto));
                    $t->addCell()->addText(htmlspecialchars($situacao));
                    if ($c['situacao']['tipo'] === 'depois') {
                        $pendentes[] = "{$s['nome']}: {$nome}";
                    }
                }
                foreach ($r['sugestoesImagem'] as $sg) {
                    $fk = implode('.', array_slice(explode('.', $sg['ikey']), 0, 3));
                    $sugestoes[] = "{$s['nome']} — ".($porFkey[$fk]['campo']['n'] ?? $sg['ikey']).": {$sg['sugestao']}";
                }
            }
            foreach (['Sugestões de imagem' => $sugestoes, 'Para enviar depois' => $pendentes] as $titulo => $lista) {
                if (! $lista) {
                    continue;
                }
                $doc->addTitle($titulo, 3);
                foreach ($lista as $l) {
                    $doc->addListItem(htmlspecialchars($l));
                }
            }
        }
        $tmp = tempnam(sys_get_temp_dir(), 'docx');
        IOFactory::createWriter($w, 'Word2007')->save($tmp);
        $bytes = file_get_contents($tmp);
        @unlink($tmp);

        return $bytes;
    }
}
