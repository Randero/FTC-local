# Installing the School Clinic system on a brand-new clinic computer

Follow this from top to bottom. Nothing is assumed: it starts with a clean Windows PC and ends with nurses signing in.
Allow about 2 hours for the installation and first setup, plus training time.

---

## PART 1. What you need before you start

### 1.1 The clinic computer (the "server")
| Item | Minimum | Recommended |
| --- | --- | --- |
| Windows | Windows 10, 64-bit | Windows 11 Pro |
| Memory (RAM) | 4 GB | **8 GB** |
| Processor | 2 cores | 4 cores |
| Free disk space | 10 GB | 20 GB or more on an **SSD** |
| Backup storage | A USB hard disk or second drive | USB disk of 64 GB or more, kept plugged in |
| Power protection | none | **UPS** (small uninterruptible power supply) |
| Internet | only for downloading WAMP | optional afterwards |
| Printer | any A4 printer | |

The system runs without internet. It never sends student data anywhere.

### 1.2 Other computers, tablets and phones
Any device on the same school network with a current **Chrome or Edge**. Nothing is installed on them.

### 1.3 Network
A router or switch joining the computers. The clinic computer needs a **fixed address** (see step 2.9), otherwise other devices lose it when the router hands out a new one.

### 1.4 Things to download or bring
| Item | Where from |
| --- | --- |
| **WampServer 64-bit** (the latest 3.3.x installer) | wampserver.com, "Download", the 64-bit version |
| **Microsoft Visual C++ Redistributable packages** that the WampServer download page lists (VC9, VC10, VC11, VC13 and VC14 / VC15+, both x86 and x64 versions) | linked from the WampServer download page. Install them **before** WampServer |
| The **clinic package** `clinic-deploy.zip` | from the person who prepared it, on a USB stick |
| A **USB backup disk** | the school |

Collect these details before you sit down at the clinic computer:
- School name, short name, motto, address, phone, email, principal's name.
- The school **logo** (square PNG, 400 pixels or larger) for the letterhead, and a second one if you want a different logo for the sign-in page.
- The **names, email addresses and roles** of the staff who will use the system.
- The **student list** as an Excel or CSV file (admission number, surname, first name, class, arm, gender, date of birth, house, boarding or day, guardian names and phones).
- The **list of classes, arms, houses and hostels** the school really uses.
- **Opening stock** of medicines and consumables: item, quantity, batch number, expiry date.
- The term dates for this year.

---

## PART 2. Install and set up

### Step 2.1 Prepare Windows
1. Sign in as a user who is an **Administrator** of the computer.
2. Set the correct date, time and **time zone** (West Africa Time, UTC+01:00). Right-click the clock, "Adjust date and time". Printed documents and visit times use this clock.
3. Install all Windows updates now, then **Restart**. Updating later can restart the machine in the middle of a clinic day.
4. Power settings (Settings, System, Power): set "Sleep" to **Never** when plugged in. Screen off after 15 minutes is fine.
5. Windows Update, Advanced options, "Active hours": set them to the clinic's working hours.

### Step 2.2 Install the Visual C++ packages
Run every Visual C++ Redistributable installer you downloaded (x86 and x64). If one says it is already installed, that is fine. Restart if asked.

### Step 2.3 Install WampServer
1. Run the WampServer installer. Accept the defaults. **Keep the folder `C:\wamp64`.**
2. When asked for the default browser, pick **Chrome** (or Edge). For the editor, keep **Notepad**.
3. When Windows Firewall asks about **Apache HTTP Server** and **MySQL**, allow access on **Private networks** only.
4. Start **WampServer64** from the desktop icon. Wait until the icon near the clock turns **green**.
   - Orange or red: a Visual C++ package is missing (go back to step 2.2), or another program is using port 80 or 3306 (Skype, IIS, another MySQL). Right-click the icon, "Tools", "Test Port Used", and close the program that uses the port.
5. Set WAMP to start with Windows: press **Windows + R**, type `shell:startup`, press Enter, and drag a **shortcut** of `C:\wamp64\wampmanager.exe` into the folder that opens. (The clinic icon also starts WAMP when needed, so this is a convenience.)

### Step 2.4 Choose PHP 8.3 (or newer) and the right database
1. Left-click the green icon, go to **PHP, Version**, and choose the highest **8.3.x** (8.4.x also works). The system **does not run on PHP 8.2 or older**.
   - If no 8.3 or newer version is listed, download the PHP 8.3 "add-on" for WampServer from the WampServer website, extract it into `C:\wamp64\bin\php`, then right-click the icon, "Refresh".
2. The system is built and tested on **MySQL 8**. Left-click the icon: the menu has a **MySQL** section (version 8.x). Use that one. If you also see a MariaDB section, ignore it.
3. Note the **port** of MySQL (normally `3306`; if the menu shows another number such as 3307, use that number in `DB_PORT` in step 2.8).
4. Wait for the icon to be green again.

### Step 2.5 Check the PHP extensions
1. Left-click the icon, **PHP, PHP Extensions**. Make sure these are **ticked**: `php_curl`, `php_fileinfo`, `php_gd`, `php_intl`, `php_mbstring`, `php_openssl`, `php_pdo_mysql`, `php_zip`. (Others the system needs, such as dom, xmlreader, tokenizer and session, are built in.)
2. Open **Command Prompt** (Windows key, type `cmd`) and run this, replacing `8.3.28` with your folder name from `C:\wamp64\bin\php`:

   ```
   C:\wamp64\bin\php\php8.3.28\php.exe -m
   ```
   The list must include: `curl dom fileinfo gd intl mbstring openssl PDO pdo_mysql session tokenizer xmlreader zip`. If one is missing, tick it in the menu above and try again.
3. Check these values: left-click the icon, **PHP, PHP settings**, or open `C:\wamp64\bin\php\php8.3.28\php.ini` and `phpForApache.ini` in Notepad. They should be `memory_limit = 512M` (at least 256M), `upload_max_filesize` and `post_max_size` at least `20M`, `max_execution_time = 120`.

### Step 2.6 Turn Xdebug off
Xdebug is a developer tool. Left on, it makes every page several times slower.
1. Open **both** `C:\wamp64\bin\php\php8.3.28\php.ini` and `C:\wamp64\bin\php\php8.3.28\phpForApache.ini` in Notepad.
2. Find the line `xdebug.mode =develop` and change it to `xdebug.mode =off`. Save both files.
3. Left-click the WAMP icon, choose **Restart All Services**, and wait for green.

### Step 2.7 Copy the clinic system
1. Plug in the USB stick. **Right-click `clinic-deploy.zip`, Properties, and tick "Unblock"** if that box appears. Click OK.
2. Right-click the zip, **Extract All**, and choose the folder **`C:\Clinic`**. Afterwards you must see `C:\Clinic\artisan`, `C:\Clinic\scripts`, `C:\Clinic\app` and so on directly inside `C:\Clinic`. (If you see `C:\Clinic\FTC\...`, move everything up one level.)
   - If Windows says the zip is **invalid** or **cannot be opened**, the copy is usually incomplete (the USB stick was removed too early, or the disk was full). Copy the file again, then check it: the size must be about **12.7 MB** and this command, run in Command Prompt in the folder that holds the zip, must print the same code as the file `clinic-deploy.zip.sha256.txt`: `certutil -hashfile clinic-deploy.zip SHA256`. **7-Zip** (free) also extracts it.
3. Create the backup folder on the USB disk or second drive, for example `E:\ClinicBackups`. Note the drive letter.

### Step 2.8 Fill in the settings file (`.env`)
1. In `C:\Clinic`, copy the file **`.env.example`** and rename the copy to **`.env`** (File Explorer: View, tick "File name extensions", so you rename it exactly to `.env`).
2. Open `.env` in Notepad and set these lines. Leave everything else as it is.

   | Line | Set it to |
   | --- | --- |
   | `APP_URL` | `http://` plus the clinic computer's **fixed address** and `:8000`, for example `http://192.168.1.20:8000` (see step 2.9 to get the address) |
   | `DB_PORT` | `3306` (or the MySQL port you noted in step 2.4) |
   | `DB_PASSWORD` | leave empty (WAMP's MySQL has no password for `root` by default) |
   | `CLINIC_SCHOOL_NAME` | the full school name, in quotes |
   | `CLINIC_SCHOOL_SHORT` | the short name, for example `FTC` |
   | `CLINIC_SCHOOL_ADDRESS` | the address, in quotes |
   | `CLINIC_ADMIN_NAME` | your name or the head nurse's name, in quotes |
   | `CLINIC_ADMIN_EMAIL` | the email this person will sign in with |
   | `CLINIC_ADMIN_PASSWORD` | **leave empty**: a strong password is generated and saved here |
   | `CLINIC_BACKUP_DISK_PATH` | `E:\ClinicBackups` (the folder from step 2.7) |
   | `CLINIC_CLASSES` | the school's classes in order, for example `"JSS1,JSS2,JSS3,SS1,SS2,SS3"` |
   | `CLINIC_ARMS` | for example `"A,B,C,D,E"` |
   | `CLINIC_HOUSES` | the school's house names, for example `"Sokoto,Kano,Zaria"` (empty if you prefer to add them in the system) |
   | `CLINIC_HOSTELS` | for example `"Boys Hostel,Girls Hostel"` (empty if you prefer to add them later) |
3. Save and close. These four lists are used **once**, on the first install. Everything can be changed later in the system.

### Step 2.9 Give the computer a fixed address
Other computers can only reach the clinic computer at an address that does not change.
1. Open **Command Prompt** and run `ipconfig`. Note the **IPv4 Address** (for example `192.168.1.20`) and the Default Gateway (the router, for example `192.168.1.1`).
2. Best way: in the **router's settings**, "reserve" that address for this computer (look for "DHCP reservation" or "Address reservation"). Or, in Windows: Settings, Network, your connection, "IP assignment", Edit, Manual, and enter the same address, with gateway = the router.
3. Put that address into `APP_URL` in `.env` (step 2.8).
4. Allow other computers through the Windows firewall. Open Command Prompt **as administrator** and run:

   ```
   netsh advfirewall firewall add rule name="School Clinic" dir=in action=allow protocol=TCP localport=8000 profile=private
   ```

### Step 2.10 Install the clinic
1. Make sure WAMP is **green**.
2. In `C:\Clinic\scripts`, double-click **`setup.bat`**. (Do **not** add the word `demo`: that loads fake sample students.)
   - If Windows says "Windows protected your PC", click **More info**, then **Run anyway**.
3. Wait. It finds PHP, creates the application key, **creates the database**, builds the tables, loads the diagnoses, vaccines, protocols, laboratory tests and drug catalogue, creates your super-admin account, and puts a **School Clinic** icon on the desktop. It ends with "Done" and prints the sign-in address, **email and password**.
4. **Write down the password** (it is also saved in `.env` on the line `CLINIC_ADMIN_PASSWORD`).
5. If it stops with an error, read the message, fix it using Part 4 below, and run `setup.bat` again. Running it again is always safe.

### Step 2.11 Make it start by itself
1. Double-click **`scripts\autostart-on.bat`** once. From now on the clinic starts quietly whenever this computer is switched on.
2. Restart the computer once to prove it: wait about 2 minutes after sign-in, then double-click the **School Clinic** icon. The sign-in page must open.

### Step 2.12 First sign-in and school setup
1. Double-click the **School Clinic** icon. The sign-in page opens. Sign in with the email and password from step 2.10.
2. **Administration, School and clinic settings, School profile:**
   - Check the name, short name, motto, address, phone, email, website, principal.
   - Upload the **letterhead logo** and (optional) a **system logo** for the sign-in page. Set the **system name** if the school wants a different name from "School Clinic".
   - **Verification QR code address:** enter `http://` plus the clinic computer's fixed address and `:8000` (the same as `APP_URL`). Save.
3. **Administration, Master lists:** check **Classes, Arms, Houses, Hostels**. Add what is missing, rename or remove what is wrong. Check the **Academic sessions and Terms** dates for this year. Check **Hospitals** in the referral directory (Referrals, Hospital directory).
4. **Administration, Clinic setup and thresholds:** check clinic hours and the alert settings.
5. **Administration, Staff accounts:** create each staff member with the right role. Each gets a temporary password shown once; they must choose their own at first sign-in. **Roles and permissions** shows what each role can do.
6. **Patients, Import from Excel / CSV:** download the template, fill it with the student list, upload, fix any rows reported, and import. Spot-check five students.
7. **Pharmacy:** add the opening stock with **Receive stock** (batch numbers and expiry dates). Check reorder levels. **Laboratory:** check the test list in Master lists, Laboratory tests.
8. **Sick bay wards and beds** (School and clinic settings, tab "Sick bay wards and beds"): set the real wards and beds.

### Step 2.13 Make the first backup
1. **Administration, Backups, Back up now.** Check that the file appears in your backup folder (`E:\ClinicBackups`).
2. Repeat **at least once a week**, before updates, before class promotion and at the end of each term. The system reminds the super admin when the last backup is more than 5 days old.
3. Try **Restore** once, on purpose, so you know it works (take a backup first).

### Step 2.14 Printing
For letterhead printouts to look right, in the browser's print window set: **Paper size A4**, **Margins: Default**, **Scale 100%**, turn **Background graphics ON**, and turn **Headers and footers OFF**. Print a daily register and an excuse slip and check the logo, the colours, the QR code and the footer. Scan the QR code with a phone on the school Wi-Fi: the "Genuine document" page must open.

### Step 2.15 Put the nurses on the system
1. On each nurse's computer, open **Chrome**, go to `http://192.168.1.20:8000/login` (use your fixed address), then Chrome menu, **Cast, save and share, Create shortcut** (tick "Open as window"). That puts a clickable icon on their desktop. Do the same on phones if wanted.
2. Nurses never need WAMP or the project folder. Only the clinic computer does.
3. Train them with `docs/TRAINING.md`.

### Step 2.16 Print the paper downtime forms
**Clinic, Printable forms (downtime)**: print a few of each and keep them at the desk for power cuts.

---

## PART 3. Final checklist (tick every line before you leave)
- [ ] WAMP icon is green, and starts when the computer starts
- [ ] `php -m` shows all the extensions; Xdebug mode is off; PHP is 8.3 or newer
- [ ] The clinic computer has a fixed address, the firewall rule is in, and a second computer can open `http://ADDRESS:8000/login`
- [ ] The **School Clinic** icon opens the sign-in page; it also works after a restart
- [ ] The super admin knows where the password is (`.env`) and how to change it (`scripts\admin-reset.bat`)
- [ ] School logo, name, address and motto are right on a printed report
- [ ] A scanned QR code opens "Genuine document" on a phone
- [ ] Students imported, stock entered, staff accounts created, temporary passwords changed
- [ ] A backup exists on the USB disk, and a restore has been tested once
- [ ] The computer is on a UPS and Windows is set not to restart during clinic hours
- [ ] Paper downtime forms are at the desk
- [ ] No sample or practice data was loaded

---

## PART 4. If something goes wrong
| What you see | What to do |
| --- | --- |
| WAMP icon stays orange or red | Install the missing Visual C++ packages; free ports 80 and 3306 (right-click icon, Tools, Test Port Used) |
| `php -v` shows 8.2 or older | Choose PHP 8.3+ in the WAMP menu, PHP, Version, then restart all services |
| `setup.bat`: "Cannot reach the database" | WAMP is not green, or `DB_PORT` in `.env` is not the MySQL port. Fix and run again |
| `setup.bat`: "PHP 8.3 or newer was not found" | Step 2.4. If PHP is somewhere unusual, set the Windows environment variable `PHP_EXE` to the full path of `php.exe` |
| Error mentioning a missing extension | Step 2.5: tick it in PHP Extensions and restart all services |
| "Specified key was too long" | The database was created with the wrong engine. Run `php artisan db:wipe --force` in `C:\Clinic` (only on a brand-new empty install), then `setup.bat` |
| The icon says the database did not start | Open WAMP, wait for green, click the icon again |
| Other computers cannot open the address | The clinic computer must be on and signed in; check the address with `ipconfig`; check the firewall rule (step 2.9) |
| Everything is slow | Xdebug off (step 2.6); restart WAMP; check free disk space; ask staff not to double-click buttons |
| Pictures or logos missing | Re-upload them in School and clinic settings; they load through the system, no extra setup is needed |
| The QR code does not open on a phone | The phone must be on the school Wi-Fi, and the address in School and clinic settings, Verification QR code must be the fixed address |
| Forgot the super-admin password | Edit `CLINIC_ADMIN_PASSWORD` in `.env` (empty = generate a new one), then double-click `scripts\admin-reset.bat` |
| Power cut or crash | Start the computer normally. Check the last visits are there, and use the paper forms for anything missing |
| Data lost or damaged | Administration, Backups, Restore the latest backup |

Details for any error are in `C:\Clinic\storage\logs\laravel.log`.

---

## PART 5. Keeping it healthy
- **Weekly:** a manual backup; check the backup disk has free space.
- **Each term:** class promotion, then a backup straight after.
- **Monthly:** free disk space, Windows updates at a quiet time (restart afterwards, then check the icon opens the system).
- **Updating the system later:** copy the new files over `C:\Clinic` (keep your `.env`), then double-click `scripts\setup.bat` (adds only what is new) and `scripts\optimize.bat`. Setup never resets the school's data, role changes, classes, houses or settings.

## PART 6. Optional improvements
- **More than a few nurses at once:** the quick launcher serves one request at a time, which is fine for about 5 to 8 people clicking normally. For a bigger team serve the system through WAMP's Apache: follow the comments in `scripts\apache-clinic.conf`, set `APP_URL`, run `scripts\optimize.bat`.
- **Set a MySQL password:** WAMP's database has no password for `root`. Because only this computer uses it, this is acceptable. For extra safety, set a password in phpMyAdmin (User accounts, root, Change password), update `DB_PASSWORD` in `.env` and the phpMyAdmin configuration file, and run `scripts\optimize.bat`. Never open port 3306 in the firewall.
- **Automatic nightly backup:** schedule `scripts\run-scheduler.bat` in Windows Task Scheduler to run every minute. Manual backups work with or without it.
