<?php
add_filter('woocommerce_available_variation', 'tiered_pricing_add_variation_data', 10, 3);
function tiered_pricing_add_variation_data($data, $product, $variation) {
    $tiers = tiered_pricing_get_product_tiers($variation->get_id());

    $data['tiered_pricing_tiers'] = tiered_pricing_prepare_display_tiers($tiers);
    $data['tiered_pricing_enabled'] = ! empty($data['tiered_pricing_tiers']);

    return $data;
}

function tiered_pricing_prepare_display_tiers($tiers) {
    if (! is_array($tiers)) {
        return array();
    }

    $display_tiers = array();

    foreach ($tiers as $tier) {
        if (! isset($tier['min'], $tier['price'])) {
            continue;
        }

        $min = absint($tier['min']);
        $max = isset($tier['max']) && $tier['max'] !== '' ? absint($tier['max']) : '';

        if ($min < 1) {
            continue;
        }

        if ($max === '') {
            $label = sprintf('%s+', $min);
        } elseif ($max === $min) {
            $label = (string) $min;
        } elseif ($max > $min) {
            $label = sprintf('%s - %s', $min, $max);
        } else {
            $label = sprintf('%s+', $min);
        }

        $display_tiers[] = array(
            'min' => $min,
            'max' => $max,
            'label' => $label,
            'price_html' => wc_price($tier['price']),
        );
    }

    return $display_tiers;
}

function tiered_pricing_product_has_variation_tiers($product) {
    if (! $product || ! $product->is_type('variable')) {
        return false;
    }

    foreach ($product->get_children() as $child_id) {
        if (! empty(tiered_pricing_get_product_tiers($child_id))) {
            return true;
        }
    }

    return false;
}

function tiered_pricing_render_display_rows($tiers) {
    foreach ($tiers as $tier) :
        ?>
        <tr data-min="<?php echo esc_attr($tier['min']); ?>" data-max="<?php echo esc_attr($tier['max']); ?>">
            <td><?php echo esc_html($tier['label']); ?></td>
            <td><?php echo wp_kses_post($tier['price_html']); ?></td>
        </tr>
        <?php
    endforeach;
}

// display tiered pricing table on product page
add_action('woocommerce_before_add_to_cart_button', 'display_tiered_pricing_table');
function display_tiered_pricing_table() {
    global $product;

    if (! $product) {
        return;
    }

    $default_tiers = tiered_pricing_prepare_display_tiers(tiered_pricing_get_product_tiers($product->get_id()));
    $has_variation_tiers = tiered_pricing_product_has_variation_tiers($product);

    if (empty($default_tiers) && ! $has_variation_tiers) {
        return;
    }

    wp_enqueue_script('tiered-pricing-js');
    wp_enqueue_style('tiered-pricing-css');

    $wrapper_style = empty($default_tiers) ? ' style="display:none;"' : '';
    ?>
<!-- tiered pricing table -->
    <div class="tiered-pricing-wrapper" data-default-tiers="<?php echo esc_attr(wp_json_encode($default_tiers)); ?>"<?php echo $wrapper_style; ?>>
        <table class="tiered-pricing-table">
            <thead>
                <tr>
                    <th><?php _e('quantity', 'tiered-pricing'); ?></th>
                    <th><?php _e('price', 'tiered-pricing'); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php tiered_pricing_render_display_rows($default_tiers); ?>
            </tbody>
        </table>
    </div>
    <?php
}
