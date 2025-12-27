<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

$form_id = isset($_GET['form_id']) ? intval($_GET['form_id']) : 0;
$form_title = '';
$form_data = array();

if ($form_id > 0) {
    $form = get_post($form_id);
    if ($form && $form->post_type === 'fillable_form') {
        $form_title = $form->post_title;
        $form_data = get_post_meta($form_id, '_form_data', true);
        if (!is_array($form_data)) {
            $form_data = array();
        }
    }
}
?>

<div class="wrap fillable-forms-builder-wrap">
    <h1><?php echo $form_id > 0 ? esc_html__('Edit Form', 'fillable-forms') : esc_html__('Create New Form', 'fillable-forms'); ?></h1>

    <div class="fillable-forms-builder">
        <div class="fillable-forms-builder-header">
            <div class="form-title-section">
                <label for="form-title"><?php echo esc_html__('Form Title', 'fillable-forms'); ?></label>
                <input type="text" id="form-title" class="form-title-input" value="<?php echo esc_attr($form_title); ?>" placeholder="<?php echo esc_attr__('Enter form title...', 'fillable-forms'); ?>">
            </div>
            <div class="form-actions">
                <button type="button" class="button button-primary button-large" id="save-form">
                    <?php echo esc_html__('Save Form', 'fillable-forms'); ?>
                </button>
                <a href="<?php echo admin_url('admin.php?page=fillable-forms'); ?>" class="button button-large">
                    <?php echo esc_html__('Cancel', 'fillable-forms'); ?>
                </a>
            </div>
        </div>

        <div class="fillable-forms-builder-content">
            <div class="form-fields-panel">
                <h2><?php echo esc_html__('Form Fields', 'fillable-forms'); ?></h2>
                <div id="form-fields-container" class="form-fields-container">
                    <!-- Fields will be added here dynamically -->
                </div>
                <button type="button" class="button button-secondary add-field-btn" id="add-field-btn">
                    <?php echo esc_html__('+ Add Field', 'fillable-forms'); ?>
                </button>
            </div>

            <div class="field-types-panel">
                <h3><?php echo esc_html__('Available Field Types', 'fillable-forms'); ?></h3>
                <div class="field-types-list">
                    <button type="button" class="field-type-btn" data-type="text">
                        <span class="dashicons dashicons-editor-textcolor"></span>
                        <span><?php echo esc_html__('Text', 'fillable-forms'); ?></span>
                    </button>
                    <button type="button" class="field-type-btn" data-type="textarea">
                        <span class="dashicons dashicons-text"></span>
                        <span><?php echo esc_html__('Textarea', 'fillable-forms'); ?></span>
                    </button>
                    <button type="button" class="field-type-btn" data-type="select">
                        <span class="dashicons dashicons-menu"></span>
                        <span><?php echo esc_html__('Select', 'fillable-forms'); ?></span>
                    </button>
                    <button type="button" class="field-type-btn" data-type="radio">
                        <span class="dashicons dashicons-marker"></span>
                        <span><?php echo esc_html__('Radio', 'fillable-forms'); ?></span>
                    </button>
                    <button type="button" class="field-type-btn" data-type="checkbox">
                        <span class="dashicons dashicons-yes"></span>
                        <span><?php echo esc_html__('Checkbox', 'fillable-forms'); ?></span>
                    </button>
                    <button type="button" class="field-type-btn" data-type="date">
                        <span class="dashicons dashicons-calendar"></span>
                        <span><?php echo esc_html__('Date', 'fillable-forms'); ?></span>
                    </button>
                </div>

                <div class="field-types-info">
                    <h4><?php echo esc_html__('How to use:', 'fillable-forms'); ?></h4>
                    <ol>
                        <li><?php echo esc_html__('Click on a field type to add it to your form', 'fillable-forms'); ?></li>
                        <li><?php echo esc_html__('Configure the field label and options', 'fillable-forms'); ?></li>
                        <li><?php echo esc_html__('Drag fields to reorder them', 'fillable-forms'); ?></li>
                        <li><?php echo esc_html__('Save your form and copy the shortcode', 'fillable-forms'); ?></li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <input type="hidden" id="form-id" value="<?php echo esc_attr($form_id); ?>">
    <input type="hidden" id="form-data" value="<?php echo esc_attr(json_encode($form_data)); ?>">
</div>
