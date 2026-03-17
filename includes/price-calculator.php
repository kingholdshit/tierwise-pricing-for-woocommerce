<?php

add_action('woocommerce_before_calculate_totals', 'apply_tiered_pricing', 10, 1);

function apply_tiered_pricing($cart) {
    if (! $cart instanceof WC_Cart) {
        return;
    }

    if (is_admin() && ! defined('DOING_AJAX')) {
        return;
    }

    foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
        if (empty($cart_item['data']) || ! is_object($cart_item['data'])) {
            continue;
        }

        $matched_price = tiered_pricing_get_matched_price($cart_item, (int) $cart_item['quantity']);

        if ($matched_price === null) {
            continue;
        }

        $cart->cart_contents[$cart_item_key]['data']->set_price($matched_price);
    }
}

function tiered_pricing_get_matched_price($cart_item, $quantity) {
    if ($quantity < 1) {
        return null;
    }

    foreach (tiered_pricing_get_cart_item_sources($cart_item) as $source_product_id) {
        $product_tiers = tiered_pricing_get_product_tiers($source_product_id, $cart_item);
        if (empty($product_tiers)) {
            continue;
        }

        $matched_price = tiered_pricing_match_price_from_tiers($product_tiers, $quantity);
        if ($matched_price !== null) {
            return $matched_price;
        }
    }

    return null;
}

function tiered_pricing_get_cart_item_sources($cart_item) {
    $sources = array();

    if (! empty($cart_item['variation_id'])) {
        $sources[] = (int) $cart_item['variation_id'];
    }

    if (! empty($cart_item['product_id'])) {
        $sources[] = (int) $cart_item['product_id'];
    }

    if (! empty($cart_item['data']) && is_object($cart_item['data']) && method_exists($cart_item['data'], 'get_id')) {
        $sources[] = (int) $cart_item['data']->get_id();
    }

    return array_values(array_unique(array_filter($sources)));
}

function tiered_pricing_get_product_tiers($product_id, $cart_item = array()) {
    if ($product_id < 1) {
        return array();
    }

    if ('yes' === get_post_meta($product_id, '_enable_tiered_pricing', true)) {
        $tiers = get_post_meta($product_id, '_tiered_pricing', true);
        $normalized_tiers = tiered_pricing_normalize_tiers($tiers);

        if (! empty($normalized_tiers)) {
            return $normalized_tiers;
        }
    }

    $legacy_tiers = array();

    if (! empty($cart_item['data']) && is_object($cart_item['data']) && method_exists($cart_item['data'], 'get_meta')) {
        $legacy_tiers = $cart_item['data']->get_meta('tiered_pricing', true);
    }

    if (empty($legacy_tiers)) {
        $legacy_tiers = get_post_meta($product_id, 'tiered_pricing', true);
    }

    return tiered_pricing_normalize_tiers($legacy_tiers);
}

function tiered_pricing_normalize_tiers($tiers) {
    if (! is_array($tiers)) {
        return array();
    }

    $normalized_tiers = array();

    foreach ($tiers as $tier) {
        if (! is_array($tier)) {
            continue;
        }

        if (isset($tier['min'], $tier['price'])) {
            $min = absint($tier['min']);
            $max = isset($tier['max']) && $tier['max'] !== '' ? absint($tier['max']) : 0;
            $price = wc_format_decimal($tier['price']);

            if ($min < 1 || $price === '') {
                continue;
            }

            $normalized_tiers[] = array(
                'min' => $min,
                'max' => $max,
                'price' => (float) $price,
            );

            continue;
        }

        if (isset($tier['qty'], $tier['price'])) {
            $min = absint($tier['qty']);
            $price = wc_format_decimal($tier['price']);

            if ($min < 1 || $price === '') {
                continue;
            }

            $normalized_tiers[] = array(
                'min' => $min,
                'max' => 0,
                'price' => (float) $price,
            );
        }
    }

    usort($normalized_tiers, function($left, $right) {
        return $left['min'] - $right['min'];
    });

    return $normalized_tiers;
}

function tiered_pricing_match_price_from_tiers($tiers, $quantity) {
    $matched_price = null;

    foreach ($tiers as $index => $tier) {
        $min = isset($tier['min']) ? (int) $tier['min'] : 0;
        $max = isset($tier['max']) ? (int) $tier['max'] : 0;

        if ($min < 1 || ! array_key_exists('price', $tier)) {
            continue;
        }

        if ($max > 0) {
            if ($quantity >= $min && $quantity <= $max) {
                return (float) $tier['price'];
            }

            continue;
        }

        $next_min = isset($tiers[$index + 1]['min']) ? (int) $tiers[$index + 1]['min'] : 0;
        if ($quantity >= $min && ($next_min === 0 || $quantity < $next_min)) {
            $matched_price = (float) $tier['price'];
        }
    }

    return $matched_price;
}
