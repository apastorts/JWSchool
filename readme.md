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

- ``` php artisan tinker ```

```
$cong = App\Congregation::factory()->create(['name' => 'TODO']);

$role = App\Role::factory()->create(['name' => 'Elder']);

$user = App\User::factory()->create(['name' => 'TODO', 'email' => 'todo@example.com', 'congregation_id' => $cong->id, 'role_id' => $role->id, 'password' => bcrypt('secret')]);
```

Then log in using `todo@example.com` and password `secret`, or whichever settings you used above.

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

When adding publishers JW School follows the next structure:

| Type of User               | Notifications | JW School Access |
| :------------------------: | :-----------: | :--------------: |
| User with Password (Admin) | Y             | Y                |
| User with no password      | Y             | N                |
