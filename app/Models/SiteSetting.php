<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class SiteSetting extends Model
{
    protected $fillable = [
        'tenant_id',
        'key',
        'value',
    ];

    public const DEFAULT_SETTINGS = [
        // 0. Super Admin / Platform Own Branding & Theme (tenant_id = null)
        'platform_name'              => 'Jalil',
        'platform_accent'            => 'Traders',
        'platform_tagline'           => 'SaaS Platform',
        'platform_logo'              => 'images/logo.jpeg',
        'platform_favicon'           => 'images/favicon.png',
        'platform_home_template'     => 'saas_pro',
        'platform_sidebar_from'      => '#C81020',
        'platform_sidebar_mid'       => '#A90A18',
        'platform_sidebar_to'        => '#860611',
        'platform_primary'           => '#0A2540',
        'platform_accent_color'      => '#E11D2E',
        'platform_highlight'         => '#00A651',
        'platform_bg'                => '#F1F5F9',
        'platform_hero_from'         => '#061729',
        'platform_hero_to'           => '#0d3b46',
        'platform_hero_image'        => 'images/saas-hero.jpg',
        'platform_showcase_1_image'  => 'images/saas-operations.jpg',
        'platform_showcase_2_image'  => 'images/saas-themes.jpg',
        'platform_showcase_3_image'  => 'images/saas-hero.jpg',

        // 1. Brand, Template & Theme Colors (Public Default / Client White-Label)
        'home_template'        => 'classic',
        'brand_name'           => 'Jalil',
        'brand_accent'         => 'Traders',
        'brand_tagline'        => 'Wholesale & Retail ERP',
        'brand_logo'           => 'images/logo.jpeg',
        'brand_favicon'        => 'images/favicon.png',
        'theme_sidebar_from'   => '#C81020',
        'theme_sidebar_mid'    => '#A90A18',
        'theme_sidebar_to'     => '#860611',
        'theme_primary'        => '#0A2540',
        'theme_accent'         => '#E11D2E',
        'theme_highlight'      => '#00A651',
        'theme_bg'             => '#F1F5F9',
        'theme_hero_from'      => '#061729',
        'theme_hero_to'        => '#0d3b46',

        // 2. Hero Section
        'hero_badge'           => 'Wholesale • Vehicle Supply • Retail POS',
        'hero_headline'        => 'Complete Control Over Your Wholesale & Retail Operations',
        'hero_subtitle'        => 'Centralized management platform — multi-warehouse inventory, vehicle dispatch aur driver mobile POS se le kar customer baqaya ledger, supplier purchases aur financial reports tak sab kuch real-time control mein.',
        'hero_image'           => 'images/hero-erp.svg',
        'hero_stat_1_value'    => 'Role-Based',
        'hero_stat_1_label'    => 'Admin, Manager & Driver',
        'hero_stat_2_value'    => 'Instant Billing',
        'hero_stat_2_label'    => '80mm Thermal & A4 Print',
        'hero_stat_3_value'    => 'Live Ledger',
        'hero_stat_3_label'    => 'Cash, Credit & Baqaya',
        'hero_float_1_title'   => 'Multi-Warehouse',
        'hero_float_1_sub'     => 'Locations & Stock Sync',
        'hero_float_2_title'   => 'Vehicle Supply',
        'hero_float_2_sub'     => 'Driver Load & Returns',

        // 3. Showcase Photo Cards (3 Cards)
        'showcase_1_image'     => 'images/showcase-warehouse.svg',
        'showcase_1_badge'     => 'Inventory',
        'showcase_1_title'     => 'Multi-Warehouse & Locations',
        'showcase_1_desc'      => 'Har warehouse aur rack location ka real-time stock track karein with zero shrinkage.',
        'showcase_2_image'     => 'images/showcase-dispatch.svg',
        'showcase_2_badge'     => 'Distribution',
        'showcase_2_title'     => 'Vehicle Supply & Returns',
        'showcase_2_desc'      => 'Delivery vehicles ko stock load karein aur daily van POS + returns reconcile karein.',
        'showcase_3_image'     => 'images/showcase-ledger.svg',
        'showcase_3_badge'     => 'Accounts',
        'showcase_3_title'     => 'Customer Khata & Baqaya',
        'showcase_3_desc'      => 'Partial payments, automatic ledger updates aur 1-click Urdu WhatsApp statements.',

        // 4. Preview, Modules, Plans & Footer
        'preview_badge'        => 'Real-Time ERP Suite',
        'preview_title'        => 'Operations Command & Live Metrics',
        'preview_subtitle'     => 'Supplier purchase se market recovery tak har step completely tracked aur audit-ready.',
        'modules_badge'        => 'Core Capabilities',
        'modules_title'        => 'Built for Every Stage of Distribution & Sales',
        'modules_subtitle'     => 'Warehouse storage se lekar driver van delivery, customer credit recovery aur profit analysis tak.',
        'plans_badge'          => 'Flexible Access Modes',
        'plans_title'          => 'Single-Branch & Multi-Branch Deployment',
        'plan_single_title'    => 'Single Branch Plan',
        'plan_single_price'    => 'Standard',
        'plan_single_desc'     => 'Dedicated 1 branch / warehouse setup with full POS, Khata, Inventory & Reports.',
        'plan_multi_title'     => 'Multi-Branch Enterprise',
        'plan_multi_price'     => 'Scalable',
        'plan_multi_desc'      => 'Unlimited or N branches, central oversight, fleet distribution & white-label CMS.',
        'support_email'        => 'info@jaliltraders.com',
        'daily_report_email'   => '',
        'support_phone'        => '+92 300 1234567',
        'support_address'      => 'Lahore, Pakistan',
        'footer_title'         => 'Jalil Traders',
        'footer_description'   => 'Unified distribution, inventory, vehicle dispatch, POS billing aur customer khata management system — built for speed and financial clarity.',

        // 5. Dashboard Sidebar Bottom Card
        'sidebar_card_image'     => '',
        'sidebar_card_title'     => 'Operations Suite',
        'sidebar_card_highlight' => 'Live ERP Ready',
        'sidebar_card_subtitle'  => 'Multi-branch & inventory sync active',

        // 6. Unlimited Custom Dynamic Sections (JSON)
        'custom_sections'      => '[]',

        // 7. Portal Pre-Login Security Code Gate
        'portal_security_enabled' => '1',
        'portal_security_code'    => '', // No default code — set via Super Admin settings or PORTAL_SECURITY_CODE seed
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * Merge Defaults -> Global Default (tenant_id = null) -> Client Overrides (tenant_id = X).
     */
    public static function getForTenant(?int $tenantId = null): array
    {
        $settings = self::DEFAULT_SETTINGS;

        if (!Schema::hasTable('site_settings')) {
            return $settings;
        }

        $clearableGlobalKeys = [
            'brand_accent', 'brand_logo', 'brand_favicon', 'sidebar_card_image',
        ];
        $global = static::whereNull('tenant_id')->pluck('value', 'key')->toArray();
        foreach ($global as $k => $v) {
            if ($v === '__none__') {
                $settings[$k] = '';
            } elseif ($v !== null && ($v !== '' || in_array($k, $clearableGlobalKeys, true))) {
                $settings[$k] = $v;
            }
        }

        if ($tenantId !== null) {
            $client = static::where('tenant_id', $tenantId)->pluck('value', 'key')->toArray();
            foreach ($client as $k => $v) {
                if ($v === '__none__') {
                    $settings[$k] = '';
                } elseif (array_key_exists($k, $settings) || $v !== null) {
                    if ($v !== '' || in_array($k, $clearableGlobalKeys, true) || $k === 'custom_sections') {
                        $settings[$k] = $v ?? '';
                    }
                }
            }
        }

        return $settings;
    }

    public static function setForTenant(?int $tenantId, array $values): void
    {
        if (!Schema::hasTable('site_settings')) {
            return;
        }

        foreach ($values as $key => $value) {
            $query = static::query()->where('key', $key);
            if ($tenantId === null) {
                $query->whereNull('tenant_id');
            } else {
                $query->where('tenant_id', $tenantId);
            }

            $existing = $query->first();
            $stored = is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : $value;

            if ($existing) {
                $existing->update(['value' => $stored]);
            } else {
                static::create([
                    'tenant_id' => $tenantId,
                    'key'       => $key,
                    'value'     => $stored,
                ]);
            }
        }
    }

    public static function isDriverOfflineEnabled(): bool
    {
        if (!Schema::hasTable('site_settings')) {
            return false;
        }

        $val = static::whereNull('tenant_id')
            ->where('key', 'driver_offline_pwa_enabled')
            ->value('value');

        return in_array((string) $val, ['1', 'true'], true);
    }

    public static function setDriverOfflineEnabled(bool $enabled): void
    {
        static::setForTenant(null, [
            'driver_offline_pwa_enabled' => $enabled ? '1' : '0',
        ]);
    }

    public static function getPlatformBrand(): array
    {
        $name    = self::DEFAULT_SETTINGS['platform_name'];
        $accent  = self::DEFAULT_SETTINGS['platform_accent'];
        $tagline = self::DEFAULT_SETTINGS['platform_tagline'];
        $logo    = self::DEFAULT_SETTINGS['platform_logo'];
        $favicon = self::DEFAULT_SETTINGS['platform_favicon'];

        if (Schema::hasTable('site_settings')) {
            $global = static::whereNull('tenant_id')->pluck('value', 'key')->toArray();

            if (array_key_exists('platform_name', $global) && trim((string) $global['platform_name']) !== '') {
                $name = trim((string) $global['platform_name']);
            }
            if (array_key_exists('platform_accent', $global)) {
                $accent = trim((string) $global['platform_accent']);
            }
            if (array_key_exists('platform_tagline', $global) && trim((string) $global['platform_tagline']) !== '') {
                $tagline = trim((string) $global['platform_tagline']);
            }
            if (array_key_exists('platform_logo', $global)) {
                $logo = trim((string) $global['platform_logo']);
            }
            if (array_key_exists('platform_favicon', $global) && trim((string) $global['platform_favicon']) !== '') {
                $favicon = trim((string) $global['platform_favicon']);
            }
        }

        $fullName = trim($name . ($accent !== '' ? ' ' . $accent : ''));
        $initials = strtoupper(
            substr($name ?: 'S', 0, 1) .
            substr($accent !== '' ? $accent : (strlen($name) > 1 ? substr($name, 1, 1) : 'A'), 0, 1)
        );

        return [
            'name'          => $name,
            'accent'        => $accent,
            'tagline'       => $tagline,
            'logo'          => $logo,
            'favicon'       => $favicon,
            'full_name'     => $fullName,
            'initials'      => $initials,
            // Compatibility keys for partials/logo
            'brand_name'    => $name,
            'brand_accent'  => $accent,
            'brand_tagline' => $tagline,
            'brand_logo'    => $logo,
        ];
    }

    /**
     * Unified brand + contact snapshot for receipts, invoices, PDFs, emails, WhatsApp & layout.
     */
    public static function brandContext(?int $tenantId = null): array
    {
        if ($tenantId === null && auth()->check() && !auth()->user()->isSuperAdmin()) {
            $tenantId = auth()->user()->tenant_id;
        }

        $settings = static::getForTenant($tenantId);
        $platform = static::getPlatformBrand();

        $name     = trim((string) ($settings['brand_name'] ?? $platform['name']));
        $accent   = trim((string) (array_key_exists('brand_accent', $settings) ? $settings['brand_accent'] : $platform['accent']));
        $tagline  = trim((string) ($settings['brand_tagline'] ?? 'Wholesale & Retail ERP'));
        $logo     = trim((string) ($settings['brand_logo'] ?? ''));
        $favicon  = trim((string) ($settings['brand_favicon'] ?? '')) ?: ($platform['favicon'] ?: 'images/favicon.png');
        $fullName = trim($name . ($accent !== '' ? ' ' . $accent : ''));
        $initials = strtoupper(
            substr($name ?: 'B', 0, 1) .
            substr($accent !== '' ? $accent : (strlen($name) > 1 ? substr($name, 1, 1) : 'R'), 0, 1)
        );

        $phone   = trim((string) ($settings['support_phone'] ?? ''));
        $email   = trim((string) ($settings['support_email'] ?? ''));
        $address = trim((string) ($settings['support_address'] ?? ''));

        $logoUrl = $logo !== '' ? (str_starts_with($logo, 'http') ? $logo : asset($logo)) : '';
        $logoPath = ($logo !== '' && !str_starts_with($logo, 'http') && is_file(public_path($logo)))
            ? public_path($logo)
            : null;

        return [
            'tenant_id'     => $tenantId,
            'name'          => $name,
            'accent'        => $accent,
            'full_name'     => $fullName,
            'upper_name'    => strtoupper($fullName),
            'tagline'       => $tagline,
            'upper_tagline' => strtoupper($tagline),
            'initials'      => $initials,
            'logo'          => $logo,
            'logo_url'      => $logoUrl,
            'logo_path'     => $logoPath,
            'favicon'       => $favicon,
            'favicon_url'   => asset($favicon),
            'phone'         => $phone,
            'phone_digits'  => preg_replace('/[^0-9]/', '', $phone),
            'email'         => $email,
            'address'       => $address,
            'footer_title'  => trim((string) ($settings['footer_title'] ?? '')) ?: $fullName,
        ];
    }

    public static function sanitizeHex(?string $value, string $fallback): string
    {
        $v = trim((string) $value);
        return preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? strtoupper($v) : strtoupper($fallback);
    }

    public static function getPlatformTheme(): array
    {
        $global = Schema::hasTable('site_settings')
            ? static::whereNull('tenant_id')->pluck('value', 'key')->toArray()
            : [];

        $tpl = $global['platform_home_template'] ?? 'saas_pro';

        return [
            'home_template' => $tpl === 'classic' ? 'classic' : 'saas_pro',
            'sidebar_from'  => self::sanitizeHex($global['platform_sidebar_from'] ?? null, self::DEFAULT_SETTINGS['platform_sidebar_from']),
            'sidebar_mid'   => self::sanitizeHex($global['platform_sidebar_mid'] ?? null, self::DEFAULT_SETTINGS['platform_sidebar_mid']),
            'sidebar_to'    => self::sanitizeHex($global['platform_sidebar_to'] ?? null, self::DEFAULT_SETTINGS['platform_sidebar_to']),
            'primary'       => self::sanitizeHex($global['platform_primary'] ?? null, self::DEFAULT_SETTINGS['platform_primary']),
            'accent'        => self::sanitizeHex($global['platform_accent_color'] ?? null, self::DEFAULT_SETTINGS['platform_accent_color']),
            'highlight'     => self::sanitizeHex($global['platform_highlight'] ?? null, self::DEFAULT_SETTINGS['platform_highlight']),
            'bg'            => self::sanitizeHex($global['platform_bg'] ?? null, self::DEFAULT_SETTINGS['platform_bg']),
            'hero_from'     => self::sanitizeHex($global['platform_hero_from'] ?? null, self::DEFAULT_SETTINGS['platform_hero_from']),
            'hero_to'       => self::sanitizeHex($global['platform_hero_to'] ?? null, self::DEFAULT_SETTINGS['platform_hero_to']),
        ];
    }

    public static function getThemeForTenant(?int $tenantId = null): array
    {
        $settings = static::getForTenant($tenantId);

        $resolvedTpl = 'classic';
        if ($tenantId !== null && Schema::hasTable('site_settings')) {
            $clientTpl = static::where('tenant_id', $tenantId)
                ->where('key', 'home_template')
                ->value('value');
            if (in_array($clientTpl, ['saas_pro', 'classic'], true)) {
                $resolvedTpl = $clientTpl;
            }
        } elseif (!empty($settings['home_template']) && in_array($settings['home_template'], ['saas_pro', 'classic'], true)) {
            $resolvedTpl = $settings['home_template'];
        }

        return [
            'home_template' => $resolvedTpl,
            'sidebar_from'  => self::sanitizeHex($settings['theme_sidebar_from'] ?? null, self::DEFAULT_SETTINGS['theme_sidebar_from']),
            'sidebar_mid'   => self::sanitizeHex($settings['theme_sidebar_mid'] ?? null, self::DEFAULT_SETTINGS['theme_sidebar_mid']),
            'sidebar_to'    => self::sanitizeHex($settings['theme_sidebar_to'] ?? null, self::DEFAULT_SETTINGS['theme_sidebar_to']),
            'primary'       => self::sanitizeHex($settings['theme_primary'] ?? null, self::DEFAULT_SETTINGS['theme_primary']),
            'accent'        => self::sanitizeHex($settings['theme_accent'] ?? null, self::DEFAULT_SETTINGS['theme_accent']),
            'highlight'     => self::sanitizeHex($settings['theme_highlight'] ?? null, self::DEFAULT_SETTINGS['theme_highlight']),
            'bg'            => self::sanitizeHex($settings['theme_bg'] ?? null, self::DEFAULT_SETTINGS['theme_bg']),
            'hero_from'     => self::sanitizeHex($settings['theme_hero_from'] ?? null, self::DEFAULT_SETTINGS['theme_hero_from']),
            'hero_to'       => self::sanitizeHex($settings['theme_hero_to'] ?? null, self::DEFAULT_SETTINGS['theme_hero_to']),
        ];
    }

    public static function customSectionsFrom(array $settings): array
    {
        $raw = $settings['custom_sections'] ?? '[]';
        if (is_array($raw)) {
            return $raw;
        }
        $decoded = json_decode((string) $raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    public static function isPortalSecurityEnabled(): bool
    {
        if (!Schema::hasTable('site_settings')) {
            return true;
        }

        $val = static::whereNull('tenant_id')
            ->where('key', 'portal_security_enabled')
            ->value('value');

        if ($val === null || $val === '') {
            return (self::DEFAULT_SETTINGS['portal_security_enabled'] ?? '1') === '1';
        }

        return in_array((string) $val, ['1', 'true', 'on', 'yes'], true);
    }

    /**
     * Stored portal code value (bcrypt hash, or a legacy plaintext row from
     * before hashing was introduced). Null when no code is configured.
     */
    public static function portalSecurityStoredValue(): ?string
    {
        if (!Schema::hasTable('site_settings')) {
            return null;
        }

        $val = static::whereNull('tenant_id')
            ->where('key', 'portal_security_code')
            ->value('value');

        $val = trim((string) ($val ?? ''));

        return $val !== '' ? $val : null;
    }

    public static function isPortalSecurityConfigured(): bool
    {
        return static::portalSecurityStoredValue() !== null;
    }

    /** Store a new portal code (always hashed). */
    public static function setPortalSecurityCode(string $plainCode): void
    {
        static::setForTenant(null, [
            'portal_security_code' => Hash::make(trim($plainCode)),
        ]);
    }

    /**
     * Verify a submitted portal code. Fail-closed: when no code is
     * configured, nothing is accepted — there is no default code.
     * A legacy plaintext row is accepted once and transparently upgraded
     * to a bcrypt hash.
     */
    public static function verifyPortalSecurityCode(string $submitted): bool
    {
        $stored = static::portalSecurityStoredValue();

        if ($stored === null) {
            return false;
        }

        $submitted = trim($submitted);

        if ($submitted === '') {
            return false;
        }

        if (!empty(Hash::info($stored)['algo'])) {
            return Hash::check($submitted, $stored);
        }

        // Legacy plaintext row: constant-time compare, then upgrade to hash.
        if (!hash_equals($stored, $submitted)) {
            return false;
        }

        static::setPortalSecurityCode($submitted);

        return true;
    }

    /**
     * Opaque token binding a verified session to the currently stored code.
     * Changes whenever the code changes, so old sessions expire on rotation.
     */
    public static function portalSecuritySessionToken(): ?string
    {
        $stored = static::portalSecurityStoredValue();

        return $stored === null ? null : hash('sha256', $stored);
    }
}
