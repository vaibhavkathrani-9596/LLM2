# Assumptions

Every gap in the requirements and why I filled it this way.

---

## 1. How Customers Prove They Bought a Product
**Gap:** The brief said customers must prove purchase 
but did not specify how.

**Assumption:** Each product box contains a unique QR code 
printed inside. The QR code encodes a unique URL. When 
scanned, points are added to the customer's account.

**Reason:** QR codes are cheap to print, easy for customers 
to use with any smartphone, and impossible to guess or fake 
since codes are random 16-character hex strings.

---

## 2. One-Time Use Enforcement
**Gap:** The brief said codes must not be reusable but 
did not specify the technical approach.

**Assumption:** Each QR code has an is_used flag in the 
database. Once scanned, the flag is set to 1 permanently. 
Any further scan of the same code returns an error.

**Reason:** Database-level enforcement is the most reliable 
method. It works even if the same QR code is photographed 
and shared online.

---

## 3. Points Value Per Box
**Gap:** The brief did not specify how many points 
each box scan should give.

**Assumption:** Default is 10 points per scan. Admin can 
set a custom points value when generating QR codes so 
different product lines can offer different rewards.

**Reason:** Flexible points allow the factory owner to 
run promotions on specific products.

---

## 4. Customer Identification
**Gap:** The brief did not specify how customers 
are identified.

**Assumption:** Customers register with name, email and 
password. Email must be unique. Passwords are hashed 
using PHP password_hash().

**Reason:** Email and password is the most familiar and 
secure method for customers. Hashing protects passwords 
if the database is ever compromised.

---

## 5. Fraud Prevention — Rate Limiting
**Gap:** The brief mentioned fraud prevention but 
gave no specific rules.

**Assumption:** Maximum 5 QR code scans per hour per 
customer. Attempts are logged in the scan_attempts table 
and checked on every scan.

**Reason:** Prevents a customer from scanning many codes 
in bulk very quickly which could indicate fraudulent 
activity such as collecting codes from unsold boxes.

---

## 6. Rewards Redemption Process
**Gap:** The brief did not specify how customers 
receive their rewards.

**Assumption:** Points are deducted instantly when a 
customer redeems a reward. The admin sees the redemption 
in the dashboard and contacts the customer manually.

**Reason:** For a factory-level system, manual fulfilment 
is realistic. Automated delivery would require shipping 
integration which is out of scope.

---

## 7. QR Code Generation
**Gap:** The brief did not specify who generates 
QR codes or how.

**Assumption:** Only the admin (factory owner) can generate 
QR codes through the admin panel. Codes are generated in 
batches of up to 100. Each code is a unique 16-character 
uppercase hex string.

**Reason:** Centralised generation ensures only the factory 
produces valid codes and maintains full control over how 
many boxes are in circulation.

---

## 8. QR Code Display
**Gap:** The brief did not specify how QR codes 
are printed.

**Assumption:** Generated QR codes are displayed in the 
admin panel using the free QR Server API and can be 
printed directly from the browser using the print button.

**Reason:** No server-side library is needed. The API 
generates clean QR code images that can be printed and 
placed inside boxes.

---

## 9. Reward Stock Management
**Gap:** The brief did not mention stock limits on rewards.

**Assumption:** Every reward has a stock quantity. When 
stock reaches 0 the reward is marked out of stock and 
customers cannot redeem it.

**Reason:** Prevents the factory from over-committing 
rewards beyond what they can fulfil.