# GitHub Clone

A pixel-perfect GitHub clone built with HTML, CSS, JavaScript, PHP, and MySQL for educational purposes.

## Features

- Landing page with GitHub-like design
- Authentication system (sign up, sign in, forgot password)
- Google Sign-In integration (simulated)
- User dashboard with repositories, stars, and activity
- Repository view with code, issues, and metadata
- Responsive design that works on mobile and desktop
- Secure password hashing with PHP's password_hash()
- CSRF protection

## Installation

1. Clone or download this project to your web server directory
2. Import the `github_clone.sql` file into your MySQL database
3. Update the database credentials in `config.php` if needed
4. Access the application through your web server

## File Structure

- `index.php` - Landing page
- `auth.php` - Authentication page (sign in, sign up, forgot password)
- `dashboard.php` - User dashboard
- `repo.php` - Repository view
- `config.php` - Database configuration and utility functions
- `github_clone.sql` - Database schema and sample data
- `README.md` - This file

## Database

The application uses a MySQL database with the following tables:

- `users` - User accounts
- `repositories` - Repository information
- `branches` - Repository branches
- `commits` - Commit history
- `issues` - Repository issues
- `comments` - Issue comments
- `stars` - Repository stars
- `forks` - Repository forks
- `password_reset_tokens` - Password reset tokens

## Security Features

- Password hashing with `password_hash()`
- CSRF protection
- SQL injection prevention with prepared statements
- XSS prevention with output sanitization
- Session management

## Limitations

This is an educational project and has some limitations:

- Google Sign-In is simulated rather than fully implemented
- File uploads are not implemented
- Real-time features are not implemented
- Email functionality is simulated

## License

This project is for educational purposes only.