zaikaa restaurant – table booking system

database name: zaika2_db

build a smart and secure restaurant table reservation system.

the booking form should start with table options: single person, couple, 2 seats, 3 seats, overall table, 2 tables, 3 tables, and customize for party.

colour theme

use only these main colours throughout the booking system:

dark green (#12372a) golden (#d4af37) cream (#fff8e7) white (#ffffff) light green (#e8f0e9) red (#d9534f) dark text (#292321)

use dark green for main headings, golden for buttons and highlights, cream for page backgrounds, white for forms and cards, green for available tables, and red for booked tables.

book table section

create a beautiful book table section with a heading (book your table) in dark green colour, font size 35px, and font family georgia.

below this heading write a description (reserve your favorite table at zaikaa restaurant and enjoy delicious food with your family and friends.) in grey colour, font size 14px, and text align center.

create a beautiful customer information form with a white background, padding 35px, border radius 8px, and box shadow.

add a heading (enter your information) with font size 25px, colour dark green, and font weight bold.

add a full name field with placeholder (enter your full name), a phone number field with placeholder (enter your phone number), a booking date field to select the reservation date, and a booking time field to select the dining time.

all fields should have proper labels, white backgrounds, golden borders, and required validation.

below the form add a button (next) with golden background, dark green text, font size 14px, and padding 13px 30px.

when customers fill in all information and click the next button, save their details and open the table selection section.

table selection section – completely new design

create a simple and beautiful table selection section with a cream background. add a heading (select your table) in dark green colour, font size 32px, and font family georgia.

below the heading write a short description (choose a table for your family and friends and enjoy your meal at zaikaa restaurant.) in grey colour and font size 14px.

new table selection layout

create a completely different and modern vertical table selection interface. do not use a restaurant floor plan, table images, food images, table icons, round table shapes, rectangular table shapes, or a normal card grid.

divide the section into two parts.

on the left side, display all 10 tables in a clean vertical numbered list with table number, seating capacity, and availability status.

on the right side, display a large elegant selection panel showing the currently selected table number, seating capacity, booking date, booking time, and availability status.

use thin golden borders, dark green text, cream backgrounds, and elegant spacing to create a premium restaurant booking appearance.

table 1 and table 2 should have 2 seats, table 3, table 4, and table 5 should have 4 seats, table 6 and table 7 should have 6 seats, table 8 and table 9 should have 8 seats, and table 10 should have 10 seats.

table availability status

show available tables in light green, booked tables in red, and the selected table in golden colour.

add a small colour guide above the table list.

when a customer successfully books a table, automatically show that specific table as booked in red for every visitor.

when a reservation is cancelled or its complete booking duration expires, automatically show that table as available in light green.

fetch the latest availability from the database according to the selected booking date and time.

do not allow customers to select booked tables or tables with overlapping reservations.

table selection functionality

customers can click any available table from the vertical list to select it.

allow only one table to be selected at a time.

update the right-side selection panel immediately when a customer selects another table.

show the selected table number and seating capacity clearly.

add a button (next) with golden background, dark green text, and padding 12px 25px. when customers select an available table and click next, save the selected table and open the food menu section.

make the table selection design completely different from the previous restaurant booking design while keeping the same dark green and golden colour combination, headings, typography, and booking functionality.

food menu section

create a beautiful food menu section with a cream background and a heading (our delicious food menu) in dark green colour, font size 35px, and font family georgia.

below this heading write a description (choose your favorite dishes from our delicious food collection and enjoy a wonderful dining experience.) in grey colour and font size 14px.

create separate food categories with attractive food cards. add pizza, burgers, fast food, bbq, chinese food, pakistani food, drinks, and desserts as separate sections.

add matching food images, food names, short descriptions, and prices in every card. use white card backgrounds, golden highlights, dark green headings, and attractive food images.

every food card should have a quantity selection option and an add to cart button with golden background and dark green text.

customers should be able to select different food items and add them to their cart.

food cart section

Important alert box fix: In the existing booking system, replace the default JavaScript alert() with a custom website notification modal. When a customer has already booked a table, display only this message: "You have already booked a table. Please try again later." Do not display the GitHub username, email address, website domain, or hosting information (such as "saharbuksh837-prog.github.io says"). Show only the message and an OK button. Keep the existing booking validation and functionality unchanged. Do not remove or modify the food cart section or any other existing feature.