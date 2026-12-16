<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Poll;
use App\Models\SecurityLog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class PollController extends Controller
{
    public function index()
    {
        $polls = Poll::withCount('responses')->latest('id')->get();
        return view('admin.polls.index', ['polls' => $polls]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:150', 'regex:/^[a-z0-9\-]+$/'],
            'description' => ['nullable', 'string', 'max:2000'],
            'mode' => ['required', 'in:blog_poll,survey'],
            'closes_at' => ['nullable', 'date'],
            'q_text' => ['required', 'array', 'min:1'],
            'q_text.*' => ['required', 'string', 'max:300'],
            'q_type' => ['required', 'array'],
            'q_type.*' => ['required', 'in:radio,checkbox,text'],
            'q_options' => ['nullable', 'array'],
            'q_required' => ['nullable', 'array'],
        ]);

        $questions = [];
        foreach ($data['q_text'] as $idx => $qText) {
            $qType = $data['q_type'][$idx] ?? 'radio';
            $rawOpts = (string) ($data['q_options'][$idx] ?? '');
            $opts = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $rawOpts))));
            if ($qType !== 'text' && count($opts) < 2) {
                return back()->withInput()->with('error', __('選択式の設問には2つ以上の選択肢（改行区切り）を入力してください。'));
            }
            $questions[] = [
                'id' => 'q' . ($idx + 1),
                'text' => trim($qText),
                'type' => $qType,
                'required' => isset($data['q_required'][$idx]),
                'options' => $qType === 'text' ? [] : $opts,
            ];
        }

        $baseSlug = trim((string) ($data['slug'] ?? ''));
        if ($baseSlug === '') {
            $baseSlug = Str::slug($data['title']) ?: 'poll-' . Str::lower(Str::random(6));
        }
        $slug = $baseSlug;
        $n = 2;
        while (Poll::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $n++;
        }

        $poll = Poll::create([
            'title' => $data['title'],
            'slug' => $slug,
            'description' => $data['description'] ?? null,
            'mode' => $data['mode'],
            'show_results_public' => $request->boolean('show_results_public'),
            'is_active' => true,
            'notify_discord' => $request->boolean('notify_discord'),
            'closes_at' => $data['closes_at'] ?? null,
            'questions_json' => $questions,
            'created_by' => auth()->id(),
        ]);

        SecurityLog::record('admin_action', 'info', ['action' => 'poll_create', 'poll_id' => $poll->id]);
        return redirect()->route('admin.polls.index')->with('status', __('アンケート・投票を作成しました（ショートコード: [[poll::id]]）。', ['id' => $poll->id]));
    }

    public function show(Poll $poll)
    {
        return view('admin.polls.show', [
            'poll' => $poll,
            'agg' => $poll->aggregateResults(),
            'responses' => $poll->responses()->latest('id')->take(100)->get(),
        ]);
    }

    public function toggle(Poll $poll)
    {
        $poll->update(['is_active' => !$poll->is_active]);
        return back()->with('status', __('受付状態を切り替えました。'));
    }

    public function destroy(Poll $poll)
    {
        $poll->delete();
        return redirect()->route('admin.polls.index')->with('status', __('アンケート・投票を削除しました。'));
    }

    public function exportCsv(Poll $poll): Response
    {
        $questions = is_array($poll->questions_json) ? $poll->questions_json : [];
        $responses = $poll->responses()->orderBy('id')->get();

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        $header = ['ID', 'Created At', 'Lang', 'Respondent'];
        foreach ($questions as $q) {
            $header[] = $q['text'] ?? $q['id'];
        }
        fputcsv($fh, $header);

        foreach ($responses as $r) {
            $row = [$r->id, $r->created_at?->format('Y-m-d H:i:s'), $r->lang, $r->respondent_name ?? ''];
            foreach ($questions as $q) {
                $ans = $r->answers_json[$q['id']] ?? '';
                $row[] = is_array($ans) ? implode(' / ', $ans) : (string) $ans;
            }
            fputcsv($fh, $row);
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        $fname = 'poll_' . $poll->slug . '_' . now()->format('Ymd') . '.csv';
        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$fname}\"",
        ]);
    }
}
