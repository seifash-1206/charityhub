# Database Schema Reference

## Complete Table Structure

### users
```
id                      BIGINT PRIMARY KEY AUTO_INCREMENT
name                    VARCHAR(255) NOT NULL
email                   VARCHAR(255) UNIQUE NOT NULL
email_verified_at       TIMESTAMP NULL
password                VARCHAR(255) NOT NULL
role                    ENUM('admin','donor','volunteer') DEFAULT 'donor'
bio                     TEXT NULL
phone                   VARCHAR(20) NULL
avatar_url              VARCHAR(255) NULL
is_active               BOOLEAN DEFAULT true
remember_token          VARCHAR(100) NULL
created_at              TIMESTAMP
updated_at              TIMESTAMP
```

### campaigns
```
id                      BIGINT PRIMARY KEY AUTO_INCREMENT
user_id                 BIGINT FOREIGN KEY → users(id)
title                   VARCHAR(255) NOT NULL
description             TEXT NOT NULL
detailed_content        LONGTEXT NULL
goal_amount             DECIMAL(15,2) NOT NULL
current_amount          DECIMAL(15,2) DEFAULT 0
deadline                DATETIME NOT NULL
status                  ENUM('draft','active','completed','cancelled') DEFAULT 'draft'
category                VARCHAR(100) NULL
image_url               VARCHAR(255) NULL
beneficiary_count       INT DEFAULT 0
created_at              TIMESTAMP
updated_at              TIMESTAMP
deleted_at              TIMESTAMP NULL (soft delete)
```

### donations
```
id                      BIGINT PRIMARY KEY AUTO_INCREMENT
user_id                 BIGINT FOREIGN KEY → users(id)
campaign_id             BIGINT FOREIGN KEY → campaigns(id)
amount                  DECIMAL(15,2) NOT NULL
payment_method          ENUM('credit_card','debit_card','paypal','bank_transfer')
status                  ENUM('pending','completed','failed','refunded')
transaction_id          VARCHAR(255) UNIQUE NULL
idempotency_key         VARCHAR(255) UNIQUE NULL (for deduplication)
notes                   TEXT NULL
currency                VARCHAR(3) DEFAULT 'USD'
metadata                JSON NULL
created_at              TIMESTAMP
updated_at              TIMESTAMP

INDEXES:
  - UNIQUE(transaction_id)
  - UNIQUE(idempotency_key)
  - INDEX(user_id, campaign_id)
  - INDEX(status)
```

### subscriptions
```
id                      BIGINT PRIMARY KEY AUTO_INCREMENT
user_id                 BIGINT FOREIGN KEY → users(id)
campaign_id             BIGINT FOREIGN KEY → campaigns(id)
amount                  DECIMAL(15,2) NOT NULL
frequency               ENUM('weekly','monthly','yearly') DEFAULT 'monthly'
status                  ENUM('active','paused','cancelled') DEFAULT 'active'
next_charge_at          DATETIME NOT NULL
cancelled_at            DATETIME NULL
created_at              TIMESTAMP
updated_at              TIMESTAMP

INDEXES:
  - INDEX(user_id, campaign_id)
  - INDEX(status, next_charge_at)
```

### volunteers
```
id                      BIGINT PRIMARY KEY AUTO_INCREMENT
user_id                 BIGINT FOREIGN KEY → users(id)
campaign_id             BIGINT FOREIGN KEY → campaigns(id)
skills                  TEXT NULL
total_hours             INT DEFAULT 0
status                  ENUM('active','inactive','completed') DEFAULT 'active'
joined_at               DATETIME DEFAULT CURRENT_TIMESTAMP
created_at              TIMESTAMP
updated_at              TIMESTAMP

INDEXES:
  - UNIQUE(user_id, campaign_id)
  - INDEX(campaign_id)
```

### volunteer_schedules
```
id                      BIGINT PRIMARY KEY AUTO_INCREMENT
volunteer_id            BIGINT FOREIGN KEY → volunteers(id)
campaign_id             BIGINT FOREIGN KEY → campaigns(id)
date                    DATETIME NOT NULL
hours                   DECIMAL(5,2) NOT NULL
description             TEXT NULL
status                  ENUM('scheduled','completed','cancelled') DEFAULT 'scheduled'
created_at              TIMESTAMP
updated_at              TIMESTAMP

INDEXES:
  - INDEX(volunteer_id)
  - INDEX(campaign_id, date)
```

### impact_reports
```
id                      BIGINT PRIMARY KEY AUTO_INCREMENT
campaign_id             BIGINT FOREIGN KEY → campaigns(id)
user_id                 BIGINT FOREIGN KEY → users(id)
title                   VARCHAR(255) NOT NULL
content                 LONGTEXT NOT NULL
metrics                 JSON NULL
image_url               VARCHAR(255) NULL
status                  ENUM('draft','published') DEFAULT 'draft'
views                   INT DEFAULT 0
created_at              TIMESTAMP
updated_at              TIMESTAMP

INDEXES:
  - INDEX(campaign_id)
  - INDEX(status)
```

### certificates
```
id                      BIGINT PRIMARY KEY AUTO_INCREMENT
user_id                 BIGINT FOREIGN KEY → users(id)
campaign_id             BIGINT FOREIGN KEY → campaigns(id) NULL
certificate_number      VARCHAR(255) UNIQUE NOT NULL
type                    ENUM('donation','volunteer') DEFAULT 'donation'
amount_or_hours         DECIMAL(10,2) NULL
file_path               VARCHAR(255) NULL
downloaded              BOOLEAN DEFAULT false
created_at              TIMESTAMP
updated_at              TIMESTAMP

INDEXES:
  - UNIQUE(certificate_number)
  - INDEX(user_id)
```

### audit_logs
```
id                      BIGINT PRIMARY KEY AUTO_INCREMENT
user_id                 BIGINT FOREIGN KEY → users(id) NULL (can be null for system actions)
action                  VARCHAR(50) NOT NULL (CREATE, UPDATE, DELETE, REFUND, etc.)
model                   VARCHAR(100) NOT NULL (model class name)
model_id                BIGINT NULL (ID of affected resource)
changes                 JSON NULL (before/after values)
ip_address              VARCHAR(45) NULL (IPv4 or IPv6)
user_agent              TEXT NULL
description             VARCHAR(500) NULL
created_at              TIMESTAMP

INDEXES:
  - INDEX(user_id, created_at)
  - INDEX(action, model)
  - INDEX(created_at)
```

### password_reset_tokens
```
email                   VARCHAR(255) PRIMARY KEY
token                   VARCHAR(255) NOT NULL
created_at              TIMESTAMP NULL
```

### sessions
```
id                      VARCHAR(255) PRIMARY KEY
user_id                 BIGINT NULLABLE FOREIGN KEY → users(id)
ip_address              VARCHAR(45) NULL
user_agent              TEXT NULL
payload                 LONGTEXT NOT NULL
last_activity           INT NOT NULL
```

### jobs
```
id                      BIGINT PRIMARY KEY AUTO_INCREMENT
queue                   VARCHAR(255) NOT NULL
payload                 LONGTEXT NOT NULL
attempts                TINYINT UNSIGNED NOT NULL DEFAULT 0
reserved_at             BIGINT UNSIGNED NULL
available_at            BIGINT UNSIGNED NOT NULL
created_at              BIGINT UNSIGNED NOT NULL
```

### job_batches
```
id                      VARCHAR(255) PRIMARY KEY
name                    VARCHAR(255) NOT NULL
total_jobs              INT NOT NULL
pending_jobs            INT NOT NULL
failed_jobs             INT NOT NULL
failed_job_ids          LONGTEXT NOT NULL
options                 MEDIUMTEXT NULL
cancelled_at            BIGINT NULL
created_at              BIGINT NOT NULL
finished_at             BIGINT NULL
```

### cache
```
key                     VARCHAR(255) PRIMARY KEY
value                   MEDIUMTEXT NOT NULL
expiration              INT NOT NULL
```

## Relationships Diagram

```
┌─────────┐
│ users   │
└────┬────┘
     │ 1
     │ ├─→ campaigns (user_id)           [creator]
     │ ├─→ donations (user_id)           [donor]
     │ ├─→ subscriptions (user_id)       [subscriber]
     │ ├─→ volunteers (user_id)          [volunteer]
     │ ├─→ certificates (user_id)        [recipient]
     │ ├─→ impact_reports (user_id)      [author]
     │ └─→ audit_logs (user_id)          [actor]
     │ many

┌──────────────┐
│ campaigns    │
└────┬─────────┘
     │ 1
     │ ├─→ donations (campaign_id)        [received]
     │ ├─→ subscriptions (campaign_id)    [recurring]
     │ ├─→ volunteers (campaign_id)       [assigned to]
     │ ├─→ volunteer_schedules (campaign_id)
     │ ├─→ impact_reports (campaign_id)   [reports for]
     │ └─→ certificates (campaign_id)     [generated for]
     │ many

┌──────────────┐
│ volunteers   │
└────┬─────────┘
     │ 1
     └─→ volunteer_schedules (volunteer_id)
         many
```

## Query Patterns

### Get campaign with all related data
```sql
SELECT c.*, u.name as creator_name,
       COUNT(DISTINCT d.id) as total_donors,
       SUM(d.amount) as total_raised,
       COUNT(DISTINCT v.id) as total_volunteers
FROM campaigns c
LEFT JOIN users u ON c.user_id = u.id
LEFT JOIN donations d ON c.id = d.campaign_id AND d.status = 'completed'
LEFT JOIN volunteers v ON c.id = v.campaign_id
WHERE c.id = ?
GROUP BY c.id;
```

### Get user donation history
```sql
SELECT d.*, c.title as campaign_title, c.category
FROM donations d
JOIN campaigns c ON d.campaign_id = c.id
WHERE d.user_id = ?
ORDER BY d.created_at DESC;
```

### Get active subscriptions due for charge
```sql
SELECT s.*, c.title, u.email
FROM subscriptions s
JOIN campaigns c ON s.campaign_id = c.id
JOIN users u ON s.user_id = u.id
WHERE s.status = 'active'
  AND s.next_charge_at <= NOW();
```

### Get audit trail for transaction
```sql
SELECT al.*
FROM audit_logs al
WHERE al.action IN ('CREATE', 'UPDATE')
  AND al.model = 'Donation'
ORDER BY al.created_at DESC
LIMIT 100;
```

## Performance Considerations

### Indexes Created
- **donations**: (user_id, campaign_id) - for user history queries
- **subscriptions**: (status, next_charge_at) - for recurring jobs
- **audit_logs**: (user_id, created_at) - for audit queries
- **volunteers**: (campaign_id) - for campaign volunteer lists

### Denormalization Candidates
- `campaigns.current_amount` - Could be computed, but cached for performance
- `volunteers.total_hours` - Incremented on schedule completion
- `users.is_active` - Soft disable without deletion

### Soft Deletes
- Campaigns use soft deletes to preserve donation history
- Users could use soft deletes for account closure

## Data Integrity

### Foreign Key Constraints
All foreign keys set to CASCADE on delete (or RESTRICT as needed).

### Unique Constraints
- `donations.transaction_id` - Prevent duplicate transaction processing
- `donations.idempotency_key` - Idempotent donation API
- `certificates.certificate_number` - Unique certificate ID
- `volunteers`: (user_id, campaign_id) - One volunteer record per user/campaign

### Check Constraints (recommended)
- `donations.amount > 0`
- `campaigns.goal_amount > 0`
- `subscriptions.amount > 0`
- `volunteer_schedules.hours > 0`
