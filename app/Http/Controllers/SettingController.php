<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Support\PeriodContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    protected const CORE_KEYS = [
        'kas_monthly_amount',
        'lpj_deadline_days',
        'approval_order',
    ];

    public function index(PeriodContext $periodContext): View
    {
        $period = $periodContext->current();

        $settings = [
            'kas_monthly_amount' => $period ? Setting::getForPeriod($period->id, 'kas_monthly_amount', '15000') : '15000',
            'lpj_deadline_days' => $period ? Setting::getForPeriod($period->id, 'lpj_deadline_days', '14') : '14',
            'approval_order' => $period
                ? Setting::getForPeriod($period->id, 'approval_order', 'Ketua HMSI, Ketua Pelaksana, BEM FTC, BPM FTC, Kaprodi, Dekan FTC, WR III')
                : '',
        ];

        $customSettings = $period
            ? Setting::query()
                ->where('period_id', $period->id)
                ->whereNotIn('key', self::CORE_KEYS)
                ->orderBy('key')
                ->get()
            : collect();

        return view('settings.index', compact('settings', 'customSettings'));
    }

    public function update(Request $request, PeriodContext $periodContext): RedirectResponse
    {
        $period = $periodContext->current();
        if (! $period) {
            return back()->withErrors(['period' => 'Belum ada periode aktif.']);
        }

        $data = $request->validate([
            'kas_monthly_amount' => ['required', 'numeric', 'min:0'],
            'lpj_deadline_days' => ['required', 'integer', 'min:1', 'max:90'],
            'approval_order' => ['required', 'string'],
        ]);

        $changed = false;
        foreach ($data as $key => $value) {
            $current = Setting::getForPeriod($period->id, $key);
            if ((string) $current !== (string) $value) {
                Setting::setForPeriod($period->id, $key, (string) $value);
                $changed = true;
            }
        }

        if (! $changed) {
            return back()->with('info', 'Tidak ada perubahan data.');
        }

        return back()->with('success', 'Pengaturan SOP periode berhasil disimpan.');
    }

    public function storeCustom(Request $request, PeriodContext $periodContext): RedirectResponse
    {
        $period = $periodContext->current();
        if (! $period) {
            return back()->withErrors(['period' => 'Belum ada periode aktif.']);
        }

        $data = $request->validate([
            'key' => ['required', 'string', 'max:100', 'alpha_dash'],
            'value' => ['nullable', 'string', 'max:1000'],
        ]);

        Setting::setForPeriod($period->id, $data['key'], $data['value'] ?? '');

        return back()->with('success', "Parameter {$data['key']} berhasil disimpan.");
    }

    public function destroy(Setting $setting): RedirectResponse
    {
        if (in_array($setting->key, self::CORE_KEYS, true)) {
            return back()->withErrors(['setting' => 'Parameter SOP utama tidak dapat dihapus.']);
        }

        $setting->delete();

        return back()->with('success', 'Parameter tambahan berhasil dihapus.');
    }
}
