# Frontend integration notes (for your existing LOGIN/login.html)

This backend is intended to replace the current *simulated* OTP in `LOGIN/login.html`.

## 1) Update endpoints in the frontend
Replace the simulated code logic with calls to:
- POST `http://localhost:4000/api/auth/send-otp` body: `{ identifier }`
- POST `http://localhost:4000/api/auth/verify-otp` body: `{ identifier, otp }`

## 2) Suggested flow mapping to your UI
- Button `#signup-send-otp`
  - call `/api/auth/send-otp`
  - show/hide the OTP input group (like you already do)
- On submit (`#signup-form`)
  - if verification code entered, first call `/api/auth/verify-otp`
  - only proceed with `palagAccount.signup(...)` if verify succeeds

## 3) CORS
Ensure `FRONTEND_ORIGIN` in backend `.env` matches where you open the frontend from.


