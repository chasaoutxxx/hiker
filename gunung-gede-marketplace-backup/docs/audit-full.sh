#!/bin/bash
# Audit Script — Gede Booking Web App
# Jalankan dari root project: bash docs/audit-full.sh

echo "=== 1. PHP SYNTAX CHECK ==="
find app/Http/Controllers -name "*.php" -exec php -l {} \; 2>&1 | grep -v "No syntax"
find app/Domain -name "*.php" -exec php -l {} \; 2>&1 | grep -v "No syntax"
find routes/ -name "*.php" -exec php -l {} \; 2>&1 | grep -v "No syntax"
php -l routes/web.php
echo ""

echo "=== 2. ORPHANED CONTROLLERS (ada file tapi ga punya route) ==="
for f in $(find app/Http/Controllers -name "*.php" -not -path "*/Api/*" | sed 's|app/Http/Controllers/||;s|\.php||;s|/|\\|g'); do
  if ! grep -q "$f" routes/web.php; then
    echo "  NO ROUTE: $f"
  fi
done
echo ""

echo "=== 3. ORPHANED VIEWS (ada view tapi ga dipanggil controller) ==="
for v in $(find resources/views -name "*.blade.php" -not -path "*/vendor/*" -not -path "*/errors/*" | sed 's|resources/views/||;s|\.blade\.php||;s|/|.|g'); do
  if ! grep -qr "$v" app/Http/Controllers/ --include="*.php" 2>/dev/null && ! grep -qr "$v" routes/ --include="*.php" 2>/dev/null; then
    echo "  NO REFERENCE: $v"
  fi
done
echo ""

echo "=== 4. DUPLICATE ROUTE NAMES ==="
grep -roh "\->name('[^']*')" routes/web.php | sed "s/->name('//;s/')//" | sort | uniq -d | while read n; do
  echo "  DUPLICATE: $n"
done
echo ""

echo "=== 5. ROUTE PARAM {id} (harusnya {uuid} untuk booking) ==="
grep -n "{id}" routes/web.php
echo ""

echo "=== 6. RAW {!! !!} DI BLADE ==="
grep -rn "{!!" resources/views/ --include="*.blade.php" | grep -v "session(" | head -20
echo ""

echo "=== 7. FORM TANPA @csrf ==="
grep -rn "<form" resources/views/ --include="*.blade.php" | grep -v "@csrf" | head -10
echo ""

echo "=== 8. dd()/dump() DI CODE ==="
grep -rn "dd(\|dump(" app/ --include="*.php" | grep -v "tests/" | head -10
echo ""

echo "=== 9. MODEL TANPA fillable/guarded ==="
for m in $(find app/Domain -name "*.php" -exec grep -l "class.*extends Model\|class.*extends Authenticatable" {} \;); do
  if ! grep -q "fillable\|guarded" "$m"; then
    echo "  MISSING: $m"
  fi
done
echo ""

echo "=== SELESAI ==="
