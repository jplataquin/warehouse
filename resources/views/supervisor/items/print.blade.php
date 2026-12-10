<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Items List</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 11px;
            line-height: 1.2;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 0;
        }

        .header {
            text-align: center;
            margin-bottom: 12px;
            border-bottom: 2px solid #000;
            padding-bottom: 5px;
        }

        .header h1 {
            font-size: 16px;
            margin: 0 0 5px 0;
            text-transform: uppercase;
        }

        .header .meta {
            font-size: 10px;
            display: flex;
            justify-content: space-between;
        }

        .type-section {
            margin-bottom: 14px;
            page-break-inside: auto;
        }

        .type-section.first-section {
            page-break-before: auto !important;
            break-before: auto !important;
        }

        .type-section + .type-section {
            page-break-before: always;
            break-before: page;
        }

        .type-header {
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 4px 6px;
            background-color: #f2f2f2;
            border: 1px solid #000;
            border-bottom: none;
            display: flex;
            justify-content: space-between;
            align-items: center;
            page-break-after: avoid;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 0;
        }

        thead {
            display: table-header-group;
        }

        th, td {
            border: 1px solid #000;
            padding: 4px 6px;
            text-align: left;
            vertical-align: top;
        }

        th {
            background-color: #e0e0e0;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .badge-pending {
            font-size: 8px;
            font-weight: bold;
            border: 1px solid #000;
            padding: 1px 3px;
            border-radius: 2px;
            margin-left: 4px;
            text-transform: uppercase;
            display: inline-block;
            vertical-align: middle;
        }

        .print-btn-container {
            margin-bottom: 12px;
            text-align: right;
        }

        .btn-print {
            background: #000;
            color: #fff;
            border: none;
            padding: 6px 12px;
            font-size: 12px;
            cursor: pointer;
            border-radius: 3px;
        }

        @media print {
            .no-print {
                display: none !important;
            }

            body {
                margin: 0;
                padding: 0;
            }

            .type-header {
                background-color: #f2f2f2 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            th {
                background-color: #e0e0e0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            tr {
                page-break-inside: avoid;
            }

            .type-section {
                page-break-inside: auto;
            }

            .type-section.first-section {
                page-break-before: auto !important;
                break-before: auto !important;
            }

            .type-section + .type-section {
                page-break-before: always;
                break-before: page;
            }
        }
    </style>
</head>
<body>
    <div class="no-print print-btn-container">
        <button onclick="window.print()" class="btn-print">Print Document</button>
    </div>

    <div class="header">
        <h1>Master Items List</h1>
        <div class="meta">
            <span><strong>Total Items:</strong> {{ $items->count() }} ({{ $items->where('is_approved', true)->count() }} Approved, {{ $items->where('is_approved', false)->count() }} Pending)</span>
            <span><strong>Total Types:</strong> {{ $groupedItems->count() }}</span>
            <span><strong>Generated:</strong> {{ now()->format('Y-m-d H:i') }}</span>
        </div>
    </div>

    @forelse($groupedItems as $typeName => $typeItems)
        <div class="type-section {{ $loop->first ? 'first-section' : '' }}">
            <div class="type-header">
                <span>Type: {{ $typeName }}</span>
                <span style="font-size: 10px; font-weight: normal;">({{ $typeItems->count() }} {{ \Illuminate\Support\Str::plural('item', $typeItems->count()) }})</span>
            </div>
            <table>
                <thead>
                    <tr>
                        <th style="width: 5%;" class="text-center">#</th>
                        <th style="width: 45%;">Item Name</th>
                        <th style="width: 40%;">Specification</th>
                        <th style="width: 10%;" class="text-center">Unit</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($typeItems as $index => $item)
                        <tr>
                            <td class="text-center">{{ $index + 1 }}</td>
                            <td>
                                <strong>{{ $item->name }}</strong>
                                @if(!$item->is_approved)
                                    <span class="badge-pending">Pending</span>
                                @endif
                            </td>
                            <td>{{ $item->specification ?? '-' }}</td>
                            <td class="text-center">{{ $item->unit ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @empty
        <table>
            <thead>
                <tr>
                    <th style="width: 5%;" class="text-center">#</th>
                    <th style="width: 45%;">Item Name</th>
                    <th style="width: 40%;">Specification</th>
                    <th style="width: 10%;" class="text-center">Unit</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td colspan="4" class="text-center">No items found.</td>
                </tr>
            </tbody>
        </table>
    @endforelse

    <script>
        window.onload = function() {
            window.print();
        }
    </script>
</body>
</html>
