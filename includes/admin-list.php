<?php
// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

$forms = get_posts(array(
    'post_type' => 'fillable_form',
    'posts_per_page' => -1,
    'orderby' => 'date',
    'order' => 'DESC',
));
?>

<div class="wrap">
    <h1 class="wp-heading-inline"><?php echo esc_html__('Fillable Forms', 'fillable-forms'); ?></h1>
    <a href="<?php echo admin_url('admin.php?page=fillable-forms-new'); ?>" class="page-title-action">
        <?php echo esc_html__('Add New', 'fillable-forms'); ?>
    </a>
    <hr class="wp-header-end">

    <?php if (empty($forms)) : ?>
        <div class="fillable-forms-empty-state">
            <h2><?php echo esc_html__('No forms yet', 'fillable-forms'); ?></h2>
            <p><?php echo esc_html__('Create your first fillable form to get started.', 'fillable-forms'); ?></p>
            <a href="<?php echo admin_url('admin.php?page=fillable-forms-new'); ?>" class="button button-primary">
                <?php echo esc_html__('Create Your First Form', 'fillable-forms'); ?>
            </a>
        </div>
    <?php else : ?>
        <table class="wp-list-table widefat fixed striped">
            <thead>
                <tr>
                    <th scope="col" class="column-title column-primary"><?php echo esc_html__('Form Name', 'fillable-forms'); ?></th>
                    <th scope="col" class="column-shortcode"><?php echo esc_html__('Shortcode', 'fillable-forms'); ?></th>
                    <th scope="col" class="column-fields"><?php echo esc_html__('Fields', 'fillable-forms'); ?></th>
                    <th scope="col" class="column-date"><?php echo esc_html__('Date', 'fillable-forms'); ?></th>
                    <th scope="col" class="column-actions"><?php echo esc_html__('Actions', 'fillable-forms'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($forms as $form) :
                    $form_data = get_post_meta($form->ID, '_form_data', true);
                    $field_count = is_array($form_data) ? count($form_data) : 0;
                ?>
                    <tr>
                        <td class="column-title column-primary" data-colname="Form Name">
                            <strong><?php echo esc_html($form->post_title); ?></strong>
                        </td>
                        <td class="column-shortcode" data-colname="Shortcode">
                            <code>[fillable_form id="<?php echo esc_attr($form->ID); ?>"]</code>
                        </td>
                        <td class="column-fields" data-colname="Fields">
                            <?php echo esc_html($field_count); ?> fields
                        </td>
                        <td class="column-date" data-colname="Date">
                            <?php echo esc_html(get_the_date('', $form)); ?>
                        </td>
                        <td class="column-actions" data-colname="Actions">
                            <a href="<?php echo admin_url('admin.php?page=fillable-forms-new&form_id=' . $form->ID); ?>" class="button button-small">
                                <?php echo esc_html__('Edit', 'fillable-forms'); ?>
                            </a>
                            <button class="button button-small fillable-forms-delete" data-form-id="<?php echo esc_attr($form->ID); ?>">
                                <?php echo esc_html__('Delete', 'fillable-forms'); ?>
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
