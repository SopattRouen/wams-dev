<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * An address picked from the province → district → commune → village list,
 * plus free-text house number and street.
 *
 * The *_id columns are the source. On save they are copied as names into
 * the columns lists, search and print read: village / commune / district /
 * province (when the table has them) and address_kh, the full line:
 *   ផ្ទះលេខ១២ ផ្លូវ៣ ភូមិអូររអោម ឃុំស្រែខ្ទម ស្រុកកែវសីមា ខេត្តមណ្ឌលគិរី
 * A record whose address fields never changed keeps its address_kh.
 */
trait HasAddress
{
    public const ADDRESS_FIELDS = ['house_no', 'street', 'province_id', 'district_id', 'commune_id', 'village_id'];

    public function initializeHasAddress(): void
    {
        $this->mergeFillable(self::ADDRESS_FIELDS);
    }

    public static function bootHasAddress(): void
    {
        static::saving(function ($model) {
            if ($model->isDirty(self::ADDRESS_FIELDS)) {
                $model->fillAddressNames();
            }
        });
    }

    // Validation rules for the address fields of a request: each place must
    // sit inside the one above it.
    public static function addressRules(array $input): array
    {
        return [
            'house_no'    => 'nullable|string|max:50',
            'street'      => 'nullable|string|max:100',
            'province_id' => 'nullable|integer|exists:provinces,id',
            'district_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('districts', 'id')->where('province_id', $input['province_id'] ?? 0)],
            'commune_id'  => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('communes', 'id')->where('district_id', $input['district_id'] ?? 0)],
            'village_id'  => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('villages', 'id')->where('commune_id', $input['commune_id'] ?? 0)],
        ];
    }

    // The short line printed under the customer's name on an invoice or
    // receipt: house, street, village, commune (district and province are
    // the same for everyone of a branch). Add with ->append('address_short').
    public function getAddressShortAttribute(): string
    {
        static $places = [];
        $place = function (string $table, $id) use (&$places) {
            if (! $id) {
                return null;
            }

            return $places["{$table}.{$id}"] ??= DB::table($table)->where('id', $id)->first(['type', 'name_kh']);
        };
        $village = $place('villages', $this->village_id);
        $commune = $place('communes', $this->commune_id);

        return collect([
            $this->house_no ? 'ផ្ទះលេខ'.trim($this->house_no) : null,
            $this->street ? 'ផ្លូវ'.trim($this->street) : null,
            $village ? $village->type.$village->name_kh : ($this->village ? 'ភូមិ'.$this->village : null),
            $commune ? $commune->type.$commune->name_kh : ($this->commune ? 'ឃុំ'.$this->commune : null),
        ])->filter()->implode(' ');
    }

    public function fillAddressNames(): void
    {
        $place = fn (string $table, $id) => $id ? DB::table($table)->where('id', $id)->first(['type', 'name_kh']) : null;
        $village = $place('villages', $this->village_id);
        $commune = $place('communes', $this->commune_id);
        $district = $place('districts', $this->district_id);
        $province = $place('provinces', $this->province_id);

        $columns = Schema::getColumnListing($this->getTable());
        foreach (['village' => $village, 'commune' => $commune, 'district' => $district, 'province' => $province] as $col => $row) {
            if (in_array($col, $columns, true)) {
                $this->{$col} = $row?->name_kh;
            }
        }

        // (Only called when an address field changed, so an old typed
        // address_kh is replaced, or cleared when everything was cleared.)
        $this->address_kh = collect([
            $this->house_no ? 'ផ្ទះលេខ'.trim($this->house_no) : null,
            $this->street ? 'ផ្លូវ'.trim($this->street) : null,
            $village ? $village->type.$village->name_kh : null,
            $commune ? $commune->type.$commune->name_kh : null,
            $district ? $district->type.$district->name_kh : null,
            $province ? $province->type.$province->name_kh : null,
        ])->filter()->implode(' ') ?: null;
    }
}
