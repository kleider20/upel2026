# 08 - Esquema de BD, modelos, seeders y factories

> Generado por auditoría de código real el 2026-12-06. Fuente: `php artisan db:table --json` (54 tablas), `app/Models`, `database/seeders`, `database/factories`.

## 1. Tablas (columnas, Índices, FKs)

### `academic_periods`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `name` | `varchar` | `NULL` | varchar |
| `starts_at` | `date` | `NULL` | date |
| `ends_at` | `date` | `NULL` | date |
| `is_active` | `tinyint(1)` | `'0'` | tinyint |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `academic_periods_name_unique` | `name` | unique |
| `primary` | `id` | primary |

### `admission_document_revisions`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `admission_id` | `integer` | `NULL` | integer |
| `type` | `varchar` | `NULL` | varchar |
| `status` | `varchar` | `'pendiente'` | varchar |
| `original_name` | `varchar` | `NULL` | varchar |
| `path` | `varchar` | `NULL` | varchar |
| `mime_type` | `varchar` | `NULL` |  |
| `size` | `integer` | `'0'` | integer |
| `notes` | `text` | `NULL` |  |
| `reviewed_by` | `integer` | `NULL` |  |
| `reviewed_at` | `datetime` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |
| `deleted_at` | `datetime` | `NULL` |  |
| `trash_original_path` | `varchar` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `admission_document_revisions_admission_id_type_status_index` | `admission_id`, `type`, `status` | compound |
| `admission_document_revisions_status_index` | `status` |  |
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `reviewed_by` | `users` | `id` | no action | set null |
| `(auto)` | `admission_id` | `admissions` | `id` | no action | cascade |

### `admission_documents`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `admission_id` | `integer` | `NULL` | integer |
| `type` | `varchar` | `NULL` | varchar |
| `status` | `varchar` | `'pendiente'` | varchar |
| `original_name` | `varchar` | `NULL` | varchar |
| `path` | `varchar` | `NULL` | varchar |
| `mime_type` | `varchar` | `NULL` |  |
| `size` | `integer` | `'0'` | integer |
| `notes` | `text` | `NULL` |  |
| `reviewed_by` | `integer` | `NULL` |  |
| `reviewed_at` | `datetime` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |
| `review_requested_at` | `datetime` | `NULL` |  |
| `deleted_at` | `datetime` | `NULL` |  |
| `trash_original_path` | `varchar` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `admission_documents_admission_id_type_unique` | `admission_id`, `type` | compound, unique |
| `admission_documents_review_requested_at_index` | `review_requested_at` |  |
| `admission_documents_status_index` | `status` |  |
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `reviewed_by` | `users` | `id` | no action | set null |
| `(auto)` | `admission_id` | `admissions` | `id` | no action | cascade |

### `admission_status_histories`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `admission_id` | `integer` | `NULL` | integer |
| `from_status` | `varchar` | `NULL` |  |
| `to_status` | `varchar` | `NULL` | varchar |
| `note` | `text` | `NULL` |  |
| `changed_by` | `integer` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `admission_status_histories_admission_id_created_at_index` | `admission_id`, `created_at` | compound |
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `changed_by` | `users` | `id` | no action | set null |
| `(auto)` | `admission_id` | `admissions` | `id` | no action | cascade |

### `admission_window_settings`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `opens_on` | `date` | `NULL` | date |
| `closes_on` | `date` | `NULL` | date |
| `mode` | `varchar` | `'automatic'` | varchar |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `primary` | `id` | primary |

### `admissions`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `code` | `varchar` | `NULL` | varchar |
| `period_year` | `integer` | `NULL` | integer |
| `first_name` | `varchar` | `NULL` | varchar |
| `last_name` | `varchar` | `NULL` | varchar |
| `nationality` | `varchar` | `'V'` | varchar |
| `id_number` | `varchar` | `NULL` | varchar |
| `birth_date` | `date` | `NULL` | date |
| `gender` | `varchar` | `NULL` |  |
| `email` | `varchar` | `NULL` | varchar |
| `phone` | `varchar` | `NULL` | varchar |
| `address` | `text` | `NULL` |  |
| `career_id` | `integer` | `NULL` |  |
| `modality` | `varchar` | `'mixta'` | varchar |
| `shift` | `varchar` | `NULL` |  |
| `high_school` | `varchar` | `NULL` | varchar |
| `high_school_year` | `integer` | `NULL` | integer |
| `high_school_average` | `numeric` | `NULL` | numeric |
| `status` | `varchar` | `'recibida'` | varchar |
| `review_notes` | `text` | `NULL` |  |
| `reviewed_by` | `integer` | `NULL` |  |
| `reviewed_at` | `datetime` | `NULL` |  |
| `converted_user_id` | `integer` | `NULL` |  |
| `converted_at` | `datetime` | `NULL` |  |
| `submitted_at` | `datetime` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |
| `schedule` | `varchar` | `NULL` |  |
| `marital_status` | `varchar` | `NULL` |  |
| `campus_id` | `integer` | `NULL` |  |
| `deleted_at` | `datetime` | `NULL` |  |
| `trash_original_folder` | `varchar` | `NULL` |  |
| `trash_folder` | `varchar` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `admissions_code_unique` | `code` | unique |
| `admissions_id_number_period_year_unique` | `id_number`, `period_year` | compound, unique |
| `admissions_period_year_index` | `period_year` |  |
| `admissions_status_created_at_index` | `status`, `created_at` | compound |
| `admissions_status_index` | `status` |  |
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `campus_id` | `campuses` | `id` | no action | set null |
| `(auto)` | `career_id` | `careers` | `id` | no action | set null |
| `(auto)` | `reviewed_by` | `users` | `id` | no action | set null |
| `(auto)` | `converted_user_id` | `users` | `id` | no action | set null |

### `banner_slides`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `tag` | `varchar` | `NULL` | varchar |
| `title_start` | `varchar` | `NULL` | varchar |
| `title_highlight` | `varchar` | `NULL` | varchar |
| `title_end` | `varchar` | `NULL` |  |
| `description` | `text` | `NULL` | text |
| `visual` | `varchar` | `'institucional'` | varchar |
| `primary_label` | `varchar` | `NULL` |  |
| `primary_url` | `varchar` | `NULL` |  |
| `secondary_label` | `varchar` | `NULL` |  |
| `secondary_url` | `varchar` | `NULL` |  |
| `sort_order` | `integer` | `'0'` | integer |
| `is_active` | `tinyint(1)` | `'1'` | tinyint |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |
| `image_path` | `varchar` | `NULL` |  |
| `countdown_at` | `varchar` | `NULL` |  |
| `countdown_label` | `varchar` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `primary` | `id` | primary |

### `cache`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `key` | `varchar` | `NULL` | varchar |
| `value` | `text` | `NULL` | text |
| `expiration` | `integer` | `NULL` | integer |

### `cache_locks`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `key` | `varchar` | `NULL` | varchar |
| `owner` | `varchar` | `NULL` | varchar |
| `expiration` | `integer` | `NULL` | integer |

### `campus_move_operations`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `varchar` | `NULL` | varchar |
| `type` | `varchar` | `NULL` | varchar |
| `admission_id` | `integer` | `NULL` |  |
| `user_id` | `integer` | `NULL` |  |
| `actor_id` | `integer` | `NULL` |  |
| `old_campus_id` | `integer` | `NULL` |  |
| `new_campus_id` | `integer` | `NULL` | integer |
| `snapshot` | `text` | `NULL` | text |
| `post_snapshot` | `text` | `NULL` |  |
| `status` | `varchar` | `'applied'` | varchar |
| `forced` | `tinyint(1)` | `'0'` | tinyint |
| `rolled_back_at` | `datetime` | `NULL` |  |
| `rolled_back_by` | `integer` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `rolled_back_by` | `users` | `id` | no action | set null |
| `(auto)` | `actor_id` | `users` | `id` | no action | set null |
| `(auto)` | `user_id` | `users` | `id` | no action | set null |
| `(auto)` | `admission_id` | `admissions` | `id` | no action | set null |

### `campus_transfers`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `user_id` | `integer` | `NULL` | integer |
| `source_campus_id` | `integer` | `NULL` |  |
| `destination_campus_id` | `integer` | `NULL` |  |
| `type` | `varchar` | `'estudiante'` | varchar |
| `reason` | `text` | `NULL` |  |
| `closed_at` | `datetime` | `NULL` |  |
| `archived_at` | `datetime` | `NULL` |  |
| `received_at` | `datetime` | `NULL` |  |
| `read_at` | `datetime` | `NULL` |  |
| `forced` | `tinyint(1)` | `'0'` | tinyint |
| `actor_id` | `integer` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `campus_transfers_user_id_created_at_index` | `user_id`, `created_at` | compound |
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `actor_id` | `users` | `id` | no action | set null |
| `(auto)` | `destination_campus_id` | `campuses` | `id` | no action | set null |
| `(auto)` | `source_campus_id` | `campuses` | `id` | no action | set null |
| `(auto)` | `user_id` | `users` | `id` | no action | cascade |

### `campuses`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `state_id` | `integer` | `NULL` |  |
| `municipality_id` | `integer` | `NULL` |  |
| `parish_id` | `integer` | `NULL` |  |
| `code` | `varchar` | `NULL` | varchar |
| `name` | `varchar` | `NULL` | varchar |
| `full_name` | `varchar` | `NULL` | varchar |
| `slug` | `varchar` | `NULL` | varchar |
| `phone` | `varchar` | `NULL` |  |
| `contact_email` | `varchar` | `NULL` |  |
| `address` | `text` | `NULL` |  |
| `schedule` | `varchar` | `NULL` |  |
| `is_active` | `tinyint(1)` | `'1'` | tinyint |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `campuses_code_unique` | `code` | unique |
| `campuses_slug_unique` | `slug` | unique |
| `campuses_state_id_is_active_index` | `state_id`, `is_active` | compound |
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `parish_id` | `parishes` | `id` | no action | set null |
| `(auto)` | `municipality_id` | `municipalities` | `id` | no action | set null |
| `(auto)` | `state_id` | `states` | `id` | no action | set null |

### `career_offerings`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `career_id` | `integer` | `NULL` | integer |
| `modality` | `varchar` | `'presencial'` | varchar |
| `schedule` | `varchar` | `'lunes_viernes'` | varchar |
| `shift` | `varchar` | `'diurno'` | varchar |
| `is_active` | `tinyint(1)` | `'1'` | tinyint |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |
| `campus_id` | `integer` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `career_offerings_career_id_modality_schedule_shift_unique` | `career_id`, `modality`, `schedule`, `shift` | compound, unique |
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `campus_id` | `campuses` | `id` | no action | set null |
| `(auto)` | `career_id` | `careers` | `id` | no action | cascade |

### `careers`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `name` | `varchar` | `NULL` | varchar |
| `code` | `varchar` | `NULL` | varchar |
| `description` | `text` | `NULL` |  |
| `modality` | `varchar` | `'mixta'` | varchar |
| `duration_periods` | `integer` | `'8'` | integer |
| `is_active` | `tinyint(1)` | `'1'` | tinyint |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |
| `degree` | `varchar` | `'Licenciatura'` | varchar |
| `icon` | `varchar` | `NULL` |  |
| `image_path` | `varchar` | `NULL` |  |
| `program_type` | `varchar` | `'pregrado'` | varchar |
| `campus_id` | `integer` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `careers_code_unique` | `code` | unique |
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `campus_id` | `campuses` | `id` | no action | set null |

### `classrooms`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `code` | `varchar` | `NULL` | varchar |
| `name` | `varchar` | `NULL` | varchar |
| `capacity` | `integer` | `NULL` |  |
| `is_active` | `tinyint(1)` | `'1'` | tinyint |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |
| `campus_id` | `integer` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `classrooms_code_unique` | `code` | unique |
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `campus_id` | `campuses` | `id` | no action | set null |

### `courses`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `name` | `varchar` | `NULL` | varchar |
| `description` | `text` | `NULL` | text |
| `modality` | `varchar` | `'online'` | varchar |
| `duration_weeks` | `integer` | `'1'` | integer |
| `workload_hours` | `integer` | `'1'` | integer |
| `price` | `varchar` | `'Certificado'` | varchar |
| `icon` | `varchar` | `'monitor'` | varchar |
| `is_active` | `tinyint(1)` | `'1'` | tinyint |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |
| `audience` | `varchar` | `'publico'` | varchar |
| `color` | `varchar` | `'upel'` | varchar |
| `image_path` | `varchar` | `NULL` |  |
| `campus_id` | `integer` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `campus_id` | `campuses` | `id` | no action | set null |

### `database_connections`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `name` | `varchar` | `NULL` | varchar |
| `display_name` | `varchar` | `NULL` | varchar |
| `database_path` | `varchar` | `NULL` | varchar |
| `status` | `varchar` | `'active'` | varchar |
| `is_active` | `tinyint(1)` | `'0'` | tinyint |
| `auto_fallback` | `tinyint(1)` | `'1'` | tinyint |
| `priority` | `integer` | `'0'` | integer |
| `last_health_check` | `datetime` | `NULL` |  |
| `is_healthy` | `tinyint(1)` | `'1'` | tinyint |
| `health_error` | `text` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `database_connections_name_unique` | `name` | unique |
| `primary` | `id` | primary |

### `enrollment_window_settings`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `opens_on` | `date` | `NULL` | date |
| `closes_on` | `date` | `NULL` | date |
| `mode` | `varchar` | `'automatic'` | varchar |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `primary` | `id` | primary |

### `enrollments`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `student_id` | `integer` | `NULL` | integer |
| `subject_id` | `integer` | `NULL` | integer |
| `academic_period_id` | `integer` | `NULL` | integer |
| `professor_id` | `integer` | `NULL` |  |
| `status` | `varchar` | `'cursando'` | varchar |
| `final_grade` | `numeric` | `NULL` |  |
| `grade_updated_at` | `datetime` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |
| `campus_id` | `integer` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `enrollments_student_id_subject_id_academic_period_id_unique` | `student_id`, `subject_id`, `academic_period_id` | compound, unique |
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `campus_id` | `campuses` | `id` | no action | set null |
| `(auto)` | `student_id` | `users` | `id` | no action | cascade |
| `(auto)` | `subject_id` | `subjects` | `id` | no action | cascade |
| `(auto)` | `academic_period_id` | `academic_periods` | `id` | no action | cascade |
| `(auto)` | `professor_id` | `users` | `id` | no action | set null |

### `evaluation_plan_items`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `evaluation_plan_id` | `integer` | `NULL` | integer |
| `position` | `integer` | `'1'` | integer |
| `title` | `varchar` | `NULL` | varchar |
| `content` | `text` | `NULL` |  |
| `weight` | `integer` | `'1'` | integer |
| `scheduled_on` | `date` | `NULL` | date |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `evaluation_plan_items_evaluation_plan_id_position_unique` | `evaluation_plan_id`, `position` | compound, unique |
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `evaluation_plan_id` | `evaluation_plans` | `id` | no action | cascade |

### `evaluation_plan_scores`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `evaluation_plan_item_id` | `integer` | `NULL` | integer |
| `enrollment_id` | `integer` | `NULL` | integer |
| `score` | `numeric` | `NULL` | numeric |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `evaluation_plan_scores_unique` | `evaluation_plan_item_id`, `enrollment_id` | compound, unique |
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `enrollment_id` | `enrollments` | `id` | no action | cascade |
| `(auto)` | `evaluation_plan_item_id` | `evaluation_plan_items` | `id` | no action | cascade |

### `evaluation_plans`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `professor_id` | `integer` | `NULL` | integer |
| `schedule_id` | `integer` | `NULL` | integer |
| `subject_id` | `integer` | `NULL` | integer |
| `academic_period_id` | `integer` | `NULL` | integer |
| `modality` | `varchar` | `'presencial'` | varchar |
| `starts_on` | `date` | `NULL` |  |
| `ends_on` | `date` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |
| `campus_id` | `integer` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `evaluation_plans_unique` | `professor_id`, `schedule_id`, `subject_id`, `academic_period_id` | compound, unique |
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `campus_id` | `campuses` | `id` | no action | set null |
| `(auto)` | `professor_id` | `users` | `id` | no action | cascade |
| `(auto)` | `schedule_id` | `schedules` | `id` | no action | cascade |
| `(auto)` | `subject_id` | `subjects` | `id` | no action | cascade |
| `(auto)` | `academic_period_id` | `academic_periods` | `id` | no action | cascade |

### `failed_jobs`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `uuid` | `varchar` | `NULL` | varchar |
| `connection` | `varchar` | `NULL` | varchar |
| `queue` | `varchar` | `NULL` | varchar |
| `payload` | `text` | `NULL` | text |
| `exception` | `text` | `NULL` | text |
| `failed_at` | `datetime` | `CURRENT_TIMESTAMP` | datetime |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `failed_jobs_connection_queue_failed_at_index` | `connection`, `queue`, `failed_at` | compound |
| `failed_jobs_uuid_unique` | `uuid` | unique |
| `primary` | `id` | primary |

### `high_schools`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `name` | `varchar` | `NULL` | varchar |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `high_schools_name_unique` | `name` | unique |
| `primary` | `id` | primary |

### `job_batches`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `varchar` | `NULL` | varchar |
| `name` | `varchar` | `NULL` | varchar |
| `total_jobs` | `integer` | `NULL` | integer |
| `pending_jobs` | `integer` | `NULL` | integer |
| `failed_jobs` | `integer` | `NULL` | integer |
| `failed_job_ids` | `text` | `NULL` | text |
| `options` | `text` | `NULL` |  |
| `cancelled_at` | `integer` | `NULL` |  |
| `created_at` | `integer` | `NULL` | integer |
| `finished_at` | `integer` | `NULL` |  |

### `jobs`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `queue` | `varchar` | `NULL` | varchar |
| `payload` | `text` | `NULL` | text |
| `attempts` | `integer` | `NULL` | integer |
| `reserved_at` | `integer` | `NULL` |  |
| `available_at` | `integer` | `NULL` | integer |
| `created_at` | `integer` | `NULL` | integer |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `jobs_queue_index` | `queue` |  |
| `primary` | `id` | primary |

### `migrations`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `migration` | `varchar` | `NULL` | varchar |
| `batch` | `integer` | `NULL` | integer |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `primary` | `id` | primary |

### `model_has_permissions`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `permission_id` | `integer` | `NULL` | integer |
| `model_type` | `varchar` | `NULL` | varchar |
| `model_id` | `integer` | `NULL` | integer |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `permission_id` | `permissions` | `id` | no action | cascade |

### `model_has_roles`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `role_id` | `integer` | `NULL` | integer |
| `model_type` | `varchar` | `NULL` | varchar |
| `model_id` | `integer` | `NULL` | integer |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `role_id` | `roles` | `id` | no action | cascade |

### `municipalities`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `state_id` | `integer` | `NULL` | integer |
| `code` | `varchar` | `NULL` |  |
| `name` | `varchar` | `NULL` | varchar |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `municipalities_code_unique` | `code` | unique |
| `municipalities_state_id_name_index` | `state_id`, `name` | compound |
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `state_id` | `states` | `id` | no action | cascade |

### `news_post_images`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `news_post_id` | `integer` | `NULL` | integer |
| `path` | `varchar` | `NULL` | varchar |
| `original_name` | `varchar` | `NULL` | varchar |
| `size_kb` | `integer` | `NULL` | integer |
| `is_cover` | `tinyint(1)` | `'0'` | tinyint |
| `sort_order` | `integer` | `'0'` | integer |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `news_post_images_news_post_id_sort_order_index` | `news_post_id`, `sort_order` | compound |
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `news_post_id` | `news_posts` | `id` | no action | cascade |

### `news_posts`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `category` | `varchar` | `NULL` | varchar |
| `date` | `date` | `NULL` | date |
| `title` | `varchar` | `NULL` | varchar |
| `excerpt` | `text` | `NULL` | text |
| `icon` | `varchar` | `'laptop'` | varchar |
| `link_url` | `varchar` | `NULL` |  |
| `sort_order` | `integer` | `'0'` | integer |
| `is_active` | `tinyint(1)` | `'1'` | tinyint |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |
| `slug` | `varchar` | `NULL` |  |
| `body` | `text` | `NULL` |  |
| `visibility` | `varchar` | `'public'` | varchar |
| `campus_id` | `integer` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `news_posts_date_index` | `date` |  |
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `campus_id` | `campuses` | `id` | no action | set null |

### `newsletter_subscribers`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `email` | `varchar` | `NULL` | varchar |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `newsletter_subscribers_email_unique` | `email` | unique |
| `primary` | `id` | primary |

### `notifications`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `varchar` | `NULL` | varchar |
| `type` | `varchar` | `NULL` | varchar |
| `notifiable_type` | `varchar` | `NULL` | varchar |
| `notifiable_id` | `integer` | `NULL` | integer |
| `data` | `text` | `NULL` | text |
| `read_at` | `datetime` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

### `parishes`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `municipality_id` | `integer` | `NULL` | integer |
| `code` | `varchar` | `NULL` |  |
| `name` | `varchar` | `NULL` | varchar |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `parishes_code_unique` | `code` | unique |
| `parishes_municipality_id_name_index` | `municipality_id`, `name` | compound |
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `municipality_id` | `municipalities` | `id` | no action | cascade |

### `passkeys`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `user_id` | `integer` | `NULL` | integer |
| `name` | `varchar` | `NULL` | varchar |
| `credential_id` | `varchar` | `NULL` | varchar |
| `credential` | `text` | `NULL` | text |
| `last_used_at` | `datetime` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `passkeys_credential_id_unique` | `credential_id` | unique |
| `passkeys_user_id_index` | `user_id` |  |
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `user_id` | `users` | `id` | no action | cascade |

### `password_reset_tokens`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `email` | `varchar` | `NULL` | varchar |
| `token` | `varchar` | `NULL` | varchar |
| `created_at` | `datetime` | `NULL` |  |

### `payments`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `student_id` | `integer` | `NULL` | integer |
| `concept` | `varchar` | `NULL` | varchar |
| `amount` | `numeric` | `NULL` | numeric |
| `status` | `varchar` | `'pendiente'` | varchar |
| `due_date` | `date` | `NULL` | date |
| `paid_at` | `date` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |
| `campus_id` | `integer` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `campus_id` | `campuses` | `id` | no action | set null |
| `(auto)` | `student_id` | `users` | `id` | no action | cascade |

### `permissions`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `name` | `varchar` | `NULL` | varchar |
| `guard_name` | `varchar` | `NULL` | varchar |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `permissions_name_guard_name_unique` | `name`, `guard_name` | compound, unique |
| `primary` | `id` | primary |

### `professor_profiles`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `user_id` | `integer` | `NULL` | integer |
| `employee_code` | `varchar` | `NULL` | varchar |
| `department` | `varchar` | `NULL` |  |
| `academic_title` | `varchar` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |
| `identity_document` | `varchar` | `NULL` |  |
| `position` | `varchar` | `NULL` |  |
| `bio` | `text` | `NULL` |  |
| `photo_path` | `varchar` | `NULL` |  |
| `campus_id` | `integer` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `primary` | `id` | primary |
| `professor_profiles_employee_code_unique` | `employee_code` | unique |
| `professor_profiles_user_id_unique` | `user_id` | unique |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `campus_id` | `campuses` | `id` | no action | set null |
| `(auto)` | `user_id` | `users` | `id` | no action | cascade |

### `professor_subjects`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `professor_id` | `integer` | `NULL` | integer |
| `subject_id` | `integer` | `NULL` | integer |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `primary` | `id` | primary |
| `professor_subjects_professor_id_subject_id_unique` | `professor_id`, `subject_id` | compound, unique |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `subject_id` | `subjects` | `id` | no action | cascade |
| `(auto)` | `professor_id` | `users` | `id` | no action | cascade |

### `programs`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `name` | `varchar` | `NULL` | varchar |
| `type` | `varchar` | `NULL` | varchar |
| `description` | `text` | `NULL` |  |
| `duration` | `varchar` | `NULL` |  |
| `modality` | `varchar` | `'online'` | varchar |
| `is_active` | `tinyint(1)` | `'1'` | tinyint |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |
| `campus_id` | `integer` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `primary` | `id` | primary |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `campus_id` | `campuses` | `id` | no action | set null |

### `role_has_permissions`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `permission_id` | `integer` | `NULL` | integer |
| `role_id` | `integer` | `NULL` | integer |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `role_id` | `roles` | `id` | no action | cascade |
| `(auto)` | `permission_id` | `permissions` | `id` | no action | cascade |

### `roles`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `name` | `varchar` | `NULL` | varchar |
| `guard_name` | `varchar` | `NULL` | varchar |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `primary` | `id` | primary |
| `roles_name_guard_name_unique` | `name`, `guard_name` | compound, unique |

### `schedule_subjects`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `schedule_id` | `integer` | `NULL` | integer |
| `subject_id` | `integer` | `NULL` | integer |
| `professor_id` | `integer` | `NULL` |  |
| `teacher_name` | `varchar` | `NULL` |  |
| `position` | `integer` | `NULL` | integer |
| `dates` | `text` | `NULL` |  |
| `starts_at` | `time` | `NULL` |  |
| `ends_at` | `time` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |
| `date_times` | `text` | `NULL` |  |
| `classroom_id` | `integer` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `primary` | `id` | primary |
| `schedule_subjects_schedule_id_position_unique` | `schedule_id`, `position` | compound, unique |
| `schedule_subjects_schedule_id_subject_id_unique` | `schedule_id`, `subject_id` | compound, unique |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `classroom_id` | `classrooms` | `id` | no action | set null |
| `(auto)` | `professor_id` | `users` | `id` | no action | set null |
| `(auto)` | `subject_id` | `subjects` | `id` | no action | cascade |
| `(auto)` | `schedule_id` | `schedules` | `id` | no action | cascade |

### `schedules`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `career_id` | `integer` | `NULL` | integer |
| `period` | `integer` | `NULL` | integer |
| `cohort` | `varchar` | `NULL` | varchar |
| `starts_on` | `date` | `NULL` |  |
| `ends_on` | `date` | `NULL` |  |
| `study_schedule` | `varchar` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |
| `modality` | `varchar` | `NULL` |  |
| `campus_id` | `integer` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `primary` | `id` | primary |
| `schedules_career_id_period_cohort_study_schedule_modality_unique` | `career_id`, `period`, `cohort`, `study_schedule`, `modality` | compound, unique |
| `schedules_career_id_period_index` | `career_id`, `period` | compound |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `campus_id` | `campuses` | `id` | no action | set null |
| `(auto)` | `career_id` | `careers` | `id` | no action | cascade |

### `sessions`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `varchar` | `NULL` | varchar |
| `user_id` | `integer` | `NULL` |  |
| `ip_address` | `varchar` | `NULL` |  |
| `user_agent` | `text` | `NULL` |  |
| `payload` | `text` | `NULL` | text |
| `last_activity` | `integer` | `NULL` | integer |

### `states`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `name` | `varchar` | `NULL` | varchar |
| `code` | `varchar` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |
| `principal_campus_id` | `integer` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `primary` | `id` | primary |
| `states_code_unique` | `code` | unique |
| `states_name_unique` | `name` | unique |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `principal_campus_id` | `campuses` | `id` | no action | set null |

### `student_profiles`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `user_id` | `integer` | `NULL` | integer |
| `career_id` | `integer` | `NULL` |  |
| `student_code` | `varchar` | `NULL` | varchar |
| `current_period` | `integer` | `'1'` | integer |
| `status` | `varchar` | `'activo'` | varchar |
| `admission_year` | `integer` | `NULL` |  |
| `graduation_year` | `integer` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |
| `phone` | `varchar` | `NULL` |  |
| `personal_email` | `varchar` | `NULL` |  |
| `address` | `varchar` | `NULL` |  |
| `birth_date` | `date` | `NULL` |  |
| `birth_place` | `varchar` | `NULL` |  |
| `emergency_contact` | `varchar` | `NULL` |  |
| `shift` | `varchar` | `NULL` |  |
| `advisor` | `varchar` | `NULL` |  |
| `identity_document` | `varchar` | `NULL` |  |
| `cohort` | `varchar` | `NULL` |  |
| `avatar_path` | `varchar` | `NULL` |  |
| `campus_id` | `integer` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `primary` | `id` | primary |
| `student_profiles_identity_document_index` | `identity_document` |  |
| `student_profiles_student_code_unique` | `student_code` | unique |
| `student_profiles_user_id_unique` | `user_id` | unique |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `campus_id` | `campuses` | `id` | no action | set null |
| `(auto)` | `user_id` | `users` | `id` | no action | cascade |
| `(auto)` | `career_id` | `careers` | `id` | no action | set null |

### `student_suspensions`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `user_id` | `integer` | `NULL` | integer |
| `campus_id` | `integer` | `NULL` |  |
| `subject_ids` | `text` | `NULL` | text |
| `resolution` | `varchar` | `'pendiente'` | varchar |
| `ends_at` | `datetime` | `NULL` |  |
| `resolved_at` | `datetime` | `NULL` |  |
| `resolved_by` | `integer` | `NULL` |  |
| `notes` | `text` | `NULL` |  |
| `notified_at` | `datetime` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `primary` | `id` | primary |
| `student_suspensions_resolution_index` | `resolution` |  |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `resolved_by` | `users` | `id` | no action | set null |
| `(auto)` | `campus_id` | `campuses` | `id` | no action | set null |
| `(auto)` | `user_id` | `users` | `id` | no action | cascade |

### `procedure_requests`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `tracking_code` | `varchar` | `NULL` | unique |
| `student_id` | `integer` | `NULL` |  |
| `user_id` | `integer` | `NULL` |  |
| `campus_id` | `integer` | `NULL` |  |
| `career_id` | `integer` | `NULL` |  |
| `type` | `varchar` | `NULL` |  |
| `reason` | `text` | `NULL` | text |
| `status` | `varchar` | `'pendiente'` |  |
| `student_attachment_path` | `varchar` | `NULL` |  |
| `response_document_path` | `varchar` | `NULL` |  |
| `admin_notes` | `text` | `NULL` | text |
| `reviewed_by` | `integer` | `NULL` |  |
| `reviewed_at` | `datetime` | `NULL` |  |
| `completed_at` | `datetime` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `primary` | `id` | primary |
| `procedure_requests_tracking_code_unique` | `tracking_code` | unique |
| `procedure_requests_type_index` | `type` |  |
| `procedure_requests_status_index` | `status` |  |
| `procedure_requests_campus_id_index` | `campus_id` |  |
| `procedure_requests_campus_id_status_index` | `campus_id`, `status` |  |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `student_id` | `users` | `id` | no action | cascade |
| `(auto)` | `user_id` | `users` | `id` | no action | cascade |
| `(auto)` | `campus_id` | `campuses` | `id` | no action | set null |
| `(auto)` | `career_id` | `careers` | `id` | no action | set null |
| `(auto)` | `reviewed_by` | `users` | `id` | no action | set null |

### `subjects`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `career_id` | `integer` | `NULL` | integer |
| `code` | `varchar` | `NULL` | varchar |
| `name` | `varchar` | `NULL` | varchar |
| `period` | `integer` | `'1'` | integer |
| `component` | `varchar` | `NULL` |  |
| `type` | `varchar` | `NULL` |  |
| `area` | `varchar` | `NULL` |  |
| `level` | `varchar` | `NULL` |  |
| `credits` | `integer` | `'4'` | integer |
| `theory_hours` | `integer` | `'4'` | integer |
| `practice_hours` | `integer` | `'0'` | integer |
| `prerequisites` | `varchar` | `NULL` |  |
| `is_active` | `tinyint(1)` | `'1'` | tinyint |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |
| `modality` | `varchar` | `'presencial'` | varchar |
| `is_elective_slot` | `tinyint(1)` | `'0'` | tinyint |
| `campus_id` | `integer` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `primary` | `id` | primary |
| `subjects_career_id_code_unique` | `career_id`, `code` | compound, unique |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `campus_id` | `campuses` | `id` | no action | set null |
| `(auto)` | `career_id` | `careers` | `id` | no action | cascade |

### `system_logs`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `level` | `varchar` | `NULL` | varchar |
| `message` | `text` | `NULL` | text |
| `context` | `text` | `NULL` |  |
| `extra` | `text` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `primary` | `id` | primary |

### `system_settings`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `key` | `varchar` | `NULL` | varchar |
| `value` | `text` | `NULL` |  |
| `type` | `varchar` | `'string'` | varchar |
| `group` | `varchar` | `'general'` | varchar |
| `description` | `varchar` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `primary` | `id` | primary |
| `system_settings_group_index` | `group` |  |
| `system_settings_key_unique` | `key` | unique |

### `users`

| Columna | Tipo | Default | Atributos |
|---|---|---|---|
| `id` | `integer` | `NULL` |  |
| `name` | `varchar` | `NULL` | varchar |
| `email` | `varchar` | `NULL` | varchar |
| `email_verified_at` | `datetime` | `NULL` |  |
| `password` | `varchar` | `NULL` | varchar |
| `remember_token` | `varchar` | `NULL` |  |
| `created_at` | `datetime` | `NULL` |  |
| `updated_at` | `datetime` | `NULL` |  |
| `two_factor_secret` | `text` | `NULL` |  |
| `two_factor_recovery_codes` | `text` | `NULL` |  |
| `two_factor_confirmed_at` | `datetime` | `NULL` |  |
| `must_change_password` | `tinyint(1)` | `'0'` | tinyint |
| `campus_id` | `integer` | `NULL` |  |
| `sees_all_campuses` | `tinyint(1)` | `'0'` | tinyint |

**Índices**

| Nombre | Columnas | Atributos |
|---|---|---|
| `primary` | `id` | primary |
| `users_email_unique` | `email` | unique |

**Llaves foráneas**

| Nombre | Columnas | Tabla ref. | Columnas ref. | On update | On delete |
|---|---|---|---|---|---|
| `(auto)` | `campus_id` | `campuses` | `id` | no action | set null |

## 2. Modelos (`app/Models`)

- `AcademicPeriod.php`
- `Admission.php`
- `AdmissionDocument.php`
- `AdmissionDocumentRevision.php`
- `AdmissionStatusHistory.php`
- `AdmissionWindowSetting.php`
- `BannerSlide.php`
- `Campus.php`
- `CampusMoveOperation.php`
- `Career.php`
- `CareerOffering.php`
- `Classroom.php`
- `Concerns/BelongsToCampus.php`
- `Concerns/HasImageGallery.php`
- `Course.php`
- `DatabaseConnection.php`
- `Enrollment.php`
- `EnrollmentWindowSetting.php`
- `EvaluationPlan.php`
- `EvaluationPlanItem.php`
- `EvaluationPlanScore.php`
- `HighSchool.php`
- `Municipality.php`
- `NewsPost.php`
- `NewsPostImage.php`
- `NewsletterSubscriber.php`
- `Parish.php`
- `Payment.php`
- `ProfessorProfile.php`
- `Program.php`
- `Schedule.php`
- `State.php`
- `StudentProfile.php`
- `StudentSuspension.php`
- `Subject.php`
- `SystemSetting.php`
- `User.php`

## 3. Seeders (`database/seeders`)

- `Administration/AdminSeeder.php`
- `Admissions/AdmissionSeeder.php`
- `Banners/BannerSlideSeeder.php`
- `Campuses/CampusSeeder.php`
- `CampusesSeeder.php`
- `Careers/AcademicSeeder.php`
- `Careers/PostgradoSeeder.php`
- `Concerns/FormatsNames.php`
- `Concerns/GeneratesDummyFiles.php`
- `Concerns/ManagesAdmissions.php`
- `Concerns/ManagesCourses.php`
- `Concerns/ManagesCurricula.php`
- `Concerns/ManagesEnrollments.php`
- `Concerns/ManagesPayments.php`
- `Concerns/ManagesPrograms.php`
- `Concerns/ManagesUsersProfiles.php`
- `Concerns/ManagesVenezuelaGeography.php`
- `Concerns/ResolvesAcademicEntities.php`
- `Concerns/SyncsRolePermissions.php`
- `Core/RolePermissionSeeder.php`
- `CoreSeeder.php`
- `Courses/CourseProgramSeeder.php`
- `Courses/TrainingCoursesSeeder.php`
- `CourseSeeder.php`
- `Curricula/GeographyHistoryCurriculumSeeder.php`
- `Curricula/LanguageLiteratureCurriculumSeeder.php`
- `Curricula/PrimaryEducationCurriculumSeeder.php`
- `Curricula/SpecialEducationCurriculumSeeder.php`
- `CurriculaSeeder.php`
- `Databases/DatabaseConnectionSeeder.php`
- `DatabaseSeeder.php`
- `Diplomas/TrainingDiplomasSeeder.php`
- `HighSchools/HighSchoolSeeder.php`
- `HighSchoolsSeeder.php`
- `News/NewsPostSeeder.php`
- `Professors/AmadaPrimSeeder.php`
- `Professors/BenildeFigueroaSeeder.php`
- `Professors/ChristianAlviarezSeeder.php`
- `Professors/EdiliaDiazSeeder.php`
- `Professors/JosePenalozaSeeder.php`
- `Professors/LeonardoDiazSeeder.php`
- `Professors/MariaDeAbreuSeeder.php`
- `ProfessorsSeeder.php`
- `Schedules/ClassroomSeeder.php`
- `States/AmazonasSeeder.php`
- `States/AnzoateguiSeeder.php`
- `States/ApureSeeder.php`
- `States/AraguaSeeder.php`
- `States/BarinasSeeder.php`
- `States/BolivarSeeder.php`
- `States/CapitalDistrictSeeder.php`
- `States/CaraboboSeeder.php`
- `States/CojedesSeeder.php`
- `States/DeltaAmacuroSeeder.php`
- `States/FalconSeeder.php`
- `States/FederalDependenciesSeeder.php`
- `States/GuaricoSeeder.php`
- `States/LaGuairaSeeder.php`
- `States/LaraSeeder.php`
- `States/MeridaSeeder.php`
- `States/MirandaSeeder.php`
- `States/MonagasSeeder.php`
- `States/NuevaEspartaSeeder.php`
- `States/PortuguesaSeeder.php`
- `States/SucreSeeder.php`
- `States/TachiraSeeder.php`
- `States/TrujilloSeeder.php`
- `States/YaracuySeeder.php`
- `States/ZuliaSeeder.php`
- `StatesSeeder.php`
- `Students/GeographyHistoryStudentsSeeder.php`
- `Students/LanguageLiteratureStudentsSeeder.php`
- `Students/PrimaryEducationStudentsSeeder.php`
- `StudentsSeeder.php`
- `SuperAdmin/SuperAdminSeeder.php`
- `System/SystemSettingSeeder.php`
- `Workshops/TrainingWorkshopsSeeder.php`
- `Workshops/WorkshopProgramSeeder.php`

## 2b. Modelos: tabla y relaciones

| Modelo | Tabla | Relaciones |
|---|---|---|
| `AcademicPeriod` | (convención) | `enrollments()` (HasMany) |
| `Admission` | (convención) | `career()` (BelongsTo), `documents()` (HasMany), `revisions()` (HasMany), `statusHistories()` (HasMany), `reviewer()` (BelongsTo), `convertedUser()` (BelongsTo) |
| `AdmissionDocument` | (convención) | `admission()` (BelongsTo), `reviewer()` (BelongsTo) |
| `AdmissionDocumentRevision` | (convención) | `admission()` (BelongsTo), `reviewer()` (BelongsTo) |
| `AdmissionStatusHistory` | (convención) | `admission()` (BelongsTo), `changedBy()` (BelongsTo) |
| `AdmissionWindowSetting` | (convención) | - |
| `BannerSlide` | (convención) | - |
| `Campus` | `campuses` | `state()` (BelongsTo), `municipality()` (BelongsTo), `parish()` (BelongsTo), `users()` (HasMany) |
| `CampusMoveOperation` | `campus_move_operations` | `admission()` (BelongsTo), `user()` (BelongsTo), `actor()` (BelongsTo), `rolledBackBy()` (BelongsTo) |
| `Career` | (convención) | `subjects()` (HasMany), `offerings()` (HasMany), `studentProfiles()` (HasMany) |
| `CareerOffering` | (convención) | `career()` (BelongsTo) |
| `Classroom` | (convención) | `schedules()` (BelongsToMany) |
| `Course` | (convención) | - |
| `DatabaseConnection` | (convención) | - |
| `Enrollment` | (convención) | `student()` (BelongsTo), `subject()` (BelongsTo), `academicPeriod()` (BelongsTo), `professor()` (BelongsTo) |
| `EnrollmentWindowSetting` | (convención) | - |
| `EvaluationPlan` | (convención) | `professor()` (BelongsTo), `schedule()` (BelongsTo), `subject()` (BelongsTo), `academicPeriod()` (BelongsTo), `items()` (HasMany) |
| `EvaluationPlanItem` | (convención) | `plan()` (BelongsTo), `scores()` (HasMany) |
| `EvaluationPlanScore` | (convención) | `item()` (BelongsTo), `enrollment()` (BelongsTo) |
| `HighSchool` | (convención) | - |
| `Municipality` | `municipalities` | `state()` (BelongsTo), `parishes()` (HasMany), `campuses()` (HasMany) |
| `NewsPost` | (convención) | - |
| `NewsPostImage` | (convención) | `post()` (BelongsTo) |
| `NewsletterSubscriber` | (convención) | - |
| `Parish` | `parishes` | `municipality()` (BelongsTo), `campuses()` (HasMany) |
| `Payment` | (convención) | `student()` (BelongsTo) |
| `ProfessorProfile` | (convención) | `user()` (BelongsTo), `subjects()` (BelongsToMany) |
| `Program` | (convención) | - |
| `Schedule` | (convención) | `career()` (BelongsTo), `subjects()` (BelongsToMany) |
| `State` | `states` | `campuses()` (HasMany), `principalCampus()` (BelongsTo), `municipalities()` (HasMany) |
| `StudentProfile` | (convención) | `user()` (BelongsTo), `career()` (BelongsTo), `enrollments()` (HasMany), `admission()` (HasOne) |
| `StudentSuspension` | (convención) | `student()` (BelongsTo), `resolvedBy()` (BelongsTo) |
| `Subject` | (convención) | `career()` (BelongsTo), `professors()` (BelongsToMany), `enrollments()` (HasMany) |
| `SystemSetting` | (convención) | - |
| `User` | (convención) | `studentProfile()` (HasOne), `professorProfile()` (HasOne), `admission()` (HasOne), `taughtSubjects()` (BelongsToMany), `evaluationPlans()` (HasMany), `enrollments()` (HasMany), `payments()` (HasMany) |

## 2c. Concerns de modelos (`app/Models/Concerns`)

- `BelongsToCampus.php`
- `HasImageGallery.php`

## 4. Factories (`database/factories`)

- `AcademicPeriodFactory.php`
- `AdmissionDocumentFactory.php`
- `AdmissionDocumentRevisionFactory.php`
- `AdmissionFactory.php`
- `AdmissionStatusHistoryFactory.php`
- `BannerSlideFactory.php`
- `CareerFactory.php`
- `CareerOfferingFactory.php`
- `ClassroomFactory.php`
- `CourseFactory.php`
- `EnrollmentFactory.php`
- `EvaluationPlanFactory.php`
- `EvaluationPlanItemFactory.php`
- `EvaluationPlanScoreFactory.php`
- `HighSchoolFactory.php`
- `NewsPostFactory.php`
- `PaymentFactory.php`
- `ProfessorProfileFactory.php`
- `ProgramFactory.php`
- `ScheduleFactory.php`
- `StudentProfileFactory.php`
- `StudentSuspensionFactory.php`
- `SubjectFactory.php`
- `UserFactory.php`

## 5. Seeders: jerarquía y propósito

### Orquestadores (raíz `database/seeders`)

- `CampusesSeeder.php`
- `CoreSeeder.php`
- `CourseSeeder.php`
- `CurriculaSeeder.php`
- `DatabaseSeeder.php`
- `HighSchoolsSeeder.php`
- `ProfessorsSeeder.php`
- `StatesSeeder.php`
- `StudentsSeeder.php`

### Subcarpetas temáticas

#### `Administration/`

- `Administration/AdminSeeder.php`

#### `Admissions/`

- `Admissions/AdmissionSeeder.php`

#### `Banners/`

- `Banners/BannerSlideSeeder.php`

#### `Campuses/`

- `Campuses/CampusSeeder.php`

#### `Careers/`

- `Careers/AcademicSeeder.php`
- `Careers/PostgradoSeeder.php`

#### `Concerns/`

- `Concerns/FormatsNames.php`
- `Concerns/GeneratesDummyFiles.php`
- `Concerns/ManagesAdmissions.php`
- `Concerns/ManagesCourses.php`
- `Concerns/ManagesCurricula.php`
- `Concerns/ManagesEnrollments.php`
- `Concerns/ManagesPayments.php`
- `Concerns/ManagesPrograms.php`
- `Concerns/ManagesUsersProfiles.php`
- `Concerns/ManagesVenezuelaGeography.php`
- `Concerns/ResolvesAcademicEntities.php`
- `Concerns/SyncsRolePermissions.php`

#### `Core/`

- `Core/RolePermissionSeeder.php`

#### `Courses/`

- `Courses/CourseProgramSeeder.php`
- `Courses/TrainingCoursesSeeder.php`

#### `Curricula/`

- `Curricula/GeographyHistoryCurriculumSeeder.php`
- `Curricula/LanguageLiteratureCurriculumSeeder.php`
- `Curricula/PrimaryEducationCurriculumSeeder.php`
- `Curricula/SpecialEducationCurriculumSeeder.php`

#### `Databases/`

- `Databases/DatabaseConnectionSeeder.php`

#### `Diplomas/`

- `Diplomas/TrainingDiplomasSeeder.php`

#### `HighSchools/`

- `HighSchools/HighSchoolSeeder.php`

#### `News/`

- `News/NewsPostSeeder.php`

#### `Professors/`

- `Professors/AmadaPrimSeeder.php`
- `Professors/BenildeFigueroaSeeder.php`
- `Professors/ChristianAlviarezSeeder.php`
- `Professors/EdiliaDiazSeeder.php`
- `Professors/JosePenalozaSeeder.php`
- `Professors/LeonardoDiazSeeder.php`
- `Professors/MariaDeAbreuSeeder.php`

#### `Schedules/`

- `Schedules/ClassroomSeeder.php`

#### `States/`

- `States/AmazonasSeeder.php`
- `States/AnzoateguiSeeder.php`
- `States/ApureSeeder.php`
- `States/AraguaSeeder.php`
- `States/BarinasSeeder.php`
- `States/BolivarSeeder.php`
- `States/CapitalDistrictSeeder.php`
- `States/CaraboboSeeder.php`
- `States/CojedesSeeder.php`
- `States/DeltaAmacuroSeeder.php`
- `States/FalconSeeder.php`
- `States/FederalDependenciesSeeder.php`
- `States/GuaricoSeeder.php`
- `States/LaGuairaSeeder.php`
- `States/LaraSeeder.php`
- `States/MeridaSeeder.php`
- `States/MirandaSeeder.php`
- `States/MonagasSeeder.php`
- `States/NuevaEspartaSeeder.php`
- `States/PortuguesaSeeder.php`
- `States/SucreSeeder.php`
- `States/TachiraSeeder.php`
- `States/TrujilloSeeder.php`
- `States/YaracuySeeder.php`
- `States/ZuliaSeeder.php`

#### `Students/`

- `Students/GeographyHistoryStudentsSeeder.php`
- `Students/LanguageLiteratureStudentsSeeder.php`
- `Students/PrimaryEducationStudentsSeeder.php`

#### `SuperAdmin/`

- `SuperAdmin/SuperAdminSeeder.php`

#### `System/`

- `System/SystemSettingSeeder.php`

#### `Workshops/`

- `Workshops/TrainingWorkshopsSeeder.php`
- `Workshops/WorkshopProgramSeeder.php`

### Traits (`database/seeders/Concerns`)

- `FormatsNames.php`
- `GeneratesDummyFiles.php`
- `ManagesAdmissions.php`
- `ManagesCourses.php`
- `ManagesCurricula.php`
- `ManagesEnrollments.php`
- `ManagesPayments.php`
- `ManagesPrograms.php`
- `ManagesUsersProfiles.php`
- `ManagesVenezuelaGeography.php`
- `ResolvesAcademicEntities.php`
- `SyncsRolePermissions.php`

### Producción vs Demo

- **Producción (mínimo):** `CoreSeeder` llama a `Core/RolePermissionSeeder`, `StatesSeeder` y `SuperAdmin/SuperAdminSeeder`. No crea sedes demo ni usuarios demo.
- **Demo/desarrollo (por defecto):** `DatabaseSeeder` llama a `CoreSeeder` + seeders demo (campuses, settings, DB connections, academic/careers, banners, news, courses, classrooms, admin, students, curricula, professors, high schools, admissions).
- **Seeders de datos de referencia geográfica:** `StatesSeeder` (orquestador) + `States/*` (25 entidades federales) con `Concerns/ManagesVenezuelaGeography`.
- **Seeders de sedes demo:** `CampusesSeeder` (orquestador) + `Campuses/CampusSeeder` (hoja). `CampusSeeder` es idempotente y no llama a `StatesSeeder`.
