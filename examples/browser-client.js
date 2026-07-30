const WORDPRESS_URL = 'https://wordpress.example.com';

async function wpRequest(path, options = {}) {
  const response = await fetch(`${WORDPRESS_URL}/wp-json${path}`, {
    ...options,
    headers: {
      Accept: 'application/json',
      ...options.headers,
    },
  });

  const data = await response.json();
  if (!response.ok) throw new Error(data.message || `HTTP ${response.status}`);
  return { data, response };
}

export async function getPosts(page = 1, perPage = 10) {
  const query = new URLSearchParams({ page: String(page), per_page: String(perPage), _embed: '1' });
  const { data, response } = await wpRequest(`/wp/v2/posts?${query}`);
  return { posts: data, total: Number(response.headers.get('X-WP-Total')), totalPages: Number(response.headers.get('X-WP-TotalPages')) };
}

export async function getJwt(username, password) {
  const { data } = await wpRequest('/jwt-auth/v1/token', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ username, password }),
  });
  return data.token;
}

export async function createPost(token, post) {
  const { data } = await wpRequest('/wp/v2/posts', {
    method: 'POST',
    headers: { Authorization: `Bearer ${token}`, 'Content-Type': 'application/json' },
    body: JSON.stringify({ ...post, status: post.status || 'draft' }),
  });
  return data;
}

export async function uploadImage(token, file) {
  const { data } = await wpRequest('/wp/v2/media', {
    method: 'POST',
    headers: { Authorization: `Bearer ${token}`, 'Content-Disposition': `attachment; filename="${file.name}"`, 'Content-Type': file.type || 'application/octet-stream' },
    body: file,
  });
  return data;
}

export async function getDashboard(token, limit = 5) {
  const { data } = await wpRequest(`/examples/v1/dashboard?limit=${encodeURIComponent(limit)}`, { headers: { Authorization: `Bearer ${token}` } });
  return data;
}
