# NCSHS Clinic Management System

A web-based clinic management system developed for **Naga City Science High School (NCSHS)**. The system helps manage student health profiles, clinic visits, medical consultations, treatments, nutritional records, medicine requests, prescriptions, and medicine inventory.

## 1. Project Structure

The project uses a flat PHP file structure, with an `assets` folder for images.

```text
clinic/
│
├── assets/
│   └── NCSHS logo.png
│
├── app.js
├── bootstrap.php
├── C2D_4th_Ver.sql
├── C2E_4th_Ver.sql
├── C2F_sequences.sql
├── C2G_sequences_students.sql
├── config.php
├── db.php
├── dispense.php
├── helpers.php
├── index.php
├── inventory.php
├── layout.php
├── repo_inventory.php
├── repo_lookup.php
├── repo_students.php
├── repo_visits.php
├── student_form.php
├── student_view.php
├── students.php
├── style.css
├── visit_new.php
├── visit_view.php
├── visits.php
└── README.md
```

## 2. System Requirements

Install the following software before running the application:

| Software | Purpose |
|---|---|
| XAMPP | Runs Apache and PHP |
| Oracle Database XE / Oracle Database Free | Stores clinic records |
| Oracle Instant Client | Provides Oracle client libraries |
| PHP OCI8 Extension | Connects PHP to Oracle Database |
| Oracle SQL Developer or SQL*Plus | Executes database scripts |
| Web Browser | Accesses the application |

**Database compatibility**

The database scripts were originally developed for Oracle Database 10g XE. The project can also be configured to use newer Oracle Database versions, provided that the SQL scripts execute successfully and the PHP Oracle connection is configured correctly.

You may use:

- Oracle Database 10g XE
- Oracle Database 11g XE
- Oracle Database 18c XE
- Oracle Database 21c XE
- Oracle Database 19c or newer editions
- Oracle Database Free releases

Newer versions are recommended for new installations. Oracle Database Free is the newer free database offering.

**Important:** Newer Oracle versions generally support older Oracle SQL syntax, but the database scripts should still be tested on the selected version before using the application. Some version-specific adjustments may be necessary.

## 3. Install XAMPP

XAMPP provides the Apache web server and PHP runtime.

1. Visit the [official XAMPP website](https://www.apachefriends.org/download.html).
2. Download the Windows installer.
3. Run the installer.
4. Install XAMPP in the default directory:

   `C:\xampp`

5. Open the XAMPP Control Panel.
6. Start **Apache**.

You do not need to start MySQL because this application uses Oracle Database.

## 4. Install Oracle Database

You can use Oracle Database XE or a newer Oracle Database version.

### Option A: Oracle Database XE

If you want to use the original database version:

1. Download Oracle Database XE from the [Oracle Database downloads page](https://www.oracle.com/database/technologies/xe-downloads.html).
2. Follow the installation instructions.
3. Set your database administrator password.
4. Make sure the Oracle database and listener services are running.

### Option B: Newer Oracle Database versions

If you prefer a newer version:

1. Visit the [Oracle Database downloads page](https://www.oracle.com/database/technologies/).
2. Select an available version, such as Oracle Database 19c, 21c XE, or Oracle Database Free.
3. Download the Windows installation package when available.
4. Follow Oracle's installation instructions.
5. Configure your database administrator password.
6. Make sure the database and listener services are running.

For a local installation, the connection details commonly look like:

```text
Host: localhost
Port: 1521
```

The SID or service name depends on the Oracle version and installation. For example:

```text
XE
```

or:

```text
FREE
```

Use the actual service name configured on your computer.

## 5. Download and Install Oracle Instant Client

Oracle Instant Client allows PHP to communicate with Oracle Database without requiring the full Oracle client installation.

1. Visit the [official Oracle Instant Client download page](https://www.oracle.com/database/technologies/instant-client/downloads.html).
2. Select **Microsoft Windows (x64)** if your XAMPP and PHP installations are 64-bit.
3. Download the **Basic** package or **Basic Light** package.
4. Extract the downloaded ZIP file.
5. Move the extracted folder to a convenient location, for example:

   `C:\oracle\instantclient`

6. Add the Instant Client folder to the Windows system `PATH`:

   - Search for **Environment Variables** in Windows.
   - Open **Edit the system environment variables**.
   - Click **Environment Variables**.
   - Under System Variables, select `Path`.
   - Click **Edit**, then **New**.
   - Add the Instant Client directory:

     `C:\oracle\instantclient`

   - Save your changes.

7. Restart Windows or restart the applications that need to use the updated PATH.

### Choosing an Instant Client version

Choose an Oracle Instant Client version compatible with your Oracle Database version.

For example:

- Instant Client 19c can connect to Oracle Database 11.2 or newer.
- For Oracle Database 10g, an older compatible client such as Instant Client 12.1 may be required.

Using a newer Oracle Database does not mean that you must use an older Oracle Instant Client. The client and server versions can differ, provided they are supported by Oracle's client-server interoperability rules.

## 6. Enable PHP OCI8

PHP OCI8 is the PHP extension responsible for communicating with Oracle Database.

### Step 1: Check your PHP version

1. Open the XAMPP Control Panel.
2. Click **Shell**.
3. Execute:

```bash
php -v
```

Take note of your PHP version and architecture.

### Step 2: Download the compatible OCI8 extension

1. Visit the [PHP OCI8 installation guide](https://www.php.net/manual/en/oci8.installation.php).
2. Follow the Windows installation instructions.
3. Download the OCI8 DLL compatible with your PHP version, architecture, Thread Safety, and compiler build.

Do not download an arbitrary OCI8 DLL. It must match your XAMPP PHP installation.

### Step 3: Copy the extension

Copy the downloaded OCI8 DLL into:

`C:\xampp\php\ext`

### Step 4: Edit php.ini

1. Open:

   `C:\xampp\php\php.ini`

2. Search for the OCI8 extension configuration.
3. Add or enable the appropriate extension line using the actual DLL filename.

For example:

```ini
extension=php_oci8_12c.dll
```

The filename above is only an example. Use the DLL that matches your PHP installation. Only enable one OCI8 extension at a time.

### Step 5: Restart Apache

1. Open the XAMPP Control Panel.
2. Stop Apache.
3. Start Apache again.

### Step 6: Verify OCI8

Create a temporary PHP file inside `C:\xampp\htdocs`:

```php
<?php
phpinfo();
?>
```

Open:

`http://localhost/phpinfo.php`

Search for **OCI8**.

If the OCI8 section appears, the extension has been loaded successfully.

Delete `phpinfo.php` after checking.

## 7. Download the Project from GitHub

1. Open the GitHub repository.
2. Click the green **Code** button.
3. Select **Download ZIP**.
4. Extract the downloaded ZIP file.

Alternatively, use Git:

```bash
git clone YOUR_REPOSITORY_URL
```

Replace `YOUR_REPOSITORY_URL` with the actual repository URL.

## 8. Place the Project Inside htdocs

Move the extracted project folder into:

`C:\xampp\htdocs\`

For example:

```text
C:\xampp\htdocs\
└── clinic\
    ├── assets\
    ├── app.js
    ├── bootstrap.php
    ├── config.php
    ├── db.php
    ├── index.php
    ├── README.md
    └── ...
```

Keep the existing filenames and folder structure unchanged.

## 9. Create and Set Up the Database

Before opening the application, prepare the Oracle database.

1. Open Oracle SQL Developer or SQL*Plus.
2. Connect to your Oracle Database using the appropriate database account.
3. Create or select the schema that will contain the clinic database tables.
4. Make sure the account has permission to create tables, sequences, and other required database objects.

### Execute the SQL scripts in the correct order

Run the following scripts one at a time:

| Order | SQL Script | Purpose |
|---|---|---|
| 1 | `C2D_4th_Ver.sql` | Creates the database tables |
| 2 | `C2E_4th_Ver.sql` | Inserts the initial/sample records |
| 3 | `C2F_sequences.sql` | Creates the required sequences |
| 4 | `C2G_sequences_students.sql` | Creates the student-related sequences |

**Important:**

- Execute all four scripts in the same database schema.
- Follow the order shown above.
- Check the execution output for errors before proceeding.
- When using a newer Oracle Database version, verify that all tables, constraints, and sequences were created successfully.

## 10. Configure config.php

Open `config.php` in your code editor.

Review the database configuration and enter the correct connection information for your Oracle installation.

Check the following:

- Database username
- Database password
- Host
- Port
- SID or service name

For a local Oracle installation, the host and port commonly use:

```text
Host: localhost
Port: 1521
```

Use the actual SID or service name configured during your Oracle Database installation.

Make sure `config.php` and the database connection files are configured consistently.

**Security reminder:** Never upload actual database passwords or private credentials to a public GitHub repository. Use placeholders or a separate local configuration file for sensitive information.

## 11. Run the Application

Once the software, database, and PHP configuration are ready:

1. Open the XAMPP Control Panel.
2. Start Apache.
3. Make sure Oracle Database and its listener are running.
4. Open your browser.
5. Visit:

   `http://localhost/clinic/`

The NCSHS Clinic dashboard should appear.

If you renamed the project folder, replace `clinic` in the URL with the actual folder name.

## 12. Troubleshooting

| Problem | Possible Solution |
|---|---|
| Apache will not start | Check whether another application is using port 80 or 443. |
| OCI8 extension is not loaded | Check the OCI8 entry in `php.ini` and verify that the correct DLL is in the PHP extension folder. |
| Unable to load OCI8 DLL | Check PHP version, architecture, Thread Safety, compiler compatibility, and Instant Client installation. |
| Oracle client library cannot be found | Verify that the Instant Client directory is included in the Windows system PATH. |
| ORA-12541: TNS:no listener | Check whether the Oracle listener is running and verify the connection port. |
| ORA-12514: Listener does not know service | Verify the service name in the database configuration. |
| ORA-01017: Invalid username/password | Check the username and password in `config.php`. |
| ORA-00942: Table or view does not exist | Verify that the SQL scripts were executed in the correct schema. |
| Blank page or PHP error | Check the Apache/PHP error logs for the actual error message. |

## 13. Important Reminders

- This application uses Oracle Database, not XAMPP's MariaDB/MySQL.
- Oracle Instant Client and PHP OCI8 are required for PHP-to-Oracle connectivity.
- The SQL scripts must be executed before using the application.
- Keep the SQL scripts in their original execution order.
- Do not rename project files unless you also update the files that reference them.
- Back up the database before modifying its tables or records.
- The application is intended for local development and demonstration. Additional security and deployment configurations are needed before production use.

## Technologies Used

- PHP
- HTML
- CSS
- JavaScript
- Oracle Database
- Oracle Instant Client
- PHP OCI8
- XAMPP (Apache)

---

**NCSHS Clinic Management System**

Developed as an academic project for Naga City Science High School.
