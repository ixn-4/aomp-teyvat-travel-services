# Teyvat Travel Services


### Local Setup and Installation Guide
This README provides instructions for cloning, configuring, and running the **Teyvat Travel Services Web Service System on a local machine.**
## 1. Prerequisites
Before setting up the project, make sure the following applications are installed:
 - [Git](https://git-scm.com/downloads) – for cloning the repository.
 - [Visual Studio Code](https://code.visualstudio.com/) – for viewing and editing the source code.
 - [Laragon or XAMPP](https://laragon.org/download/) – for running the local PHP and MySQL environment.
 - [MySQL Workbench](https://dev.mysql.com/downloads/workbench/) or any database management tool – for importing the database.
## 2. Cloning the Repository Using GitHub and VS Code
Follow these steps to obtain the project source code from GitHub.

### Option 1: Using Visual Studio Code
1. Open **Visual Studio Code**.
2. Open the Command Palette by pressing `Ctrl + Shift + P`.
3. Search for and select **Git: Clone**.
4. Copy and paste the GitHub repository URL.
5. Select the local folder where you want to save the project.
6. Wait for the repository to finish cloning.
7. Once prompted, click **Open** to open the cloned project in VS Code.
### Option 2: Using the Terminal
1. Open your terminal or Command Prompt.
2. Navigate to the directory where you want to save the project.
3. Execute the following command:
4. Type `git clone <repository-url>`
5. Navigate into the cloned project directory: `cd <repository-folder>`
6. Open the project in Visual Studio Code

> **Note:** Replace `<repository-url>` with the actual GitHub repository URL and `<repository-folder>` with the name of the cloned project folder.
## 3. Setting Up the Local Database
After cloning or downloading the repository, follow these steps to configure the database.
1. Open **MySQL Workbench** or any database management tool.
2. Locate the included **.sql** database file in the project repository.
3. Import or execute the SQL file to create the database and its corresponding tables.
4. Make sure the database name matches the name of the SQL file (excluding the **.sql** extension).
5. Verify that the database and its tables have been successfully imported.
### Database Connection Configuration
The system uses **config/db.php** to establish its database connection.
1. Open the project in Visual Studio Code.
2. Navigate to **config/db.php**.
3. Check the database connection credentials.
4. If the credentials do not match your local MySQL configuration, update the following settings accordingly:
```sql
    $host = 'localhost';
    $port = '3306';
    $db = 'your_database_name';
    $user = 'your_mysql_username';
    $pass = 'your_mysql_password';
```
5. Save the changes.

> **Important:** Make sure the database name, username, password, host, and port match your local MySQL configuration.
## 4. Running the Website Locally
1. Open **Laragon** or **XAMPP**.
2. Start the Apache and MySQL services.
3. Make sure the project folder is located in the appropriate web server directory (e.g., **www** for Laragon or **htdocs** for XAMPP).
4. Open your preferred web browser.
5. Access the website using the following URL: `http://localhost/<repository-folder>/home.php`
6. The Teyvat Travel Services website should now be accessible locally.
## 5. Website Access and Test Credentials
The system provides separate login access for clients and administrators.

### 5.1 Client Accounts
Users can also create their own client accounts using a legitimate email address. This allows them to test the system's email-sending functionality for inquiries.

The following sample client accounts are available for testing:


| Client Name | Email | Password |
| :--- | :--- | :--- |
| Althea Reyes | althea.reyes@example.com | `altheareyes1` |
| Miguel Santos | miguel.santos@example.com | `miguelsantos2` |
| Camille Navarro | camille.navarro@example.com | `camillenavarro3` |
| Kenji Tan | kenji.tan@example.com | `kenjitan4` |


### 5.2 Administrator Accounts
To access the administrative portal, navigate to: `http://localhost/<repository-folder>/admin/login.php`

The following administrator accounts are available for testing:

| Administrator | Username | Password |
| :--- | :--- | :--- |
| Zhongli | `zhongli` | `IamZhongli` |
| Ningguang | `tts_admin` | `ttsadmin123` |
| Keqing | `tts_coordinator` | `ttscoord123` |



## 6. Important Notes
 - Ensure that Apache and MySQL are running before accessing the website.
 - The database must be imported successfully before using the system.
 - Verify the database connection settings in **config/db.php** if the website encounters database connection errors.
 - Use the provided sample accounts to explore and test the system's client and administrator functionalities.
 - Use a legitimate email address when testing email-related features that require actual email delivery.

## EXPLORE THE BEAUTY OF TEYVAT'S SEVEN NATIONS.
