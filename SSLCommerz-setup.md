# SSLCommerz Sandbox Setup

1. Copy `.env.example` to `.env` if the file does not already exist.
2. Enter the Store ID and Store Password supplied by SSLCommerz.
3. Keep `SSL_SANDBOX=true` for test payments.
4. Set `APP_URL` to the exact public HTTPS address of the deployed Rentora site.
5. In the SSLCommerz Merchant Panel, configure the IPN URL as:

   `https://your-domain.example/sslcommerz-ipn.php`

6. Complete a booking request as a verified renter. The owner must accept it first.
7. Select **Pay advance** and then **Continue to SSLCommerz**. Rentora creates a hosted checkout session and redirects the renter to SSLCommerz.
8. In the sandbox, use only the test payment details supplied by SSLCommerz. A successful response is validated server-side before Rentora changes the booking to `paid_held`.
9. The demonstration hold is five minutes. After that, the record appears in **Admin → Advance releases**. The admin sends the payout manually by bKash and clicks **Release advance** to record it as sent.

Do not set `SSL_SANDBOX=false` or use live credentials for the university demonstration.

`ADVANCE_HOLD_MINUTES=5` is only for the demonstration. Set it to `10080` for a seven-day hold in a future production version.

## Callback URLs used automatically

- Success: `payment-success.php`
- Failed: `payment-failed.php`
- Cancelled: `payment-cancelled.php`
- IPN: `sslcommerz-ipn.php`

The callback URLs are generated from `APP_URL`; do not manually add them to the code.
