# Contributing to Equipment Rental Management System

Thank you for your interest in contributing to the Equipment Rental Management System! This document provides guidelines and information for contributors.

## 🤝 How to Contribute

### Reporting Issues
1. **Check existing issues** to avoid duplicates
2. **Use descriptive titles** that clearly explain the problem
3. **Provide detailed information**:
   - Steps to reproduce the issue
   - Expected vs actual behavior
   - Screenshots if applicable
   - Browser and PHP version information

### Suggesting Features
1. **Check existing feature requests** first
2. **Clearly describe the feature** and its benefits
3. **Explain the use case** and why it's needed
4. **Consider the scope** - keep it focused and manageable

### Code Contributions

#### Before You Start
1. **Fork the repository** to your GitHub account
2. **Clone your fork** locally
3. **Create a feature branch** from `main`
   ```bash
   git checkout -b feature/your-feature-name
   ```

#### Development Guidelines

##### Code Style
- **PHP**: Follow PSR-12 coding standards
- **HTML**: Use semantic HTML5 elements
- **CSS**: Use consistent naming conventions (BEM methodology preferred)
- **JavaScript**: Use ES6+ features where supported
- **Indentation**: Use 4 spaces for PHP, 2 spaces for HTML/CSS/JS

##### Best Practices
- **Security First**: Always use prepared statements for database queries
- **Validation**: Implement both client-side and server-side validation
- **Error Handling**: Use try-catch blocks and meaningful error messages
- **Comments**: Add clear comments for complex logic
- **Functions**: Keep functions small and focused on single responsibility

##### Database Changes
- **Schema Changes**: Update `database_schema.sql` with any database modifications
- **Migrations**: Consider backward compatibility
- **Data Integrity**: Maintain foreign key relationships

#### Testing Your Changes
1. **Test all functionality** affected by your changes
2. **Test on different screen sizes** (mobile, tablet, desktop)
3. **Test both light and dark modes**
4. **Verify database operations** work correctly
5. **Check for PHP errors** and warnings

#### Submitting Changes
1. **Commit your changes** with clear, descriptive messages
   ```bash
   git commit -m "Add customer search functionality to improve user experience"
   ```
2. **Push to your fork**
   ```bash
   git push origin feature/your-feature-name
   ```
3. **Create a Pull Request** with:
   - Clear title and description
   - List of changes made
   - Screenshots if UI changes are involved
   - Any breaking changes noted

## 📝 Development Setup

### Local Environment
1. **PHP 8.0+** with required extensions
2. **MySQL 5.7+** or MariaDB 10.3+
3. **Web server** (Apache, Nginx, or PHP built-in)

### Installation
```bash
# Clone your fork
git clone https://github.com/yourusername/equipment-rental-system.git
cd equipment-rental-system

# Set up database
mysql -u username -p database_name < database_schema.sql

# Configure database connection
cp config/db_connection.php.example config/db_connection.php
# Edit the file with your database credentials

# Start development server
php -S localhost:8000
```

## 🎯 Areas for Contribution

### High Priority
- **PDF Report Generation**: Implement comprehensive reporting features
- **Advanced Search**: Enhanced filtering and search capabilities
- **Email Notifications**: Automated email alerts for overdue rentals
- **Backup System**: Database backup and restore functionality

### Medium Priority
- **API Development**: RESTful API for mobile app integration
- **Advanced Analytics**: More detailed business intelligence features
- **Multi-language Support**: Internationalization features
- **User Roles**: Different permission levels for users

### Nice to Have
- **Mobile App**: Native or PWA mobile application
- **Payment Integration**: Online payment processing
- **Inventory Alerts**: Low stock notifications
- **Barcode Scanning**: Equipment identification via barcodes

## 🔍 Code Review Process

### What We Look For
- **Functionality**: Does the code work as intended?
- **Security**: Are there any security vulnerabilities?
- **Performance**: Is the code efficient and optimized?
- **Maintainability**: Is the code readable and well-structured?
- **Compatibility**: Does it work across different browsers and devices?

### Review Timeline
- **Initial Review**: Within 2-3 days
- **Feedback Incorporation**: Ongoing discussion
- **Final Approval**: Based on code quality and testing

## 📋 Pull Request Checklist

Before submitting your PR, ensure:

- [ ] Code follows the established style guidelines
- [ ] All new features are properly tested
- [ ] Database schema is updated if needed
- [ ] Documentation is updated for new features
- [ ] No PHP errors or warnings are generated
- [ ] Responsive design works on all screen sizes
- [ ] Both light and dark themes work correctly
- [ ] Security best practices are followed
- [ ] Performance impact is minimal

## 🚀 Getting Help

### Resources
- **Project Documentation**: Check the README.md file
- **Code Examples**: Review existing code for patterns
- **Issue Discussions**: Participate in GitHub issue discussions

### Contact
- **GitHub Issues**: For bug reports and feature requests
- **Discussions**: For general questions and brainstorming
- **Code Review**: Submit PRs for detailed feedback

## 🏆 Recognition

Contributors will be:
- **Listed in CONTRIBUTORS.md** (if file exists)
- **Mentioned in release notes** for significant contributions
- **Credited in commit history** with proper attribution

## 📜 Code of Conduct

### Our Standards
- **Be Respectful**: Treat all contributors with respect and kindness
- **Be Constructive**: Provide helpful feedback and suggestions
- **Be Collaborative**: Work together towards common goals
- **Be Patient**: Understand that everyone has different skill levels

### Unacceptable Behavior
- Personal attacks or harassment
- Discriminatory language or behavior
- Publishing private information without consent
- Any conduct that creates an unwelcoming environment

---

Thank you for contributing to the Equipment Rental Management System! Your efforts help make this project better for everyone. 🙏
