#!/usr/bin/env bash
# test_access.sh - automatic tests for login and role checks.
# 1) Start the server in another terminal:   php -S localhost:8000 -t public
# 2) Run this script from the project folder: bash scripts/test_access.sh
# Optional: BASE=http://localhost:8080 bash scripts/test_access.sh

BASE="${BASE:-http://localhost:8000}"
TMP="$(mktemp -d)"
PASS=0
FAIL=0

# check "test name" "expected" "actual"
check() {
  if [ "$2" = "$3" ]; then
    echo "PASS  $1  (got $3)"
    PASS=$((PASS + 1))
  else
    echo "FAIL  $1  (expected $2, got $3)"
    FAIL=$((FAIL + 1))
  fi
}

# Reads the hidden CSRF token from the login form.
token() {
  curl -s -c "$1" -b "$1" "$BASE/login.php" | grep -o 'name="csrf" value="[^"]*"' | head -1 | sed 's/.*value="//; s/"//'
}

# login JAR USER PASSWORD  -> prints the page text returned after the attempt
login() {
  local t
  t="$(token "$1")"
  curl -s -c "$1" -b "$1" --data-urlencode "csrf=$t" --data-urlencode "username=$2" --data-urlencode "password=$3" "$BASE/login.php"
}

# status JAR PATH -> HTTP status code
status() {
  curl -s -o /dev/null -w '%{http_code}' -b "$1" "$BASE/$2"
}

session_id() { awk '$6=="PHPSESSID"{print $7}' "$1"; }

echo "Testing $BASE"
echo "------------------------------------------------------------"

# 1. Logged-out user is redirected (302) away from protected pages
echo > "$TMP/none"
check "T1  logged out -> dashboard redirects"   302 "$(status "$TMP/none" dashboard.php)"
check "T2  logged out -> admin redirects"       302 "$(status "$TMP/none" admin.php)"

# 2. Wrong password is rejected with a generic message
out="$(login "$TMP/bad" admin wrongpassword)"
check "T3  wrong password rejected"             1 "$(echo "$out" | grep -c 'Wrong username or password')"

# 3. SQL injection text does not log in
out="$(login "$TMP/sqli" "admin' OR '1'='1" "x' OR '1'='1")"
check "T4  SQL injection login rejected"        1 "$(echo "$out" | grep -c 'Wrong username or password')"
check "T5  SQL injection gets no access"        302 "$(status "$TMP/sqli" admin.php)"

# 4. Student
login "$TMP/student" student student123 > /dev/null
check "T6  student -> dashboard"                200 "$(status "$TMP/student" dashboard.php)"
check "T7  student -> staff is denied"          403 "$(status "$TMP/student" staff.php)"
check "T8  student -> admin is denied"          403 "$(status "$TMP/student" admin.php)"

# 5. Staff
login "$TMP/staff" staff staff123 > /dev/null
check "T9  staff -> staff page"                 200 "$(status "$TMP/staff" staff.php)"
check "T10 staff -> admin is denied"            403 "$(status "$TMP/staff" admin.php)"

# 6. Admin
login "$TMP/admin" admin admin123 > /dev/null
check "T11 admin -> staff page"                 200 "$(status "$TMP/admin" staff.php)"
check "T12 admin -> admin page"                 200 "$(status "$TMP/admin" admin.php)"

# 7. Session ID changes after login (stops session fixation)
t="$(token "$TMP/fix")"
before="$(session_id "$TMP/fix")"
curl -s -o /dev/null -c "$TMP/fix" -b "$TMP/fix" --data-urlencode "csrf=$t" -d "username=student&password=student123" "$BASE/login.php"
after="$(session_id "$TMP/fix")"
if [ -n "$before" ] && [ "$before" != "$after" ]; then r=changed; else r=same; fi
check "T13 session ID changes after login"      changed "$r"

# 8. Form without CSRF token is refused
check "T14 POST without CSRF token refused"     400 "$(curl -s -o /dev/null -w '%{http_code}' -d 'username=a&password=b' "$BASE/login.php")"

# 9. Database file cannot be downloaded
check "T15 database file not reachable by URL"  404 "$(curl -s -o /dev/null -w '%{http_code}' "$BASE/../data/app.db")"

# 10. Passwords are stored as hashes
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
h="$(php -r '$p=new PDO("sqlite:'"$ROOT"'/data/app.db"); echo $p->query("SELECT password_hash FROM users WHERE username=\"admin\"")->fetchColumn();')"
case "$h" in '$2y$'*|'$argon2'*) r=hash ;; *) r=plain ;; esac
check "T16 stored password is a hash"           hash "$r"

echo "------------------------------------------------------------"
echo "Passed: $PASS   Failed: $FAIL"
rm -rf "$TMP"
[ "$FAIL" -eq 0 ]
