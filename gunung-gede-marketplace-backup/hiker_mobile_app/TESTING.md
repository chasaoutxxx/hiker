Manual E2E Test Plan — Hiker Mobile App

1) Prerequisites
- Backend dev server running on http://100.113.128.16:8000
- Database seeded with basecamps, packages, rental_items with stock > 0
- Mobile app built in debug mode and connected to network
- A test user with valid account

2) Booking with Rentals (mobile)
- Open app, login as test user
- Go to a basecamp that has packages and rental items
- Tap a package, fill booking form:
  - Choose date (tomorrow)
  - Set group size > 1 if testing multiple members
  - Upload KTP for leader
  - In "Sewa Alat" pick 1-2 items and set quantities
  - Verify the "Ringkasan Harga" shows package subtotal and rental subtotal
  - Submit booking
- Expected: API returns success and navigates to booking detail
- Verify on backend (API): booking.rentals created, booking.total_amount includes rental totals, payment.amount equals booking.total_amount, rental_items.stock decremented

3) Exceed Stock Handling
- Attempt to select quantity greater than available stock in form or rental checkout
- Expected: snackbar message "Stok tidak mencukupi" and API returns validation error if attempted via direct request

4) Notifications (Pusher)
- Ensure test user is logged in on mobile
- Trigger server-side event (e.g., create booking via web or admin) that generates a `Notification` for the user
- Expected: mobile receives local heads-up notification and `ApiService` updates bookings/profile/unread count

5) Invoice & Payment Flow
- After booking success, check Payment record and attempt to upload proof of transfer
- Expected: `NotificationHelper::paymentUploaded` triggers admin notification broadcast and user notification, app displays updated payment status and allows admin action

6) Rollback / Cancellation
- Cancel booking from app (within allowed status) and verify rental stock is restored on backend

7) Logs & Debug
- If errors occur, collect mobile console logs and backend logs (laravel.log)
- Check API responses for `errors` field and payloads

Notes
- The app uses `formatImageUrl()` to normalize image URLs; ensure backend image paths are correct (eg `storage/...` or full http URL)
- For push notifications in background, configure FCM (not covered here)

Commands (backend)

# Run migrations & seeders (dev)
php artisan migrate --seed

# Run queue worker (if jobs used for notifications)
php artisan queue:work --sleep=3 --tries=3

# Run Laravel dev server
php artisan serve --host=0.0.0.0 --port=8000
