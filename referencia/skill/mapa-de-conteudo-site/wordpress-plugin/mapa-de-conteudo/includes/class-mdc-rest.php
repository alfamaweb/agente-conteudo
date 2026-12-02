<?php
if (!defined('ABSPATH')) { exit; }

/**
 * API REST do formulário. Toda rota exige o código de acesso do cliente (cabeçalho X-MDC-Codigo).
 */
class MDC_REST {
    const NS = 'mdc/v1';

    public static function init() {
        add_action('rest_api_init', array(__CLASS__, 'routes'));
    }

    public static function routes() {
        $auth = array(__CLASS__, 'auth');
        register_rest_route(self::NS, '/schema', array('methods' => 'GET', 'callback' => array(__CLASS__, 'schema'), 'permission_callback' => $auth));
        register_rest_route(self::NS, '/state', array('methods' => 'GET', 'callback' => array(__CLASS__, 'state'), 'permission_callback' => $auth));
        register_rest_route(self::NS, '/set', array('methods' => 'POST', 'callback' => array(__CLASS__, 'set'), 'permission_callback' => $auth));
        register_rest_route(self::NS, '/upload', array('methods' => 'POST', 'callback' => array(__CLASS__, 'upload'), 'permission_callback' => $auth));
        register_rest_route(self::NS, '/delete-file', array('methods' => 'POST', 'callback' => array(__CLASS__, 'delete_file'), 'permission_callback' => $auth));
        register_rest_route(self::NS, '/submit', array('methods' => 'POST', 'callback' => array(__CLASS__, 'submit'), 'permission_callback' => $auth));
    }

    public static function auth($req) {
        $code = (string)$req->get_header('x-mdc-codigo');
        $real = (string)get_option(MDC_Core::OPT_CODE);
        if ($real === '' || $code === '' || !hash_equals($real, $code)) {
            return new WP_Error('mdc_negado', 'Acesso negado.', array('status' => 403));
        }
        return true;
    }

    private static function bad($msg, $status = 400) {
        return new WP_Error('mdc_erro', $msg, array('status' => $status));
    }

    public static function schema() {
        $s = MDC_Core::public_schema();
        if (!$s) { return self::bad('O formulário ainda não foi configurado.', 404); }
        return rest_ensure_response($s);
    }

    public static function state() {
        return rest_ensure_response(MDC_Core::state());
    }

    /** Grava um valor (v), uma quantidade (c) ou a marca "enviar depois" (l). */
    public static function set($req) {
        $chave = (string)$req->get_param('chave');
        $tipo = (string)$req->get_param('tipo');
        $valor = $req->get_param('valor');
        $pk = MDC_Core::parse_key($chave);
        if (!$pk) { return self::bad('Chave inválida.'); }
        $info = MDC_Core::find_field($pk['pid'], $pk['si'], $pk['fi']);
        if (!$info) { return self::bad('Campo inexistente.'); }
        $f = $info['field'];
        $q = MDC_Core::qty(isset($f['q']) ? $f['q'] : 1);

        if ($tipo === 'v') {
            if ($pk['i'] === null || $pk['slot'] !== null || $pk['i'] >= $q['max']) { return self::bad('Item fora do limite.'); }
            if ($valor === null) { MDC_Core::delete_row($chave); return rest_ensure_response(array('ok' => true)); }
            if (!is_array($valor)) { return self::bad('Valor inválido.'); }
            $t = isset($valor['t']) ? sanitize_textarea_field((string)$valor['t']) : '';
            $u = isset($valor['u']) ? sanitize_text_field((string)$valor['u']) : '';
            $t = mb_substr($t, 0, 10000);
            $u = mb_substr($u, 0, 2000);
            if ($t === '' && $u === '') { MDC_Core::delete_row($chave); }
            else { MDC_Core::upsert($chave, 'v', wp_json_encode(array('t' => $t, 'u' => $u), JSON_UNESCAPED_UNICODE)); }
        } elseif ($tipo === 'c') {
            if ($pk['i'] !== null || $pk['slot'] !== null) { return self::bad('Chave inválida.'); }
            $n = max(1, min((int)$valor, $q['max']));
            if ($q['flex']) { MDC_Core::upsert($chave, 'c', (string)$n); }
        } elseif ($tipo === 'l') {
            if ($pk['i'] !== null || $pk['slot'] !== null) { return self::bad('Chave inválida.'); }
            if ($valor) { MDC_Core::upsert($chave, 'l', '1'); } else { MDC_Core::delete_row($chave); }
        } else {
            return self::bad('Tipo inválido.');
        }
        return rest_ensure_response(array('ok' => true));
    }

    /** Recebe uma imagem ou ícone, confere formato, peso e medidas e guarda no servidor. */
    public static function upload($req) {
        $chave = (string)$req->get_param('chave');
        $pk = MDC_Core::parse_key($chave);
        if (!$pk || $pk['i'] === null || $pk['slot'] === null) { return self::bad('Chave inválida.'); }
        $info = MDC_Core::find_field($pk['pid'], $pk['si'], $pk['fi']);
        if (!$info) { return self::bad('Campo inexistente.'); }
        $f = $info['field'];
        if (!in_array(isset($f['k']) ? $f['k'] : '', array('I', 'C'), true)) { return self::bad('Este campo não recebe arquivo.'); }
        $q = MDC_Core::qty(isset($f['q']) ? $f['q'] : 1);
        if ($pk['i'] >= $q['max']) { return self::bad('Item fora do limite.'); }
        $slot = null;
        foreach (MDC_Core::slots($f) as $s) { if ($s['id'] === $pk['slot']) { $slot = $s; } }
        if (!$slot) { return self::bad('Arquivo não previsto para este campo.'); }

        $files = $req->get_file_params();
        $up = isset($files['arquivo']) ? $files['arquivo'] : null;
        if (!$up || !isset($up['error']) || $up['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($up['tmp_name'])) {
            return self::bad('Não foi possível receber o arquivo.');
        }
        if ($up['size'] > 3 * 1024 * 1024) { return self::bad('Arquivo grande demais (máximo 3 MB).'); }
        $orig = sanitize_file_name($up['name']);
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        if (!in_array($ext, array('webp', 'png', 'svg', 'jpg', 'jpeg', 'gif'), true)) { return self::bad('Formato não aceito. Envie WebP, PNG ou SVG.'); }

        $size = (int)$up['size'];
        $infoImg = null;
        $content = null;
        if ($ext === 'svg') {
            $raw = file_get_contents($up['tmp_name']);
            $content = MDC_Core::sanitize_svg($raw);
            if ($content === false) { return self::bad('SVG inválido ou com conteúdo não permitido.'); }
            $size = strlen($content);
            $type = 'image/svg+xml';
            $w = 0; $h = 0;
        } else {
            $gi = @getimagesize($up['tmp_name']);
            if (!$gi || empty($gi[0])) { return self::bad('O arquivo não é uma imagem válida.'); }
            $infoImg = array((int)$gi[0], (int)$gi[1]);
            $type = isset($gi['mime']) ? $gi['mime'] : 'image/' . $ext;
            $w = $infoImg[0]; $h = $infoImg[1];
        }
        $msgs = MDC_Core::judge($f, $slot['dims'], $orig, $size, $infoImg);
        $std = MDC_Core::std_name($pk['pid'], $info['sec']['nome'], $f['n'], $pk['i'], $pk['slot'], $f, $ext === 'jpeg' ? 'jpg' : $ext);

        // apaga o arquivo anterior desse espaço
        $old = MDC_Core::get_row($chave);
        if ($old && $old['tipo'] === 'f') {
            $o = json_decode($old['valor'], true);
            if (is_array($o) && !empty($o['path'])) { @unlink(MDC_Core::dir() . '/' . $o['path']); }
        }
        $sub = 'arquivos/' . substr(md5($chave), 0, 12);
        $dir = MDC_Core::dir() . '/' . $sub;
        wp_mkdir_p($dir);
        @file_put_contents($dir . '/index.php', "<?php\n// Silence is golden.\n");
        $dest = $dir . '/' . $std;
        if ($content !== null) {
            if (file_put_contents($dest, $content) === false) { return self::bad('Não foi possível salvar o arquivo.', 500); }
        } else {
            if (!@move_uploaded_file($up['tmp_name'], $dest) && !@copy($up['tmp_name'], $dest)) { return self::bad('Não foi possível salvar o arquivo.', 500); }
        }
        $rec = array(
            'name' => $orig, 'size' => $size, 'w' => $w, 'h' => $h, 'type' => $type,
            'msgs' => $msgs, 'st' => $msgs ? 'warn' : 'ok', 'std' => $std,
            'url' => MDC_Core::url() . '/' . $sub . '/' . rawurlencode($std),
            'path' => $sub . '/' . $std,
        );
        MDC_Core::upsert($chave, 'f', wp_json_encode($rec, JSON_UNESCAPED_UNICODE));
        return rest_ensure_response(MDC_Core::public_file($rec));
    }

    public static function delete_file($req) {
        $chave = (string)$req->get_param('chave');
        $pk = MDC_Core::parse_key($chave);
        if (!$pk || $pk['i'] === null || $pk['slot'] === null) { return self::bad('Chave inválida.'); }
        $row = MDC_Core::get_row($chave);
        if ($row && $row['tipo'] === 'f') {
            $o = json_decode($row['valor'], true);
            if (is_array($o) && !empty($o['path'])) { @unlink(MDC_Core::dir() . '/' . $o['path']); }
            MDC_Core::delete_row($chave);
        }
        return rest_ensure_response(array('ok' => true));
    }

    /** O cliente terminou: marca como enviado e avisa a equipe por e-mail. */
    public static function submit() {
        update_option(MDC_Core::OPT_STATUS, array('estado' => 'enviado', 'em' => time()), false);
        $to = get_option(MDC_Core::OPT_NOTIFY);
        $st = MDC_Core::stats();
        $s = MDC_Core::schema();
        $site = $s && isset($s['site']) ? $s['site'] : get_bloginfo('name');
        if ($to && is_email($to)) {
            $link = admin_url('admin.php?page=mapa-de-conteudo&tab=respostas');
            $body = "O cliente finalizou o preenchimento do Mapa de Conteúdo ($site).\n\n"
                  . 'Prontos: ' . $st['ok'] . ' de ' . $st['total'] . "\nPara revisar: " . $st['warn'] . "\nPara enviar depois: " . $st['later'] . "\n\n"
                  . "Ver respostas: $link\n";
            wp_mail($to, "Mapa de Conteúdo preenchido: $site", $body);
        }
        return rest_ensure_response(array('ok' => true));
    }
}
