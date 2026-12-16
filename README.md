# NCSHS Clinic - PHP module (Oracle 10g XE)

All files sit in ONE flat folder. Extract the zip, put the files in a single folder
inside your web root (e.g. htdocs/clinic) and open http://localhost/clinic/index.php

Setup
1. Run in this order: C2D_4th_Ver.sql, C2E_4th_Ver.sql, C2F_sequences.sql, C2G_sequences_students.sql
2. Enable the oci8 extension in php.ini.
3. Edit config.php (DB_USER, DB_PASS, DB_DSN).

Files
- config.php        settings
- bootstrap.php     loaded by every page
- db.php            Oracle (OCI8) wrapper, transactions, sequences
- helpers.php       escaping, flash messages, CSRF, formatting
- repo_lookup.php / repo_visits.php / repo_inventory.php   data access
- layout.php        page header / footer
- repo_students.php   student profiles (save, validate, census)
- students.php, student_view.php, student_form.php   Student Health Profile pages
- index.php, visits.php, visit_new.php, visit_view.php, dispense.php, inventory.php   pages
- style.css, app.js
