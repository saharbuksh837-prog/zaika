ZAIKAA RESTAURANT – TABLE BOOKING SYSTEM

database name: zaika2_db

build a smart and secure restaurant table reservation system.

the booking form should start with table options: single person, couple, 2 seats, 3 seats, overall table, 2 tables, 3 tables, and customize for party.

<!-- colour theme -->

use only these main colours throughout the booking system:

dark green (#12372A), golden (#D4AF37), cream (#FFF8E7), white (#FFFFFF), light green (#E8F0E9), red (#D9534F), and dark text (#292321).

use dark green for main headings, golden for buttons and highlights, cream for page backgrounds, white for forms and cards, green for available tables, and red for booked tables.

<!-- book-table-section -->

create a beautiful book table section with a heading (book your table) in dark green colour, font size 35px, and font family georgia.

below this heading write a description (reserve your favorite table at zaikaa restaurant and enjoy delicious food with your family and friends.) in grey colour, font size 14px, and text align center.

create a beautiful customer information form with a white background, padding 35px, border radius 8px, and box shadow.

add a heading (enter your information) with font size 25px, colour dark green, and font weight bold.

add a full name field with placeholder (enter your full name), a phone number field with placeholder (enter your phone number), a booking date field to select the reservation date, and a booking time field to select the dining time.

all fields should have proper labels, white backgrounds, golden borders, and required validation.

below the form add a button (next) with golden background, dark green text, font size 14px, and padding 13px 30px.

when customers fill in all information and click the next button, save their details and open the table selection section.

<!-- table-selection-section -->

<!-- TABLE SELECTION SECTION – COMPLETELY NEW DESIGN -->

create a simple and beautiful table selection section with a cream background. add a heading (select your table) in dark green colour, font size 32px, and font family georgia.

below the heading write a short description (choose a table for your family and friends and enjoy your meal at zaikaa restaurant.) in grey colour and font size 14px.

<!-- NEW TABLE SELECTION LAYOUT -->

create a completely different and modern vertical table selection interface. do not use a restaurant floor plan, table images, food images, table icons, round table shapes, rectangular table shapes, or a normal card grid.

divide the section into two parts.

on the left side, display all 10 tables in a clean vertical numbered list with table number, seating capacity, and availability status.

on the right side, display a large elegant selection panel showing the currently selected table number, seating capacity, booking date, booking time, and availability status.

use thin golden borders, dark green text, cream backgrounds, and elegant spacing to create a premium restaurant booking appearance.

table 1 and table 2 should have 2 seats, table 3, table 4, and table 5 should have 4 seats, table 6 and table 7 should have 6 seats, table 8 and table 9 should have 8 seats, and table 10 should have 10 seats.

<!-- TABLE AVAILABILITY STATUS -->

show available tables in light green, booked tables in red, and the selected table in golden colour.

add a small colour guide above the table list.

when a customer successfully books a table, automatically show that specific table as booked in red for every visitor.

when a reservation is cancelled or its complete booking duration expires, automatically show that table as available in light green.

fetch the latest availability from the database according to the selected booking date and time.

do not allow customers to select booked tables or tables with overlapping reservations.

<!-- TABLE SELECTION FUNCTIONALITY -->

customers can click any available table from the vertical list to select it.

allow only one table to be selected at a time.

update the right-side selection panel immediately when a customer selects another table.

show the selected table number and seating capacity clearly.

add a button (next) with golden background, dark green text, and padding 12px 25px. when customers select an available table and click next, save the selected table and open the food menu section.

make the table selection design completely different from the previous restaurant booking design while keeping the same dark green and golden colour combination, headings, typography, and booking functionality.

<!-- food-menu-section -->

create a beautiful food menu section with a cream background and a heading (our delicious food menu) in dark green colour, font size 35px, and font family georgia.

below this heading write a description (choose your favorite dishes from our delicious food collection and enjoy a wonderful dining experience.) in grey colour and font size 14px.

create separate food categories with attractive food cards. add pizza, burgers, fast food, bbq, chinese food, pakistani food, drinks, and desserts as separate sections.

add matching food images, food names, short descriptions, and prices in every card. use white card backgrounds, golden highlights, dark green headings, and attractive food images.

every food card should have a quantity selection option and an add to cart button with golden background and dark green text.

customers should be able to select different food items and add them to their cart.

<!-- food-cart-section -->

create a beautiful shopping cart section with a heading (your selected food) in dark green colour and font size 28px.

display all selected food items with their images, names, quantities, individual prices, and total price.

allow customers to increase quantities, decrease quantities, and remove food items from the cart.

add a message (you can also book your table without ordering food) for customers who do not want to order food.

add a button (skip food menu) for customers who only want to reserve a table.

below the cart add a button (next – confirm booking) with golden background, dark green text, and border radius 4px.

<!-- final-booking-confirmation-section -->

create a beautiful booking confirmation section with a cream background and a heading (confirm your booking) in dark green colour, font size 35px, and font family georgia.

below this heading write a description (please check your booking details before completing your reservation.)

create a white confirmation card with a heading (your booking details).

display the customer full name, phone number, booking date, booking time, selected table number, seating capacity, selected food items, food quantities, and total food price.

add a button (confirm your booking) with golden background, dark green text, and padding 13px 30px.

when customers click this button, check table availability again and save all booking information in the database. do not allow duplicate bookings for the same table at overlapping reservation times.

after successful booking, generate a unique booking number and open the final receipt section.

<!-- final-booking-receipt-section -->

create a beautiful and professional booking receipt with a white background and golden border.

at the top display the restaurant name (zaikaa restaurant) in dark green colour, font size 28px, and font family georgia.

below the restaurant name write (thank you for choosing us) in golden colour.

display a success message (your table has been successfully booked!).

below this message write (thank you for booking! please save or print your confirmation.)

show all booking details including booking number, customer name, phone number, booking date, booking time, selected table, seating capacity, selected food items, quantities, and total amount.

if the customer has not selected any food, display (table reservation only).

add a button (print receipt) with golden background and dark green text to print the complete booking receipt.

add another button (back to home) with dark green background and white text.

<!-- booking-system-functionality -->

connect the complete booking system with the database named zaika2_db.

save customer information, booking date, booking time, selected table, and food order in the database.

keep customer information saved while moving from the information form to table selection, food menu, and final confirmation.

check table availability according to the selected date and time.

do not allow customers to book an already reserved table during overlapping times.

allow customers to skip food ordering and book only a table.

generate a unique booking number for every successful reservation.

show the final receipt only after the booking information has been saved successfully in the database.

make every button work correctly and make the complete booking process simple and easy for customers.

<!-- database-structure -->

use the existing mysql database zaika2_db and create the following tables:

table_options

store table categories and seating options using these columns: id int auto_increment primary key, table_name varchar(100), seats int, table_count int, is_custom tinyint(1), status tinyint(1), and created_at datetime.

bookings

store customer reservation details using: id int auto_increment primary key, booking_code varchar(50) unique, customer_name varchar(150), phone varchar(20), ip_address varchar(45), table_option_id int, custom_persons int, booking_date date, booking_time time, status varchar(30), session_id varchar(128), created_at datetime, and updated_at datetime.

reserved_slots

manage booked tables and unavailable time slots using: id int auto_increment primary key, booking_id int, booking_date date, booking_time time, table_option_id int, reserved_count int, status varchar(20), and created_at datetime.

booking_requests

store customer booking change and cancellation requests using: id int auto_increment primary key, booking_id int, customer_name varchar(150), phone varchar(20), request_type varchar(30), message text, status varchar(30), created_at datetime, and updated_at datetime.

booking_sessions

manage customer sessions using: id int auto_increment primary key, session_id varchar(128) unique, ip_address varchar(45), created_at datetime, expires_at datetime, and status tinyint(1). automatically expire sessions after 60 minutes.

booking_settings

store restaurant settings using: id int auto_increment primary key, setting_key varchar(100) unique, setting_value varchar(255), and updated_at datetime.

also create a restaurant_tables table to store the 10 individual restaurant tables with their table numbers, seating capacities, and active status.

create a menu_items table to store food names, descriptions, images, categories, prices, and availability.

create a booking_food_items table to store selected food items, booking ids, quantities, item prices, and subtotals.

connect all tables properly using primary keys and foreign keys.

<!-- RESTAURANT TABLE DATABASE INSERTION -->

create and insert all 10 restaurant tables into the restaurant_tables database table automatically if they do not already exist.

use the following exact table data:

table 1: 2 seats
table 2: 2 seats
table 3: 4 seats
table 4: 4 seats
table 5: 4 seats
table 6: 6 seats
table 7: 6 seats
table 8: 8 seats
table 9: 8 seats
table 10: 10 seats

use table_number and seating_capacity columns.

ensure table numbers are unique and use safe insert or update logic so existing table records and bookings are never duplicated or deleted.

load all 10 tables from the database when the table selection section opens. do not use hardcoded frontend table data.

<!-- table-booking-security-and-rate-limiting-system -->

create a database table named table_booking_attempts with the following fields: id (int, auto_increment primary key), booking_id (int), ip_address (varchar(45)), booking_time (timestamp), and booking_attempt (int). do not use signup_users_id because customer signup is not required.

when a customer books a table, check their ip address and existing booking records in the database. allow only one confirmed booking per ip address. if the same ip tries to book another table, show an alert saying "you have already booked a table. please try again later." and temporarily block that ip for 1 minute.

if a customer tries more than 5 booking attempts within 1 minute, block that ip for 1 minute and show an alert saying "please try again after 1 minute."

when a table is successfully booked, display a red "booked" label on that table for all customers. show a green "available" label on tables that are free.

if a booking is cancelled, update its status and make the table available again if no other reservation exists.

when a booked table's reservation date and time expire, automatically change its status from "booked" to "available" so other customers can book it.

use the existing bookings, reserved_slots, and restaurant_tables tables to manage reservations and table availability. apply all rate limits, duplicate booking checks, ip verification, and security checks on the backend.

keep all existing bookings safe in the database. booking restrictions must not reset when customer sessions expire. make sure all database operations are secure and prevent duplicate or overlapping reservations.

<!-- table booking status -->

when a customer successfully books a table, show that table as booked in red for all customers.

automatically update table availability from the database whenever someone opens the table selection section.

booked tables should not be selectable, while available tables should remain selectable.

if a booking is cancelled or its reservation time expires, automatically make the table available again.

keep table statuses updated for everyone without requiring a manual page refresh.

<!-- ALERT BOX DESIGN AND PRIVACY -->

replace all javascript alert() messages with custom website popups.

use a simple, clean and professional popup with a white background, thin golden border, dark green text, and only an ok button.

remove github username, gmail address, website domain, repository name, developer account name, and all private technical information from customer-facing alert headings and messages.

show only clear, customer-friendly booking messages.

<!-- LIVE TABLE BOOKING STATUS FOR ALL VISITORS -->

when a customer successfully books a table, immediately save its reservation status in the database.

when another customer opens the table selection section, fetch the latest table records and reservation data directly from the database.

if table 3 is already booked, show a clearly visible red "BOOKED" label directly beside table 3 for every visitor.

show green "AVAILABLE" labels for free tables and a golden "SELECTED" label for the customer's chosen table.

disable all booked tables so they cannot be selected.

update table statuses automatically for all visitors using ajax polling without requiring a manual page refresh.

when a booking is cancelled or its complete reservation duration expires, automatically make the table available again if no other active reservation exists.

always verify the latest availability on the backend before confirming a booking.

prevent duplicate and overlapping reservations, including when two customers try to book the same table at almost the same time.

IMPORTANT: never show an already-booked table as available to another customer. the booked status must always come from the database, not from frontend-only data.

keep all previous booking records safe. never delete existing booking history.





<!-- LIVE BOOKED TABLE STATUS FIX -->

fix the table availability issue using zaika2_db as the single source of truth. whenever customer a books a table, immediately save its reservation in bookings and reserved_slots. when customer b opens the table selection section, fetch the latest database records and show a red "BOOKED" label beside that table and disable it. show green "AVAILABLE" for free tables and golden "SELECTED" for the chosen table. implement ajax polling every 3–5 seconds to update statuses for all visitors without page refresh. always verify availability on the backend before confirming bookings and prevent duplicate or overlapping reservations using secure database transactions. automatically release cancelled or expired reservations. never show all tables as available if the database request fails. preserve all existing bookings and test using two separate browsers to confirm that the second customer sees the first customer's booked table as unavailable.