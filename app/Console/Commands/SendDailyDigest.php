<?php

namespace App\Console\Commands;

use App\Models\LeaveRequest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SendDailyDigest extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'app:send-daily-digest';

    /**
     * The console command description.
     */
    protected $description = 'ارسال خلاصه روزانه دورکاری و مرخصی‌های امروز از طریق Webhook';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $webhookUrl = config('services.digest.webhook_url');

        if (! $webhookUrl) {
            $this->warn('آدرس Webhook تنظیم نشده است. لطفاً DIGEST_WEBHOOK_URL را در فایل .env تنظیم کنید.');

            return self::FAILURE;
        }

        $today = now()->toDateString();

        $approvedToday = LeaveRequest::with('user')
            ->approved()
            ->today()
            ->get();

        $remoteWorkers = $approvedToday->where('type', 'remote');
        $onLeave = $approvedToday->whereIn('type', ['daily_leave', 'hourly_leave', 'sick_leave']);

        if ($approvedToday->isEmpty()) {
            $message = "🗓 *خلاصه امروز*\n\nامروز هیچ درخواست تایید شده‌ای وجود ندارد.";
        } else {
            $message = '🗓 *خلاصه امروز - '.now()->format('Y/m/d')."*\n\n";

            if ($remoteWorkers->isNotEmpty()) {
                $message .= "🏠 *دورکارهای امروز:*\n";
                foreach ($remoteWorkers as $request) {
                    $note = $request->note ? " - {$request->note}" : '';
                    $message .= "• {$request->user->name}{$note}\n";
                }
                $message .= "\n";
            }

            if ($onLeave->isNotEmpty()) {
                $message .= "🏖 *مرخصی‌های امروز:*\n";
                foreach ($onLeave as $request) {
                    $typeLabel = $request->type_label;
                    $timeInfo = '';
                    if ($request->type === 'hourly_leave' && $request->start_time) {
                        $timeInfo = " ({$request->start_time} تا {$request->end_time})";
                    }
                    $message .= "• {$request->user->name} - {$typeLabel}{$timeInfo}\n";
                }
            }
        }

        try {
            Http::post($webhookUrl, [
                'text' => $message,
            ]);

            $this->info('خلاصه روزانه با موفقیت ارسال شد.');

            return self::SUCCESS;
        } catch (\Exception $e) {
            $this->error('خطا در ارسال خلاصه روزانه: '.$e->getMessage());

            return self::FAILURE;
        }
    }
}
