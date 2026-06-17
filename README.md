# 🩺 DocPal — Personalized Health Platform

> Personalized health, powered by you.

DocPal is a comprehensive healthcare management platform that connects **patients**, **doctors**, and **administrators** through an intuitive web interface. It combines medical assistance with emotional support tools.

---

## ✨ Features

### 🧑‍💼 Patient Portal
- 📅 Book & manage appointments with doctors
- 📁 Upload & view health records (reports, prescriptions)
- 🧠 Emotional health assessment & tracking
- 💬 AI-powered mental health chatbot
- 🆘 SOS emergency contacts
- 📊 Personal health dashboard with stats

### 👨‍⚕️ Doctor Portal
- 👥 Patient management & consultation
- 📋 View & manage appointments (approve, reschedule, cancel)
- 📄 Access medical reports
- 💬 In-app messaging with patients
- ⏰ Set appointment reminders
- 💳 Payment tracking (UPI integration)

### 🛡️ Admin Portal
- ✅ Doctor verification & approval system
- 📊 Platform-wide statistics dashboard
- 👥 User management (patients & doctors)
- 🏥 System oversight & control

### 🤖 AI Features
- 🧠 Symptom analysis & disease prediction
- 📄 Medical report analysis
- 💬 Emotional support chatbot with safety detection
- 📈 Emotional health trend tracking

---

## 🛠️ Tech Stack

| Layer       | Technology                          |
|-------------|-------------------------------------|
| Frontend    | HTML5, CSS3, JavaScript (Vanilla)   |
| Backend     | PHP 7.4+                           |
| Database    | SQLite3                             |
| AI/Chatbot  | Python (Flask) + Flask-CORS         |
| Fonts       | Google Fonts (Inter)                |
| Icons       | Font Awesome 6                      |

---

## 📂 Project Structure

```
docpal/
├── index.html              # Landing page with portal selection
├── login.html              # Patient login
├── signup.html             # Patient registration
├── patient_dashboard.html  # Patient portal
├── doctor-login.html       # Doctor login
├── doctor-signup.html      # Doctor registration
├── doctor_dashboard.html   # Doctor portal
├── admin-login.html        # Admin login
├── admin_dashboard.html    # Admin portal
├── about.html              # About page
├── contact.html            # Contact page
├── style.css               # Main stylesheet
├── dashboard.css           # Dashboard styles
├── symptoms.json           # Symptom dataset
│
├── api/                    # PHP API endpoints
│   ├── db.php              # Database connection & schema
│   ├── login.php           # Authentication
│   ├── signup.php          # Registration
│   ├── book-appointment.php
│   ├── chatbot.php
│   └── ... (40+ API files)
│
├── backend/                # Additional backend logic
│   ├── db_connect.php
│   ├── analyze_symptoms.php
│   └── ...
│
├── python_backend/         # Flask chatbot server
│   └── app.py
│
├── database/               # SQLite database (gitignored)
│   └── docpal.db
│
└── uploads/                # User uploads (gitignored)
```

---

## 🚀 Getting Started

### Prerequisites
- **XAMPP** (or any PHP 7.4+ server with SQLite3 extension)
- **Python 3.8+** (for the chatbot backend)
- **pip** (Python package manager)

### Installation

1. **Clone the repository**
   ```bash
   git clone https://github.com/YOUR_USERNAME/docpal.git
   ```

2. **Place in web server directory**
   ```bash
   # For XAMPP, copy to htdocs:
   cp -r docpal /path/to/xampp/htdocs/
   ```

3. **Start XAMPP**
   - Start **Apache** from the XAMPP control panel

4. **Set up the Python chatbot** (optional)
   ```bash
   cd python_backend
   pip install flask flask-cors
   python app.py
   ```

5. **Open in browser**
   ```
   http://localhost/docpal
   ```

> The SQLite database and required tables are automatically created on first run.

---

## 🔐 Default Admin Access

Admin login uses hardcoded frontend credentials (configured in `admin-login.html`).

---

## 📸 Screenshots

> *Coming soon*

---

## 🤝 Contributing

1. Fork the repository
2. Create your feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

---

## 📄 License

This project is for educational purposes.

---

## 👥 Team

**DocPal Development Team** — Built with ❤️ for better healthcare.

---

<p align="center">
  <strong>© 2026 DocPal. All rights reserved.</strong><br>
  <em>Healthcare Management Platform</em>
</p>
