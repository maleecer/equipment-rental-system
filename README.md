# 🏢 Equipment Rental Management System

A comprehensive web-based equipment rental management system built with PHP, MySQL, and modern web technologies. This system provides a complete solution for managing equipment inventory, customer data, rental transactions, and business analytics.

## 🌟 Features

### 📊 Dashboard & Analytics
- **Real-time Statistics**: Live overview of rental metrics, revenue, and equipment status
- **Revenue Tracking**: Daily, monthly, and total revenue calculations in Sri Lankan Rupees (Rs.)
- **Equipment Status**: Visual representation of available, rented, and maintenance equipment
- **Overdue Monitoring**: Automatic tracking and notifications for overdue rentals

### 🛠️ Equipment Management
- **Inventory Tracking**: Complete equipment database with categories and descriptions
- **Availability Status**: Real-time tracking (Available, Rented, Maintenance, Discontinued)
- **Category Organization**: Structured equipment categorization system
- **Daily Rate Management**: Flexible pricing in Sri Lankan Rupees
- **Maintenance Scheduling**: Equipment maintenance status tracking

### 👥 Customer Management
- **Customer Database**: Comprehensive customer information management
- **Contact Information**: Phone, email, and address tracking
- **Rental History**: Complete rental transaction history per customer
- **Customer Search**: Advanced search and filtering capabilities

### 🤝 Rental Operations
- **Rental Creation**: Streamlined rental transaction processing
- **Due Date Management**: Automatic due date calculations and tracking
- **Status Tracking**: Active, Overdue, and Returned rental statuses
- **Return Processing**: Complete return workflow with condition notes
- **Late Fee Calculation**: Automatic overdue fee computation

### 🎨 Modern User Interface
- **Responsive Design**: Mobile-first, responsive layout for all devices
- **Dark/Light Mode**: User-selectable theme preferences
- **Intuitive Navigation**: Clean, modern interface design
- **Real-time Updates**: Dynamic content updates without page refresh
- **Professional Styling**: Modern CSS with smooth animations and transitions

### 🔐 Security & Authentication
- **User Authentication**: Secure login system
- **Session Management**: Proper session handling and security
- **Input Validation**: Comprehensive server-side and client-side validation
- **SQL Injection Protection**: Prepared statements and parameterized queries

## 🛠️ Technology Stack

### Backend
- **PHP 8.0+**: Server-side scripting
- **MySQL**: Database management
- **PDO**: Database abstraction layer for security

### Frontend
- **HTML5**: Modern markup
- **CSS3**: Advanced styling with CSS Grid and Flexbox
- **JavaScript (ES6+)**: Interactive functionality
- **Font Awesome**: Professional icon library

### Features
- **Responsive Design**: Mobile-first approach
- **Theme Support**: Dark/Light mode toggle
- **Print Optimization**: Print-friendly layouts
- **Cross-browser Compatibility**: Works on all modern browsers

## 📁 Project Structure

```
equipment-rental-system/
├── 📁 admin/                 # Admin utilities and setup
│   └── setup.php            # Database setup and initialization
├── 📁 config/                # Configuration files
│   ├── config.php           # Application configuration
│   └── db_connection.php    # Database connection settings
├── 📁 includes/              # Reusable components
│   ├── auth.php             # Authentication functions
│   ├── functions.php        # Common utility functions
│   ├── header.php           # Common header template
│   └── footer.php           # Common footer template
├── 📁 pages/                 # Main application pages
│   ├── customers.php        # Customer management
│   ├── equipment.php        # Equipment management
│   ├── equipment_rentals.php # Rental transactions
│   ├── equipment_returns.php # Return processing
│   ├── login.php            # User authentication
│   └── logout.php           # Session termination
├── 📁 public/                # Public assets
│   └── 📁 assets/
│       ├── 📁 css/
│       │   └── styles.css   # Main stylesheet
│       └── 📁 js/
│           └── main.js      # JavaScript functionality
├── 📄 database_schema.sql   # Database structure
├── 📄 index.php            # Main dashboard
└── 📄 README.md            # Documentation
```

## 🚀 Installation & Setup

### Prerequisites
- **PHP 8.0+** with PDO extension
- **MySQL 5.7+** or **MariaDB 10.3+**
- **Web Server** (Apache, Nginx, or PHP built-in server)

### Installation Steps

1. **Clone the Repository**
   ```bash
   git clone https://github.com/yourusername/equipment-rental-system.git
   cd equipment-rental-system
   ```

2. **Database Setup**
   - Create a MySQL database
   - Import the database schema:
   ```bash
   mysql -u username -p database_name < database_schema.sql
   ```

3. **Configuration**
   - Update database connection settings in `config/db_connection.php`
   - Configure application settings in `config/config.php`

4. **Web Server Setup**
   - For Apache/Nginx: Point document root to the project folder
   - For development: Use PHP built-in server
   ```bash
   php -S localhost:8000
   ```

5. **Access the Application**
   - Open browser and navigate to your configured URL
   - Default access: `http://localhost:8000`

## 💾 Database Schema

The system uses a well-structured MySQL database with the following main tables:

- **`categories`**: Equipment categorization
- **`equipment`**: Equipment inventory and details
- **`customers`**: Customer information management
- **`rentals`**: Rental transaction records

### Key Features:
- **Foreign Key Constraints**: Ensures data integrity
- **Automatic Timestamps**: Created and updated tracking
- **Enum Fields**: Controlled status values
- **Decimal Precision**: Accurate financial calculations

## 📱 Responsive Design

The system is built with a mobile-first approach:
- **Mobile Devices**: Optimized for phones and tablets
- **Desktop**: Full-featured desktop experience
- **Print-friendly**: Optimized layouts for printing reports
- **Accessibility**: WCAG compliance considerations

## 🎨 Theme Support

### Light Mode (Default)
- Clean white background
- Professional black text
- Subtle shadows and borders

### Dark Mode
- Dark background for reduced eye strain
- Light text for contrast
- Consistent design elements

## 🔧 Customization

### Adding New Features
The modular structure allows easy extension:
- Add new pages in the `pages/` directory
- Include common functions in `includes/functions.php`
- Extend CSS in `public/assets/css/styles.css`

### Configuration Options
- Database settings: `config/db_connection.php`
- Application settings: `config/config.php`
- UI customization: CSS variables in `styles.css`

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## 📝 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🆘 Support

For support and questions:
- Create an issue in the GitHub repository
- Check the documentation in the `docs/` folder
- Review the code comments for implementation details

## 🏆 Acknowledgments

- Font Awesome for professional icons
- Modern CSS Grid and Flexbox for responsive layouts
- PHP community for best practices and security guidelines

---

**Made with ❤️ for efficient equipment rental management**
