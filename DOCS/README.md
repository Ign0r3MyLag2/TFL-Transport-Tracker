Project overiview - 

Thankyou for installing TFL-Transport-Tracker this project tries to bridge the gap between already avalible apps like train line with a more centralised TFL based web application

Requirements - 

XAMPP or Laragon
PHPMyAdmin
TFL API key
Mail server (Optional)

Instillation - 

1. Open XAMPP/Laragon and put all files in the HTDOCS or WWW folder
2. Open the database of your chosen host
3. Create a database called tfl-tickets
4. Once the database is created press import or any option to import a SQL file
5. Go into your HTDOCS/WWW then TFL-Transport-Tracker/include/private/SQL/tfl-tickets.sql and import that file to your database 
6. Once it is completed in your browser go to http://localhost/TFL-Transport-Tracker
7. Set up complete

Configeration - 

1. Go to HTDOCS/WWW then TFL-Transport-Tracker/include/private/db.php and enter your database username and password in the $dbUser and $dbPassword fields
2. Go to HTDOCS/WWW then TFL-Transport-Tracker/include/private/config.php and enter your TFL api key that can be got from https://api-portal.tfl.gov.uk
3. Go to HTDOCS/WWW then TFL-Transport-Tracker/include/private/mail_config.php and enter the details to your mail server to send recipts from

Known limits - 

- Some stations do not generate a fare but can still be booked
- Some regional stations may be missing
- Cannot make more then one booking at a time
- Can only book one ticket at a time
- Cannot select seats on trains

User Guide is here TFL Ticket Tracker\User Guide.md

To get help please email contact@ign0r3-solutions.com or go to www.ign0r3-solutions.com