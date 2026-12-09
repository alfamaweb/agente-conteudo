<?php
if (!defined('ABSPATH')) { exit; }

// O WordPress já preenche mb_substr e mb_strlen quando falta a extensão mbstring; mb_strtolower não.
if (!function_exists('mb_strtolower')) {
    function mb_strtolower($s, $enc = null) { return strtolower((string)$s); }
}

/**
 * Núcleo: tabela, esquema do cliente, regras de quantidade e medidas (espelho das regras do formulário) e validações.
 */
class MDC_Core {
    const OPT_SCHEMA = 'mdc_schema';
    const OPT_CODE   = 'mdc_codigo';
    const OPT_STATUS = 'mdc_status';
    const OPT_NOTIFY = 'mdc_notify_email';
    const OPT_LOG    = 'mdc_log';
    const MAX_ITEMS  = 200;

    public static function table() {
        global $wpdb;
        return $wpdb->prefix . 'mdc_respostas';
    }

    public static function activate() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $t = self::table();
        $charset = $wpdb->get_charset_collate();
        dbDelta("CREATE TABLE $t (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            chave varchar(190) NOT NULL,
            tipo varchar(2) NOT NULL,
            valor longtext NULL,
            atualizado_em datetime NOT NULL,
            PRIMARY KEY  (id),
            UNIQUE KEY chave (chave)
        ) $charset;");
        if (!get_option(self::OPT_CODE)) {
            add_option(self::OPT_CODE, wp_generate_password(24, false, false), '', 'no');
        }
        if (!get_option(self::OPT_NOTIFY)) {
            add_option(self::OPT_NOTIFY, get_option('admin_email'), '', 'no');
        }
        wp_mkdir_p(self::dir());
        @file_put_contents(self::dir() . '/index.php', "<?php\n// Silence is golden.\n");
    }

    /* ---------- Pastas ---------- */
    public static function dir() {
        $u = wp_upload_dir();
        return $u['basedir'] . '/mapa-de-conteudo';
    }
    public static function url() {
        $u = wp_upload_dir();
        return $u['baseurl'] . '/mapa-de-conteudo';
    }

    /* ---------- Esquema do cliente ---------- */
    public static function schema() {
        $j = get_option(self::OPT_SCHEMA, '');
        $a = $j ? json_decode($j, true) : null;
        return (is_array($a) && isset($a['pages']) && is_array($a['pages'])) ? $a : null;
    }
    public static function save_schema(array $a) {
        update_option(self::OPT_SCHEMA, wp_json_encode($a, JSON_UNESCAPED_UNICODE), false);
    }
    /** Esquema sem os destinos no WordPress ("wp"), com as capturas de tela do cliente. */
    public static function public_schema() {
        $s = self::schema();
        if (!$s) { return null; }
        foreach ($s['pages'] as $pi => $p) {
            foreach ($p['secoes'] as $si => $sec) {
                foreach ($sec['campos'] as $fi => $f) {
                    unset($s['pages'][$pi]['secoes'][$si]['campos'][$fi]['wp']);
                }
            }
        }
        $shots = array();
        foreach ($s['pages'] as $p) {
            $id = isset($p['img']) ? sanitize_file_name($p['img']) : '';
            if ($id && file_exists(self::dir() . '/shots/' . $id . '.jpg')) {
                $shots[$p['img']] = self::url() . '/shots/' . rawurlencode($id) . '.jpg';
            }
        }
        return array(
            'slug'   => isset($s['slug']) ? $s['slug'] : 'mdc',
            'site'   => isset($s['site']) ? $s['site'] : '',
            'config' => isset($s['config']) ? $s['config'] : new stdClass(),
            'pages'  => $s['pages'],
            'shots'  => $shots,
        );
    }

    /* ---------- Chaves e campos ---------- */
    public static function parse_key($chave) {
        if (!preg_match('/^([a-z0-9_-]+)\.(\d+)\.(\d+)(?:\.(\d+))?(?:\|(c|m))?$/', (string)$chave, $m)) { return null; }
        return array(
            'pid'  => $m[1],
            'si'   => (int)$m[2] - 1,
            'fi'   => (int)$m[3] - 1,
            'i'    => (isset($m[4]) && $m[4] !== '') ? (int)$m[4] - 1 : null,
            'slot' => (isset($m[5]) && $m[5] !== '') ? $m[5] : null,
        );
    }
    private static function erro($msg, $status = 400) {
        return new WP_Error('mdc_erro', $msg, array('status' => $status));
    }

    /** Grava um valor (v), uma quantidade (c) ou a marca "enviar depois" (l). Usado pelo formulário e pela importação do Gerador. */
    public static function gravar($chave, $tipo, $valor) {
        $pk = self::parse_key($chave);
        if (!$pk) { return self::erro('Chave inválida.'); }
        $info = self::find_field($pk['pid'], $pk['si'], $pk['fi']);
        if (!$info) { return self::erro('Campo inexistente.'); }
        $f = $info['field'];
        $q = self::qty(isset($f['q']) ? $f['q'] : 1);

        if ($tipo === 'v') {
            if ($pk['i'] === null || $pk['slot'] !== null || $pk['i'] >= $q['max']) { return self::erro('Item fora do limite.'); }
            if ($valor === null) { self::delete_row($chave); return true; }
            if (!is_array($valor)) { return self::erro('Valor inválido.'); }
            $t = isset($valor['t']) ? sanitize_textarea_field((string)$valor['t']) : '';
            $u = isset($valor['u']) ? sanitize_text_field((string)$valor['u']) : '';
            $t = mb_substr($t, 0, 10000);
            $u = mb_substr($u, 0, 2000);
            if ($t === '' && $u === '') { self::delete_row($chave); }
            else { self::upsert($chave, 'v', wp_json_encode(array('t' => $t, 'u' => $u), JSON_UNESCAPED_UNICODE)); }
        } elseif ($tipo === 'c') {
            if ($pk['i'] !== null || $pk['slot'] !== null) { return self::erro('Chave inválida.'); }
            $n = max(1, min((int)$valor, $q['max']));
            if ($q['flex']) { self::upsert($chave, 'c', (string)$n); }
        } elseif ($tipo === 'l') {
            if ($pk['i'] !== null || $pk['slot'] !== null) { return self::erro('Chave inválida.'); }
            if ($valor) { self::upsert($chave, 'l', '1'); } else { self::delete_row($chave); }
        } else {
            return self::erro('Tipo inválido.');
        }
        return true;
    }

    /**
     * Confere e guarda uma imagem ou ícone no espaço da chave ("pagina.secao.campo.item|c" ou "|m").
     * $enviado = true para arquivo recebido por upload; false para arquivo já no servidor (importação).
     */
    public static function guardar_arquivo($chave, $tmp, $nome, $size, $enviado) {
        $pk = self::parse_key($chave);
        if (!$pk || $pk['i'] === null || $pk['slot'] === null) { return self::erro('Chave inválida.'); }
        $info = self::find_field($pk['pid'], $pk['si'], $pk['fi']);
        if (!$info) { return self::erro('Campo inexistente.'); }
        $f = $info['field'];
        if (!in_array(isset($f['k']) ? $f['k'] : '', array('I', 'C'), true)) { return self::erro('Este campo não recebe arquivo.'); }
        $q = self::qty(isset($f['q']) ? $f['q'] : 1);
        if ($pk['i'] >= $q['max']) { return self::erro('Item fora do limite.'); }
        $slot = null;
        foreach (self::slots($f) as $s) { if ($s['id'] === $pk['slot']) { $slot = $s; } }
        if (!$slot) { return self::erro('Arquivo não previsto para este campo.'); }
        if ($size > 3 * 1024 * 1024) { return self::erro('Arquivo grande demais (máximo 3 MB).'); }
        $orig = sanitize_file_name($nome);
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        if (!in_array($ext, array('webp', 'png', 'svg', 'jpg', 'jpeg', 'gif'), true)) { return self::erro('Formato não aceito. Envie WebP, PNG ou SVG.'); }

        $infoImg = null;
        $content = null;
        if ($ext === 'svg') {
            $content = self::sanitize_svg(file_get_contents($tmp));
            if ($content === false) { return self::erro('SVG inválido ou com conteúdo não permitido.'); }
            $size = strlen($content);
            $type = 'image/svg+xml';
            $w = 0; $h = 0;
        } else {
            $gi = @getimagesize($tmp);
            if (!$gi || empty($gi[0])) { return self::erro('O arquivo não é uma imagem válida.'); }
            $infoImg = array((int)$gi[0], (int)$gi[1]);
            $type = isset($gi['mime']) ? $gi['mime'] : 'image/' . $ext;
            $w = $infoImg[0]; $h = $infoImg[1];
        }
        $msgs = self::judge($f, $slot['dims'], $orig, $size, $infoImg);
        $std = self::std_name($pk['pid'], $info['sec']['nome'], $f['n'], $pk['i'], $pk['slot'], $f, $ext === 'jpeg' ? 'jpg' : $ext);

        $old = self::get_row($chave);
        if ($old && $old['tipo'] === 'f') {
            $o = json_decode($old['valor'], true);
            if (is_array($o) && !empty($o['path'])) { @unlink(self::dir() . '/' . $o['path']); }
        }
        $sub = 'arquivos/' . substr(md5($chave), 0, 12);
        $dir = self::dir() . '/' . $sub;
        wp_mkdir_p($dir);
        @file_put_contents($dir . '/index.php', "<?php\n// Silence is golden.\n");
        $dest = $dir . '/' . $std;
        if ($content !== null) {
            if (file_put_contents($dest, $content) === false) { return self::erro('Não foi possível salvar o arquivo.', 500); }
        } elseif ($enviado) {
            if (!@move_uploaded_file($tmp, $dest) && !@copy($tmp, $dest)) { return self::erro('Não foi possível salvar o arquivo.', 500); }
        } elseif (!@copy($tmp, $dest)) {
            return self::erro('Não foi possível salvar o arquivo.', 500);
        }
        $rec = array(
            'name' => $orig, 'size' => $size, 'w' => $w, 'h' => $h, 'type' => $type,
            'msgs' => $msgs, 'st' => $msgs ? 'warn' : 'ok', 'std' => $std,
            'url' => self::url() . '/' . $sub . '/' . rawurlencode($std),
            'path' => $sub . '/' . $std,
        );
        self::upsert($chave, 'f', wp_json_encode($rec, JSON_UNESCAPED_UNICODE));
        return $rec;
    }

    public static function find_field($pid, $si, $fi) {
        $s = self::schema();
        if (!$s || $si < 0 || $fi < 0) { return null; }
        foreach ($s['pages'] as $p) {
            if (isset($p['id']) && $p['id'] === $pid) {
                if (!isset($p['secoes'][$si]['campos'][$fi])) { return null; }
                return array('page' => $p, 'sec' => $p['secoes'][$si], 'field' => $p['secoes'][$si]['campos'][$fi]);
            }
        }
        return null;
    }

    /* ---------- Regras de quantidade e medidas (espelho do formulário) ---------- */
    public static function qty($q) {
        $s = mb_strtolower((string)$q);
        preg_match('/\d+/', $s, $m);
        $n = isset($m[0]) ? (int)$m[0] : 1;
        $flex = (bool)preg_match('/\bpor\b|quant|at[eé]\s/u', $s) && !preg_match('/escolhid/u', $s);
        $upto = preg_match('/at[eé]\s*\d+/u', $s) ? $n : null;
        $max = $flex ? ($upto ? $upto : self::MAX_ITEMS) : $n;
        return array('flex' => $flex, 'max' => min($max, self::MAX_ITEMS), 'init' => $flex ? 1 : $n);
    }
    public static function dims($str) {
        if (preg_match('/(\d+)\s*[×x]\s*(\d+)/u', (string)$str, $m)) {
            return array('w' => (int)$m[1], 'h' => (int)$m[2]);
        }
        return null;
    }
    public static function slots($f) {
        if (!in_array(isset($f['k']) ? $f['k'] : '', array('I', 'C'), true)) { return array(); }
        $m = mb_strtolower((string)(isset($f['m']) ? $f['m'] : ''));
        $d = self::dims(isset($f['d']) ? $f['d'] : '');
        if (preg_match('/n[ãa]o aparece/u', $m)) { return array(array('id' => 'c', 'dims' => $d)); }
        if (preg_match('/mesmo/u', $m) || !self::dims(isset($f['m']) ? $f['m'] : '')) { return array(array('id' => 'c', 'dims' => $d)); }
        return array(array('id' => 'c', 'dims' => $d), array('id' => 'm', 'dims' => self::dims($f['m'])));
    }
    public static function slug($s) {
        $s = strtolower(remove_accents((string)$s));
        $s = trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
        return rtrim(substr($s, 0, 28), '-');
    }
    public static function std_name($pid, $secNome, $fNome, $i, $slot, $f, $ext) {
        $suf = $slot === 'm' ? 'celular' : (count(self::slots($f)) > 1 ? 'computador' : 'unico');
        return $pid . '-' . self::slug($secNome) . '-' . self::slug($fNome) . '-' . ($i + 1) . '-' . $suf . '.' . $ext;
    }
    /** Mensagens de revisão para um arquivo enviado (mesmas regras do formulário). */
    public static function judge($f, $dims, $name, $size, $info) {
        $msgs = array();
        $nm = strtolower($name);
        $kb = $size / 1024;
        if ($f['k'] === 'I') {
            if (!preg_match('/\.webp$/', $nm)) { $msgs[] = 'o formato precisa ser WebP'; }
            $lim = ($dims && $dims['w'] >= 2000) ? 500 : 300;
            if ($kb > $lim) { $msgs[] = sprintf('peso %d KB; o máximo é %d KB', round($kb), $lim); }
            if (!$info) { $msgs[] = 'não foi possível ler a imagem'; }
            elseif ($dims && ($info[0] !== $dims['w'] || $info[1] !== $dims['h'])) {
                $msgs[] = sprintf('tamanho %d × %d px; o pedido é %d × %d px', $info[0], $info[1], $dims['w'], $dims['h']);
            }
        } else {
            $svg = (bool)preg_match('/\.svg$/', $nm);
            $png = (bool)preg_match('/\.png$/', $nm);
            $exato = !empty($f['x']);
            if (!empty($f['png']) && !$png) { $msgs[] = 'envie em PNG'; }
            elseif (!$svg && !$png) { $msgs[] = 'envie em SVG ou PNG com fundo transparente'; }
            elseif ($png && $info && $dims && $exato && ($info[0] !== $dims['w'] || $info[1] !== $dims['h'])) {
                $msgs[] = sprintf('PNG de %d × %d px; o pedido é %d × %d px', $info[0], $info[1], $dims['w'], $dims['h']);
            }
            elseif ($png && $info && $dims && !$exato && ($info[0] !== $dims['w'] * 2 || $info[1] !== $dims['h'] * 2)) {
                $msgs[] = sprintf('PNG de %d × %d px; o pedido é %d × %d px (dobro de %d × %d)', $info[0], $info[1], $dims['w'] * 2, $dims['h'] * 2, $dims['w'], $dims['h']);
            }
        }
        return $msgs;
    }

    /** Limpa um SVG com lista de permissões. Retorna o SVG limpo ou false. */
    public static function sanitize_svg($raw) {
        if (!is_string($raw) || $raw === '' || strlen($raw) > 2 * 1024 * 1024) { return false; }
        if (preg_match('/<!ENTITY|<!DOCTYPE[^>]*\[/i', $raw)) { return false; }
        $tags = array('svg','g','path','circle','ellipse','rect','line','polyline','polygon','defs','clippath','mask','lineargradient','radialgradient','stop','title','desc','symbol','use','text','tspan');
        $attrs = array('id','class','d','fill','stroke','stroke-width','stroke-linecap','stroke-linejoin','stroke-miterlimit','stroke-dasharray','stroke-dashoffset','fill-rule','clip-rule','opacity','fill-opacity','stroke-opacity','transform','viewbox','width','height','x','y','x1','y1','x2','y2','cx','cy','r','rx','ry','points','offset','stop-color','stop-opacity','gradientunits','gradienttransform','clip-path','mask','xmlns','xmlns:xlink','version','preserveaspectratio','style','href','xlink:href','font-size','font-family','font-weight','text-anchor','dx','dy');
        $prev = libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        $ok = $dom->loadXML($raw, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$ok || !$dom->documentElement || strtolower($dom->documentElement->nodeName) !== 'svg') { return false; }
        $walk = function ($node) use (&$walk, $tags, $attrs) {
            for ($i = $node->childNodes->length - 1; $i >= 0; $i--) {
                $c = $node->childNodes->item($i);
                if ($c->nodeType === XML_ELEMENT_NODE) {
                    if (!in_array(strtolower($c->localName), $tags, true)) { $node->removeChild($c); continue; }
                    $walk($c);
                } elseif ($c->nodeType !== XML_TEXT_NODE && $c->nodeType !== XML_CDATA_SECTION_NODE) {
                    $node->removeChild($c);
                }
            }
            if ($node->nodeType === XML_ELEMENT_NODE) {
                for ($i = $node->attributes->length - 1; $i >= 0; $i--) {
                    $a = $node->attributes->item($i);
                    $an = strtolower($a->nodeName);
                    $val = $a->nodeValue;
                    $drop = !in_array($an, $attrs, true);
                    if (!$drop && ($an === 'href' || $an === 'xlink:href') && strpos($val, '#') !== 0) { $drop = true; }
                    if (!$drop && preg_match('/javascript:|data:|expression\(|@import|<|&#/i', $val)) { $drop = true; }
                    if (!$drop && preg_match('/url\(\s*[^#\s)]/i', $val)) { $drop = true; }
                    if ($drop) { $node->removeAttributeNode($a); }
                }
            }
        };
        $walk($dom->documentElement);
        $out = $dom->saveXML($dom->documentElement);
        return $out ? $out : false;
    }

    /* ---------- Banco ---------- */
    public static function upsert($chave, $tipo, $valor) {
        global $wpdb;
        $wpdb->replace(self::table(), array('chave' => $chave, 'tipo' => $tipo, 'valor' => $valor, 'atualizado_em' => current_time('mysql', true)), array('%s', '%s', '%s', '%s'));
    }
    public static function delete_row($chave) {
        global $wpdb;
        $wpdb->delete(self::table(), array('chave' => $chave), array('%s'));
    }
    public static function get_row($chave) {
        global $wpdb;
        $r = $wpdb->get_row($wpdb->prepare('SELECT tipo, valor FROM ' . self::table() . ' WHERE chave = %s', $chave), ARRAY_A);
        return $r ? $r : null;
    }
    public static function delete_all() {
        global $wpdb;
        $wpdb->query('TRUNCATE TABLE ' . self::table());
        delete_option(self::OPT_STATUS);
        $dir = self::dir() . '/arquivos';
        if (is_dir($dir)) {
            $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
            foreach ($it as $f) { $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname()); }
        }
    }

    /** Estado completo, no formato que o formulário espera. */
    public static function state() {
        global $wpdb;
        $v = array(); $c = array(); $l = array(); $f = array();
        $rows = $wpdb->get_results('SELECT chave, tipo, valor FROM ' . self::table(), ARRAY_A);
        foreach ((array)$rows as $r) {
            $val = json_decode($r['valor'], true);
            if ($r['tipo'] === 'v' && is_array($val)) { $v[$r['chave']] = $val; }
            elseif ($r['tipo'] === 'c') { $c[$r['chave']] = (int)$r['valor']; }
            elseif ($r['tipo'] === 'l') { $l[$r['chave']] = 1; }
            elseif ($r['tipo'] === 'f' && is_array($val)) { $f[$r['chave']] = self::public_file($val); }
        }
        $out = array('v' => (object)$v, 'c' => (object)$c, 'l' => (object)$l, 'f' => (object)$f, 'status' => 'rascunho', 'now' => time());
        $st = get_option(self::OPT_STATUS);
        if (is_array($st) && !empty($st['estado'])) { $out['status'] = $st['estado']; }
        return $out;
    }
    public static function public_file($rec) {
        unset($rec['path'], $rec['anexo_id']);
        return $rec;
    }

    /* ---------- Contagem e situação (espelho do formulário) ---------- */
    public static function item_count($pid, $si, $fi, $f, $state) {
        $q = self::qty(isset($f['q']) ? $f['q'] : 1);
        $k = $pid . '.' . ($si + 1) . '.' . ($fi + 1);
        $n = isset($state['c'][$k]) ? (int)$state['c'][$k] : $q['init'];
        return max($q['flex'] ? 1 : $q['init'], min($n, $q['max']));
    }
    private static function len_status($txt, $min, $max) {
        $n = mb_strlen(trim((string)$txt));
        if (!$n) { return array('empty', ''); }
        if ($n < $min || $n > $max) { return array('warn', sprintf('%d caracteres: use de %d a %d', $n, $min, $max)); }
        return array('ok', '');
    }
    public static function kind_of_l($f) {
        $desc = isset($f['desc']) ? $f['desc'] : '';
        $d = mb_strtolower((isset($f['n']) ? $f['n'] : '') . ' ' . $desc);
        if (strpos($desc, '(00) 0000-0000') !== false) { return 'tel'; }
        if (preg_match('/e-mail válido|endereço de e-mail/u', $d)) { return 'mail'; }
        if (strpos($desc, '00/00/0000') !== false) { return 'date'; }
        if (isset($f['lk']['t']) && $f['lk']['t'] === 'ext') { return 'url'; }
        if (preg_match('/\burl\b|youtube/iu', $desc)) { return 'url'; }
        return 'txt';
    }
    public static function valid_format($kind, $t) {
        switch ($kind) {
            case 'url':  return (bool)preg_match('~^https?://[^\s.]+\.[^\s]{2,}$~i', $t);
            case 'mail': return (bool)preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/', $t);
            case 'tel':  return (bool)preg_match('/^\(\d{2}\)\s?\d{4,5}-\d{4}$/', $t);
            case 'date': return (bool)preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $t);
        }
        return true;
    }
    /** Situação de um item: array(estado, mensagem). Estados: ok, warn, empty. */
    public static function item_status($f, $key, $state) {
        $v = isset($state['v'][$key]) ? $state['v'][$key] : array();
        $k = isset($f['k']) ? $f['k'] : '';
        if ($k === 'T') { return self::len_status(isset($v['t']) ? $v['t'] : '', $f['min'], $f['max']); }
        if ($k === 'B') {
            $t = isset($v['t']) ? $v['t'] : '';
            $u = trim(isset($v['u']) ? $v['u'] : '');
            list($st, $msg) = self::len_status($t, $f['min'], $f['max']);
            $isInt = isset($f['lk']['t']) && $f['lk']['t'] === 'int';
            $linkOk = $isInt ? $u !== '' : self::valid_format('url', $u);
            if ($st === 'empty' && $u === '') { return array('empty', ''); }
            if ($st === 'ok' && $linkOk) { return array('ok', ''); }
            return array('warn', $st !== 'ok' ? ($msg ? $msg : 'falta o texto do botão') : ($isInt ? 'informe a página de destino' : 'informe o endereço completo (https://…)'));
        }
        if ($k === 'L') {
            $t = trim(isset($v['t']) ? $v['t'] : '');
            if ($t === '') { return array('empty', ''); }
            return self::valid_format(self::kind_of_l($f), $t) ? array('ok', '') : array('warn', 'formato inválido');
        }
        if ($k === 'I' || $k === 'C') {
            $have = 0; $bad = 0;
            $sl = self::slots($f);
            foreach ($sl as $s) {
                $rec = isset($state['f'][$key . '|' . $s['id']]) ? $state['f'][$key . '|' . $s['id']] : null;
                if ($rec) { $have++; if (isset($rec['st']) && $rec['st'] === 'warn') { $bad++; } }
            }
            if (!$have) { return array('empty', ''); }
            if ($have < count($sl) || $bad) { return array('warn', $have < count($sl) ? 'falta enviar o outro arquivo' : 'revisar arquivo'); }
            return array('ok', '');
        }
        return array('ok', '');
    }

    /** Linhas no mesmo formato da planilha do formulário. */
    public static function rows() {
        $s = self::schema();
        $state = json_decode(wp_json_encode(self::state()), true);
        $out = array();
        if (!$s) { return $out; }
        $kinds = array('I' => 'Imagem', 'T' => 'Texto', 'B' => 'Botão', 'C' => 'Ícone', 'L' => 'Dado');
        foreach ($s['pages'] as $p) {
            foreach ($p['secoes'] as $si => $sec) {
                foreach ($sec['campos'] as $fi => $f) {
                    $k = isset($f['k']) ? $f['k'] : '';
                    if ($k === 'A') { continue; }
                    $fk = $p['id'] . '.' . ($si + 1) . '.' . ($fi + 1);
                    $later = isset($state['l'][$fk]);
                    $n = self::item_count($p['id'], $si, $fi, $f, $state);
                    for ($i = 0; $i < $n; $i++) {
                        $key = $fk . '.' . ($i + 1);
                        $v = isset($state['v'][$key]) ? $state['v'][$key] : array();
                        list($st, $msg) = self::item_status($f, $key, $state);
                        $r = array('chave' => $key, 'pagina' => $p['nome'], 'secao' => $sec['nome'], 'campo' => $f['n'], 'tipo' => isset($kinds[$k]) ? $kinds[$k] : $k,
                            'item' => $i + 1, 'valor' => '', 'tipo_de_link' => '', 'destino' => '', 'arquivo_computador' => '', 'arquivo_celular' => '',
                            'situacao' => $later ? 'a enviar depois' : ($st === 'ok' ? 'ok' : ($st === 'warn' ? 'revisar: ' . $msg : 'vazio')));
                        if ($k === 'T' || $k === 'L') { $r['valor'] = trim(isset($v['t']) ? $v['t'] : ''); }
                        if ($k === 'B') {
                            $r['valor'] = trim(isset($v['t']) ? $v['t'] : '');
                            $r['tipo_de_link'] = isset($f['lk']['t']) ? ($f['lk']['t'] === 'int' ? 'interno' : 'externo') : '';
                            $r['destino'] = trim(isset($v['u']) ? $v['u'] : '');
                        }
                        if ($k === 'L' && isset($f['lk']['t'])) { $r['tipo_de_link'] = $f['lk']['t'] === 'int' ? 'interno' : 'externo'; $r['destino'] = $r['valor']; }
                        if ($k === 'I' || $k === 'C') {
                            foreach (self::slots($f) as $sl) {
                                $rec = isset($state['f'][$key . '|' . $sl['id']]) ? $state['f'][$key . '|' . $sl['id']] : null;
                                if ($rec) {
                                    $url = isset($rec['url']) ? $rec['url'] : '';
                                    if ($sl['id'] === 'm') { $r['arquivo_celular'] = $url; } else { $r['arquivo_computador'] = $url; }
                                }
                            }
                        }
                        $out[] = $r;
                    }
                }
            }
        }
        return $out;
    }
    public static function stats() {
        $t = 0; $ok = 0; $warn = 0; $later = 0;
        foreach (self::rows() as $r) {
            if ($r['situacao'] === 'a enviar depois') { $later++; continue; }
            $t++;
            if ($r['situacao'] === 'ok') { $ok++; }
            elseif (strpos($r['situacao'], 'revisar') === 0) { $warn++; }
        }
        return array('total' => $t, 'ok' => $ok, 'warn' => $warn, 'later' => $later);
    }
}
