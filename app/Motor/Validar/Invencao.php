<?php

namespace App\Motor\Validar;

use App\Motor\Json;

/**
 * Anti-invenção: todo número, telefone, e-mail e URL do texto gerado precisa vir do perfil ou dos fatos.
 * Nomes próprios desconhecidos só geram alerta ("conferir nome").
 */
final class Invencao
{
    private const EXTENSO = [
        'zero' => 0, 'um' => 1, 'uma' => 1, 'dois' => 2, 'duas' => 2, 'tres' => 3, 'quatro' => 4, 'cinco' => 5, 'seis' => 6, 'sete' => 7, 'oito' => 8, 'nove' => 9,
        'dez' => 10, 'onze' => 11, 'doze' => 12, 'treze' => 13, 'quatorze' => 14, 'catorze' => 14, 'quinze' => 15, 'dezesseis' => 16, 'dezessete' => 17,
        'dezoito' => 18, 'dezenove' => 19, 'vinte' => 20, 'trinta' => 30, 'quarenta' => 40, 'cinquenta' => 50, 'sessenta' => 60, 'setenta' => 70,
        'oitenta' => 80, 'noventa' => 90, 'cem' => 100, 'cento' => 100, 'duzentos' => 200, 'duzentas' => 200, 'trezentos' => 300, 'trezentas' => 300,
        'quatrocentos' => 400, 'quinhentos' => 500, 'seiscentos' => 600, 'setecentos' => 700, 'oitocentos' => 800, 'novecentos' => 900,
    ];

    private const MULT = ['mil' => 1e3, 'milhao' => 1e6, 'milhoes' => 1e6, 'bilhao' => 1e9, 'bilhoes' => 1e9];

    private const RE_EMAIL = '/[^\s@<>()"\',;]+@[^\s@<>()"\',;]+\.[^\s@<>()"\',;]{2,}/u';

    private const RE_URL = '/https?:\/\/[^\s<>"]+/iu';

    private const RE_TELEFONE = '/\+?\(?\d[\d\s().-]{6,}\d/u';

    private const RE_DIGITOS = '/(\+?)(\d{1,3}(?:\.\d{3})+(?:,\d+)?|\d+(?:,\d+)?)(?:\s*(milh[oõ]es|milh[aã]o|bilh[oõ]es|bilh[aã]o|mil)\b)?/iu';

    private static ?array $permitidos = null;

    private static function permitidos(): array
    {
        return self::$permitidos ??= Json::lerArquivo(config_path('agente/numeros-permitidos.json'), ['expressoes' => []])['expressoes'];
    }

    private static function todos(string $re, string $texto): array
    {
        return preg_match_all($re, $texto, $m) ? $m[0] : [];
    }

    private static function soDigitos(string $s): string
    {
        return preg_replace('/\D/', '', $s);
    }

    private static function limparFim(string $s): string
    {
        return preg_replace('/[.,;:!?)]+$/u', '', $s);
    }

    private static function chaveUrl(string $s): string
    {
        return rtrim(mb_strtolower(self::limparFim($s)), '/');
    }

    private static function tirar(string $texto, string $re): string
    {
        return preg_replace($re, ' ', $texto);
    }

    private static function telefones(string $texto): array
    {
        return array_values(array_filter(array_map('trim', self::todos(self::RE_TELEFONE, $texto)), fn ($s) => strlen(self::soDigitos($s)) >= 8));
    }

    /** @return array<array{original: string, valor: float}> */
    private static function numerosPorDigitos(string $texto): array
    {
        $out = [];
        preg_match_all(self::RE_DIGITOS, $texto, $ms, PREG_SET_ORDER);
        foreach ($ms as $m) {
            $base = (float) str_replace(',', '.', str_replace('.', '', $m[2]));
            $mult = ! empty($m[3]) ? self::MULT[Texto::normalizar($m[3])] : 1;
            $out[] = ['original' => trim(ltrim($m[0], '+')), 'valor' => $base * $mult];
        }

        return $out;
    }

    private static function numerosPorExtenso(string $texto): array
    {
        $toks = array_map(fn ($t) => ['txt' => $t, 'n' => Texto::normalizar($t)], self::todos('/\p{L}+/u', $texto));
        $out = [];
        $total = count($toks);
        for ($i = 0; $i < $total; $i++) {
            if (! array_key_exists($toks[$i]['n'], self::EXTENSO)) {
                continue;
            }
            $soma = self::EXTENSO[$toks[$i]['n']];
            $partes = [$toks[$i]['txt']];
            $j = $i + 1;
            while ($j + 1 < $total && $toks[$j]['n'] === 'e' && array_key_exists($toks[$j + 1]['n'], self::EXTENSO)) {
                $soma += self::EXTENSO[$toks[$j + 1]['n']];
                array_push($partes, $toks[$j]['txt'], $toks[$j + 1]['txt']);
                $j += 2;
            }
            $mult = 1;
            if ($j < $total && array_key_exists($toks[$j]['n'], self::MULT)) {
                $mult = self::MULT[$toks[$j]['n']];
                $partes[] = $toks[$j]['txt'];
                $j++;
            }
            $soArtigo = count($partes) === 1 && in_array($toks[$i]['n'], ['um', 'uma'], true);
            if (! $soArtigo) {
                $out[] = ['original' => implode(' ', $partes), 'valor' => (float) ($soma * $mult)];
            }
            $i = $j - 1;
        }

        return $out;
    }

    private static function semPermitidos(string $texto): string
    {
        foreach (self::permitidos() as $e) {
            $texto = preg_replace('/'.preg_quote($e, '/').'/iu', ' ', $texto);
        }

        return $texto;
    }

    private static function semContatos(string $texto): string
    {
        $t = self::tirar(self::tirar($texto, self::RE_EMAIL), self::RE_URL);

        return preg_replace_callback(self::RE_TELEFONE, fn ($m) => strlen(self::soDigitos($m[0])) >= 8 ? ' ' : $m[0], $t);
    }

    /** @return float[] */
    public static function extrairNumeros(string $texto): array
    {
        $t = self::semContatos($texto);

        return array_map(fn ($x) => $x['valor'], [...self::numerosPorDigitos($t), ...self::numerosPorExtenso(preg_replace('/\d+/', ' ', $t))]);
    }

    private static function nomesProprios(string $texto): array
    {
        $out = [];
        foreach (preg_split('/[.!?]\s+|\n+/u', $texto) as $frase) {
            $ws = self::todos("/\p{L}[\p{L}\p{N}'-]*/u", $frase);
            if (count($ws) > 1 && mb_strtoupper($frase) === $frase) {
                continue;
            }
            $minusculas = array_filter($ws, fn ($w) => mb_strlen($w) >= 3 && mb_substr($w, 0, 1) === mb_strtolower(mb_substr($w, 0, 1)));
            if (count($ws) > 1 && ! $minusculas) {
                continue;
            }
            foreach (array_slice($ws, 1) as $w) {
                $primeira = mb_substr($w, 0, 1);
                if (mb_strlen($w) > 1 && $primeira !== mb_strtolower($primeira)) {
                    $out[] = $w;
                }
            }
        }

        return $out;
    }

    /** @return array{inventados: string[], nomesAConferir: string[]} */
    public static function conferir(string $texto, array $fontes, int $itensNaSecao): array
    {
        $inventados = [];
        $todas = implode("\n", $fontes);

        $emailsFonte = array_flip(array_map([self::class, 'chaveUrl'], self::todos(self::RE_EMAIL, $todas)));
        foreach (self::todos(self::RE_EMAIL, $texto) as $e) {
            if (! isset($emailsFonte[self::chaveUrl($e)])) {
                $inventados[] = self::limparFim($e);
            }
        }

        $urlsFonte = array_flip(array_map([self::class, 'chaveUrl'], self::todos(self::RE_URL, $todas)));
        foreach (self::todos(self::RE_URL, $texto) as $u) {
            if (! isset($urlsFonte[self::chaveUrl($u)])) {
                $inventados[] = self::limparFim($u);
            }
        }

        $telFonte = array_map([self::class, 'soDigitos'], self::telefones(self::tirar(self::tirar($todas, self::RE_EMAIL), self::RE_URL)));
        foreach (self::telefones(self::tirar(self::tirar($texto, self::RE_EMAIL), self::RE_URL)) as $tel) {
            $d = self::soDigitos($tel);
            $achou = false;
            foreach ($telFonte as $f) {
                if (str_contains($f, $d)) {
                    $achou = true;
                    break;
                }
            }
            if (! $achou) {
                $inventados[] = $tel;
            }
        }

        $numFonte = array_map(fn ($v) => (string) $v, self::extrairNumeros($todas));
        $restante = self::semPermitidos(self::semContatos($texto));
        $nums = [...self::numerosPorDigitos($restante), ...self::numerosPorExtenso(preg_replace('/\d+/', ' ', $restante))];
        foreach ($nums as $n) {
            if (! in_array((string) $n['valor'], $numFonte, true) && $n['valor'] != $itensNaSecao) {
                $inventados[] = $n['original'];
            }
        }

        $conhecidas = array_flip(Texto::palavras($todas));
        $nomes = array_values(array_unique(array_filter(self::nomesProprios($texto), fn ($w) => ! isset($conhecidas[Texto::normalizar($w)]))));

        return ['inventados' => array_values(array_unique($inventados)), 'nomesAConferir' => $nomes];
    }
}
