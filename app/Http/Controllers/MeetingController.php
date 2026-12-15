<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Meeting;
use App\Models\MemberPeriod;
use App\Support\PeriodContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MeetingController extends Controller
{
    public const TYPES = [
        'rapat_umum' => 'Rapat Umum',
        'rapat_bph' => 'Rapat BPH',
        'rapat_divisi' => 'Rapat Divisi',
        'rapat_proker' => 'Rapat Proker',
        'rapat_evaluasi' => 'Rapat Evaluasi',
    ];

    public function index(Request $request, PeriodContext $periodContext): View
    {
        $period = $periodContext->current();
        $types = self::TYPES;

        $meetings = Meeting::query()
            ->when($period, fn ($q) => $q->where('period_id', $period->id))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')))
            ->withCount([
                'attendances',
                'attendances as hadir_count' => fn ($q) => $q->where('status', 'hadir'),
            ])
            ->orderByDesc('held_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('meetings.index', compact('meetings', 'types'));
    }

    public function show(Meeting $meeting): View
    {
        $types = self::TYPES;

        $memberships = MemberPeriod::query()
            ->with(['member', 'division'])
            ->where('period_id', $meeting->period_id)
            ->where('status', 'aktif')
            ->orderBy('id')
            ->get();

        $existingAttendances = $meeting->attendances()
            ->get()
            ->keyBy('member_id');

        $summary = [
            'hadir' => $existingAttendances->where('status', 'hadir')->count(),
            'izin' => $existingAttendances->where('status', 'izin')->count(),
            'sakit' => $existingAttendances->where('status', 'sakit')->count(),
            'alpha' => $existingAttendances->where('status', 'alpha')->count(),
        ];

        return view('meetings.show', compact(
            'meeting',
            'types',
            'memberships',
            'existingAttendances',
            'summary'
        ));
    }

    public function store(Request $request, PeriodContext $periodContext): RedirectResponse
    {
        $period = $periodContext->current();
        if (! $period) {
            return back()->withErrors(['period' => 'Belum ada periode aktif.']);
        }

        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:191'],
            'type' => ['required', Rule::in(array_keys(self::TYPES))],
            'held_at' => ['required', 'date'],
            'minutes' => ['nullable', 'string'],
        ]);

        $meeting = Meeting::create([
            'period_id' => $period->id,
            'title' => $data['title'] ?? null,
            'type' => $data['type'],
            'held_at' => $data['held_at'],
            'minutes' => $data['minutes'] ?? null,
        ]);

        return redirect()
            ->route('meetings.show', $meeting)
            ->with('success', 'Rapat berhasil dibuat. Silakan isi notulensi dan absensi anggota.');
    }

    public function update(Request $request, Meeting $meeting): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:191'],
            'type' => ['required', Rule::in(array_keys(self::TYPES))],
            'held_at' => ['required', 'date'],
            'minutes' => ['nullable', 'string'],
        ]);

        $meeting->fill($data);
        if (! $meeting->isDirty()) {
            return back()->with('info', 'Tidak ada perubahan data.');
        }

        $meeting->save();

        return back()->with('success', 'Data rapat dan notulensi berhasil diperbarui.');
    }

    public function destroy(Meeting $meeting): RedirectResponse
    {
        $meeting->delete();

        return redirect()
            ->route('meetings.index')
            ->with('success', 'Data rapat beserta absensinya berhasil dihapus.');
    }

    public function saveAttendances(Request $request, Meeting $meeting): RedirectResponse
    {
        $data = $request->validate([
            'attendances' => ['required', 'array'],
            'attendances.*.status' => ['required', Rule::in(['hadir', 'izin', 'sakit', 'alpha'])],
            'attendances.*.reason' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($data, $meeting) {
            foreach ($data['attendances'] as $memberId => $entry) {
                Attendance::query()->updateOrCreate(
                    [
                        'meeting_id' => $meeting->id,
                        'member_id' => (int) $memberId,
                    ],
                    [
                        'status' => $entry['status'],
                        'reason' => $entry['status'] === 'hadir' ? null : ($entry['reason'] ?? null),
                    ]
                );
            }
        });

        return back()->with('success', 'Absensi rapat berhasil disimpan.');
    }
}
