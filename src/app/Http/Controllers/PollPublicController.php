<?php

namespace App\Http\Controllers;

use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\SiteSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PollPublicController extends Controller
{
    public function show(Request $request, string $slug)
    {
        $poll = Poll::where('slug', $slug)->firstOrFail();
        $lang = (string) ($request->route('lang') ?: \App\Services\TranslationService::defaultLang());
        $vHash = Poll::voterHashFor($poll->id, $request->ip(), $request->userAgent());

        $shared = app(BlogController::class)->publicSharedData($request);

        return view('blog.survey', array_merge($shared, [
            'poll' => $poll,
            'alreadyVoted' => $poll->hasVoted($vHash),
            'agg' => $poll->aggregateResults(),
        ]));
    }

    public function vote(Request $request, Poll $poll)
    {
        $lang = (string) $request->input('lang', \App\Services\TranslationService::defaultLang());
        if (!$poll->isOpen()) {
            $msg = $lang === 'ja' ? 'このアンケート・投票は受付を終了しています。' : 'This poll/survey is closed.';
            return $request->expectsJson()
                ? response()->json(['ok' => false, 'message' => $msg], 422)
                : back()->with('error', $msg);
        }

        $vHash = Poll::voterHashFor($poll->id, $request->ip(), $request->userAgent());
        if ($poll->hasVoted($vHash)) {
            $msg = $lang === 'ja' ? 'すでにご回答いただいています。ありがとうございます！' : 'You have already responded. Thank you!';
            return $request->expectsJson()
                ? response()->json([
                    'ok' => true,
                    'already_voted' => true,
                    'show_results' => $poll->show_results_public,
                    'agg' => $poll->show_results_public ? $poll->aggregateResults() : null,
                    'message' => $msg,
                ])
                : back()->with('status', $msg);
        }

        $rawAnswers = $request->input('answers', []);
        if (!is_array($rawAnswers)) {
            $rawAnswers = [];
        }

        $questions = is_array($poll->questions_json) ? $poll->questions_json : [];
        $cleanAnswers = [];
        foreach ($questions as $q) {
            $qid = (string) ($q['id'] ?? '');
            $type = (string) ($q['type'] ?? 'radio');
            $required = !empty($q['required']);
            $options = is_array($q['options'] ?? null) ? $q['options'] : [];
            $val = $rawAnswers[$qid] ?? null;

            if ($type === 'checkbox') {
                $arr = is_array($val) ? array_values(array_intersect($val, $options)) : [];
                if ($required && empty($arr)) {
                    $err = $lang === 'ja' ? '必須項目を選択してください。' : 'Please answer all required questions.';
                    return $request->expectsJson() ? response()->json(['ok' => false, 'message' => $err], 422) : back()->with('error', $err);
                }
                $cleanAnswers[$qid] = $arr;
            } elseif ($type === 'text') {
                $str = trim((string) ($val ?? ''));
                if ($required && $str === '') {
                    $err = $lang === 'ja' ? '必須項目を入力してください。' : 'Please fill in all required questions.';
                    return $request->expectsJson() ? response()->json(['ok' => false, 'message' => $err], 422) : back()->with('error', $err);
                }
                $cleanAnswers[$qid] = mb_substr($str, 0, 1000);
            } else {
                $str = trim((string) ($val ?? ''));
                if (!in_array($str, $options, true)) {
                    $str = '';
                }
                if ($required && $str === '') {
                    $err = $lang === 'ja' ? '必須項目を選択してください。' : 'Please select an option for all required questions.';
                    return $request->expectsJson() ? response()->json(['ok' => false, 'message' => $err], 422) : back()->with('error', $err);
                }
                $cleanAnswers[$qid] = $str;
            }
        }

        $respName = trim((string) $request->input('respondent_name', ''));
        PollResponse::create([
            'poll_id' => $poll->id,
            'lang' => mb_substr($lang, 0, 10),
            'voter_hash' => $vHash,
            'respondent_name' => $respName !== '' ? mb_substr($respName, 0, 120) : null,
            'answers_json' => $cleanAnswers,
            'created_at' => now(),
        ]);

        if ($poll->notify_discord) {
            $webhook = trim((string) SiteSetting::getValue('discord_webhook_url', ''));
            if ($webhook !== '') {
                $pollTitle = $poll->title;
                $totalCnt = $poll->responses()->count();
                app()->terminating(function () use ($webhook, $pollTitle, $totalCnt, $lang) {
                    try {
                        Http::timeout(8)->post($webhook, [
                            'embeds' => [[
                                'title' => "🗳️ アンケート新規回答: {$pollTitle}",
                                'description' => "累計回答数: **{$totalCnt} 件** (言語: `{$lang}`)",
                                'color' => 0x0F766E,
                                'timestamp' => now()->toIso8601String(),
                            ]],
                        ]);
                    } catch (\Throwable $e) {
                    }
                });
            }
        }

        $msg = $lang === 'ja' ? 'ご回答ありがとうございました！' : 'Thank you for your response!';
        return $request->expectsJson()
            ? response()->json([
                'ok' => true,
                'show_results' => $poll->show_results_public,
                'agg' => $poll->show_results_public ? $poll->aggregateResults() : null,
                'message' => $msg,
            ])
            : back()->with('status', $msg);
    }
}
