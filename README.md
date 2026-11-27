NASSOLO SHAMIRAH 24/U/0089/GIM
SCHOOLS COMMUNICATION AND NOTIFICATION SYSTEM

 1. Introduction

 Communication and Notification System for a sample school called The Precious Moments Schools is a computer-based system designed to improve communication between the school administration, teachers, parents and other relevant contacts. The system provides a central platform where authorised school staff can manage contacts, prepare announcements, manage messages, organise communication campaigns and issue emergency alerts.

The system is intended to reduce communication delays, improve the sharing of important school information and make it easier for the school to keep communication records.

The system consists of a web-based administrative application and a mobile application developed using React Native and Expo. The web application is used for managing school communication activities, while the mobile application provides a mobile-friendly way of accessing the system.

2. Main Users of the System

The system has five authorised user roles:

1. Administrator:** Manages the system, user accounts and general system activities.
2. Head Teacher:** Oversees school communication and accesses important school information.
3. Communication Officer:** Manages contacts, announcements, messages, campaigns and emergency communication.
4. Bursar: Accesses relevant financial and communication information available to the bursar.
5. Class Teacher: Accesses relevant class information and communication activities.

Parents and students may appear as contacts or recipients of school communication, but they do not have system login accounts in the current design.

 3. Main Functions of the Application

 a) Dashboard
Displays an overview of the system, including important statistics such as the number of contacts, classes, announcements, messages, campaigns, users and emergency alerts.

 b) Contact Management
Allows authorised staff to add, view, search and manage contact information such as names, telephone numbers, email addresses and contact categories.

### c) Class Management
Allows the school to manage classes across Nursery, Primary and Secondary levels. Class information can be organised according to class names and streams.

d) Announcement Management
Allows authorised staff to create and manage school announcements. Announcements can contain information about school activities, meetings, academic updates and other important notices.

 e) Message Management
Allows authorised staff to prepare, record and manage messages intended for selected contacts. Messages can be categorised according to communication channels such as SMS, Email and App.

f) Campaign Management
Allows the school to organise communication campaigns and associate them with selected contact groups. This helps the school plan communication for particular audiences.

 g) Emergency Alerts
Allows authorised staff to record and manage urgent school alerts relating to situations such as security concerns, fire, health emergencies, bad weather and school closures.

 h) User Management
Allows the administrator to create and manage system accounts and assign the appropriate roles to authorised users.

 i) Settings and Logout
Provides access to available system settings and allows users to securely end their sessions.

4. How Data Flows Through the System

The system uses a central MariaDB database called school_communication_db to store and manage information.

The data flow takes place as follows:

1. User login: An authorised user enters their username and password through the login page.
2. Authentication:The system checks the user's login details against the information stored in the users table.
3. Role verification:The system checks the user's assigned role and determines which parts of the application they are allowed to access.
4. Data entry: The user performs an activity, such as registering a contact, creating an announcement or preparing a message.
5. Data processing: The PHP application receives the information, validates it and processes the requested operation.
6. Database storage: Valid information is stored in the relevant database table.
7. Data retrieval:When a user opens a page, the application retrieves the required information from the database.
8. Display of results:The retrieved information is displayed to the user through the application interface.

For example, when a Communication Officer registers a new parent contact, the system receives the parent's details, checks the information and stores it in the contacts table. The contact can then be selected when preparing a school message.

5. Database Description

The application uses a relational database, which contains tables for storing different categories of information.

Some of the main tables include:

users – stores authorised system users and their roles.
contacts – stores contact details for parents, staff and other relevant contacts.
classes – stores school class information.
- terms– stores academic term information.
- announcements – stores school announcements.
- messages – stores communication messages and their statuses.
- campaigns – stores communication campaign information.
- contact_groups – stores groups of contacts.
- emergency_alerts – stores emergency alert information.
- delivery_reports – stores available message delivery report information.
- incoming_messages – stores received messages.
- sms_credits – stores SMS credit information.
- audit_log – stores records of selected system activities.

The tables are related using primary keys and foreign keys to help maintain relationships between records.

6. Technologies Used

The project uses the following technologies:

- HTML: Used to structure the web application pages.
- CSS:Used to design and style the application interface.
- JavaScript: Used to support interactive features.
- PHP: Used for server-side processing and communication with the database.
- MariaDB/MySQL Used to store application information.
  XAMPP:Used as the local development environment for running the PHP application and database.
  Visual Studio Code: Used for writing and editing the source code.
  React Native: Used to develop the mobile application.
- Expo: Used to run and test the mobile application on Android devices.

7. Benefits of the System

- Improves communication between the school and its contacts.
- Makes it easier to organise and manage school announcements.
- Provides a central place for storing communication records.
- Helps authorised staff manage contacts and school classes.
- Supports the organisation of communication campaigns.
- Provides a way to record and manage emergency alerts.
- Improves access to relevant school information.
- Supports accountability through user roles and activity records.

8. Current System Limitations

Some communication functions depend on external services. For example, actual SMS delivery requires an SMS service provider, while actual email delivery requires an email service configuration. These integrations are not fully completed in the current version.

The mobile application is also still under development, and some functions may not yet be fully connected to the web application's database.

9. Conclusion

The Precious Moments Schools Communication and Notification System is designed to provide an organised way of managing school communication. It combines contact management, class management, announcements, messages, campaigns, emergency alerts and user management in one system. By providing a central database and different user roles, the application aims to improve how school information is organised, accessed and communicated.
