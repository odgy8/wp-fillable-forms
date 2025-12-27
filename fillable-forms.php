<?php
/**
 * Plugin Name: Fillable Forms
 * Plugin URI: https://github.com/ODGY/wp-fillable-forms
 * Description: Create accessible, fillable forms that users can fill out, print, download as PDF, and email. Perfect for charities and organizations serving people with health conditions.
 * Version: 1.0.0
 * Author: ODGY
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: fillable-forms
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('FILLABLE_FORMS_VERSION', '1.0.0');
define('FILLABLE_FORMS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('FILLABLE_FORMS_PLUGIN_URL', plugin_dir_url(__FILE__));

class Fillable_Forms {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->init_hooks();
    }

    private function init_hooks() {
        // Register custom post type
        add_action('init', array($this, 'register_form_post_type'));

        // Add admin menu
        add_action('admin_menu', array($this, 'add_admin_menu'));

        // Enqueue admin scripts and styles
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));

        // Enqueue front-end scripts and styles
        add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));

        // Register shortcode
        add_shortcode('fillable_form', array($this, 'render_form_shortcode'));

        // AJAX handlers for saving forms
        add_action('wp_ajax_save_fillable_form', array($this, 'ajax_save_form'));
        add_action('wp_ajax_delete_fillable_form', array($this, 'ajax_delete_form'));
    }

    public function register_form_post_type() {
        $labels = array(
            'name'               => _x('Fillable Forms', 'post type general name', 'fillable-forms'),
            'singular_name'      => _x('Form', 'post type singular name', 'fillable-forms'),
            'menu_name'          => _x('Fillable Forms', 'admin menu', 'fillable-forms'),
            'name_admin_bar'     => _x('Form', 'add new on admin bar', 'fillable-forms'),
            'add_new'            => _x('Add New', 'form', 'fillable-forms'),
            'add_new_item'       => __('Add New Form', 'fillable-forms'),
            'new_item'           => __('New Form', 'fillable-forms'),
            'edit_item'          => __('Edit Form', 'fillable-forms'),
            'view_item'          => __('View Form', 'fillable-forms'),
            'all_items'          => __('All Forms', 'fillable-forms'),
            'search_items'       => __('Search Forms', 'fillable-forms'),
            'not_found'          => __('No forms found.', 'fillable-forms'),
            'not_found_in_trash' => __('No forms found in Trash.', 'fillable-forms')
        );

        $args = array(
            'labels'             => $labels,
            'public'             => false,
            'publicly_queryable' => false,
            'show_ui'            => true,
            'show_in_menu'       => false,
            'query_var'          => false,
            'rewrite'            => false,
            'capability_type'    => 'post',
            'has_archive'        => false,
            'hierarchical'       => false,
            'menu_position'      => null,
            'supports'           => array('title'),
            'show_in_rest'       => false,
        );

        register_post_type('fillable_form', $args);
    }

    public function add_admin_menu() {
        add_menu_page(
            __('Fillable Forms', 'fillable-forms'),
            __('Fillable Forms', 'fillable-forms'),
            'manage_options',
            'fillable-forms',
            array($this, 'render_admin_page'),
            'dashicons-edit-page',
            30
        );

        add_submenu_page(
            'fillable-forms',
            __('All Forms', 'fillable-forms'),
            __('All Forms', 'fillable-forms'),
            'manage_options',
            'fillable-forms',
            array($this, 'render_admin_page')
        );

        add_submenu_page(
            'fillable-forms',
            __('Add New Form', 'fillable-forms'),
            __('Add New Form', 'fillable-forms'),
            'manage_options',
            'fillable-forms-new',
            array($this, 'render_form_builder')
        );
    }

    public function enqueue_admin_assets($hook) {
        if (strpos($hook, 'fillable-forms') === false) {
            return;
        }

        wp_enqueue_style(
            'fillable-forms-admin',
            FILLABLE_FORMS_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            FILLABLE_FORMS_VERSION
        );

        wp_enqueue_script(
            'fillable-forms-admin',
            FILLABLE_FORMS_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery'),
            FILLABLE_FORMS_VERSION,
            true
        );

        wp_localize_script('fillable-forms-admin', 'fillableFormsAdmin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('fillable_forms_admin'),
        ));
    }

    public function enqueue_frontend_assets() {
        wp_enqueue_style(
            'flatpickr',
            'https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css',
            array(),
            '4.6.13'
        );

        wp_enqueue_style(
            'fillable-forms-frontend',
            FILLABLE_FORMS_PLUGIN_URL . 'assets/css/frontend.css',
            array('flatpickr'),
            FILLABLE_FORMS_VERSION
        );

        wp_enqueue_script(
            'flatpickr',
            'https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js',
            array('jquery'),
            '4.6.13',
            true
        );

        wp_enqueue_script(
            'jspdf',
            'https://cdn.jsdelivr.net/npm/jspdf@2.5.1/dist/jspdf.umd.min.js',
            array(),
            '2.5.1',
            true
        );

        wp_enqueue_script(
            'fillable-forms-frontend',
            FILLABLE_FORMS_PLUGIN_URL . 'assets/js/frontend.js',
            array('jquery', 'flatpickr', 'jspdf'),
            FILLABLE_FORMS_VERSION,
            true
        );

        wp_localize_script('fillable-forms-frontend', 'fillableFormsFrontend', array(
            'privacy_url' => 'https://astriid.org/privacy-policy/',
        ));
    }

    public function render_admin_page() {
        require_once FILLABLE_FORMS_PLUGIN_DIR . 'includes/admin-list.php';
    }

    public function render_form_builder() {
        require_once FILLABLE_FORMS_PLUGIN_DIR . 'includes/form-builder.php';
    }

    public function render_form_shortcode($atts) {
        $atts = shortcode_atts(array(
            'id' => 0,
        ), $atts, 'fillable_form');

        $form_id = intval($atts['id']);

        if ($form_id === 0) {
            return '<p>Please specify a form ID.</p>';
        }

        $form = get_post($form_id);

        if (!$form || $form->post_type !== 'fillable_form') {
            return '<p>Form not found.</p>';
        }

        $form_data = get_post_meta($form_id, '_form_data', true);

        if (empty($form_data)) {
            return '<p>Form has no fields.</p>';
        }

        ob_start();
        require FILLABLE_FORMS_PLUGIN_DIR . 'includes/form-display.php';
        return ob_get_clean();
    }

    private function sanitize_form_data($data) {
        if (!is_array($data)) {
            return array();
        }

        $sanitized = array();
        foreach ($data as $field) {
            if (!is_array($field)) {
                continue;
            }

            $sanitized_field = array(
                'type' => isset($field['type']) ? sanitize_text_field($field['type']) : '',
                'label' => isset($field['label']) ? sanitize_text_field($field['label']) : '',
                'options' => array()
            );

            if (isset($field['options']) && is_array($field['options'])) {
                foreach ($field['options'] as $option) {
                    $sanitized_field['options'][] = sanitize_text_field($option);
                }
            }

            $sanitized[] = $sanitized_field;
        }

        return $sanitized;
    }

    public function ajax_save_form() {
        check_ajax_referer('fillable_forms_admin', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        $form_id = isset($_POST['form_id']) ? intval($_POST['form_id']) : 0;
        $form_title = isset($_POST['form_title']) ? sanitize_text_field($_POST['form_title']) : '';
        $form_data = isset($_POST['form_data']) ? $this->sanitize_form_data($_POST['form_data']) : array();

        if (empty($form_title)) {
            wp_send_json_error('Form title is required');
        }

        $post_data = array(
            'post_title'  => $form_title,
            'post_type'   => 'fillable_form',
            'post_status' => 'publish',
        );

        if ($form_id > 0) {
            $post_data['ID'] = $form_id;
            $result = wp_update_post($post_data);
        } else {
            $result = wp_insert_post($post_data);
        }

        if (is_wp_error($result)) {
            wp_send_json_error($result->get_error_message());
        }

        update_post_meta($result, '_form_data', $form_data);

        wp_send_json_success(array(
            'form_id' => $result,
            'message' => 'Form saved successfully',
        ));
    }

    public function ajax_delete_form() {
        check_ajax_referer('fillable_forms_admin', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error('Unauthorized');
        }

        $form_id = isset($_POST['form_id']) ? intval($_POST['form_id']) : 0;

        if ($form_id === 0) {
            wp_send_json_error('Invalid form ID');
        }

        $result = wp_delete_post($form_id, true);

        if ($result) {
            wp_send_json_success('Form deleted successfully');
        } else {
            wp_send_json_error('Failed to delete form');
        }
    }
}

// Initialise the plugin
function fillable_forms_init() {
    return Fillable_Forms::get_instance();
}

add_action('plugins_loaded', 'fillable_forms_init');
