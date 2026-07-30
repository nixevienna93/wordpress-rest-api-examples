# WordPress REST API Examples

Practical examples for reading and creating WordPress content, authenticating with JWT, uploading media, building custom endpoints, and handling pagination.

## Requirements

- WordPress 6.2 or newer
- HTTPS for authenticated production requests
- A WordPress user with the required capabilities
- Optional: **JWT Authentication for WP REST API** for the JWT examples
- Optional: the included **REST Examples Endpoint** plugin for the custom route

Replace `https://wordpress.example.com` in the examples with your WordPress URL.

## 1. Get Posts

Public posts do not normally require authentication.

```bash
curl "https://wordpress.example.com/wp-json/wp/v2/posts?per_page=10&_embed"
```

JavaScript:

```js
const response = await fetch(
  'https://wordpress.example.com/wp-json/wp/v2/posts?per_page=10&_embed'
);

if (!response.ok) {
  throw new Error(`WordPress returned ${response.status}`);
}

const posts = await response.json();
console.log(posts);
```

Useful query parameters:

- `per_page=10` controls the number of results.
- `page=2` requests a specific page.
- `_embed` includes related authors and featured media.
- `search=keyword` searches posts.
- `slug=hello-world` finds a post by slug.
- `status=publish` limits results by status.

## 2. JWT Authentication

WordPress core does not issue JWT tokens. Install and configure a compatible JWT authentication plugin before using this example.

For the commonly used **JWT Authentication for WP REST API** plugin, request a token with:

```bash
curl --request POST \
  "https://wordpress.example.com/wp-json/jwt-auth/v1/token" \
  --header "Content-Type: application/json" \
  --data '{
    "username": "your-username",
    "password": "your-password"
  }'
```

Example response:

```json
{
  "token": "YOUR_JWT_TOKEN",
  "user_email": "editor@example.com",
  "user_nicename": "editor",
  "user_display_name": "Editor"
}
```

Store the token securely and send it in the `Authorization` header:

```bash
curl "https://wordpress.example.com/wp-json/wp/v2/users/me" \
  --header "Authorization: Bearer YOUR_JWT_TOKEN"
```

Validate a token:

```bash
curl --request POST \
  "https://wordpress.example.com/wp-json/jwt-auth/v1/token/validate" \
  --header "Authorization: Bearer YOUR_JWT_TOKEN"
```

Do not store JWT tokens in source control. Browser applications should avoid long-lived tokens in `localStorage` when an `HttpOnly`, `Secure`, and `SameSite` cookie architecture is available.

## 3. Create a Post

The authenticated user must have permission to create posts.

```bash
curl --request POST \
  "https://wordpress.example.com/wp-json/wp/v2/posts" \
  --header "Authorization: Bearer YOUR_JWT_TOKEN" \
  --header "Content-Type: application/json" \
  --data '{
    "title": "Created through the REST API",
    "content": "<p>This post was created remotely.</p>",
    "status": "draft"
  }'
```

JavaScript:

```js
const response = await fetch(
  'https://wordpress.example.com/wp-json/wp/v2/posts',
  {
    method: 'POST',
    headers: {
      Authorization: `Bearer ${token}`,
      'Content-Type': 'application/json',
    },
    body: JSON.stringify({
      title: 'Created through the REST API',
      content: '<p>This post was created remotely.</p>',
      status: 'draft',
    }),
  }
);

const post = await response.json();

if (!response.ok) {
  throw new Error(post.message || 'Post creation failed');
}

console.log(post.id, post.link);
```

Start with `status: "draft"` while testing. Publishing requires the appropriate WordPress capability.

## 4. Upload an Image

Send the raw file body to the media endpoint. The authenticated user must have permission to upload files.

```bash
curl --request POST \
  "https://wordpress.example.com/wp-json/wp/v2/media" \
  --header "Authorization: Bearer YOUR_JWT_TOKEN" \
  --header "Content-Disposition: attachment; filename=team-photo.jpg" \
  --header "Content-Type: image/jpeg" \
  --data-binary "@team-photo.jpg"
```

Browser JavaScript:

```js
async function uploadImage(file, token) {
  const response = await fetch(
    'https://wordpress.example.com/wp-json/wp/v2/media',
    {
      method: 'POST',
      headers: {
        Authorization: `Bearer ${token}`,
        'Content-Disposition': `attachment; filename="${file.name}"`,
        'Content-Type': file.type || 'application/octet-stream',
      },
      body: file,
    }
  );

  const media = await response.json();

  if (!response.ok) {
    throw new Error(media.message || 'Upload failed');
  }

  return media;
}
```

Use the returned media ID as a post's featured image:

```bash
curl --request POST \
  "https://wordpress.example.com/wp-json/wp/v2/posts/123" \
  --header "Authorization: Bearer YOUR_JWT_TOKEN" \
  --header "Content-Type: application/json" \
  --data '{ "featured_media": 456 }'
```

Validate file type and size in the client for user experience, but rely on WordPress for authoritative server-side validation.

## 5. Pagination

WordPress collection endpoints return pagination information in response headers:

- `X-WP-Total` is the total number of matching records.
- `X-WP-TotalPages` is the total number of available pages.

```js
async function getPostPage(page = 1, perPage = 10) {
  const url = new URL(
    'https://wordpress.example.com/wp-json/wp/v2/posts'
  );

  url.searchParams.set('page', String(page));
  url.searchParams.set('per_page', String(perPage));
  url.searchParams.set('_embed', '1');

  const response = await fetch(url);

  if (!response.ok) {
    throw new Error(`WordPress returned ${response.status}`);
  }

  return {
    posts: await response.json(),
    page,
    perPage,
    total: Number(response.headers.get('X-WP-Total') || 0),
    totalPages: Number(response.headers.get('X-WP-TotalPages') || 0),
  };
}
```

Example usage:

```js
const result = await getPostPage(2, 10);

console.log(`Page ${result.page} of ${result.totalPages}`);
console.log(result.posts);
```

WordPress normally limits `per_page` to a maximum of 100.

## 6. Custom Endpoint

The included plugin registers:

```text
GET /wp-json/examples/v1/dashboard
```

The endpoint requires authentication and the `edit_posts` capability.

```bash
curl "https://wordpress.example.com/wp-json/examples/v1/dashboard?limit=5" \
  --header "Authorization: Bearer YOUR_JWT_TOKEN"
```

Example response:

```json
{
  "site": "Example Site",
  "currentUser": {
    "id": 4,
    "name": "Editor"
  },
  "counts": {
    "published": 24,
    "drafts": 3
  },
  "recentPosts": []
}
```

Install `wordpress-plugin/rest-examples-endpoint.zip` through **Plugins → Add New → Upload Plugin** to enable it.

## Alternative: Application Passwords

For server-to-server scripts, WordPress core Application Passwords are often simpler than adding JWT. Create one from the user's profile, use HTTPS, and send the username and application password with HTTP Basic Authentication.

```bash
curl --user "username:xxxx xxxx xxxx xxxx xxxx xxxx" \
  "https://wordpress.example.com/wp-json/wp/v2/users/me"
```

Never expose an Application Password in browser-side JavaScript.

## Security Checklist

- Use HTTPS for every authenticated request.
- Keep passwords and tokens out of Git and frontend bundles.
- Give API users the minimum required WordPress role.
- Use a `permission_callback` on every custom endpoint.
- Validate and sanitize every request parameter.
- Escape data when rendering it.
- Restrict CORS to trusted origins instead of allowing every origin.
- Use drafts while testing content creation.
- Rotate or revoke credentials when they may have been exposed.
- Do not invent your own JWT signing or validation implementation.

## Included Files

```text
wordpress-rest-api-examples/
├── examples/
│   ├── browser-client.js
│   ├── curl-examples.sh
│   └── requests.http
├── wordpress-plugin/
│   ├── rest-examples-endpoint/
│   │   └── rest-examples-endpoint.php
│   └── rest-examples-endpoint.zip
└── README.md
```
