# ICT Service Request and Ticketing Management System
## ASC-Luna Campus

A comprehensive and efficient service request management system designed for the ICT Department of ASC-Luna Campus. This platform streamlines the process of submitting, tracking, and resolving technical support tickets.

## 🚀 Key Features

- **Role-Based Access Control**: Separate dashboards and functionalities for Administrators, ICT Staff, and Clients (Employees).
- **Service Request Management**: Clients can easily submit tickets for various ICT services (Hardware Repair, Network Support, etc.).
- **Real-Time Tracking**: Monitor ticket status from submission to resolution.
- **Service Action Steps**: Detailed logging of actions taken by ICT staff for transparency and history.
- **Email Notifications**: Automatic alerts for ticket status updates.
- **Modern UI**: Responsive design built with Bootstrap 5 and FontAwesome, including Dark Mode support.

## 🛠️ Technology Stack

- **Backend**: PHP
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, JavaScript (Vanilla), Bootstrap 5
- **Icons**: FontAwesome 6

## 📋 Installation Guide

1. **Clone the repository**:
   ```bash
   git clone https://github.com/KeithTorda/ticketingsystem.git
   ```
2. **Database Setup**:
   - Create a new database named `ticketing_db`.
   - Import the provided SQL file: `database-complete-fresh-install.sql`.
   - Update `config/database.php` with your local database credentials.
3. **Web Server**:
   - Place the project in your web server's root directory (e.g., `htdocs` for XAMPP).
   - Access the system via your browser (e.g., `http://localhost/ticketing`).

## 🔐 Default Credentials

| Role | Email | Password |
|------|-------|----------|
| **Admin** | `admin@system.com` | `password` |
| **ICT Staff** | `john@system.com` | `password` |
| **Client** | `client@gmail.com` | `password` |

> [!IMPORTANT]
> Please change these default passwords immediately after your first login to ensure system security.

## 📄 License

This project is developed for ASC-Luna Campus. All rights reserved.