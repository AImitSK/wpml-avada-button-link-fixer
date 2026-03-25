<?php
/**
 * WPML Avada Button Link Fixer – Uninstall
 *
 * Fired when the plugin is deleted via the WordPress admin.
 *
 * @package WPML_Avada_Button_Link_Fixer
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// This plugin does not create options, custom tables, or transients.
// Changes made to post_content are intentional and permanent.
