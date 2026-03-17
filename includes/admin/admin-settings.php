<?php

function tiered_pricing_get_saved_tiers($product_id) {
    $tiers = get_post_meta($product_id, '_tiered_pricing', true);

    return is_array($tiers) ? $tiers : array();
}

function tiered_pricing_sanitize_tiers($raw_tiers) {
    if (! is_array($raw_tiers)) {
        return array();
    }

    $tiers = array();

    foreach ($raw_tiers as $tier) {
        if (! is_array($tier)) {
            continue;
        }

        if (empty($tier['min']) || empty($tier['price'])) {
            continue;
        }

        $tiers[] = array(
            'min'   => absint($tier['min']),
            'max'   => isset($tier['max']) && $tier['max'] !== '' ? absint($tier['max']) : '',
            'price' => wc_format_decimal($tier['price']),
        );
    }

    usort($tiers, function($a, $b) {
        return $a['min'] - $b['min'];
    });

    return $tiers;
}

function tiered_pricing_render_admin_rows($name_prefix, $tiers) {
    $tiers = ! empty($tiers) ? $tiers : array(
        array(
            'min' => 1,
            'max' => 10,
            'price' => '',
        ),
    );

    foreach ($tiers as $index => $tier) :
        ?>
        <tr class="tier-row">
            <td>
                <input type="number" min="1" name="<?php echo esc_attr($name_prefix); ?>[<?php echo esc_attr($index); ?>][min]" value="<?php echo esc_attr($tier['min']); ?>" class="short">
            </td>
            <td>
                <input type="number" min="1" name="<?php echo esc_attr($name_prefix); ?>[<?php echo esc_attr($index); ?>][max]" value="<?php echo esc_attr(isset($tier['max']) ? $tier['max'] : ''); ?>" class="short">
            </td>
            <td>
                <input type="text" name="<?php echo esc_attr($name_prefix); ?>[<?php echo esc_attr($index); ?>][price]" value="<?php echo esc_attr($tier['price']); ?>" class="short wc_input_price">
            </td>
            <td>
                <button type="button" class="button remove-tier"><?php _e('删除', 'tiered-pricing'); ?></button>
            </td>
        </tr>
        <?php
    endforeach;
}

function tiered_pricing_render_admin_table($name_prefix, $tiers, $container_class = '') {
    $row_template = '<tr class="tier-row">'
        . '<td><input type="number" min="1" name="' . esc_attr($name_prefix) . '[__INDEX__][min]" value="" class="short"></td>'
        . '<td><input type="number" min="1" name="' . esc_attr($name_prefix) . '[__INDEX__][max]" value="" class="short"></td>'
        . '<td><input type="text" name="' . esc_attr($name_prefix) . '[__INDEX__][price]" value="" class="short wc_input_price"></td>'
        . '<td><button type="button" class="button remove-tier">' . esc_html__('删除', 'tiered-pricing') . '</button></td>'
        . '</tr>';
    ?>
    <div class="tiered-pricing-table-container <?php echo esc_attr($container_class); ?>" data-row-template="<?php echo esc_attr($row_template); ?>">
        <table class="widefat tiered-pricing-table">
            <thead>
                <tr>
                    <th><?php _e('最小数量', 'tiered-pricing'); ?></th>
                    <th><?php _e('最大数量', 'tiered-pricing'); ?></th>
                    <th><?php _e('价格', 'tiered-pricing'); ?></th>
                    <th><?php _e('操作', 'tiered-pricing'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php tiered_pricing_render_admin_rows($name_prefix, $tiers); ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="4">
                        <button type="button" class="button add-tier"><?php _e('添加新阶梯', 'tiered-pricing'); ?></button>
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>
    <?php
}

// add settings to woocommerce product data panel
add_filter('woocommerce_product_data_tabs', 'add_tiered_pricing_tab');
function add_tiered_pricing_tab($tabs) {
    $tabs['tiered_pricing'] = array(
        'label'    => __('阶梯价格', 'tiered-pricing'),
        'target'   => 'tiered_pricing_data',
        'class'    => array(),
        'priority' => 100,
    );
    return $tabs;
}

// add panel content
add_action('woocommerce_product_data_panels', 'add_tiered_pricing_panel');
function add_tiered_pricing_panel() {
    global $post;
    
    // get saved tiered price data
    $tiers = tiered_pricing_get_saved_tiers($post->ID);
    
    ?>
    <div id="tiered_pricing_data" class="panel woocommerce_options_panel hidden">
        <div class="options_group">
            <p class="form-field">
                <label><?php _e('启用阶梯价格', 'tiered-pricing'); ?></label>
                <input type="checkbox" name="_enable_tiered_pricing" id="_enable_tiered_pricing" value="yes" <?php checked('yes', get_post_meta($post->ID, '_enable_tiered_pricing', true)); ?>>
            </p>
        </div>
        
        <?php tiered_pricing_render_admin_table('_tiered_pricing', $tiers); ?>
    </div>
    <?php
}

// save data
add_action('woocommerce_process_product_meta', 'save_tiered_pricing_data');
function save_tiered_pricing_data($post_id) {
    $enable_tiered_pricing = isset($_POST['_enable_tiered_pricing']) ? 'yes' : 'no';
    update_post_meta($post_id, '_enable_tiered_pricing', $enable_tiered_pricing);
    
    if (isset($_POST['_tiered_pricing'])) {
        $tiers = tiered_pricing_sanitize_tiers(wp_unslash($_POST['_tiered_pricing']));

        if (! empty($tiers)) {
            update_post_meta($post_id, '_tiered_pricing', $tiers);
        } else {
            delete_post_meta($post_id, '_tiered_pricing');
        }
    } else {
        delete_post_meta($post_id, '_tiered_pricing');
    }
}

add_action('woocommerce_product_after_variable_attributes', 'tiered_pricing_add_variation_fields', 10, 3);
function tiered_pricing_add_variation_fields($loop, $variation_data, $variation) {
    $variation_id = $variation->ID;
    $tiers = tiered_pricing_get_saved_tiers($variation_id);
    ?>
    <div class="form-row form-row-full tiered-pricing-variation-fields">
        <p>
            <label>
                <input type="checkbox" name="variable_enable_tiered_pricing[<?php echo esc_attr($loop); ?>]" value="yes" <?php checked('yes', get_post_meta($variation_id, '_enable_tiered_pricing', true)); ?>>
                <?php _e('启用阶梯价格', 'tiered-pricing'); ?>
            </label>
        </p>
        <?php tiered_pricing_render_admin_table('variable_tiered_pricing[' . $loop . ']', $tiers, 'tiered-pricing-variation-table'); ?>
    </div>
    <?php
}

add_action('woocommerce_save_product_variation', 'tiered_pricing_save_variation_data', 10, 2);
function tiered_pricing_save_variation_data($variation_id, $loop) {
    $enable_tiered_pricing = isset($_POST['variable_enable_tiered_pricing'][$loop]) ? 'yes' : 'no';
    update_post_meta($variation_id, '_enable_tiered_pricing', $enable_tiered_pricing);

    if (isset($_POST['variable_tiered_pricing'][$loop])) {
        $tiers = tiered_pricing_sanitize_tiers(wp_unslash($_POST['variable_tiered_pricing'][$loop]));

        if (! empty($tiers)) {
            update_post_meta($variation_id, '_tiered_pricing', $tiers);
        } else {
            delete_post_meta($variation_id, '_tiered_pricing');
        }

        return;
    }

    delete_post_meta($variation_id, '_tiered_pricing');
}

// add admin JS
add_action('admin_footer', 'tiered_pricing_admin_js');
function tiered_pricing_admin_js() {
    global $post;
    
    if ('product' !== get_post_type($post)) return;
    ?>
    <script type="text/javascript">
        jQuery(document).ready(function($) {
            $(document).on('click', '.add-tier', function() {
                var $container = $(this).closest('.tiered-pricing-table-container');
                var rowCount = $container.find('.tier-row').length;
                var template = $container.data('row-template');

                if (!template) {
                    return;
                }

                $container.find('.tiered-pricing-table tbody').append(
                    template.replace(/__INDEX__/g, rowCount)
                );
            });
            
            $(document).on('click', '.tiered-pricing-table .remove-tier', function() {
                var $table = $(this).closest('.tiered-pricing-table');

                if ($table.find('.tier-row').length > 1) {
                    $(this).closest('.tier-row').remove();
                } else {
                    alert('<?php _e("必须至少保留一个价格阶梯", "tiered-pricing"); ?>');
                }
            });
        });
    </script>
    <?php
}
