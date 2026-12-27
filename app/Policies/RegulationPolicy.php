<?php

namespace App\Policies;

use App\Models\Regulation;
use App\Models\RegulationAmendment;
use App\Models\RegulationComment;
use App\Models\RegulationDiscussion;
use App\Models\User;

class RegulationPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Regulation $regulation): bool
    {
        if ($this->manage($user)) {
            return true;
        }

        return in_array($regulation->status, [
            Regulation::STATUS_PUBLIC_CONSULTATION,
            Regulation::STATUS_DELIBERATION,
            Regulation::STATUS_PUBLISHED,
            Regulation::STATUS_ARCHIVED,
        ], true);
    }

    public function create(User $user): bool
    {
        return $this->manage($user);
    }

    public function update(User $user, Regulation $regulation): bool
    {
        return $this->manage($user);
    }

    public function transition(User $user, Regulation $regulation): bool
    {
        return $this->manage($user);
    }

    public function publish(User $user, Regulation $regulation): bool
    {
        return $this->isKetuaOrAdmin($user);
    }

    public function viewDiscussion(User $user, RegulationDiscussion $discussion): bool
    {
        if ($discussion->visibility === RegulationDiscussion::VISIBILITY_PENGURUS_ONLY) {
            return $this->manage($user);
        }

        return $this->view($user, $discussion->regulation);
    }

    public function createDiscussion(User $user, Regulation $regulation, string $visibility): bool
    {
        if ($visibility === RegulationDiscussion::VISIBILITY_PENGURUS_ONLY) {
            return $this->manage($user);
        }

        return $regulation->status === Regulation::STATUS_PUBLIC_CONSULTATION || $this->manage($user);
    }

    public function proposeAmendment(User $user, Regulation $regulation): bool
    {
        return $regulation->isConsultationOpen();
    }

    public function reviewAmendment(User $user, RegulationAmendment $amendment): bool
    {
        return $this->manage($user);
    }

    public function moderateComment(User $user, RegulationComment $comment): bool
    {
        return $this->manage($user);
    }

    public function manage(User $user): bool
    {
        return $user->isSystemAdmin()
            || $user->isKetuaPaguyuban()
            || $user->isSekretarisPaguyuban()
            || $user->isKoordinatorFormatur();
    }

    private function isKetuaOrAdmin(User $user): bool
    {
        return $user->isSystemAdmin() || $user->isKetuaPaguyuban();
    }

    public function delete(User $user, Regulation $regulation): bool
    {
        return $this->isKetuaOrAdmin($user)
            && $regulation->status === Regulation::STATUS_DRAFT;
    }
}