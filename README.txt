EXPLORESL — LOCAL SETUP

Requirements: XAMPP with Apache, PHP and MySQL.
1. Extract the ExploreSL folder into C:\xampp\htdocs\
2. Open XAMPP Control Panel and start Apache and MySQL.
3. Visit http://localhost/phpmyadmin
4. Import ExploreSL/database/exploresl_db.sql (the script creates the database).
5. Visit http://localhost/ExploreSL/

DATABASE CONFIGURATION
Edit config.php if your MySQL username/password differs from XAMPP defaults.

ADMIN ACCOUNT
For safety, the SQL file does not create a public default administrator password.
Register a normal account through the website, then run this SQL in phpMyAdmin, replacing the email:
UPDATE users SET role='admin' WHERE email='your-email@example.com';
Log out and log back in. The Admin dashboard is then available at /ExploreSL/admin/dashboard.php.

DESTINATION CONTACT DETAILS
The destinations table includes full_address, contact_name, phone, email, website, social_media and map_link. Admins can add these through Admin > Manage destinations. The starter data intentionally leaves phone/email blank rather than publishing invented or unverified contacts. Add only contact details confirmed by the destination, its official management body, or a recognised operator. Identify whose phone/email is being shown.

NOTES
This is an educational starter project, not a production-ready travel booking system. Review and test all features before submission. Add CSRF protection, stronger admin workflows, pagination, password reset and verified local content before any public deployment. Contact details, opening hours, safety and access can change; confirm directly before travelling.

DESIGN UPDATE (November 2026)
The interface has been refreshed with a luxury travel visual direction:
- Midnight navy, ocean blue, champagne gold and warm neutral palette.
- Responsive sticky navigation with a mobile menu.
- New photo-led homepage, destination search and featured destination layout.
- Refined cards, page headers, forms, dashboard panels and footer styling.
- Existing PHP page routes, authentication, database queries and MySQL schema have been retained.

The homepage uses externally hosted Unsplash photography for its large decorative backgrounds. An internet connection is required to load those background photos. Destination card images continue to use the image paths stored in the database; upload local images through the existing admin workflow for reliable offline use.

To run: copy the ExploreSL folder into XAMPP's htdocs directory, start Apache and MySQL, import database/exploresl_db.sql into phpMyAdmin, check the database credentials in includes/db.php (and config.php if used), then open http://localhost/ExploreSL/.
