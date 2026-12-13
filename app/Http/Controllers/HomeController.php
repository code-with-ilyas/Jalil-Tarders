<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SiteSetting;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $brandTenant = null;

        if ($request->filled('client') && Schema::hasTable('tenants')) {
            $slug = trim((string) $request->query('client'));
            $brandTenant = Tenant::where('slug', $slug)->first();
        } elseif (auth()->check() && !auth()->user()->isSuperAdmin() && auth()->user()->tenant_id) {
            $brandTenant = auth()->user()->tenant;
        }

        $brandTenantId  = $brandTenant?->id;
        $settings       = SiteSetting::getForTenant($brandTenantId);
        $theme          = SiteSetting::getThemeForTenant($brandTenantId);
        $customSections = SiteSetting::customSectionsFrom($settings);

        // ONLY when Super Admin is logged in (viewing main `/` without `?client=slug`):
        // show Super Admin's own SaaS Platform Brand, Theme & SaaS Artwork.
        // Logged-out visitors at `/` always get Default Admin-Side (Jalil Traders) Home Page!
        $isSuperAdminViewingMain = ($brandTenantId === null && auth()->check() && auth()->user()->isSuperAdmin());
        if ($isSuperAdminViewingMain) {
            $platformBrand = SiteSetting::getPlatformBrand();
            $platformTheme = SiteSetting::getPlatformTheme();

            $settings['brand_name']       = $platformBrand['name'];
            $settings['brand_accent']     = $platformBrand['accent'];
            $settings['brand_tagline']    = $platformBrand['tagline'];
            $settings['brand_logo']       = $platformBrand['logo'];
            $settings['brand_favicon']    = $platformBrand['favicon'];
            $settings['hero_image']       = $settings['platform_hero_image'] ?? 'images/saas-hero.jpg';
            $settings['showcase_1_image'] = $settings['platform_showcase_1_image'] ?? 'images/saas-operations.jpg';
            $settings['showcase_2_image'] = $settings['platform_showcase_2_image'] ?? 'images/saas-themes.jpg';
            $settings['showcase_3_image'] = $settings['platform_showcase_3_image'] ?? 'images/saas-hero.jpg';

            $theme = $platformTheme;
        }

        $dashboardUrl = null;
        $liveMetrics  = [];
        $platformStats = [
            'active_clients' => Schema::hasTable('tenants') ? Tenant::where('is_active', true)->count() : 0,
            'total_branches' => Schema::hasTable('branches') ? Branch::count() : 0,
            'total_users'    => Schema::hasTable('users') ? User::whereNotNull('tenant_id')->count() : 0,
            'total_sales'    => Schema::hasTable('sales') ? Sale::withoutGlobalScope('tenant')->count() : 0,
        ];

        if (auth()->check()) {
            $user = auth()->user();

            if ($user->isSuperAdmin()) {
                $dashboardUrl = route('admin.dashboard');
                $liveMetrics = [
                    ['label' => 'Active Clients',  'value' => number_format($platformStats['active_clients']), 'color' => $theme['primary']],
                    ['label' => 'Total Branches',  'value' => number_format($platformStats['total_branches']), 'color' => $theme['highlight']],
                    ['label' => 'Platform Users',  'value' => number_format($platformStats['total_users']), 'color' => $theme['accent']],
                    ['label' => 'Recorded Sales',  'value' => number_format($platformStats['total_sales']), 'color' => $theme['primary']],
                ];
            } else {
                $dashboardUrl = $user->hasRole('Driver') ? route('driver.dashboard') : route('dashboard');
                $branchCount  = $user->tenant_id ? Branch::where('tenant_id', $user->tenant_id)->count() : 1;
                $liveMetrics = [
                    ['label' => 'Products',         'value' => number_format(Product::count()), 'color' => $theme['primary']],
                    ['label' => 'Customers',        'value' => number_format(Customer::count()), 'color' => $theme['highlight']],
                    ['label' => 'Total Invoices',   'value' => number_format(Sale::count()), 'color' => $theme['accent']],
                    ['label' => 'Active Branches',  'value' => number_format($branchCount), 'color' => $theme['primary']],
                ];
            }
        }

        $viewName = ($theme['home_template'] ?? 'classic') === 'saas_pro' ? 'home-saas' : 'home';

        return view($viewName, compact(
            'brandTenant',
            'settings',
            'theme',
            'customSections',
            'dashboardUrl',
            'liveMetrics',
            'platformStats'
        ));
    }
}
