# Tes API Rapi (curl). Pakai: bash tests/api-test.sh http://localhost:8080
# Catatan: hapus dulu data uji: DELETE FROM users; DELETE FROM api_rate_limits;
BASE=${1:-http://127.0.0.1:8080}
A=$BASE/api/index.php
J=/tmp/cj1; rm -f $J
csrf(){ curl -s -b $J -c $J "$A?action=csrf" | python3 -c "import sys,json;print(json.load(sys.stdin)['csrf'])"; }
post(){ # action body [csrf]
 curl -s -b $J -c $J -X POST -H "Content-Type: application/json" -H "X-CSRF-Token: ${3:-$T}" -d "$2" -w " [%{http_code}]" "$A?action=$1"; echo; }
T=$(csrf)
echo "1) tanpa CSRF:";   curl -s -b $J -c $J -X POST -H "Content-Type: application/json" -d '{"email":"x@x.com","password":"passwordpanjang1"}' -w " [%{http_code}]" "$A?action=register"; echo
echo "2) password pendek:"; post register '{"email":"u@t.com","password":"short"}'
echo "3) register OK:"; post register '{"email":"u@t.com","password":"passwordpanjang1"}'; T=$(csrf)
echo "4) register duplikat:"; J2=/tmp/cj2; rm -f $J2; post register '{"email":"U@T.com","password":"passwordpanjang1"}'
echo "5) load kosong:"; post load '{}'
echo "6) save state valid rev 0:"; S='{"ver":2,"cur":"b1","books":[{"id":"b1","data":{"tx":[]}}]}'
post save "{\"state\":$S,\"revision\":0}"
echo "7) save rev basi (0 lagi) => konflik:"; post save "{\"state\":$S,\"revision\":0}"
echo "8) save state invalid:"; post save '{"state":{"ver":1},"revision":1}'
echo "9) save revision string/negatif:"; post save "{\"state\":$S,\"revision\":\"abc\"}"; post save "{\"state\":$S,\"revision\":-1}"
echo "10) save 'cur' tidak ada di books:"; post save '{"state":{"ver":2,"cur":"zzz","books":[{"id":"b1","data":{"tx":[]}}]},"revision":1}'
echo "11) GET save:"; curl -s -b $J "$A?action=save" -w " [%{http_code}]"; echo
echo "12) JSON rusak:"; post login '{bad'
echo "13) body >3MB:"; python3 -c "print('{\"x\":\"'+'a'*3200000+'\"}')" > /tmp/big.json; curl -s -b $J -X POST -H "X-CSRF-Token: $T" --data-binary @/tmp/big.json -w " [%{http_code}]" "$A?action=login"; echo
echo "14) state >2MB tapi <3MB:"; python3 - <<PY > /tmp/s2.json
import json
tx=[{"t":"x"*200,"a":1} for _ in range(10000)]
print(json.dumps({"state":{"ver":2,"cur":"b1","books":[{"id":"b1","data":{"tx":tx}}]},"revision":1}))
PY
ls -la /tmp/s2.json | awk '{print "  size",$5}'; curl -s -b $J -X POST -H "Content-Type: application/json" -H "X-CSRF-Token: $T" --data-binary @/tmp/s2.json -w " [%{http_code}]" "$A?action=save"; echo
echo "15) login salah x9 => rate limit:"; for i in 1 2 3 4 5 6 7 8 9; do curl -s -b $J -c $J -X POST -H "Content-Type: application/json" -H "X-CSRF-Token: $T" -d '{"email":"u@t.com","password":"salahsalahsalah"}' -o /dev/null -w "%{http_code} " "$A?action=login"; done; echo
echo "16) login BENAR saat sudah terkena limit:"; post login '{"email":"u@t.com","password":"passwordpanjang1"}'
echo "17) SQL injection email:"; post login '{"email":"a'"'"' OR 1=1 --@x.com","password":"x"}'
echo "18) file sensitif terbuka?"; for f in config.php schema.sql config.example.php config_example.php .htaccess; do echo -n "  api/$f -> "; curl -s -o /dev/null -w "%{http_code}\n" $BASE/api/$f; done
