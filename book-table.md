<!-- book a table -->

please change the table design and make it simple, clean and beautiful. show all tables in round shape, not square boxes. set table width to 110px and height to 110px, with 50% border radius. show the table number in the centre with 24px font size, bold font weight and white colour. add small golden chairs around each table using css. use green colour (#278A50) for available tables with a soft green glow and golden border (#D4AF63). use red colour (#A92727) for booked tables and show a white cross mark in the centre. use a light cream background (#FFF9F2) with zaika's brown and golden theme. keep proper spacing between tables and add a simple hover effect. use a clean font, soft shadows and smooth styling. make the design responsive for mobile, tablet and desktop. use only html and css. do not use any extra libraries. do not change the existing booking function, php code or database. only change the table design and css.

make sure the table design works properly on the live website after uploading the project to github. do not make it work only on my laptop or local system. check all css file paths, image paths, file names and folder paths. use correct relative paths so all styles load properly after deployment. make sure there are no missing css files or broken design elements. check the github live website on desktop and mobile screens and ensure all tables are visible, properly aligned and working exactly as they do on the local website.

<!-- database book a table -->

create a table names as tables in the database of zaikaa_db fields are as follow
id(int auto-increment)
table_number(int)
seats(int)
status(varchar)
<!-- is ma table jasay booked hongy databse ma booke table likh hoga table ka agay  -->

insert 10 tables in tables table. Table 1 to Table 10.

create a table names as user_input in the database of zaikaa_db fields are as follow
id(int auto-increment)
table_id(int)
full_name(varchar)
phone_number(varchar)
date(varchar)
time(varchar)
guests(varchar)
session_id(varchar)
status(varchar)
<!-- is ma jo bhi user table booked karay ga hus ka record insert hoga -->

create a table inside the database named the table field_login_attempt fields are as follow :
id(int,auto-increment)
phone(varchar)
session_id(varchar)
ipaddress(varchar)
login_time(timestamp)
login_attempt(int)
block_count(int)
blocked_until(timestamp)


from book a table page collect the all data and insert into user_input
<!-- is ma rate limit kam process hoga  -->

<!-- book a table method -->

When a user clicks the Book a Table button, verify the booking and save it in the database. Allow only one active booking per phone number at a time. Prevent duplicate bookings using IP address and phone number.

<!-- rate limiting method -->

If a user clicks the booking button 5 times within 1 minute, block them for 1 minute and show this message above the form: "Too many attempts! You are temporarily blocked from booking for 1 minute. Please try again later"
If the same user repeats this behavior after the first block, increase the blocking time to 10 minutes. Automatically unblock users after the timeout. Implement all restrictions on the backend to prevent bots and duplicate database entries.

When a user books a table get them a table. If the user again tries to book another table again at the same time with same phone number and IP address send a message above the form that you already have a table. If again no user tries the same way wrongly 5 times in one minute block that phone number for 30 seconds. Remember that a user only books a table once in 30 second with same IP address and phone number.

a user can book only once within 30 seconds using the same phone number and ip address. after 30 seconds, allow them to book again if no other booking restriction applies. keep all restrictions on the backend. do not change the existing booking design or other functionality.



When a user fills out the table booking form and clicks the Book Table button, first check the database to see whether the same phone number and IP address have already made a booking within the last 5 hours. If a booking exists, show a message beside the booking button saying: "You have already booked a table using this phone number." Otherwise, confirm the booking and save it to the database. After successful booking, remove the form and display a printable booking confirmation slip containing all booking details. Once the user prints the slip, automatically redirect them to the homepage.On the homepage, create a message box where users can submit booking update requests or cancellation requests. Store all messages in a separate database table linked to the original booking.When a user requests cancellation, delete their active booking session ID and update the booking status so they can immediately make a new booking. Also, ensure that all booking updates and cancellations are recorded in the database.Implement proper server-side validation, duplicate-booking protection, and secure database operations.