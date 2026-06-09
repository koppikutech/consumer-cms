<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Http\Traits\SystemSettingTrait;

class AdminTemplateProvider extends ServiceProvider
{
    use SystemSettingTrait;

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        view()->composer(['admin.layouts.base', 'admin.layouts.auth', ], function ($view) {
            /*global variables*/
            $seo_meta = $this->getSeoMeta();
            $system_settings = $this->getSystemSettings();
            $logged_user = auth()->user();
            $logged_in = auth()->check();
            /*global variables*/

            $admin_primary_nav = $this->getAdminNav();
            $admin_template = $this->getAdminConfig($seo_meta);

            $view->with(compact(
                'admin_template',
                'system_settings',
                'logged_user',
                'logged_in',
                'admin_primary_nav'
            ));
        });
    }

    private function getAdminNav()
    {
        $navigation = [
            [
                'name' => 'Dashboard',
                'url' => url('admin/dashboard'),
                'icon' => 'fa fa-dashboard'
            ],
        ];

        if (auth()->check()) {

            // if ($this->hasCrudAccessFor('Discount')) {
            //     array_push($navigation, [
            //         'name' => 'Discounts',
            //         'url' => url('admin/discounts'),
            //         'icon' => 'fa fa-ticket'
            //     ]);
            // }

             if ($this->hasCrudAccessFor('BannerImage')) {
                array_push($navigation, [
                    'name' => 'Banner Images',
                    'url' => url('admin/bannerimages'),
                    'icon' => 'fa fa-image'
                ]);
            }

            // if ($this->hasCrudAccessFor('Currency')) {
            //     array_push($navigation, [
            //         'name' => 'Currencies',
            //         'url' => url('admin/currencies'),
            //         'icon' => 'fa fa-money'
            //     ]);
            // }

            if ($this->hasCrudAccessFor('Location')) {
                array_push($navigation, [
                    'name' => 'Locations',
                    'url' => url('admin/locations'),
                    'icon' => 'fa fa-map'
                ]);
            }

            if ($this->hasCrudAccessFor('Customer')) {
                array_push($navigation, [
                    'name' => 'Customers',
                    'url' => url('admin/customers'),
                    'icon' => 'fa fa-users'
                ]);
            }

            if ($this->hasCrudAccessFor('Transaction')) {
                array_push($navigation, [
                    'name' => 'Transactions',
                    'url' => url('admin/transactions'),
                    'icon' => 'fa fa-shopping-cart'
                ]);
            }

            // if ($this->hasCrudAccessFor('POS Device')) {
            //     array_push($navigation, [
            //         'name' => 'POS Device',
            //         'url' => url('admin/pos_devices'),
            //         'icon' => 'fa fa-mobile-phone'
            //     ]);
            // }

            if ( $this->hasCrudAccessFor('Voucher Type') || $this->hasCrudAccessFor('Voucher') ) {

                $voucher_management = [];

                if ($this->hasCrudAccessFor('Voucher Type')) {
                    array_push($voucher_management, [
                        'name' => 'Voucher Types',
                        'url' => url('admin/z_voucher_types')
                    ]);
                }

                if ($this->hasCrudAccessFor('Voucher')) {
                    array_push($voucher_management, [
                        'name' => 'Vouchers List',
                        'url' => url('admin/z_vouchers')
                    ]);
                }

                if ($this->hasCrudAccessFor('Voucher')) {
                    array_push($voucher_management, [
                        'name' => 'Discounts List',
                        'url' => url('admin/z_discounts')
                    ]);
                }

                if ($this->hasCrudAccessFor('Voucher')) {
                    array_push($voucher_management, [
                        'name' => 'Discount Rules',
                        'url' => url('admin/zq_vouchers')
                    ]);
                }
                
                array_push($navigation, [
                    'name' => 'Zeoniq Vouchers',
                    'icon' => 'fa fa-ticket',
                    'sub' => $voucher_management
                ]);
            }

            

            if ($this->hasCrudAccessFor('AdvocadoVouchers')) {
                array_push($navigation, [
                    'name' => 'Advocado Vouchers',
                    'url' => url('admin/advocadovouchers'),
                    'icon' => 'fa fa-ticket'
                ]);
            }
            
            if ( $this->hasCrudAccessFor('ProductItem') || $this->hasCrudAccessFor('UOM') ) {

                $product_management = [];

                if ($this->hasCrudAccessFor('ProductItem')) {
                    array_push($product_management, [
                        'name' => 'Items List',
                        'url' => url('admin/productitems')
                    ]);
                }

                if ($this->hasCrudAccessFor('UOM')) {
                    array_push($product_management, [
                        'name' => 'UOMs',
                        'url' => url('admin/uoms')
                    ]);
                }

                array_push($navigation, [
                    'name' => 'Item Management',
                    'icon' => 'fa fa-star',
                    'sub' => $product_management
                ]);
            }

            if ( 
                $this->hasCrudAccessFor('Menu Set') 
                || $this->hasCrudAccessFor('Menu Item') 
                || $this->hasCrudAccessFor('Menu Category') 
                || $this->hasCrudAccessFor('Modifier Group') 
                || $this->hasCrudAccessFor('Modifier') 
                || $this->hasCrudAccessFor('Sub Modifier Group') 
                || $this->hasCrudAccessFor('Sub Modifier') 
            ) {

                $product_management = [];

                if ($this->hasCrudAccessFor('Menu Set')) {
                    array_push($product_management, [
                        'name' => 'Menu Sets',
                        'url' => url('admin/menu_sets')
                    ]);
                }

                if ($this->hasCrudAccessFor('Menu Category')) {
                    array_push($product_management, [
                        'name' => 'Menu Categories',
                        'url' => url('admin/menu_categories')
                    ]);
                }

                if ($this->hasCrudAccessFor('Menu Item')) {
                    array_push($product_management, [
                        'name' => 'Menu Items',
                        'url' => url('admin/menu_items')
                    ]);
                }

                if ($this->hasCrudAccessFor('Modifier Group')) {
                    array_push($product_management, [
                        'name' => 'Modifier Groups',
                        'url' => url('admin/modifier_groups')
                    ]);
                }

                if ($this->hasCrudAccessFor('Modifier Group')) {
                    array_push($product_management, [
                        'name' => 'Modifiers',
                        'url' => url('admin/modifiers')
                    ]);
                }

                if ($this->hasCrudAccessFor('Sub Modifier Group')) {
                    array_push($product_management, [
                        'name' => 'Sub Modifier Groups',
                        'url' => url('admin/sub_modifier_groups')
                    ]);
                }
                
                if ($this->hasCrudAccessFor('Sub Modifier')) {
                    array_push($product_management, [
                        'name' => 'Sub Modifiers',
                        'url' => url('admin/sub_modifiers')
                    ]);
                }
                
                array_push($navigation, [
                    'name' => 'Menu Management',
                    'icon' => 'fa fa-file',
                    'sub' => $product_management
                ]);
            }

            if ($this->hasCrudAccessFor('User') || $this->hasCrudAccessFor('Permission') || $this->hasCrudAccessFor('Permission Group') || $this->hasCrudAccessFor('Role')) {
                $user_management_tab = [];

                if ($this->hasCrudAccessFor('Permission Group')) {
                    array_push($user_management_tab, [
                        'name' => 'Permission Groups',
                        'url' => url('admin/permission_groups'),
                    ]);
                }

                if ($this->hasCrudAccessFor('Permission')) {
                    array_push($user_management_tab, [
                        'name' => 'Permissions',
                        'url' => url('admin/permissions'),
                    ]);
                }

                if ($this->hasCrudAccessFor('Role')) {
                    array_push($user_management_tab, [
                        'name' => 'Roles',
                        'url' => url('admin/roles'),
                    ]);
                }

                if ($this->hasCrudAccessFor('User')) {
                    array_push($user_management_tab, [
                        'name' => 'Users',
                        'url' => url('admin/users'),
                    ]);
                }

                array_push($navigation, [
                    'name' => 'User Management',
                    'icon' => 'fa fa-users',
                    'sub' => $user_management_tab
                ]);
            }

            // if ($this->hasCrudAccessFor('System Setting')) {
                array_push($navigation, [
                    'name' => 'System Settings',
                    'icon' => 'fa fa-users',
                    'url' => url('admin/system_settings')
                ]);
            // }


        }

        return $navigation;
    }

    private function hasCrudAccessFor($module)
    {
        return auth()->user()->hasAnyPermission([
            "Create {$module}",
            "Read {$module}",
            "Update {$module}",
            "Delete {$module}",
            "{$module}",
        ]);
    }

    private function getAdminConfig($seo_meta)
    {
        return [
            'name' => $seo_meta['name'],
            'version' => '1.0',
            'author' => $seo_meta['author'],
            'robots' => $seo_meta['robots'],
            'title' => $seo_meta['title'],
            'description' => $seo_meta['description'],
            // true                     enable page preloader
            // false                    disable page preloader
            'page_preloader' => true,
            // true                     enable main menu auto scrolling when opening a submenu
            // false                    disable main menu auto scrolling when opening a submenu
            'menu_scroll' => true,
            // 'navbar-default'         for a light header
            // 'navbar-inverse'         for a dark header
            'header_navbar' => 'navbar-inverse',
            // ''                       empty for a static layout
            // 'navbar-fixed-top'       for a top fixed header / fixed sidebars
            // 'navbar-fixed-bottom'    for a bottom fixed header / fixed sidebars
            'header' => 'navbar-fixed-top',
            // ''                                               for a full main and alternative sidebar hidden by default (> 991px)
            // 'sidebar-visible-lg'                             for a full main sidebar visible by default (> 991px)
            // 'sidebar-partial'                                for a partial main sidebar which opens on mouse hover, hidden by default (> 991px)
            // 'sidebar-partial sidebar-visible-lg'             for a partial main sidebar which opens on mouse hover, visible by default (> 991px)
            // 'sidebar-mini sidebar-visible-lg-mini'           for a mini main sidebar with a flyout menu, enabled by default (> 991px + Best with static layout)
            // 'sidebar-mini sidebar-visible-lg'                for a mini main sidebar with a flyout menu, disabled by default (> 991px + Best with static layout)
            // 'sidebar-alt-visible-lg'                         for a full alternative sidebar visible by default (> 991px)
            // 'sidebar-alt-partial'                            for a partial alternative sidebar which opens on mouse hover, hidden by default (> 991px)
            // 'sidebar-alt-partial sidebar-alt-visible-lg'     for a partial alternative sidebar which opens on mouse hover, visible by default (> 991px)
            // 'sidebar-partial sidebar-alt-partial'            for both sidebars partial which open on mouse hover, hidden by default (> 991px)
            // 'sidebar-no-animations'                          add this as extra for disabling sidebar animations on large screens (> 991px) - Better performance with heavy pages!
            'sidebar' => 'sidebar-visible-lg sidebar-mini sidebar-no-animations',
            // ''                       empty for a static footer
            // 'footer-fixed'           for a fixed footer
            'footer' => '',
            // ''                       empty for default style
            // 'style-alt'              for an alternative main style (affects main page background as well as blocks style)
            'main_style' => '',
            // ''                           Disable cookies (best for setting an active color theme from the next variable)
            // 'enable-cookies'             Enables cookies for remembering active color theme when changed from the sidebar links (the next color theme variable will be ignored)
            'cookies' => '',
            // 'night', 'amethyst', 'modern', 'autumn', 'flatie', 'spring', 'fancy', 'fire', 'coral', 'lake',
            // 'forest', 'waterlily', 'emerald', 'blackberry' or '' leave empty for the Default Blue theme
            'theme' => 'emerald',
            // ''                       for default content in header
            // 'horizontal-menu'        for a horizontal menu in header
            // This option is just used for feature demostration and you can remove it if you like. You can keep or alter header's content in page_head.blade.php
            'header_content' => '',
            'active_page' => url()->current() /*basename($_SERVER['PHP_SELF'])*/
        ];
    }
}
