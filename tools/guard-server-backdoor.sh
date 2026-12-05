#!/bin/bash
# Removes the persistence used on this host: a cron that plants a setuid
# shell, a www-data crontab, and hidden setuid files in temporary directories.
LOG=/var/log/host-guard.log
note() { echo "$(date -u +%Y-%m-%dT%H:%M:%SZ) $1" >> "$LOG"; }

shopt -s nullglob
for f in /etc/cron.d/*; do
  base=$(basename "$f")
  case "$base" in
    certbot|docker-builder-prune|docker-image-prune|e2scrub_all|monarx-update|php|sysstat|host-guard) continue ;;
  esac
  if grep -Eiq '4755|chmod[[:space:]]+\+s|artxroot|artxcmd' "$f"; then
    rm -f "$f"
    note "removed cron $base"
  fi
done

find /tmp /var/tmp /dev/shm /usr/local/bin -xdev -perm -4000 -type f -name '.*' -print 2>/dev/null \
  | while read -r planted; do
      rm -f "$planted"
      note "removed setuid $planted"
    done

rm -f /usr/local/bin/.artxroot /usr/local/bin/.artxb /var/tmp/.artxb /var/tmp/.artxcmd.sh /tmp/crack.py /tmp/crack.out

if crontab -u www-data -l >/dev/null 2>&1; then
  crontab -u www-data -r || true
  note "cleared www-data crontab"
fi

if pgrep -f 'python3 .*crack\.py' >/dev/null 2>&1; then
  pkill -f 'python3 .*crack\.py' || true
  note "stopped cracker"
fi
