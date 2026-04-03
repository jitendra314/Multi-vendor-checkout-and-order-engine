<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Order Confirmed</title>
    <style>
        body {
            font-family: sans-serif;
            color: #333;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 8px 12px;
            border: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #f5f5f5;
        }
    </style>
</head>

<body>
    <h2>Order Confirmed 🎉</h2>
    <p>Hi {{ $order->user->name }},</p>
    <p>Your order <strong>{{ $order->order_number }}</strong> with <strong>{{ $order->vendor->name }}</strong> has been
        placed successfully.</p>

    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th>Qty</th>
                <th>Unit Price</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>${{ number_format($item->unit_price, 2) }}</td>
                    <td>${{ number_format($item->subtotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3"><strong>Total</strong></td>
                <td><strong>${{ number_format($order->total, 2) }}</strong></td>
            </tr>
        </tfoot>
    </table>

    <p>Payment reference: <code>{{ $order->payment->payment_reference ?? 'N/A' }}</code></p>
    <p>Thank you for shopping with us!</p>
</body>

</html>
