# Smart Job Application Tracker

A web-based job application tracker with AI-powered resume feedback analysis.

## Features

- **Dashboard**: Track all your job applications with status updates
- **Resume Feedback Module**: Get AI-powered feedback on your resume using Groq's LLM
- **PDF Support**: Upload and analyze PDF resumes
- **Focus Areas**: Get targeted feedback on Impact & Metrics, ATS Keywords, Clarity, Formatting, Career Gaps, and Skills
- **User Authentication**: Secure login and registration system
- **Responsive Design**: Works on desktop and mobile devices

## Tech Stack

- **Backend**: PHP with PDO (MySQL)
- **Frontend**: HTML, CSS, JavaScript (Vanilla - no frameworks)
- **AI API**: Groq (Free tier with llama-3.3-70b-versatile model)
- **PDF Processing**: pdf.js (client-side extraction)
- **UI Framework**: Bootstrap 5.3.3

## Setup Instructions

### Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Composer
- A free Groq API key (https://console.groq.com/)

### 1. Clone the Repository

```bash
git clone https://github.com/yourusername/Smart-Job-Application-Tracker.git
cd Smart-Job-Application-Tracker
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Set Up Environment Variables

Copy the example env file and add your credentials:

```bash
cp .env.example .env
```

Edit `.env` and add:

```
GROQ_API_KEY=your_actual_groq_api_key_here
DB_HOST=127.0.0.1
DB_NAME=job_application_tracker
DB_USER=root
DB_PASSWORD=
```

### 4. Set Up Configuration Files

Copy the example config files:

```bash
cp config/api.php.example config/api.php
cp config/database.php.example config/database.php
```

The config files will automatically read from your `.env` file.

### 5. Create the Database

1. Open phpMyAdmin or MySQL command line
2. Create a new database named `job_application_tracker`:

```sql
CREATE DATABASE job_application_tracker;
```

3. Import the schema:

```bash
mysql -u root job_application_tracker < schema.sql
```

### 6. Configure Your Web Server

If using XAMPP:
- Place this folder in `C:\xampp\htdocs\Smart Job Application Tracker\`
- Start Apache and MySQL from XAMPP Control Panel
- Visit: http://localhost/Smart%20Job%20Application%20Tracker/

### 7. Create User Account

- Visit the application and click "Register"
- Create your account with email and password
- Login and start tracking applications!

## Getting a Groq API Key

1. Go to https://console.groq.com/
2. Sign up for a free account
3. Copy your API key
4. Add it to your `.env` file as `GROQ_API_KEY`

**Note**: The free tier is perfect for personal use and offers excellent LLM performance.

## Project Structure

```
├── index.php                 # Main dashboard
├── add.php                   # Add new application
├── edit.php                  # Edit application
├── delete.php                # Delete application
├── resume-feedback.html      # Resume feedback module (single-file HTML+CSS+JS)
├── schema.sql                # Database schema
├── .env.example              # Environment variables template
├── .gitignore                # Git ignore rules
├── assets/
│   ├── css/
│   │   ├── app.css          # Main stylesheet
│   │   └── theme-init.js    # Theme initialization
│   └── js/
│       ├── theme.js         # Dark mode toggle
│       └── theme-init.js    # Theme setup
├── auth/
│   ├── login.php            # User login
│   ├── register.php         # User registration
│   └── logout.php           # User logout
├── api/
│   └── analyze-resume.php   # Backend proxy for Groq API
├── config/
│   ├── auth.php             # Authentication utilities
│   ├── api.php              # API key configuration (env-based)
│   ├── database.php         # Database connection (env-based)
│   ├── bootstrap.php        # Application bootstrap
│   ├── resume.php           # Resume utilities
│   ├── api.php.example      # API template
│   └── database.php.example # Database template
└── vendor/                   # Composer dependencies (auto-generated)
```

## Usage

### Adding an Application

1. Click "Add Application" in the navbar
2. Fill in company name, role, and application details
3. Save to add it to your dashboard

### Analyzing Your Resume

1. Click "Resume Feedback" in the navbar
2. Paste your resume text OR upload a PDF file
3. Select focus areas you want feedback on
4. Click "Analyze Resume"
5. Review the AI-powered feedback and scores

### Managing Applications

- **Dashboard**: View all applications with status badges
- **Search**: Filter applications by company or role
- **Status Filter**: View applications by status (Applied, Interview, Offer, Rejected)
- **Edit**: Click an application to update details
- **Delete**: Remove applications you no longer need

## Security Notes

**NEVER** commit the following files:
- `.env` - Contains your API keys and database credentials
- `config/api.php` - Contains Groq API key
- `config/database.php` - Contains database credentials
- `uploads/` - User-uploaded files

The `.gitignore` file is configured to prevent accidental commits of these files.

### For Deployment (Production)

1. Use a `.env` file on your server with production credentials
2. Enable HTTPS
3. Use strong database passwords
4. Consider using a secrets management system
5. Regularly rotate API keys
6. Keep PHP and dependencies updated

## License

This project is open source and available under the MIT License.

## Support

For issues or questions:
1. Check the GitHub Issues page
2. Review the code comments
3. Ensure your `.env` file is properly configured

## Contributing

Feel free to fork this project and submit pull requests for any improvements!
