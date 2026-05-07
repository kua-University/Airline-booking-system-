# Airline Booking System

A web-based airline booking system built with PHP, JavaScript, HTML, and CSS. It provides passenger authentication, flight search, bookings management, payment handling, and admin dashboards.

## Features

- Passenger registration, login, profile, and logout
- Flight search and management
- Booking creation, cancellation, delay handling, and listings
- Payment processing and verification
- Admin dashboard for managing flights and bookings
- Basic statistics and reporting

## Tech Stack

- PHP (API endpoints)
- MySQL (database)
- JavaScript (frontend logic)
- HTML/CSS (UI)
- XAMPP/Apache (local server)

## Project Structure

- api/: Backend endpoints grouped by domain
- includes/: Shared auth and helper functions
- index.html: Main UI entry point
- script.js: Frontend logic
- style.css: UI styling
- schema.sql: Database schema
- test_db.php: Database connection test

## Setup

1. Install XAMPP and start Apache + MySQL.
2. Create a database and import schema.sql.
3. Update database credentials in api/config/database.php.
4. Open http://localhost/airline_booking_system/ in your browser.

## Usage

- Register a passenger account.
- Search for flights and create bookings.
- Manage bookings from the "My Bookings" section.
- Admins can manage flights and view statistics via admin endpoints.

## API Endpoints (Examples)

- api/passengers/register.php
- api/passengers/login.php
- api/flights/search.php
- api/bookings/create.php
- api/payments/process.php
- api/admin/dashboard.php

## Group Members

- Name: kibrealem gebretnsae    ugr/188315/16   section 2
- Name: Kokob hailay            ugr/188347/16   section 2
- Name: tesfay nguse            ugr/187896/16   section 2
- Name: yeabsra shimels         ugr/188803/16   section 2
- Name: rebyu dejene            ugr/188592/16   section 1
- Name: adiyam weldu            ugr/187826/16   section 1
- Name: biruk hiluf             ugr/187954/16   section 1