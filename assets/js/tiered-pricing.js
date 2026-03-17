jQuery(document).ready(function ($) {
    function getWrapperForElement(element) {
        var $element = $(element);
        var $summary = $element.closest('.summary, .product, form.cart, form.variations_form');
        var $wrapper = $summary.find('.tiered-pricing-wrapper').first();

        if (!$wrapper.length) {
            $wrapper = $('.tiered-pricing-wrapper').first();
        }

        return $wrapper;
    }

    function getQuantityInput($wrapper) {
        var $scope = $wrapper.closest('.summary, .product');
        var $qtyInput = $scope.find('form.cart input.qty:enabled:visible, form.variations_form input.qty:enabled:visible').first();

        if (!$qtyInput.length) {
            $qtyInput = $('form.cart input.qty:enabled:visible, form.variations_form input.qty:enabled:visible').first();
        }

        return $qtyInput;
    }

    function getQuantity($wrapper) {
        var $qtyInput = getQuantityInput($wrapper);

        return parseInt($qtyInput.val(), 10) || 1;
    }

    function scheduleHighlightForElement(element) {
        var $wrapper = getWrapperForElement(element);

        window.setTimeout(function () {
            highlightTier($wrapper);
        }, 0);
    }

    function renderTierRows($wrapper, tiers) {
        var rowsHtml = '';
        var i;

        for (i = 0; i < tiers.length; i += 1) {
            rowsHtml += '<tr data-min="' + tiers[i].min + '" data-max="' + (tiers[i].max || '') + '">';
            rowsHtml += '<td>' + tiers[i].label + '</td>';
            rowsHtml += '<td>' + tiers[i].price_html + '</td>';
            rowsHtml += '</tr>';
        }

        $wrapper.find('.tiered-pricing-table tbody').html(rowsHtml);
        $wrapper.toggle(tiers.length > 0);
        highlightTier($wrapper);
    }

    function highlightTier($scope) {
        var $wrapper = $scope && $scope.length ? $scope : $('.tiered-pricing-wrapper').first();
        var quantity = getQuantity($wrapper);
        var tierRows = $wrapper.find('.tiered-pricing-table tbody tr');

        // reset all rows
        tierRows.removeClass('active-tier');

        // find matching row(s)
        tierRows.each(function () {
            var min = parseInt($(this).data('min')) || 0;
            var max = parseInt($(this).data('max')) || Infinity;

            if (quantity >= min && quantity <= max) {
                $(this).addClass('active-tier');
                return false; // exit loop after match is found
            }
        });
    }

    function getDefaultTiers($wrapper) {
        var tiers = $wrapper.attr('data-default-tiers');

        if (!tiers) {
            return [];
        }

        try {
            return JSON.parse(tiers);
        } catch (error) {
            return [];
        }
    }

    function bindVariationEvents() {
        $('form.variations_form').each(function () {
            var $form = $(this);
            var $wrapper = getWrapperForElement($form);

            if (!$wrapper.length) {
                return;
            }

            $form.on('found_variation', function (event, variation) {
                var tiers = variation && variation.tiered_pricing_tiers ? variation.tiered_pricing_tiers : [];

                if (!tiers.length) {
                    tiers = getDefaultTiers($wrapper);
                }

                renderTierRows($wrapper, tiers);
            });

            $form.on('reset_data hide_variation', function () {
                renderTierRows($wrapper, getDefaultTiers($wrapper));
            });
        });
    }

    $('.tiered-pricing-wrapper').each(function () {
        highlightTier($(this));
    });
    bindVariationEvents();

    // monitor quantity changes
    $('body').on('change input', 'input.qty', function () {
        highlightTier(getWrapperForElement(this));
    });

    $('body').on('click', '.quantity .plus, .quantity .minus, .qty-plus, .qty-minus, [data-quantity="plus"], [data-quantity="minus"]', function () {
        scheduleHighlightForElement(this);
    });

    // handle cases where themes dynamically load quantity inputs
    $(document).ajaxComplete(function () {
        $('.tiered-pricing-wrapper').each(function () {
            highlightTier($(this));
        });
    });
});
