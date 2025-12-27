<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// $form and $form_data are available from the shortcode function
?>

<div class="fillable-form-container" id="fillable-form-<?php echo esc_attr($form_id); ?>" data-form-id="<?php echo esc_attr($form_id); ?>" data-form-title="<?php echo esc_attr($form->post_title); ?>">
    <div class="fillable-form-header">
        <h2 class="fillable-form-title"><?php echo esc_html($form->post_title); ?></h2>
        <div class="fillable-form-actions">
            <button type="button" class="fillable-form-btn fillable-form-btn-secondary" id="clear-form-<?php echo esc_attr($form_id); ?>" aria-label="Clear all form fields">
                <span class="btn-icon">&#x21bb;</span>
                <span class="btn-text">Clear</span>
            </button>
            <button type="button" class="fillable-form-btn fillable-form-btn-secondary" id="print-form-<?php echo esc_attr($form_id); ?>" aria-label="Print this form">
                <span class="btn-icon">&#x1F5B6;</span>
                <span class="btn-text">Print</span>
            </button>
            <button type="button" class="fillable-form-btn fillable-form-btn-primary" id="download-pdf-<?php echo esc_attr($form_id); ?>" aria-label="Download form as PDF">
                <span class="btn-icon">&#x2193;</span>
                <span class="btn-text">Download PDF</span>
            </button>
            <button type="button" class="fillable-form-btn fillable-form-btn-primary" id="email-form-<?php echo esc_attr($form_id); ?>" aria-label="Email this form">
                <span class="btn-icon">&#x2709;</span>
                <span class="btn-text">Email</span>
            </button>
        </div>
    </div>

    <div class="fillable-form-notice" role="status" aria-live="polite"></div>

    <form class="fillable-form" id="form-<?php echo esc_attr($form_id); ?>" autocomplete="on">
        <?php foreach ($form_data as $index => $field) :
            $field_id = 'field-' . $form_id . '-' . $index;
            $field_type = isset($field['type']) ? $field['type'] : 'text';
            $field_label = isset($field['label']) ? $field['label'] : '';
            $field_options = isset($field['options']) ? $field['options'] : array();
        ?>
            <div class="fillable-form-field fillable-form-field-<?php echo esc_attr($field_type); ?>">
                <label for="<?php echo esc_attr($field_id); ?>" class="fillable-form-label">
                    <?php echo esc_html($field_label); ?>
                </label>

                <?php if ($field_type === 'text') : ?>
                    <input
                        type="text"
                        id="<?php echo esc_attr($field_id); ?>"
                        name="<?php echo esc_attr($field_id); ?>"
                        class="fillable-form-input"
                    >

                <?php elseif ($field_type === 'textarea') : ?>
                    <textarea
                        id="<?php echo esc_attr($field_id); ?>"
                        name="<?php echo esc_attr($field_id); ?>"
                        class="fillable-form-textarea"
                        rows="4"
                    ></textarea>

                <?php elseif ($field_type === 'select') : ?>
                    <select
                        id="<?php echo esc_attr($field_id); ?>"
                        name="<?php echo esc_attr($field_id); ?>"
                        class="fillable-form-select"
                    >
                        <option value="">-- Select an option --</option>
                        <?php foreach ($field_options as $option) : ?>
                            <option value="<?php echo esc_attr($option); ?>"><?php echo esc_html($option); ?></option>
                        <?php endforeach; ?>
                    </select>

                <?php elseif ($field_type === 'radio') : ?>
                    <div class="fillable-form-radio-group" role="radiogroup" aria-labelledby="<?php echo esc_attr($field_id); ?>-label">
                        <?php foreach ($field_options as $opt_index => $option) : ?>
                            <label class="fillable-form-radio-label">
                                <input
                                    type="radio"
                                    name="<?php echo esc_attr($field_id); ?>"
                                    value="<?php echo esc_attr($option); ?>"
                                    class="fillable-form-radio"
                                >
                                <span><?php echo esc_html($option); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                <?php elseif ($field_type === 'checkbox') : ?>
                    <div class="fillable-form-checkbox-group" role="group" aria-labelledby="<?php echo esc_attr($field_id); ?>-label">
                        <?php foreach ($field_options as $opt_index => $option) : ?>
                            <label class="fillable-form-checkbox-label">
                                <input
                                    type="checkbox"
                                    name="<?php echo esc_attr($field_id); ?>[]"
                                    value="<?php echo esc_attr($option); ?>"
                                    class="fillable-form-checkbox"
                                >
                                <span><?php echo esc_html($option); ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>

                <?php elseif ($field_type === 'date') : ?>
                    <input
                        type="text"
                        id="<?php echo esc_attr($field_id); ?>"
                        name="<?php echo esc_attr($field_id); ?>"
                        class="fillable-form-input fillable-form-datepicker"
                        placeholder="Select date"
                    >
                <?php endif; ?>
            </div>
        <?php endforeach; ?>

        <div class="fillable-form-footer">
            <p class="fillable-form-privacy-notice">
                This form does not store data on the server. All data is saved locally in your browser.
                Please read our <a href="https://astriid.org/privacy-policy/" target="_blank" rel="noopener noreferrer">privacy policy</a> for more information.
            </p>
        </div>
    </form>

    <div class="fillable-form-autosave-status" role="status" aria-live="polite">
        <span class="autosave-icon">&#x1F4BE;</span>
        <span class="autosave-text">Form auto-saved locally</span>
    </div>
</div>
