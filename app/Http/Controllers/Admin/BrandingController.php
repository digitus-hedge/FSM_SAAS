<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BrandFont;
use App\Models\Tenant;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BrandingController extends Controller
{
    public function index()
    {
        $tenant = Tenant::current();
        abort_unless($tenant, 404);

        return view('admin.branding.index', [
            'tenant' => $tenant,
            'fonts' => BrandFont::where('is_active', true)->orWhere('key', $tenant->font_key)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request)
    {
        $tenant = Tenant::current();
        abort_unless($tenant, 404);

        $data = $request->validate([
            'primary_color' => ['required', 'string', 'size:7', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'font_key'      => ['required', 'string', 'exists:brand_fonts,key'],
        ]);

        $tenant->update($data);

        return back()->with('success', 'Branding updated.');
    }

    /** The company logo (spec D4): used by the app, the emails and the PDFs. JPG or PNG, up to 2 MB, at most 1200 pixels wide. */
    public function logo(Request $request)
    {
        $tenant = Tenant::current();
        abort_unless($tenant, 404);

        $request->validate(['logo' => ['required', 'file', 'mimes:jpg,jpeg,png', 'max:2048']], [
            'logo.mimes' => 'The logo must be a JPG or PNG file.',
            'logo.max'   => 'The logo must be 2 MB or less and at most 1200 pixels wide.',
            'logo.required' => 'The logo must be a JPG or PNG file.',
            'logo.file'  => 'The logo must be a JPG or PNG file.',
        ]);

        $file = $request->file('logo');
        $info = @getimagesize($file->getRealPath());
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            return back()->withErrors(['logo' => 'The logo must be a JPG or PNG file.']);
        }
        if ($info[0] > 1200) {
            return back()->withErrors(['logo' => 'The logo must be 2 MB or less and at most 1200 pixels wide.']);
        }

        // A new name every time; the old file stays, because a sent document's snapshot may still point to it.
        $ext  = $info[2] === IMAGETYPE_PNG ? 'png' : 'jpg';
        $path = $file->storeAs('branding/' . $tenant->id, 'logo-' . Str::lower(Str::random(16)) . '.' . $ext, 'public');
        $tenant->update(['logo_path' => $path]);

        app(AuditLogger::class)->log('branding.logo_updated', ['tenant_id' => $tenant->id, 'item_type' => 'tenant', 'item_id' => $tenant->id, 'new' => ['logo_path' => $path]]);

        return back()->with('success', 'Logo saved.');
    }

    public function removeLogo()
    {
        $tenant = Tenant::current();
        abort_unless($tenant, 404);

        $tenant->update(['logo_path' => null]);
        app(AuditLogger::class)->log('branding.logo_updated', ['tenant_id' => $tenant->id, 'item_type' => 'tenant', 'item_id' => $tenant->id, 'new' => ['logo_path' => null]]);

        return back()->with('success', 'Logo removed.');
    }
}
