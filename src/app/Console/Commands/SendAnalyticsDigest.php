<?php

namespace App\Console\Commands;

use App\Http\Controllers\Admin\AnalyticsController;
use Illuminate\Console\Command;

class SendAnalyticsDigest extends Command
{
    protected $signature = 'yap:analytics-digest {--days=1 : Number of days to summarize (1, 7, 30, 90, or all)}';
    protected $description = 'Send built-in multilingual analytics summary to Discord Webhook';

    public function handle(): int
    {
        $days = (string) $this->option('days');
        $ok = AnalyticsController::dispatchDiscordDigest($days);
        if ($ok) {
            $this->info("Analytics digest ({$days}) sent to Discord.");
            return self::SUCCESS;
        }
        $this->error('Failed to send analytics digest (check discord_webhook_url).');
        return self::FAILURE;
    }
}
