<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer\Connection;
use App\Models\Customer\Customer;
use App\Models\Customer\Meter;
use App\Services\ExcelExportHelper;
use App\Models\Master\Lookup;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    public const STATUSES = ['active', 'inactive', 'suspended', 'disconnected'];

    public function index(Request $request)
    {
        //:::::::::::::::::::::::::::::::::::::::::: GET FILTER
        $validated = $request->validate($this->filterRules() + [
            'per_page'          => 'integer|min:1|max:100',
            'sort_direction'    => 'in:asc,desc',
        ]);

        //:::::::::::::::::::::::::::::::::::::::::: QUERY
        $query = $this->filteredQuery($validated)
            ->with([
                'branch:id,code,name_kh',
                // The card's lines: each connection with its meter and zone.
                'connections:id,customer_id,location_code,zone_id,status',
                'connections.activeMeter:id,connection_id,meter_number',
                'connections.zone:id,code',
            ])
            ->withCount('connections')
            ->orderBy('id', $validated['sort_direction'] ?? 'desc');

        return $this->paginated($query->paginate($validated['per_page'] ?? 10));
    }

    // Shared WHERE-clause builder for index() and exportExcel().
    private function filteredQuery(array $filters)
    {
        $query = Customer::query();

        if (!empty($filters['keyword'])) {
            $keyword = $filters['keyword'];
            $query->where(function ($q) use ($keyword) {
                $q->where('customer_code', 'ilike', "%{$keyword}%")
                    ->orWhere('full_name', 'ilike', "%{$keyword}%")
                    ->orWhere('full_name_en', 'ilike', "%{$keyword}%")
                    ->orWhere('phone', 'ilike', "%{$keyword}%")
                    ->orWhere('national_id', 'ilike', "%{$keyword}%");
            });
        }

        // A customer is in a branch by their own branch_id or by a connection in one of its zones.
        if (!empty($filters['branch_id'])) {
            $branchId = (int) $filters['branch_id'];
            $query->where(fn ($q) => $q->where('customers.branch_id', $branchId)
                ->orWhereHas('connections.zone', fn ($z) => $z->withoutGlobalScope('branch')->where('zones.branch_id', $branchId)));
        }

        // Zones picked: customers with a connection in them (sub-zones included).
        if (!empty($filters['zone_ids']) || !empty($filters['zone_id'])) {
            $zoneIds = \App\Support\ZoneFilter::ids($filters);
            $query->whereHas('connections', fn ($q) => $q->whereIn('zone_id', $zoneIds));
        }

        foreach (['customer_type', 'status'] as $field) {
            if (!empty($filters[$field])) {
                $query->where($field, $filters[$field]);
            }
        }

        return $query;
    }

    private function filterRules(): array
    {
        return [
            'keyword'           => 'nullable|string|max:255',
            'customer_type'     => ['nullable', Rule::in(Lookup::codes('customer_type'))],
            'status'            => ['nullable', Rule::in(self::STATUSES)],
        ] + \App\Support\ZoneFilter::rules();
    }

    // Search-as-you-type options (max 30), e.g. ?keyword=873-0004
    public function options(Request $request)
    {
        $query = Customer::query()->orderBy('customer_code');

        if ($request->filled('keyword')) {
            $keyword = $request->query('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('customer_code', 'ilike', "%{$keyword}%")
                    ->orWhere('full_name', 'ilike', "%{$keyword}%")
                    ->orWhere('phone', 'ilike', "%{$keyword}%");
            });
        }

        // Always include the currently selected one (edit forms).
        if ($request->filled('id')) {
            $query->orWhere('id', (int) $request->query('id'));
        }

        return response()->json([
            'data' => $query->limit(30)->get(['id', 'customer_code', 'full_name', 'customer_type', 'phone'])
                ->map(fn ($c) => $c->toArray() + ['title' => "{$c->customer_code} - {$c->full_name}"]),
        ], 200);
    }

    public function show(Customer $customer)
    {
        $customer->load([
            'branch:id,code,name_kh',
            'connections.zone:id,code,name',
            'connections.tariff:id,name',
            'connections.activeMeter',
        ]);

        // Recent history and balance for the detail view.
        $invoices = $customer->invoices()->with('billingPeriod:id,year,month')
            ->latest('id')->limit(12)
            ->get(['id', 'invoice_number', 'billing_period_id', 'location_code', 'consumption', 'total_due', 'amount_paid', 'status', 'due_date']);
        $payments = $customer->payments()->with('paymentChannel:id,name')
            ->latest('id')->limit(10)
            ->get(['id', 'receipt_number', 'payment_date', 'amount', 'payment_channel_id', 'status']);
        $balance = (int) $customer->invoices()->billed()
            ->sum(DB::raw('greatest(total_due - amount_paid, 0)'));

        return response()->json([
            'data'     => $customer,
            'invoices' => $invoices,
            'payments' => $payments,
            'balance'  => $balance,
        ], 200);
    }

    // A customer is saved together with its connections and their meters
    // (optional `connections` list, each with an optional `meter`), in one
    // transaction: nothing is saved when any part is invalid.
    public function store(Request $request)
    {
        return $this->attempt(function () use ($request) {
            $validated = $this->validateWithConnections($request);

            DB::transaction(function () use ($request, $validated) {
                $customer = Customer::create($validated);
                $this->saveConnections($request, $customer);
            });

            return response()->json(['message' => 'Created successfully'], 201);
        }, 'Failed to create');
    }

    public function update(Request $request, Customer $customer)
    {
        return $this->attempt(function () use ($request, $customer) {
            $validated = $this->validateWithConnections($request, $customer);

            DB::transaction(function () use ($request, $customer, $validated) {
                $customer->update($validated);
                $this->saveConnections($request, $customer);
            });

            return response()->json(['message' => 'Updated successfully'], 200);
        }, 'Failed to update');
    }

    //:::::::::::::::::::::::::::::::::::::::::: CONNECTIONS & METERS

    // Validates the customer fields and, when sent, its connections: each
    // connection and meter with the rules of its own form. Returns only the
    // customer fields.
    private function validateWithConnections(Request $request, ?Customer $customer = null): array
    {
        $rules = $this->rules($customer);
        $attributes = [];
        $connections = $request->input('connections');

        if (is_array($connections)) {
            $rules['connections'] = 'array';
            foreach ($connections as $i => $c) {
                $c = is_array($c) ? $c : [];
                $connectionId = $this->ownConnectionId($c, $customer);
                $this->authorizeWrite($connectionId ? 'edit-connections' : 'create-connections');
                $rules += $this->prefixed("connections.{$i}", ConnectionController::fieldRules($connectionId, $c));
                $rules["connections.{$i}.id"] = 'nullable|integer';
                $attributes += $this->prefixedAttributes("connections.{$i}", 'connection', ConnectionController::fieldRules(null, $c));

                $meter = $c['meter'] ?? null;
                if (is_array($meter)) {
                    $meterId = $this->ownMeterId($meter, $connectionId);
                    $this->authorizeWrite($meterId ? 'edit-meters' : 'create-meters');
                    $meterRules = MeterController::fieldRules($meterId);
                    $meterRules['removed_at'] = "nullable|date|after_or_equal:connections.{$i}.meter.installed_at";
                    $rules += $this->prefixed("connections.{$i}.meter", $meterRules);
                    $rules["connections.{$i}.meter.id"] = 'nullable|integer';
                    $attributes += $this->prefixedAttributes("connections.{$i}.meter", 'meter', $meterRules);
                }
            }
        }

        // (Messages in the request's language: lang/kh/validation.php.)
        $validated = $request->validate($rules, [], $attributes);
        $this->ensureDistinct($connections ?? []);

        // No branch sent (a branch user): keep the customer's / fill in theirs.
        if (empty($validated['branch_id'])) {
            unset($validated['branch_id']);
        }

        return collect($validated)->except('connections')->all();
    }

    private function saveConnections(Request $request, Customer $customer): void
    {
        foreach ((array) $request->input('connections', []) as $c) {
            $connectionId = $this->ownConnectionId($c, $customer);
            $fields = collect($c)->only(array_keys(ConnectionController::fieldRules($connectionId, $c)))
                ->map(fn ($v) => $v === '' ? null : $v)->all();

            if ($connectionId) {
                $connection = Connection::findOrFail($connectionId);
                $connection->update($fields);
            } else {
                $connection = $customer->connections()->create($fields);
            }

            $meter = $c['meter'] ?? null;
            if (! is_array($meter)) {
                continue;
            }
            $meterId = $this->ownMeterId($meter, $connectionId);
            $meterFields = collect($meter)->only(array_keys(MeterController::fieldRules($meterId)))
                ->map(fn ($v) => $v === '' ? null : $v)->all();

            if ($meterId) {
                Meter::findOrFail($meterId)->update($meterFields);
                continue;
            }

            // A new meter on a connection that already has an active one
            // replaces it (one active meter per connection).
            if (($meterFields['status'] ?? null) === 'active') {
                $connection->meters()->where('status', 'active')->get()->each->update([
                    'status'     => 'replaced',
                    'removed_at' => $meterFields['installed_at'] ?? now()->toDateString(),
                ]);
            }
            $connection->meters()->create($meterFields);
        }
    }

    // The id of an existing connection of this customer, or null for a new one.
    private function ownConnectionId(array $c, ?Customer $customer): ?int
    {
        if (empty($c['id'])) {
            return null;
        }
        $exists = $customer && Connection::where('id', $c['id'])->where('customer_id', $customer->id)->exists();
        if (! $exists) {
            throw ValidationException::withMessages(['connections' => 'Connection not found for this customer.']);
        }

        return (int) $c['id'];
    }

    // The id of an existing meter of this connection, or null for a new one.
    private function ownMeterId(array $m, ?int $connectionId): ?int
    {
        if (empty($m['id'])) {
            return null;
        }
        $exists = $connectionId && Meter::where('id', $m['id'])->where('connection_id', $connectionId)->exists();
        if (! $exists) {
            throw ValidationException::withMessages(['connections' => 'Meter not found for this connection.']);
        }

        return (int) $m['id'];
    }

    private function authorizeWrite(string $permission): void
    {
        // Same check as the `can:` route middleware (App\Http\Middleware\Authorization):
        // an API key's permissions, else the root user or the user's permissions.
        $request = request();
        if ($integration = $request->attributes->get('integration')) {
            $allowed = $integration->hasPermission($permission);
        } else {
            $user = auth()->user();
            $root = \App\Models\Auth\Config::where('key', 'root_user')->first();
            $allowed = $user && (($root && ($root->value['username'] ?? null) === $user->email) || $user->hasPermission($permission));
        }

        // (Reported as a validation error: attempt() turns other exceptions into a 500.)
        if (! $allowed) {
            throw ValidationException::withMessages(['connections' => "You do not have permission: {$permission}."]);
        }
    }

    // Two rows of the same form cannot share a location code or meter number.
    private function ensureDistinct(array $connections): void
    {
        foreach (['location_code' => fn ($c) => $c['location_code'] ?? null, 'meter_number' => fn ($c) => $c['meter']['meter_number'] ?? null] as $field => $get) {
            $values = collect($connections)->map($get)->filter()->map(fn ($v) => mb_strtolower(trim($v)));
            if ($values->count() !== $values->unique()->count()) {
                throw ValidationException::withMessages([
                    "connections" => "The same {$field} is used twice in this form.",
                ]);
            }
        }
    }

    private function prefixed(string $prefix, array $rules): array
    {
        return collect($rules)->mapWithKeys(fn ($rule, $key) => ["{$prefix}.{$key}" => $rule])->all();
    }

    // "connections.0.location_code" => "connection 1 location code"
    // (Khmer: "ការតភ្ជាប់ 1 លេខកូដទីតាំង", names from lang/kh/validation.php).
    private function prefixedAttributes(string $prefix, string $label, array $rules): array
    {
        preg_match('/connections\.(\d+)/', $prefix, $m);
        $n = ((int) ($m[1] ?? 0)) + 1;
        $label = __($label);

        return collect($rules)->mapWithKeys(function ($rule, $key) use ($prefix, $label, $n) {
            $name = trans("validation.attributes.{$key}");
            if ($name === "validation.attributes.{$key}") {
                $name = str_replace('_', ' ', preg_replace('/_id$/', '', $key));
            }

            return ["{$prefix}.{$key}" => "{$label} {$n} {$name}"];
        })->all();
    }

    public function destroy(Customer $customer)
    {
        return $this->attempt(function () use ($customer) {
            // Soft delete: the customer's connections, invoices and payments stay.
            $customer->delete();

            return response()->json(['message' => 'Deleted successfully'], 200);
        }, 'Failed to delete');
    }

    public function exportExcel(Request $request)
    {
        try {
            $validated = $request->validate($this->filterRules());

            $rows = $this->filteredQuery($validated)
                ->orderBy('customer_code')
                ->get()
                ->map(fn (Customer $c) => [
                    'customer_code' => $c->customer_code,
                    'full_name'     => $c->full_name,
                    'full_name_en'  => $c->full_name_en,
                    'customer_type' => $c->customer_type,
                    'national_id'   => $c->national_id,
                    'phone'         => $c->phone,
                    'village'       => $c->village,
                    'commune'       => $c->commune,
                    'district'      => $c->district,
                    'province'      => $c->province,
                    'status'        => $c->status,
                    'created_at'    => optional($c->created_at)->format('Y-m-d H:i:s'),
                ])->all();

            $columns = [
                ['key' => 'customer_code', 'label' => 'Customer Code'],
                ['key' => 'full_name', 'label' => 'Full Name'],
                ['key' => 'full_name_en', 'label' => 'Full Name (EN)'],
                ['key' => 'customer_type', 'label' => 'Type'],
                ['key' => 'national_id', 'label' => 'National ID'],
                ['key' => 'phone', 'label' => 'Phone'],
                ['key' => 'village', 'label' => 'Village'],
                ['key' => 'commune', 'label' => 'Commune'],
                ['key' => 'district', 'label' => 'District'],
                ['key' => 'province', 'label' => 'Province'],
                ['key' => 'status', 'label' => 'Status'],
                ['key' => 'created_at', 'label' => 'Created At'],
            ];

            $infoRows = [
                ['label' => 'Exported At', 'value' => now()->format('Y-m-d H:i:s')],
                ['label' => 'Total Customers', 'value' => count($rows)],
            ];

            return response()->json([
                'data'      => ExcelExportHelper::toBase64($rows, $columns, $infoRows, 'Customers'),
                'filename'  => 'customers-export-' . now()->format('Ymd-His') . '.xlsx',
            ]);
        } catch (\Exception $e) {
            Log::error($e);

            return response()->json(['error' => 'Failed to export customers'], 500);
        }
    }

    private function rules(?Customer $customer = null): array
    {
        return [
            // Home branch: required when working across all branches (a branch
            // user's customers go to their branch, see Customer::creating).
            'branch_id'     => $this->branchRule(),
            'customer_code' => ['required', 'string', 'max:20', Rule::unique('customers', 'customer_code')->ignore($customer?->id)],
            'full_name'     => 'required|string|max:150',
            'full_name_en'  => 'nullable|string|max:150',
            'customer_type' => ['required', Rule::in(Lookup::codes('customer_type'))],
            'national_id'   => 'nullable|string|max:50',
            'phone'         => 'nullable|string|max:20',
            'status'        => ['required', Rule::in(self::STATUSES)],
        ] + Customer::addressRules(request()->all());
    }
}
