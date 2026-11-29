# Architecture

## Stack Choice

| Layer    | Choice     | Reason                                        |
|----------|------------|-----------------------------------------------|
| Frontend | HTML/CSS/JS| No build tools needed, runs anywhere          |
| Backend  | PHP        | Runs natively on XAMPP, easy DB integration   |
| Database | MySQL      | Reliable, structured, works with phpMyAdmin   |
| Server   | XAMPP      | Easy local setup, no deployment needed        |
| QR Codes | QR API     | Free, no library install, clean output        |

## Data Model

### customers
| Column     | Type         | Description              |
|------------|--------------|--------------------------|
| id         | INT PK       | Auto increment           |
| name       | VARCHAR 100  | Customer full name       |
| email      | VARCHAR 100  | Unique login email       |
| password   | VARCHAR 255  | Bcrypt hashed password   |
| points     | INT          | Current points balance   |
| created_at | DATETIME     | Registration timestamp   |

### qr_codes
| Column       | Type        | Description                  |
|--------------|-------------|------------------------------|
| id           | INT PK      | Auto increment               |
| code         | VARCHAR 64  | Unique random hex string     |
| points_value | INT         | Points given on scan         |
| is_used      | TINYINT     | 0 unused / 1 used forever    |
| used_by      | INT FK      | Customer who scanned it      |
| used_at      | DATETIME    | When it was scanned          |
| created_at   | DATETIME    | When admin generated it      |

### rewards
| Column          | Type        | Description             |
|-----------------|-------------|-------------------------|
| id              | INT PK      | Auto increment          |
| name            | VARCHAR 100 | Reward name             |
| description     | TEXT        | Reward details          |
| points_required | INT         | Points needed to redeem |
| stock           | INT         | Available quantity      |
| is_active       | TINYINT     | 1 visible / 0 hidden    |

### redemptions
| Column      | Type     | Description              |
|-------------|----------|--------------------------|
| id          | INT PK   | Auto increment           |
| customer_id | INT FK   | Customer who redeemed    |
| reward_id   | INT FK   | Reward that was redeemed |
| points_spent| INT      | Points deducted          |
| redeemed_at | DATETIME | When redeemed            |

### admin_users
| Column   | Type        | Description          |
|----------|-------------|----------------------|
| id       | INT PK      | Auto increment       |
| username | VARCHAR 50  | Admin login username |
| password | VARCHAR 255 | Bcrypt hashed        |

### scan_attempts
| Column       | Type     | Description               |
|--------------|----------|---------------------------|
| id           | INT PK   | Auto increment            |
| customer_id  | INT FK   | Which customer attempted  |
| attempted_at | DATETIME | Timestamp of attempt      |

## System Flow

```
CUSTOMER                    SERVER                    ADMIN
────────────────            ──────────────            ──────────────────

Register / Login ──────────► PHP validates
                             └─ Session created

Buy product box             Admin generates
                            QR codes in bulk ◄─────── generate_qr.php
                            └─ Stored in DB
                            └─ Printed in box

Scan QR code ──────────────► scan.php
                             └─ Check login
                             └─ Rate limit check
                             └─ Code exists?
                             └─ Already used?
                             └─ Add points ✅
                             └─ Mark used ❌

Browse rewards ────────────► rewards.php
                             └─ Show active rewards
                             └─ Check points balance

Redeem reward ─────────────► redeem.php
                             └─ Verify points
                             └─ Deduct points
                             └─ Reduce stock
                             └─ Record redemption

                                                      View dashboard
                                                      View customers
                                                      Manage rewards
```

## Security Measures

- Passwords hashed with PHP password_hash() bcrypt
- SQL injection prevented with mysqli_prepare()
- QR codes are random 16-char hex — impossible to guess
- Each code locked forever after first scan
- Rate limiting — max 5 scans per hour per customer
- All output escaped with htmlspecialchars()
- Admin session separate from customer session
- Absolute file paths using __DIR__ prevent path errors