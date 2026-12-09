# System Analysis — Dental Clinic & Appointments API

## 1. Client Overview & Old System Problems

The client is the manager of a multi-specialty dental clinic complex who needs a clean RESTful API to manage doctors, weekly schedules, patient appointments, and medical records. The clinic has four main user types (Admin, Receptionist, Doctor, and Patient), and every user must have strict, clear permissions.

### How We Fix the Old System Problems:
* **Problem 1: Security was only hiding buttons in the mobile app** (a patient sent a manual API request and edited a doctor's diagnosis).
  * **Our Fix:** Every API endpoint is protected in Laravel using **JWT Auth**, **Spatie Permissions** (checking permission names, not just role names), and **Laravel Policies** (checking ownership, like making sure only the appointment's doctor can edit its medical record).
* **Problem 2: Double booking at the exact same second** (two patients clicked book at the same time and got the same slot).
  * **Our Fix:** Put the booking code inside `DB::transaction()` and lock the doctor's row using `lockForUpdate()`, then check if the slot is still free right before saving.
* **Problem 3: Unclear and inconsistent API errors.**
  * **Our Fix:** Return one unified JSON format for every success and error response (`401`, `403`, `404`, `409`, `422`, `500`), with no HTML error pages.

---

## 2. Roles & Permissions Matrix

| Operation | Permission | Admin | Receptionist | Doctor | Patient |
| :--- | :--- | :---: | :---: | :---: | :---: |
| Register a new patient account | *(Public)* | - | - | - | Allowed |
| Login / Logout / View my profile | *(Auth)* | Allowed | Allowed | Allowed | Allowed |
| View & search roles / permissions | `roles.view` | Allowed | Forbidden | Forbidden | Forbidden |
| Create / Edit / Delete roles (except Admin) | `roles.manage` | Allowed | Forbidden | Forbidden | Forbidden |
| Give or revoke permissions for a role | `roles.manage` | Allowed | Forbidden | Forbidden | Forbidden |
| Assign a role to a user | `users.assign-role` | Allowed | Forbidden | Forbidden | Forbidden |
| Manage specialties (Create/Update/Delete) | `specialties.manage` | Allowed | Forbidden | Forbidden | Forbidden |
| Manage doctors & link their specialties | `doctors.manage` | Allowed | Forbidden | Forbidden | Forbidden |
| Set doctor weekly schedule & slot duration | `schedules.manage` | Allowed | Forbidden | Forbidden | Forbidden |
| View specialties & doctors (with filter) | `doctors.view` | Allowed | Allowed | Allowed | Allowed |
| View available time slots for a doctor | `appointments.view-slots` | Allowed | Allowed | Allowed | Allowed |
| Register a new patient from the clinic | `patients.create` | Allowed | Allowed | Forbidden | Forbidden |
| Remove booking restriction from a patient | `patients.unrestrict` | Allowed | Forbidden | Forbidden | Forbidden |
| Book an appointment | `appointments.create` | Allowed (for any patient) | Allowed (for any patient) | Forbidden | Allowed (for self only, if NOT restricted) |
| View own appointments (upcoming / past) | `appointments.view-own` | Allowed | Forbidden | Allowed (own appointments only) | Allowed (own appointments only) |
| View all clinic appointments | `appointments.view-all` | Allowed | Allowed | Forbidden | Forbidden |
| Confirm an appointment | `appointments.confirm` | Allowed | Allowed | Forbidden | Forbidden |
| Cancel an appointment | `appointments.cancel` | Allowed (anytime) | Allowed (anytime) | Forbidden | Allowed (own only, at least 6 hours before) |
| Mark patient as Arrived or No-Show | `appointments.update-status` | Allowed | Allowed | Forbidden | Forbidden |
| Mark appointment as Completed | `appointments.complete` | Allowed | Forbidden | Allowed (own appointment only, after Arrived) | Forbidden |
| Create / Update Medical Record | `medical-records.manage` | Forbidden | Forbidden | Allowed (own appointment only) | Forbidden |
| View Medical Record | `medical-records.view` | Allowed | Forbidden | Allowed (own appointments only) | Allowed (own completed appointments only) |

---

## 3. Entities, Relationships & Database Structure

### Two Important Design Questions:
1. **Is `medical_records` part of `appointments` or a separate table? Why?**
   * **Separate table.** First, for **security**: receptionists need to see `appointments`, but they are strictly forbidden from seeing medical diagnoses. Keeping `medical_records` separate makes it much safer and cleaner to hide from receptionists. Second, for **clean data**: cancelled, pending, or no-show appointments have no diagnosis, so putting those columns in `appointments` would create lots of empty (`NULL`) fields.
2. **How is the doctor's weekly schedule stored?**
   * In a separate table called `doctor_schedules`. Each row stores `doctor_id`, `day_of_week` (number `0` for Sunday up to `6` for Saturday), `start_time`, and `end_time`. The fixed consultation time (`slot_duration`, e.g., 30 or 45 minutes) is stored in the `doctors` table.

### Tables & Columns:
* **`users`**: Stores all accounts (Admin, Receptionist, Doctor, Patient).
  * Columns: `id`, `name`, `email` (unique), `phone` (unique), `password`, `restricted_until` (nullable timestamp), `created_at`, `updated_at`.
* **`specialties`**: Dental specialties (Orthodontics, Surgery, Implants, etc.).
  * Columns: `id`, `name` (unique), `description` (nullable), `created_at`, `updated_at`.
* **`doctors`**: Extra profile info for users who are doctors.
  * Columns: `id`, `user_id` (FK -> `users.id`, unique), `slot_duration` (integer, default 30), `bio` (nullable), `created_at`, `updated_at`.
* **`doctor_specialty`**: Pivot table connecting doctors and specialties.
  * Columns: `id`, `doctor_id` (FK -> `doctors.id`), `specialty_id` (FK -> `specialties.id`).
* **`doctor_schedules`**: Weekly working days and hours for each doctor.
  * Columns: `id`, `doctor_id` (FK -> `doctors.id`), `day_of_week` (0 to 6), `start_time` (time), `end_time` (time).
* **`appointments`**: All patient bookings.
  * Columns: `id`, `patient_id` (FK -> `users.id`), `doctor_id` (FK -> `doctors.id`), `specialty_id` (FK -> `specialties.id`), `booked_by` (FK -> `users.id`), `appointment_date` (date), `start_time` (time), `end_time` (time), `status` (string), `cancelled_by` (nullable FK -> `users.id`), `cancellation_reason` (nullable string), `created_at`, `updated_at`.
* **`medical_records`**: Diagnosis, prescription, and treatment details.
  * Columns: `id`, `appointment_id` (FK -> `appointments.id`, unique), `doctor_id` (FK -> `doctors.id`), `patient_id` (FK -> `users.id`), `diagnosis` (text), `prescription` (nullable text), `procedures` (nullable text), `notes` (nullable text), `created_at`, `updated_at`.
* **Spatie Tables**: `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` (created automatically by `spatie/laravel-permission`).

### Relationships Summary:
* `users` — `doctors`: **One-to-One** (a doctor has one user account for login).
* `doctors` — `specialties`: **Many-to-Many** (a doctor can have one or more specialties, and a specialty has many doctors).
* `doctors` — `doctor_schedules`: **One-to-Many** (each doctor works on multiple days of the week).
* `users` (patient) — `appointments`: **One-to-Many** (a patient can book many appointments).
* `doctors` — `appointments`: **One-to-Many** (a doctor has many appointments).
* `specialties` — `appointments`: **One-to-Many** (each appointment is for one specialty).
* `appointments` — `medical_records`: **One-to-One** (each completed appointment has one medical record).

### Database Diagram (ERD):

```mermaid
erDiagram
    USERS ||--o| DOCTORS : "has doctor profile"
    USERS ||--o{ APPOINTMENTS : "patient has"
    DOCTORS ||--o{ DOCTOR_SCHEDULES : "works"
    DOCTORS }o--o{ SPECIALTIES : "doctor_specialty"
    DOCTORS ||--o{ APPOINTMENTS : "has"
    SPECIALTIES ||--o{ APPOINTMENTS : "for"
    APPOINTMENTS ||--o| MEDICAL_RECORDS : "has one"

    USERS {
        bigint id PK
        string name
        string email UK
        string phone UK
        string password
        timestamp restricted_until
    }
    DOCTORS {
        bigint id PK
        bigint user_id FK
        int slot_duration
        text bio
    }
    SPECIALTIES {
        bigint id PK
        string name UK
        text description
    }
    DOCTOR_SCHEDULES {
        bigint id PK
        bigint doctor_id FK
        tinyint day_of_week
        time start_time
        time end_time
    }
    APPOINTMENTS {
        bigint id PK
        bigint patient_id FK
        bigint doctor_id FK
        bigint specialty_id FK
        bigint booked_by FK
        date appointment_date
        time start_time
        time end_time
        string status
        bigint cancelled_by FK
        string cancellation_reason
    }
    MEDICAL_RECORDS {
        bigint id PK
        bigint appointment_id FK
        bigint doctor_id FK
        bigint patient_id FK
        text diagnosis
        text prescription
        text procedures
        text notes
    }
```

---

## 4. Strict Business Rules

| # | Rule | When Checked | HTTP Code | Response Message |
| :-: | :--- | :--- | :-: | :--- |
| 1 | Cannot book an appointment in a past date or past time. | Creating appointment | `422` | `You cannot book an appointment in the past.` |
| 2 | Selected doctor must have the selected specialty. | Creating appointment | `422` | `This doctor does not belong to the selected specialty.` |
| 3 | Booking time must be inside the doctor's schedule and match their slot duration. | Creating appointment | `422` | `The selected time is outside the doctor's working hours or not a valid slot.` |
| 4 | Cannot book the same doctor at the same date and time twice (protected by DB transaction + lock). | Creating appointment | `409` | `This time slot is already booked for this doctor.` |
| 5 | A patient cannot have two appointments at the same date and time (even with different doctors). | Creating appointment | `409` | `You already have an appointment at this time.` |
| 6 | Restricted patient (`restricted_until > now`) cannot book for themselves (Receptionist & Admin can still book for them). | Creating appointment | `403` | `Your account is restricted from self-booking until {date}. Please contact reception.` |
| 7 | Patient can only cancel at least 6 hours before the appointment (Receptionist & Admin can cancel anytime). | Cancelling appointment | `422` | `You cannot cancel an appointment less than 6 hours before the start time. Please contact reception.` |
| 8 | If a patient gets 2 `no_show` statuses within 60 days, restrict their account automatically for 14 days. | Marking as `no_show` | `200` | `Appointment marked as no-show. Patient has been restricted for 14 days.` |
| 9 | Doctors see only their own appointments; patients see only their own appointments. | Viewing appointments | `403` | `You are not authorized to view this appointment.` |
| 10 | Only the appointment's doctor can create/edit its medical record; receptionists cannot read or edit it. | Medical record endpoints | `403` | `You are not authorized to access or modify this medical record.` |
| 11 | Medical record can only be added when appointment status is `arrived` or `completed`. | Creating medical record | `422` | `Medical record can only be created after the patient has arrived.` |
| 12 | The main `admin` role cannot be edited or deleted. | Updating/Deleting roles | `403` | `The main admin role cannot be modified or deleted.` |
| 13 | Appointment status can only move through allowed transitions. | Changing status | `422` | `Cannot change appointment status from {old} to {new}.` |

---

## 5. Appointment Statuses & Transitions

All 6 statuses will be defined in a PHP Enum (`AppointmentStatus`):
1. `pending`: Booked by a patient (blocks the slot immediately).
2. `confirmed`: Confirmed by receptionist/admin (or booked directly by them).
3. `arrived`: Patient arrived at the clinic.
4. `completed`: Doctor finished the visit and wrote the medical record.
5. `cancelled`: Appointment was cancelled (the slot becomes free immediately).
6. `no_show`: Patient did not come (counts toward the 2-in-60-days restriction rule).

### Allowed Transitions:

| From | To | Who Is Allowed | Condition |
| :--- | :--- | :--- | :--- |
| `pending` | `confirmed` | Receptionist, Admin | - |
| `pending` | `arrived` | Receptionist, Admin | Patient reached the clinic |
| `pending` | `cancelled` | Patient, Receptionist, Admin | Patient: only if >= 6 hours before start time |
| `pending` | `no_show` | Receptionist, Admin | Checks 60-day no-show rule automatically |
| `confirmed` | `arrived` | Receptionist, Admin | Patient reached the clinic |
| `confirmed` | `cancelled` | Patient, Receptionist, Admin | Patient: only if >= 6 hours before start time |
| `confirmed` | `no_show` | Receptionist, Admin | Checks 60-day no-show rule automatically |
| `arrived` | `completed` | Doctor, Admin | Only the assigned doctor |
| `completed` | *(None)* | - | Final status |
| `cancelled` | *(None)* | - | Final status |
| `no_show` | *(None)* | - | Final status |

---

## 6. Questions for the Client & Our Assumptions

1. **Question:** If the Admin changes a doctor's weekly schedule, what should happen to future appointments already booked outside the new hours?
   * **Our Assumption:** Existing booked appointments stay as they are so patients are not surprised by sudden cancellations. The new schedule applies only to new bookings, and the receptionist can contact affected patients manually if needed.
2. **Question:** When a patient books an appointment from the app, should its initial status be `pending` or `confirmed`?
   * **Our Assumption:** Patient bookings start as `pending` (and immediately hold the time slot), while receptionist/admin bookings start as `confirmed`.
3. **Question:** When a receptionist registers a brand-new patient at the clinic, how will that patient log in later?
   * **Our Assumption:** The receptionist enters the patient's `name`, `phone`, and `email`, and the system creates an account with the `patient` role and a default password (e.g., `password123`) so the patient can log in later.
4. **Question:** When does the 14-day restriction start after the second `no_show`?
   * **Our Assumption:** Every time a receptionist marks an appointment as `no_show`, the system counts how many `no_show` appointments that patient had in the last 60 days. If it reaches 2 or more, `restricted_until` is set to 14 days from today.
5. **Question:** Can a doctor edit a medical record after marking the appointment as `completed`?
   * **Our Assumption:** Yes, only the same doctor who owns the appointment can edit the medical record later to fix typos or add notes.
6. **Question:** Can a doctor have two separate shifts on the same day (morning and evening)?
   * **Our Assumption:** To keep schedules simple, each doctor has one working shift per day (`start_time` to `end_time`).

---

## 7. Change Log
* **v1.0:** Initial system analysis created before writing any code.