# Personal Finance & Expense Tracker

A comprehensive personal finance management application built with PHP, MySQL, HTML, CSS, and Bootstrap 5.

![Dashboard Preview](assets/images/dashboard-preview.png)

## Features

- **Income & Expense Logging**: Track all your financial transactions with detailed categorization
- **Monthly Budget Management**: Set spending limits and monitor your progress
- **Category-wise Analysis**: Visualize spending patterns with interactive charts
- **Export Reports**: Download your financial data in CSV, PDF, or Excel formats
- **Beautiful Dark Theme**: Premium UI with glassmorphism effects and smooth animations
- **Responsive Design**: Works seamlessly on desktop, tablet, and mobile devices

## Tech Stack

| Component | Technology |
|-----------|------------|
| Frontend | HTML5, CSS3, Bootstrap 5.3 |
| Backend | PHP 8.0+ |
| Database | MySQL 8.0+ |
| Charts | Chart.js |
| Icons | Font Awesome 6 |
| Fonts | Google Fonts (Inter) |

## Database Schema

### Tables

1. **users** - User accounts and authentication
2. **transactions** - Income and expense records
3. **categories** - Transaction categorization
4. **budgets** - Monthly/weekly/yearly budget limits

### SQL Features

- Window Functions for running balances and monthly trends
- Views for aggregated data analysis
- Proper indexing for optimized queries

## Installation

### Prerequisites

- PHP 8.0 or higher
- MySQL 8.0 or higher
- Apache/Nginx web server
- Composer (optional, for dependencies)

### Setup Steps

1. **Clone or download the project**
   ```bash
   cd /path/to/your/webserver
   git clone <repository-url> expense_tracker
   ```

2. **Create the database**
   ```bash
   mysql -u root -p < sql/schema.sql
   ```

3. **Configure database connection**
   
   Edit `config/database.php` and update the credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   define('DB_NAME', 'expense_tracker');
   ```

4. **Start the PHP development server**
   ```bash
   php -S localhost:8000
   ```

5. **Access the application**
   
   Open your browser and navigate to: `http://localhost:8000`

## Project Structure

```
expense_tracker/
├── api/                    # API endpoints
│   ├── budget.php
│   ├── category.php
│   ├── export.php
│   └── transaction.php
├── assets/
│   ├── css/
│   │   ├── style.css       # Main styles
│   │   └── components.css  # Component styles
│   ├── images/
│   └── js/
│       └── app.js          # Main JavaScript
├── config/
│   └── database.php        # Database configuration
├── includes/
│   ├── header.php          # Page header/navigation
│   ├── footer.php          # Page footer/modals
│   └── session.php         # Session management
├── models/
│   ├── Budget.php
│   ├── Category.php
│   ├── Transaction.php
│   └── User.php
├── sql/
│   └── schema.sql          # Database schema
├── budgets.php             # Budget management page
├── categories.php          # Categories management
├── index.php               # Dashboard
├── login.php               # Login page
├── logout.php              # Logout handler
├── register.php            # Registration page
├── reports.php             # Financial reports
└── transactions.php        # Transactions list
```

## Usage

### Getting Started

1. Register a new account or login with existing credentials
2. Add your first transaction using the "Add Transaction" button
3. Set up budgets to track your spending limits
4. View reports to analyze your financial patterns

### Key Features

#### Dashboard
- Overview of total balance, income, and expenses
- Monthly trends chart
- Category breakdown pie chart
- Recent transactions list
- Budget status alerts

#### Transactions
- Filter by type, category, date range
- Search transactions
- Pagination for large datasets
- Quick edit and delete actions

#### Budgets
- Set monthly, weekly, or yearly budgets
- Category-specific or overall budgets
- Progress tracking with visual indicators
- Alerts when approaching limits

#### Reports
- Custom date range selection
- Multiple chart visualizations
- Export to CSV, PDF, or Excel

## API Endpoints

| Endpoint | Method | Description |
|----------|--------|-------------|
| `/api/transaction.php` | GET/POST | CRUD for transactions |
| `/api/category.php` | GET/POST | CRUD for categories |
| `/api/budget.php` | GET/POST | CRUD for budgets |
| `/api/export.php` | GET | Export reports |

## Security Features

- Password hashing with bcrypt
- PDO prepared statements (SQL injection prevention)
- Session-based authentication
- Input sanitization
- CSRF protection (recommended to add)

## Customization

### Changing Colors

Edit the CSS variables in `assets/css/style.css`:

```css
:root {
    --primary: #6366f1;
    --success: #10b981;
    --danger: #ef4444;
    /* ... */
}
```

### Adding New Categories

Default categories are defined in `sql/schema.sql`. You can also add custom categories through the Categories page in the application.

## Browser Support

- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)

## License

This project is for educational purposes. Feel free to use and modify as needed.

## Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

---

Built with ❤️ using PHP, MySQL, and Bootstrap
