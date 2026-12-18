#!/usr/bin/env bash
# End-to-end HTTP tests for the three approved user journeys (J1, J2, J3).
# Requires: the app running (docker compose up -d), curl, and docker.
# Run:  bash tests/e2e_test.sh            (BASE defaults to http://localhost:8088)
set -u
BASE="${BASE:-http://localhost:8088}"
JAR="$(mktemp)"; ANON="$(mktemp)"; OUT="$(mktemp)"
PASS=0; FAIL=0

db() { docker compose exec -T db mysql -uroot -prootpass -N -B seed_inventory -e "$1" 2>/dev/null; }
ok() { if [ "$2" = "true" ]; then PASS=$((PASS+1)); echo "PASS  $1"; else FAIL=$((FAIL+1)); echo "FAIL  $1"; fi; }
token() { grep -o 'name="csrf_token" value="[a-f0-9]*"' "$OUT" | head -1 | sed 's/.*value="//;s/"//'; }
# GET or POST, saving the body to $OUT and printing the HTTP status code.
req() { local jar="$1"; shift; curl -s -o "$OUT" -w '%{http_code}' -b "$jar" -c "$jar" "$@"; }

echo "== J1 Browse or discover =="
code=$(req "$ANON" "$BASE/index.php")
ok "T01 inventory page loads (200)" "$([ "$code" = 200 ] && echo true || echo false)"
rows=$(grep -c '<tr class=' "$OUT"); dbrows=$(db "SELECT COUNT(*) FROM seeds")
ok "T02 unfiltered list shows every DB row ($rows of $dbrows)" "$([ "$rows" = "$dbrows" ] && echo true || echo false)"
code=$(req "$ANON" "$BASE/index.php?search=basil")
rows=$(grep -c '<tr class=' "$OUT"); dbrows=$(db "SELECT COUNT(*) FROM seeds WHERE name LIKE '%basil%' OR type LIKE '%basil%' OR category LIKE '%basil%'")
ok "T03 GET ?search=basil returns matching rows only ($rows = DB $dbrows)" "$([ "$code" = 200 ] && [ "$rows" = "$dbrows" ] && echo true || echo false)"
code=$(req "$ANON" "$BASE/index.php?type=Wildflower&category=Native")
rows=$(grep -c '<tr class=' "$OUT"); dbrows=$(db "SELECT COUNT(*) FROM seeds WHERE type='Wildflower' AND category='Native'")
ok "T04 type + category filters combine ($rows = DB $dbrows)" "$([ "$rows" = "$dbrows" ] && echo true || echo false)"
req "$ANON" "$BASE/index.php?search=zzzz-no-such-seed" >/dev/null
ok "T05 no-results state is shown" "$(grep -q 'data-testid="no-results"' "$OUT" && echo true || echo false)"
req "$ANON" "$BASE/index.php?search=%3Cscript%3Ealert(1)%3C%2Fscript%3E" >/dev/null
ok "T06 search text is HTML-escaped (no XSS)" "$(grep -q '<script>alert(1)' "$OUT" && echo false || echo true)"
req "$ANON" "$BASE/index.php?search=%27%20OR%201%3D1%20--%20" >/dev/null
ok "T07 SQL injection in search returns no rows" "$(grep -q 'data-testid="no-results"' "$OUT" && echo true || echo false)"
low=$(grep -o 'data-testid="low">[0-9]*' "$OUT" | grep -o '[0-9]*$'); dblow=$(db "SELECT COUNT(*) FROM seeds WHERE quantity < 5")
ok "T08 low-stock count matches DB ($low = $dblow)" "$([ "$low" = "$dblow" ] && echo true || echo false)"
code=$(curl -s -o "$OUT" -w '%{http_code}' -D - "$BASE/export.php" | tail -1)
ok "T09 CSV export downloads with a header row" "$(grep -q 'Quantity (packets)' "$OUT" && echo true || echo false)"

echo "== Access control (anonymous) =="
code=$(req "$ANON" "$BASE/add_seed.php")
ok "T10 anonymous GET add_seed.php redirects to login (302)" "$([ "$code" = 302 ] && echo true || echo false)"
before=$(db "SELECT COUNT(*) FROM seeds")
code=$(req "$ANON" -X POST -d "name=Hack&type=x&category=x&quantity=1&date_added=2026-12-01" "$BASE/add_seed.php")
after=$(db "SELECT COUNT(*) FROM seeds")
ok "T11 anonymous POST add_seed.php is rejected (403, no row added)" "$([ "$code" = 403 ] && [ "$before" = "$after" ] && echo true || echo false)"
q1=$(db "SELECT quantity FROM seeds WHERE id=1")
code=$(req "$ANON" -X POST -d "name=Hack&type=x&category=x&quantity=999&date_added=2026-12-01" "$BASE/edit_seed.php?id=1")
q2=$(db "SELECT quantity FROM seeds WHERE id=1")
ok "T12 anonymous POST edit_seed.php is rejected (403, row unchanged)" "$([ "$code" = 403 ] && [ "$q1" = "$q2" ] && echo true || echo false)"
code=$(req "$ANON" -X POST -d "id=1" "$BASE/delete_seed.php")
ok "T13 anonymous POST delete_seed.php is rejected (403)" "$([ "$code" = 403 ] && [ "$(db "SELECT COUNT(*) FROM seeds WHERE id=1")" = 1 ] && echo true || echo false)"

echo "== Login =="
req "$JAR" "$BASE/login.php" >/dev/null; t=$(token)
code=$(req "$JAR" -X POST --data-urlencode "csrf_token=$t" -d "username=manager&password=wrong" "$BASE/login.php")
ok "T14 wrong password is rejected (401)" "$([ "$code" = 401 ] && echo true || echo false)"
t=$(token)
code=$(req "$JAR" -X POST --data-urlencode "csrf_token=$t" -d "username=manager" --data-urlencode "password=SeedBank#2026" "$BASE/login.php")
ok "T15 manager signs in (302 to inventory)" "$([ "$code" = 302 ] && echo true || echo false)"

echo "== J2 Create or submit =="
req "$JAR" "$BASE/add_seed.php" >/dev/null; t=$(token)
before=$(db "SELECT COUNT(*) FROM seeds")
code=$(req "$JAR" -X POST -d "csrf_token=$t&name=Hack&type=x&category=x&quantity=1&date_added=2026-12-01" -d "csrf_token=bad" "$BASE/add_seed.php")
ok "T16 POST with a wrong CSRF token is rejected (400)" "$([ "$code" = 400 ] && [ "$before" = "$(db "SELECT COUNT(*) FROM seeds")" ] && echo true || echo false)"
code=$(req "$JAR" -X POST -d "csrf_token=$t&name=&type=Herb&category=Culinary&quantity=5&date_added=2026-12-01" "$BASE/add_seed.php")
ok "T17 missing name is rejected with a field error (422)" "$([ "$code" = 422 ] && grep -q 'Seed name is required' "$OUT" && echo true || echo false)"
code=$(req "$JAR" -X POST -d "csrf_token=$t&name=Dill&type=Herb&category=Culinary&quantity=-4&date_added=2026-12-01" "$BASE/add_seed.php")
ok "T18 negative quantity is rejected (422)" "$([ "$code" = 422 ] && grep -q 'whole number' "$OUT" && echo true || echo false)"
code=$(req "$JAR" -X POST -d "csrf_token=$t&name=Dill&type=Herb&category=Culinary&quantity=2.5&date_added=2026-12-01" "$BASE/add_seed.php")
ok "T19 decimal quantity is rejected (422)" "$([ "$code" = 422 ] && echo true || echo false)"
code=$(req "$JAR" -X POST -d "csrf_token=$t&name=Dill&type=Herb&category=Culinary&quantity=6&date_added=2026-02-30" "$BASE/add_seed.php")
ok "T20 impossible date is rejected (422)" "$([ "$code" = 422 ] && echo true || echo false)"
ok "T21 no invalid submission reached the DB" "$([ "$before" = "$(db "SELECT COUNT(*) FROM seeds")" ] && echo true || echo false)"
code=$(req "$JAR" -X POST -d "csrf_token=$t&name=Dill (Bouquet)&type=Herb&category=Culinary&quantity=6&date_added=2026-12-01" "$BASE/add_seed.php")
newrow=$(db "SELECT name,quantity FROM seeds WHERE name='Dill (Bouquet)'")
ok "T22 valid seed is inserted (302, row in DB: $newrow)" "$([ "$code" = 302 ] && [ -n "$newrow" ] && echo true || echo false)"
req "$JAR" "$BASE/index.php" >/dev/null
ok "T23 new seed and success message appear in the list" "$(grep -q 'Dill (Bouquet)' "$OUT" && grep -q 'was added to the inventory' "$OUT" && echo true || echo false)"

echo "== J3 Review or update =="
id=$(db "SELECT id FROM seeds WHERE name='Dill (Bouquet)'")
code=$(req "$JAR" "$BASE/edit_seed.php?id=$id")
ok "T24 GET edit_seed.php?id=$id shows the stored values (200)" "$([ "$code" = 200 ] && grep -q 'value="Dill (Bouquet)"' "$OUT" && echo true || echo false)"
t=$(token)
code=$(req "$JAR" -X POST -d "csrf_token=$t&name=Dill (Bouquet)&type=Herb&category=Culinary&quantity=abc&date_added=2026-12-01" "$BASE/edit_seed.php?id=$id")
ok "T25 invalid quantity on update is rejected (422, row unchanged)" "$([ "$code" = 422 ] && [ "$(db "SELECT quantity FROM seeds WHERE id=$id")" = 6 ] && echo true || echo false)"
code=$(req "$JAR" -X POST -d "csrf_token=$t&name=Dill (Bouquet)&type=Herb&category=Culinary&quantity=2&date_added=2026-12-01" "$BASE/edit_seed.php?id=$id")
ok "T26 permitted update changes the row (6 -> $(db "SELECT quantity FROM seeds WHERE id=$id"))" "$([ "$code" = 302 ] && [ "$(db "SELECT quantity FROM seeds WHERE id=$id")" = 2 ] && echo true || echo false)"
req "$JAR" "$BASE/index.php?search=Dill" >/dev/null
ok "T27 updated row now shows the Low stock badge" "$(grep -q 'row-low' "$OUT" && grep -q 'now marked low stock' "$OUT" && echo true || echo false)"
code=$(req "$JAR" "$BASE/edit_seed.php?id=999999")
ok "T28 editing a missing record returns 404" "$([ "$code" = 404 ] && echo true || echo false)"

echo "== Delete (cleanup) =="
req "$JAR" "$BASE/index.php" >/dev/null; t=$(token)
code=$(req "$JAR" -X POST -d "csrf_token=$t&id=$id" "$BASE/delete_seed.php")
ok "T29 manager deletes the test seed (302, row gone)" "$([ "$code" = 302 ] && [ "$(db "SELECT COUNT(*) FROM seeds WHERE id=$id")" = 0 ] && echo true || echo false)"

rm -f "$JAR" "$ANON" "$OUT"
echo; echo "$PASS passed, $FAIL failed"
[ "$FAIL" = 0 ]
