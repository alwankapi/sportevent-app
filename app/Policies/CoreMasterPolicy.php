<?php

namespace App\Policies;

use App\Models\User;
use App\Support\CoreAccess;
use Illuminate\Database\Eloquent\Model;

class CoreMasterPolicy
{
    public function view(User $user, Model $model): bool
    {
        return CoreAccess::allows($user, $model->getTable(), 'view', $model->id);
    }

    public function update(User $user, Model $model): bool
    {
        return CoreAccess::allows($user, $model->getTable(), 'update', $model->id);
    }

    public function archive(User $user, Model $model): bool
    {
        return CoreAccess::allows($user, $model->getTable(), 'archive', $model->id);
    }
}
