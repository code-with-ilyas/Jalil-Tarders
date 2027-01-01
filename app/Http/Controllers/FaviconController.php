<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class FaviconController extends Controller
{
    /**
     * Favicon hamesha circle mein: uploaded/default square image ko
     * SVG clipPath circle se crop karke dete hain, corners transparent.
     */
    public function __invoke(Request $request): Response
    {
        $tenantId = null;
        $user = $request->user();
        if ($user && !$user->isSuperAdmin()) {
            $tenantId = $user->tenant_id;
        } elseif ($request->filled('client') && Schema::hasTable('tenants')) {
            $tenantId = Tenant::where('slug', trim((string) $request->query('client')))->value('id');
        }

        $brand = SiteSetting::brandContext($tenantId ? (int) $tenantId : null);
        $path = trim((string) ($brand['favicon'] ?? '')) ?: 'images/favicon.png';
        $file = public_path($path);

        if (!is_file($file)) {
            $file = public_path('images/favicon.png');
        }

        $mime = match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
            default => 'image/png',
        };
        $data = is_file($file) ? base64_encode((string) file_get_contents($file)) : '';

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
            . '<defs><clipPath id="c"><circle cx="32" cy="32" r="32"/></clipPath></defs>'
            . '<image href="data:' . $mime . ';base64,' . $data . '" width="64" height="64" '
            . 'preserveAspectRatio="xMidYMid slice" clip-path="url(#c)"/>'
            . '</svg>';

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
