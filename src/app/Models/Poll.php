<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Poll extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'description',
        'mode',
        'show_results_public',
        'is_active',
        'notify_discord',
        'closes_at',
        'questions_json',
        'created_by',
    ];

    protected $casts = [
        'show_results_public' => 'boolean',
        'is_active' => 'boolean',
        'notify_discord' => 'boolean',
        'closes_at' => 'datetime',
        'questions_json' => 'array',
    ];

    public function responses(): HasMany
    {
        return $this->hasMany(PollResponse::class);
    }

    public function isOpen(): bool
    {
        if (!$this->is_active) {
            return false;
        }
        if ($this->closes_at && $this->closes_at->isPast()) {
            return false;
        }
        return true;
    }

    public static function voterHashFor(int $pollId, ?string $ip, ?string $ua): string
    {
        $key = (string) config('app.key', 'yap');
        return substr(hash_hmac('sha256', $pollId . '|' . ($ip ?? '') . '|' . ($ua ?? ''), $key), 0, 20);
    }

    public function hasVoted(string $voterHash): bool
    {
        return $this->responses()->where('voter_hash', $voterHash)->exists();
    }

    /**
     * Aggregate responses per question for live bar charts and admin dashboard.
     */
    public function aggregateResults(): array
    {
        $responses = $this->responses()->latest('id')->get();
        $total = $responses->count();
        $questions = is_array($this->questions_json) ? $this->questions_json : [];
        $summary = [];

        foreach ($questions as $q) {
            $qid = (string) ($q['id'] ?? '');
            $type = (string) ($q['type'] ?? 'radio');
            $options = is_array($q['options'] ?? null) ? $q['options'] : [];

            if ($type === 'text') {
                $texts = [];
                foreach ($responses as $r) {
                    $ans = $r->answers_json[$qid] ?? null;
                    if (is_string($ans) && trim($ans) !== '') {
                        $texts[] = [
                            'text' => trim($ans),
                            'name' => $r->respondent_name,
                            'lang' => $r->lang,
                            'created_at' => $r->created_at?->format('Y-m-d H:i'),
                        ];
                    }
                }
                $summary[] = [
                    'id' => $qid,
                    'text' => (string) ($q['text'] ?? ''),
                    'type' => 'text',
                    'count' => count($texts),
                    'answers' => $texts,
                ];
                continue;
            }

            $counts = [];
            foreach ($options as $opt) {
                $counts[$opt] = 0;
            }
            $qAnswered = 0;
            foreach ($responses as $r) {
                $ans = $r->answers_json[$qid] ?? null;
                if ($ans === null || $ans === '' || $ans === []) {
                    continue;
                }
                $qAnswered++;
                $vals = is_array($ans) ? $ans : [(string) $ans];
                foreach ($vals as $v) {
                    if (array_key_exists($v, $counts)) {
                        $counts[$v]++;
                    }
                }
            }

            $optRows = [];
            $denom = max(1, $qAnswered);
            foreach ($counts as $label => $cnt) {
                $optRows[] = [
                    'label' => $label,
                    'count' => $cnt,
                    'pct' => $qAnswered > 0 ? round(($cnt / $denom) * 100, 1) : 0.0,
                ];
            }

            $summary[] = [
                'id' => $qid,
                'text' => (string) ($q['text'] ?? ''),
                'type' => $type,
                'answered' => $qAnswered,
                'options' => $optRows,
            ];
        }

        return [
            'total' => $total,
            'questions' => $summary,
        ];
    }

    /**
     * Expand [[poll:ID]] shortcodes inside article/page HTML.
     */
    public static function expandShortcodes(string $html, string $lang = 'ja'): string
    {
        if (!str_contains($html, '[[poll:') || !Schema::hasTable('polls')) {
            return $html;
        }

        return (string) preg_replace_callback('/(?:<p>\s*)?\[\[poll:(\d+)\]\](?:\s*<\/p>)?/', function ($m) use ($lang) {
            $poll = self::find((int) $m[1]);
            if (!$poll) {
                return '';
            }
            $req = request();
            $vHash = self::voterHashFor($poll->id, $req->ip(), $req->userAgent());
            return view('blog.partials.poll-widget', [
                'poll' => $poll,
                'currentLang' => $lang,
                'alreadyVoted' => $poll->hasVoted($vHash),
                'agg' => $poll->aggregateResults(),
            ])->render();
        }, $html);
    }
}
