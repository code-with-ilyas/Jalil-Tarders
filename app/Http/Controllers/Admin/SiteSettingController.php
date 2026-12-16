<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class SiteSettingController extends Controller
{
    public function index(Request $request)
    {
        $tenants = Tenant::withCount(['branches', 'users'])
            ->orderBy('name')
            ->get();

        $selectedTenant = null;
        $scopeMode = 'super_admin';

        if ($request->filled('tenant_id')) {
            $selectedTenant = $tenants->firstWhere('id', (int) $request->query('tenant_id'));
            if ($selectedTenant) {
                $scopeMode = 'client';
            }
        } elseif ($request->query('scope') === 'global') {
            $scopeMode = 'global';
        }

        $settings = SiteSetting::getForTenant($selectedTenant?->id);
        $customSections = SiteSetting::customSectionsFrom($settings);
        $platformBrand = SiteSetting::getPlatformBrand();
        $platformTheme = SiteSetting::getPlatformTheme();
        $activeTheme = SiteSetting::getThemeForTenant($selectedTenant?->id);

        return view('admin.settings.index', compact(
            'tenants',
            'selectedTenant',
            'scopeMode',
            'settings',
            'customSections',
            'platformBrand',
            'platformTheme',
            'activeTheme'
        ));
    }

    public function update(Request $request)
    {
        $request->validate([
            'tenant_id'                      => ['nullable', 'exists:tenants,id'],
            'scope_mode'                     => ['nullable', 'in:super_admin,global,client'],
            'platform_logo_file'             => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:4096'],
            'platform_favicon_file'          => ['nullable', 'file', 'mimes:png,jpg,jpeg,ico,webp,svg', 'max:2048'],
            'platform_hero_image_file'       => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:5120'],
            'platform_showcase_1_image_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:4096'],
            'platform_showcase_2_image_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:4096'],
            'platform_showcase_3_image_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:4096'],
            'brand_logo_file'                => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:4096'],
            'brand_favicon_file'             => ['nullable', 'file', 'mimes:png,jpg,jpeg,ico,webp,svg', 'max:2048'],
            'hero_image_file'                => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:5120'],
            'showcase_1_image_file'          => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:4096'],
            'showcase_2_image_file'          => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:4096'],
            'showcase_3_image_file'          => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:4096'],
            'sidebar_card_image_file'        => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:4096'],
            'portal_security_enabled'        => ['nullable', 'boolean'],
            'portal_security_code'           => ['nullable', 'string', 'min:4', 'max:100'],
            'sections'                       => ['nullable', 'array'],
            'sections.*.image_files.*'       => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,svg', 'max:5120'],
        ]);

        $scopeMode = (string) $request->input('scope_mode', $request->filled('tenant_id') ? 'client' : 'super_admin');

        // 0. Always update Super Admin Platform Branding, Theme & Super Admin Home Assets on global scope (tenant_id = null)
        $platformHexFields = [
            'platform_sidebar_from',
            'platform_sidebar_mid',
            'platform_sidebar_to',
            'platform_primary',
            'platform_accent_color',
            'platform_highlight',
            'platform_bg',
            'platform_hero_from',
            'platform_hero_to',
        ];
        if (
            $scopeMode === 'super_admin'
            || $request->hasAny(array_merge(['platform_name', 'platform_accent', 'platform_tagline', 'platform_home_template', 'reset_platform_logo', 'reset_platform_favicon'], $platformHexFields))
            || $request->hasFile('platform_logo_file')
            || $request->hasFile('platform_favicon_file')
        ) {
            $platformPayload = [];
            if ($request->has('platform_name')) {
                $platformPayload['platform_name'] = trim((string) $request->input('platform_name', ''));
            }
            if ($request->has('platform_accent')) {
                $platformPayload['platform_accent'] = trim((string) $request->input('platform_accent', ''));
            }
            if ($request->has('platform_tagline')) {
                $platformPayload['platform_tagline'] = trim((string) $request->input('platform_tagline', ''));
            }
            if ($request->has('platform_home_template')) {
                $ptpl = (string) $request->input('platform_home_template', 'saas_pro');
                $platformPayload['platform_home_template'] = in_array($ptpl, ['saas_pro', 'classic'], true) ? $ptpl : 'saas_pro';
            }
            foreach ($platformHexFields as $hexKey) {
                if ($request->has($hexKey)) {
                    $platformPayload[$hexKey] = SiteSetting::sanitizeHex(
                        $request->input($hexKey),
                        SiteSetting::DEFAULT_SETTINGS[$hexKey]
                    );
                }
            }

            $platformSlots = [
                ['key' => 'platform_logo',             'file' => 'platform_logo_file',             'reset' => 'reset_platform_logo',             'prefix' => 'platform-logo',   'resetVal' => ''],
                ['key' => 'platform_favicon',          'file' => 'platform_favicon_file',          'reset' => 'reset_platform_favicon',          'prefix' => 'platform-favicon','resetVal' => 'images/favicon.png'],
                ['key' => 'platform_hero_image',       'file' => 'platform_hero_image_file',       'reset' => 'remove_platform_hero_image',       'prefix' => 'platform-hero',   'resetVal' => 'images/saas-hero.jpg'],
                ['key' => 'platform_showcase_1_image', 'file' => 'platform_showcase_1_image_file', 'reset' => 'remove_platform_showcase_1_image', 'prefix' => 'platform-sc1',    'resetVal' => 'images/saas-operations.jpg'],
                ['key' => 'platform_showcase_2_image', 'file' => 'platform_showcase_2_image_file', 'reset' => 'remove_platform_showcase_2_image', 'prefix' => 'platform-sc2',    'resetVal' => 'images/saas-themes.jpg'],
                ['key' => 'platform_showcase_3_image', 'file' => 'platform_showcase_3_image_file', 'reset' => 'remove_platform_showcase_3_image', 'prefix' => 'platform-sc3',    'resetVal' => 'images/saas-hero.jpg'],
            ];
            foreach ($platformSlots as $pSlot) {
                $pk = $pSlot['key'];
                $existingPlatformVal = (string) (SiteSetting::whereNull('tenant_id')->where('key', $pk)->value('value') ?? '');
                if ($request->boolean($pSlot['reset'])) {
                    $this->deleteUploadedAsset($existingPlatformVal, null);
                    $platformPayload[$pk] = $pSlot['resetVal'];
                }
                if ($request->hasFile($pSlot['file'])) {
                    $this->deleteUploadedAsset($existingPlatformVal, null);
                    $platformPayload[$pk] = $this->storeCmsUpload($request->file($pSlot['file']), null, $pSlot['prefix']);
                }
            }

            if ($request->has('portal_security_present')) {
                $platformPayload['portal_security_enabled'] = $request->boolean('portal_security_enabled') ? '1' : '0';
                // Code is stored hashed via setPortalSecurityCode(); blank
                // means "keep existing" (the form never shows the code back).
                $secCode = trim((string) $request->input('portal_security_code', ''));
                if ($secCode !== '') {
                    SiteSetting::setPortalSecurityCode($secCode);
                }
            }

            if (!empty($platformPayload)) {
                SiteSetting::setForTenant(null, $platformPayload);
            }
        }

        $tenantId = $request->filled('tenant_id') ? (int) $request->input('tenant_id') : null;
        $current  = SiteSetting::getForTenant($tenantId);

        $textKeys = [
            'brand_name',
            'brand_accent',
            'brand_tagline',
            'hero_badge',
            'hero_headline',
            'hero_subtitle',
            'hero_stat_1_value',
            'hero_stat_1_label',
            'hero_stat_2_value',
            'hero_stat_2_label',
            'hero_stat_3_value',
            'hero_stat_3_label',
            'hero_float_1_title',
            'hero_float_1_sub',
            'hero_float_2_title',
            'hero_float_2_sub',
            'showcase_1_badge',
            'showcase_1_title',
            'showcase_1_desc',
            'showcase_2_badge',
            'showcase_2_title',
            'showcase_2_desc',
            'showcase_3_badge',
            'showcase_3_title',
            'showcase_3_desc',
            'preview_badge',
            'preview_title',
            'preview_subtitle',
            'modules_badge',
            'modules_title',
            'modules_subtitle',
            'plans_badge',
            'plans_title',
            'plan_single_title',
            'plan_single_price',
            'plan_single_desc',
            'plan_multi_title',
            'plan_multi_price',
            'plan_multi_desc',
            'support_email',
            'support_phone',
            'support_address',
            'footer_title',
            'footer_description',
            'sidebar_card_title',
            'sidebar_card_highlight',
            'sidebar_card_subtitle',
        ];

        $payload = [];
        foreach ($textKeys as $key) {
            if ($request->has($key)) {
                $payload[$key] = trim((string) $request->input($key, ''));
            }
        }

        if ($request->has('home_template')) {
            $tpl = (string) $request->input('home_template', 'saas_pro');
            $payload['home_template'] = in_array($tpl, ['saas_pro', 'classic'], true) ? $tpl : 'saas_pro';
        }

        $themeHexKeys = [
            'theme_sidebar_from',
            'theme_sidebar_mid',
            'theme_sidebar_to',
            'theme_primary',
            'theme_accent',
            'theme_highlight',
            'theme_bg',
            'theme_hero_from',
            'theme_hero_to',
        ];
        foreach ($themeHexKeys as $hexKey) {
            if ($request->has($hexKey)) {
                $payload[$hexKey] = SiteSetting::sanitizeHex(
                    $request->input($hexKey),
                    SiteSetting::DEFAULT_SETTINGS[$hexKey]
                );
            }
        }

        // Single-image slots
        $imageSlots = [
            ['key' => 'brand_logo',         'file' => 'brand_logo_file',         'reset' => 'reset_brand_logo',        'prefix' => 'logo',      'resetVal' => ''],
            ['key' => 'brand_favicon',      'file' => 'brand_favicon_file',      'reset' => 'reset_brand_favicon',     'prefix' => 'favicon',   'resetVal' => ''],
            ['key' => 'hero_image',         'file' => 'hero_image_file',         'reset' => 'remove_hero_image',       'prefix' => 'hero',      'resetVal' => '__none__'],
            ['key' => 'showcase_1_image',   'file' => 'showcase_1_image_file',   'reset' => 'remove_showcase_1_image', 'prefix' => 'showcase1', 'resetVal' => '__none__'],
            ['key' => 'showcase_2_image',   'file' => 'showcase_2_image_file',   'reset' => 'remove_showcase_2_image', 'prefix' => 'showcase2', 'resetVal' => '__none__'],
            ['key' => 'showcase_3_image',   'file' => 'showcase_3_image_file',   'reset' => 'remove_showcase_3_image', 'prefix' => 'showcase3', 'resetVal' => '__none__'],
            ['key' => 'sidebar_card_image', 'file' => 'sidebar_card_image_file', 'reset' => 'remove_sidebar_card_image','prefix' => 'sidebar',  'resetVal' => ''],
        ];

        if ($scopeMode !== 'super_admin') {
            foreach ($imageSlots as $slot) {
                $k = $slot['key'];
                $ownRowQuery = SiteSetting::query()->where('key', $k);
                $tenantId === null
                    ? $ownRowQuery->whereNull('tenant_id')
                    : $ownRowQuery->where('tenant_id', $tenantId);
                $ownExistingVal = (string) ($ownRowQuery->value('value') ?? '');

                if ($request->boolean($slot['reset'])) {
                    $this->deleteUploadedAsset($ownExistingVal, $tenantId);
                    $payload[$k] = $slot['resetVal'];
                }

                if ($request->hasFile($slot['file'])) {
                    $this->deleteUploadedAsset($ownExistingVal, $tenantId);
                    $payload[$k] = $this->storeCmsUpload($request->file($slot['file']), $tenantId, $slot['prefix']);
                }
            }
        }

        if ($request->boolean('sections_present')) {
            // Custom Dynamic Sections (JSON + multi-image uploads)
            $rawSections = $request->input('sections', []);
            $cleanSections = [];
            $usedSlugs = [];

            if (is_array($rawSections)) {
                foreach ($rawSections as $idx => $sec) {
                    if (!is_array($sec)) {
                        continue;
                    }

                    $navLabel    = trim((string) ($sec['nav_label'] ?? ''));
                    $title       = trim((string) ($sec['title'] ?? ''));
                    $badge       = trim((string) ($sec['badge'] ?? ''));
                    $description = trim((string) ($sec['description'] ?? ''));
                    $ctaText     = trim((string) ($sec['cta_text'] ?? ''));
                    $ctaUrl      = trim((string) ($sec['cta_url'] ?? ''));

                    $existingImages = [];
                    if (!empty($sec['existing_images']) && is_array($sec['existing_images'])) {
                        foreach ($sec['existing_images'] as $img) {
                            $img = trim((string) $img);
                            if ($img !== '') {
                                $existingImages[] = $img;
                            }
                        }
                    }

                    // Upload any new multi-images for this section
                    $uploadedFiles = $request->file("sections.{$idx}.image_files", []);
                    if (is_array($uploadedFiles)) {
                        foreach ($uploadedFiles as $file) {
                            if ($file && $file->isValid()) {
                                $existingImages[] = $this->storeCmsUpload($file, $tenantId, 'section-' . $idx);
                            }
                        }
                    }

                    // Skip completely blank cards
                    if ($title === '' && $navLabel === '' && $description === '' && empty($existingImages)) {
                        continue;
                    }

                    $baseSlug = Str::slug($navLabel ?: $title ?: ('section-' . ($idx + 1))) ?: ('section-' . ($idx + 1));
                    $slug = $baseSlug;
                    $suffix = 2;
                    while (in_array($slug, $usedSlugs, true)) {
                        $slug = $baseSlug . '-' . ($suffix++);
                    }
                    $usedSlugs[] = $slug;

                    $cleanSections[] = [
                        'slug'        => $slug,
                        'nav_label'   => $navLabel ?: $title,
                        'badge'       => $badge,
                        'title'       => $title,
                        'description' => $description,
                        'cta_text'    => $ctaText,
                        'cta_url'     => $ctaUrl,
                        'images'      => array_values($existingImages),
                    ];
                }
            }

            $payload['custom_sections'] = json_encode($cleanSections, JSON_UNESCAPED_UNICODE);
        }

        if (!empty($payload)) {
            SiteSetting::setForTenant($tenantId, $payload);
        }

        $redirectParams = [];
        if ($tenantId) {
            $redirectParams = ['tenant_id' => $tenantId];
        } elseif ($scopeMode === 'global') {
            $redirectParams = ['scope' => 'global'];
        }

        return redirect()
            ->route('admin.settings.index', $redirectParams)
            ->with('success', 'Settings saved successfully!');
    }

    private function storeCmsUpload($file, ?int $tenantId, string $prefix): string
    {
        $folder = $tenantId ? ('tenant-' . $tenantId) : 'global';
        $dir = public_path('uploads/cms/' . $folder);

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $ext = $file->getClientOriginalExtension() ?: 'png';
        $filename = $prefix . '-' . time() . '-' . Str::random(5) . '.' . $ext;
        $file->move($dir, $filename);

        return 'uploads/cms/' . $folder . '/' . $filename;
    }

    private function deleteUploadedAsset(?string $relativePath, ?int $tenantId = null): void
    {
        $expectedPrefix = 'uploads/cms/' . ($tenantId ? ('tenant-' . $tenantId . '/') : 'global/');
        if (!$relativePath || !str_starts_with($relativePath, $expectedPrefix)) {
            return;
        }

        $fullPath = public_path($relativePath);
        if (is_file($fullPath)) {
            @File::delete($fullPath);
        }
    }
}
