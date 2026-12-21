<?php

namespace App\Console\Commands;

use App\Models\Customer;
use App\Services\RegistrationConfirmationNotifier;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SendCourseScheduleEmails extends Command
{
    protected $signature = 'courses:send-schedule-emails';
    protected $description = 'Send due course midpoint and fee reminders';

    public function handle(RegistrationConfirmationNotifier $notifier)
    {
        $today = Carbon::now('Asia/Kolkata')->startOfDay();

        Customer::query()
            ->whereNotNull('course_start_date')
            ->whereNotNull('course_end_date')
            ->whereNotNull('email')
            ->whereDate('course_start_date', '<=', $today->toDateString())
            ->whereDate('course_end_date', '>=', $today->toDateString())
            ->whereNotIn('status', ['completed', 'dropped course'])
            ->chunkById(100, function ($customers) use ($today, $notifier) {
                foreach ($customers as $customer) {
                    if ($customer->total_fees === null || !$customer->email) {
                        continue;
                    }

                    $start = Carbon::parse($customer->course_start_date->toDateString(), 'Asia/Kolkata')->startOfDay();
                    $end = Carbon::parse($customer->course_end_date->toDateString(), 'Asia/Kolkata')->startOfDay();
                    if ($end->lt($start)) {
                        continue;
                    }

                    $customer->load(['fees', 'discountCodeRecord']);
                    $net = $customer->netFees();
                    $paid = $customer->feesPaidTotal();
                    $days = (int) $start->diffInDays($end);
                    $midpoint = $start->copy()->addDays((int) ceil($days / 2));
                    $duration = array_search($customer->country, array_values(config('crm.durations', [])), true);
                    $longCourse = $duration !== false && $duration > 0;
                    $stages = [];

                    if ($longCourse && $net > 0 && $paid < $net * 0.5 && $customer->feesDue() > 0) {
                        $early = $start->copy()->addDays(22);
                        if ($early->lt($midpoint)) {
                            $stages['early'] = $early;
                        }
                    }
                    $stages['midpoint'] = $midpoint;
                    if ($customer->feesDue() > 0) {
                        $stages['final'] = $end->copy()->subDays(7);
                    }

                    foreach ($stages as $stage => $date) {
                        // Allow a missed daily run to recover, without sending historical reminders on deployment.
                        if ($date->lt($start) || $date->gt($today) || $date->lt($today->copy()->subDay()) || ($stage === 'early' && $today->gte($midpoint))) {
                            continue;
                        }

                        // Claim before calling Gmail. An uncertain result requires manual review.
                        $claimed = DB::table('course_email_deliveries')->insertOrIgnore([
                            'customer_id' => $customer->id,
                            'stage' => $stage,
                            'status' => 'processing',
                            'scheduled_date' => $date->toDateString(),
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        if (!$claimed) {
                            continue;
                        }

                        $sent = false;
                        try {
                            $sent = $notifier->sendScheduledCourseEmail($customer, $stage);
                        } catch (\Throwable $exception) {
                            Log::error('Scheduled course email failed.', ['customer_id' => $customer->id, 'stage' => $stage]);
                        }
                        DB::table('course_email_deliveries')
                            ->where('customer_id', $customer->id)->where('stage', $stage)
                            ->update(['status' => $sent ? 'sent' : 'review', 'sent_at' => $sent ? now() : null, 'updated_at' => now()]);
                    }
                }
            });

        return 0;
    }
}
