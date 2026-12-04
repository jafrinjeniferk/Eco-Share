# 🌱 Eco-Share – Community Tool & Appliance Sharing Platform

Eco-Share is a web-based community platform that allows people to lend, borrow, and share household tools and appliances. It encourages resource sharing, reduces unnecessary purchases, and promotes a sustainable community.

## 🌐 Live Demo

[Visit Eco-Share](https://eco-share-rvcn.onrender.com/)

## ✨ Features

- **User Authentication:** Register and log in securely.
- **Browse Items:** Explore tools and appliances listed by other users.
- **Add Items:** List household tools and appliances for sharing.
- **Borrow Requests:** Send requests to borrow available items.
- **Request Management:** Owners can approve or reject borrow requests.
- **Payment Tracking:** Track payment status for approved borrowings.
- **Chat System:** Communicate with other users.
- **Ratings:** Rate experiences after borrowing and returning items.
- **My Items & My Borrowings:** Manage listed items and borrowing activities.

## 🛠️ Technologies Used

| Category | Technologies |
|---|---|
| Frontend | HTML, CSS, JavaScript |
| Backend | PHP |
| Database | MySQL |
| Deployment | Render |
| Database Hosting | Railway |
| Version Control | Git & GitHub |
| CI/CD | GitHub Actions |

## ⚙️ Installation and Setup

1. Clone the repository:

   ```bash
   git clone https://github.com/jafrinjeniferk/Eco-Share.git
   ```

2. Navigate to the project folder:

   ```bash
   cd Eco-Share
   ```

3. Place the project inside your XAMPP `htdocs` directory.

4. Start Apache and MySQL using XAMPP.

5. Create a MySQL database named `eco_share`.

6. Import the required database tables.

7. Configure your database connection in `db.php`.

8. Open the application:

   ```text
   http://localhost/Eco-Share/
   ```

## 📂 Project Structure

```text
Eco-Share/
│
├── index.php
├── register.php
├── dashboard.php
├── items.php
├── add-item.php
├── my-items.php
├── requests.php
├── borrowings.php
├── chat.php
├── rate.php
├── db.php
│
├── css/
├── js/
│
├── .github/
│   └── workflows/
│       └── php-check.yml
│
└── Dockerfile
```

## 🚀 Deployment

- **Live Application:** https://eco-share-rvcn.onrender.com/
- **Database Hosting:** Railway
- **Application Hosting:** Render
- **Automated PHP Syntax Checks:** GitHub Actions

## 🎯 Project Objective

To build a convenient and sustainable community-sharing platform where people can access the tools and appliances they need without purchasing everything individually.

---

**Developed by Jafrin Jenifer K** 💚
