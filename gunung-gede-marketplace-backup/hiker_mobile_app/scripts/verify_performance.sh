#!/bin/bash

# 🚀 Performance Verification Script
# Automated checks untuk memastikan optimasi berjalan dengan baik

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "🚀 Gede Booking - Performance Verification Script"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

# Color codes
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

PASSED=0
FAILED=0
WARNINGS=0

# Test 1: Flutter Doctor
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "📋 Test 1: Flutter Doctor Check"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
flutter doctor
if [ $? -eq 0 ]; then
    echo -e "${GREEN}✅ PASSED${NC} - Flutter environment OK"
    ((PASSED++))
else
    echo -e "${YELLOW}⚠️  WARNING${NC} - Flutter doctor has issues"
    ((WARNINGS++))
fi
echo ""

# Test 2: Clean & Get Dependencies
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "📦 Test 2: Dependencies Check"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "Running flutter clean..."
flutter clean > /dev/null 2>&1
echo "Running flutter pub get..."
flutter pub get
if [ $? -eq 0 ]; then
    echo -e "${GREEN}✅ PASSED${NC} - Dependencies installed successfully"
    ((PASSED++))
else
    echo -e "${RED}❌ FAILED${NC} - Failed to get dependencies"
    ((FAILED++))
fi
echo ""

# Test 3: Static Analysis
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "🔍 Test 3: Static Analysis (flutter analyze)"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
ANALYZE_OUTPUT=$(flutter analyze 2>&1)
ERROR_COUNT=$(echo "$ANALYZE_OUTPUT" | grep -c "error •")
WARNING_COUNT=$(echo "$ANALYZE_OUTPUT" | grep -c "warning •")
INFO_COUNT=$(echo "$ANALYZE_OUTPUT" | grep -c "info •")

echo "$ANALYZE_OUTPUT"
echo ""
echo "Analysis Results:"
echo "  - Errors: $ERROR_COUNT"
echo "  - Warnings: $WARNING_COUNT"
echo "  - Info: $INFO_COUNT"

if [ $ERROR_COUNT -eq 0 ]; then
    echo -e "${GREEN}✅ PASSED${NC} - No errors found"
    ((PASSED++))
else
    echo -e "${RED}❌ FAILED${NC} - Found $ERROR_COUNT errors"
    ((FAILED++))
fi

if [ $WARNING_COUNT -gt 0 ]; then
    echo -e "${YELLOW}⚠️  WARNING${NC} - Found $WARNING_COUNT warnings"
    ((WARNINGS++))
fi
echo ""

# Test 4: Check for Performance Optimizations in Code
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "🔧 Test 4: Code Optimization Checks"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"

# Check if main.dart has deferred initialization
if grep -q "addPostFrameCallback" lib/main.dart; then
    echo -e "${GREEN}✅ PASSED${NC} - main.dart uses addPostFrameCallback for deferred init"
    ((PASSED++))
else
    echo -e "${RED}❌ FAILED${NC} - main.dart missing addPostFrameCallback"
    ((FAILED++))
fi

# Check if ApiService has lightweight constructor
if grep -q "_initialize()" lib/services/api_service.dart; then
    echo -e "${GREEN}✅ PASSED${NC} - ApiService has lightweight constructor"
    ((PASSED++))
else
    echo -e "${RED}❌ FAILED${NC} - ApiService constructor may be heavy"
    ((FAILED++))
fi

# Check if MainNavigationScreen uses Future.wait
if grep -q "Future.wait" lib/screens/main_navigation_screen.dart; then
    echo -e "${GREEN}✅ PASSED${NC} - MainNavigationScreen uses parallel API calls"
    ((PASSED++))
else
    echo -e "${RED}❌ FAILED${NC} - MainNavigationScreen missing Future.wait"
    ((FAILED++))
fi

# Check if splash screen exists
if [ -f "lib/screens/splash_screen.dart" ]; then
    echo -e "${GREEN}✅ PASSED${NC} - Splash screen implemented"
    ((PASSED++))
else
    echo -e "${RED}❌ FAILED${NC} - Splash screen missing"
    ((FAILED++))
fi

# Check if optimized image widget exists
if [ -f "lib/core/widgets/optimized_image.dart" ]; then
    echo -e "${GREEN}✅ PASSED${NC} - Optimized image widgets available"
    ((PASSED++))
else
    echo -e "${YELLOW}⚠️  WARNING${NC} - Optimized image widgets not found"
    ((WARNINGS++))
fi

# Check if cached_network_image dependency exists
if grep -q "cached_network_image" pubspec.yaml; then
    echo -e "${GREEN}✅ PASSED${NC} - cached_network_image dependency added"
    ((PASSED++))
else
    echo -e "${RED}❌ FAILED${NC} - cached_network_image dependency missing"
    ((FAILED++))
fi
echo ""

# Test 5: Check for Performance Anti-Patterns
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "⚠️  Test 5: Anti-Pattern Detection"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"

# Check for Image.network usage (should use OptimizedImage)
IMAGE_NETWORK_COUNT=$(grep -r "Image\.network" lib/ --include="*.dart" | wc -l)
if [ $IMAGE_NETWORK_COUNT -gt 0 ]; then
    echo -e "${YELLOW}⚠️  WARNING${NC} - Found $IMAGE_NETWORK_COUNT Image.network usages (consider OptimizedImage)"
    ((WARNINGS++))
else
    echo -e "${GREEN}✅ PASSED${NC} - No Image.network anti-pattern found"
    ((PASSED++))
fi

# Check for ListView() without builder (should use ListView.builder)
LISTVIEW_COUNT=$(grep -r "ListView(" lib/screens/ --include="*.dart" | grep -v "builder" | wc -l)
if [ $LISTVIEW_COUNT -gt 5 ]; then
    echo -e "${YELLOW}⚠️  WARNING${NC} - Found $LISTVIEW_COUNT ListView() without builder"
    ((WARNINGS++))
else
    echo -e "${GREEN}✅ PASSED${NC} - ListView usage looks good"
    ((PASSED++))
fi

# Check for heavy work in initState (should use addPostFrameCallback)
INITSTATE_FETCH_COUNT=$(grep -A 5 "initState()" lib/screens/*.dart | grep -c "fetch\|load\|get")
if [ $INITSTATE_FETCH_COUNT -gt 10 ]; then
    echo -e "${YELLOW}⚠️  WARNING${NC} - Possible heavy work in initState (found $INITSTATE_FETCH_COUNT fetch calls)"
    ((WARNINGS++))
else
    echo -e "${GREEN}✅ PASSED${NC} - initState looks optimized"
    ((PASSED++))
fi
echo ""

# Test 6: Build Test
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "🏗️  Test 6: Build Verification"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "Building debug APK (this may take a while)..."
BUILD_OUTPUT=$(flutter build apk --debug 2>&1)
BUILD_STATUS=$?

if [ $BUILD_STATUS -eq 0 ]; then
    echo -e "${GREEN}✅ PASSED${NC} - Build successful"
    ((PASSED++))
    
    # Extract build time if available
    BUILD_TIME=$(echo "$BUILD_OUTPUT" | grep -oP "Built .* in \K[0-9]+\.[0-9]+s" | head -1)
    if [ ! -z "$BUILD_TIME" ]; then
        echo "  Build time: $BUILD_TIME"
    fi
else
    echo -e "${RED}❌ FAILED${NC} - Build failed"
    echo "$BUILD_OUTPUT" | tail -20
    ((FAILED++))
fi
echo ""

# Final Report
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "📊 Final Report"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""
echo "Results Summary:"
echo -e "  ${GREEN}✅ Passed: $PASSED${NC}"
echo -e "  ${YELLOW}⚠️  Warnings: $WARNINGS${NC}"
echo -e "  ${RED}❌ Failed: $FAILED${NC}"
echo ""

TOTAL_TESTS=$((PASSED + FAILED))
PASS_RATE=$((PASSED * 100 / TOTAL_TESTS))

echo "Pass Rate: $PASS_RATE% ($PASSED/$TOTAL_TESTS)"
echo ""

if [ $FAILED -eq 0 ]; then
    echo -e "${GREEN}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
    echo -e "${GREEN}🎉 ALL CRITICAL TESTS PASSED!${NC}"
    echo -e "${GREEN}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
    if [ $WARNINGS -gt 0 ]; then
        echo -e "${YELLOW}Note: There are $WARNINGS warnings that should be addressed.${NC}"
    fi
    exit 0
else
    echo -e "${RED}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
    echo -e "${RED}❌ VERIFICATION FAILED - $FAILED tests failed${NC}"
    echo -e "${RED}━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━${NC}"
    echo "Please fix the failing tests before deploying."
    exit 1
fi
