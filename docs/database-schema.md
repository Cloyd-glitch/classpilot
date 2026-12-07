# ClassPilot Database Schema

All tenant-owned tables carry a non-null `school_id` foreign key referencing `schools.id` and are queried through `SchoolScope`. (Only `users.school_id` is nullable, exclusively for platform `super_admin` accounts.)

## Current Schema (M1)

```mermaid
erDiagram
    schools ||--o{ users : "has members"
    schools ||--o{ invitations : "sends"
    users ||--o{ invitations : "invited_by"

    schools {
        bigint id PK
        string name
        string slug UK
        string timezone
        jsonb settings
        boolean is_active
        timestamp deleted_at
    }

    users {
        bigint id PK
        bigint school_id FK "nullable for super_admin"
        string name
        string email UK
        string role
        boolean is_active
        timestamp deleted_at
    }

    invitations {
        bigint id PK
        bigint school_id FK
        bigint invited_by_user_id FK
        string email
        string role
        string token_hash UK
        timestamp expires_at
        timestamp accepted_at
    }
```

## Planned Extensions

- **M2 (Academic Structure & Students)**: `school_years`, `terms`, `grade_levels`, `sections`, `subjects`, `school_classes`, `students`, `guardians`, `guardian_student`, `enrollments`, `student_imports`, `student_import_rows`.
- **M3+**: `attendance_sessions`, `attendance_records`, `assessment_categories`, `assessments`, `scores`, `audit_logs`, etc.
