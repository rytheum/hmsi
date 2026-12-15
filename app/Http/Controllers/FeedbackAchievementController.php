<?php

namespace App\Http\Controllers;

use App\Enums\MemberRole;
use App\Models\Achievement;
use App\Models\Feedback;
use App\Models\MemberPeriod;
use App\Support\PeriodContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FeedbackAchievementController extends Controller
{
    public function indexFeedbacks(Request $request, PeriodContext $periodContext): View
    {
        $period = $periodContext->current();
        $canManage = $request->user()->hasRoleInPeriod($period, [MemberRole::Ketua, MemberRole::Wakil, MemberRole::Sekretaris]);
        $canSeeAnonymous = $request->user()->hasRoleInPeriod($period, [MemberRole::Ketua, MemberRole::Wakil]);

        $feedbacks = Feedback::query()
            ->with('reporter')
            ->when(! $canManage, fn ($q) => $q->where('reporter_id', $request->user()->id))
            ->orderByDesc('id')
            ->paginate(15);

        return view('feedbacks.index', compact('feedbacks', 'canManage', 'canSeeAnonymous'));
    }

    public function storeFeedback(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['aspirasi', 'laporan_pelanggaran'])],
            'content' => ['required', 'string', 'max:3000'],
            'is_anonymous' => ['nullable', 'boolean'],
        ]);

        Feedback::create([
            'reporter_id' => $request->user()->id,
            'type' => $data['type'],
            'content' => $data['content'],
            'is_anonymous' => (bool) ($data['is_anonymous'] ?? false),
            'status' => 'baru',
        ]);

        return back()->with('success', 'Aspirasi / laporan berhasil dikirim.');
    }

    public function updateFeedbackStatus(Request $request, Feedback $feedback): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['baru', 'ditinjau', 'selesai'])],
        ]);

        $feedback->update($data);

        return back()->with('success', 'Status aspirasi/laporan diperbarui.');
    }

    public function destroyFeedback(Feedback $feedback): RedirectResponse
    {
        if ($feedback->status !== 'selesai') {
            return back()->withErrors(['feedback' => 'Hanya aspirasi/laporan berstatus selesai yang dapat dihapus.']);
        }

        $feedback->delete();

        return back()->with('success', 'Aspirasi/laporan berhasil dihapus.');
    }

    public function indexAchievements(PeriodContext $periodContext): View
    {
        $period = $periodContext->current();

        $memberships = $period
            ? MemberPeriod::query()->with('member')->where('period_id', $period->id)->where('status', 'aktif')->get()
            : collect();

        $achievements = Achievement::query()
            ->with('member')
            ->orderByDesc('achieved_at')
            ->paginate(15);

        return view('achievements.index', compact('achievements', 'memberships'));
    }

    public function storeAchievement(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'member_id' => ['required', 'exists:members,id'],
            'title' => ['required', 'string', 'max:191'],
            'category' => ['required', Rule::in(['akademik', 'non_akademik', 'organisasi', 'kompetisi'])],
            'achieved_at' => ['required', 'date'],
            'cert_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $certUrl = null;
        if ($request->hasFile('cert_file')) {
            $path = $request->file('cert_file')->store('certificates', 'public');
            $certUrl = Storage::url($path);
        }

        Achievement::create([
            'member_id' => $data['member_id'],
            'title' => $data['title'],
            'category' => $data['category'],
            'achieved_at' => $data['achieved_at'],
            'cert_url' => $certUrl,
        ]);

        return back()->with('success', 'Prestasi anggota berhasil dicatat.');
    }

    public function destroyAchievement(Achievement $achievement): RedirectResponse
    {
        $achievement->delete();

        return back()->with('success', 'Data prestasi dihapus.');
    }
}
