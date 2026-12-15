
<!-- ZAIKAA RESTAURANT – TABLE BOOKING SYSTEM -->
Database Name: zaikaa_db

Build a smart and secure restaurant table reservation system.

The booking form should start with table options: Single Person, Couple, 2 Seats, 3 Seats, Overall Table, 2 Tables, 3 Tables, and Customize for Party.
<!-- colour theme -->

Use only these main colours throughout the booking system:

Dark Green (#12372A), Golden (#D4AF37), Cream (#FFF8E7), White (#FFFFFF), Light Green (#E8F0E9), Red (#D9534F), and Dark Text (#292321).

Use dark green for main headings, golden for buttons and highlights, cream for page backgrounds, white for forms and cards, green for available tables, and red for booked tables.


<!-- book-table-section -->

Create a beautiful book table section with a heading (Book Your Table) in dark green colour, font size 35px, and font family Georgia.

Below this heading write a description (Reserve your favorite table at Zaikaa Restaurant and enjoy delicious food with your family and friends.) in grey colour, font size 14px, and text align center.

Create a beautiful customer information form with a white background, padding 35px, border radius 8px, and box shadow.

Add a heading (Enter Your Information) with font size 25px, colour dark green, and font weight bold.

Add a Full Name field with placeholder (Enter Your Full Name), a Phone Number field with placeholder (Enter Your Phone Number), a Booking Date field to select the reservation date, and a Booking Time field to select the dining time.

All fields should have proper labels, white backgrounds, golden borders, and required validation.

Below the form add a button (Next) with golden background, dark green text, font size 14px, and padding 13px 30px.

When customers fill in all information and click the Next button, save their details and open the table selection section.


<!-- table-selection-section -->

Create a simple and beautiful table selection section with a cream background. Add a heading (Select Your Table) in dark green colour, font size 32px, and font family Georgia.

Below the heading write a short description (Choose a table for your family and friends and enjoy your meal at Zaikaa Restaurant.) in grey colour and font size 14px.

Display 10 restaurant tables in a clean and simple grid layout with 3 or 4 tables in each row. Show every table inside a neat white card with a small table image or simple table design. Add the table number and seating capacity below each table.

Table 1 and Table 2 should have 2 seats, Table 3, Table 4, and Table 5 should have 4 seats, Table 6 and Table 7 should have 6 seats, Table 8 and Table 9 should have 8 seats, and Table 10 should have 10 seats.

Show available tables in green, booked tables in red, and the selected table in golden colour. Add a small colour guide above the table cards.

Customers can click any available table to select it. Show the selected table number and seating capacity below the grid.

Add a button (Next) with golden background, dark green text, and padding 12px 25px. When customers select an available table and click Next, save the selected table and open the food menu section.

Keep the complete design simple, clean, attractive, and easy to use on desktop, tablet, and mobile screens.

FOOD MENU SECTION

Create a beautiful food menu section with a cream background and a heading (Our Delicious Food Menu) in dark green colour, font size 35px, and font family Georgia.

Below this heading write a description (Choose your favorite dishes from our delicious food collection and enjoy a wonderful dining experience.) in grey colour and font size 14px.

Create separate food categories with attractive food cards. Add Pizza, Burgers, Fast Food, BBQ, Chinese Food, Pakistani Food, Drinks, and Desserts as separate sections.

Add matching food images, food names, short descriptions, and prices in every card. Use white card backgrounds, golden highlights, dark green headings, and attractive food images.

Every food card should have a quantity selection option and an Add to Cart button with golden background and dark green text.

Customers should be able to select different food items and add them to their cart.

FOOD CART SECTION

Create a beautiful shopping cart section with a heading (Your Selected Food) in dark green colour and font size 28px.

Display all selected food items with their images, names, quantities, individual prices, and total price.

Allow customers to increase quantities, decrease quantities, and remove food items from the cart.

Add a message (You Can Also Book Your Table Without Ordering Food) for customers who do not want to order food.

Add a button (Skip Food Menu) for customers who only want to reserve a table.

Below the cart add a button (Next – Confirm Booking) with golden background, dark green text, and border radius 4px.

FINAL BOOKING CONFIRMATION SECTION

Create a beautiful booking confirmation section with a cream background and a heading (Confirm Your Booking) in dark green colour, font size 35px, and font family Georgia.

Below this heading write a description (Please check your booking details before completing your reservation.)

Create a white confirmation card with a heading (Your Booking Details).

Display the customer full name, phone number, booking date, booking time, selected table number, seating capacity, selected food items, food quantities, and total food price.

Add a button (Confirm Your Booking) with golden background, dark green text, and padding 13px 30px.

When customers click this button, check table availability again and save all booking information in the database. Do not allow duplicate bookings for the same table at overlapping reservation times.

After successful booking, generate a unique booking number and open the final receipt section.

FINAL BOOKING RECEIPT SECTION

Create a beautiful and professional booking receipt with a white background and golden border.

At the top display the restaurant name (ZAIKAA RESTAURANT) in dark green colour, font size 28px, and font family Georgia.

Below the restaurant name write (Thank You For Choosing Us) in golden colour.

Display a success message (Your Table Has Been Successfully Booked!).

Below this message write (Thank you for booking! Please save or print your confirmation.)

Show all booking details including booking number, customer name, phone number, booking date, booking time, selected table, seating capacity, selected food items, quantities, and total amount.

If the customer has not selected any food, display (Table Reservation Only).

Add a button (Print Receipt) with golden background and dark green text to print the complete booking receipt.

Add another button (Back to Home) with dark green background and white text.

BOOKING SYSTEM FUNCTIONALITY

Connect the complete booking system with the database named zaikaa_db.

Save customer information, booking date, booking time, selected table, and food order in the database.

Keep customer information saved while moving from the information form to table selection, food menu, and final confirmation.

Check table availability according to the selected date and time.

Do not allow customers to book an already reserved table during overlapping times.

Allow customers to skip food ordering and book only a table.

Generate a unique booking number for every successful reservation.

Show the final receipt only after the booking information has been saved successfully in the database.

Make every button work correctly and make the complete booking process simple and easy for customers.

5. Database – zaikaa_db

Use the existing MySQL database zaikaa_db and create the following tables:

1. table_options

Store table categories and seating options using these columns: id INT AUTO_INCREMENT PRIMARY KEY, table_name VARCHAR(100), seats INT, table_count INT, is_custom TINYINT(1), status TINYINT(1), and created_at DATETIME.

2. bookings

Store customer reservation details using: id INT AUTO_INCREMENT PRIMARY KEY, booking_code VARCHAR(50) UNIQUE, customer_name VARCHAR(150), phone VARCHAR(20), ip_address VARCHAR(45), table_option_id INT, custom_persons INT, booking_date DATE, booking_time TIME, status VARCHAR(30), session_id VARCHAR(128), created_at DATETIME, and updated_at DATETIME.

3. reserved_slots

Manage booked tables and unavailable time slots using: id INT AUTO_INCREMENT PRIMARY KEY, booking_id INT, booking_date DATE, booking_time TIME, table_option_id INT, reserved_count INT, status VARCHAR(20), and created_at DATETIME.

4. booking_requests

Store customer booking change and cancellation requests using: id INT AUTO_INCREMENT PRIMARY KEY, booking_id INT, customer_name VARCHAR(150), phone VARCHAR(20), request_type VARCHAR(30), message TEXT, status VARCHAR(30), created_at DATETIME, and updated_at DATETIME.

5. booking_sessions

Manage customer sessions using: id INT AUTO_INCREMENT PRIMARY KEY, session_id VARCHAR(128) UNIQUE, ip_address VARCHAR(45), created_at DATETIME, expires_at DATETIME, and status TINYINT(1). Automatically expire sessions after 60 minutes.

6. booking_settings

Store restaurant settings using: id INT AUTO_INCREMENT PRIMARY KEY, setting_key VARCHAR(100) UNIQUE, setting_value VARCHAR(255), and updated_at DATETIME.

Also create a restaurant_tables table to store the 10 individual restaurant tables with their table numbers, seating capacities, and active status.

Create a menu_items table to store food names, descriptions, images, categories, prices, and availability.

Create a booking_food_items table to store selected food items, booking IDs, quantities, item prices, and subtotals.

Connect all tables properly using primary keys and foreign keys.



<!-- 
After selecting a table, users must choose their preferred booking date and time. Show already reserved dates and time slots, and make unavailable slots unselectable. Display this warning in red: "Please select another date or time for booking this table."

Then ask for the customer's full name and phone number.

When the customer clicks "Book Your Table", verify their IP address against the database. If the IP address has already made a booking, do not allow another reservation. If the IP address is new, save the booking successfully and display a confirmation message: "Thank you for booking! Please save or print your confirmation."

Once the booking is successful, automatically redirect the customer to the Home Page.

Also, add a message box on the Home Page for customers to request booking changes or cancellations.

Automatically reset session IDs every hour to allow fresh booking sessions for new users. Keep all existing bookings strong in the database. Ensure duplicate bookings are blocked, dates and times are checked before saving, and all security checks happen on the backend.

When a customer books a table, show a red "BOOKED" label on that table so other customers can easily see it is unavailable. Show a green "AVAILABLE" label on tables that are free. Update table status automatically for all users. If a table is already booked for a selected date and time, other customers cannot book it. If a booking is cancelled, show the table as available again. Make sure all updates are saved in the database. -->


Create a database table named table_booking_attempts with fields: id (INT, AUTO_INCREMENT), signup_users_id (INT), ipaddress (VARCHAR), booking_time (TIMESTAMP), and booking_attempt (INT). When a customer books a table, check their IP address and existing booking records in the database. Allow only one confirmed booking per IP address. If the same IP tries to book another table, show an alert saying "You have already booked a table. Please try again later." and temporarily block that IP for 1 minute. If a customer tries to book more than 5 times within 1 minute, block their IP for 1 minute and show an alert saying "Please try again after 1 minute." If a table is successfully booked, display a red "BOOKED" label on that table for all other customers. Available tables should show a green "AVAILABLE" label. If a booking is cancelled, update its status and make the table available again if no other reservation exists. Apply all rate limits, duplicate booking checks, IP verification, and security rules on the backend. Keep all existing bookings safe in the database. Booking restrictions must not reset when the session expires.When a booked table's reservation time expires, automatically change its status from "BOOKED" to "AVAILABLE" so other customers can book it.