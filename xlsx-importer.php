<?php
/**
 * Plugin Name:       Baza Simple XLSX Importer
 * Description:       Universal XLSX / CSV importer for any post type and meta fields.
 * Version:           1.3.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Tested up to:      6.7
 * Author:            Baza Developers: UDaemon, Navrocky
 * Author URI:        https://bazadevelopers.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       baza-xlsx-importer
 * Domain Path:       /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

define('XLSX_IMPORTER_VERSION', '1.3.0');
define('XLSX_IMPORTER_DIR',     __DIR__);
define('XLSX_IMPORTER_URL',     plugin_dir_url(__FILE__));

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/includes/class-xlsx-importer.php';

new Baza_Xlsx_Importer();
