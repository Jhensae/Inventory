# Backend OTP (Option 3: Custom Node.js)

This is a **custom backend** to support OTP sending/verification for your current login/signup UI.

## What it does
- `POST /api/auth/send-otp`: receives `{ identifier }` (email or phone)
- generates a **6-digit OTP**
- stores OTP in memory (**replace with database later**)
- sends OTP using:
  - **Email (SMTP)** if identifier contains `@`
  - **SMS (Twilio)** otherwise

## Folder purpose
Your OTP backend is inside its own folder so the website can stay simple and client-side only.
You can host this backend on any Node hosting (Render/Fly.io/Railway/etc.).

---

## Quick start

### 1) Create a backend folder
If you already have it: use existing `backend_otp/`.

### 2) Install dependencies
From inside `backend_otp/`:
```bash
npm init -y
npm i express dotenv nodemailer twilio cors crypto
```

### 3) Create `.env`
Copy `.env.example` to `.env` and fill in values:
- SMTP credentials for email OTP
- Twilio credentials for SMS OTP

### 4) Run server
```bash
node server.js
```

Server will start on `PORT` from `.env`.

---

## Endpoints

### POST `/api/auth/send-otp`
Request body:
```json
{ "identifier": "user@example.com" }
```
or
```json
{ "identifier": "+639xxxxxxxxx" }
```

Returns:
```json
{ "success": true }
```

### POST `/api/auth/verify-otp`
Request body:
```json
{ "identifier": "user@example.com", "otp": "123456" }
```

Returns:
- `{ "success": true }` if valid
- `{ "success": false, "message": "..." }` if invalid/expired

---

## Frontend integration
Update `LOGIN/login.html` signup flow:
- “Send Verification” should call `/api/auth/send-otp`
- “Enter Verification Code” should call `/api/auth/verify-otp`

Once updated, real email/SMS OTP will happen.

---

## Note about security
This starter uses in-memory OTP. For production:
- store OTP + expiration in a database
- add rate limiting
- add proper error handling and logging
