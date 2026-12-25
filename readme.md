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
- ``` php artisan passport:keys ```, only if another program is going to use the API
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

App\User::forceCreate(['name' => 'My Name', 'email' => 'me@example.com', 'password' => Hash::make('choose-a-password'), 'sex' => 'male', 'congregation_id' => $congregation->id])->roles()->attach($elder);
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

## Who can be assigned

- **Treasures From God's Word**, **Living as Christians** and the prayers are only for men, readers included
- Any part can also be kept for one role, and the parts of **Apply Yourself to the Field Ministry** for men or for women: press the pencil of the part and choose under **Who can do it** (**Quién puede hacerla**)
- When you choose a person only those who can do the part are listed, and you can filter them by role and sex
- A publisher can have several roles, and can do the parts kept for any of them
- The rules are checked again when the week is saved and before the emails are sent

### Fill the week automatically

**Fill automatically** (**Rellenar automáticamente**) chooses someone for every empty place, without changing the people already chosen. Nothing is saved until you press **Save week**. It follows the rules above, and then:

- Nobody gets a second assignment while someone else who can do the part is free
- Among them, first those whose role suits the part, and then whoever has waited longest
- Elders and ministerial servants go first for the talks of Treasures and Living as Christians, and elders for the Congregation Bible Study. Unbaptized publishers go last for these, the reading and the prayers
- In the ministry parts both people are of the same sex, and a talk is given by a man alone

The roles are recognised by their name, in English or Spanish: Elder, Ministerial Servant, Unbaptized Publisher (Anciano, Siervo Ministerial, Publicador no bautizado). If nobody suitable by role is free, another man is chosen, so check the week before saving it.

## Add Publishers

1. Log in and open **Publishers** (**Publicadores**)
2. Press **Add publisher** (**Añadir publicador**)
3. Fill in the name, email, roles and sex. The new publisher joins your congregation
4. Write a password only if this person is going to use the app. Without one they still get their assignments by email

### Import them from a CSV file

1. In **Publishers** (**Publicadores**), press **Import CSV** (**Importar CSV**)
2. Download the template, or make a list with the columns name, email, role and sex. The titles can be in English or Spanish. Separate several roles with commas
3. Choose the file and press **Import publishers** (**Importar publicadores**)

The roles must already exist in the app (see below). Emails already in the app are skipped, so the same file can be imported twice. If a row has a mistake nobody is added, and the page says which rows to correct. Passwords are not imported.

### Roles

Any user can add roles, in **Publishers** > **Roles** (**Publicadores** > **Privilegios**) or by choosing **Other** (**Otro**) in the publisher form. The same page renames them, and deletes those that nobody has.

| Type of User               | Notifications | JW School Access |
| :------------------------: | :-----------: | :--------------: |
| User with Password (Admin) | Y             | Y                |
| User with no password      | Y             | N                |
