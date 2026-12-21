<?php

namespace App\Traits;

use App\Models\Master\Branch;
use App\Support\CurrentBranch;
use Illuminate\Database\Eloquent\Builder;

/**
 * A record that belongs to one branch (a `branch_id` column).
 * - Every query is limited to the current branch (CurrentBranch), so a
 *   branch user never lists, opens, edits or deletes another branch's rows.
 * - A new record without a branch gets the current one; a user tied to
 *   branches only saves into one of theirs (else the current one).
 */
trait BelongsToBranch
{
    public static function bootBelongsToBranch(): void
    {
        static::addGlobalScope('branch', function (Builder $query) {
            if ($id = CurrentBranch::id()) {
                $query->where($query->getModel()->qualifyColumn('branch_id'), $id);
            }
        });

        static::creating(function ($model) {
            if (empty($model->branch_id) && ($id = CurrentBranch::id())) {
                $model->branch_id = $id;
            }
        });

        // A user tied to branches can only save into one of theirs.
        static::saving(function ($model) {
            if (CurrentBranch::locked() && !CurrentBranch::allows($model->branch_id ? (int) $model->branch_id : null)) {
                $model->branch_id = CurrentBranch::id();
            }
        });
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
