<?php
/**
 * Plugin Name: Mapa de Conteúdo
 * Description: Formulário online para o cliente preencher o conteúdo do site (textos, links, imagens e ícones), com banco compartilhado no WordPress e botão para aplicar o conteúdo nos campos do site.
 * Version: 1.1.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Alfama Web
 * License: GPLv2 or later
 * Text Domain: mapa-de-conteudo
 */
if (!defined('ABSPATH')) { exit; }

define('MDC_VERSION', '1.1.0');
define('MDC_DIR', plugin_dir_path(__FILE__));
define('MDC_URL', plugin_dir_url(__FILE__));

require_once MDC_DIR . 'includes/class-mdc-core.php';
require_once MDC_DIR . 'includes/class-mdc-rest.php';
require_once MDC_DIR . 'includes/class-mdc-front.php';
require_once MDC_DIR . 'includes/class-mdc-apply.php';
require_once MDC_DIR . 'includes/class-mdc-admin.php';

register_activation_hook(__FILE__, array('MDC_Core', 'activate'));

add_action('plugins_loaded', function () {
    MDC_REST::init();
    MDC_Front::init();
    if (is_admin()) {
        MDC_Admin::init();
    }
});
