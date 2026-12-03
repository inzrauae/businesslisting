<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Plan;
use App\Models\Setting;
use App\Models\NotificationLog;
use App\Support\SiteData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings', [
            'settings' => collect(array_keys(Setting::DEFAULTS))->mapWithKeys(fn ($k) => [$k => Setting::get($k)]),
            'plans' => Plan::orderBy('sort')->get(),
            'categories' => Category::orderBy('group')->orderBy('sort')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'site_phone' => ['required', 'regex:/^0\d{9}$/'],
            'site_whatsapp' => ['required', 'regex:/^94\d{9}$/'],
            'support_hours' => 'required|string|max:80',
            'facebook_url' => 'nullable|url|max:200',
            'bank_details' => 'nullable|string|max:600',
            'auto_approve_free' => 'nullable|boolean',
        ]);
        $v['auto_approve_free'] = $request->boolean('auto_approve_free') ? '1' : '0';
        foreach ($v as $k => $val) {
            Setting::put($k, $val);
        }
        SiteData::forget();

        return back()->with('ok', 'Settings saved.');
    }

    public function updatePlan(Request $request, Plan $plan): RedirectResponse
    {
        $v = $request->validate([
            'name' => 'required|string|max:40',
            'price' => 'required|integer|min:0|max:1000000',
            'days' => 'required|integer|min:1|max:365',
            'photo_limit' => 'required|integer|min:1|max:20',
            'ribbon' => 'nullable|string|max:30',
            'description' => 'nullable|string|max:200',
            'is_active' => 'nullable|boolean',
            'can_receive_messages' => 'nullable|boolean',
            'can_receive_offers' => 'nullable|boolean',
        ]);
        $v['is_active'] = $request->boolean('is_active');
        $v['can_receive_messages'] = $request->boolean('can_receive_messages');
        $v['can_receive_offers'] = $request->boolean('can_receive_offers');
        $plan->update($v);

        return back()->with('ok', "{$plan->name} package saved.");
    }

    public function updateCategory(Request $request, Category $category): RedirectResponse
    {
        $v = $request->validate([
            'name' => 'required|string|max:40',
            'description' => 'nullable|string|max:80',
            'is_active' => 'nullable|boolean',
        ]);
        $v['is_active'] = $request->boolean('is_active');
        $category->update($v);

        return back()->with('ok', "{$category->name} saved.");
    }

    public function smsLog(): View
    {
        return view('admin.sms', ['logs' => NotificationLog::latest()->paginate(40)]);
    }
}
