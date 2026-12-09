<?php
/**
 * Plugin Name: Site Chatbot
 * Description: Βοηθός ιστοτόπου με αναζήτηση περιεχομένου και αιτήματα επανάκλησης.
 * Version: 1.0.11
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Update URI: https://github.com/dgmaroulakos/chat-bot
 */
defined('ABSPATH') || exit;

const USC_VERSION = '1.0.11';
require_once __DIR__ . '/search.php';
require_once __DIR__ . '/storage.php';
require_once __DIR__ . '/visitor.php';
require_once __DIR__ . '/admin.php';
require_once __DIR__ . '/updates.php';
