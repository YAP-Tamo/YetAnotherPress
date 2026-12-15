<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DownloadLead;
use App\Models\Inquiry;
use Illuminate\Http\Request;

class InquiryController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');
        $inquiries = Inquiry::query()
            ->when(in_array($status, ['new', 'in_progress', 'done'], true), fn ($q) => $q->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $leads = DownloadLead::with('download')->latest('id')->take(50)->get();

        return view('admin.inquiries.index', [
            'inquiries' => $inquiries,
            'leads' => $leads,
            'status' => $status,
            'statuses' => Inquiry::STATUSES,
            'categories' => Inquiry::CATEGORIES,
        ]);
    }

    public function update(Request $request, Inquiry $inquiry)
    {
        $data = $request->validate([
            'status' => ['required', 'in:new,in_progress,done'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);
        $inquiry->update($data);

        return back()->with('status', __('お問い合わせの対応ステータスを更新しました。'));
    }

    public function destroy(Inquiry $inquiry)
    {
        $inquiry->delete();
        return back()->with('status', __('お問い合わせを削除しました。'));
    }

    public function exportCsv()
    {
        $rows = Inquiry::latest('id')->get();
        $out = "\xEF\xBB\xBFID,日時,状態,種別,会社名,お名前,メール,電話,件名,内容,社内メモ\n";
        foreach ($rows as $r) {
            $cols = [
                $r->id,
                $r->created_at?->format('Y-m-d H:i'),
                Inquiry::STATUSES[$r->status] ?? $r->status,
                Inquiry::CATEGORIES[$r->category] ?? $r->category,
                $r->company,
                $r->name,
                $r->email,
                $r->phone,
                $r->subject,
                $r->message,
                $r->admin_note,
            ];
            $escaped = array_map(fn ($v) => '"' . str_replace('"', '""', (string) $v) . '"', $cols);
            $out .= implode(',', $escaped) . "\n";
        }

        return response($out, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="yap-inquiries-' . now()->format('Ymd') . '.csv"',
        ]);
    }
}
