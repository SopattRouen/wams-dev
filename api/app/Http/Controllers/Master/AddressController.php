<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// The address selects: provinces, then the districts of one province, the
// communes of one district, the villages of one commune.
class AddressController extends Controller
{
    private const LEVELS = [
        'provinces' => null,
        'districts' => 'province_id',
        'communes'  => 'district_id',
        'villages'  => 'commune_id',
    ];

    public function index(Request $request, string $level)
    {
        abort_unless(array_key_exists($level, self::LEVELS), 404);
        $parent = self::LEVELS[$level];
        if ($parent) {
            $request->validate([$parent => 'required|integer']);
        }

        $rows = DB::table($level)
            ->when($parent, fn ($q) => $q->where($parent, $request->integer($parent)))
            ->orderBy('code')
            ->get(['id', 'type', 'name_kh', 'name_en']);

        return response()->json(['data' => $rows], 200)
            ->header('Cache-Control', 'private, max-age=86400');
    }
}
