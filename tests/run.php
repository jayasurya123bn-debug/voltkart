<?php
/**
 * VoltKart - Lightweight CLI Tests for Pricing, Discounts, OTP & Helpers
 * Run: php tests/run.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$failures = 0;

function assert_eq(mixed $expected, mixed $actual, string $label): void {
    global $failures;
    if ($expected !== $actual) {
        $failures++;
        fwrite(STDERR, "FAIL: $label\n  expected: " . var_export($expected, true) . "\n  actual:   " . var_export($actual, true) . "\n");
    } else {
        echo "PASS: $label\n";
    }
}

// 1. Subtotal below free shipping threshold (₹499), no coupon
$t1 = calculate_totals(200.00, null);
assert_eq(200.0, $t1['subtotal'], 'Below threshold subtotal');
assert_eq(0.0, $t1['discount_amount'], 'No coupon discount');
assert_eq(49.0, $t1['shipping_fee'], 'Shipping fee applied below 499');
assert_eq(36.0, $t1['gst_amount'], '18% GST on 200');
assert_eq(285.0, $t1['total_amount'], 'Total below threshold');

// 2. Subtotal above free shipping threshold, with ECE10 coupon
$t2 = calculate_totals(1000.00, 'ece10');
assert_eq(100.0, $t2['discount_amount'], '10% ECE10 discount');
assert_eq('ECE10', $t2['coupon_code'], 'Normalized coupon code');
assert_eq(0.0, $t2['shipping_fee'], 'Free shipping above 499');
assert_eq(162.0, $t2['gst_amount'], '18% GST on 900 after discount');
assert_eq(1062.0, $t2['total_amount'], 'Total with ECE10');

// 3. Edge case: coupon drops order below ₹499 -> shipping applies
$t3 = calculate_totals(500.00, 'ECE10');
assert_eq(50.0, $t3['discount_amount'], 'ECE10 discount on 500');
assert_eq(49.0, $t3['shipping_fee'], 'Shipping applies when post-discount < 499');

// 4. Zero subtotal
$t4 = calculate_totals(0.0, 'ECE10');
assert_eq(0.0, $t4['shipping_fee'], 'No shipping on empty cart');
assert_eq(0.0, $t4['total_amount'], 'Zero total on empty cart');

// 5. 4-digit OTP format
$otp = generate_delivery_otp();
assert_eq(true, (bool)preg_match('/^\d{4}$/', $otp), '4-digit numeric OTP');

// 6. Discount percentage helper
assert_eq(29, discount_pct(499, 699), 'Discount pct calculation');
assert_eq(0, discount_pct(500, 400), 'Discount pct when price >= mrp');

if ($failures > 0) {
    exit(1);
}
echo "\nAll tests passed.\n";
