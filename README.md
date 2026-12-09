# Dental Clinic Appointment API

A RESTful API built with **Laravel 13** and **MySQL** to manage a dental clinic's doctors, specialties, schedules, appointment bookings, and medical records with **JWT Authentication** and **Spatie Role-Based Permissions**.

## Main Features
- **JWT Authentication:** Register, login, logout, and view authenticated user profile with roles and permissions.
- **Dynamic Roles & Permissions:** Full CRUD for roles and assigning/revoking permissions using Spatie (`admin`, `receptionist`, `doctor`, `patient`).
- **Clinic Management:** Manage dental specialties, doctors, and weekly working schedules with custom slot durations.
- **Safe Appointment Booking:**
  - Dynamic available time slots calculation.
  - Double-booking prevention using database transactions and `lockForUpdate()`.
  - Full appointment lifecycle (`pending`, `confirmed`, `arrived`, `completed`, `cancelled`, `no_show`).
  - 6-hour cancellation rule for patients.
  - Automatic 14-day self-booking restriction after 2 no-shows within 60 days (removable by admin).
- **Medical Records Privacy:** Strictly protected via Laravel Policies (receptionists have no access, doctors manage only their own appointments, and patients view records only after completion).

## Setup Instructions
1. Clone the repository and enter the project folder:
   ```bash
   git clone <your-repo-url>
   cd task-07-yousef-brro