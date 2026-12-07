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
        $r = MDC_Core::gravar((string)$req->get_param('chave'), (string)$req->get_param('tipo'), $req->get_param('valor'));
        return is_wp_error($r) ? $r : rest_ensure_response(array('ok' => true));
    }

    /** Recebe uma imagem ou ícone, confere formato, peso e medidas e guarda no servidor. */
    public static function upload($req) {
        $files = $req->get_file_params();
        $up = isset($files['arquivo']) ? $files['arquivo'] : null;
        if (!$up || !isset($up['error']) || $up['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($up['tmp_name'])) {
            return self::bad('Não foi possível receber o arquivo.');
        }
        $rec = MDC_Core::guardar_arquivo((string)$req->get_param('chave'), $up['tmp_name'], $up['name'], (int)$up['size'], true);
        return is_wp_error($rec) ? $rec : rest_ensure_response(MDC_Core::public_file($rec));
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
