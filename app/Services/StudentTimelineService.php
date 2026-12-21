<?php

namespace App\Services;

use App\Models\Customer;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class StudentTimelineService
{
    /**
     * Build a student-facing timeline from existing CRM events.
     */
    public static function for(Customer $customer): Collection
    {
        $events = collect();

        $events->push(self::event(
            $customer->created_at,
            'Application created',
            'Your application was registered with PID ' . $customer->pid . '.',
            'created'
        ));

        foreach ($customer->remarks as $remark) {
            $title = $remark->status_update
                ? 'Status: ' . ucwords($remark->status_update)
                : 'Counselor update';

            $description = trim((string) $remark->message);
            if ($remark->user) {
                $description .= ($description !== '' ? ' — ' : '') . 'by ' . $remark->user->name;
            }

            $events->push(self::event($remark->created_at, $title, $description, 'remark'));
        }

        foreach ($customer->fees as $fee) {
            $amount = number_format((float) $fee->amount, 2);
            $description = trim((string) $fee->purpose);
            if ($fee->payment_method) {
                $description .= ($description !== '' ? ' · ' : '') . ucfirst($fee->payment_method);
            }

            $events->push(self::event(
                $fee->created_at,
                ($fee->isRefund() ? 'Refund' : 'Fee payment') . ' of ' . $amount,
                $description,
                $fee->isRefund() ? 'refund' : 'fee'
            ));
        }

        if ($customer->course_start_date) {
            $events->push(self::event(
                $customer->course_start_date,
                'Course started',
                trim(($customer->visa_type ?: 'Your course') . ' · ' . ($customer->duration_label ?: 'Duration not set')),
                'course'
            ));
        }

        if ($customer->course_end_date) {
            $events->push(self::event(
                $customer->course_end_date,
                'Course end date',
                'Scheduled completion of your course.',
                'course'
            ));
        }

        if ($customer->status === 'completed') {
            $events->push(self::event(
                $customer->course_end_date ?: $customer->updated_at,
                'Course completed',
                'Your course has been marked complete.',
                'complete'
            ));
        }

        if ($customer->certificate) {
            $events->push(self::event(
                $customer->certificate->created_at,
                'Certificate issued',
                'Certificate number ' . $customer->certificate->certificate_number . '.',
                'certificate'
            ));
        }

        return $events
            ->filter(fn ($event) => $event['date'] !== null)
            ->sortByDesc('date')
            ->values();
    }

    private static function event($date, string $title, string $description, string $type): array
    {
        return [
            'date' => $date ? Carbon::parse($date) : null,
            'title' => $title,
            'description' => $description,
            'type' => $type,
        ];
    }
}
