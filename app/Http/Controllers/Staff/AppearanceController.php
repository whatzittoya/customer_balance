<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\ClientBanner;
use App\Models\ClientTheme;
use App\Support\Images;
use App\Support\Store;
use Illuminate\Http\Request;
use RuntimeException;

/**
 * Store admin: colours, balance label, welcome line and banners of the
 * customer app, with a live phone preview. The layout is fixed.
 */
class AppearanceController extends Controller
{
    public function show()
    {
        $client = Store::get();

        return view('staff.appearance', [
            'theme'   => $client->theme(),
            'banners' => $client->banners()->get(),
            'iconUrl' => route('app.icon', ['size' => 512]) . '?v=' . \App\Http\Controllers\CustomerApp\PwaController::iconVersion(),
        ]);
    }

    public function update(Request $request)
    {
        $client = Store::get();
        $data = $request->validate([
            'primary_color'   => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'secondary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'balance_label'   => ['required', 'string', 'max:40'],
            'balance_format'  => ['required', 'in:money,number'],
            'welcome_text'    => ['nullable', 'string', 'max:200'],
            'tier_window'     => ['required', 'in:lifetime,12m'],
        ]);
        ClientTheme::updateOrCreate(['client_id' => $client->id], $data);
        // Generated icons are tinted with the primary colour when there is no logo.
        $this->forgetGeneratedIcons($client->slug);

        return redirect()->route('staff.appearance')->with('ok', 'Appearance saved. Customers see it the next time they open the app.');
    }

    /**
     * The home-screen icon of the customer app. Rules are shown next to the
     * upload on the Appearance page; these checks enforce the hard ones.
     */
    public function uploadIcon(Request $request)
    {
        $client = Store::get();
        $request->validate([
            'icon' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:min_width=512,min_height=512,ratio=1/1'],
        ], [
            'icon.required'   => 'Choose an image file.',
            'icon.mimes'      => 'Use a PNG, JPG or WebP file.',
            'icon.max'        => 'The file must be 2 MB or smaller.',
            'icon.dimensions' => 'The icon must be square (same width and height) and at least 512 × 512 pixels.',
        ]);
        try {
            [$path, $transparent] = Images::storeAppIcon($request->file('icon'), $client->slug);
        } catch (RuntimeException $e) {
            return back()->withErrors(['icon' => $e->getMessage()]);
        }
        $theme = $client->theme();
        $old = $theme->icon_path;
        ClientTheme::updateOrCreate(['client_id' => $client->id], ['icon_path' => $path]);
        Images::delete($old, 'appicons');
        $this->forgetGeneratedIcons($client->slug);

        return redirect()->route('staff.appearance')->with('ok', $transparent
            ? 'App icon saved. It had transparent parts — they are shown white on phones. Upload a version with a filled background if you prefer another colour.'
            : 'App icon saved.');
    }

    public function removeIcon()
    {
        $client = Store::get();
        $theme = $client->theme();
        if ($theme->exists && $theme->icon_path) {
            Images::delete($theme->icon_path, 'appicons');
            $theme->update(['icon_path' => null]);
            $this->forgetGeneratedIcons($client->slug);
        }

        return redirect()->route('staff.appearance')->with('ok', 'Custom icon removed — the app uses one made from your logo again.');
    }

    private function forgetGeneratedIcons(string $slug): void
    {
        foreach (glob(public_path('uploads/icons/' . $slug . '-*')) ?: [] as $f) {
            @unlink($f);
        }
    }

    public function addBanner(Request $request)
    {
        $client = Store::get();
        $request->validate([
            'image'    => ['required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:' . (int) config('pointmember.upload_max_kb')],
            'link_url' => ['nullable', 'url:https,http', 'max:500'],
        ]);
        try {
            $path = Images::store($request->file('image'), 'banners', $client->slug);
        } catch (RuntimeException $e) {
            return back()->withErrors(['image' => $e->getMessage()]);
        }
        ClientBanner::create([
            'client_id' => $client->id, 'image_path' => $path, 'link_url' => $request->input('link_url') ?: null,
            'sort' => (int) $client->banners()->max('sort') + 1, 'active' => true,
        ]);

        return redirect()->route('staff.appearance')->with('ok', 'Banner added.');
    }

    public function updateBanner(Request $request, int $banner)
    {
        $b = $this->banner($banner);
        $action = (string) $request->input('action');
        if ($action === 'up' || $action === 'down') {
            $list = Store::get()->banners()->get()->values();
            $i = $list->search(fn ($x) => $x->id === $b->id);
            $j = $action === 'up' ? $i - 1 : $i + 1;
            if ($j >= 0 && $j < $list->count()) {
                $other = $list[$j];
                $list[$j] = $b;
                $list[$i] = $other;
            }
            foreach ($list as $pos => $item) {
                $item->update(['sort' => $pos]);
            }
        } elseif ($action === 'toggle') {
            $b->update(['active' => !$b->active]);
        }

        return redirect()->route('staff.appearance');
    }

    public function deleteBanner(int $banner)
    {
        $b = $this->banner($banner);
        Images::delete($b->image_path, 'banners');
        $b->delete();

        return redirect()->route('staff.appearance')->with('ok', 'Banner removed.');
    }

    private function banner(int $id): ClientBanner
    {
        return ClientBanner::where('client_id', Store::get()->id)->findOrFail($id);
    }
}
