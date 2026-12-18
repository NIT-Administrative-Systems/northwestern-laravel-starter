# Authorization

The starter implements a role-based access control (RBAC) system built on [Spatie Laravel Permission](https://spatie.be/docs/laravel-permission) with added role types, permission metadata, auditable role changes, and API role segregation.

## How It Works

1. **Permissions** define granular actions a user can perform (view users, edit roles, manage API access, and so on)

2. **Roles** are named collections of permissions that are assigned to users

3. **Role types** categorize roles and control their behavior (system-managed roles are read-only, API roles are restricted to API users)

4. **Policies** check permissions on specific actions using standard Laravel authorization

***

## Role Types

Every role belongs to a **role type** that determines how it can be managed and who it can be assigned to.

| Type                  | Purpose                                                                 |         UI Editable        | Assignable To                                              |
| --------------------- | ----------------------------------------------------------------------- | :------------------------: | ---------------------------------------------------------- |
| **System Managed**    | Critical roles managed by code (Super Administrator, Northwestern User) | No (read-only in Filament) | SSO and local users (assignable only by `ManageAll` users) |
| **Application Admin** | Administrative roles with elevated privileges                           |             Yes            | SSO and local users                                        |
| **Application Role**  | Standard user roles for day-to-day access                               |             Yes            | SSO and local users                                        |
| **API Integration**   | Roles for programmatic API consumers                                    |             Yes            | API users only                                             |

### When to Use Each Type

* **System Managed** - Reserved for roles the starter ships with. Their definitions (name, permissions) are seeder-managed and cannot be edited or deleted through the admin panel. Users with `ManageAll` **can** assign and remove system-managed roles from users via the UI (unless the role is also assignment-locked).
* **Application Admin** - For roles that grant administrative capabilities within your application (e.g., “Department Manager”, “Content Editor”). Created and managed by administrators in Filament.
* **Application Role** - For standard user roles that grant specific feature access (e.g., “Report Viewer”, “Data Entry”). The most common type you’ll create.
* **API Integration** - For API consumer roles. These can only be assigned to API users and only display API-relevant permissions in the role form. It works both ways: an API user can only be given API Integration roles. `assignRoleWithAudit()` throws an `InvalidArgumentException` for a mismatch, so seeders and code are held to it too.

Nobody can give themselves a role, from the role’s **Assigned Users** tab or their own user record, Super Administrators included. Removing your own role is allowed.

When a role is saved, its permissions come from the lists the form shows for the role’s type, kept to what that type allows: API-relevant permissions for an API Integration role, and for any other role, any permission that isn’t system-managed, API-relevant ones included. System-managed permissions are saved only by someone with `ManageAll`; anyone else leaves a role’s system-managed permissions as they were. Changing a role’s type drops the permissions the new type doesn’t show.

***

## Default Roles

The starter ships with two system-managed roles, created by `RoleSeeder`:

| Role                    | Permissions     | Assignment Locked | Assigned When                                               |
| ----------------------- | --------------- | :---------------: | ----------------------------------------------------------- |
| **Super Administrator** | All permissions |         No        | `StakeholderSeeder` runs for NetIDs in `SUPER_ADMIN_NETIDS` |
| **Northwestern User**   | None by default |        Yes        | Automatically when a NetID account is created               |

The **Northwestern User** role serves as a baseline. It confirms the user has authenticated via SSO but grants no application-specific permissions. Add permissions to this role in `RoleSeeder` if your application needs default access for all Northwestern users:

app/Domains/Access/Seeders/RoleSeeder.php

```php
[
    'name' => SystemRole::NorthwesternUser,
    'role_type_id' => $systemManagedRoleId,
    'assignment_locked' => true,
    'permissions' => [
        // Add default permissions for all Northwestern users here
    ],
],
```

***

## Assignment-Locked Roles

Assignment-locked roles have a per-role `assignment_locked` flag that prevents manual assignment or removal through the UI, regardless of permission level, including Super Administrators with `ManageAll`.

### What It Is

When a role is assignment-locked, it cannot be attached to or detached from users through Filament. The role is managed through programmatic processes (SSO provisioning, third-party API integrations, scheduled commands).

### Distinction from System Managed

These are two independent concepts:

| Combination            | Can Edit Definition | Can Assign via UI |
| ---------------------- | ------------------- | ----------------- |
| Neither                | Yes                 | Yes               |
| System Managed only    | No                  | Yes               |
| Assignment Locked only | Yes                 | No                |
| Both                   | No                  | No                |

* **System Managed** controls a role’s *definition*. Its name, permissions, and type are seeder-synced and cannot be edited in the UI.
* **Assignment Locked** controls a role’s *assignment*. It cannot be attached to or detached from users in the UI.

### Use Cases

* Roles driven by external APIs where the application is not the source of truth
* Roles assigned during SSO provisioning that should never be manually changed
* Roles managed by scheduled sync commands from external systems

### How to Enable

Set `assignment_locked => true` in the role seeder:

app/Domains/Access/Seeders/RoleSeeder.php

```php
Role::updateOrCreate(
    ['name' => 'My External Role'],
    [
        'role_type_id' => $roleTypeId,
        'assignment_locked' => true,
    ],
);
```

### Programmatic Assignment

The audited methods (`assignRoleWithAudit`, `removeRoleWithAudit`) work for all origins. The lock is enforced at the UI layer: Filament hides attach/detach actions and filters locked roles from assignment dropdowns. Programmatic code can assign or remove locked roles freely.

### Default Locked Roles

* **Northwestern User** - assignment-locked (managed by SSO provisioning)
* **Super Administrator** - intentionally *not* assignment-locked for onboarding

### Emergency Detachment

For emergency situations, use the `role:force-detach` Artisan command, which uses the `SYSTEM` origin to bypass the lock while preserving the audit trail:

```bash
php artisan role:force-detach username "Northwestern User" --reason="Emergency access fix"
```

***

## Permissions

Permissions are defined as cases in `SystemPermission`, the **single source of truth** for all permissions in the application. The `PermissionSeeder` reads this enum to create and update permission records in the database.

### Default Permissions

| Permission                   | Description                                                                                                     | System Managed | API Relevant |
| ---------------------------- | --------------------------------------------------------------------------------------------------------------- | :------------: | :----------: |
| `ManageAll`                  | Bypasses authorization checks in the panels; API and MCP requests get no bypass                                 |       Yes      |       —      |
| `AccessAdministrationPanel`  | Access to the Filament admin panel                                                                              |       Yes      |       —      |
| `ManageImpersonation`        | Impersonate other users                                                                                         |       Yes      |       —      |
| `ViewUsers`                  | View user profiles and listings                                                                                 |        —       |      Yes     |
| `CreateUsers`                | Create new user accounts                                                                                        |        —       |       —      |
| `EditUsers`                  | Edit existing user accounts                                                                                     |        —       |       —      |
| `ViewRoles`                  | View role definitions and assignments                                                                           |        —       |       —      |
| `EditRoles`                  | Create and edit role definitions                                                                                |        —       |       —      |
| `DeleteRoles`                | Permanently delete roles                                                                                        |       Yes      |       —      |
| `AssignRoles`                | Assign and remove roles from users                                                                              |        —       |       —      |
| `ManageApiAccess`            | Manage API users, service clients, applications and MCP clients, and revoke people’s tokens and connections     |        —       |       —      |
| `ViewApiRequestLogs`         | View API request logs and usage charts                                                                          |        —       |       —      |
| `CreatePersonalAccessTokens` | Create personal access tokens on the Account page                                                               |        —       |       —      |
| `UseMcp`                     | Connect AI clients to the [MCP server](https://laravel-starter.entapp.northwestern.edu/features/mcp/)           |        —       |       —      |
| `ViewAuditLogs`              | View audit trail entries                                                                                        |       Yes      |       —      |
| `ViewLoginRecords`           | View sign-in records and their charts                                                                           |       Yes      |       —      |
| `ViewSupportTickets`         | View support ticket submissions                                                                                 |       Yes      |       —      |
| `ManageAnnouncements`        | Write, publish and end [announcements](https://laravel-starter.entapp.northwestern.edu/features/announcements/) |        —       |       —      |

**System Managed** permissions are security-sensitive and can only be included in system-managed roles or by users with `ManageAll`. They appear in a separate **System-Managed Permissions** list in the role form, which only users with `ManageAll` see.

**API Relevant** permissions are the only ones shown when editing an API Integration role.

### Adding a New Permission

1. **Add a case to `SystemPermission`**

   app/Domains/Access/Enums/SystemPermission.php

   ```php
   case ViewReports = 'view-reports';
   ```

2. **Update the metadata methods**

   Three `match` blocks need the new case:

   ```php
   // Is this permission too sensitive for non-super-admins to assign?
   public function isSystemManaged(): bool
   {
       return match ($this) {
           // ...existing cases...
           self::ViewReports => false,
           default => false,
       };
   }


   // Should this permission appear in API Integration role forms?
   public function isApiRelevant(): bool
   {
       return match ($this) {
           // ...existing cases...
           self::ViewReports => true, // if API consumers need this
           default => false,
       };
   }


   // System-wide or limited to owned resources?
   public function scope(): PermissionScope
   {
       return match ($this) {
           // ...existing cases...
           default => PermissionScope::SystemWide,
       };
   }
   ```

   The `getLabel()` method builds a label from the value (e.g., `'view-reports'` → `"View Reports"`). If the generated label isn’t right, wrap that pipeline in a `match` with a case for your permission and the pipeline as the `default`.

3. **Add a description**

   ```php
   public function description(): string
   {
       return match ($this) {
           // ...existing cases...
           self::ViewReports => 'View reporting dashboards and export report data.',
       };
   }
   ```

4. **Run the seeder**

   ```bash
   php artisan db:seed --class=PermissionSeeder
   ```

   The seeder creates new permissions and updates metadata on existing ones (idempotent).

***

## Super Administrators

Users listed in `SUPER_ADMIN_NETIDS` receive the Super Administrator role (which includes `ManageAll`) via `StakeholderSeeder`:

.env

```bash
SUPER_ADMIN_NETIDS=abc123,xyz789,def456
```

The `ManageAll` permission triggers a `Gate::before()` hook that short-circuits authorization: every `$this->authorize()`, `@can`, and `Gate::allows()` call returns `true`. The exception is a request made with a token. A token is limited to its scopes, and the person’s own permissions and policies decide the rest, so a super administrator’s personal access token gets no bypass.

> **Caution**
>
> When testing new authorization logic, always test with a non-super-admin user. Bugs in policies are invisible when testing with `ManageAll` because the gate bypass runs before your policy code.

***

## Policies

Each model the panels show has a policy in its domain’s `Policies` folder, which Laravel finds by name: `RolePolicy`, `UserPolicy`, `UserLoginRecordPolicy`, `AnnouncementPolicy`, `SupportTicketPolicy`, `ApiRequestLogPolicy`, and `App\Domains\Core\Policies\AuditPolicy` for the audit log and Role Activity.

Both panels use Filament’s strict authorization (`->strictAuthorization()` in each panel provider). A resource whose model has no policy, or whose policy lacks a method a page asks for (`viewAny()`, `view()`, `create()` and so on), throws an exception instead of allowing the page. Give a new resource’s model a policy with every method its pages use. When something else decides, override both `canAccess()` and `canViewAny()` on the resource, as the application and MCP client resources do to ask [`CredentialAccess`](https://laravel-starter.entapp.northwestern.edu/features/api/).

***

## Adding People in Bulk

A role’s **Assigned Users** tab has an **Add People** menu, and the **Users** list has the same menu as **Add People to a Role**. **Paste NetIDs or Emails** takes a list separated by commas, spaces or line breaks; **Upload a CSV File** takes a file with a NetID or email column, and optional first and last name columns, mapped in Filament’s import modal. On the Users list you choose the role. Either way, up to 1,000 people at a time.

Each person goes through `App\Domains\Access\Actions\AddPersonToRole`:

* A NetID, Northwestern email address or employee ID is looked up in [Directory Search](https://laravel-starter.entapp.northwestern.edu/northwestern-integrations/directory-search/), and the account is created or brought up to date.
* Any other email address that matches no one becomes a local account that signs in with an [emailed code](https://laravel-starter.entapp.northwestern.edu/features/authentication/#passwordless-verification-codes), when email-code sign-in is on. No code is sent; they request one when they first sign in.
* The role is given with `assignRoleWithAudit()` and the `BulkAssignment` origin, so it shows in Role Activity like any other assignment.

The list becomes a Filament import, processed on the queue in chunks of 25 as the administrator who started it. When it finishes, they get a notification saying how many people were added, with a download of everyone who wasn’t and why: they already had the role, weren’t in the directory, are an API user, have a deactivated account (only **Reactivate** on their page brings it back), or are the administrator, since nobody adds themselves to a role. The download works until the failed rows are pruned, after `FAILED_IMPORT_ROW_RETENTION_DAYS` (30 days by default).

Adding people in bulk needs both `AssignRoles` and `CreateUsers`. It isn’t offered for assignment-locked roles, even to super administrators, or for API Integration roles, whose users a NetID or email address never finds. Pasted lists start from `App\Domains\Access\Actions\AddPeopleToRole`, and uploaded files from Filament’s `ImportAction`; both use `App\Filament\Administration\Imports\AddPeopleToRoleImporter`.

## Audited Role Changes

The starter makes Spatie’s `assignRole()`, `removeRole()`, and `syncRoles()` methods **private** on the User model, forcing all role changes through audited methods.

### `assignRoleWithAudit()`

```php
$user->assignRoleWithAudit(
    roles: $role,
    origin: RoleModificationOrigin::UiAction,
    context: ['reason' => 'Promoted to team lead'],
);
```

It throws an `InvalidArgumentException`, and assigns nothing, when a role doesn’t suit the user: an API Integration role for anyone but an API user, or another role for an API user (`Role::suits()`).

### `removeRoleWithAudit()`

```php
$user->removeRoleWithAudit(
    roles: $role,
    origin: RoleModificationOrigin::NetIdStatusChange,
    context: ['netid_action' => 'deactivate'],
);
```

Both methods create an audit entry capturing:

* **Before state** - all roles the user had before the change
* **After state** - all roles the user has after the change
* **Origin** - why the change happened
* **Context** - optional additional metadata

### Origin Types

The `RoleModificationOrigin` tracks **why** a role change occurred:

| Origin              | Initiated By     | Used When                                               |
| ------------------- | ---------------- | ------------------------------------------------------- |
| `UiAction`          | An administrator | Admin assigns/removes a role in Filament                |
| `BulkAssignment`    | An administrator | Admin adds a pasted list or a CSV of people to a role   |
| `SsoProvisioning`   | The application  | Northwestern User role given to a new NetID account     |
| `NetIdStatusChange` | The application  | Roles stripped when a NetID is deactivated via EventHub |
| `RemovedByDeletion` | The application  | Roles removed from users when a role is deleted         |
| `System`            | The application  | Programmatic changes (seeders, Artisan commands)        |

The enum only provides a label, color and icon for each origin. The “Initiated By” column is descriptive; the code has no manual or programmatic flag.

The Filament UI prevents manual assignment and removal for assignment-locked roles. Programmatic origins are allowed; the lock is not enforced at the domain layer.

### Audited Permission Sync

When editing a role’s permissions in Filament, `syncPermissionsWithAudit()` creates an audit entry with before/after snapshots of the permission set. An audit entry is only created when the permissions actually change.

***

## Role-Specific Permission Checks

The `TracksPermissionSources` trait on the User model lets you check not just *if* a user has a permission, but *which role* grants it.

| Method                                      | Returns                        | Description                                              |
| ------------------------------------------- | ------------------------------ | -------------------------------------------------------- |
| `hasPermissionFromRole($permission, $role)` | `bool`                         | Check if a specific role grants a permission to the user |
| `getRolesWithPermission($permission)`       | `Collection<Role>`             | Get all of the user’s roles that grant a permission      |
| `getPermissionsFromRole($role)`             | `Collection<SystemPermission>` | Get all permissions the user has from a specific role    |

***

## Key Classes

| Class                     | Purpose                                                                          |
| ------------------------- | -------------------------------------------------------------------------------- |
| `SystemPermission`        | Single source of truth for all permissions (cases, metadata, seeder)             |
| `RoleTypeEnum`            | Defines role type categories and their behavioral rules                          |
| `SystemRole`              | Names for the two system-managed roles                                           |
| `RoleModificationOrigin`  | Records why a role change occurred, with a label, color and icon for each origin |
| `AuditsRoles`             | Trait providing `assignRoleWithAudit()` / `removeRoleWithAudit()`                |
| `AuditsPermissions`       | Trait providing `syncPermissionsWithAudit()`                                     |
| `TracksPermissionSources` | Trait for querying which roles grant which permissions                           |
| `RoleSeeder`              | Creates system roles with their permissions                                      |
| `PermissionSeeder`        | Syncs `SystemPermission` cases to the database                                   |
