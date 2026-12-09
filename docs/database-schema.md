# ClassPilot Database Schema

All tenant-owned tables carry a non-null `school_id` foreign key referencing `schools.id` and are queried through `SchoolScope`. (Only `users.school_id` is nullable, exclusively for platform `super_admin` accounts.)

## Current Schema (M1–M8)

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
    schools ||--o{ student_imports : "tracks"
    users ||--o{ student_imports : "uploaded_by"
    student_imports ||--o{ student_import_rows : "parses"
    schools ||--o{ audit_logs : "records"
    users ||--o{ audit_logs : "acted_by"
    school_classes ||--o{ attendance_sessions : "takes_attendance"
    attendance_sessions ||--o{ attendance_records : "logs"
    students ||--o{ attendance_records : "marked_in"
    school_classes ||--o{ assessment_categories : "organizes"
    school_classes ||--o{ assessments : "schedules"
    assessment_categories ||--o{ assessments : "groups"
    assessments ||--o{ assessment_scores : "records"
    students ||--o{ assessment_scores : "earns"
    schools ||--o{ term_grade_formulas : "configures"
    school_classes ||--o| term_grade_formulas : "optional_override"
    schools ||--o{ school_events : "schedules"
    school_events ||--o{ event_reminder_dispatches : "reminds"
    schools ||--o{ announcements : "broadcasts"
    schools ||--o{ report_exports : "generates"
    users ||--o{ report_exports : "requested_by"
    schools ||--o{ subscriptions : "billed via"
    subscriptions ||--o{ subscription_items : "contains"
    school_classes ||--o{ quizzes : "generates"
    quizzes ||--o{ quiz_questions : "contains"
    users ||--o{ quizzes : "created_by"

    schools {
        bigint id PK
        string name
        string slug UK
        string timezone
        jsonb settings
        boolean is_active
        string stripe_id "nullable, billing customer"
        string pm_type "nullable"
        string pm_last_four "nullable"
        timestamp trial_ends_at "nullable"
        timestamp deleted_at
    }

    subscriptions {
        bigint id PK
        bigint school_id FK
        string type "default"
        string stripe_id UK
        string stripe_status
        string stripe_price "nullable"
        int quantity "nullable"
        timestamp trial_ends_at "nullable"
        timestamp ends_at "nullable"
    }

    subscription_items {
        bigint id PK
        bigint subscription_id FK
        string stripe_id UK
        string stripe_product
        string stripe_price
        string meter_id "nullable"
        int quantity "nullable"
        string meter_event_name "nullable"
    }

    quizzes {
        bigint id PK
        bigint school_id FK
        bigint school_class_id FK
        bigint created_by_user_id FK
        string title
        text topic "nullable"
        json question_types
        string status
        int question_count
        string model "nullable"
        text error_message "nullable"
    }

    quiz_questions {
        bigint id PK
        bigint school_id FK
        bigint quiz_id FK
        string type
        text prompt
        json options "nullable"
        text correct_answer "nullable"
        text explanation "nullable"
        int points
        int sort_order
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

    student_imports {
        bigint id PK
        bigint school_id FK
        bigint uploaded_by_user_id FK
        string original_filename
        string storage_path
        string status
        int total_rows
        int valid_rows
        int error_rows
        int imported_rows
        timestamp completed_at
    }

    student_import_rows {
        bigint id PK
        bigint school_id FK
        bigint student_import_id FK
        int row_number
        jsonb raw_data
        jsonb normalized_data
        jsonb errors
        boolean is_valid
        string status
    }

    audit_logs {
        bigint id PK
        bigint school_id FK
        bigint actor_user_id FK "nullable"
        string event
        string auditable_type
        bigint auditable_id
        jsonb old_values
        jsonb new_values
        timestamp created_at
    }

    attendance_sessions {
        bigint id PK
        bigint school_id FK
        bigint school_class_id FK
        bigint recorded_by_user_id FK
        date recorded_date
        timestamp deleted_at
    }

    attendance_records {
        bigint id PK
        bigint school_id FK
        bigint attendance_session_id FK
        bigint school_class_id FK
        bigint student_id FK
        string status
        string remarks
        timestamp notified_at
        timestamp deleted_at
    }

    term_grade_formulas {
        bigint id PK
        bigint school_id FK
        bigint school_class_id FK "nullable override"
        string name
        string computation_mode
        string missing_score_policy
        smallint round_precision
        jsonb letter_scale
        boolean is_active
        timestamp deleted_at
    }

    assessment_categories {
        bigint id PK
        bigint school_id FK
        bigint school_class_id FK
        string name
        decimal weight
        smallint drop_lowest
        smallint sort_order
        timestamp deleted_at
    }

    assessments {
        bigint id PK
        bigint school_id FK
        bigint school_class_id FK
        bigint assessment_category_id FK
        string title
        decimal max_points
        date due_date
        boolean is_published
        timestamp deleted_at
    }

    assessment_scores {
        bigint id PK
        bigint school_id FK
        bigint assessment_id FK
        bigint student_id FK
        decimal points_earned
        boolean is_excused
        string remarks
        timestamp graded_at
        timestamp deleted_at
    }

    school_events {
        bigint id PK
        bigint school_id FK
        bigint created_by_user_id FK
        bigint section_id FK "nullable"
        bigint school_class_id FK "nullable"
        string title
        string category
        timestamp starts_at
        timestamp ends_at
        string recurrence_frequency
        smallint recurrence_interval
        date recurrence_until
        smallint recurrence_count
        boolean send_reminder_email
        smallint reminder_minutes_before
        timestamp deleted_at
    }

    event_reminder_dispatches {
        bigint id PK
        bigint school_id FK
        bigint school_event_id FK
        date occurrence_date
        timestamp sent_at
        int recipients_count
    }

    announcements {
        bigint id PK
        bigint school_id FK
        bigint author_user_id FK
        bigint section_id FK "nullable"
        bigint school_class_id FK "nullable"
        string title
        text body
        string audience
        boolean is_pinned
        timestamp published_at
        timestamp email_dispatched_at
        int email_recipients_count
        timestamp deleted_at
    }

    report_exports {
        bigint id PK
        bigint school_id FK
        bigint requested_by_user_id FK
        string type "report_card | attendance_summary"
        string status "pending | processing | completed | failed"
        string title
        bigint term_id FK "nullable"
        bigint section_id FK "nullable"
        bigint school_class_id FK "nullable"
        bigint student_id FK "nullable"
        date date_from "nullable"
        date date_to "nullable"
        string disk
        string storage_path "nullable, private disk"
        string filename "nullable"
        bigint file_size "nullable"
        text error_message "nullable"
        timestamp completed_at "nullable"
    }
```

## Planned Extensions

- **M9–M10**: Essay review signals, launch hardening.
