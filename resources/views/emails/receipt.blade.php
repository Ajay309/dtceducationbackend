@php
    $fmt = fn ($v) => '₹' . number_format((float) $v, 2);
    $receiptNo = 'DTC-' . str_pad($order->id, 6, '0', STR_PAD_LEFT);
    $paidAt = \Carbon\Carbon::parse($order->paid_at)->timezone('Asia/Kolkata')->format('d M Y, h:i A');
    $learnUrl = rtrim(config('lms.frontend_url'), '/') . '/my-learning';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Payment receipt</title>
</head>
<body style="margin:0;padding:0;background:#f4f5f7;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5f7;padding:24px 0;">
    <tr>
        <td align="center">
            <table role="presentation" width="600" cellpadding="0" cellspacing="0"
                   style="max-width:600px;width:100%;background:#ffffff;border-radius:8px;overflow:hidden;">
                <tr>
                    <td style="background:#1d4ed8;color:#ffffff;padding:20px 28px;font-size:20px;font-weight:bold;">
                        {{ config('app.name') }}
                    </td>
                </tr>
                <tr>
                    <td style="padding:28px;">
                        <h2 style="margin:0 0 8px;font-size:22px;">Payment successful</h2>
                        <p style="margin:0 0 20px;font-size:14px;line-height:1.6;color:#4b5563;">
                            Hi {{ $order->user->name }}, thank you for your purchase.
                            Your courses are now available in your account.
                        </p>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                               style="font-size:13px;margin-bottom:20px;">
                            <tr>
                                <td style="padding:4px 0;color:#6b7280;">Receipt no.</td>
                                <td style="padding:4px 0;text-align:right;">{{ $receiptNo }}</td>
                            </tr>
                            <tr>
                                <td style="padding:4px 0;color:#6b7280;">Date</td>
                                <td style="padding:4px 0;text-align:right;">{{ $paidAt }}</td>
                            </tr>
                            <tr>
                                <td style="padding:4px 0;color:#6b7280;">Payment ID</td>
                                <td style="padding:4px 0;text-align:right;">{{ $order->razorpay_payment_id }}</td>
                            </tr>
                        </table>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                               style="font-size:14px;border-top:1px solid #e5e7eb;">
                            @foreach ($order->items as $item)
                                <tr>
                                    <td style="padding:12px 0;border-bottom:1px solid #e5e7eb;">
                                        {{ $item->course->title ?? 'Course' }}
                                    </td>
                                    <td style="padding:12px 0;border-bottom:1px solid #e5e7eb;text-align:right;white-space:nowrap;">
                                        @if ((float) $item->price !== (float) $item->final_price)
                                            <span style="color:#9ca3af;text-decoration:line-through;font-size:12px;">{{ $fmt($item->price) }}</span>
                                        @endif
                                        {{ $fmt($item->final_price) }}
                                    </td>
                                </tr>
                            @endforeach
                        </table>

                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                               style="font-size:14px;margin-top:12px;">
                            <tr>
                                <td style="padding:4px 0;color:#6b7280;">Subtotal</td>
                                <td style="padding:4px 0;text-align:right;">{{ $fmt($order->subtotal) }}</td>
                            </tr>
                            @if ((float) $order->discount_amount > 0)
                                <tr>
                                    <td style="padding:4px 0;color:#6b7280;">Discount</td>
                                    <td style="padding:4px 0;text-align:right;">-{{ $fmt($order->discount_amount) }}</td>
                                </tr>
                            @endif
                            @if ((float) $order->tax_amount > 0)
                                <tr>
                                    <td style="padding:4px 0;color:#6b7280;">Tax</td>
                                    <td style="padding:4px 0;text-align:right;">{{ $fmt($order->tax_amount) }}</td>
                                </tr>
                            @endif
                            <tr>
                                <td style="padding:10px 0 0;font-weight:bold;font-size:16px;">Total paid</td>
                                <td style="padding:10px 0 0;text-align:right;font-weight:bold;font-size:16px;">{{ $fmt($order->total_amount) }}</td>
                            </tr>
                        </table>

                        <p style="text-align:center;margin:28px 0 8px;">
                            <a href="{{ $learnUrl }}"
                               style="background:#1d4ed8;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:6px;font-size:14px;display:inline-block;">
                                Start learning
                            </a>
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="background:#f9fafb;padding:16px 28px;font-size:12px;color:#9ca3af;text-align:center;">
                        This is a payment receipt, not a tax invoice. Need help? Just reply to this email.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>