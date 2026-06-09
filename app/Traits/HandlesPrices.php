<?php

namespace App\Traits;

trait HandlesPrices
{
    /**
     * Initialize the trait
     */
    public function initializeHandlesPrices()
    {
        // Get price attributes from database as they are (integers)
        $this->casts = array_merge($this->casts ?? [], [
            'price' => 'integer',
            'base_price' => 'integer',
            'price_adjustment' => 'integer',
        ]);
    }
    

    /**
     * Format price for display (e.g., 500 to 5.00)
     */
    public function formatPrice($price)
    {
        if (empty($price)) {
            return '0.00';
        }
        
        $decimal = $price / 100;
        return sprintf('%.2f', $decimal);
    }

    /**
     * Format menu prices in Zeoniq response
     */
    public function formatMenuPrices(array &$menu): void
    {
        if (isset($menu['OrderMenus'][0]['MenuSets'])) {
            foreach ($menu['OrderMenus'][0]['MenuSets'] as &$menuSet) {
                if (isset($menuSet['MenuCatgs'])) {
                    foreach ($menuSet['MenuCatgs'] as &$category) {
                        if (isset($category['MenuItems'])) {
                            foreach ($category['MenuItems'] as &$item) {
                                if (isset($item['BasePrice'])) {
                                    $item['BasePrice'] = $this->formatPrice($item['BasePrice']);
                                }
                                // Format modifier prices if they exist
                                if (isset($item['ModifierGrps'])) {
                                    foreach ($item['ModifierGrps'] as &$modifierGroup) {
                                        if (isset($modifierGroup['Modifiers'])) {
                                            foreach ($modifierGroup['Modifiers'] as &$modifier) {
                                                if (isset($modifier['Price'])) {
                                                    $modifier['Price'] = $this->formatPrice($modifier['Price']);
                                                }
                                                // Handle sub-modifier groups if they exist
                                                if (isset($modifier['SubModifierGrps'])) {
                                                    foreach ($modifier['SubModifierGrps'] as &$subModifierGroup) {
                                                        if (isset($subModifierGroup['Modifiers'])) {
                                                            foreach ($subModifierGroup['Modifiers'] as &$subModifier) {
                                                                if (isset($subModifier['Price'])) {
                                                                    $subModifier['Price'] = $this->formatPrice($subModifier['Price']);
                                                                }
                                                            }
                                                        }
                                                    }
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }
} 