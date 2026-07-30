#!/usr/bin/env sh

BASE_URL="https://wordpress.example.com"
TOKEN="YOUR_JWT_TOKEN"

curl "$BASE_URL/wp-json/wp/v2/posts?page=1&per_page=10&_embed"

curl --request POST "$BASE_URL/wp-json/wp/v2/posts" \
  --header "Authorization: Bearer $TOKEN" \
  --header "Content-Type: application/json" \
  --data '{"title":"REST API draft","content":"<p>Example content</p>","status":"draft"}'

curl --request POST "$BASE_URL/wp-json/wp/v2/media" \
  --header "Authorization: Bearer $TOKEN" \
  --header "Content-Disposition: attachment; filename=example.jpg" \
  --header "Content-Type: image/jpeg" \
  --data-binary "@example.jpg"

curl "$BASE_URL/wp-json/examples/v1/dashboard?limit=5" \
  --header "Authorization: Bearer $TOKEN"
