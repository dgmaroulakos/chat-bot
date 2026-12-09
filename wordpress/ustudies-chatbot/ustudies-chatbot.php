<?php
/**
 * Plugin Name: U Studies Chatbot
 * Description: Βοηθός U Studies με αναζήτηση περιεχομένου και αιτήματα επανάκλησης.
 * Version: 1.0.0
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Update URI: https://github.com/dgmaroulakos/chat-bot
 */
defined('ABSPATH') || exit;

const USC_VERSION = '1.0.0';
const USC_MENU = [
    'voucher' => 'Voucher και επιδοτούμενα',
    'learning' => 'Εξ αποστάσεως κατάρτιση',
    'certification' => 'Πιστοποιήσεις και ΕΦΕΤ',
    'registration' => 'Εκδήλωση ενδιαφέροντος',
    'contact' => 'Επικοινωνία με γραμματεία',
];

require_once __DIR__ . '/storage.php';
require_once __DIR__ . '/visitor.php';
require_once __DIR__ . '/admin.php';
require_once __DIR__ . '/updates.php';
