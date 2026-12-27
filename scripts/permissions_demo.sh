#!/usr/bin/env bash
# permissions_demo.sh - shows Linux file permissions (DAC) step by step.
# Run it:  bash scripts/permissions_demo.sh
# It only touches a temporary folder, so it is safe to run.
# Take screenshots of the output for the report.

set -u
ROOT="$(cd "$(dirname "$0")/.." && pwd)"   # project folder (found before we change directory)
DIR="$(mktemp -d)"
cd "$DIR" || exit 1

step() { echo; echo "=== $1 ==="; }

step "1. Who am I?"
id

step "2. Create a file. The owner is me, so the owner decides who gets access (DAC)."
echo "secret grades" > grades.txt
ls -l grades.txt

step "3. chmod 600: owner read+write, nobody else gets anything"
chmod 600 grades.txt
ls -l grades.txt

step "4. chmod 640: owner read+write, group read, others nothing"
chmod 640 grades.txt
ls -l grades.txt

step "5. chmod 644: everyone can read"
chmod 644 grades.txt
ls -l grades.txt

step "6. Same thing with letters: remove read for others"
chmod o-r grades.txt
ls -l grades.txt

step "7. A script needs the execute bit (x). chmod 750 = owner all, group read+execute"
printf '#!/bin/sh\necho hello\n' > run.sh
ls -l run.sh
chmod 750 run.sh
ls -l run.sh
./run.sh

step "8. Try to read the file as a different user (needs sudo, skipped if not available)"
chmod 600 grades.txt
chmod 755 "$DIR"
if [ "$(id -u)" -eq 0 ] && command -v setpriv >/dev/null 2>&1; then
  echo "As user 'nobody' (running as root, so we switch user with setpriv):"
  setpriv --reuid=nobody --regid=nogroup --clear-groups cat grades.txt 2>&1 || echo "-> denied, as expected"
elif command -v sudo >/dev/null 2>&1 && sudo -n true 2>/dev/null; then
  echo "As user 'nobody':"
  sudo -n -u nobody cat grades.txt 2>&1 || echo "-> denied, as expected"
else
  echo "sudo not available here. Test this on your own Linux machine:"
  echo "  sudo -u nobody cat $DIR/grades.txt   (should say Permission denied)"
fi

step "9. chown changes the owner (needs root, skipped if not root)"
if [ "$(id -u)" -eq 0 ]; then
  chown nobody:nogroup grades.txt
  ls -l grades.txt
else
  echo "Not root, so skipped. As root you would run: chown nobody:nogroup grades.txt"
fi

step "10. Apply the same idea to this project: keep the database private"
if [ -d "$ROOT/data" ]; then
  chmod 750 "$ROOT/data"
  [ -f "$ROOT/data/app.db" ] && chmod 640 "$ROOT/data/app.db"
  ls -ld "$ROOT/data"
  [ -f "$ROOT/data/app.db" ] && ls -l "$ROOT/data/app.db"
else
  echo "Run the web app once first so the data folder exists."
fi

step "11. MAC on Linux (SELinux / AppArmor) - what is active on this machine?"
if command -v getenforce >/dev/null 2>&1; then
  echo "SELinux: $(getenforce)"
elif command -v aa-status >/dev/null 2>&1; then
  aa-status 2>&1 | head -3
else
  echo "Neither SELinux nor AppArmor tools found here."
  echo "Idea to explain in the report: with MAC the SYSTEM policy decides, and a file owner cannot override it."
fi

cd / && rm -rf "$DIR"
echo; echo "Demo finished."
