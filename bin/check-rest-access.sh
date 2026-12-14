#!/usr/bin/env bash
# Check that logged-out visitors can't read the users or comments REST
# endpoints, in any letter case. WordPress matches REST routes
# case-insensitively, so /wp/v2/Users reaches the users endpoint.
#
# Assumes the default settings: REST API access hides the users endpoints,
# and comments are disabled.
#
# Usage: bin/check-rest-access.sh https://example.test
set -euo pipefail

site="${1:?Usage: $0 <site URL>}"
site="${site%/}"
failed=0

for route in \
	/wp/v2/users /wp/v2/Users /WP/V2/USERS /wp/v2/users/1 /wp/v2/USERS/1 /wp/v2/users/me/ \
	/wp/v2/comments /wp/v2/Comments /WP/V2/COMMENTS/ /wp/v2/Comments/1; do
	status="$(curl -s -o /dev/null -w '%{http_code}' "$site/?rest_route=$route")"

	if [ "$status" = 200 ]; then
		echo "FAIL $route returned 200 to a logged-out visitor"
		failed=1
	else
		echo "ok   $route ($status)"
	fi
done

exit "$failed"
