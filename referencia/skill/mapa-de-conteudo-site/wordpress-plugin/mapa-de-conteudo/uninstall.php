<?php
// Remove os dados do plugin ao excluí-lo pelo painel do WordPress.
if (!defined('WP_UNINSTALL_PLUGIN')) { exit; }
global $wpdb;
$wpdb->query('DROP TABLE IF EXISTS ' . $wpdb->prefix . 'mdc_respostas');
foreach (array('mdc_schema', 'mdc_codigo', 'mdc_status', 'mdc_notify_email', 'mdc_log') as $opt) {
    delete_option($opt);
}
$up = wp_upload_dir();
$dir = $up['basedir'] . '/mapa-de-conteudo';
if (is_dir($dir)) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) { $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname()); }
    @rmdir($dir);
}
