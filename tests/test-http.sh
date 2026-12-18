#!/usr/bin/env bash
# Jeux d'essai N1-01 à N1-24 via HTTP. Usage : bash tests/test-http.sh
# Recrée la base avant CHAQUE cas, donc les cas sont indépendants.
cd "$(dirname "$0")/.."
PORT=8765
php -S localhost:$PORT -t public >/dev/null 2>&1 & SRV=$!
trap 'kill $SRV 2>/dev/null' EXIT
sleep 1
pass=0; fail=0
cas() { # id  client menu couverts debut fin  attendu(OK|R1|R2|R3|R4)
  php bin/init-db.php >/dev/null
  local rep; rep=$(curl -s -X POST "http://localhost:$PORT/reserver" \
    --data-urlencode "client=$2" --data-urlencode "menu=$3" --data-urlencode "couverts=$4" \
    --data-urlencode "date_debut=$5" --data-urlencode "date_fin=$6" --data-urlencode "date_jour=2026-03-02")
  local n; n=$(php -r '$p=new PDO("sqlite:data/cantine.db");echo $p->query("select count(*) from reservations")->fetchColumn();')
  local got
  if echo "$rep" | grep -q "Réservation enregistrée"; then got=OK
  else got=$(echo "$rep" | grep -o -E 'R[1-4] :' | head -1 | tr -d ' :'); got=${got:-AUCUN}; fi
  local ok=1; [ "$got" = "$7" ] || ok=0
  # un refus n'enregistre rien (10 lignes au départ) ; une acceptation en ajoute 1
  if [ "$7" = OK ]; then [ "$n" = 11 ] || ok=0; else [ "$n" = 10 ] || ok=0; fi
  if [ $ok = 1 ]; then pass=$((pass+1)); s=" OK "; else fail=$((fail+1)); s="FAIL"; fi
  printf "[%s] %s attendu=%s obtenu=%s lignes=%s\n" "$s" "$1" "$7" "$got" "$n"
}
A41=$(printf 'a%.0s' $(seq 1 41)); A40=$(printf 'a%.0s' $(seq 1 40))
cas N1-01 ""        classique 20  2026-04-10 2026-04-10 R1
cas N1-02 "   "     classique 20  2026-04-10 2026-04-10 R1
cas N1-03 "$A41"    classique 20  2026-04-10 2026-04-10 R1
cas N1-04 Rakoto    classique 0   2026-04-10 2026-04-10 R1
cas N1-05 Rakoto    classique 51  2026-04-10 2026-04-10 R1
cas N1-06 Rakoto    classique abc 2026-04-10 2026-04-10 R1
cas N1-07 Rakoto    classique 12,5 2026-04-10 2026-04-10 R1
cas N1-08 Rakoto    poulet    20  2026-04-10 2026-04-10 R1
cas N1-09 Rakoto    classique 50  2026-04-20 2026-04-20 OK
cas N1-10 Rakoto    classique 20  2026-04-12 2026-04-11 R2
cas N1-11 Rakoto    classique 20  2026-02-30 2026-02-30 R2
cas N1-12 Rakoto    classique 20  10/04/2026 10/04/2026 R2
cas N1-13 Rakoto    classique 20  2026-04-10 2026-04-15 R2
cas N1-14 Rakoto    classique 20  2026-04-27 2026-05-01 OK
cas N1-15 Rakoto    classique 20  2026-03-02 2026-03-02 R3
cas N1-16 Rakoto    classique 20  2026-03-03 2026-03-03 R3
cas N1-17 Rakoto    classique 20  2026-03-04 2026-03-04 OK
cas N1-18 Rakoto    classique 10  2026-03-11 2026-03-11 OK
cas N1-19 Rakoto    classique 11  2026-03-11 2026-03-11 R4
cas N1-20 Rakoto    classique 10  2026-03-12 2026-03-14 OK
cas N1-21 Rakoto    classique 11  2026-03-12 2026-03-14 R4
cas N1-22 Rakoto    classique 40  2026-03-10 2026-03-10 OK
cas N1-23 Rakoto    classique 11  2026-03-08 2026-03-12 R4
cas N1-24 Rakoto    classique 50  2026-03-20 2026-03-22 OK
# cas supplémentaires : ordre des contrôles et limites du nom
cas ORD-1 Rakoto    classique 20  2026-03-02 2026-03-09 R2   # R2 (8 jours) avant R3
cas ORD-2 Rakoto    classique 11  2026-03-03 2026-03-03 R3   # R3 avant R4 (début trop proche)
cas NOM40 "$A40"    classique 20  2026-04-10 2026-04-10 OK
echo; echo "$pass réussis, $fail échecs"
[ $fail = 0 ]
