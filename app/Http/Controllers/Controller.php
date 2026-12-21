<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

abstract class Controller
{
    // List response shared by every index(): { data, meta }.
    protected function paginated(LengthAwarePaginator $paginator)
    {
        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'last_page'    => $paginator->lastPage(),
            ],
        ], 200);
    }

    // Runs a write action and turns failures into the API's usual error shapes:
    // 422 { errors } for validation, 422 { error } for a row still in use
    // (foreign key), 500 { error } for anything else.
    protected function attempt(callable $action, string $failMessage = 'Something went wrong.')
    {
        try {
            return $action();
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'errors'  => $e->errors(),
            ], 422);
        } catch (QueryException $e) {
            // 23503 = foreign_key_violation (PostgreSQL)
            if (($e->errorInfo[0] ?? null) === '23503') {
                return response()->json([
                    'error' => 'This record is in use and cannot be deleted.',
                ], 422);
            }
            Log::error($e);

            return response()->json(['error' => $failMessage], 500);
        } catch (\Exception $e) {
            Log::error($e);

            return response()->json(['error' => $failMessage], 500);
        }
    }

    // branch_id of a record: required when the user works across all
    // branches; a branch user's records always go to their own branch.
    protected function branchRule(): array
    {
        return [
            \Illuminate\Validation\Rule::requiredIf(fn () => !\App\Support\CurrentBranch::id()),
            'nullable',
            'integer',
            'exists:branches,id',
        ];
    }
}
