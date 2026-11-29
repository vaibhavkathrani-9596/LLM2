# AI Interaction Log

Key prompts and interactions with Claude AI during 
the development of this project.

---

## Interaction 1 — Project Planning
**Prompt:**
"I am building a Customer Loyalty Rewards System for a 
factory owner. Plan the full project including tech stack, 
data model, anti-fraud system and admin dashboard."

**AI Response:**
Claude designed the full system including 5 database 
tables, QR code verification flow, fraud prevention 
measures and a complete folder structure.

**Outcome:** ✅ Used the plan as the full project blueprint.

---

## Interaction 2 — QR Code System Design
**Prompt:**
"My sir told me that in every box we need to print a QR 
code and each QR code is unique and only usable one time."

**AI Response:**
Claude updated the plan to use QR codes that encode 
unique URLs. Customer scans QR → browser opens scan.php 
→ points added instantly → code marked as used forever.

**Outcome:** ✅ Implemented exactly as designed.

---

## Interaction 3 — AI Mistake: Wrong Folder Name
**Prompt:** User named folder LLM2 not loyalty-rewards.

**AI Error:** Claude wrote all file paths and redirects 
using /loyalty-rewards/ which caused 404 errors on 
every page redirect.

**How noticed:** User got Not Found errors on all pages.

**Fix:** Claude updated all header() redirects and fetch() 
paths to use /LLM2/ instead of /loyalty-rewards/

**Outcome:** ✅ Fixed. All redirects now use /LLM2/

---

## Interaction 4 — AI Mistake: Admin Login Failed
**Prompt:** "When I login to admin it gives me error 
Invalid username or password."

**AI Error:** The default admin password hash inserted 
in the SQL file did not work correctly on the user's 
XAMPP installation because password_hash() generates 
different hashes each time.

**How noticed:** User could not login to admin panel 
even with correct credentials.

**Fix:** Claude created a generate_hash.php file that 
generates a fresh correct hash and updates the database 
automatically.

**Outcome:** ✅ Fixed. Admin login now works correctly.

---

## Interaction 5 — Database Path Error
**Prompt:** "Warning: require_once config/db.php Failed 
to open stream"

**AI Error:** Claude used relative path require_once 
'config/db.php' which fails depending on where PHP 
is called from.

**How noticed:** Register page showed fatal error.

**Fix:** Changed to require_once __DIR__ . '/config/db.php' 
which always uses the correct absolute path.

**Outcome:** ✅ Fixed on all files going forward.

---

## Interaction 6 — Documentation
**Prompt:** "Step 6 — build all documentation files"

**AI Response:**
Claude generated README.md, ASSUMPTIONS.md, AI_LOG.md,
ARCHITECTURE.md, test_plan.md and .env.example covering 
all assignment repository requirements.

**Outcome:** ✅ All required files generated.