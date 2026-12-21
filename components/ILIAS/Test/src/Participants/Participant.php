<?php

/**
 * This file is part of ILIAS, a powerful learning management system
 * published by ILIAS open source e-Learning e.V.
 *
 * ILIAS is licensed with the GPL-3.0,
 * see https://www.gnu.org/licenses/gpl-3.0.en.html
 * You should have received a copy of said license along with the
 * source code, too.
 *
 * If this is not the case or you just want to try ILIAS, you'll find
 * us at:
 * https://www.ilias.de
 * https://github.com/ILIAS-eLearning
 *
 *********************************************************************/

declare(strict_types=1);

namespace ILIAS\Test\Participants;

use ilObjectFactory;
use ILIAS\Language\Language;
use ILIAS\Test\Results\Data\AttemptOverview;

class Participant
{
    private ?AttemptOverview $attempt_overview = null;
    private ?\DateTimeImmutable $running_attempt_start = null;

    public function __construct(
        private readonly User $user,
        private readonly ?int $active_id = null,
        private readonly ?int $test_id = null,
        private readonly ?string $anonymous_id = null,
        private int $extra_time = 0,
        private readonly int $attempts = 0,
        private ?string $client_ip_ranges = null,
        private readonly ?int $invitation_date = null,
        private readonly ?bool $submitted = null,
        private readonly ?int $last_started_attempt = null,
        private readonly ?int $last_finished_attempt = null,
        private readonly bool $unfinished_attempts = false,
        private readonly ?\DateTimeImmutable $first_access = null,
        private readonly ?\DateTimeImmutable $last_access = null,
        private readonly bool $scoring_finalized = false
    ) {
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getActiveId(): ?int
    {
        return $this->active_id;
    }

    public function getTestId(): ?int
    {
        return $this->test_id;
    }

    public function getAnonymousId(): ?string
    {
        return $this->anonymous_id;
    }

    public function getExtraTime(): int
    {
        return $this->extra_time;
    }
    public function withAddedExtraTime(int $extra_time): self
    {
        $clone = clone $this;
        $clone->extra_time += $extra_time;
        return $clone;
    }

    public function getAttempts(): int
    {
        return $this->attempts;
    }

    public function getClientIpRanges(bool $resolve = false): ?string
    {
        if (!$resolve) return $this->client_ip_ranges;
        if ($this->client_ip_ranges === null) return null; 
        
        $ranges = [];

        foreach(explode(',', $this->client_ip_ranges) as $v) {

            if (str_starts_with($v, 'ref_')) {
                $obj = ilObjectFactory::getInstanceByRefId(
                    (int) str_replace('ref_', '', $v), false
                );

                $ranges[] = $obj->getTitle();
            } else {
                $ranges[] = $v;
            }
        }
 
        return implode(",", $ranges);
    }

    public function withClientIpRanges(?string $ip_ranges): self
    {
        if ($ip_ranges === '') {
            $ip_ranges = null;
        }
        $clone = clone $this;
        $clone->client_ip_ranges = $ip_ranges;
        return $clone;
    }

    public function getInvitationDate(): ?int
    {
        return $this->invitation_date;
    }

    public function isInvitedParticipant(): bool
    {
        return $this->invitation_date > 0;
    }

    public function getSubmitted(): ?bool
    {
        return $this->submitted;
    }

    public function getTotalDuration(?int $processing_time): int
    {
        if (!$processing_time) {
            return 0;
        }

        return $processing_time + $this->extra_time * 60;
    }
 
    public function getLastStartedAttempt(): ?int
    {
        return $this->last_started_attempt;
    }

    public function getLastFinishedAttempt(): ?int
    {
        return $this->last_finished_attempt;
    }

    public function hasUnfinishedAttempts(): bool
    {
        return $this->unfinished_attempts;
    }

    public function getFirstAccess(): ?\DateTimeImmutable
    {
        return $this->first_access;
    }

    public function getLastAccess(): ?\DateTimeImmutable
    {
        return $this->last_access;
    }

    public function hasAnsweredQuestionsForScoredAttempt(): bool
    {
        return $this->attempt_overview?->hasAnsweredQuestions() ?? false;
    }

    public function getRemainingDuration(
        int $processing_time,
        bool $reset_time_on_new_attempt
    ): int {
        $remaining = $this->getTotalDuration($processing_time);

        $start = $this->getFirstAccess()?->getTimestamp();
        if ($reset_time_on_new_attempt) {
            $start = $this->running_attempt_start?->getTimestamp();
        }

        if ($start === null) {
            return $remaining;
        }

        $remaining += $start;
        if ($this->submitted) {
            $remaining -= $this->getLastAccess()?->getTimestamp() ?? time();
        } else {
            $remaining -= time();
        }

        return max(0, $remaining);
    }

    public function getAttemptOverviewInformation(): ?AttemptOverview
    {
        return $this->attempt_overview;
    }

    public function withAttemptOverviewInformation(?AttemptOverview $attempt_overview): self
    {
        $clone = clone $this;
        $clone->attempt_overview = $attempt_overview;
        return $clone;
    }

    public function withRunningAttemptStart(\DateTimeImmutable $start_date): self
    {
        $clone = clone $this;
        $clone->running_attempt_start = $start_date;
        return $clone;
    }

    public function isScoringFinalized(): bool
    {
        return $this->scoring_finalized;
    }
}
