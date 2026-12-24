<?php

namespace App\Services\Provider;

use App\Enums\ProviderJobStatus;
use App\Models\Booking;
use App\Models\Driver;
use App\Models\Provider\ProviderNoShowReport;
use App\Models\Provider\ProviderPenalty;
use App\Models\User;
use App\Services\Web\WebEngagementNotificationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ProviderReliabilityService
{
    public function __construct(
        private ProviderRatingService $ratings,
        private ProviderCredibilityService $credibility,
        private WebEngagementNotificationService $notifications
    ) {
    }

    public function canReportNoShow(Booking $booking): bool
    {
        return $this->isDirect($booking)
            && in_array((int) $booking->booking_status, [ProviderJobStatus::REQUESTED, ProviderJobStatus::ACCEPTED], true)
            && !$this->reportForBooking($booking);
    }

    public function reportForBooking(Booking $booking): ?array
    {
        if (!Schema::hasTable('provider_no_show_reports')) {
            return null;
        }

        $report = ProviderNoShowReport::where('booking_id', $booking->id)->latest('id')->first();
        if (!$report) {
            return null;
        }

        return [
            'id' => (int) $report->id,
            'status' => (string) $report->status,
            'reason' => $report->reason,
            'provider_response' => $report->provider_response,
            'response_due_at' => $report->response_due_at ? $report->response_due_at->toIso8601String() : null,
            'reported_arrival' => (bool) $report->reported_arrival,
            'created_at' => $report->created_at ? $report->created_at->toIso8601String() : null,
        ];
    }

    public function reportNoShow(Booking $booking, $user, ?string $reason): ProviderNoShowReport
    {
        $this->assertOwner($booking, $user);
        $this->assertDirect($booking);

        if (!in_array((int) $booking->booking_status, [ProviderJobStatus::REQUESTED, ProviderJobStatus::ACCEPTED], true)) {
            throw ValidationException::withMessages(['no_show' => 'No-show reports are only available for pending or accepted engagements.']);
        }
        if (!Schema::hasTable('provider_no_show_reports')) {
            throw ValidationException::withMessages(['no_show' => 'No-show reporting is not available.']);
        }
        if (ProviderNoShowReport::where('booking_id', $booking->id)->exists()) {
            throw ValidationException::withMessages(['no_show' => 'This engagement already has a no-show report.']);
        }

        $weeklyLimit = max(1, (int) config('web.no_show_report_weekly_limit', 5));
        $weeklyCount = ProviderNoShowReport::where('user_id', $user->id)
            ->where('created_at', '>=', now()->subWeek())
            ->count();
        if ($weeklyCount >= $weeklyLimit) {
            throw ValidationException::withMessages(['no_show' => 'You have reached the weekly no-show report limit.']);
        }

        $meta = $this->engagementMeta($booking);
        $arrival = $meta['arrival'] ?? null;
        $hasArrival = is_array($arrival) && !empty($arrival['recorded_at']);
        $status = $hasArrival ? 'disputed' : 'pending';
        $responseHours = max(1, (int) config('web.no_show_provider_response_hours', 24));

        $report = ProviderNoShowReport::create([
            'booking_id' => $booking->id,
            'user_id' => $booking->user_id,
            'driver_id' => $booking->driver_id,
            'reason' => $this->trimText($reason, 1000),
            'status' => $status,
            'response_due_at' => $hasArrival ? null : now()->addHours($responseHours),
            'reported_arrival' => $hasArrival,
            'reporter_flagged' => $this->isReporterFlagged((int) $booking->user_id),
        ]);

        if ($hasArrival) {
            $this->ratings->recordEvent(
                (int) $booking->driver_id,
                (int) $booking->id,
                'no_show_disputed',
                1,
                null,
                ['report_id' => $report->id, 'reason' => 'arrival_evidence']
            );
        }

        $provider = Driver::find($booking->driver_id);
        if ($provider) {
            $this->notifications->notifyProvider(
                $provider,
                $booking,
                $hasArrival ? 'no_show_report_disputed' : 'no_show_report',
                $hasArrival ? 'No-show claim requires review' : 'Respond to a no-show report',
                $hasArrival
                    ? 'A customer reported a no-show, but arrival evidence was recorded. No penalty has been applied.'
                    : 'A customer reported that you did not arrive. Respond within ' . $responseHours . ' hours.',
                ['report_id' => $report->id, 'booking_id' => $booking->id, 'response_due_at' => $report->response_due_at]
            );
        }
        $this->notifyCustomer(
            $booking,
            'no_show_report_submitted',
            'No-show report submitted',
            $hasArrival
                ? 'The provider has arrival evidence, so this report was sent for review. No penalty was applied yet.'
                : 'We notified the provider and they have ' . $responseHours . ' hours to respond.',
            ['report_id' => $report->id, 'booking_id' => $booking->id]
        );

        return $report;
    }

    public function respondToReport(Driver $provider, ProviderNoShowReport $report, string $type, ?string $reason): ProviderNoShowReport
    {
        $this->assertReportOwner($provider, $report);
        if ($report->status !== 'pending') {
            throw ValidationException::withMessages(['response' => 'This report is no longer awaiting a response.']);
        }
        if ($report->response_due_at && $report->response_due_at->isPast()) {
            throw ValidationException::withMessages(['response' => 'The response window has closed. The report is awaiting automatic review.']);
        }

        $report->provider_response = $this->trimText($reason, 2000);
        $report->provider_responded_at = now();

        if ($report->reported_arrival) {
            $report->status = 'disputed';
            $report->save();
            $this->notifyCustomer(
                $this->bookingOrFail((int) $report->booking_id),
                'no_show_report_disputed',
                'No-show report is under review',
                'The provider disputed the report and arrival evidence was recorded. No penalty was applied.',
                ['report_id' => $report->id, 'booking_id' => $report->booking_id]
            );
            return $report;
        }

        if ($type === 'dispute') {
            $report->status = 'disputed';
            $report->save();
            $this->notifyCustomer(
                $this->bookingOrFail((int) $report->booking_id),
                'no_show_report_disputed',
                'No-show report is under review',
                'The provider disputed your report. An admin will review it before any penalty applies.',
                ['report_id' => $report->id, 'booking_id' => $report->booking_id]
            );
            return $report;
        }

        if ($type !== 'reason') {
            throw ValidationException::withMessages(['response' => 'Choose whether you want to dispute or explain the report.']);
        }
        if (mb_strlen((string) $report->provider_response) < 5) {
            throw ValidationException::withMessages(['reason' => 'Give a short explanation of what happened.']);
        }

        $report->status = 'provider_reason';
        $report->save();

        $booking = $this->bookingOrFail((int) $report->booking_id);
        $stars = max(1, (int) config('web.no_show_penalty_with_reason_stars', 2));
        $this->applyPenalty($provider, $booking, $report, $stars, 'No-show report: ' . $report->provider_response);
        $this->notifyCustomer(
            $booking,
            'no_show_report_penalized',
            'No-show penalty applied',
            'The provider explained the report and a low rating was added to the engagement.',
            ['report_id' => $report->id, 'booking_id' => $booking->id, 'stars' => $stars]
        );

        return $report;
    }

    public function applyDueReports(int $limit = 100): int
    {
        if (!Schema::hasTable('provider_no_show_reports')) {
            return 0;
        }

        $reports = ProviderNoShowReport::where('status', 'pending')
            ->whereNotNull('response_due_at')
            ->where('response_due_at', '<=', now())
            ->orderBy('response_due_at')
            ->limit(max(1, $limit))
            ->get();

        $applied = 0;
        foreach ($reports as $report) {
            DB::transaction(function () use ($report, &$applied) {
                $report = ProviderNoShowReport::where('id', $report->id)->lockForUpdate()->first();
                if (!$report || $report->status !== 'pending') {
                    return;
                }

                $provider = Driver::find($report->driver_id);
                if (!$provider) {
                    return;
                }
                $booking = $this->bookingOrFail((int) $report->booking_id);
                $stars = max(1, (int) config('web.no_show_penalty_no_reason_stars', 1));
                $this->applyPenalty(
                    $provider,
                    $booking,
                    $report,
                    $stars,
                    'No response to a no-show report within the response window.'
                );
                $report->status = 'penalized';
                $report->save();
                $applied++;

                $this->notifications->notifyProvider(
                    $provider,
                    $booking,
                    'no_show_penalty_applied',
                    'A no-show penalty was applied',
                    'You did not respond within the deadline, so a ' . $stars . '-star reliability rating was added.',
                    ['report_id' => $report->id, 'booking_id' => $booking->id, 'appealable' => true]
                );
                $this->notifyCustomer(
                    $booking,
                    'no_show_report_penalized',
                    'No-show report resolved',
                    'The provider did not respond, so a reliability rating was added.',
                    ['report_id' => $report->id, 'booking_id' => $booking->id, 'stars' => $stars]
                );
            });
        }

        return $applied;
    }

    public function resolveDispute(ProviderNoShowReport $report, string $decision, ?string $note, ?int $adminId): ProviderNoShowReport
    {
        if (!in_array($report->status, ['disputed', 'pending', 'provider_reason'], true)) {
            throw ValidationException::withMessages(['decision' => 'This report has already been resolved.']);
        }
        if ($decision !== 'dismiss' && !in_array($decision, ['uphold_reason', 'uphold_no_reason'], true)) {
            throw ValidationException::withMessages(['decision' => 'Choose dismiss or uphold.']);
        }

        $note = $this->trimText($note, 2000);
        $existingPenalty = Schema::hasTable('provider_penalties')
            ? ProviderPenalty::where('no_show_report_id', $report->id)
                ->whereIn('status', ['active', 'appealed'])
                ->latest('id')
                ->first()
            : null;

        if ($decision === 'dismiss') {
            if ($existingPenalty) {
                $this->reversePenalty($existingPenalty, $adminId, $note ?: 'Admin dismissed the no-show report.');
            }
            $report->status = 'dismissed';
            $report->resolved_at = now();
            $report->resolved_by = $adminId;
            $report->resolution_note = $note;
            $report->save();
            $this->recalculateReporterFlag((int) $report->user_id);

            $booking = $this->bookingOrFail((int) $report->booking_id);
            $this->notifyCustomer($booking, 'no_show_report_dismissed', 'No-show report dismissed', 'An admin reviewed the evidence and dismissed the report.', ['report_id' => $report->id]);
            $provider = Driver::find($report->driver_id);
            if ($provider) {
                $this->notifications->notifyProvider($provider, $booking, 'no_show_report_dismissed', 'No-show report dismissed', 'An admin reviewed your case and dismissed the report.', ['report_id' => $report->id]);
            }
            return $report;
        }

        $provider = Driver::find($report->driver_id);
        if (!$provider) {
            throw ValidationException::withMessages(['decision' => 'The provider for this report is no longer available.']);
        }

        $booking = $this->bookingOrFail((int) $report->booking_id);
        $report->resolved_at = now();
        $report->resolved_by = $adminId;
        $report->resolution_note = $note;

        if ($existingPenalty) {
            $report->status = 'penalized';
            $report->save();
            $this->notifyCustomer($booking, 'no_show_report_penalized', 'No-show report upheld', 'An admin upheld your report. The existing reliability rating remains in place.', ['report_id' => $report->id, 'stars' => $existingPenalty->stars]);
            $this->notifications->notifyProvider($provider, $booking, 'no_show_penalty_applied', 'No-show penalty upheld', 'An admin upheld the no-show report. The existing penalty remains in place and may be appealed.', ['report_id' => $report->id, 'appealable' => true]);
            return $report;
        }

        $stars = $decision === 'uphold_reason'
            ? max(1, (int) config('web.no_show_penalty_with_reason_stars', 2))
            : max(1, (int) config('web.no_show_penalty_no_reason_stars', 1));
        $this->applyPenalty($provider, $booking, $report, $stars, 'Admin upheld no-show report: ' . ($note ?: 'penalty applied.'));
        $report->status = 'penalized';
        $report->save();

        $this->notifyCustomer($booking, 'no_show_report_penalized', 'No-show report upheld', 'An admin upheld your report and applied a reliability rating.', ['report_id' => $report->id, 'stars' => $stars]);
        $this->notifications->notifyProvider($provider, $booking, 'no_show_penalty_applied', 'No-show penalty upheld', 'An admin upheld the no-show report and applied a penalty. You may appeal.', ['report_id' => $report->id, 'appealable' => true]);

        return $report;
    }

    public function appealPenalty(ProviderPenalty $penalty, Driver $provider, string $note): ProviderPenalty
    {
        if ((int) $penalty->driver_id !== (int) $provider->id) {
            throw ValidationException::withMessages(['appeal' => 'This penalty does not belong to you.']);
        }
        if (!in_array($penalty->status, ['active', 'appealed'], true)) {
            throw ValidationException::withMessages(['appeal' => 'This penalty can no longer be appealed.']);
        }
        if ($penalty->status === 'appealed') {
            return $penalty;
        }

        $note = $this->trimText($note, 2000);
        if (mb_strlen((string) $note) < 5) {
            throw ValidationException::withMessages(['appeal' => 'Give a short reason for your appeal.']);
        }

        $penalty->status = 'appealed';
        $penalty->appeal_note = $note;
        $penalty->appealed_at = now();
        $penalty->save();

        return $penalty;
    }

    public function reversePenalty(ProviderPenalty $penalty, ?int $adminId = null, ?string $note = null): ProviderPenalty
    {
        $this->ratings->reversePenaltyReview($penalty, $adminId, $note);

        if ($penalty->no_show_report_id && Schema::hasTable('provider_no_show_reports')) {
            $report = ProviderNoShowReport::find($penalty->no_show_report_id);
            if ($report) {
                $report->status = 'reversed';
                $report->resolved_at = now();
                $report->resolved_by = $adminId;
                $report->resolution_note = $note;
                $report->save();
                $this->recalculateReporterFlag((int) $report->user_id);
            }
        }

        if ($penalty->type === 'repeat_offender') {
            $this->ratings->deactivateEvents((int) $penalty->driver_id, 'repeat_offender');
            $this->clearSuspension((int) $penalty->driver_id);
        }

        $this->updateRepeatOffender($penalty->driver_id);

        $provider = Driver::find($penalty->driver_id);
        $booking = $penalty->booking_id ? Booking::find($penalty->booking_id) : null;
        if ($provider && $booking) {
            $this->notifications->notifyProvider(
                $provider,
                $booking,
                'penalty_reversed',
                'Penalty reversed',
                'An admin reversed this penalty. Your reliability score has been recalculated.',
                ['penalty_id' => $penalty->id, 'booking_id' => $booking->id]
            );
        }

        return $penalty;
    }

    public function providerCases(Driver $provider, int $limit = 50): array
    {
        $reports = [];
        if (Schema::hasTable('provider_no_show_reports')) {
            $reports = ProviderNoShowReport::where('driver_id', $provider->id)
                ->orderByDesc('id')
                ->limit($limit)
                ->get()
                ->map(function ($report) {
                    return [
                        'id' => (int) $report->id,
                        'booking_id' => (int) $report->booking_id,
                        'status' => (string) $report->status,
                        'reason' => $report->reason,
                        'provider_response' => $report->provider_response,
                        'response_due_at' => $report->response_due_at ? $report->response_due_at->toIso8601String() : null,
                        'can_respond' => $report->status === 'pending',
                    ];
                })
                ->all();
        }

        $penalties = [];
        if (Schema::hasTable('provider_penalties')) {
            $penalties = ProviderPenalty::where('driver_id', $provider->id)
                ->orderByDesc('id')
                ->limit($limit)
                ->get()
                ->map(function ($penalty) {
                    return [
                        'id' => (int) $penalty->id,
                        'booking_id' => $penalty->booking_id !== null ? (int) $penalty->booking_id : null,
                        'type' => (string) $penalty->type,
                        'status' => (string) $penalty->status,
                        'stars' => $penalty->stars !== null ? (int) $penalty->stars : null,
                        'reason' => $penalty->reason,
                        'appeal_note' => $penalty->appeal_note,
                        'can_appeal' => in_array($penalty->status, ['active', 'appealed'], true),
                    ];
                })
                ->all();
        }

        return ['reports' => $reports, 'penalties' => $penalties];
    }

    public function pendingCases(int $limit = 50): array
    {
        if (!Schema::hasTable('provider_no_show_reports') && !Schema::hasTable('provider_penalties')) {
            return [];
        }

        $cases = [];
        if (Schema::hasTable('provider_no_show_reports')) {
            $reports = ProviderNoShowReport::whereIn('status', ['pending', 'disputed', 'provider_reason'])
                ->orderByRaw("CASE WHEN status = 'disputed' THEN 0 ELSE 1 END")
                ->orderBy('id')
                ->limit($limit)
                ->get();

            foreach ($reports as $report) {
                $cases[] = [
                    'kind' => 'report',
                    'id' => (int) $report->id,
                    'booking_id' => (int) $report->booking_id,
                    'provider_id' => (int) $report->driver_id,
                    'provider' => $this->providerName((int) $report->driver_id),
                    'customer' => $this->customerName((int) $report->user_id),
                    'status' => (string) $report->status,
                    'reason' => $report->reason,
                    'provider_response' => $report->provider_response,
                    'reported_arrival' => (bool) $report->reported_arrival,
                    'response_due_at' => $report->response_due_at ? $report->response_due_at->toIso8601String() : null,
                    'reporter_flagged' => (bool) $report->reporter_flagged,
                    'created_at' => $report->created_at ? $report->created_at->toIso8601String() : null,
                ];
            }
        }

        if (Schema::hasTable('provider_penalties')) {
            $penalties = ProviderPenalty::where('status', 'appealed')
                ->orderBy('appealed_at')
                ->limit($limit)
                ->get();
            foreach ($penalties as $penalty) {
                $cases[] = [
                    'kind' => 'penalty',
                    'id' => (int) $penalty->id,
                    'booking_id' => $penalty->booking_id !== null ? (int) $penalty->booking_id : null,
                    'provider_id' => (int) $penalty->driver_id,
                    'provider' => $this->providerName((int) $penalty->driver_id),
                    'status' => 'appealed',
                    'reason' => $penalty->reason,
                    'appeal_note' => $penalty->appeal_note,
                    'stars' => $penalty->stars !== null ? (int) $penalty->stars : null,
                    'type' => $penalty->type,
                    'created_at' => $penalty->created_at ? $penalty->created_at->toIso8601String() : null,
                ];
            }
        }

        return array_slice($cases, 0, $limit);
    }

    public function recordResponse(Booking $booking, string $action): void
    {
        $minutes = 0;
        $start = $this->parseDate($booking->created_at ?? null);
        if ($start) {
            $minutes = max(0, (int) floor((now()->getTimestamp() - $start->getTimestamp()) / 60));
        }
        if ($minutes === 0) {
            $minutes = 1;
        }

        $target = max(1, (int) config('web.credibility_response_target_minutes', 60));
        $this->ratings->recordEvent(
            (int) $booking->driver_id,
            (int) $booking->id,
            'provider_response',
            $minutes > $target ? 2 : 0,
            $minutes,
            ['action' => $action]
        );
        $this->credibility->recalculate((int) $booking->driver_id);
    }

    public function recordCancellation(Booking $booking, ?string $reason = null): void
    {
        $scheduled = $this->scheduledAt($booking);
        $noticeHours = 0;
        if ($scheduled) {
            $noticeHours = (int) floor(($scheduled->getTimestamp() - now()->getTimestamp()) / 3600);
        }
        $excusedHours = max(0, (int) config('web.no_show_excused_cancel_hours', 2));
        $type = $noticeHours >= $excusedHours ? 'excused_cancellation' : 'late_cancellation';

        $this->ratings->recordEvent(
            (int) $booking->driver_id,
            (int) $booking->id,
            $type,
            $type === 'late_cancellation' ? 2 : 0,
            null,
            ['notice_hours' => $noticeHours, 'reason' => $reason]
        );
        $this->credibility->recalculate((int) $booking->driver_id);
    }

    public function recordArrival(Booking $booking): void
    {
        $this->ratings->recordArrival($booking);
        $this->credibility->recalculate((int) $booking->driver_id);
    }

    public function recordCompletion(Booking $booking): void
    {
        $this->credibility->recalculate((int) $booking->driver_id);
    }

    private function applyPenalty(
        Driver $provider,
        Booking $booking,
        ProviderNoShowReport $report,
        int $stars,
        string $reason
    ): ProviderPenalty {
        $this->ratings->recordEvent(
            (int) $provider->id,
            (int) $booking->id,
            'no_show',
            3,
            null,
            ['report_id' => $report->id, 'stars' => $stars]
        );

        $penalty = $this->ratings->createPenaltyReview($provider, $booking, $stars, 'no_show', $reason, (int) $report->id);
        $this->updateRepeatOffender((int) $provider->id);

        return $penalty;
    }

    private function updateRepeatOffender(int $driverId): void
    {
        if (!Schema::hasTable('provider_reliability_events')) {
            return;
        }

        $provider = Driver::find($driverId);
        if (!$provider) {
            return;
        }

        $window = max(1, (int) config('web.repeat_offender_window_days', 30));
        $count = DB::table('provider_reliability_events')
            ->where('driver_id', $driverId)
            ->where('event_type', 'no_show')
            ->where('is_active', true)
            ->where('occurred_at', '>=', now()->subDays($window))
            ->count();

        $warning = max(1, (int) config('web.repeat_offender_warning_count', 1));
        $visibility = max($warning, (int) config('web.repeat_offender_visibility_count', 2));
        $suspension = max($visibility, (int) config('web.repeat_offender_suspension_count', 3));
        $level = 0;
        if ($count >= $suspension) {
            $level = 3;
        } elseif ($count >= $visibility) {
            $level = 2;
        } elseif ($count >= $warning) {
            $level = 1;
        }

        $scoreRow = Schema::hasTable('provider_credibility_scores')
            ? DB::table('provider_credibility_scores')->where('driver_id', $driverId)->first()
            : null;
        $meta = $scoreRow && !empty($scoreRow->meta_json) ? (json_decode($scoreRow->meta_json, true) ?: []) : [];
        $previousLevel = (int) ($meta['repeat_offender_level'] ?? 0);
        $previousSuspension = (bool) ($meta['suspension_set_by_reliability'] ?? false);
        $suspensionUntil = $meta['suspension_until'] ?? null;

        if ($level > $previousLevel) {
            $messages = [
                1 => 'Warning: repeated no-show reports were recorded for your account.',
                2 => 'Repeated no-shows have reduced your discovery visibility.',
                3 => 'Repeated no-shows have temporarily suspended you from accepting new engagements.',
            ];
            $types = [
                1 => 'reliability_warning',
                2 => 'reliability_visibility_reduced',
                3 => 'reliability_suspended',
            ];
            $bookingId = DB::table('provider_reliability_events')
                ->where('driver_id', $driverId)
                ->where('event_type', 'no_show')
                ->where('is_active', true)
                ->orderByDesc('occurred_at')
                ->value('booking_id');
            $booking = $bookingId ? Booking::find($bookingId) : null;
            $this->notifications->notifyProvider(
                $provider,
                $booking ?: new Booking(['driver_id' => $driverId]),
                $types[$level],
                'Provider reliability notice',
                $messages[$level] . ' You can appeal from your provider dashboard.',
                ['level' => $level, 'no_show_count' => $count, 'appealable' => true]
            );

            if ($level >= 3) {
                $days = max(1, (int) config('web.repeat_offender_suspension_days', 7));
                $until = now()->addDays($days);
                if (Schema::hasColumn('drivers', 'is_suspended')) {
                    Driver::where('id', $driverId)->update(['is_suspended' => $until]);
                }
                $suspensionUntil = $until->toIso8601String();
                $previousSuspension = true;

                if (Schema::hasTable('provider_penalties')) {
                    $hasPenalty = ProviderPenalty::where('driver_id', $driverId)
                        ->where('type', 'repeat_offender')
                        ->whereIn('status', ['active', 'appealed'])
                        ->exists();
                    if (!$hasPenalty) {
                        ProviderPenalty::create([
                            'driver_id' => $driverId,
                            'type' => 'repeat_offender',
                            'stars' => null,
                            'reason' => $count . ' no-show reports in ' . $window . ' days.',
                            'status' => 'active',
                        ]);
                    }
                }
            }
        } elseif ($level < 3 && $previousSuspension) {
            $this->clearSuspension($driverId);
            $suspensionUntil = null;
            $previousSuspension = false;
        }

        $meta['repeat_no_show_count'] = $count;
        $meta['repeat_offender_level'] = $level;
        $meta['suspension_set_by_reliability'] = $previousSuspension;
        $meta['suspension_until'] = $suspensionUntil;

        if ($scoreRow && Schema::hasTable('provider_credibility_scores')) {
            DB::table('provider_credibility_scores')->where('driver_id', $driverId)->update([
                'meta_json' => json_encode($meta),
                'updated_at' => now(),
            ]);
        }
    }

    private function clearSuspension(int $driverId): void
    {
        $scoreRow = Schema::hasTable('provider_credibility_scores')
            ? DB::table('provider_credibility_scores')->where('driver_id', $driverId)->first()
            : null;
        $meta = $scoreRow && !empty($scoreRow->meta_json) ? (json_decode($scoreRow->meta_json, true) ?: []) : [];
        if (empty($meta['suspension_set_by_reliability'])) {
            return;
        }

        if (Schema::hasTable('drivers') && Schema::hasColumn('drivers', 'is_suspended')) {
            Driver::where('id', $driverId)
                ->whereNotNull('is_suspended')
                ->where('is_suspended', '<=', now()->addYears(1))
                ->update(['is_suspended' => null]);
        }
    }

    private function recalculateReporterFlag(int $userId): void
    {
        if (!Schema::hasTable('provider_no_show_reports')) {
            return;
        }

        $flagged = $this->isReporterFlagged($userId);
        ProviderNoShowReport::where('user_id', $userId)->update(['reporter_flagged' => $flagged]);
    }

    private function isReporterFlagged(int $userId): bool
    {
        if (!Schema::hasTable('provider_no_show_reports')) {
            return false;
        }

        $minimum = max(1, (int) config('web.no_show_reporter_min_reports', 5));
        $maxRate = max(0, (float) config('web.no_show_reporter_high_reversal_rate', 50));
        $total = ProviderNoShowReport::where('user_id', $userId)
            ->whereIn('status', ['dismissed', 'reversed', 'penalized', 'provider_reason'])
            ->count();
        if ($total < $minimum) {
            return false;
        }

        $reversed = ProviderNoShowReport::where('user_id', $userId)
            ->whereIn('status', ['dismissed', 'reversed'])
            ->count();

        return (100 * $reversed / $total) >= $maxRate;
    }

    private function assertReportOwner(Driver $provider, ProviderNoShowReport $report): void
    {
        if ((int) $report->driver_id !== (int) $provider->id) {
            throw ValidationException::withMessages(['response' => 'This report does not belong to you.']);
        }
    }

    private function assertOwner(Booking $booking, $user): void
    {
        if (!$user || (int) $booking->user_id !== (int) $user->id) {
            throw ValidationException::withMessages(['no_show' => 'This engagement does not belong to you.']);
        }
    }

    private function assertDirect(Booking $booking): void
    {
        if (!$this->isDirect($booking)) {
            throw ValidationException::withMessages(['no_show' => 'This action is only available for direct engagements.']);
        }
    }

    private function isDirect(Booking $booking): bool
    {
        return Schema::hasColumn('bookings', 'dispatch_mode')
            && (string) ($booking->dispatch_mode ?? '') === 'direct_engage';
    }

    private function bookingOrFail(int $bookingId): Booking
    {
        $booking = Booking::find($bookingId);
        if (!$booking) {
            throw ValidationException::withMessages(['booking' => 'Engagement not found.']);
        }

        return $booking;
    }

    private function notifyCustomer(Booking $booking, string $type, string $title, string $body, array $data = []): void
    {
        $customer = User::find($booking->user_id);
        if ($customer) {
            $this->notifications->notifyCustomer($customer, $booking, $type, $title, $body, $data);
        }
    }

    private function providerName(int $driverId): string
    {
        $provider = Driver::find($driverId);
        if (!$provider) {
            return 'Unknown provider';
        }
        $name = trim(($provider->first_name ?? '') . ' ' . ($provider->last_name ?? ''));

        return $name !== '' ? $name : 'Provider #' . $driverId;
    }

    private function customerName(int $userId): string
    {
        $user = User::find($userId);
        if (!$user) {
            return 'Unknown customer';
        }

        return $user->name ?? $user->UserName ?? ('Customer #' . $userId);
    }

    private function scheduledAt(Booking $booking): ?Carbon
    {
        $webRequest = $this->webMeta($booking);
        $scheduled = $this->parseDate($webRequest['preferred_time'] ?? null)
            ?: $this->parseDate($booking->later_booking_date ?? null);
        if ($scheduled) {
            return $scheduled;
        }

        $created = $this->parseDate($booking->created_at ?? null);
        if ($created) {
            return $created->addMinutes(max(1, (int) config('web.provider_default_job_duration_minutes', 60)));
        }

        return null;
    }

    private function engagementMeta(Booking $booking): array
    {
        if (!Schema::hasColumn('bookings', 'additional_information')) {
            return [];
        }
        $raw = $booking->additional_information;
        $raw = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);

        return (array) ($raw['web_engagement'] ?? []);
    }

    private function webMeta(Booking $booking): array
    {
        if (!Schema::hasColumn('bookings', 'additional_information')) {
            return [];
        }
        $raw = $booking->additional_information;
        $raw = is_array($raw) ? $raw : (json_decode((string) $raw, true) ?: []);

        return (array) ($raw['web_request'] ?? []);
    }

    private function parseDate($value): ?Carbon
    {
        if (empty($value)) {
            return null;
        }
        try {
            return Carbon::parse($value);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function trimText($value, int $maxLength): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : mb_substr($value, 0, $maxLength);
    }
}
