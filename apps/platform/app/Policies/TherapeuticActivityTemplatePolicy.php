<?php

namespace App\Policies;

use App\Enums\ActivityScope;
use App\Enums\UserRole;
use App\Models\TherapeuticActivityTemplate;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TherapeuticActivityTemplatePolicy
{
    public function update(User $user, TherapeuticActivityTemplate $template): Response
    {
        $allowed = $template->scope === ActivityScope::System->value
            ? $user->role === UserRole::Administrator
            : $user->role === UserRole::Professional && $template->professional_id === $user->id;

        return $allowed ? Response::allow() : Response::denyAsNotFound();
    }

    public function duplicate(User $user, TherapeuticActivityTemplate $template): Response
    {
        $allowed = $user->role === UserRole::Professional && $template->archived_at === null
            && ($template->scope === ActivityScope::System->value || $template->professional_id === $user->id);

        return $allowed ? Response::allow() : Response::denyAsNotFound();
    }

    public function delete(User $user, TherapeuticActivityTemplate $template): Response
    {
        return $this->update($user, $template);
    }
}
