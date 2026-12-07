<?php
if (!defined('ABSPATH')) { exit; }

/**
 * "Aplicar no site": grava as respostas nos campos do WordPress conforme o destino ("wp") de cada campo do esquema.
 * Sempre há uma simulação antes. Veja references/mapeamento-wp.md na skill para o formato dos destinos.
 */
class MDC_Apply {
    private static $blocked_options = array('siteurl', 'home', 'admin_email', 'users_can_register', 'default_role', 'active_plugins', 'template', 'stylesheet', 'blogname_x', 'mdc_codigo', 'mdc_schema');

    /** @return array{ops:array,log:array} */
    public static function run($dry = true) {
        $s = MDC_Core::schema();
        $log = array();
        $ops = array();
        if (!$s) { return array('ops' => array(), 'log' => array('Sem esquema importado.')); }
        $state = json_decode(wp_json_encode(MDC_Core::state()), true);
        $repeaters = array();
        $groups = array();

        foreach ($s['pages'] as $p) {
            foreach ($p['secoes'] as $si => $sec) {
                foreach ($sec['campos'] as $fi => $f) {
                    if (empty($f['wp']) || !is_array($f['wp'])) { continue; }
                    $m = $f['wp'];
                    $fk = $p['id'] . '.' . ($si + 1) . '.' . ($fi + 1);
                    if (isset($state['l'][$fk])) { continue; }
                    $n = MDC_Core::item_count($p['id'], $si, $fi, $f, $state);
                    for ($i = 0; $i < $n; $i++) {
                        $key = $fk . '.' . ($i + 1);
                        $val = self::value_of($f, $key, $state);
                        if ($val === null) { continue; }
                        $label = $p['nome'] . ' › ' . $sec['nome'] . ' › ' . $f['n'] . ($n > 1 ? ' #' . ($i + 1) : '');
                        $campo = isset($m['campo']) ? str_replace(array('{n}', '{i}'), array($i + 1, $i), (string)$m['campo']) : '';

                        if (!empty($m['grupo'])) {
                            $g = (string)$m['grupo'];
                            if (!isset($groups[$g])) { $groups[$g] = array('tipo' => isset($m['tipo_post']) ? (string)$m['tipo_post'] : 'post', 'status' => isset($m['status']) ? (string)$m['status'] : 'draft', 'itens' => array()); }
                            $groups[$g]['itens'][$i][] = array('campo' => $campo, 'val' => $val, 'label' => $label, 'f' => $f, 'key' => $key);
                            continue;
                        }
                        $post = isset($m['post']) ? (string)$m['post'] : 'option';
                        if (!empty($m['repeater'])) {
                            $rk = $post . '|' . $m['repeater'];
                            $sub = isset($m['sub']) ? (string)$m['sub'] : '';
                            $repeaters[$rk]['post'] = $post;
                            $repeaters[$rk]['nome'] = (string)$m['repeater'];
                            $repeaters[$rk]['linhas'][$i][$sub] = self::scalar($f, $val, $key, $m, $dry, $log);
                            $repeaters[$rk]['labels'][] = $label;
                            continue;
                        }
                        $ops[] = self::plan_single($f, $m, $post, $campo, $val, $key, $label, $dry, $log);
                    }
                }
            }
        }
        foreach ($repeaters as $rk => $r) {
            $rows = array_values($r['linhas']);
            $ops[] = array('dest' => 'ACF repeater "' . $r['nome'] . '" em ' . $r['post'] . ' (' . count($rows) . ' linhas)', 'valor' => wp_json_encode($rows, JSON_UNESCAPED_UNICODE), 'ok' => true,
                'exec' => function () use ($r, $rows) {
                    $pid = self::resolve_post($r['post']);
                    if ($pid === null) { return 'destino não encontrado'; }
                    if (!function_exists('update_field')) { return 'ACF não está ativo'; }
                    update_field($r['nome'], $rows, $pid === 'option' ? 'option' : $pid);
                    return true;
                });
        }
        foreach ($groups as $g => $gr) {
            foreach ($gr['itens'] as $i => $parts) {
                $ops[] = self::plan_group_item($g, $gr, $i, $parts, $dry, $log);
            }
        }

        if (!$dry) {
            foreach ($ops as $k => $op) {
                if (!empty($op['exec']) && is_callable($op['exec'])) {
                    $r = call_user_func($op['exec']);
                    $ops[$k]['resultado'] = ($r === true) ? 'aplicado' : (is_string($r) ? 'não aplicado: ' . $r : 'aplicado');
                    $ops[$k]['ok'] = ($r === true || !is_string($r));
                    $log[] = $op['dest'] . ' → ' . $ops[$k]['resultado'];
                }
            }
            update_option(MDC_Core::OPT_LOG, array('quando' => time(), 'linhas' => array_slice($log, 0, 500)), false);
        }
        foreach ($ops as $k => $op) { unset($ops[$k]['exec']); }
        return array('ops' => $ops, 'log' => $log);
    }

    /** Valor do item: texto, [texto, link] para botões, arquivo para imagens. */
    private static function value_of($f, $key, $state) {
        $k = isset($f['k']) ? $f['k'] : '';
        $v = isset($state['v'][$key]) ? $state['v'][$key] : array();
        if ($k === 'T' || $k === 'L') {
            $t = trim(isset($v['t']) ? $v['t'] : '');
            return $t === '' ? null : array('t' => $t);
        }
        if ($k === 'B') {
            $t = trim(isset($v['t']) ? $v['t'] : '');
            $u = trim(isset($v['u']) ? $v['u'] : '');
            return ($t === '' && $u === '') ? null : array('t' => $t, 'u' => $u, 'lk' => isset($f['lk']) ? $f['lk'] : null);
        }
        if ($k === 'I' || $k === 'C') {
            $rec = isset($state['f'][$key . '|c']) ? $state['f'][$key . '|c'] : null;
            return $rec ? array('arquivo' => $key . '|c', 'rec' => $rec) : null;
        }
        return null;
    }

    /** Valor simples (string ou id de anexo) para um valor estruturado. */
    private static function scalar($f, $val, $key, $m, $dry, &$log) {
        if (isset($val['arquivo'])) {
            if ($dry) { return '[imagem: ' . (isset($val['rec']['std']) ? $val['rec']['std'] : '') . ']'; }
            $id = self::attachment_for($val['arquivo'], $log);
            $fmt = isset($m['formato']) ? $m['formato'] : 'id';
            return $id ? ($fmt === 'url' ? wp_get_attachment_url($id) : $id) : '';
        }
        if (isset($val['u']) && isset($m['campo_link'])) { return $val['t']; }
        if (isset($val['u']) && $val['t'] === '' ) { return self::link_value($val); }
        return $val['t'];
    }

    private static function link_value($val) {
        $u = isset($val['u']) ? $val['u'] : '';
        $isInt = isset($val['lk']['t']) && $val['lk']['t'] === 'int';
        if ($isInt) {
            $q = new WP_Query(array('post_type' => 'page', 'title' => $u, 'posts_per_page' => 1, 'fields' => 'ids', 'post_status' => 'publish', 'no_found_rows' => true));
            if (!empty($q->posts)) { return get_permalink($q->posts[0]); }
            return $u;
        }
        return esc_url_raw($u);
    }

    private static function plan_single($f, $m, $post, $campo, $val, $key, $label, $dry, &$log) {
        $alvo = isset($m['alvo']) ? (string)$m['alvo'] : '';
        $desc = $alvo . ' ' . ($campo !== '' ? $campo : '') . ' ← ' . $post;
        $shown = self::shown($val);
        $op = array('dest' => $label . '  →  ' . $desc, 'valor' => $shown, 'ok' => true);
        $op['exec'] = function () use ($f, $m, $post, $campo, $val, $key, $alvo) {
            $log = array();
            $pid = self::resolve_post($post);
            if ($pid === null && $alvo !== 'option') { return 'destino "' . $post . '" não encontrado'; }
            $main = self::scalar($f, $val, $key, $m, false, $log);
            $ok = self::write($alvo, $campo, $main, $pid, $m);
            if ($ok !== true) { return $ok; }
            if (isset($val['u']) && !empty($m['campo_link'])) {
                $link = self::link_value($val);
                $ok = self::write($alvo, str_replace(array('{n}', '{i}'), '', (string)$m['campo_link']), $link, $pid, $m);
                if ($ok !== true) { return $ok; }
            }
            return true;
        };
        return $op;
    }

    private static function shown($val) {
        if (isset($val['arquivo'])) { return '[imagem ' . (isset($val['rec']['std']) ? $val['rec']['std'] : '') . ']'; }
        if (isset($val['u'])) { return $val['t'] . ' → ' . $val['u']; }
        return mb_substr($val['t'], 0, 140);
    }

    /** Grava em um destino. Retorna true ou uma mensagem de erro. */
    private static function write($alvo, $campo, $valor, $pid, $m) {
        switch ($alvo) {
            case 'acf':
                if ($campo === '') { return 'campo vazio'; }
                if (function_exists('update_field')) { update_field($campo, $valor, $pid === 'option' ? 'option' : $pid); return true; }
                if ($pid === 'option') { update_option($campo, $valor); return true; }
                update_post_meta($pid, $campo, $valor);
                return true;
            case 'meta':
                if ($campo === '' || !is_int($pid)) { return 'meta precisa de um post'; }
                update_post_meta($pid, $campo, $valor);
                return true;
            case 'option':
                if ($campo === '' || in_array($campo, self::$blocked_options, true)) { return 'opção não permitida'; }
                update_option($campo, $valor);
                return true;
            case 'post':
                if (!is_int($pid) || !in_array($campo, array('post_title', 'post_content', 'post_excerpt'), true)) { return 'campo de post inválido'; }
                $r = wp_update_post(array('ID' => $pid, $campo => wp_kses_post((string)$valor)), true);
                return is_wp_error($r) ? $r->get_error_message() : true;
            case 'thumbnail':
                if (!is_int($pid) || !$valor) { return 'sem imagem ou post'; }
                set_post_thumbnail($pid, (int)$valor);
                return true;
        }
        return 'destino desconhecido (' . $alvo . ')';
    }

    private static function plan_group_item($g, $gr, $i, $parts, $dry, &$log) {
        $labels = array();
        foreach ($parts as $p) { $labels[] = $p['campo'] . '=' . self::shown($p['val']); }
        $op = array('dest' => 'Criar/atualizar ' . $gr['tipo'] . ' "' . $g . '" #' . ($i + 1) . ' (' . $gr['status'] . ')', 'valor' => implode(' | ', $labels), 'ok' => true);
        $op['exec'] = function () use ($g, $gr, $i, $parts) {
            $chave = $g . '.' . ($i + 1);
            $found = get_posts(array('post_type' => $gr['tipo'], 'post_status' => 'any', 'meta_key' => '_mdc_chave', 'meta_value' => $chave, 'posts_per_page' => 1, 'fields' => 'ids'));
            $title = '';
            $log = array();
            foreach ($parts as $p) { if ($p['campo'] === 'post_title' && isset($p['val']['t'])) { $title = $p['val']['t']; } }
            if ($found) { $pid = (int)$found[0]; }
            else {
                $pid = wp_insert_post(array('post_type' => $gr['tipo'], 'post_status' => $gr['status'], 'post_title' => $title !== '' ? $title : 'Item ' . ($i + 1)), true);
                if (is_wp_error($pid)) { return $pid->get_error_message(); }
                update_post_meta($pid, '_mdc_chave', $chave);
            }
            foreach ($parts as $p) {
                $c = $p['campo'];
                $val = $p['val'];
                $scalar = self::scalar($p['f'], $val, $p['key'], array(), false, $log);
                if ($c === 'post_title' || $c === 'post_content' || $c === 'post_excerpt') { self::write('post', $c, $scalar, $pid, array()); }
                elseif ($c === 'thumbnail') { self::write('thumbnail', '', $scalar, $pid, array()); }
                elseif (strpos($c, 'meta:') === 0) { update_post_meta($pid, substr($c, 5), $scalar); }
                elseif (strpos($c, 'acf:') === 0) { self::write('acf', substr($c, 4), $scalar, $pid, array()); }
                elseif (strpos($c, 'tax:') === 0) { wp_set_object_terms($pid, array((string)$scalar), substr($c, 4), false); }
            }
            return true;
        };
        return $op;
    }

    /** "page:slug", "post:ID", "tipo:slug", "front" ou "option". Retorna int, "option" ou null. */
    private static function resolve_post($spec) {
        $spec = (string)$spec;
        if ($spec === 'option' || $spec === '') { return 'option'; }
        if ($spec === 'front') { $id = (int)get_option('page_on_front'); return $id ? $id : null; }
        if (strpos($spec, 'post:') === 0) { $id = (int)substr($spec, 5); return get_post($id) ? $id : null; }
        $parts = explode(':', $spec, 2);
        if (count($parts) === 2) {
            $type = $parts[0] === 'page' ? 'page' : $parts[0];
            $p = get_page_by_path($parts[1], OBJECT, $type);
            return $p ? (int)$p->ID : null;
        }
        return null;
    }

    /** Coloca a imagem na Biblioteca de mídia (uma vez) e devolve o ID do anexo. */
    private static function attachment_for($chave, &$log) {
        $row = MDC_Core::get_row($chave);
        if (!$row || $row['tipo'] !== 'f') { return 0; }
        $rec = json_decode($row['valor'], true);
        if (!is_array($rec) || empty($rec['path'])) { return 0; }
        if (!empty($rec['anexo_id']) && get_post((int)$rec['anexo_id'])) { return (int)$rec['anexo_id']; }
        $src = MDC_Core::dir() . '/' . $rec['path'];
        if (!file_exists($src)) { $log[] = 'Arquivo não encontrado: ' . $rec['path']; return 0; }
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
        $allow = function ($m) { $m['svg'] = 'image/svg+xml'; $m['webp'] = 'image/webp'; return $m; };
        add_filter('upload_mimes', $allow);
        $tmp = wp_tempnam($rec['std']);
        copy($src, $tmp);
        $id = media_handle_sideload(array('name' => $rec['std'], 'tmp_name' => $tmp), 0);
        remove_filter('upload_mimes', $allow);
        if (is_wp_error($id)) { @unlink($tmp); $log[] = 'Falha ao importar ' . $rec['std'] . ': ' . $id->get_error_message(); return 0; }
        $rec['anexo_id'] = (int)$id;
        MDC_Core::upsert($chave, 'f', wp_json_encode($rec, JSON_UNESCAPED_UNICODE));
        return (int)$id;
    }
}
