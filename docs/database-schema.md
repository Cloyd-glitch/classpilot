# ClassPilot Database Schema

All tenant-owned tables carry a non-null `school_id` foreign key referencing `schools.id` and are queried through `SchoolScope`. (Only `users.school_id` is nullable, exclusively for platform `super_admin` accounts.)

## Current Schema (M1 & M2 Academic Structure)

```mermaid
erDiagram
    schools ||--o{ users : "has members"
    schools ||--o{ invitations : "sends"
    users ||--o{ invitations : "invited_by"
    schools ||--o{ school_years : "owns"
    schools ||--o{ grade_levels : "owns"
    schools ||--o{ subjects : "owns"
    school_years ||--o{ terms : "contains"
    school_years ||--o{ sections : "contains"
    grade_levels ||--o{ sections : "groups"
    users ||--o{ sections : "advises"
    terms ||--o{ school_classes : "schedules"
    sections ||--o{ school_classes : "assigned_to"
    subjects ||--o{ school_classes : "taught_in"
    users ||--o{ school_classes : "teaches"
    schools ||--o{ students : "enrolls"
    sections ||--o{ students : "places"
    users ||--o| students : "optional_account"
    schools ||--o{ guardians : "records"
    users ||--o| guardians : "optional_account"
    students ||--o{ guardian_student : "linked_to"
    guardians ||--o{ guardian_student : "responsible_for"
    school_classes ||--o{ enrollments : "rosters"
    students ||--o{ enrollments : "attends"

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

    school_years {
        bigint id PK
        bigint school_id FK
        string name
        date starts_on
        date ends_on
        boolean is_current
        timestamp deleted_at
    }

    terms {
        bigint id PK
        bigint school_id FK
        bigint school_year_id FK
        string name
        smallint sequence
        date starts_on
        date ends_on
        boolean is_current
        timestamp deleted_at
    }

    grade_levels {
        bigint id PK
        bigint school_id FK
        string name
        string code
        smallint sort_order
        timestamp deleted_at
    }

    sections {
        bigint id PK
        bigint school_id FK
        bigint school_year_id FK
        bigint grade_level_id FK
        bigint adviser_user_id FK
        string name
        smallint capacity
        timestamp deleted_at
    }

    subjects {
        bigint id PK
        bigint school_id FK
        string code
        string name
        boolean is_active
        timestamp deleted_at
    }

    school_classes {
        bigint id PK
        bigint school_id FK
        bigint term_id FK
        bigint section_id FK
        bigint subject_id FK
        bigint teacher_id FK
        string room
        timestamp deleted_at
    }

    students {
        bigint id PK
        bigint school_id FK
        bigint user_id FK "nullable portal link"
        bigint section_id FK "nullable"
        string student_number
        string first_name
        string last_name
        string email "nullable"
        string status
        timestamp deleted_at
    }

    guardians {
        bigint id PK
        bigint school_id FK
        bigint user_id FK "nullable portal link"
        string first_name
        string last_name
        string email "nullable"
        string phone "nullable"
        timestamp deleted_at
    }

    guardian_student {
        bigint id PK
        bigint school_id FK
        bigint guardian_id FK
        bigint student_id FK
        string relationship
        boolean is_primary
    }

    enrollments {
        bigint id PK
        bigint school_id FK
        bigint school_class_id FK
        bigint student_id FK
        string status
        timestamp enrolled_at
        timestamp dropped_at
        timestamp deleted_at
    }
```

## Planned Extensions

- **M2 CSV Import (Section 5)**: `student_imports`, `student_import_rows`.
- **M3+**: `attendance_sessions`, `attendance_records`, `assessment_categories`, `assessments`, `scores`, `audit_logs`, etc.
