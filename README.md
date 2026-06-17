# Yonex Staff Leave Application System (LAS)

Course: DSPD1703 Web Programming Group Project 2026  
Submission folder: `DSPD47_GROUP_8`

## Quick Setup

1. Copy this folder into your XAMPP `htdocs` folder.
2. Open phpMyAdmin and import `database/las_database.sql`.
3. If needed, edit database settings in `config/database.php`.
4. Start Apache and MySQL.
5. Open `http://localhost/DSPD47_GROUP_8/dashboard.php`.

## Demo Login Accounts

All demo accounts use the password: `password123`

| Role | Email | Purpose |
| --- | --- | --- |
| Admin | admin@las.local | System overview and all modules |
| HR Staff | hr@las.local | Manage staff information |
| Superior | manager@las.local | Approve or reject staff leave |
| Staff | staff@las.local | Apply leave and check status |

## Main Features

- Sign in and sign out.
- Staff can apply leave, check approval status, and view leave history.
- Superior can view leave applications by date or staff name.
- Superior can approve or reject leave applications.
- Approval/rejection email status is recorded in an email notification log.
- HR/Admin can add, update, and delete staff records.
- Staff can update their own profile details.

## Submission Files

- Project source code: all `.php`, `.css`, and `.js` files in this folder.
- SQL dump: `database/las_database.sql`.
- Database documentation: `database/database_documentation.html`.
- Report PDF: `report/LAS_Project_Report.pdf`.
