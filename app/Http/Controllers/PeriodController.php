<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\MemberPeriod;
use App\Models\Period;
use App\Models\Setting;
use App\Support\PeriodContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PeriodController extends Controller
{
    public function index(): View
    {
        $periods = Period::query()
            ->withCount(['memberPeriods', 'divisions'])
            ->orderByDesc('start_date')
            ->get();

        return view('periods.index', compact('periods'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'is_active' => ['nullable', 'boolean'],
            'copy_from_period_id' => ['nullable', 'integer', 'exists:periods,id'],
            'copy_divisions' => ['nullable', 'boolean'],
            'copy_members' => ['nullable', 'boolean'],
            'min_angkatan' => ['nullable', 'integer', 'min:2000', 'max:2100'],
            'keep_nims' => ['nullable', 'string', 'max:500'],
            'copy_settings' => ['nullable', 'boolean'],
        ]);

        DB::transaction(function () use ($data) {
            $isActive = (bool) ($data['is_active'] ?? false);
            $previousActive = $isActive ? Period::active() : null;

            if ($isActive) {
                Period::query()->update(['is_active' => false]);
            }

            $period = Period::create([
                'name' => $data['name'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'is_active' => $isActive,
            ]);

            if (! empty($data['copy_from_period_id'])) {
                $source = Period::query()->find($data['copy_from_period_id']);
                if ($source) {
                    $this->carryOverFromPeriod($source, $period, $data);
                }
            }

            if ($isActive && Auth::check()) {
                $this->ensureActorAccessInPeriod(Auth::user(), $previousActive, $period);
            }
        });

        return back()->with('success', 'Periode kepengurusan berhasil ditambahkan.');
    }

    public function update(Request $request, Period $period): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ]);

        $period->fill($data);
        if (! $period->isDirty()) {
            return back()->with('info', 'Tidak ada perubahan data.');
        }

        $period->save();

        return back()->with('success', "Periode {$period->name} berhasil diperbarui.");
    }

    public function destroy(Period $period): RedirectResponse
    {
        if ($period->is_active) {
            return back()->withErrors(['period' => 'Periode aktif tidak dapat dihapus. Aktifkan periode lain terlebih dahulu.']);
        }

        $name = $period->name;
        $period->delete();

        return back()->with('success', "Periode {$name} berhasil dihapus.");
    }

    public function activate(Period $period, PeriodContext $periodContext): RedirectResponse
    {
        DB::transaction(function () use ($period) {
            $previousActive = Period::active();

            Period::query()->where('id', '!=', $period->id)->update(['is_active' => false]);
            $period->update(['is_active' => true]);

            if (Auth::check()) {
                $this->ensureActorAccessInPeriod(Auth::user(), $previousActive, $period);
            }
        });

        $periodContext->switchTo($period->id);

        return back()->with('success', "Periode {$period->name} kini menjadi periode aktif.");
    }

    public function switch(Request $request, PeriodContext $periodContext): RedirectResponse
    {
        $data = $request->validate([
            'period_id' => ['required', 'integer', 'exists:periods,id'],
        ]);

        $periodContext->switchTo((int) $data['period_id']);

        return back()->with('success', 'Tampilan periode berhasil dialihkan.');
    }

    protected function carryOverFromPeriod(Period $source, Period $target, array $options): void
    {
        $divisionMap = [];

        if (! empty($options['copy_divisions'])) {
            $sourceDivisions = Division::query()->where('period_id', $source->id)->get();
            foreach ($sourceDivisions as $div) {
                $cloned = Division::create([
                    'period_id' => $target->id,
                    'name' => $div->name,
                ]);
                $divisionMap[$div->id] = $cloned->id;
            }
        }

        if (! empty($options['copy_settings'])) {
            $sourceSettings = Setting::query()->where('period_id', $source->id)->get();
            foreach ($sourceSettings as $setting) {
                Setting::setForPeriod($target->id, $setting->key, $setting->value);
            }
        }

        if (! empty($options['copy_members'])) {
            $minAngkatan = ! empty($options['min_angkatan']) ? (int) $options['min_angkatan'] : null;
            $keepNims = collect(explode(',', (string) ($options['keep_nims'] ?? '')))
                ->map(fn (string $nim) => trim($nim))
                ->filter()
                ->all();

            $sourceMemberships = MemberPeriod::query()
                ->with('member')
                ->where('period_id', $source->id)
                ->where('status', 'aktif')
                ->get();

            foreach ($sourceMemberships as $mp) {
                $member = $mp->member;
                if (! $member) {
                    continue;
                }

                $isKeptException = in_array($member->nim, $keepNims, true);
                $meetsAngkatan = $minAngkatan === null || ($member->angkatan !== null && $member->angkatan >= $minAngkatan);

                if (! $isKeptException && ! $meetsAngkatan) {
                    continue;
                }

                MemberPeriod::query()->updateOrCreate(
                    [
                        'member_id' => $member->id,
                        'period_id' => $target->id,
                    ],
                    [
                        'division_id' => $mp->division_id ? ($divisionMap[$mp->division_id] ?? null) : null,
                        'position' => $mp->position,
                        'role' => $mp->role,
                        'status' => 'aktif',
                    ]
                );
            }
        }
    }

    protected function ensureActorAccessInPeriod($user, ?Period $previousActive, Period $targetPeriod): void
    {
        $alreadyHasMembership = MemberPeriod::query()
            ->where('member_id', $user->id)
            ->where('period_id', $targetPeriod->id)
            ->exists();

        if ($alreadyHasMembership) {
            return;
        }

        $previousMembership = $previousActive ? $user->membershipForPeriod($previousActive) : null;
        if (! $previousMembership) {
            return;
        }

        MemberPeriod::create([
            'member_id' => $user->id,
            'period_id' => $targetPeriod->id,
            'division_id' => null,
            'position' => $previousMembership->position,
            'role' => $previousMembership->role,
            'status' => 'aktif',
        ]);
    }
}
