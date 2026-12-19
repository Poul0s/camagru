# Camagru

> A small, Instagram-like web application for creating and sharing photomontages with your webcam.

![Project Status](https://img.shields.io/badge/status-completed-brightgreen)
[![License: MIT](https://img.shields.io/badge/license-MIT-blue)](LICENSE)

## 📋 Table of Contents

- [Camagru](#camagru)
  - [📋 Table of Contents](#-table-of-contents)
  - [🎯 About](#-about)
  - [✨ Features](#-features)
    - [Mandatory Features](#mandatory-features)
      - [User Management](#user-management)
      - [Gallery](#gallery)
      - [Image Editing](#image-editing)
    - [Bonus Features](#bonus-features)
      - [Social Features](#social-features)
      - [Technical Enhancements](#technical-enhancements)
  - [🛠️ Tech Stack](#️-tech-stack)
    - [Key Technologies](#key-technologies)
  - [🚀 Installation](#-installation)
    - [Prerequisites](#prerequisites)
    - [Quick Start](#quick-start)
  - [🔒 Security](#-security)
    - [Authentication \& Authorization](#authentication--authorization)
    - [Data Protection](#data-protection)
    - [Data Privacy](#data-privacy)
    - [Upload Security](#upload-security)
  - [⚙️ Configuration](#️-configuration)
    - [Environment Variables (.env)](#environment-variables-env)
  - [🤝 Contributing](#-contributing)
  - [📝 License](#-license)
    - [Additional Notes](#additional-notes)

## 🎯 About

Camagru is a 42 School web development project that brings creative photo editing to the web. Users can capture images using their webcam, overlay them with predefined frames and effects, and share their creations with the community. It's a full-stack application designed to demonstrate basic core web development concepts including user authentication, real-time interactions, and security best practices.

## ✨ Features

### Mandatory Features

#### User Management
- **User Registration**: Sign up with email validation, username, and password (with complexity requirements)
- **Email Verification**: Confirmation via unique link sent to email address
- **User Authentication**: Secure login with username and password
- **Password Recovery**: Request password reset via email
- **Account Management**: Modify username, email, or password while authenticated
- **Session Management**: One-click logout available on any page

#### Gallery
- **Public Gallery**: Browse all user-created images ordered by creation date
- **Image Interactions**: Like and comment on images (authenticated users only)
- **Notifications**: Image authors receive email notifications on new comments (configurable in preferences)
- **Pagination**: Gallery displays with configurable items per page

#### Image Editing
- **Webcam Capture**: Real-time webcam preview with frame overlay selection
- **Image Upload**: Alternative upload functionality for users without webcam
- **Frame Selection**: Choose from predefined superposable images (PNG with alpha channel)
- **Server-Side Processing**: Image composition handled on server for consistency
- **Image Management**: Users can delete only their own created images

### Bonus Features

#### Social Features
- **User Relationships**: Follow/unfollow other users
- **User Profiles**: Dedicated profile pages displaying user information and created images
- **Profile Pictures**: Custom profile avatar upload and display
- **Unseen Posts Feed**: View posts from followed users you haven't seen yet
- **User Search**: Search and discover other user profiles
- **Private Messaging**: Direct messaging system between users
  - Extensible database schema for future group conversations
  - WebSocket-based real-time conversation using PHP sockets (standard library)

#### Technical Enhancements
- **AJAX Integration**: Seamless API communication without page reloads
- **Live Preview**: Real-time preview of edited images with frame overlays on webcam feed
- **Infinite Scrolling**: Auto-loading of gallery and paginated lists as user scrolls
- **Two-Factor Authentication**: TOTP-based 2FA for enhanced account security
- **Account Deletion**: Reversible account deletion with 30-day recovery window
- **Data Export**: Download all personal data as a ZIP archive 
  via email containing JSON files and all user-posted images


## 🛠️ Tech Stack

| Layer | Technology |
|-------|-----------|
| **Frontend** | HTML5, CSS3, Vanilla JavaScript (Native APIs only) |
| **Backend** | PHP (Standard Library only) |
| **API** | PHP (PHP Standard Library) |
| **Real-time** | WebSocket (PHP sockets, Standard Library) |
| **Database** | MariaDB |
| **Database management** | Adminer |
| **Web Server** | Nginx |
| **Containerization** | Docker & Docker Compose |

### Key Technologies

- **No External Frameworks**: Pure PHP and JavaScript - all dependencies are part of standard libraries
- **Responsive Design**: Mobile-friendly interface compatible with Firefox (≥41) and Chrome (≥46)
- **Security**: SQL injection prevention, XSS prevention, password encryption, secure session handling

## 🚀 Installation

### Prerequisites

- Docker and Docker Compose installed
- Git
- Make
- Bash (optional, for generating .env)

### Quick Start

1. **Clone the repository**
   ```bash
   git clone https://github.com/Poul0s/camagru.git
   cd camagru
   ```

2. **Configure environment variables**
   ```bash
   bash env_generator.sh
   # Edit .env with your configuration
   #  Make sure to set SMTP settings (for email notifications)
   ```

3. **Build and start containers**
   ```bash
   make
   ```

4. **Get nginx container IPAddress**
   ```bash
   docker inspect -f '{{range .NetworkSettings.Networks}}{{.IPAddress}}{{end}}' nginx
   ```

5. **Access the application**
   - Open your browser and navigate to `https://{nginx_ip_address}`

## 🔒 Security

This application implements comprehensive security measures:

### Authentication & Authorization
- **Password Hashing**: Passwords stored using SHA512 with random salt
- **Email Verification**: Double opt-in registration process
- **Two-Factor Authentication**: TOTP-based 2FA for enhanced security

### Data Protection
- **SQL Injection Prevention**: Parameterized queries throughout
- **XSS Protection**: Input sanitization and output encoding

### Data Privacy
- **Data Export**: Users can download their personal data
- **Account Deletion**: Reversible deletion with 30-day recovery period
- **Email Privacy**: User email addresses never displayed publicly
- **Secure Communication**: WebSocket connections validated and authenticated

### Upload Security
- **File Type Validation**: Server-side verification of uploaded images
- **Size Limits**: Maximum upload size enforced

## ⚙️ Configuration

### Environment Variables (.env)

```env
# Web ports
HTTP_PORT='80'
HTTPS_PORT='443'

# Database
MARIADB_ROOT_PASSWORD=
MARIADB_USER=
MARIADB_PASSWORD=
MARIADB_DATABASE=
MARIADB_ALLOW_ROOT=0

SERVER_SALT=

# Configuration
USERNAME_MAX_SIZE=32
EMAIL_MAX_SIZE=128
PASSWORD_MIN_SIZE=7
PASSWORD_MAX_SIZE=256
TOTP_RECUP_CODE_SIZE=32
COMMENT_MAX_SIZE=1024
MESSAGE_MAX_SIZE=2048
API_PAGES_SIZE=

# Superposable images configuration
FILTERS_NB_MIN_LENGTH=4
FILTERS_NB=32

# SMTP
SMTP_HOST=
SMTP_EMAIL=
SMTP_PASSWORD=
```

## 🤝 Contributing

This is a 42 School project. If you're planning to use or build upon this code:

1. Ensure you respect the project's security requirements
2. Maintain the "no external frameworks" constraint if continuing development
3. Document any modifications clearly
4. Follow the existing code structure and conventions

## 📝 License

This project was created as part of the 42 School curriculum and is released under the [MIT License](LICENSE).

---
  
**Last Updated**: November 2025

### Additional Notes

- Ensure all credentials are kept in `.env` and never committed to version control
- The application must run without any console errors or warnings
- Browser compatibility: Firefox ≥41 and Chrome ≥46
- WebSocket container must be running for real-time messaging
- School project, should not be used in production

---

*Created by psalame for 42 School*