<?php
if (!defined('ABSPATH')) { exit; }

/**
 * Página pública do formulário: https://SITE/?mapa-de-conteudo=CODIGO
 * Renderiza um documento próprio (sem tema), com o mesmo visual do formulário da skill.
 */
class MDC_Front {
    public static function init() {
        add_action('template_redirect', array(__CLASS__, 'maybe_render'), 0);
    }

    public static function link() {
        return add_query_arg('mapa-de-conteudo', rawurlencode((string)get_option(MDC_Core::OPT_CODE)), home_url('/'));
    }

    public static function maybe_render() {
        if (!isset($_GET['mapa-de-conteudo'])) { return; }
        $code = sanitize_text_field(wp_unslash($_GET['mapa-de-conteudo']));
        $real = (string)get_option(MDC_Core::OPT_CODE);
        nocache_headers();
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
        header('Content-Type: text/html; charset=utf-8');
        $s = MDC_Core::public_schema();
        if ($real === '' || $code === '' || !hash_equals($real, $code) || !$s) {
            status_header(403);
            echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Acesso indisponível</title></head><body style="font-family:system-ui,sans-serif;max-width:560px;margin:15vh auto;padding:0 16px;text-align:center"><h1 style="font-size:22px">Link indisponível</h1><p>Este link não está mais válido. Peça um novo link para a equipe que enviou este formulário.</p></body></html>';
            exit;
        }
        $shell = (string)file_get_contents(MDC_DIR . 'assets/shell.html');
        $site = isset($s['site']) ? $s['site'] : '';
        $shell = str_replace('{{SITE_NOME}}', esc_html($site), $shell);
        $v = rawurlencode(MDC_VERSION);
        $cfg = array('rest' => esc_url_raw(rest_url('mdc/v1')), 'code' => $real);
        echo '<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">';
        echo '<meta name="robots" content="noindex,nofollow"><title>Mapa de Conteúdo ' . esc_html($site) . '</title>';
        echo '<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@500;600;700&family=Public+Sans:wght@400;500;600;700&display=swap">';
        echo '<link rel="stylesheet" href="' . esc_url(MDC_URL . 'assets/app.css?ver=' . $v) . '">';
        echo '</head><body>' . $shell;
        echo '<script>window.MDC=' . wp_json_encode($cfg) . ';</script>';
        echo '<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>';
        echo '<script src="' . esc_url(MDC_URL . 'assets/adapter-wp.js?ver=' . $v) . '"></script>';
        echo '<script src="' . esc_url(MDC_URL . 'assets/app.js?ver=' . $v) . '"></script>';
        echo '<script>startApp().catch(function(){var m=document.getElementById("main"); if(m){m.innerHTML="<p style=\"padding:16px\">Não foi possível carregar o formulário agora. Atualize a página ou tente de novo em instantes.</p>";}});</script>';
        echo '</body></html>';
        exit;
    }
}
