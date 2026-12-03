<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Expense report - {{ $summary['label'] }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #18181b; }
        h1 { font-size: 18px; margin: 0; }
        h2 { font-size: 13px; margin: 20px 0 6px; }
        p { margin: 2px 0; color: #52525b; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 5px 6px; border-bottom: 1px solid #e4e4e7; text-align: left; vertical-align: top; }
        th { background: #f4f4f5; }
        .num { text-align: right; white-space: nowrap; }
    </style>
</head>
<body>
    @php($money = fn ($v) => 'Rs '.number_format($v, fmod($v, 1) ? 2 : 0))

    <h1>Expense report - {{ $summary['label'] }}</h1>
    <p>{{ $name }} &middot; generated {{ now()->format('d M Y') }}</p>

    <h2>Summary</h2>
    <table>
        <tr><td>Budget</td><td class="num">{{ $money($summary['budget']) }}</td></tr>
        <tr><td>Added income</td><td class="num">{{ $money($summary['added']) }}</td></tr>
        <tr><td>Udhaar (net)</td><td class="num">{{ $money($summary['udhaar']) }}</td></tr>
        <tr><td><strong>Total available</strong></td><td class="num"><strong>{{ $money($summary['total_available']) }}</strong></td></tr>
        <tr><td>Spent</td><td class="num">{{ $money($summary['spent']) }}</td></tr>
        <tr><td><strong>Remaining</strong></td><td class="num"><strong>{{ $money($summary['remaining']) }}</strong></td></tr>
    </table>

    <h2>By category</h2>
    <table>
        <tr><th>Category</th><th class="num">Limit</th><th class="num">Spent</th></tr>
        @forelse ($categories as $c)
            <tr>
                <td>{{ $c['name'] }}</td>
                <td class="num">{{ $c['limit'] ? $money($c['limit']) : '-' }}</td>
                <td class="num">{{ $money($c['spent']) }}</td>
            </tr>
        @empty
            <tr><td colspan="3">No spending this month.</td></tr>
        @endforelse
    </table>

    <h2>Expenses ({{ $expenses->count() }})</h2>
    <table>
        <tr><th>Date</th><th>Category</th><th>Note</th><th>Paid with</th><th class="num">Amount</th></tr>
        @foreach ($expenses as $e)
            <tr>
                <td>{{ $e->date->format('d M') }}</td>
                <td>{{ $e->category?->name ?? 'Uncategorized' }}</td>
                <td>{{ $e->note }}</td>
                <td>{{ ucfirst($e->payment_method) }}</td>
                <td class="num">{{ $money($e->amount) }}</td>
            </tr>
        @endforeach
    </table>

    @if ($loans->isNotEmpty())
        <h2>Open udhaar (as of today)</h2>
        <table>
            <tr><th>Person</th><th>Type</th><th>Date</th><th class="num">Remaining</th></tr>
            @foreach ($loans as $loan)
                <tr>
                    <td>{{ $loan->person }}</td>
                    <td>{{ $loan->type === 'given' ? 'To receive' : 'To pay' }}</td>
                    <td>{{ $loan->date->format('d M Y') }}</td>
                    <td class="num">{{ $money($loan->remaining()) }}</td>
                </tr>
            @endforeach
        </table>
    @endif
</body>
</html>
