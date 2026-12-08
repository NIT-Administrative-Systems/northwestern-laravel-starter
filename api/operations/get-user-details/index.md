# Get authenticated user details

GET

/api/v1/me

Select code samplecURL (shell:curl)

```js
const url = 'https://example.com/api/v1/me';
const options = {method: 'GET', headers: {Authorization: 'Bearer <token>'}};


try {
  const response = await fetch(url, options);
  const data = await response.json();
  console.log(data);
} catch (error) {
  console.error(error);
}
```

```sh
curl --request GET \
  --url https://example.com/api/v1/me \
  --header 'Authorization: Bearer <token>'
```

## Authorizations

* **[oauth2](https://laravel-starter.entapp.northwestern.edu/api/#oauth2)**
* **[bearerToken](https://laravel-starter.entapp.northwestern.edu/api/#bearertoken)**

## Responses

### 200

Authenticated user profile.

Media typeapplication/json

> object
>
> **data**
>
> required
>
> > object
> >
> > **id**
> >
> > required
> >
> > integer format: int64
> >
> > #### Example
> >
> > ```json
> > 1024
> > ```
> >
> > **username**
> >
> > required
> >
> > string
> >
> > #### Example
> >
> > ```plaintext
> > abc123
> > ```
> >
> > **auth_type**
> >
> > required
> >
> > How the user authenticates to the application.
> >
> > string
> >
> > Allowed values: sso local api
> >
> > #### Example
> >
> > ```plaintext
> > api
> > ```
> >
> > **first_name**
> >
> > required
> >
> > string
> >
> > #### Example
> >
> > ```plaintext
> > NUIT
> > ```
> >
> > **last_name**
> >
> > required
> >
> > string
> >
> > #### Example
> >
> > ```plaintext
> > API
> > ```
> >
> > **full_name**
> >
> > required
> >
> > string
> >
> > #### Example
> >
> > ```plaintext
> > NUIT API
> > ```
> >
> > **email**
> >
> > required
> >
> > string format: email
> >
> > #### Example
> >
> > ```plaintext
> > nuit.api@example.edu
> > ```
> >
> > **primary_affiliation**
> >
> > Primary Northwestern affiliation for the user.
> >
> > string | null
> >
> > Allowed values: student faculty staff affiliate not-matched
> >
> > #### Example
> >
> > ```plaintext
> > not-matched
> > ```
> >
> > **departments**
> >
> > Array\<string>
> >
> > #### Example
> >
> > ```json
> > [
> >   "IT Services",
> >   "Information Security"
> > ]
> > ```
> >
> > **job_titles**
> >
> > Array\<string>
> >
> > #### Example
> >
> > ```json
> > [
> >   "Systems Administrator"
> > ]
> > ```
> >
> > **created_at**
> >
> > string | null format: date-time
> >
> > #### Example
> >
> > ```plaintext
> > 2023-11-06T15:20:00Z
> > ```
> >
> > **updated_at**
> >
> > string | null format: date-time
> >
> > #### Example
> >
> > ```plaintext
> > 2024-04-09T18:45:10Z
> > ```
> >
> > **roles**
> >
> > Array\<object> | null
> >
> > > object
> > >
> > > **id**
> > >
> > > required
> > >
> > > integer format: int64
> > >
> > > #### Example
> > >
> > > ```json
> > > 4
> > > ```
> > >
> > > **name**
> > >
> > > required
> > >
> > > string
> > >
> > > #### Example
> > >
> > > ```plaintext
> > > Content Manager
> > > ```
> > >
> > > **assignment_locked**
> > >
> > > boolean
> > >
> > > #### Example
> > >
> > > ```json
> > > false
> > > ```
> > >
> > > **role_type**
> > >
> > > Included when the role_type relationship is loaded.
> > >
> > > One of:
> > >
> > > **object**
> > >
> > > Included when the role_type relationship is loaded.
> > >
> > > > object
> > > >
> > > > **slug**
> > > >
> > > > required
> > > >
> > > > string
> > > >
> > > > Allowed values: system-managed application-admin application-role api-integration
> > > >
> > > > #### Example
> > > >
> > > > ```plaintext
> > > > api-integration
> > > > ```
> > > >
> > > > **label**
> > > >
> > > > required
> > > >
> > > > string
> > > >
> > > > #### Example
> > > >
> > > > ```plaintext
> > > > API Integration
> > > > ```
> > >
> > > **null**
> > >
> > > null
> > >
> > > **created_at**
> > >
> > > string | null format: date-time
> > >
> > > #### Example
> > >
> > > ```plaintext
> > > 2025-01-15T18:00:00Z
> > > ```
> > >
> > > **updated_at**
> > >
> > > string | null format: date-time
> > >
> > > #### Example
> > >
> > > ```plaintext
> > > 2025-04-21T12:05:23Z
> > > ```
> > >
> > > **permissions**
> > >
> > > Included when permissions are eager loaded.
> > >
> > > Array\<object> | null
> > >
> > > > object
> > > >
> > > > **id**
> > > >
> > > > required
> > > >
> > > > integer format: int64
> > > >
> > > > #### Example
> > > >
> > > > ```json
> > > > 17
> > > > ```
> > > >
> > > > **name**
> > > >
> > > > required
> > > >
> > > > Machine-friendly permission name.
> > > >
> > > > string
> > > >
> > > > #### Example
> > > >
> > > > ```plaintext
> > > > manage-users
> > > > ```
> > > >
> > > > **label**
> > > >
> > > > required
> > > >
> > > > Human readable permission label.
> > > >
> > > > string
> > > >
> > > > #### Example
> > > >
> > > > ```plaintext
> > > > Manage Users
> > > > ```
> > > >
> > > > **description**
> > > >
> > > > string | null
> > > >
> > > > #### Example
> > > >
> > > > ```plaintext
> > > > Allows creating, editing, and disabling user accounts.
> > > > ```
> > > >
> > > > **scope**
> > > >
> > > > required
> > > >
> > > > Whether this permission applies system-wide or only to the authenticated user’s context.
> > > >
> > > > string
> > > >
> > > > Allowed values: system-wide personal
> > > >
> > > > #### Example
> > > >
> > > > ```plaintext
> > > > system-wide
> > > > ```
> > > >
> > > > **system_managed**
> > > >
> > > > required
> > > >
> > > > boolean
> > > >
> > > > #### Example
> > > >
> > > > ```json
> > > > false
> > > > ```
> > > >
> > > > **api_relevant**
> > > >
> > > > required
> > > >
> > > > Whether this permission impacts API access patterns.
> > > >
> > > > boolean
> > > >
> > > > #### Example
> > > >
> > > > ```json
> > > > true
> > > > ```
> > > >
> > > > **created_at**
> > > >
> > > > string | null format: date-time
> > > >
> > > > #### Example
> > > >
> > > > ```plaintext
> > > > 2024-02-10T16:22:00Z
> > > > ```
> > > >
> > > > **updated_at**
> > > >
> > > > string | null format: date-time
> > > >
> > > > #### Example
> > > >
> > > > ```plaintext
> > > > 2024-04-02T19:43:12Z
> > > > ```
> > >
> > > **users_count**
> > >
> > > Included when a user count aggregate is loaded.
> > >
> > > integer | null
> > >
> > > #### Example
> > >
> > > ```json
> > > 18
> > > ```

#### Example

```json
{
  "data": {
    "id": 1,
    "username": "waw1234",
    "auth_type": "api",
    "first_name": "NUIT",
    "last_name": "API",
    "full_name": "NUIT API",
    "email": null,
    "primary_affiliation": "not-matched",
    "departments": [],
    "job_titles": [],
    "created_at": "2025-11-06T15:20:00+00:00",
    "updated_at": "2025-04-09T18:45:10+00:00",
    "roles": [
      {
        "id": 1,
        "name": "API Role",
        "role_type": {
          "slug": "api-integration",
          "label": "API Integration"
        },
        "created_at": "2025-11-06T15:20:00+00:00",
        "updated_at": "2025-11-06T15:20:00+00:00",
        "permissions": [
          {
            "id": 1,
            "name": "view-users",
            "label": "View Users",
            "description": "Allows viewing all user profiles and their details.",
            "scope": "system-wide",
            "system_managed": false,
            "api_relevant": true,
            "created_at": "2025-11-06T15:20:00+00:00",
            "updated_at": "2025-11-06T15:20:00+00:00"
          }
        ]
      }
    ]
  }
}
```

### 401

Missing or invalid bearer token.

Media typeapplication/json

Standard RFC 9457 problem details envelope.

> object
>
> **type**
>
> required
>
> string format: uri
>
> #### Example
>
> ```plaintext
> about:blank
> ```
>
> **title**
>
> required
>
> string
>
> #### Example
>
> ```plaintext
> Unauthorized
> ```
>
> **status**
>
> required
>
> integer
>
> #### Example
>
> ```json
> 401
> ```
>
> **detail**
>
> string | null
>
> #### Example
>
> ```plaintext
> Authentication failed
> ```
>
> **instance**
>
> required
>
> string format: uri-reference
>
> #### Example
>
> ```plaintext
> /api/v1/me
> ```
>
> **trace_id**
>
> Unique identifier for the API request (if available).
>
> string | null
>
> #### Example
>
> ```plaintext
> b4f5aa7a-1470-4d92-8d3c-98e7c7de9f5f
> ```

#### Example

```json
{
  "type": "about:blank",
  "title": "Unauthorized",
  "status": 401,
  "detail": "Authentication failed",
  "instance": "/api/v1/me",
  "trace_id": "b4f5aa7a-1470-4d92-8d3c-98e7c7de9f5f"
}
```
