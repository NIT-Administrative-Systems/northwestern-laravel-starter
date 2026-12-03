# Wildcard Photos

The Wildcard Photos integration downloads a user’s Northwestern Wildcard ID card photo from the Directory Search API and stores it on the default disk ([File Storage](https://laravel-starter.entapp.northwestern.edu/features/file-storage/)). Photos are served to the application via time-limited signed URLs.

This feature is disabled by default and can be enabled with a single environment variable.

## How It Works

1. **Photo sync triggered**

   When a user is fetched from the directory, `FindOrUpdateUserFromDirectory` dispatches a `DownloadWildcardPhotoJob` if `WILDCARD_PHOTO_SYNC_ENABLED` is true. It runs synchronously only when an administrator creates a user or uses **Refresh from Directory** in the administration panel; otherwise, as during SSO sign-in or when adding people in bulk, it is queued.

2. **LDAP photo retrieval**

   The job calls `DirectorySearch::lookupByNetId()` with 3 retries and 100ms delay. The `jpegPhoto` attribute in the LDAP response contains the base64-encoded photo.

3. **Storage**

   The decoded photo is written to `wildcard-photos/{netid}.jpg` on the default disk. The user record is updated with the `wildcard_photo_s3_key` and `wildcard_photo_last_synced_at` timestamp. If the lookup fails, no photo is found, or the upload fails, the existing key and timestamp are left unchanged.

4. **Serving photos**

   The photo is the user’s Filament avatar: `User::getFilamentAvatarUrl()` returns the photo route. `WildcardPhotoController` generates a 30-minute signed URL on the same disk and returns a redirect response. If no photo is stored, or the viewer fails the `view` gate, it redirects to the default profile image instead.

***

## Authorization

The photo endpoint requires authentication and checks `Gate::allows('view', $user)` before returning the photo URL. This ensures users can only access photos they are authorized to see.

The response includes `Cache-Control: private, max-age=1800` (30 minutes) to match the signed URL’s lifetime.

***

## Routes

| Method | URI                            | Name                   | Notes                                                                                                                                |
| ------ | ------------------------------ | ---------------------- | ------------------------------------------------------------------------------------------------------------------------------------ |
| `GET`  | `/users/{user}/wildcard-photo` | `users.wildcard-photo` | Only registered when the feature is enabled. Finds deactivated users too, so their photo still shows on their page in Administration |

***

## Enabling the Feature

.env

```bash
WILDCARD_PHOTO_SYNC_ENABLED=true
```

When disabled, the photo route is not registered and the `DownloadWildcardPhotoJob` is not dispatched during sign-in. The feature is completely inert.

> **Note**
>
> Photos use the default disk’s temporary URLs: presigned URLs on `s3`, or links the application serves itself on `local`. Neither needs setup beyond [File Storage](https://laravel-starter.entapp.northwestern.edu/features/file-storage/).
