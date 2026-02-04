📝 #Recrute – Job & Internship Portal

#Recrute is a web platform for job and internship recruitment, inspired by ReKrute
.
It allows companies to post offers and candidates to apply, with profile management and application tracking.

⚡ Features
For Companies

Add, edit, and delete job offers

Categorize jobs by sector

View applications submitted by candidates

For Candidates

Sign up and create a complete profile

Browse job and internship offers

Apply to offers only if profile is complete

Admin / System

Database integration with MySQL

User authentication and session management

Role-based access (candidate vs recruiter)

🛠 Installation

Requirements:

PHP 8+

MySQL / MariaDB

Apache / Nginx (or XAMPP/WAMP for local development)

Steps:

# Clone the repository
git clone <your-repo-link>
cd recrute

# Set up the database
# Create a MySQL database and import the SQL schema (ex: recrute.sql)

# Configure database connection
# Edit config.php or .env file with DB_HOST, DB_USER, DB_PASSWORD, DB_NAME

# Run the project in your local server
# For XAMPP/WAMP: move project to htdocs and access via http://localhost/recrute

⚙ Configuration

Database credentials: host, username, password, database name

Default admin user (optional)

Job categories and companies can be pre-filled in the database

📌 Usage

Candidates:

Register → Complete profile → Apply to jobs

Companies:

Register → Add job offers → Manage applications

🔧 Roadmap

Add resume upload for candidates

Add search & filter for job offers

Improve UI/UX for mobile devices

Add dashboard analytics for recruiters

❤️ Credits

Developed by Himiko. Inspired by ReKrute. Open-source for learning purposes.
