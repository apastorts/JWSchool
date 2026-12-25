# JWSchool

### Description

Application to help some Jehovah's Witnesses to organize the Bible School that happens at midweek meetings.

### Road Map


* [x]  Create Meetings
* [x] Give assignments
* [x] Manage Publishers
* [x] Mail Notifications
* [x] Print Support
* [X] Export Meetings to PDf
* [x] Synchronize meetings with jw.org
* [x] Choose UI Language
* [x] Filter meetings by publisher, status and date
* [x] Export many meetings to one pdf.
* [x] Add Cron Job to download midweek meetings every week
* [x] Add Pop Up Windows for Notifications

## How to start JWSchool

Needs PHP 8.3 or newer, Composer and Node 22 or newer.

- Clone this repository
- ``` composer install ```
- ``` cp .env.example .env ``` and set your database in it
- ``` php artisan key:generate ```
- ``` php artisan passport:keys ```
- ``` php artisan migrate ```
- ``` npm install ```
- ``` npm run build ```, or ``` npm run dev ``` while you change the screens
- ``` php artisan serve ```
- Go to http://localhost:8000

## Create the first user account

New accounts are added from inside the app, so the first one is created from the terminal. Do this once, after the steps above.

- ``` php artisan tinker ```
- Change the congregation, name, email and password below to yours, and paste the lines one by one:

```php
$congregation = App\Congregation::forceCreate(['name' => 'My Congregation']);

foreach (['Elder', 'Ministerial Servant', 'Regular Pioneer', 'Publisher'] as $name) { App\Role::forceCreate(['name' => $name]); }

$elder = App\Role::where('name', 'Elder')->first();

App\User::forceCreate(['name' => 'My Name', 'email' => 'me@example.com', 'password' => Hash::make('choose-a-password'), 'sex' => 'male', 'role_id' => $elder->id, 'congregation_id' => $congregation->id]);
```

- Type ``` exit ```, go to http://localhost:8000 and log in with that email and password

`sex` is `male` or `female`. The roles are the ones you can choose from when you add a publisher, so write them in your language. You can add more later in the app.

## Steps to synchronize with jw.org

- Run ``` php artisan get:midweek {date} {es/en} ```, for example ``` php artisan get:midweek 2026-11-04 es ```
- This will save into the database the assignments of the midweek meeting from that week in the language of your choice (Only Spanish or English available)
- The date can be any day of the week. Without a date it uses the current week, and without a language it uses the `locale` from `config/app.php`
- Running it again for the same week replaces what was saved, so you can use it to change the language. Meetings you already created are not changed

### Every week on its own

Every Monday at 4:00 (UTC, or the `timezone` of `config/app.php`) the app downloads the programme of that week and the next three, in the language of `APP_LOCALE`. Weeks that are already saved are not changed. For this, add one line to the cron of your server:

```
* * * * * cd /path/to/JWSchool && php artisan schedule:run >> /dev/null 2>&1
```

The assignments come from the Meeting Workbook (EPUB) published on jw.org. Workbooks from January 2024 on are supported.

## Add Publishers

1. Log in and open **Publishers** (**Publicadores**)
2. Press **Add publisher** (**Añadir publicador**)
3. Fill in the name, email, role and sex. The new publisher joins your congregation
4. Write a password only if this person is going to use the app. Without one they still get their assignments by email

### Import them from a CSV file

1. In **Publishers** (**Publicadores**), press **Import CSV** (**Importar CSV**)
2. Download the template, or make a list with the columns name, email, role and sex. The titles can be in English or Spanish
3. Choose the file and press **Import publishers** (**Importar publicadores**)

The roles must already exist in the app (see below). Emails already in the app are skipped, so the same file can be imported twice. If a row has a mistake nobody is added, and the page says which rows to correct. Passwords are not imported.

### Roles

Any user can add roles, in **Publishers** > **Roles** (**Publicadores** > **Privilegios**) or by choosing **Other** (**Otro**) in the publisher form. The same page renames them, and deletes those that nobody has.

| Type of User               | Notifications | JW School Access |
| :------------------------: | :-----------: | :--------------: |
| User with Password (Admin) | Y             | Y                |
| User with no password      | Y             | N                |
