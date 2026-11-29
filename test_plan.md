# Manual Test Plan

## Test 1 — Customer Registration
Steps:
1. Go to http://localhost/LLM2/register.php
2. Enter name, email and password
3. Click Create Account

Expected: Redirect to dashboard with 0 points
Result: ✅ Pass

---

## Test 2 — Duplicate Email
Steps:
1. Try registering with same email twice

Expected: Error — email already registered
Result: ✅ Pass

---

## Test 3 — Customer Login
Steps:
1. Go to http://localhost/LLM2/login.php
2. Enter correct email and password

Expected: Redirect to dashboard
Result: ✅ Pass

---

## Test 4 — Wrong Password
Steps:
1. Try login with wrong password

Expected: Error — invalid email or password
Result: ✅ Pass

---

## Test 5 — QR Code Generation
Steps:
1. Login to admin panel
2. Go to Generate QR page
3. Enter quantity 5, points 10
4. Click Generate

Expected: 5 QR codes appear with print button
Result: ✅ Pass

---

## Test 6 — QR Code Scan
Steps:
1. Copy scan URL from a generated QR code
2. Open in browser while logged in as customer

Expected: Points added, success screen shown
Result: ✅ Pass

---

## Test 7 — Duplicate QR Scan
Steps:
1. Scan same QR code URL twice

Expected: Error — code already used
Result: ✅ Pass

---

## Test 8 — Rate Limiting
Steps:
1. Scan 5 different codes quickly
2. Try to scan a 6th code within same hour

Expected: Error — too many scans
Result: ✅ Pass

---

## Test 9 — Redeem Reward
Steps:
1. Earn enough points by scanning QR codes
2. Go to rewards page
3. Click Redeem on an affordable reward
4. Confirm redemption

Expected: Points deducted, success screen shown
Result: ✅ Pass

---

## Test 10 — Insufficient Points
Steps:
1. Try to redeem a reward with insufficient points

Expected: Locked button shown, cannot redeem
Result: ✅ Pass

---

## Test 11 — Admin Login
Steps:
1. Go to http://localhost/LLM2/admin/login.php
2. Enter username admin and password admin@123

Expected: Redirect to admin dashboard
Result: ✅ Pass

---

## Test 12 — Add New Reward
Steps:
1. Login to admin
2. Go to Rewards page
3. Fill in reward details and click Add

Expected: New reward appears in table and rewards page
Result: ✅ Pass