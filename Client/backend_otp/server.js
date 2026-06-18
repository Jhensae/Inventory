const express = require('express');
const cors = require('cors');
const crypto = require('crypto');
const dotenv = require('dotenv');

// Load environment variables if you created a local .env
// (NOTE: tool environment may restrict reading .env; server will rely on actual runtime env).
dotenv.config();

const app = express();
app.use(express.json());
app.use(cors({ origin: process.env.FRONTEND_ORIGIN || '*' }));

const otpStore = new Map(); // identifier -> { otp, expiresAt }
const OTP_TTL_MS = 10 * 60 * 1000; // 10 minutes

function isEmail(identifier) {
  return String(identifier || '').includes('@');
}

function normalizePhone(identifier) {
  // Keep as-is, but strip spaces/dashes
  return String(identifier || '').replace(/[\s-]/g, '');
}

function generateOtp() {
  return String(crypto.randomInt(100000, 1000000));
}

async function sendEmailOtp(identifier, otp) {
  const nodemailer = require('nodemailer');

  const transporter = nodemailer.createTransport({
    host: process.env.SMTP_HOST,
    port: Number(process.env.SMTP_PORT || 587),
    secure: false,
    auth: {
      user: process.env.SMTP_USER,
      pass: process.env.SMTP_PASS
    }
  });

  const subject = 'Your verification code';
  const text = `Your verification code is: ${otp}`;

  await transporter.sendMail({
    from: process.env.SMTP_FROM,
    to: identifier,
    subject,
    text
  });
}

async function sendSmsOtp(identifier, otp) {
  const twilio = require('twilio');
  const client = twilio(process.env.TWILIO_ACCOUNT_SID, process.env.TWILIO_AUTH_TOKEN);

  await client.messages.create({
    to: normalizePhone(identifier),
    from: process.env.TWILIO_FROM,
    body: `Your verification code is: ${otp}`
  });
}

app.post('/api/auth/send-otp', async (req, res) => {
  try {
    const identifier = (req.body?.identifier || '').trim();
    if (!identifier) return res.status(400).json({ success: false, message: 'identifier is required' });

    const otp = generateOtp();
    const expiresAt = Date.now() + OTP_TTL_MS;
    otpStore.set(identifier, { otp, expiresAt });

    // Send OTP
    if (isEmail(identifier)) {
      await sendEmailOtp(identifier, otp);
    } else {
      await sendSmsOtp(identifier, otp);
    }

    return res.json({ success: true });
  } catch (err) {
    console.error(err);
    return res.status(500).json({ success: false, message: 'Failed to send OTP' });
  }
});

app.post('/api/auth/verify-otp', async (req, res) => {
  try {
    const identifier = (req.body?.identifier || '').trim();
    const otp = String(req.body?.otp || '').trim();

    if (!identifier || !otp) {
      return res.status(400).json({ success: false, message: 'identifier and otp are required' });
    }

    const record = otpStore.get(identifier);
    if (!record) return res.json({ success: false, message: 'OTP not found. Please request a new one.' });
    if (Date.now() > record.expiresAt) return res.json({ success: false, message: 'OTP expired. Please request a new one.' });
    if (record.otp !== otp) return res.json({ success: false, message: 'Incorrect OTP.' });

    otpStore.delete(identifier);
    return res.json({ success: true });
  } catch (err) {
    console.error(err);
    return res.status(500).json({ success: false, message: 'Failed to verify OTP' });
  }
});

const PORT = Number(process.env.PORT || 4000);
app.listen(PORT, () => {
  console.log(`OTP backend listening on port ${PORT}`);
});

