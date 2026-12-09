<?php
if (!defined('ABSPATH')) { exit; }

/**
 * Painel no admin do WordPress: link do cliente, importação do pacote, respostas, exportação e "Aplicar no site".
 */
class MDC_Admin {
    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'menu'));
        add_action('admin_post_mdc_importar', array(__CLASS__, 'importar'));
        add_action('admin_post_mdc_importar_agente', array(__CLASS__, 'importar_agente'));
        add_action('admin_post_mdc_novo_codigo', array(__CLASS__, 'novo_codigo'));
        add_action('admin_post_mdc_config', array(__CLASS__, 'salvar_config'));
        add_action('admin_post_mdc_csv', array(__CLASS__, 'csv'));
        add_action('admin_post_mdc_aplicar', array(__CLASS__, 'aplicar'));
        add_action('admin_post_mdc_limpar', array(__CLASS__, 'limpar'));
    }

    public static function menu() {
        add_menu_page('Mapa de Conteúdo', 'Mapa de Conteúdo', 'manage_options', 'mapa-de-conteudo', array(__CLASS__, 'page'), 'dashicons-feedback', 58);
    }

    private static function guard($action) {
        if (!current_user_can('manage_options')) { wp_die('Sem permissão.', '', array('response' => 403)); }
        check_admin_referer($action);
    }
    private static function back($tab, $args = array()) {
        wp_safe_redirect(add_query_arg(array_merge(array('page' => 'mapa-de-conteudo', 'tab' => $tab), $args), admin_url('admin.php')));
        exit;
    }
    private static function notice($m, $type = 'success') {
        echo '<div class="notice notice-' . esc_attr($type) . ' is-dismissible"><p>' . esc_html($m) . '</p></div>';
    }

    /* ---------- Ações ---------- */
    public static function importar() {
        self::guard('mdc_importar');
        if (empty($_FILES['pacote']['tmp_name']) || !is_uploaded_file($_FILES['pacote']['tmp_name'])) { self::back('painel', array('erro' => 'sem_arquivo')); }
        require_once ABSPATH . 'wp-admin/includes/file.php';
        WP_Filesystem();
        $tmp = MDC_Core::dir() . '/tmp-' . wp_generate_password(8, false, false);
        wp_mkdir_p($tmp);
        $r = unzip_file($_FILES['pacote']['tmp_name'], $tmp);
        if (is_wp_error($r) || !file_exists($tmp . '/schema.json')) { self::rrmdir($tmp); self::back('painel', array('erro' => 'pacote_invalido')); }
        $a = json_decode((string)file_get_contents($tmp . '/schema.json'), true);
        if (!is_array($a) || empty($a['pages']) || !is_array($a['pages'])) { self::rrmdir($tmp); self::back('painel', array('erro' => 'schema_invalido')); }
        $shots = MDC_Core::dir() . '/shots';
        wp_mkdir_p($shots);
        foreach ((array)glob($tmp . '/shots/*.jpg') as $f) { copy($f, $shots . '/' . sanitize_file_name(basename($f))); }
        MDC_Core::save_schema($a);
        self::rrmdir($tmp);
        self::back('painel', array('ok' => 'importado'));
    }
    /**
     * Pacote do Gerador de Conteúdo: respostas.json (textos, quantidades, "enviar depois")
     * e as imagens em arquivos/, listadas em "arquivos" (chave => caminho no zip).
     */
    public static function importar_agente() {
        self::guard('mdc_importar_agente');
        if (!MDC_Core::schema()) { self::back('painel', array('erro' => 'sem_formulario')); }
        if (empty($_FILES['conteudo']['tmp_name']) || !is_uploaded_file($_FILES['conteudo']['tmp_name'])) { self::back('painel', array('erro' => 'sem_arquivo')); }
        require_once ABSPATH . 'wp-admin/includes/file.php';
        WP_Filesystem();
        $tmp = MDC_Core::dir() . '/tmp-' . wp_generate_password(8, false, false);
        wp_mkdir_p($tmp);
        $r = unzip_file($_FILES['conteudo']['tmp_name'], $tmp);
        $d = (!is_wp_error($r) && file_exists($tmp . '/respostas.json')) ? json_decode((string)file_get_contents($tmp . '/respostas.json'), true) : null;
        if (!is_array($d) || empty($d['respostas']) || !is_array($d['respostas'])) { self::rrmdir($tmp); self::back('painel', array('erro' => 'conteudo_invalido')); }

        $res = array('textos' => 0, 'imagens' => 0, 'erros' => array());
        foreach (array('c', 'l', 'v') as $tipo) {
            foreach ((array)(isset($d['respostas'][$tipo]) ? $d['respostas'][$tipo] : array()) as $chave => $valor) {
                $ok = MDC_Core::gravar((string)$chave, $tipo, $valor);
                if (is_wp_error($ok)) { $res['erros'][] = $chave . ': ' . $ok->get_error_message(); }
                elseif ($tipo === 'v') { $res['textos']++; }
            }
        }
        $base = realpath($tmp);
        foreach ((array)(isset($d['arquivos']) ? $d['arquivos'] : array()) as $chave => $a) {
            $rel = is_array($a) && isset($a['caminho']) ? (string)$a['caminho'] : '';
            $arq = realpath($tmp . '/' . $rel);
            if ($rel === '' || !$arq || strpos($arq, $base . DIRECTORY_SEPARATOR) !== 0 || !is_file($arq)) { $res['erros'][] = $chave . ': arquivo não encontrado no pacote.'; continue; }
            $nome = isset($a['nome']) && $a['nome'] !== '' ? (string)$a['nome'] : basename($arq);
            $ok = MDC_Core::guardar_arquivo((string)$chave, $arq, $nome, (int)filesize($arq), false);
            if (is_wp_error($ok)) { $res['erros'][] = $chave . ': ' . $ok->get_error_message(); } else { $res['imagens']++; }
        }
        self::rrmdir($tmp);
        set_transient('mdc_importacao_' . get_current_user_id(), $res, 600);
        self::back('respostas', array('ok' => 'agente'));
    }

    private static function rrmdir($d) {
        if (!is_dir($d)) { return; }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($d, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) { $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname()); }
        @rmdir($d);
    }
    public static function novo_codigo() {
        self::guard('mdc_novo_codigo');
        update_option(MDC_Core::OPT_CODE, wp_generate_password(24, false, false), false);
        self::back('painel', array('ok' => 'codigo'));
    }
    public static function salvar_config() {
        self::guard('mdc_config');
        $e = isset($_POST['notify']) ? sanitize_email(wp_unslash($_POST['notify'])) : '';
        update_option(MDC_Core::OPT_NOTIFY, $e, false);
        self::back('config', array('ok' => 'salvo'));
    }
    public static function limpar() {
        self::guard('mdc_limpar');
        MDC_Core::delete_all();
        self::back('config', array('ok' => 'limpo'));
    }
    public static function csv() {
        self::guard('mdc_csv');
        $rows = MDC_Core::rows();
        $cols = array('chave', 'pagina', 'secao', 'campo', 'tipo', 'item', 'valor', 'tipo_de_link', 'destino', 'arquivo_computador', 'arquivo_celular', 'situacao');
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="mapa-de-conteudo-respostas.csv"');
        echo "\xEF\xBB\xBF" . implode(';', $cols) . "\r\n";
        foreach ($rows as $r) {
            $line = array();
            foreach ($cols as $c) { $line[] = '"' . str_replace(array('"', "\r", "\n"), array('""', ' ', ' '), (string)$r[$c]) . '"'; }
            echo implode(';', $line) . "\r\n";
        }
        exit;
    }
    public static function aplicar() {
        self::guard('mdc_aplicar');
        $dry = empty($_POST['confirmo']) || !empty($_POST['simular']);
        $res = MDC_Apply::run($dry);
        set_transient('mdc_apply_' . get_current_user_id(), array('dry' => $dry, 'res' => $res), 600);
        self::back('aplicar', array('feito' => $dry ? 'simulado' : 'aplicado'));
    }

    /* ---------- Telas ---------- */
    public static function page() {
        if (!current_user_can('manage_options')) { return; }
        $tab = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'painel';
        $tabs = array('painel' => 'Painel', 'respostas' => 'Respostas', 'aplicar' => 'Aplicar no site', 'config' => 'Configurações');
        echo '<div class="wrap"><h1>Mapa de Conteúdo</h1><nav class="nav-tab-wrapper">';
        foreach ($tabs as $k => $v) {
            echo '<a class="nav-tab' . ($tab === $k ? ' nav-tab-active' : '') . '" href="' . esc_url(add_query_arg(array('page' => 'mapa-de-conteudo', 'tab' => $k), admin_url('admin.php'))) . '">' . esc_html($v) . '</a>';
        }
        echo '</nav>';
        if (isset($_GET['erro'])) {
            $m = array('sem_arquivo' => 'Escolha o arquivo do pacote (.zip).', 'pacote_invalido' => 'Pacote inválido: o ZIP precisa ter o arquivo schema.json.', 'schema_invalido' => 'O schema.json não tem páginas. Gere o pacote de novo.', 'conteudo_invalido' => 'Pacote do Gerador inválido: o ZIP precisa ter o arquivo respostas.json.', 'sem_formulario' => 'Importe primeiro o pacote do cliente (mapa de conteúdo).');
            self::notice(isset($m[$_GET['erro']]) ? $m[$_GET['erro']] : 'Não foi possível concluir.', 'error');
        }
        if (isset($_GET['ok'])) {
            $m = array('importado' => 'Pacote importado. As respostas já salvas foram mantidas.', 'codigo' => 'Novo código gerado. O link antigo deixou de funcionar.', 'salvo' => 'Configurações salvas.', 'limpo' => 'Todas as respostas foram apagadas.');
            if ($_GET['ok'] === 'agente') {
                $res = get_transient('mdc_importacao_' . get_current_user_id());
                if (is_array($res)) {
                    self::notice('Conteúdo do Gerador importado: ' . (int)$res['textos'] . ' textos e ' . (int)$res['imagens'] . ' imagens. Confira abaixo e use "Aplicar no site" para gravar nos campos do WordPress.');
                    if ($res['erros']) { self::notice('Itens não importados (' . count($res['erros']) . '): ' . implode(' · ', array_slice($res['erros'], 0, 20)), 'warning'); }
                }
            } else {
                self::notice(isset($m[$_GET['ok']]) ? $m[$_GET['ok']] : 'Pronto.');
            }
        }
        echo '<div style="margin-top:16px">';
        if ($tab === 'respostas') { self::tab_respostas(); }
        elseif ($tab === 'aplicar') { self::tab_aplicar(); }
        elseif ($tab === 'config') { self::tab_config(); }
        else { self::tab_painel(); }
        echo '</div></div>';
    }

    private static function tab_painel() {
        $s = MDC_Core::schema();
        echo '<h2>Importar o pacote do cliente</h2>';
        echo '<p>O pacote (<code>pacote-wordpress.zip</code>) é gerado pela skill a partir do Figma e traz o esquema do formulário e as capturas de tela do site.</p>';
        echo '<form method="post" enctype="multipart/form-data" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="mdc_importar">';
        wp_nonce_field('mdc_importar');
        echo '<input type="file" name="pacote" accept=".zip" required> ';
        submit_button($s ? 'Importar de novo (atualizar o formulário)' : 'Importar pacote', 'primary', 'submit', false);
        echo '</form>';
        if (!$s) { echo '<p style="margin-top:16px"><em>Nenhum formulário configurado ainda.</em></p>'; return; }

        echo '<hr><h2>Importar conteúdo do Gerador</h2>';
        echo '<p>Envie o <code>pacote-wordpress.zip</code> baixado no Gerador de Conteúdo. Ele traz os textos aprovados e as imagens e substitui as respostas dos mesmos campos.</p>';
        echo '<form method="post" enctype="multipart/form-data" action="' . esc_url(admin_url('admin-post.php')) . '" onsubmit="return confirm(\'Os textos e imagens do pacote vão substituir as respostas dos mesmos campos. Continuar?\')">';
        echo '<input type="hidden" name="action" value="mdc_importar_agente">';
        wp_nonce_field('mdc_importar_agente');
        echo '<input type="file" name="conteudo" accept=".zip" required> ';
        submit_button('Importar conteúdo', 'primary', 'submit', false);
        echo '</form>';

        $link = MDC_Front::link();
        $st = MDC_Core::stats();
        $stt = get_option(MDC_Core::OPT_STATUS);
        echo '<hr><h2>' . esc_html($s['site']) . '</h2>';
        echo '<p><strong>Link para o cliente</strong> (quem tiver o link consegue preencher; não precisa de login):</p>';
        echo '<p><input type="text" readonly class="large-text" style="max-width:720px" value="' . esc_attr($link) . '" onclick="this.select()"></p>';
        echo '<p>Mande esse link por e-mail ou WhatsApp. Para invalidar o link, gere um novo código:</p>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" onsubmit="return confirm(\'O link atual deixará de funcionar. Continuar?\')">';
        echo '<input type="hidden" name="action" value="mdc_novo_codigo">';
        wp_nonce_field('mdc_novo_codigo');
        submit_button('Gerar novo código', 'secondary', 'submit', false);
        echo '</form>';
        echo '<h3>Situação</h3><ul style="list-style:disc;margin-left:20px">';
        echo '<li>' . (int)$st['ok'] . ' de ' . (int)$st['total'] . ' campos prontos</li><li>' . (int)$st['warn'] . ' para revisar</li><li>' . (int)$st['later'] . ' para enviar depois</li>';
        if (is_array($stt) && !empty($stt['estado']) && $stt['estado'] === 'enviado') {
            echo '<li><strong>O cliente finalizou em ' . esc_html(wp_date('d/m/Y H:i', (int)$stt['em'])) . '</strong></li>';
        } else { echo '<li>O cliente ainda não finalizou</li>'; }
        echo '</ul>';
    }

    private static function tab_respostas() {
        if (!MDC_Core::schema()) { echo '<p>Importe o pacote do cliente primeiro.</p>'; return; }
        $rows = MDC_Core::rows();
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" style="margin-bottom:12px">';
        echo '<input type="hidden" name="action" value="mdc_csv">';
        wp_nonce_field('mdc_csv');
        submit_button('Baixar planilha (CSV)', 'secondary', 'submit', false);
        echo '</form>';
        echo '<table class="widefat striped"><thead><tr><th>Página</th><th>Seção</th><th>Campo</th><th>Item</th><th>Valor</th><th>Link</th><th>Arquivos</th><th>Situação</th></tr></thead><tbody>';
        foreach ($rows as $r) {
            $cls = $r['situacao'] === 'ok' ? 'color:#1a7f37' : (strpos($r['situacao'], 'revisar') === 0 ? 'color:#b3261e;font-weight:600' : 'color:#646970');
            echo '<tr><td>' . esc_html($r['pagina']) . '</td><td>' . esc_html($r['secao']) . '</td><td>' . esc_html($r['campo']) . '</td><td>' . (int)$r['item'] . '</td>';
            echo '<td>' . esc_html(mb_substr($r['valor'], 0, 160)) . '</td>';
            echo '<td>' . ($r['tipo_de_link'] ? esc_html($r['tipo_de_link'] . ': ' . $r['destino']) : '') . '</td><td>';
            foreach (array('arquivo_computador', 'arquivo_celular') as $c) { if ($r[$c]) { echo '<a href="' . esc_url($r[$c]) . '" target="_blank" rel="noopener">' . ($c === 'arquivo_celular' ? 'celular' : 'arquivo') . '</a> '; } }
            echo '</td><td style="' . esc_attr($cls) . '">' . esc_html($r['situacao']) . '</td></tr>';
        }
        echo '</tbody></table>';
    }

    private static function tab_aplicar() {
        $s = MDC_Core::schema();
        if (!$s) { echo '<p>Importe o pacote do cliente primeiro.</p>'; return; }
        $mapeados = 0;
        foreach ($s['pages'] as $p) { foreach ($p['secoes'] as $sec) { foreach ($sec['campos'] as $f) { if (!empty($f['wp'])) { $mapeados++; } } } }
        echo '<p>O <strong>Aplicar no site</strong> grava as respostas nos campos do WordPress, conforme o destino definido para cada campo no esquema do cliente. <strong>' . (int)$mapeados . '</strong> campos têm destino definido.</p>';
        echo '<p>Sempre rode a <em>simulação</em> antes. Ela só mostra o que seria gravado, sem alterar nada. Faça um backup do site antes de aplicar.</p>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="mdc_aplicar">';
        wp_nonce_field('mdc_aplicar');
        echo '<p><button class="button" name="simular" value="1">Simular</button></p>';
        echo '<p><label><input type="checkbox" name="confirmo" value="1"> Entendi que isto altera o conteúdo do site e que já fiz um backup.</label></p>';
        echo '<p><button class="button button-primary">Aplicar no site</button></p></form>';

        $t = get_transient('mdc_apply_' . get_current_user_id());
        if (is_array($t) && !empty($_GET['feito'])) {
            echo '<h2>' . ($t['dry'] ? 'Resultado da simulação (nada foi alterado)' : 'Resultado da aplicação') . '</h2>';
            if (empty($t['res']['ops'])) { echo '<p>Nenhum campo com destino e resposta para aplicar.</p>'; }
            else {
                echo '<table class="widefat striped"><thead><tr><th>De</th><th>Valor</th><th>' . ($t['dry'] ? 'O que fará' : 'Resultado') . '</th></tr></thead><tbody>';
                foreach ($t['res']['ops'] as $op) {
                    echo '<tr><td>' . esc_html($op['dest']) . '</td><td>' . esc_html(isset($op['valor']) ? mb_substr((string)$op['valor'], 0, 200) : '') . '</td><td>' . esc_html(isset($op['resultado']) ? $op['resultado'] : 'gravará') . '</td></tr>';
                }
                echo '</tbody></table>';
            }
        }
        $log = get_option(MDC_Core::OPT_LOG);
        if (is_array($log) && !empty($log['linhas'])) {
            echo '<h3>Última aplicação (' . esc_html(wp_date('d/m/Y H:i', (int)$log['quando'])) . ')</h3><pre style="max-height:240px;overflow:auto;background:#fff;padding:8px;border:1px solid #ccd0d4">' . esc_html(implode("\n", $log['linhas'])) . '</pre>';
        }
    }

    private static function tab_config() {
        $e = (string)get_option(MDC_Core::OPT_NOTIFY);
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '">';
        echo '<input type="hidden" name="action" value="mdc_config">';
        wp_nonce_field('mdc_config');
        echo '<table class="form-table"><tr><th><label for="notify">E-mail que recebe o aviso quando o cliente finalizar</label></th><td><input type="email" id="notify" name="notify" class="regular-text" value="' . esc_attr($e) . '"></td></tr></table>';
        submit_button('Salvar');
        echo '</form><hr><h2>Apagar respostas</h2><p>Remove todas as respostas e arquivos enviados pelo cliente. O formulário continua configurado.</p>';
        echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" onsubmit="return confirm(\'Apagar todas as respostas e arquivos enviados? Isso não pode ser desfeito.\')">';
        echo '<input type="hidden" name="action" value="mdc_limpar">';
        wp_nonce_field('mdc_limpar');
        submit_button('Apagar todas as respostas', 'delete');
        echo '</form>';
    }
}
