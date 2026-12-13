
<x-app-layout>
    @php
        $sales = $backup->sales_summary ?? [];
        $products = $backup->products_summary ?? [];
        $system = $backup->system_summary ?? [];

        $addedCount = $activityCounts['created'] ?? 0;
        $updatedCount = $activityCounts['updated'] ?? 0;
        $deletedCount = $activityCounts['deleted'] ?? 0;
        $totalActivities = collect($activityCounts)->sum();

        $formatBytes = function ($bytes) {
            $bytes = (float) ($bytes ?? 0);

            if ($bytes <= 0) {
                return '0 Bytes';
            }

            $units = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
            $power = min(floor(log($bytes, 1024)), count($units) - 1);

            return round($bytes / pow(1024, $power), 2) . ' ' . $units[$power];
        };

        $formatAmount = function ($amount) {
            return 'Rs. ' . number_format((float) ($amount ?? 0), 2);
        };

        $modelName = function ($model) {
            $model = str_replace('\\', '/', (string) $model);
            $name = class_basename($model);

            return trim(preg_replace('/(?<!^)[A-Z]/', ' $0', $name));
        };

        $getItemName = function ($log) {
            $values = $log->new_values ?? [];

            if (empty($values)) {
                $values = $log->old_values ?? [];
            }

            if (is_string($values)) {
                $values = json_decode($values, true) ?? [];
            }

            foreach ([
                'name',
                'title',
                'product_name',
                'customer_name',
                'supplier_name',
                'vehicle_name',
                'warehouse_name',
                'location_name',
                'invoice_number',
                'reference',
                'email',
                'description'
            ] as $key) {
                if (!empty($values[$key])) {
                    return $values[$key];
                }
            }

            return 'Record #' . ($log->record_id ?? 'N/A');
        };

        $activitySections = [
            [
                'title' => 'Today\'s Added Items',
                'subtitle' => 'Records created on this backup date',
                'items' => $todayAddedItems,
                'color' => '#16834a',
                'background' => '#eaf7ef',
                'action' => 'created',
                'empty' => 'No new records were added on this date.'
            ],
            [
                'title' => 'Today\'s Updated Items',
                'subtitle' => 'Records updated on this backup date',
                'items' => $todayUpdatedItems,
                'color' => '#b7791f',
                'background' => '#fff7e6',
                'action' => 'updated',
                'empty' => 'No records were updated on this date.'
            ],
            [
                'title' => 'Today\'s Deleted Items',
                'subtitle' => 'Records deleted on this backup date',
                'items' => $todayDeletedItems,
                'color' => '#c0392b',
                'background' => '#fff0ee',
                'action' => 'deleted',
                'empty' => 'No records were deleted on this date.'
            ],
        ];

        $summaryItems = [
            'warehouses' => 'Warehouses',
            'locations' => 'Locations',
            'products' => 'Products',
            'stocks' => 'Stock Records',
            'vehicles' => 'Vehicles',
            'customers' => 'Customers',
            'suppliers' => 'Suppliers',
            'users' => 'Users',
            'sales' => 'Sales',
            'sales_returns' => 'Sales Returns',
            'purchases' => 'Purchases',
            'payments' => 'Payments',
            'expenses' => 'Expenses',
            'baqaya' => 'Baqaya',
        ];
    @endphp

    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-2xl font-black text-[#0A2540]">
                    Daily Backup Activity Report
                </h2>
                <p class="mt-1 text-sm text-slate-500">
                    Complete backup information and system activity overview
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if($fileExists ?? false)
                    <a href="{{ route('backups.download', $backup->id) }}"
                       class="inline-flex items-center justify-center gap-2 rounded-xl px-5 py-3 text-sm font-bold transition bg-[#00A651] hover:bg-[#007A3D] text-white">
                        Download SQL
                    </a>
                @endif
                <a href="{{ route('backups.index') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-xl px-5 py-3 text-sm font-bold transition bg-[#0A2540] hover:bg-[#123A62] text-white">
                    <span>&larr;</span>
                    Back to Backups
                </a>
            </div>
        </div>
    </x-slot>

    <div class="min-h-screen py-8 bg-[#F1F5F9] -m-4 sm:-m-6 p-4 sm:p-6 rounded-xl">
        <div class="mx-auto max-w-7xl space-y-7 px-4 sm:px-6 lg:px-8">

            {{-- Backup Overview --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="h-1.5"
                     style="background: linear-gradient(90deg, #0A2540, #123A62, #E11D2E);">
                </div>

                <div class="flex flex-col gap-4 border-b border-slate-200 p-6 sm:flex-row sm:items-center sm:justify-between">

                    <div>
                        <p class="text-xs font-bold uppercase tracking-widest text-slate-500">
                            Backup Overview
                        </p>

                        <h3 class="mt-1 text-xl font-bold text-[#0A2540]">
                            {{ $backup->file_name ?? 'Database Backup' }}
                        </h3>
                    </div>

                    @if($fileExists ?? false)
                        <span class="inline-flex w-fit items-center gap-2 rounded-full px-4 py-2 text-xs font-bold"
                              style="background: #eaf7ef; color: #00A651;">
                            <span class="h-2 w-2 rounded-full"
                                  style="background: #00A651;"></span>
                            Backup Available
                        </span>
                    @else
                        <span class="inline-flex w-fit items-center gap-2 rounded-full px-4 py-2 text-xs font-bold"
                              style="background: #fff0ee; color: #E11D2E;">
                            <span class="h-2 w-2 rounded-full"
                                  style="background: #E11D2E;"></span>
                            File Missing on Disk
                        </span>
                    @endif
                </div>

                <div class="grid grid-cols-1 gap-5 p-6 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Backup Date</p>
                        <p class="mt-2 font-bold text-[#0A2540]">
                            {{ $backup->created_at->format('d M, Y') }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Backup Time</p>
                        <p class="mt-2 font-bold text-[#0A2540]">
                            {{ $backup->created_at->format('h:i A') }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">File Size</p>
                        <p class="mt-2 font-bold text-[#0A2540]">
                            {{ $formatBytes($backup->file_size) }}
                        </p>
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Total Activities</p>
                        <p class="mt-2 font-bold text-[#0A2540]">
                            {{ number_format($totalActivities) }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Activity Statistics --}}
            <div>
                <div class="mb-4">
                    <h3 class="text-lg font-bold text-[#0A2540]">
                        Activity Overview
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Activities recorded on {{ $backup->created_at->format('d M, Y') }}
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">

                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-semibold text-slate-500">
                                Total Activities
                            </p>
                            <span class="rounded-xl p-3 text-xl bg-slate-50">📊</span>
                        </div>
                        <h3 class="mt-4 text-3xl font-extrabold text-[#0A2540]">
                            {{ number_format($totalActivities) }}
                        </h3>
                        <p class="mt-1 text-xs text-gray-500">
                            All recorded actions
                        </p>
                    </div>

                    <div class="rounded-2xl border border-green-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-semibold text-[#00A651]">
                                Added Items
                            </p>
                            <span class="rounded-xl p-3 text-xl"
                                  style="background: #eaf7ef;">➕</span>
                        </div>
                        <h3 class="mt-4 text-3xl font-extrabold text-[#00A651]">
                            {{ number_format($addedCount) }}
                        </h3>
                        <p class="mt-1 text-xs text-gray-500">
                            Newly created records
                        </p>
                    </div>

                    <div class="rounded-2xl border border-amber-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-semibold text-amber-700">
                                Updated Items
                            </p>
                            <span class="rounded-xl p-3 text-xl"
                                  style="background: #fff7e6;">✏️</span>
                        </div>
                        <h3 class="mt-4 text-3xl font-extrabold text-amber-700">
                            {{ number_format($updatedCount) }}
                        </h3>
                        <p class="mt-1 text-xs text-gray-500">
                            Modified records
                        </p>
                    </div>

                    <div class="rounded-2xl border border-red-200 bg-white p-5 shadow-sm">
                        <div class="flex items-center justify-between">
                            <p class="text-sm font-semibold text-[#E11D2E]">
                                Deleted Items
                            </p>
                            <span class="rounded-xl p-3 text-xl"
                                  style="background: #fff0ee;">🗑️</span>
                        </div>
                        <h3 class="mt-4 text-3xl font-extrabold text-[#E11D2E]">
                            {{ number_format($deletedCount) }}
                        </h3>
                        <p class="mt-1 text-xs text-gray-500">
                            Removed records
                        </p>
                    </div>

                </div>
            </div>

            {{-- Added / Updated / Deleted Sections --}}
            @foreach($activitySections as $section)
                <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                    <div class="flex flex-col gap-2 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">

                        <div>
                            <h3 class="text-lg font-bold text-[#0A2540]">
                                {{ $section['title'] }}
                            </h3>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $section['subtitle'] }}
                            </p>
                        </div>

                        <span class="w-fit rounded-full px-4 py-2 text-sm font-bold"
                              style="background: {{ $section['background'] }}; color: {{ $section['color'] }};">
                            {{ number_format($section['items']->count()) }} Records
                        </span>
                    </div>

                    @if($section['items']->isNotEmpty())
                        <div class="overflow-x-auto">
                            <table class="min-w-full text-left text-sm">
                                <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                                    <tr>
                                        <th class="whitespace-nowrap px-5 py-4 font-bold">S.No.</th>
                                        <th class="whitespace-nowrap px-5 py-4 font-bold">Date</th>
                                        <th class="whitespace-nowrap px-5 py-4 font-bold">Time</th>
                                        <th class="whitespace-nowrap px-5 py-4 font-bold">Item / Record</th>
                                        <th class="whitespace-nowrap px-5 py-4 font-bold">Module</th>
                                        <th class="whitespace-nowrap px-5 py-4 font-bold">Record ID</th>
                                        <th class="whitespace-nowrap px-5 py-4 font-bold">User</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-slate-100 text-gray-900">
                                    @foreach($section['items'] as $index => $log)
                                        <tr class="transition hover:bg-slate-50">
                                            <td class="whitespace-nowrap px-5 py-4">
                                                {{ $index + 1 }}
                                            </td>

                                            <td class="whitespace-nowrap px-5 py-4">
                                                {{ $log->created_at->format('d M, Y') }}
                                            </td>

                                            <td class="whitespace-nowrap px-5 py-4">
                                                {{ $log->created_at->format('h:i A') }}
                                            </td>

                                            <td class="min-w-48 px-5 py-4 font-semibold">
                                                {{ $getItemName($log) }}
                                            </td>

                                            <td class="whitespace-nowrap px-5 py-4">
                                                {{ $modelName($log->model_type) }}
                                            </td>

                                            <td class="whitespace-nowrap px-5 py-4">
                                                {{ $log->record_id ?? 'N/A' }}
                                            </td>

                                            <td class="whitespace-nowrap px-5 py-4">
                                                {{ $log->causer_name ?? 'System' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="px-6 py-12 text-center">
                            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full text-2xl"
                                 style="background: {{ $section['background'] }};">
                                @if($section['action'] === 'created')
                                    ➕
                                @elseif($section['action'] === 'updated')
                                    ✏️
                                @else
                                    🗑️
                                @endif
                            </div>

                            <p class="mt-4 font-semibold text-[#0A2540]">
                                {{ $section['empty'] }}
                            </p>
                            <p class="mt-1 text-xs text-slate-500">
                                No activity found for this category.
                            </p>
                        </div>
                    @endif
                </div>
            @endforeach

            {{-- Overall System Summary --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-200 p-5">
                    <h3 class="text-lg font-bold text-[#0A2540]">
                        Overall System Summary
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Complete system records at the time of this backup
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-4 p-5 sm:grid-cols-3 lg:grid-cols-4">
                    @foreach($summaryItems as $key => $label)
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <p class="text-xs font-semibold text-slate-500">
                                {{ $label }}
                            </p>

                            <p class="mt-2 text-2xl font-extrabold text-[#0A2540]">
                                {{ number_format((float) ($system[$key] ?? 0)) }}
                            </p>
                        </div>
                    @endforeach
                </div>

                <div class="grid grid-cols-1 gap-4 border-t border-slate-200 p-5 sm:grid-cols-3">

                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-4">
                        <p class="text-xs font-semibold text-slate-500">
                            Total Sales Amount
                        </p>
                        <p class="mt-2 text-xl font-extrabold text-[#0A2540]">
                            {{ $formatAmount($system['total_sales_amount'] ?? 0) }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-green-50 border border-green-200 p-4">
                        <p class="text-xs font-semibold text-[#00A651]">
                            Total Purchase Amount
                        </p>
                        <p class="mt-2 text-xl font-extrabold text-[#00A651]">
                            {{ $formatAmount($system['total_purchase_amount'] ?? 0) }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-red-50 border border-red-200 p-4">
                        <p class="text-xs font-semibold text-[#E11D2E]">
                            Total Expenses
                        </p>
                        <p class="mt-2 text-xl font-extrabold text-[#E11D2E]">
                            {{ $formatAmount($system['total_expenses'] ?? 0) }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Sales Summary --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="border-b border-slate-200 p-5">
                    <h3 class="text-lg font-bold text-[#0A2540]">
                        Sales Summary
                    </h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Sales information saved with this backup
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2 lg:grid-cols-4">

                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-5">
                        <p class="text-xs font-semibold text-slate-500">
                            Total Sales
                        </p>
                        <p class="mt-3 text-2xl font-extrabold text-[#0A2540]">
                            {{ number_format((float) ($sales['total_sales'] ?? 0)) }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-5">
                        <p class="text-xs font-semibold text-slate-500">
                            Total Sales Amount
                        </p>
                        <p class="mt-3 text-xl font-extrabold text-[#0A2540]">
                            {{ $formatAmount($sales['total_amount'] ?? 0) }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-slate-50 border border-slate-200 p-5">
                        <p class="text-xs font-semibold text-slate-500">
                            Today's Sales
                        </p>
                        <p class="mt-3 text-2xl font-extrabold text-[#0A2540]">
                            {{ number_format((float) ($sales['today_sales'] ?? 0)) }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-green-50 border border-green-200 p-5">
                        <p class="text-xs font-semibold text-[#00A651]">
                            Today's Sales Amount
                        </p>
                        <p class="mt-3 text-xl font-extrabold text-[#00A651]">
                            {{ $formatAmount($sales['today_amount'] ?? 0) }}
                        </p>
                    </div>
                </div>
            </div>

            {{-- Products Snapshot --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="flex flex-col gap-2 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">

                    <div>
                        <h3 class="text-lg font-bold text-[#0A2540]">
                            Products Snapshot
                        </h3>
                        <p class="mt-1 text-sm text-slate-500">
                            Product records included in the backup summary
                        </p>
                    </div>

                    <span class="w-fit rounded-full px-4 py-2 text-xs font-bold bg-blue-50 text-[#0A2540] border border-slate-200">
                        {{ count($products) }} Products
                    </span>
                </div>

                @if(count($products) > 0)
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left text-sm">
                            <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                                <tr>
                                    <th class="px-5 py-4 font-bold">S.No.</th>
                                    <th class="px-5 py-4 font-bold">Product Name</th>
                                    <th class="px-5 py-4 font-bold">SKU</th>
                                    <th class="px-5 py-4 font-bold">Product ID</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100 text-gray-900">
                                @foreach($products as $index => $product)
                                    <tr class="transition hover:bg-slate-50">
                                        <td class="px-5 py-4">{{ $index + 1 }}</td>
                                        <td class="px-5 py-4 font-semibold">
                                            {{ $product['name'] ?? 'N/A' }}
                                        </td>
                                        <td class="px-5 py-4">
                                            {{ $product['sku'] ?? 'N/A' }}
                                        </td>
                                        <td class="px-5 py-4">
                                            {{ $product['id'] ?? 'N/A' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="p-10 text-center text-sm text-slate-500">
                        No product snapshot available.
                    </div>
                @endif

                <div class="border-t border-slate-200 px-5 py-3 text-xs text-slate-500">
                    Note: The products snapshot contains up to 50 products saved by the backup command.
                </div>
            </div>

            {{-- Complete Activity History --}}
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">

                <div class="flex flex-col gap-2 border-b border-slate-200 p-5 sm:flex-row sm:items-center sm:justify-between">

                    <div>
                        <h3 class="text-lg font-bold text-[#0A2540]">
                            Complete Activity History
                        </h3>
                        <p class="mt-1 text-sm text-slate-500">
                            All recorded activities for this backup date
                        </p>
                    </div>

                    <span class="w-fit rounded-full px-4 py-2 text-xs font-bold bg-blue-50 text-[#0A2540] border border-slate-200">
                        {{ number_format($activityLogs->total()) }} Total Records
                    </span>
                </div>

                @if($activityLogs->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left text-sm">
                            <thead class="bg-[#0A2540] text-white border-b-2 border-[#E11D2E]">
                                <tr>
                                    <th class="whitespace-nowrap px-5 py-4 font-bold">S.No.</th>
                                    <th class="whitespace-nowrap px-5 py-4 font-bold">Date</th>
                                    <th class="whitespace-nowrap px-5 py-4 font-bold">Time</th>
                                    <th class="whitespace-nowrap px-5 py-4 font-bold">Module</th>
                                    <th class="whitespace-nowrap px-5 py-4 font-bold">Record ID</th>
                                    <th class="whitespace-nowrap px-5 py-4 font-bold">Action</th>
                                    <th class="whitespace-nowrap px-5 py-4 font-bold">User</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100 text-gray-900">
                                @foreach($activityLogs as $log)
                                    <tr class="transition hover:bg-slate-50">
                                        <td class="whitespace-nowrap px-5 py-4">
                                            {{ $activityLogs->firstItem() + $loop->index }}
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4">
                                            {{ $log->created_at->format('d M, Y') }}
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4">
                                            {{ $log->created_at->format('h:i A') }}
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4 font-semibold">
                                            {{ $modelName($log->model_type) }}
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4">
                                            {{ $log->record_id ?? 'N/A' }}
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4">
                                            @php
                                                $action = strtolower($log->action ?? '');
                                            @endphp

                                            @if($action === 'created')
                                                <span class="rounded-full px-3 py-1 text-xs font-bold"
                                                      style="background: #eaf7ef; color: #00A651;">
                                                    Created
                                                </span>
                                            @elseif($action === 'updated')
                                                <span class="rounded-full px-3 py-1 text-xs font-bold"
                                                      style="background: #fff7e6; color: #b7791f;">
                                                    Updated
                                                </span>
                                            @elseif($action === 'deleted')
                                                <span class="rounded-full px-3 py-1 text-xs font-bold"
                                                      style="background: #fff0ee; color: #E11D2E;">
                                                    Deleted
                                                </span>
                                            @else
                                                <span class="rounded-full px-3 py-1 text-xs font-bold bg-blue-50 text-[#0A2540]">
                                                    {{ ucfirst($log->action) }}
                                                </span>
                                            @endif
                                        </td>

                                        <td class="whitespace-nowrap px-5 py-4">
                                            {{ $log->causer_name ?? 'System' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="border-t border-slate-200 p-5">
                        {{ $activityLogs->links() }}
                    </div>
                @else
                    <div class="p-12 text-center">
                        <p class="font-semibold text-[#0A2540]">
                            No activity history found.
                        </p>
                        <p class="mt-1 text-sm text-slate-500">
                            There are no recorded activities for this backup date.
                        </p>
                    </div>
                @endif
            </div>

            {{-- Footer --}}
            <div class="pb-5 text-center">
                <p class="text-xs text-slate-500">
                    {{ \App\Models\SiteSetting::brandContext($backup->tenant_id ?? null)['full_name'] }} &bull; Daily Backup Report &bull;
                    {{ $backup->created_at->format('d M, Y h:i A') }}
                </p>
            </div>

        </div>
    </div>
</x-app-layout>
